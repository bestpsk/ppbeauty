<?php
declare(strict_types=1);

namespace app\service\admin\cashier\consume;

use app\dao\system\card\CustomerCardDao;
use app\model\system\card\CardDeptAccess;
use app\model\system\card\CardProductItem;
use app\model\system\card\CardServiceItem;
use app\model\system\card\CardTransLog;
use app\model\system\card\CustomerCard;
use app\model\system\cashier\CashierOrderItem;
use app\service\admin\cashier\cashier\CashierOrderService;
use app\service\admin\member\card\CustomerCardService;
use core\foundation\base\BaseService;
use core\foundation\exception\handler\AdminException;

/**
 * 卡项消耗订单编排服务
 *
 * 在单个事务中完成"创建收银订单 + 扣减会员卡"的完整流程:
 * 1. 调用 CashierOrderService::save() 创建订单(consume_type=card_consume)
 * 2. 遍历订单 items,按 consume_type 调用 CustomerCardService.consume* 扣减会员卡
 * 3. 回写 CashierOrderItem.extra_data(含扣减前后的余额/次数快照,供改单回滚使用)
 *
 * 改单(update)流程:
 * 1. 读取原订单 items 的 extra_data,反查扣减记录并还原卡数据
 * 2. 调用 CashierOrderService::update() 重建订单
 * 3. 按新 items 重新执行扣减
 */
class CardConsumeOrderService extends BaseService
{
    protected CashierOrderService $orderService;
    protected CustomerCardService $cardService;
    protected CustomerCardDao $cardDao;

    public function __construct(
        CashierOrderService  $orderService,
        CustomerCardService  $cardService,
        CustomerCardDao      $cardDao
    ) {
        $this->orderService = $orderService;
        $this->cardService  = $cardService;
        $this->cardDao      = $cardDao;
    }

