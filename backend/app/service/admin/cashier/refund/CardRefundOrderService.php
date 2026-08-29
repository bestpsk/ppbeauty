<?php
declare(strict_types=1);

namespace app\service\admin\cashier\refund;

use app\adminapi\CurrentUser;
use app\dao\system\cashier\CashierOrderDao;
use app\model\system\card\CardDefinition;
use app\model\system\card\CardTransLog;
use app\model\system\card\CustomerCard;
use app\model\system\cashier\CashierOrder;
use app\model\system\cashier\CashierOrderItem;
use app\model\system\cashier\CashierOrderPerformance;
use app\service\admin\cashier\cashier\CashierOrderService;
use app\service\admin\member\card\CustomerCardService;
use core\business\tenant\context\TenantContext;
use core\foundation\base\BaseService;
use core\foundation\exception\handler\AdminException;
use support\Container;

/**
 * 退单订单编排服务（统一退卡/退项目/退产品）
 *
 * 在单个事务中完成"创建退款订单"的完整流程:
 * 1. 调用 CashierOrderService::save() 创建订单(consume_type=refund, status=0待审核)
 * 2. 遍历退单明细(refund_items)，支持三种类型:
 *    - card:    调用 refundCalc 核算，冻结卡(防审核期间消费)
 *    - project: 按 unit_price × refund_quantity 核算，校验可退数量
 *    - product: 同 project
 *
 * 审核流程:
 * - audit(审核通过):
 *    - card:    executeRefund(卡status→5) + 负业绩(按核算金额/原总业绩比例)
 *    - project/product: 更新原 order_item.refund_status/amount/quantity + 负业绩(按退款比例)
 * - reject(审核驳回):
 *    - card:    unfreeze 解冻卡
 *    - project/product: 无需操作(未冻结卡)
 *
 * 关键设计:
 * - 全程事务保护，任一步失败回滚
 * - extra_data JSON 存储完整快照，审核时读快照不重算
 * - 业绩回冲在审核通过时执行，生成负数业绩记录关联退款订单
 * - 退项目/退产品支持部分退(退部分数量)，退卡为整卡退
 */
class CardRefundOrderService extends BaseService
{
    protected CashierOrderService $orderService;
    protected CustomerCardService $cardService;
    protected CashierOrderDao $orderDao;

    public function __construct(
        CashierOrderService  $orderService,
        CustomerCardService  $cardService,
        CashierOrderDao      $orderDao
    ) {
        $this->orderService = $orderService;
        $this->cardService  = $cardService;
        $this->orderDao     = $orderDao;
    }

    /**
     * 获取当前用户信息
     *
     * @return array [userId, userName]
     */
    private function getCurrentUserInfo(): array
    {
        $currentUser = Container::make(CurrentUser::class);
        $userId      = $currentUser->id();
        $userName    = '';
        $admin       = $currentUser->admin();
        if ($admin) {
            $userName = $admin->real_name ?: ($admin->user_name ?? '');
        }
        return [(string)$userId, (string)$userName];
    }

