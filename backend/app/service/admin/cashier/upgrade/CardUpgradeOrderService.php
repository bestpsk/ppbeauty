<?php
declare(strict_types=1);

namespace app\service\admin\cashier\upgrade;

use app\adminapi\CurrentUser;
use app\model\system\card\CardDefinition;
use app\model\system\card\CardTransLog;
use app\model\system\card\CustomerCard;
use app\model\system\cashier\CashierOrderItem;
use app\model\system\customer\CustomerDebt;
use app\service\admin\cashier\cashier\CashierOrderService;
use app\service\admin\member\card\CustomerCardService;
use core\foundation\base\BaseService;
use core\foundation\exception\handler\AdminException;
use support\Container;

/**
 * 转卡升级订单编排服务
 *
 * 在单个事务中完成"创建收银订单 + 开新卡 + 作废多张旧卡"的完整流程:
 * 1. 调用 CashierOrderService::save() 创建订单(consume_type=card_upgrade)
 * 2. 调用 CustomerCardService::openCard() / openFreeCard() 创建新卡(source_type=3)
 * 3. 遍历 old_cards，调用 CustomerCardService::voidCardForUpgrade() 作废旧卡
 * 4. 回写 CashierOrderItem.extra_data(含新卡ID、旧卡折算快照)
 *
 * 关键设计:
 * - 全程事务保护，任一步失败回滚
 * - 旧卡作废 status=4(作废)，区别于退卡的 status=5
 * - 套餐卡子卡随主卡联动作废(由 voidCardForUpgrade 内部处理)
 * - 业绩分成基于"补差金额"(receivable_amount)，非新卡全价
 */
class CardUpgradeOrderService extends BaseService
{
    protected CashierOrderService $orderService;
    protected CustomerCardService $cardService;

    public function __construct(
        CashierOrderService  $orderService,
        CustomerCardService  $cardService
    ) {
        $this->orderService = $orderService;
        $this->cardService  = $cardService;
    }

