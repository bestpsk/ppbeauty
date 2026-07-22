<?php
declare(strict_types=1);

namespace app\service\admin\cashier\recharge;

use app\model\system\card\CardDefItem;
use app\model\system\card\CardDefinition;
use app\model\system\card\CustomerCard;
use app\model\system\cashier\CashierOrderItem;
use app\service\admin\cashier\cashier\CashierOrderService;
use app\service\admin\member\card\CustomerCardService;
use core\foundation\base\BaseService;
use core\foundation\exception\handler\AdminException;

/**
 * 划卡订单编排服务
 *
 * 在单个事务中完成"创建收银订单 + 用充值卡余额购买新卡"的完整流程:
 * 1. 调用 CashierOrderService::save() 创建订单(consume_type=recharge_swipe)
 * 2. 遍历订单 items,对每个卡种调用 CustomerCardService::openCard() 创建会员卡
 *    (仅允许 疗程卡/套餐卡/时效卡, card_type ∈ {2,3,4})
 * 3. 遍历 payment_recharge_cards,调用 CustomerCardService::consumeBalance()
 *    从顾客持有的充值卡余额中扣除对应金额(支持多张充值卡组合支付)
 * 4. 回写 CashierOrderItem.extra_data.card_id 关联订单与卡
 *
 * 关键设计:
 * - 全程事务保护,任一步失败回滚
 * - consumeBalance 内部自动写 CardTransLog(CONSUME_BALANCE 流水)
 * - 优先扣 bonus_balance,不足再扣 balance(由 consumeBalance 内部处理)
 * - 支付卡金额溢出时按顺序扣到应付为止(避免多扣)
 */