    /**
     * 获取顾客可退卡列表（仅正常状态主卡）
     *
     * @param string $customerId
     * @return array
     */
    public function getCustomerRefundableCards(string $customerId): array
    {
        try {
            if (empty($customerId)) {
                throw new AdminException('顾客ID不能为空');
            }

            $cards = CustomerCard::with([
                'definition' => function ($q) {
                    $q->select(['id', 'card_name', 'card_type', 'valid_days', 'sale_price']);
                },
                'serviceItems.service' => function ($q) {
                    $q->select(['id', 'name', 'standard_price']);
                },
                'productItems.product' => function ($q) {
                    $q->select(['id', 'name', 'sale_price']);
                },
            ])
                ->where('cust_id', $customerId)
                ->where('status', 2)
                ->whereNull('parent_card_id')
                ->orderByDesc('open_time')
                ->get();

            return $cards->toArray();
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 批量核算预览（多卡，旧接口保留）
     *
     * @param array $cardIds
     * @return array
     */
    public function calcMulti(array $cardIds): array
    {
        try {
            if (empty($cardIds)) {
                throw new AdminException('请选择要退的卡');
            }

            $cards = [];
            $totalRefundAmount = 0.0;
            foreach ($cardIds as $cardId) {
                $result = $this->cardService->refundCalc((string)$cardId);
                $cards[] = $result;
                $totalRefundAmount += floatval($result['refund_amount']);
            }

            return [
                'cards'               => $cards,
                'total_refund_amount' => round($totalRefundAmount, 2),
                'card_count'          => count($cards),
            ];
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 查询顾客历史消费订单（退单数据源）
     *
     * - card:    从持卡表查(biz_customer_card status=2)，通过 extra_data->card_id 反查原始开卡订单
     * - project: consume_type in (cash, card_consume), item_type=project, status=1
     * - product: consume_type in (cash, card_consume), item_type=product, status=1
     *
     * 明细过滤: refund_status != 2(排除已全退的明细)
     *
     * @param string $customerId
     * @param string $refundType  card/project/product
     * @return array  订单列表(含 order_item 明细，按 refundType 筛选)
     */
    public function getCustomerHistoryOrders(string $customerId, string $refundType): array
    {
        try {
            if (empty($customerId)) {
                throw new AdminException('顾客ID不能为空');
            }
            if (!in_array($refundType, ['card', 'project', 'product'], true)) {
                throw new AdminException('退单类型无效，仅支持 card/project/product');
            }

            // 退卡：从持卡表查（不依赖开卡订单审核状态）
            if ($refundType === 'card') {
                return $this->getRefundableCardsAsOrderFormat($customerId);
            }

            // 退项目/退产品：从消费订单查（仅已审核）
            $consumeTypes = ['cash', 'card_consume'];
            $itemType = $refundType; // project/product

            // 获取所有卡种名称（含已删除），用于排除错误归类为项目/产品的卡信息明细
            // withTrashed: 异常数据可能引用已被软删除的卡种定义
            $cardNames = CardDefinition::withTrashed()
                ->whereNotNull('card_name')
                ->where('card_name', '!=', '')
                ->pluck('card_name')
                ->unique()
                ->toArray();

            $orders = CashierOrder::with(['orderItem' => function ($q) use ($itemType, $cardNames) {
                $q->where('item_type', $itemType)
                    ->where('refund_status', '!=', 2);
                // 排除 item_name 匹配卡名的异常明细（旧数据可能将卡信息错误标记为 project/product）
                if (!empty($cardNames)) {
                    $q->whereNotIn('item_name', $cardNames);
                }
            }])
                ->where('customer_id', $customerId)
                ->where('status', 1)
                ->whereIn('consume_type', $consumeTypes)
                ->orderByDesc('order_time')
                ->get();

            // 过滤掉明细为空的订单，并补充可退数量信息
            $result = [];
            foreach ($orders as $order) {
                $items = $order->orderItem;
                if ($items->isEmpty()) {
                    continue;
                }

                $itemList = [];
                foreach ($items as $item) {
                    $originalQty    = floatval($item->quantity);
                    $alreadyRefund  = floatval($item->refund_quantity);
                    $refundableQty  = round($originalQty - $alreadyRefund, 2);

                    // 可退数量 <= 0 跳过
                    if ($refundableQty <= 0) {
                        continue;
                    }

                    $extraData = $item->extra_data ?? [];
                    $itemList[] = [
                        'item_id'             => (string)$item->id,
                        'item_type'           => $item->item_type,
                        'item_name'           => $item->item_name,
                        'item_ref_id'         => (string)$item->item_id,
                        'quantity'             => $originalQty,
                        'unit_price'          => floatval($item->unit_price),
                        'total_price'         => floatval($item->total_price),
                        'refund_status'       => intval($item->refund_status),
                        'refund_amount'       => floatval($item->refund_amount),
                        'refund_quantity'     => $alreadyRefund,
                        'refundable_quantity' => $refundableQty,
                        'extra_data'          => $extraData,
                        // 退卡专用: 卡号、卡类型、余额
                        'card_id'             => $extraData['card_id'] ?? null,
                        'card_no'             => $extraData['card_no'] ?? null,
                        'card_type'           => $extraData['card_type'] ?? null,
                    ];
                }

                if (empty($itemList)) {
                    continue;
                }

                $result[] = [
                    'order_id'        => (string)$order->id,
                    'order_no'        => $order->order_no,
                    'consume_type'    => $order->consume_type,
                    'order_date'      => $order->order_date,
                    'order_time'      => $order->order_time,
                    'payment_method'  => $order->payment_method,
                    'payment_info'    => $order->payment_info,
                    'total_amount'    => floatval($order->total_amount),
                    'paid_amount'     => floatval($order->paid_amount),
                    'department_name' => $order->department_name,
                    'creator_name'    => $order->creator_name,
                    'items'           => $itemList,
                ];
            }

            return $result;
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 从持卡表查可退卡，包装成订单+明细兼容格式
     *
     * 数据源: biz_customer_card (status=2 正常, parent_card_id IS NULL 主卡)
     * 通过 CashierOrderItem.extra_data->card_id 反查原始开卡订单
     * 返回格式与 getCustomerHistoryOrders 的 card 类型一致
     *
     * @param string $customerId
     * @return array
     */
    private function getRefundableCardsAsOrderFormat(string $customerId): array
    {
        $cards = CustomerCard::with(['definition' => function ($q) {
                $q->select(['id', 'card_name', 'card_type', 'valid_days', 'sale_price']);
            }])
            ->where('cust_id', $customerId)
            ->where('status', 2)
            ->whereNull('parent_card_id')
            ->orderByDesc('open_time')
            ->get();

        $result = [];
        foreach ($cards as $card) {
            // 通过 extra_data->card_id 反查原始开卡订单明细（参照 refundCalc）
            $originalOrderItem = CashierOrderItem::where('extra_data->card_id', (string)$card->id)
                ->where('item_type', 'card')
                ->first();
            $order = $originalOrderItem
                ? CashierOrder::find($originalOrderItem->order_id)
                : null;

            $salePrice = floatval($card->definition?->sale_price ?? 0);

            $result[] = [
                'order_id'        => $order ? (string)$order->id : (string)$card->id,
                'order_no'        => $order?->order_no ?? $card->card_no,
                'consume_type'    => $order?->consume_type ?? 'open_card',
                'order_date'      => $order?->order_date ?? ($card->open_time ? date('Y-m-d', (int)$card->open_time) : date('Y-m-d')),
                'order_time'      => $order?->order_time ?? $card->open_time,
                'payment_method'  => $order?->payment_method ?? '',
                'payment_info'    => $order?->payment_info ?? null,
                'total_amount'    => $order ? floatval($order->total_amount) : $salePrice,
                'paid_amount'     => $order ? floatval($order->paid_amount) : $salePrice,
                'department_name' => $order?->department_name ?? '',
                'creator_name'    => $order?->creator_name ?? '',
                'items' => [[
                    'item_id'             => (string)$card->id,
                    'item_type'           => 'card',
                    'item_name'           => $card->definition?->card_name ?? '未知卡',
                    'item_ref_id'         => (string)($card->def_id ?? ''),
                    'quantity'             => 1,
                    'unit_price'          => $salePrice,
                    'total_price'         => $salePrice,
                    'refund_status'       => 0,
                    'refund_amount'       => 0,
                    'refund_quantity'     => 0,
                    'refundable_quantity' => 1,
                    'extra_data'          => [
                        'card_id'        => (string)$card->id,
                        'card_no'        => $card->card_no,
                        'card_type'      => $card->card_type,
                        'before_balance' => floatval($card->balance),
                        'before_bonus'   => floatval($card->bonus_balance),
                    ],
                    'card_id'             => (string)$card->id,
                    'card_no'             => $card->card_no,
                    'card_type'           => $card->card_type,
                    'order_item_id'       => $originalOrderItem ? (string)$originalOrderItem->id : null,
                ]],
            ];
        }

        return $result;
    }

    /**
     * 查询某张卡的历史消费记录（CardTransLog）
     *
     * 用于退卡时查看该卡的历史消费明细，方便核算
     *
     * @param string $cardId
     * @return array  消费流水列表
     */
    public function getCardConsumeHistory(string $cardId): array
    {
        try {
            if (empty($cardId)) {
                throw new AdminException('卡ID不能为空');
            }

            $logs = CardTransLog::where('card_id', $cardId)
                ->orderBy('created_at', 'desc')
                ->get();

            return $logs->toArray();
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 批量核算退单金额（退卡/退项目/退产品混合）
     *
     * @param array $items  退单明细:
     *   - 退卡: {type:'card', card_id}
     *   - 退项目/退产品: {type:'project'/'product', order_item_id, refund_quantity}
     * @return array  核算结果:
     *   - items: 每项退款明细(含 refund_amount, 原订单信息)
     *   - total_refund_amount: 退款总额
     *   - performance_preview: 业绩扣除预览(按员工聚合的负数业绩)
     */
    public function calcRefund(array $items): array
    {
        try {
            if (empty($items)) {
                throw new AdminException('请选择要退的内容');
            }

            $resultItems = [];
            $totalRefundAmount = 0.0;
            $performancePreview = []; // 按员工聚合的业绩扣除

            foreach ($items as $ri) {
                $type = $ri['type'] ?? '';
                if ($type === 'card') {
                    $cardId = (string)($ri['card_id'] ?? '');
                    if (empty($cardId)) {
                        throw new AdminException('退卡明细缺少 card_id');
                    }

                    $calcResult = $this->cardService->refundCalc($cardId);
                    $refundAmount = floatval($calcResult['refund_amount']);

                    $resultItems[] = [
                        'type'             => 'card',
                        'card_id'          => $cardId,
                        'card_no'          => $calcResult['card_no'] ?? '',
                        'card_name'        => $calcResult['card_name'] ?? '',
                        'refund_amount'    => $refundAmount,
                        'calc_detail'      => $calcResult['details'] ?? [],
                        'original_order_id'=> $calcResult['original_order_id'] ?? null,
                        'original_order_no'=> $calcResult['original_order_no'] ?? null,
                    ];

                    $totalRefundAmount += $refundAmount;

                    // 预览业绩扣除
                    $this->previewCardPerformanceDeduction(
                        $cardId,
                        $refundAmount,
                        $calcResult['original_order_id'] ?? null,
                        $performancePreview
                    );

                } elseif ($type === 'project' || $type === 'product') {
                    $orderItemId = (string)($ri['order_item_id'] ?? '');
                    $refundQty   = floatval($ri['refund_quantity'] ?? 0);
                    if (empty($orderItemId)) {
                        throw new AdminException('退' . ($type === 'project' ? '项目' : '产品') . '明细缺少 order_item_id');
                    }
                    if ($refundQty <= 0) {
                        throw new AdminException('退' . ($type === 'project' ? '项目' : '产品') . '数量必须大于0');
                    }

                    $origItem = CashierOrderItem::find($orderItemId);
                    if (empty($origItem)) {
                        throw new AdminException('原订单明细不存在');
                    }

                    $originalQty   = floatval($origItem->quantity);
                    $alreadyRefund = floatval($origItem->refund_quantity);
                    $refundableQty = round($originalQty - $alreadyRefund, 2);
                    if ($refundQty > $refundableQty) {
                        throw new AdminException(
                            $origItem->item_name . ' 退单数量超过可退数量(可退:' . $refundableQty . ')'
                        );
                    }

                    $unitPrice   = floatval($origItem->unit_price);
                    $refundAmount = round($unitPrice * $refundQty, 2);

                    // 查原订单
                    $origOrder = CashierOrder::find($origItem->order_id);

                    $resultItems[] = [
                        'type'               => $type,
                        'order_item_id'      => $orderItemId,
                        'item_name'          => $origItem->item_name,
                        'unit_price'         => $unitPrice,
                        'original_quantity'  => $originalQty,
                        'already_refunded'   => $alreadyRefund,
                        'refund_quantity'    => $refundQty,
                        'refund_amount'      => $refundAmount,
                        'original_order_id'  => (string)$origItem->order_id,
                        'original_order_no'  => $origOrder?->order_no,
                    ];

                    $totalRefundAmount += $refundAmount;

                    // 预览业绩扣除
                    $this->previewItemPerformanceDeduction(
                        $orderItemId,
                        $refundQty,
                        $originalQty,
                        $performancePreview
                    );

                } else {
                    throw new AdminException('无效的退单类型：' . $type);
                }
            }

            return [
                'items'               => $resultItems,
                'total_refund_amount' => round($totalRefundAmount, 2),
                'performance_preview' => array_values($performancePreview),
            ];
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 创建退款单（不执行退单，仅冻结卡）
     *
     * @param array $data 退款单数据，必须包含:
     *   - customer_id: string       顾客ID
     *   - store_id: string          门店ID
     *   - refund_items: array       退单明细(混合):
     *       退卡: {type:'card', card_id, deduction:{fee,penalty,card_cost}}
     *       退项目/退产品: {type:'project'/'product', order_item_id, refund_quantity}
     *   - refund_method: string     退款方式 original/bank/cash
     *   - bank_info: array          银行信息(refund_method=bank时必填)
     *   - reason: string            退单原因
     *   - 可选: department_id, department_name, remark
     * @return array ['order' => CashierOrder]
     */
    public function create(array $data): array
    {
        try {
            // 强制 consume_type = refund
            $data['consume_type'] = 'refund';
            $data['order_type']   = 'refund';
            $data['discount']     = 100;

            // 基础校验
            if (empty($data['customer_id'])) {
                throw new AdminException('请选择顾客');
            }
            $refundItems = $data['refund_items'] ?? [];
            if (empty($refundItems)) {
                throw new AdminException('请选择要退的内容');
            }

            $refundMethod = $data['refund_method'] ?? '';
            if (!in_array($refundMethod, ['original', 'bank', 'cash'], true)) {
                throw new AdminException('退款方式无效');
            }
            if ($refundMethod === 'bank') {
                $bankInfo = $data['bank_info'] ?? [];
                if (empty($bankInfo['bank_name']) || empty($bankInfo['account_name']) || empty($bankInfo['bank_card'])) {
                    throw new AdminException('银行转账需填写开户行、户名、卡号');
                }
            }

            // 注入 tenant_id
            if (empty($data['tenant_id']) && TenantContext::isInitialized()) {
                $data['tenant_id'] = TenantContext::getTenantId();
            }
            $tenantId = $data['tenant_id'];
            $storeId  = $data['store_id'] ?? request()->header('X-Store-Id', '');

            // 构造 order_items + 冻结快照
            $orderItems = [];
            $totalRefundAmount = 0.0;
            $totalDeduction = 0.0;
            $cardFreezeList = []; // 需冻结的卡 [{card_id, snapshot}]
            $firstOriginalOrderId = null;

            foreach ($refundItems as $ri) {
                $type = $ri['type'] ?? '';

                if ($type === 'card') {
                    // ===== 退卡 =====
                    $cardId = (string)($ri['card_id'] ?? '');
                    if (empty($cardId)) {
                        throw new AdminException('退卡明细缺少 card_id');
                    }

                    // 校验卡状态
                    $card = CustomerCard::find($cardId);
                    if (empty($card)) {
                        throw new AdminException('会员卡不存在：' . $cardId);
                    }
                    if (intval($card->status) !== 2) {
                        throw new AdminException('卡 ' . $card->card_no . ' 状态异常，只有正常状态的卡才能退卡');
                    }
                    if (!empty($card->parent_card_id)) {
                        throw new AdminException('卡 ' . $card->card_no . ' 是套餐子卡，请退主卡');
                    }

                    // 调用核算
                    $calcResult = $this->cardService->refundCalc($cardId);
                    $refundBeforeDeduction = floatval($calcResult['refund_amount']);

                    // 扣除项
                    $deduction = $ri['deduction'] ?? [];
                    $fee      = floatval($deduction['fee'] ?? 0);
                    $penalty  = floatval($deduction['penalty'] ?? 0);
                    $cardCost = floatval($deduction['card_cost'] ?? 0);
                    $totalDeduct = round($fee + $penalty + $cardCost, 2);

                    $finalRefund = round($refundBeforeDeduction - $totalDeduct, 2);

                    // 应退<0 拦截
                    if ($finalRefund < 0) {
                        throw new AdminException(
                            '卡 ' . $card->card_no . ' 消费已超过本金，需顾客补差价 ¥' . abs($finalRefund) . '，不允许退卡'
                        );
                    }

                    // 现金退款额度校验
                    if ($refundMethod === 'cash' && $finalRefund > 1000) {
                        throw new AdminException('卡 ' . $card->card_no . ' 退款金额超过1000元，不可选现金退款');
                    }

                    $originalOrderId = $calcResult['original_order_id'] ?? null;
                    if ($firstOriginalOrderId === null && !empty($originalOrderId)) {
                        $firstOriginalOrderId = $originalOrderId;
                    }

                    // 构造快照
                    $snapshot = [
                        'refund_type' => 'card',
                        'card_id'     => $cardId,
                        'card_no'     => $card->card_no,
                        'card_type'   => intval($card->card_type),
                        'card_name'   => $calcResult['card_name'] ?? ($card->definition?->card_name ?? ''),
                        'snapshot'    => [
                            'balance'       => floatval($card->balance),
                            'bonus_balance' => floatval($card->bonus_balance),
                            'status'        => intval($card->status),
                            'open_time'     => $card->open_time,
                            'expire_time'   => $card->expire_time,
                        ],
                        'calc_detail' => [
                            'sale_price'                     => $calcResult['details']['sale_price'] ?? null,
                            'consumed_amount'                => $calcResult['details']['consumed_amount'] ?? null,
                            'refund_amount_before_deduction' => $refundBeforeDeduction,
                            'detail_breakdown'               => $calcResult['details'] ?? [],
                        ],
                        'deduction' => [
                            'fee'       => $fee,
                            'penalty'   => $penalty,
                            'card_cost' => $cardCost,
                            'total'     => $totalDeduct,
                        ],
                        'final_refund_amount'    => $finalRefund,
                        'original_order_id'      => $originalOrderId,
                        'original_order_no'      => $calcResult['original_order_no'] ?? null,
                        'original_order_item_id' => null, // 退卡无单一明细关联
                    ];

                    $cardFreezeList[] = ['card_id' => $cardId, 'snapshot' => $snapshot];

                    $orderItems[] = [
                        'item_type'        => 'card',
                        'item_id'          => $cardId,
                        'item_name'        => $snapshot['card_name'] . '(' . $card->card_no . ')',
                        'quantity'         => 1,
                        'unit_price'       => $finalRefund,
                        'total_price'      => $finalRefund,
                        'account_price'    => 0,
                        'card_consumption' => 0,
                        'extra_data'       => $snapshot,
                    ];

                    $totalRefundAmount += $finalRefund;
                    $totalDeduction += $totalDeduct;

                } elseif ($type === 'project' || $type === 'product') {
                    // ===== 退项目/退产品 =====
                    $orderItemId = (string)($ri['order_item_id'] ?? '');
                    $refundQty   = floatval($ri['refund_quantity'] ?? 0);
                    if (empty($orderItemId)) {
                        throw new AdminException('退' . ($type === 'project' ? '项目' : '产品') . '明细缺少 order_item_id');
                    }
                    if ($refundQty <= 0) {
                        throw new AdminException('退' . ($type === 'project' ? '项目' : '产品') . '数量必须大于0');
                    }

                    $origItem = CashierOrderItem::find($orderItemId);
                    if (empty($origItem)) {
                        throw new AdminException('原订单明细不存在');
                    }

                    // 校验可退数量
                    $originalQty   = floatval($origItem->quantity);
                    $alreadyRefund = floatval($origItem->refund_quantity);
                    $refundableQty = round($originalQty - $alreadyRefund, 2);
                    if ($refundQty > $refundableQty) {
                        throw new AdminException(
                            $origItem->item_name . ' 退单数量超过可退数量(可退:' . $refundableQty . ')'
                        );
                    }

                    $unitPrice    = floatval($origItem->unit_price);
                    $refundAmount = round($unitPrice * $refundQty, 2);

                    // 查原订单
                    $origOrder = CashierOrder::find($origItem->order_id);
                    $origOrderId = (string)$origItem->order_id;
                    if ($firstOriginalOrderId === null) {
                        $firstOriginalOrderId = $origOrderId;
                    }

                    // 现金退款额度校验
                    if ($refundMethod === 'cash' && $refundAmount > 1000) {
                        throw new AdminException($origItem->item_name . ' 退款金额超过1000元，不可选现金退款');
                    }

                    $snapshot = [
                        'refund_type'               => $type,
                        'original_order_id'         => $origOrderId,
                        'original_order_no'         => $origOrder?->order_no,
                        'original_order_item_id'    => $orderItemId,
                        'item_name'                 => $origItem->item_name,
                        'item_type'                 => $origItem->item_type,
                        'unit_price'                => $unitPrice,
                        'original_quantity'         => $originalQty,
                        'already_refunded_quantity' => $alreadyRefund,
                        'refund_quantity'           => $refundQty,
                        'refund_amount'             => $refundAmount,
                        'final_refund_amount'       => $refundAmount,
                    ];

                    $orderItems[] = [
                        'item_type'        => $origItem->item_type,
                        'item_id'          => $origItem->item_id,
                        'item_name'        => $origItem->item_name,
                        'quantity'         => $refundQty,
                        'unit_price'       => $unitPrice,
                        'total_price'      => $refundAmount,
                        'account_price'    => 0,
                        'card_consumption' => 0,
                        'extra_data'       => $snapshot,
                    ];

                    $totalRefundAmount += $refundAmount;

                } else {
                    throw new AdminException('无效的退单类型：' . $type);
                }
            }

            $totalRefundAmount = round($totalRefundAmount, 2);

            // 退款单金额设置
            $data['total_amount']      = $totalRefundAmount;
            $data['paid_amount']       = $totalRefundAmount;
            $data['receivable_amount'] = $totalRefundAmount;
            $data['debt_amount']       = 0;
            $data['payment_method']    = $refundMethod;
            $data['status']            = 0;

            // payment_info 存退款方式 + 银行信息 + 扣除项明细
            $paymentInfo = [
                'refund_method'       => $refundMethod,
                'bank_info'           => $refundMethod === 'bank' ? ($data['bank_info'] ?? []) : null,
                'total_deduction'     => round($totalDeduction, 2),
                'total_refund_amount' => $totalRefundAmount,
                'refund_executed'     => false,
                'executed_time'       => null,
            ];
            $data['payment_info'] = $paymentInfo;

            // 退单原因存入 remark
            $reason = $data['reason'] ?? '';
            if (!empty($reason)) {
                $data['remark'] = '退单原因：' . $reason;
            }

            // 传给 CashierOrderService::save() 的 items
            $data['items']         = $orderItems;
            $data['performances']  = []; // 审核通过时才生成负业绩
            $data['person_counts'] = [];

            return $this->transaction(function () use ($data, $cardFreezeList, $reason, $firstOriginalOrderId) {
                // 1. 创建收银订单(consume_type=refund, status=0)
                $order = $this->orderService->save($data);
                if (empty($order)) {
                    throw new AdminException('创建退款单失败');
                }
                $orderId = $order->id;
                $orderNo = $order->order_no;

                // 2. 冻结每张卡（防审核期间消费，仅退卡需要）
                $freezeReason = '退单审核中，退款单：' . $orderNo;
                if (!empty($reason)) {
                    $freezeReason .= '（' . $reason . '）';
                }
                foreach ($cardFreezeList as $cf) {
                    $this->cardService->freeze($cf['card_id'], $freezeReason);
                }

                // 3. 更新订单 original_order_id
                if (!empty($firstOriginalOrderId)) {
                    $this->orderDao->update($orderId, [
                        'original_order_id' => $firstOriginalOrderId,
                    ]);
                }

                return ['order' => $order];
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 财务审核通过
     *
     * 1. 校验订单 status==0
     * 2. 事务内遍历 order_items，按 refund_type 分支处理:
     *    - card:    executeRefund(卡status→5) + 负业绩(按核算比例)
     *    - project/product: 更新原 order_item.refund_status/amount/quantity + 负业绩(按退款比例)
     * 3. 更新订单 status=1, audit_user_id/name, audit_time
     *
     * @param string $orderId
     * @param array $auditData 可选: remark
     * @return void
     */
    public function audit(string $orderId, array $auditData = []): void
    {
        try {
            $order = $this->orderDao->get($orderId);
            if (empty($order)) {
                throw new AdminException('退款单不存在');
            }
            if (intval($order->status) !== 0) {
                throw new AdminException('退款单状态异常，无法审核');
            }
            if ($order->consume_type !== 'refund') {
                throw new AdminException('该订单不是退款单');
            }

            [$userId, $userName] = $this->getCurrentUserInfo();

            $this->transaction(function () use ($orderId, $order, $userId, $userName, $auditData) {
                $orderItems = CashierOrderItem::where('order_id', $orderId)->get();

                foreach ($orderItems as $item) {
                    $extraData  = $item->extra_data ?? [];
                    $refundType = $extraData['refund_type'] ?? '';

                    if ($refundType === 'card') {
                        // 退卡: 执行退卡 + 负业绩
                        $cardId = $extraData['card_id'] ?? null;
                        if (!empty($cardId)) {
                            $reason = '退款单审核通过：' . $order->order_no;
                            $this->cardService->executeRefund((string)$cardId, $reason);
                        }
                        $this->generateNegativePerformanceForCard($orderId, $item, $extraData, $order);

                    } elseif ($refundType === 'project' || $refundType === 'product') {
                        // 退项目/退产品: 更新原 order_item 退款状态 + 负业绩
                        $this->updateOriginalItemRefundStatus($extraData);
                        $this->generateNegativePerformanceForItem($orderId, $item, $extraData, $order);
                    }
                }

                // 更新订单状态
                $paymentInfo = $order->payment_info ?? [];
                $paymentInfo['refund_executed'] = true;
                $paymentInfo['executed_time'] = time();

                $updateData = [
                    'status'          => 1,
                    'audit_user_id'   => $userId,
                    'audit_user_name' => $userName,
                    'audit_time'      => time(),
                    'payment_info'    => $paymentInfo,
                ];
                if (!empty($auditData['remark'])) {
                    $updateData['remark'] = $order->remark . ' | 审核备注：' . $auditData['remark'];
                }

                $this->orderDao->update($orderId, $updateData);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 审核驳回
     *
     * 1. 校验订单 status==0
     * 2. 事务内遍历 order_items:
     *    - card: unfreeze 解冻卡
     *    - project/product: 无需操作(未冻结卡)
     * 3. 更新订单 status=2(已取消)
     *
     * @param string $orderId
     * @param string $reason 驳回原因
     * @return void
     */
    public function reject(string $orderId, string $reason): void
    {
        try {
            $order = $this->orderDao->get($orderId);
            if (empty($order)) {
                throw new AdminException('退款单不存在');
            }
            if (intval($order->status) !== 0) {
                throw new AdminException('退款单状态异常，无法驳回');
            }
            if ($order->consume_type !== 'refund') {
                throw new AdminException('该订单不是退款单');
            }

            $this->transaction(function () use ($orderId, $order, $reason) {
                $orderItems = CashierOrderItem::where('order_id', $orderId)->get();

                foreach ($orderItems as $item) {
                    $extraData  = $item->extra_data ?? [];
                    $refundType = $extraData['refund_type'] ?? '';

                    if ($refundType === 'card') {
                        // 仅退卡需要解冻
                        $cardId = $extraData['card_id'] ?? null;
                        if (!empty($cardId)) {
                            $this->cardService->unfreeze((string)$cardId);
                        }
                    }
                    // 退项目/退产品无需操作
                }

                // 更新订单状态为已取消
                $this->orderDao->update($orderId, [
                    'status' => 2,
                    'remark' => $order->remark . ' | 驳回原因：' . $reason,
                ]);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 更新原订单明细的退款状态（退项目/退产品）
     *
     * @param array $extraData 退款明细快照
     */
    private function updateOriginalItemRefundStatus(array $extraData): void
    {
        $origItemId      = $extraData['original_order_item_id'] ?? null;
        $refundQty       = floatval($extraData['refund_quantity'] ?? 0);
        $refundAmount    = floatval($extraData['refund_amount'] ?? 0);
        $originalQty     = floatval($extraData['original_quantity'] ?? 0);
        $alreadyRefunded = floatval($extraData['already_refunded_quantity'] ?? 0);

        if (empty($origItemId)) {
            return;
        }

        $origItem = CashierOrderItem::find($origItemId);
        if (empty($origItem)) {
            return;
        }

        // 累加退款数量与金额（以数据库当前值为准，防止并发）
        $newRefundQty    = round(floatval($origItem->refund_quantity) + $refundQty, 2);
        $newRefundAmount = round(floatval($origItem->refund_amount) + $refundAmount, 2);

        // 判断退款状态: 0未退 → 1部分退/2全退
        $newStatus = 1; // 部分退
        if ($newRefundQty >= $originalQty) {
            $newStatus = 2; // 全退
        }

        $origItem->refund_status   = $newStatus;
        $origItem->refund_amount   = $newRefundAmount;
        $origItem->refund_quantity = $newRefundQty;
        $origItem->save();
    }

    /**
     * 生成退卡的负业绩单（业绩回冲）
     *
     * 查询原开卡订单的 performance 记录，按核算金额/原总销售业绩比例生成负数业绩
     *
     * @param string $refundOrderId 退款订单ID
     * @param CashierOrderItem $refundItem 退款订单明细
     * @param array $extraData 退款明细快照
     * @param CashierOrder $refundOrder 退款订单
     */
    private function generateNegativePerformanceForCard(
        string $refundOrderId,
        $refundItem,
        array $extraData,
        $refundOrder
    ): void {
        $originalOrderId = $extraData['original_order_id'] ?? null;
        if (empty($originalOrderId)) {
            return;
        }

        $originalPerformances = CashierOrderPerformance::where('order_id', $originalOrderId)->get();
        if ($originalPerformances->isEmpty()) {
            return;
        }

        $tenantId = $refundOrder->tenant_id;
        $storeId  = $refundOrder->store_id;
        $refundBeforeDeduction = floatval($extraData['calc_detail']['refund_amount_before_deduction'] ?? 0);

        // 回冲比例 = 退款核算金额(扣前) / 原订单总销售业绩
        $originalTotalPerformance = $originalPerformances->sum(function ($p) {
            return floatval($p->sales_performance);
        });

        foreach ($originalPerformances as $origPerf) {
            $ratio = ($originalTotalPerformance > 0 && $refundBeforeDeduction > 0)
                ? ($refundBeforeDeduction / $originalTotalPerformance)
                : 1.0;

            $this->createNegativePerformanceRecord(
                $tenantId,
                $storeId,
                $refundOrderId,
                $refundItem->id,
                $origPerf,
                $ratio,
                0 // 退卡 project_count 回冲为0
            );
        }
    }

    /**
     * 退项目/退产品的负业绩单（业绩回冲）
     *
     * 查询原 order_item_id 对应的 performance 记录，按退款比例生成负数业绩
     *
     * @param string $refundOrderId 退款订单ID
     * @param CashierOrderItem $refundItem 退款订单明细
     * @param array $extraData 退款明细快照
     * @param CashierOrder $refundOrder 退款订单
     */
    private function generateNegativePerformanceForItem(
        string $refundOrderId,
        $refundItem,
        array $extraData,
        $refundOrder
    ): void {
        $origOrderItemId = $extraData['original_order_item_id'] ?? null;
        if (empty($origOrderItemId)) {
            return;
        }

        $originalPerformances = CashierOrderPerformance::where('order_item_id', $origOrderItemId)->get();
        if ($originalPerformances->isEmpty()) {
            return;
        }

        $tenantId    = $refundOrder->tenant_id;
        $storeId     = $refundOrder->store_id;
        $refundQty   = floatval($extraData['refund_quantity'] ?? 0);
        $originalQty = floatval($extraData['original_quantity'] ?? 0);

        // 退款比例 = 退的数量 / 原数量
        $ratio = ($originalQty > 0) ? ($refundQty / $originalQty) : 1.0;

        foreach ($originalPerformances as $origPerf) {
            // project_count 负数 = 退的数量(按比例计算后取负)
            $negProjectCount = -round(floatval($origPerf->project_count) * $ratio, 2);

            $this->createNegativePerformanceRecord(
                $tenantId,
                $storeId,
                $refundOrderId,
                $refundItem->id,
                $origPerf,
                $ratio,
                $negProjectCount
            );
        }
    }

    /**
     * 创建单条负业绩记录
     *
     * @param string $tenantId
     * @param string $storeId
     * @param string $refundOrderId
     * @param string $refundItemId
     * @param CashierOrderPerformance $origPerf 原业绩记录
     * @param float $ratio 回冲比例
     * @param float $negProjectCount 负项目次(退卡为0，退项目/退产品为按比例取负)
     */
    private function createNegativePerformanceRecord(
        string $tenantId,
        string $storeId,
        string $refundOrderId,
        string $refundItemId,
        $origPerf,
        float $ratio,
        float $negProjectCount
    ): void {
        CashierOrderPerformance::create([
            'tenant_id'                  => $tenantId,
            'order_id'                   => $refundOrderId,
            'order_item_id'              => $refundItemId,
            'store_id'                   => $storeId,
            'person_type'                => $origPerf->person_type,
            'employee_id'                => $origPerf->employee_id,
            'employee_name'              => $origPerf->employee_name,
            'department_id'              => $origPerf->department_id,
            'department_name'            => $origPerf->department_name,
            'item_type'                  => $origPerf->item_type,
            'item_id'                    => $origPerf->item_id,
            'item_name'                  => $origPerf->item_name,
            'ratio'                      => $origPerf->ratio,
            'sales_performance'          => -round(floatval($origPerf->sales_performance) * $ratio, 2),
            'commissionable_performance' => -round(floatval($origPerf->commissionable_performance) * $ratio, 2),
            'performance_wage'           => -round(floatval($origPerf->performance_wage) * $ratio, 2),
            'consumption'                => -round(floatval($origPerf->consumption) * $ratio, 2),
            'manual_wage'                => -round(floatval($origPerf->manual_wage) * $ratio, 2),
            'project_count'              => $negProjectCount,
        ]);
    }

    /**
     * 预览退卡的业绩扣除（聚合到 performancePreview）
     *
     * @param string $cardId
     * @param float $refundAmount 退款核算金额
     * @param string|null $originalOrderId 原开卡订单ID
     * @param array &$performancePreview 按员工聚合的预览数组
     */
    private function previewCardPerformanceDeduction(
        string $cardId,
        float $refundAmount,
        ?string $originalOrderId,
        array &$performancePreview
    ): void {
        if (empty($originalOrderId)) {
            return;
        }

        $originalPerformances = CashierOrderPerformance::where('order_id', $originalOrderId)->get();
        if ($originalPerformances->isEmpty()) {
            return;
        }

        $originalTotalPerformance = $originalPerformances->sum(function ($p) {
            return floatval($p->sales_performance);
        });

        foreach ($originalPerformances as $origPerf) {
            $ratio = ($originalTotalPerformance > 0 && $refundAmount > 0)
                ? ($refundAmount / $originalTotalPerformance)
                : 1.0;

            $this->aggregatePerformancePreview(
                $origPerf,
                $ratio,
                0,
                $performancePreview
            );
        }
    }

    /**
     * 预览退项目/退产品的业绩扣除（聚合到 performancePreview）
     *
     * @param string $orderItemId 原订单明细ID
     * @param float $refundQty 退的数量
     * @param float $originalQty 原数量
     * @param array &$performancePreview 按员工聚合的预览数组
     */
    private function previewItemPerformanceDeduction(
        string $orderItemId,
        float $refundQty,
        float $originalQty,
        array &$performancePreview
    ): void {
        $originalPerformances = CashierOrderPerformance::where('order_item_id', $orderItemId)->get();
        if ($originalPerformances->isEmpty()) {
            return;
        }

        $ratio = ($originalQty > 0) ? ($refundQty / $originalQty) : 1.0;

        foreach ($originalPerformances as $origPerf) {
            $negProjectCount = -round(floatval($origPerf->project_count) * $ratio, 2);

            $this->aggregatePerformancePreview(
                $origPerf,
                $ratio,
                $negProjectCount,
                $performancePreview
            );
        }
    }

    /**
     * 聚合业绩扣除预览（按员工+部门+人员类型聚合）
     *
     * @param CashierOrderPerformance $origPerf
     * @param float $ratio
     * @param float $negProjectCount
     * @param array &$performancePreview
     */
    private function aggregatePerformancePreview(
        $origPerf,
        float $ratio,
        float $negProjectCount,
        array &$performancePreview
    ): void {
        $key = ($origPerf->person_type ?? '') . '_' . ($origPerf->employee_id ?? '') . '_' . ($origPerf->department_id ?? '');

        if (!isset($performancePreview[$key])) {
            $performancePreview[$key] = [
                'person_type'      => $origPerf->person_type,
                'employee_id'      => $origPerf->employee_id,
                'employee_name'    => $origPerf->employee_name,
                'department_id'    => $origPerf->department_id,
                'department_name'  => $origPerf->department_name,
                'sales_performance'         => 0.0,
                'commissionable_performance' => 0.0,
                'performance_wage'          => 0.0,
                'consumption'               => 0.0,
                'manual_wage'               => 0.0,
                'project_count'             => 0.0,
            ];
        }

        $performancePreview[$key]['sales_performance']           += -round(floatval($origPerf->sales_performance) * $ratio, 2);
        $performancePreview[$key]['commissionable_performance']  += -round(floatval($origPerf->commissionable_performance) * $ratio, 2);
        $performancePreview[$key]['performance_wage']            += -round(floatval($origPerf->performance_wage) * $ratio, 2);
        $performancePreview[$key]['consumption']                 += -round(floatval($origPerf->consumption) * $ratio, 2);
        $performancePreview[$key]['manual_wage']                 += -round(floatval($origPerf->manual_wage) * $ratio, 2);
        $performancePreview[$key]['project_count']               += $negProjectCount;
    }
}