    /**
     * 转卡升级下单(订单 + 开新卡 + 作废旧卡 事务性)
     *
     * @param array $data 订单数据，必须包含:
     *   - customer_id: string  顾客ID
     *   - store_id: string     门店ID
     *   - items: array  新卡(1张)，结构同 OpenCardOrderService:
     *       [{item_type:'card', item_id:def_id, item_name, unit_price, qty,
     *         employee_ids:[], extra_data:{def_id, is_free_card, card_type, ...}}]
     *   - old_cards: array  旧卡数组(多张):
     *       [{card_id, remaining_value}]
     *   - payment_method: string  支付方式 cash/wechat/alipay/bank/combined
     *   - paid_amount: float      客户实付补差金额
     *   - 可选: performances, person_counts, remark, department_id
     * @return array ['order' => CashierOrder, 'new_card' => CustomerCard]
     */
    public function create(array $data): array
    {
        try {
            // 强制 consume_type = card_upgrade
            $data['consume_type']   = 'card_upgrade';
            $data['order_type']     = 'card_upgrade';
            $data['discount']       = $data['discount'] ?? 100;

            // 基础校验
            if (empty($data['customer_id'])) {
                throw new AdminException('请选择顾客');
            }
            $items = $data['items'] ?? [];
            if (empty($items)) {
                throw new AdminException('请选择要购买的新卡');
            }
            $oldCards = $data['old_cards'] ?? [];
            if (empty($oldCards)) {
                throw new AdminException('请选择要转卡的旧卡');
            }

            // 预校验旧卡
            $this->validateOldCards($oldCards, $data['customer_id']);

            // 预校验新卡
            $this->validateNewCardItems($items);

            // 计算金额
            $newCardPrice    = floatval($items[0]['unit_price'] ?? $items[0]['extra_data']['sale_price'] ?? 0);
            $totalConversion = 0.0;
            foreach ($oldCards as $oc) {
                $totalConversion += floatval($oc['remaining_value'] ?? 0);
            }
            // 多余金额计算（旧卡折算 > 新卡售价 时为正）
            $receivableAmount = max(0, $newCardPrice - $totalConversion);
            $excessAmount     = max(0, $totalConversion - $newCardPrice);
            $paidAmount       = floatval($data['paid_amount'] ?? 0);
            $debtAmount       = max(0, $receivableAmount - $paidAmount);

            // 多余金额处理方式（仅 excessAmount > 0 时生效，默认挂账预收）
            $excessHandleType = $excessAmount > 0
                ? ($data['excess_handle_type'] ?? 'debt')
                : 'none';
            $excessRefundMethod = $data['excess_refund_method'] ?? 'cash';

            // 校验：处理方式枚举合法性
            if (!in_array($excessHandleType, ['none', 'debt', 'cash', 'to_balance'], true)) {
                throw new AdminException('无效的多余金额处理方式：' . $excessHandleType);
            }
            // 校验：转新卡余额仅适用于充值卡新卡
            if ($excessHandleType === 'to_balance') {
                $newCardType = intval($items[0]['extra_data']['card_type'] ?? 0);
                if ($newCardType !== 1) {
                    throw new AdminException('转新卡余额仅适用于充值卡新卡，请选择其他处理方式');
                }
            }

            // 写入订单金额字段
            $data['total_amount']      = $newCardPrice;
            $data['receivable_amount'] = $receivableAmount;
            $data['paid_amount']       = $paidAmount;
            $data['debt_amount']       = $debtAmount;
            $data['payment_info']      = json_encode([
                'conversion_total'    => round($totalConversion, 2),
                'old_card_count'      => count($oldCards),
                'new_card_price'      => $newCardPrice,
                'excess_amount'       => round($excessAmount, 2),
                'excess_handle_type'  => $excessHandleType,
                'excess_refund_method'=> $excessHandleType === 'cash' ? $excessRefundMethod : null,
            ]);

            return $this->transaction(function () use ($data, $items, $oldCards, $newCardPrice, $totalConversion, $excessAmount, $excessHandleType, $excessRefundMethod) {
                // 1. 创建收银订单(consume_type=card_upgrade)
                $order = $this->orderService->save($data);
                if (empty($order)) {
                    throw new AdminException('创建订单失败');
                }
                $orderId  = $order->id;
                $tenantId = $order->tenant_id;
                $storeId  = $order->store_id;

                // 2. 开新卡(固定卡种 / 自由组卡)
                $newCardItem    = $items[0];
                $extraData      = $newCardItem['extra_data'] ?? [];
                $isFreeCard     = !empty($extraData['is_free_card']);

                if ($isFreeCard) {
                    // ===== 自由组卡模式 =====
                    $cardData = [
                        'cust_id'       => $data['customer_id'],
                        'tenant_id'     => $tenantId,
                        'store_id'      => $storeId,
                        'sales_emp_id'  => $newCardItem['employee_ids'][0] ?? null,
                        'card_type'     => intval($extraData['card_type'] ?? 0),
                        'card_name'     => $extraData['card_name'] ?? ($newCardItem['item_name'] ?? '自由组卡'),
                        'sale_price'    => floatval($extraData['sale_price'] ?? $newCardItem['unit_price'] ?? 0),
                        'balance'       => floatval($extraData['balance'] ?? 0),
                        'bonus_balance' => floatval($extraData['bonus_balance'] ?? 0),
                        'valid_days'    => intval($extraData['valid_days'] ?? 365),
                        'items'         => $extraData['items'] ?? [],
                    ];

                    // 透传规则字段到 openFreeCard()
                    $ruleFields = [
                        'card_code', 'original_price', 'discount_rate', 'min_recharge_limit',
                        'bonus_rule', 'is_prohibit_discount_modify', 'is_modifiable',
                        'is_add_new_item_forbidden', 'use_rule_type', 'max_use_count',
                        'use_interval', 'project_bind_type', 'bind_service_ids',
                        'auto_activate', 'allow_transfer', 'is_limit_once',
                        'is_expire_invalid', 'is_gift_forbidden',
                        'sale_department_ids', 'consume_department_ids',
                        'sale_store_ids', 'consume_store_ids', 'description',
                    ];
                    foreach ($ruleFields as $field) {
                        if (isset($extraData[$field])) {
                            $cardData[$field] = $extraData[$field];
                        }
                    }

                    $newCard = $this->cardService->openFreeCard($cardData);
                    if (empty($newCard)) {
                        throw new AdminException('自由组卡失败：' . ($newCardItem['item_name'] ?? '') . ' 创建失败');
                    }
                } else {
                    // ===== 固定开卡模式 =====
                    $defId = $extraData['def_id'] ?? $newCardItem['item_id'] ?? '';
                    if (empty($defId)) {
                        throw new AdminException('卡种ID缺失');
                    }

                    $cardData = [
                        'cust_id'      => $data['customer_id'],
                        'def_id'       => $defId,
                        'tenant_id'    => $tenantId,
                        'store_id'     => $storeId,
                        'sales_emp_id' => $newCardItem['employee_ids'][0] ?? null,
                    ];

                    // 议价参数(仅当卡种允许修改时前端才会传)
                    if (isset($extraData['custom_sale_price'])) {
                        $cardData['custom_sale_price'] = $extraData['custom_sale_price'];
                    }
                    if (isset($extraData['custom_gift_amount'])) {
                        $cardData['custom_gift_amount'] = $extraData['custom_gift_amount'];
                    }

                    $newCard = $this->cardService->openCard($cardData);
                    if (empty($newCard)) {
                        throw new AdminException('开卡失败:卡种 ' . ($newCardItem['item_name'] ?? '') . ' 创建失败');
                    }
                }

                // 设置新卡 source_type=3(转卡升级)
                $newCard->source_type = 3;
                $newCard->save();

                $newCardId = $newCard->id;

                // 3. 记录新卡 UPGRADE_IN 流水(关联订单)
                CardTransLog::create([
                    'card_id'        => $newCardId,
                    'tenant_id'      => $tenantId,
                    'change_type'    => 'UPGRADE_IN',
                    'amount'         => $newCardPrice,
                    'before_balance' => floatval($newCard->balance),
                    'after_balance'  => floatval($newCard->balance),
                    'before_bonus'   => floatval($newCard->bonus_balance),
                    'after_bonus'    => floatval($newCard->bonus_balance),
                    'related_id'     => (string)$orderId,
                    'related_type'   => 'card_upgrade_order',
                    'remark'         => '转卡升级转入，旧卡折算合计：' . $totalConversion . '元',
                ]);

                // 4. 作废旧卡并收集快照
                $oldCardSnapshots = [];
                foreach ($oldCards as $oc) {
                    $oldCardId      = (string)($oc['card_id'] ?? '');
                    $remainingValue = floatval($oc['remaining_value'] ?? 0);

                    if (empty($oldCardId)) {
                        throw new AdminException('旧卡ID缺失');
                    }

                    // 获取旧卡信息用于快照
                    $oldCard = CustomerCard::find($oldCardId);
                    if (empty($oldCard)) {
                        throw new AdminException('旧卡不存在：' . $oldCardId);
                    }

                    $snapshot = [
                        'card_id'        => $oldCardId,
                        'card_no'        => $oldCard->card_no,
                        'card_type'      => intval($oldCard->card_type),
                        'card_name'      => $oldCard->definition?->card_name ?? '',
                        'remaining_value' => $remainingValue,
                    ];

                    // 执行作废
                    $reason = '转卡升级作废，转入新卡：' . $newCard->card_no;
                    $this->cardService->voidCardForUpgrade($oldCardId, $newCardId, $reason);

                    $oldCardSnapshots[] = $snapshot;
                }

                // 5. 处理多余金额（仅在 excessAmount > 0 时）
                if ($excessAmount > 0) {
                    if ($excessHandleType === 'to_balance') {
                        // 方式 A：转入新卡余额（仅充值卡）
                        $beforeBalance = floatval($newCard->balance);
                        $newCard->balance = $beforeBalance + $excessAmount;
                        $newCard->save();

                        CardTransLog::create([
                            'card_id'        => $newCardId,
                            'tenant_id'      => $tenantId,
                            'change_type'    => 'UPGRADE_EXCESS_IN',
                            'amount'         => $excessAmount,
                            'before_balance' => $beforeBalance,
                            'after_balance'  => floatval($newCard->balance),
                            'before_bonus'   => floatval($newCard->bonus_balance),
                            'after_bonus'    => floatval($newCard->bonus_balance),
                            'related_id'     => (string)$orderId,
                            'related_type'   => 'card_upgrade_order',
                            'remark'         => '转卡升级多余金额转入余额：' . $excessAmount . '元',
                        ]);
                    } elseif ($excessHandleType === 'debt') {
                        // 方式 B：挂账预收 → 写入 biz_customer_debt (debt_type=3 退卡待付)
                        [$userId, ] = $this->getCurrentUserInfo();
                        CustomerDebt::create([
                            'tenant_id'    => $tenantId,
                            'customer_id'  => $data['customer_id'],
                            'debt_type'    => 3,
                            'related_id'   => (string)$orderId,
                            'total_amount' => $excessAmount,
                            'paid_amount'  => '0',
                            'status'       => 1,
                            'operator_id'  => $userId,
                            'remark'       => '转卡升级多余金额挂账，订单：' . $order->order_no,
                        ]);
                    }
                    // 方式 C：cash 现金退还 — 仅记录到 payment_info，由财务后续审核付款，无数据库操作
                }

                // 6. 回写 CashierOrderItem.extra_data(新卡ID + 旧卡快照)
                $newExtraData = array_merge($extraData, [
                    'card_id'    => $newCardId,
                    'card_no'    => $newCard->card_no,
                    'old_cards'  => $oldCardSnapshots,
                    'conversion_total' => $totalConversion,
                ]);

                if ($isFreeCard && !empty($extraData['uid'])) {
                    CashierOrderItem::where('order_id', $orderId)
                        ->where('extra_data->uid', $extraData['uid'])
                        ->update(['extra_data' => $newExtraData]);
                } else {
                    $itemIdForQuery = $newCardItem['item_id'] ?? ($extraData['def_id'] ?? null);
                    $itemQuery = CashierOrderItem::where('order_id', $orderId);
                    if (!empty($itemIdForQuery)) {
                        $itemQuery->where('item_id', $itemIdForQuery);
                    }
                    $itemQuery->update(['extra_data' => $newExtraData]);
                }

                return ['order' => $order, 'new_card' => $newCard];
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 可购新卡种列表(4 类全支持)
     *
     * @return \Illuminate\Support\Collection
     */
    public function getCardOptions(): \Illuminate\Support\Collection
    {
        return CardDefinition::with(['items.service', 'items.product'])
            ->where('enabled', 1)
            ->orderBy('sort')
            ->orderBy('card_type')
            ->get();
    }

    /**
     * 顾客可转旧卡列表
     *
     * - 仅 status=2(正常)且未过期的卡
     * - 仅主卡(parent_card_id 为 null)，套餐子卡随主卡联动作废
     * - 预加载 definition / serviceItems.service / productItems.product / deptAccessList
     *
     * @param string $customerId
     * @return array
     */
    public function getCustomerOldCards(string $customerId): array
    {
        try {
            if (empty($customerId)) {
                throw new AdminException('顾客ID不能为空');
            }

            $now = time();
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
                'deptAccessList',
            ])
                ->where('cust_id', $customerId)
                ->where('status', 2)
                ->where(function ($q) use ($now) {
                    $q->whereNull('expire_time')
                        ->orWhere('expire_time', 0)
                        ->orWhere('expire_time', '>', $now);
                })
                ->whereNull('parent_card_id')
                ->orderByDesc('open_time')
                ->get();

            return $cards->map(function ($card) {
                $arr = $card->toArray();
                // CustomerCard 本身无 card_name，使用卡种定义名称
                $arr['card_name'] = $card->def_name ?: '';
                return $arr;
            })->toArray();
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 批量折算预览
     *
     * 遍历 cardIds，调用 calcUpgradeValue() 计算每张旧卡的剩余价值
     *
     * @param array $cardIds
     * @return array
     */
    public function calcUpgrade(array $cardIds): array
    {
        try {
            if (empty($cardIds)) {
                throw new AdminException('请选择要折算的旧卡');
            }

            $cards = [];
            $totalConversion = 0.0;
            foreach ($cardIds as $cardId) {
                $result = $this->cardService->calcUpgradeValue((string)$cardId);
                $cards[] = $result;
                $totalConversion += floatval($result['remaining_value']);
            }

            return [
                'cards'            => $cards,
                'total_conversion' => round($totalConversion, 2),
            ];
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 校验旧卡数据完整性、归属与状态
     *
     * @param array  $oldCards
     * @param string $customerId
     */
    private function validateOldCards(array $oldCards, string $customerId): void
    {
        $cardIds = [];
        foreach ($oldCards as $idx => $oc) {
            $cardId = (string)($oc['card_id'] ?? '');
            $remainingValue = floatval($oc['remaining_value'] ?? 0);
            if (empty($cardId)) {
                throw new AdminException("第" . ($idx + 1) . "张旧卡缺少 card_id");
            }
            if (in_array($cardId, $cardIds, true)) {
                throw new AdminException("旧卡重复：" . $cardId);
            }
            if ($remainingValue < 0) {
                throw new AdminException("第" . ($idx + 1) . "张旧卡折算价不能为负数");
            }
            $cardIds[] = $cardId;
        }

        // 一次性查询所有旧卡，校验归属与状态
        $cards = CustomerCard::whereIn('id', $cardIds)->get()->keyBy('id');
        $now = time();
        foreach ($cardIds as $cardId) {
            $card = $cards->get($cardId);
            if (empty($card)) {
                throw new AdminException("旧卡不存在：" . $cardId);
            }
            if ((string)$card->cust_id !== (string)$customerId) {
                throw new AdminException("旧卡不属于当前顾客：" . $cardId);
            }
            if (intval($card->status) !== 2) {
                throw new AdminException("旧卡状态异常(非正常)：" . $cardId);
            }
            // 过期校验
            if (!empty($card->expire_time) && intval($card->expire_time) > 0 && intval($card->expire_time) <= $now) {
                throw new AdminException("旧卡已过期：" . $cardId);
            }
            // 子卡不允许直接选中(应通过主卡联动)
            if (!empty($card->parent_card_id)) {
                throw new AdminException("不能直接选择套餐子卡，请选择主卡：" . $cardId);
            }
        }
    }

    /**
     * 校验新卡数据(仅 1 张，item_type=card)
     *
     * @param array $items
     */
    private function validateNewCardItems(array $items): void
    {
        $cardItems = array_filter($items, fn($i) => ($i['item_type'] ?? '') === 'card');
        if (count($cardItems) === 0) {
            throw new AdminException('新卡明细缺少 card 类型项');
        }
        if (count($cardItems) > 1) {
            throw new AdminException('转卡升级仅支持购买 1 张新卡');
        }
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
}