class RechargeSwipeOrderService extends BaseService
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
     * 划卡下单(订单 + 开卡 + 扣余额 事务性)
     *
     * @param array $data 订单数据,必须包含:
     *   - customer_id: string  顾客ID
     *   - store_id: string     门店ID
     *   - items: array  购买的卡(疗程/套餐/时效),结构同 OpenCardOrderService:
     *       [{item_type:'card', item_id:def_id, item_name, unit_price, qty,
     *         employee_ids:[], extra_data:{def_id, is_free_card, card_type, ...}}]
     *   - payment_recharge_cards: array  支付用充值卡(多张组合):
     *       [{card_id, amount}]
     *   - 可选: performances, person_counts, remark, department_id
     * @return array ['order' => CashierOrder, 'cards' => CustomerCard[]]
     */
    public function create(array $data): array
    {
        try {
            // 强制 consume_type = recharge_swipe
            $data['consume_type']   = 'recharge_swipe';
            $data['order_type']     = 'recharge_swipe';
            $data['payment_method'] = 'recharge_card';
            $data['discount']       = $data['discount'] ?? 100;

            // 基础校验
            if (empty($data['customer_id'])) {
                throw new AdminException('请选择顾客');
            }
            $items = $data['items'] ?? [];
            if (empty($items)) {
                throw new AdminException('请选择要购买的卡');
            }
            $paymentCards = $data['payment_recharge_cards'] ?? [];
            if (empty($paymentCards)) {
                throw new AdminException('请选择支付用的充值卡');
            }

            // 预校验:购买的卡必须是 疗程/套餐/时效
            $this->validateItems($items);

            // 预校验:支付卡格式
            $this->validatePaymentCards($paymentCards, $data['customer_id']);

            return $this->transaction(function () use ($data, $items, $paymentCards) {
                // 1. 创建收银订单(consume_type=recharge_swipe)
                $order = $this->orderService->save($data);
                if (empty($order)) {
                    throw new AdminException('创建订单失败');
                }
                $orderId  = $order->id;
                $tenantId = $order->tenant_id;
                $storeId  = $order->store_id;

                // 2. 遍历 items → 开卡(复用 OpenCardOrderService 的 openCard/openFreeCard 模式)
                $cards = [];
                foreach ($items as $item) {
                    if (($item['item_type'] ?? '') !== 'card') {
                        continue;
                    }

                    $extraData  = $item['extra_data'] ?? [];
                    $isFreeCard = !empty($extraData['is_free_card']);

                    if ($isFreeCard) {
                        // ===== 自由组卡模式 =====
                        $cardData = [
                            'cust_id'       => $data['customer_id'],
                            'tenant_id'     => $tenantId,
                            'store_id'      => $storeId,
                            'sales_emp_id'  => $item['employee_ids'][0] ?? null,
                            'card_type'     => intval($extraData['card_type'] ?? 0),
                            'card_name'     => $extraData['card_name'] ?? ($item['item_name'] ?? '自由组卡'),
                            'sale_price'    => floatval($extraData['sale_price'] ?? $item['unit_price'] ?? 0),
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

                        $card = $this->cardService->openFreeCard($cardData);
                        if (empty($card)) {
                            throw new AdminException('自由组卡失败：' . ($item['item_name'] ?? '') . ' 创建失败');
                        }
                    } else {
                        // ===== 固定开卡模式 =====
                        $defId = $extraData['def_id'] ?? $item['item_id'] ?? '';
                        if (empty($defId)) {
                            throw new AdminException('卡种ID缺失');
                        }

                        $cardData = [
                            'cust_id'      => $data['customer_id'],
                            'def_id'       => $defId,
                            'tenant_id'    => $tenantId,
                            'store_id'     => $storeId,
                            'sales_emp_id' => $item['employee_ids'][0] ?? null,
                        ];

                        // 议价参数(仅当卡种允许修改时前端才会传)
                        if (isset($extraData['custom_sale_price'])) {
                            $cardData['custom_sale_price'] = $extraData['custom_sale_price'];
                        }
                        if (isset($extraData['custom_gift_amount'])) {
                            $cardData['custom_gift_amount'] = $extraData['custom_gift_amount'];
                        }

                        $card = $this->cardService->openCard($cardData);
                        if (empty($card)) {
                            throw new AdminException('开卡失败:卡种 ' . ($item['item_name'] ?? '') . ' 创建失败');
                        }
                    }

                    // 3. 回写 CashierOrderItem.extra_data.card_id / card_no
                    $newExtraData = array_merge($extraData, [
                        'card_id' => $card->id,
                        'card_no' => $card->card_no,
                    ]);

                    if ($isFreeCard && !empty($extraData['uid'])) {
                        // 自由组卡：通过 extra_data.uid 匹配
                        CashierOrderItem::where('order_id', $orderId)
                            ->where('extra_data->uid', $extraData['uid'])
                            ->update(['extra_data' => $newExtraData]);
                    } else {
                        // 固定开卡：通过 item_id 匹配
                        $itemIdForQuery = $item['item_id'] ?? ($extraData['def_id'] ?? null);
                        CashierOrderItem::where('order_id', $orderId)
                            ->where('item_id', $itemIdForQuery)
                            ->update(['extra_data' => $newExtraData]);
                    }

                    $cards[] = $card;
                }

                if (empty($cards)) {
                    throw new AdminException('未创建任何会员卡');
                }

                // 4. 遍历 payment_recharge_cards → 扣余额
                // 计算实际应付金额(订单总价):用于处理多扣溢出场景
                $totalAmount = floatval($order->total_amount ?? 0);
                $remainingToPay = $totalAmount;
                foreach ($paymentCards as $p) {
                    $cardId    = (string)($p['card_id'] ?? '');
                    $allocAmount = floatval($p['amount'] ?? 0);
                    if (empty($cardId) || $allocAmount <= 0) {
                        continue;
                    }
                    // 溢出处理：若剩余应付 < 当前卡分摊金额，只扣到剩余应付为止
                    $actualDeduct = $allocAmount;
                    if ($remainingToPay > 0 && $allocAmount > $remainingToPay) {
                        $actualDeduct = $remainingToPay;
                    }
                    if ($actualDeduct <= 0) {
                        continue;
                    }

                    $this->cardService->consumeBalance(
                        $cardId,
                        $actualDeduct,
                        $orderId,
                        'recharge_swipe_order'
                    );
                    $remainingToPay -= $actualDeduct;
                }

                return ['order' => $order, 'cards' => $cards];
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 划卡可购买的卡种(仅 疗程/套餐/时效)
     *
     * @return \Illuminate\Support\Collection
     */
    public function getCardOptions(): \Illuminate\Support\Collection
    {
        return CardDefinition::with(['items.service', 'items.product', 'binds.service', 'binds.product'])
            ->where('enabled', 1)
            ->whereIn('card_type', [2, 3, 4])  // 2=疗程, 3=套餐, 4=时效
            ->orderBy('sort')
            ->orderBy('card_type')
            ->get();
    }

    /**
     * 顾客可用的支付充值卡(card_type=1, status=2)
     *
     * 复用 RechargeOrderService::getCustomerRechargeCards 的过滤逻辑:
     * - 仅充值卡类型(card_type=1)
     * - 仅正常状态(status=2)且未过期的卡
     * - 排除父子卡关系中的子卡(仅返回主卡)
     *
     * @param string $customerId
     * @return array
     */
    public function getCustomerRechargeCards(string $customerId): array
    {
        if (empty($customerId)) {
            throw new AdminException('顾客ID不能为空');
        }

        $now = time();
        $cards = CustomerCard::with([
            'definition' => function ($q) {
                $q->select(['id', 'card_name', 'card_type', 'valid_days', 'bonus_rule', 'min_recharge_limit', 'discount_rate']);
            },
        ])
            ->where('cust_id', $customerId)
            ->where('card_type', 1)
            ->where('status', 2)
            ->where(function ($q) use ($now) {
                $q->whereNull('expire_time')
                    ->orWhere('expire_time', 0)
                    ->orWhere('expire_time', '>', $now);
            })
            ->whereNull('parent_card_id')
            ->orderByDesc('open_time')
            ->get();

        return $cards->toArray();
    }

    /**
     * 校验购买的卡种:必须是 疗程/套餐/时效
     *
     * @param array $items
     */
    private function validateItems(array $items): void
    {
        foreach ($items as $idx => $item) {
            if (($item['item_type'] ?? '') !== 'card') {
                continue;
            }
            $extraData = $item['extra_data'] ?? [];
            $cardType  = intval($extraData['card_type'] ?? 0);
            if (!in_array($cardType, [2, 3, 4], true)) {
                throw new AdminException("第" . ($idx + 1) . "项卡类型非法,划卡仅支持购买疗程卡/套餐卡/时效卡");
            }
        }
    }

    /**
     * 校验支付充值卡格式与归属
     *
     * @param array  $paymentCards
     * @param string $customerId
     */
    private function validatePaymentCards(array $paymentCards, string $customerId): void
    {
        $cardIds = [];
        $totalAlloc = 0.0;
        foreach ($paymentCards as $idx => $p) {
            $cardId = (string)($p['card_id'] ?? '');
            $amount = floatval($p['amount'] ?? 0);
            if (empty($cardId)) {
                throw new AdminException("第" . ($idx + 1) . "张支付卡缺少 card_id");
            }
            if (in_array($cardId, $cardIds, true)) {
                throw new AdminException("支付卡重复:" . $cardId);
            }
            if ($amount <= 0) {
                throw new AdminException("第" . ($idx + 1) . "张支付卡分摊金额必须大于 0");
            }
            $cardIds[] = $cardId;
            $totalAlloc += $amount;
        }

        // 一次性查询所有支付卡,校验归属与状态
        $cards = CustomerCard::whereIn('id', $cardIds)->get()->keyBy('id');
        foreach ($cardIds as $cardId) {
            $card = $cards->get($cardId);
            if (empty($card)) {
                throw new AdminException("支付卡不存在:" . $cardId);
            }
            if ((string)$card->cust_id !== (string)$customerId) {
                throw new AdminException("支付卡不属于当前顾客:" . $cardId);
            }
            if (intval($card->card_type) !== 1) {
                throw new AdminException("支付卡必须是充值卡类型:" . $cardId);
            }
            if (intval($card->status) !== 2) {
                throw new AdminException("支付卡状态异常(非正常):" . $cardId);
            }
            $available = floatval($card->balance) + floatval($card->bonus_balance);
            $allocAmount = floatval(
                collect($paymentCards)->firstWhere('card_id', $cardId)['amount'] ?? 0
            );
            if ($allocAmount > $available) {
                throw new AdminException(
                    "支付卡 " . ($card->card_no ?? $cardId) . " 分摊金额超出可用余额(可用:{$available})"
                );
            }
        }
    }
}