    /**
     * 卡项消耗下单(订单+卡扣减 事务性)
     *
     * @param array $data 订单数据,必须包含:
     *   - customer_id, department_id
     *   - items: [{item_id, item_name, quantity, card_consumption, extra_data: {card_id, card_type, consume_type, ...}}]
     *   - 可选: performances, person_counts, remark
     * @return array ['order' => CashierOrder, 'cards' => CustomerCard[]]
     */
    public function create(array $data): array
    {
        try {
            // 强制 consume_type = card_consume
            $data['consume_type']   = 'card_consume';
            $data['payment_method'] = $data['payment_method'] ?? 'card';
            $data['order_type']     = 'card_consumption';

            // 卡消耗不产生现金(总金额/实付/应收均置 0)
            $data['total_amount']     = 0;
            $data['paid_amount']      = 0;
            $data['receivable_amount'] = 0;
            $data['discount']         = 100;

            // 提取消耗明细
            $items = $data['items'] ?? [];
            if (empty($items)) {
                throw new AdminException('消耗明细不能为空');
            }
            if (empty($data['customer_id'])) {
                throw new AdminException('请选择顾客');
            }

            // 预校验:每个 item 必须含 card_id 与 consume_type
            $this->validateItems($items);

            return $this->transaction(function () use ($data, $items) {
                // 1. 创建收银订单(consume_type=card_consume)
                $order = $this->orderService->save($data);
                if (empty($order)) {
                    throw new AdminException('创建订单失败');
                }
                $orderId  = $order->id;
                $tenantId = $order->tenant_id;
                $storeId  = $order->store_id;

                // 2. 遍历 items,按 consume_type 调用 CustomerCardService 扣减
                $cards = [];
                foreach ($items as $item) {
                    $extraData   = $item['extra_data'] ?? [];
                    $cardId      = (string)($extraData['card_id'] ?? '');
                    $consumeType = $extraData['consume_type'] ?? '';
                    $relatedId   = (string)$orderId;
                    $relatedType = 'cashier_order';

                    if (empty($cardId) || empty($consumeType)) {
                        throw new AdminException('消耗明细缺少 card_id 或 consume_type');
                    }

                    // 扣减前快照(用于回滚)
                    $cardBefore = $this->cardDao->get($cardId);
                    if (empty($cardBefore)) {
                        throw new AdminException('会员卡不存在:' . $cardId);
                    }
                    $beforeBalance = floatval($cardBefore->balance);
                    $beforeBonus   = floatval($cardBefore->bonus_balance);

                    // 执行扣减
                    $this->executeConsume($cardId, $consumeType, $item, $extraData, $relatedId, $relatedType);

                    // 扣减后快照
                    $cardAfter = $this->cardDao->get($cardId);
                    $afterBalance = floatval($cardAfter->balance);
                    $afterBonus   = floatval($cardAfter->bonus_balance);

                    // 计算实际扣减明细(用于改单回滚)
                    $balanceDeducted = round($beforeBalance - $afterBalance, 2);
                    $bonusDeducted   = round($beforeBonus - $afterBonus, 2);

                    // 回写 CashierOrderItem.extra_data
                    $newExtraData = array_merge($extraData, [
                        'card_id'           => $cardId,
                        'card_no'           => $cardAfter->card_no,
                        'card_name'         => $cardAfter->definition?->card_name ?? '',
                        'card_type'         => intval($cardAfter->card_type),
                        'consume_type'      => $consumeType,
                        'before_balance'    => $beforeBalance,
                        'after_balance'     => $afterBalance,
                        'before_bonus'      => $beforeBonus,
                        'after_bonus'       => $afterBonus,
                        'balance_deducted'  => $balanceDeducted,
                        'bonus_deducted'    => $bonusDeducted,
                        'order_id'          => $orderId,
                    ]);

                    // 找到刚创建的 order_item 并回写 extra_data
                    $itemQuery = CashierOrderItem::where('order_id', $orderId);
                    $itemId = $item['item_id'] ?? ($extraData['service_id'] ?? $extraData['product_id'] ?? '');
                    if (!empty($itemId)) {
                        $itemQuery->where('item_id', (string)$itemId);
                    }
                    $itemQuery->update(['extra_data' => $newExtraData]);

                    $cards[] = $cardAfter;
                }

                return ['order' => $order, 'cards' => $cards];
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 卡项消耗改单(先回滚旧扣减,再重新扣减)
     *
     * @param string $id 订单ID
     * @param array $data 新订单数据(含 items/performances/person_counts)
     * @return array
     */
    public function update(string $id, array $data): array
    {
        try {
            $data['consume_type']   = 'card_consume';
            $data['payment_method'] = $data['payment_method'] ?? 'card';
            $data['order_type']     = 'card_consumption';
            $data['total_amount']     = 0;
            $data['paid_amount']      = 0;
            $data['receivable_amount'] = 0;
            $data['discount']         = 100;

            $newItems = $data['items'] ?? [];
            if (empty($newItems)) {
                throw new AdminException('消耗明细不能为空');
            }
            $this->validateItems($newItems);

            return $this->transaction(function () use ($id, $data, $newItems) {
                // 1. 读取原订单 items,逐项还原卡扣减
                $oldItems = CashierOrderItem::where('order_id', $id)->get();
                foreach ($oldItems as $oldItem) {
                    $this->rollbackConsume($oldItem);
                }

                // 2. 调用 CashierOrderService::update() 重建订单(会先删除旧 items 再创建新 items)
                $order = $this->orderService->update($id, $data);
                if (empty($order)) {
                    throw new AdminException('更新订单失败');
                }
                $orderId = $order->id;

                // 3. 按新 items 重新执行扣减
                $cards = [];
                foreach ($newItems as $item) {
                    $extraData   = $item['extra_data'] ?? [];
                    $cardId      = (string)($extraData['card_id'] ?? '');
                    $consumeType = $extraData['consume_type'] ?? '';
                    $relatedId   = (string)$orderId;
                    $relatedType = 'cashier_order';

                    if (empty($cardId) || empty($consumeType)) {
                        throw new AdminException('消耗明细缺少 card_id 或 consume_type');
                    }

                    $cardBefore = $this->cardDao->get($cardId);
                    if (empty($cardBefore)) {
                        throw new AdminException('会员卡不存在:' . $cardId);
                    }
                    $beforeBalance = floatval($cardBefore->balance);
                    $beforeBonus   = floatval($cardBefore->bonus_balance);

                    $this->executeConsume($cardId, $consumeType, $item, $extraData, $relatedId, $relatedType);

                    $cardAfter = $this->cardDao->get($cardId);
                    $afterBalance = floatval($cardAfter->balance);
                    $afterBonus   = floatval($cardAfter->bonus_balance);

                    $balanceDeducted = round($beforeBalance - $afterBalance, 2);
                    $bonusDeducted   = round($beforeBonus - $afterBonus, 2);

                    $newExtraData = array_merge($extraData, [
                        'card_id'           => $cardId,
                        'card_no'           => $cardAfter->card_no,
                        'card_name'         => $cardAfter->definition?->card_name ?? '',
                        'card_type'         => intval($cardAfter->card_type),
                        'consume_type'      => $consumeType,
                        'before_balance'    => $beforeBalance,
                        'after_balance'     => $afterBalance,
                        'before_bonus'      => $beforeBonus,
                        'after_bonus'       => $afterBonus,
                        'balance_deducted'  => $balanceDeducted,
                        'bonus_deducted'    => $bonusDeducted,
                        'order_id'          => $orderId,
                    ]);

                    $itemQuery = CashierOrderItem::where('order_id', $orderId);
                    $itemId = $item['item_id'] ?? ($extraData['service_id'] ?? $extraData['product_id'] ?? '');
                    if (!empty($itemId)) {
                        $itemQuery->where('item_id', (string)$itemId);
                    }
                    $itemQuery->update(['extra_data' => $newExtraData]);

                    $cards[] = $cardAfter;
                }

                return ['order' => $order, 'cards' => $cards];
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 获取顾客可用卡列表(含 serviceItems/productItems/deptAccessList/definition)
     * - 仅 status=2(正常)且未过期的卡
     * - 排除父子卡关系中的子卡(仅返回主卡)
     *
     * @param string $customerId
     * @return array
     */
    public function getCustomerCards(string $customerId): array
    {
        try {
            if (empty($customerId)) {
                throw new AdminException('顾客ID不能为空');
            }

            $now = time();
            $cards = CustomerCard::with([
                'definition'         => function ($q) {
                    $q->select(['id', 'card_name', 'card_type', 'valid_days']);
                },
                'serviceItems.service' => function ($q) {
                    $q->select(['id', 'name', 'standard_price']);
                },
                'productItems.product' => function ($q) {
                    $q->select(['id', 'name', 'sale_price']);
                },
                'deptAccessList',
            ])
                ->where('cust_id', $customerId)
                ->where('status', 2)
                ->where(function ($q) use ($now) {
                    $q->whereNull('expire_time')
                        ->orWhere('expire_time', 0)
                        ->orWhere('expire_time', '>', $now);
                })
                ->whereNull('parent_card_id')  // 仅返回主卡
                ->orderByDesc('open_time')
                ->get();

            return $cards->toArray();
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 校验消耗明细数据完整性
     *
     * @param array $items
     */
    private function validateItems(array $items): void
    {
        foreach ($items as $idx => $item) {
            $extraData   = $item['extra_data'] ?? [];
            $cardId      = $extraData['card_id'] ?? '';
            $consumeType = $extraData['consume_type'] ?? '';
            if (empty($cardId)) {
                throw new AdminException("第" . ($idx + 1) . "项缺少 card_id");
            }
            if (!in_array($consumeType, ['balance', 'times', 'product', 'time_limit'], true)) {
                throw new AdminException("第" . ($idx + 1) . "项 consume_type 无效,仅支持 balance/times/product/time_limit");
            }
            if ($consumeType === 'balance') {
                $amount = floatval($extraData['amount'] ?? $item['card_consumption'] ?? 0);
                if ($amount <= 0) {
                    throw new AdminException("第" . ($idx + 1) . "项消耗金额必须大于 0");
                }
            }
            if ($consumeType === 'times' && empty($extraData['service_id'])) {
                throw new AdminException("第" . ($idx + 1) . "项扣次消耗缺少 service_id");
            }
            if ($consumeType === 'product' && empty($extraData['product_id'])) {
                throw new AdminException("第" . ($idx + 1) . "项领产品消耗缺少 product_id");
            }
            if ($consumeType === 'time_limit' && empty($extraData['dept_id'])) {
                throw new AdminException("第" . ($idx + 1) . "项时效卡消耗缺少 dept_id");
            }
        }
    }

    /**
     * 执行单次卡扣减
     *
     * @param string $cardId
     * @param string $consumeType
     * @param array $item
     * @param array $extraData
     * @param string $relatedId
     * @param string $relatedType
     */
    private function executeConsume(
        string $cardId,
        string $consumeType,
        array $item,
        array $extraData,
        string $relatedId,
        string $relatedType
    ): void {
        switch ($consumeType) {
            case 'balance':
                $amount = floatval($extraData['amount'] ?? $item['card_consumption'] ?? 0);
                $this->cardService->consumeBalance($cardId, $amount, $relatedId, $relatedType);
                break;
            case 'times':
                $serviceId = (string)($extraData['service_id'] ?? '');
                $times     = intval($item['quantity'] ?? 1);
                $this->cardService->consumeTimes($cardId, $serviceId, $times, $relatedId, $relatedType);
                break;
            case 'product':
                $productId = (string)($extraData['product_id'] ?? '');
                $this->cardService->consumeProduct($cardId, $productId, $relatedId, $relatedType);
                break;
            case 'time_limit':
                $deptId = (string)($extraData['dept_id'] ?? '');
                $this->cardService->consumeTimeLimit($cardId, $deptId, $relatedId, $relatedType);
                break;
            default:
                throw new AdminException("不支持的 consume_type: {$consumeType}");
        }
    }

    /**
     * 回滚单次卡扣减(改单时调用)
     *
     * 策略:依据 extra_data 中的扣减快照,将卡数据还原到扣减前状态
     * - balance: 加回 balance_deducted / bonus_deducted
     * - times: CardServiceItem.remain_times += 扣减次数(quantity)
     * - product: CardProductItem.remain_qty += 1, claimed=0
     * - time_limit: CardDeptAccess.used_times -= 1
     *
     * @param CashierOrderItem $oldItem
     */
    private function rollbackConsume(CashierOrderItem $oldItem): void
    {
        $extraData = $oldItem->extra_data ?? [];
        if (empty($extraData)) {
            return;
        }
        $cardId      = (string)($extraData['card_id'] ?? '');
        $consumeType = $extraData['consume_type'] ?? '';
        if (empty($cardId) || empty($consumeType)) {
            return;
        }

        $card = $this->cardDao->get($cardId);
        if (empty($card)) {
            // 卡已不存在,跳过回滚
            return;
        }

        switch ($consumeType) {
            case 'balance':
                $balanceDeducted = floatval($extraData['balance_deducted'] ?? 0);
                $bonusDeducted   = floatval($extraData['bonus_deducted'] ?? 0);
                $card->balance       = floatval($card->balance) + $balanceDeducted;
                $card->bonus_balance = floatval($card->bonus_balance) + $bonusDeducted;
                $card->save();

                // 记录回滚流水
                CardTransLog::create([
                    'card_id'        => $cardId,
                    'tenant_id'      => $card->tenant_id,
                    'change_type'    => 'CONSUME_ROLLBACK',
                    'amount'         => $balanceDeducted + $bonusDeducted,
                    'before_balance' => floatval($card->balance) - $balanceDeducted,
                    'after_balance'  => floatval($card->balance),
                    'before_bonus'   => floatval($card->bonus_balance) - $bonusDeducted,
                    'after_bonus'    => floatval($card->bonus_balance),
                    'related_id'     => $oldItem->order_id,
                    'related_type'   => 'cashier_order',
                    'remark'         => '改单回滚:余额返还 ' . ($balanceDeducted + $bonusDeducted) . ' 元',
                ]);
                break;

            case 'times':
                $serviceId = (string)($extraData['service_id'] ?? '');
                $times     = intval($oldItem->quantity ?? 1);
                if (!empty($serviceId) && $times > 0) {
                    $serviceItem = CardServiceItem::where('card_id', $cardId)
                        ->where('service_id', $serviceId)
                        ->first();
                    if (!empty($serviceItem)) {
                        $serviceItem->remain_times += $times;
                        $serviceItem->save();
                    }
                    CardTransLog::create([
                        'card_id'        => $cardId,
                        'tenant_id'      => $card->tenant_id,
                        'change_type'    => 'CONSUME_ROLLBACK',
                        'times_change'   => $times,
                        'service_id'     => $serviceId,
                        'before_balance' => floatval($card->balance),
                        'after_balance'  => floatval($card->balance),
                        'before_bonus'   => floatval($card->bonus_balance),
                        'after_bonus'    => floatval($card->bonus_balance),
                        'related_id'     => $oldItem->order_id,
                        'related_type'   => 'cashier_order',
                        'remark'         => '改单回滚:次数返还 ' . $times . ' 次',
                    ]);
                }
                break;

            case 'product':
                $productId = (string)($extraData['product_id'] ?? '');
                if (!empty($productId)) {
                    $productItem = CardProductItem::where('card_id', $cardId)
                        ->where('product_id', $productId)
                        ->first();
                    if (!empty($productItem)) {
                        $productItem->remain_qty += 1;
                        $productItem->claimed = 0;
                        $productItem->save();
                    }
                    CardTransLog::create([
                        'card_id'        => $cardId,
                        'tenant_id'      => $card->tenant_id,
                        'change_type'    => 'CONSUME_ROLLBACK',
                        'product_id'     => $productId,
                        'before_balance' => floatval($card->balance),
                        'after_balance'  => floatval($card->balance),
                        'before_bonus'   => floatval($card->bonus_balance),
                        'after_bonus'    => floatval($card->bonus_balance),
                        'related_id'     => $oldItem->order_id,
                        'related_type'   => 'cashier_order',
                        'remark'         => '改单回滚:产品返还',
                    ]);
                }
                break;

            case 'time_limit':
                $deptId = (string)($extraData['dept_id'] ?? '');
                if (!empty($deptId)) {
                    $deptAccess = CardDeptAccess::where('card_id', $cardId)
                        ->where('dept_id', $deptId)
                        ->first();
                    if (!empty($deptAccess) && $deptAccess->used_times > 0) {
                        $deptAccess->used_times -= 1;
                        $deptAccess->save();
                    }
                    CardTransLog::create([
                        'card_id'        => $cardId,
                        'tenant_id'      => $card->tenant_id,
                        'change_type'    => 'CONSUME_ROLLBACK',
                        'dept_id'        => $deptId,
                        'before_balance' => floatval($card->balance),
                        'after_balance'  => floatval($card->balance),
                        'before_bonus'   => floatval($card->bonus_balance),
                        'after_bonus'    => floatval($card->bonus_balance),
                        'related_id'     => $oldItem->order_id,
                        'related_type'   => 'cashier_order',
                        'remark'         => '改单回滚:时效卡次数返还',
                    ]);
                }
                break;
        }
    }
}