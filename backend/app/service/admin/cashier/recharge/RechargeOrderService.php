<?php
declare(strict_types=1);

namespace app\service\admin\cashier\recharge;

use app\dao\system\card\CustomerCardDao;
use app\model\system\card\CardTransLog;
use app\model\system\card\CustomerCard;
use app\model\system\cashier\CashierOrderItem;
use app\service\admin\cashier\cashier\CashierOrderService;
use app\service\admin\member\card\CustomerCardService;
use core\foundation\base\BaseService;
use core\foundation\exception\handler\AdminException;

/**
 * 充值划卡订单编排服务
 *
 * 在单个事务中完成"创建收银订单 + 为顾客充值卡续充"的完整流程:
 * 1. 调用 CashierOrderService::save() 创建订单(consume_type=recharge)
 * 2. 遍历订单 items,调用 CustomerCardService::recharge() 为每张卡充值
 * 3. 回写 CashierOrderItem.extra_data(含充值前后的余额/赠金快照,供改单回滚使用)
 *
 * 改单(update)流程:
 * 1. 读取原订单 items 的 extra_data,反查充值记录并还原卡数据(扣减之前充入的本金和赠金)
 * 2. 调用 CashierOrderService::update() 重建订单
 * 3. 按新 items 重新执行充值
 *
 * 算法保真(参考 mydream):
 * - 充本金: card.balance += amount
 * - 赠金计算: 根据 bonus_rule(threshold + bonus_amount),充值额 >= threshold 时赠送 bonus_amount
 * - 支持 custom_bonus 覆盖自动计算(对应前端手动调整赠金)
 * - 流水记录: RECHARGE 流水 + BONUS_GRANT 流水
 */
class RechargeOrderService extends BaseService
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
     * 充值划卡下单(订单+卡充值 事务性)
     *
     * @param array $data 订单数据,必须包含:
     *   - customer_id, department_id
     *   - items: [{item_id, item_name, quantity, unit_price, total_price, extra_data: {card_id, recharge_amount, bonus_amount}}]
     *   - payment_method: cash/wechat/alipay/bank
     *   - total_amount, paid_amount
     *   - 可选: performances, person_counts, remark
     * @return array ['order' => CashierOrder, 'cards' => CustomerCard[]]
     */
    public function create(array $data): array
    {
        try {
            // 强制 consume_type = recharge
            $data['consume_type']   = 'recharge';
            $data['order_type']     = 'recharge';
            $data['payment_method'] = $data['payment_method'] ?? 'cash';
            $data['discount']       = $data['discount'] ?? 100;

            // 提取充值明细
            $items = $data['items'] ?? [];
            if (empty($items)) {
                throw new AdminException('充值明细不能为空');
            }
            if (empty($data['customer_id'])) {
                throw new AdminException('请选择顾客');
            }

            // 预校验:每个 item 必须含 card_id 和 recharge_amount
            $this->validateItems($items);

            return $this->transaction(function () use ($data, $items) {
                // 1. 创建收银订单(consume_type=recharge)
                $order = $this->orderService->save($data);
                if (empty($order)) {
                    throw new AdminException('创建订单失败');
                }
                $orderId  = $order->id;

                // 2. 遍历 items,调用 CustomerCardService::recharge() 充值
                $cards = [];
                foreach ($items as $item) {
                    $extraData      = $item['extra_data'] ?? [];
                    $cardId         = (string)($extraData['card_id'] ?? '');
                    $rechargeAmount = floatval($extraData['recharge_amount'] ?? 0);
                    $bonusAmount    = $extraData['bonus_amount'] ?? null;

                    if (empty($cardId)) {
                        throw new AdminException('充值明细缺少 card_id');
                    }

                    // 充值前快照(用于回滚)
                    $cardBefore = $this->cardDao->get($cardId);
                    if (empty($cardBefore)) {
                        throw new AdminException('会员卡不存在:' . $cardId);
                    }
                    $beforeBalance = floatval($cardBefore->balance);
                    $beforeBonus   = floatval($cardBefore->bonus_balance);

                    // 执行充值(支持 custom_bonus 覆盖)
                    $rechargeData = ['amount' => $rechargeAmount];
                    if ($bonusAmount !== null && is_numeric($bonusAmount)) {
                        $rechargeData['custom_bonus'] = floatval($bonusAmount);
                    }
                    $this->cardService->recharge($cardId, $rechargeData);

                    // 充值后快照
                    $cardAfter = $this->cardDao->get($cardId);
                    $afterBalance = floatval($cardAfter->balance);
                    $afterBonus   = floatval($cardAfter->bonus_balance);

                    // 回写 CashierOrderItem.extra_data
                    $newExtraData = array_merge($extraData, [
                        'card_id'         => $cardId,
                        'card_no'         => $cardAfter->card_no,
                        'card_name'       => $cardAfter->definition?->card_name ?? '',
                        'card_type'       => intval($cardAfter->card_type),
                        'recharge_amount' => $rechargeAmount,
                        'bonus_amount'    => $afterBonus - $beforeBonus,
                        'before_balance'  => $beforeBalance,
                        'after_balance'   => $afterBalance,
                        'before_bonus'    => $beforeBonus,
                        'after_bonus'     => $afterBonus,
                        'order_id'        => $orderId,
                    ]);

                    // 找到刚创建的 order_item 并回写 extra_data
                    $itemQuery = CashierOrderItem::where('order_id', $orderId);
                    $itemId = $item['item_id'] ?? $cardId;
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
     * 充值划卡改单(先回滚旧充值,再重新充值)
     *
     * @param string $id 订单ID
     * @param array $data 新订单数据(含 items/performances/person_counts)
     * @return array
     */
    public function update(string $id, array $data): array
    {
        try {
            $data['consume_type']   = 'recharge';
            $data['order_type']     = 'recharge';
            $data['payment_method'] = $data['payment_method'] ?? 'cash';
            $data['discount']       = $data['discount'] ?? 100;

            $newItems = $data['items'] ?? [];
            if (empty($newItems)) {
                throw new AdminException('充值明细不能为空');
            }
            $this->validateItems($newItems);

            return $this->transaction(function () use ($id, $data, $newItems) {
                // 1. 读取原订单 items,逐项还原卡充值(扣减之前充入的本金和赠金)
                $oldItems = CashierOrderItem::where('order_id', $id)->get();
                foreach ($oldItems as $oldItem) {
                    $this->rollbackRecharge($oldItem);
                }

                // 2. 调用 CashierOrderService::update() 重建订单(会先删除旧 items 再创建新 items)
                $order = $this->orderService->update($id, $data);
                if (empty($order)) {
                    throw new AdminException('更新订单失败');
                }
                $orderId = $order->id;

                // 3. 按新 items 重新执行充值
                $cards = [];
                foreach ($newItems as $item) {
                    $extraData      = $item['extra_data'] ?? [];
                    $cardId         = (string)($extraData['card_id'] ?? '');
                    $rechargeAmount = floatval($extraData['recharge_amount'] ?? 0);
                    $bonusAmount    = $extraData['bonus_amount'] ?? null;

                    if (empty($cardId)) {
                        throw new AdminException('充值明细缺少 card_id');
                    }

                    $cardBefore = $this->cardDao->get($cardId);
                    if (empty($cardBefore)) {
                        throw new AdminException('会员卡不存在:' . $cardId);
                    }
                    $beforeBalance = floatval($cardBefore->balance);
                    $beforeBonus   = floatval($cardBefore->bonus_balance);

                    $rechargeData = ['amount' => $rechargeAmount];
                    if ($bonusAmount !== null && is_numeric($bonusAmount)) {
                        $rechargeData['custom_bonus'] = floatval($bonusAmount);
                    }
                    $this->cardService->recharge($cardId, $rechargeData);

                    $cardAfter = $this->cardDao->get($cardId);
                    $afterBalance = floatval($cardAfter->balance);
                    $afterBonus   = floatval($cardAfter->bonus_balance);

                    $newExtraData = array_merge($extraData, [
                        'card_id'         => $cardId,
                        'card_no'         => $cardAfter->card_no,
                        'card_name'       => $cardAfter->definition?->card_name ?? '',
                        'card_type'       => intval($cardAfter->card_type),
                        'recharge_amount' => $rechargeAmount,
                        'bonus_amount'    => $afterBonus - $beforeBonus,
                        'before_balance'  => $beforeBalance,
                        'after_balance'   => $afterBalance,
                        'before_bonus'    => $beforeBonus,
                        'after_bonus'     => $afterBonus,
                        'order_id'        => $orderId,
                    ]);

                    $itemQuery = CashierOrderItem::where('order_id', $orderId);
                    $itemId = $item['item_id'] ?? $cardId;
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
     * 获取顾客可充值的充值卡列表(card_type=1, status=2)
     * - 仅充值卡类型(card_type=1)
     * - 仅正常状态(status=2)且未过期的卡
     * - 排除父子卡关系中的子卡(仅返回主卡)
     *
     * @param string $customerId
     * @return array
     */
    public function getCustomerRechargeCards(string $customerId): array
    {
        try {
            if (empty($customerId)) {
                throw new AdminException('顾客ID不能为空');
            }

            $now = time();
            $cards = CustomerCard::with([
                'definition' => function ($q) {
                    $q->select(['id', 'card_name', 'card_type', 'valid_days', 'bonus_rule']);
                },
            ])
                ->where('cust_id', $customerId)
                ->where('card_type', 1)   // 仅充值卡
                ->where('status', 2)      // 仅正常状态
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
     * 校验充值明细数据完整性
     *
     * @param array $items
     */
    private function validateItems(array $items): void
    {
        foreach ($items as $idx => $item) {
            $extraData      = $item['extra_data'] ?? [];
            $cardId         = $extraData['card_id'] ?? '';
            $rechargeAmount = floatval($extraData['recharge_amount'] ?? 0);

            if (empty($cardId)) {
                throw new AdminException("第" . ($idx + 1) . "项缺少 card_id");
            }
            if ($rechargeAmount <= 0) {
                throw new AdminException("第" . ($idx + 1) . "项充值金额必须大于 0");
            }
        }
    }

    /**
     * 回滚单次充值(改单时调用)
     *
     * 策略:依据 extra_data 中的充值快照,将卡数据还原到充值前状态
     * - 扣减之前充入的本金(recharge_amount)
     * - 扣减之前充入的赠金(bonus_amount)
     * - 记录 RECHARGE_ROLLBACK 流水
     *
     * @param CashierOrderItem $oldItem
     */
    private function rollbackRecharge(CashierOrderItem $oldItem): void
    {
        $extraData = $oldItem->extra_data ?? [];
        if (empty($extraData)) {
            return;
        }
        $cardId = (string)($extraData['card_id'] ?? '');
        if (empty($cardId)) {
            return;
        }

        $rechargeAmount = floatval($extraData['recharge_amount'] ?? 0);
        $bonusAmount    = floatval($extraData['bonus_amount'] ?? 0);

        $card = $this->cardDao->get($cardId);
        if (empty($card)) {
            // 卡已不存在,跳过回滚
            return;
        }

        // 反向操作:扣减之前充入的本金和赠金
        $beforeBalance = floatval($card->balance);
        $beforeBonus   = floatval($card->bonus_balance);

        $card->balance       = $beforeBalance - $rechargeAmount;
        $card->bonus_balance = $beforeBonus - $bonusAmount;
        $card->save();

        // 记录回滚流水
        CardTransLog::create([
            'card_id'        => $cardId,
            'tenant_id'      => $card->tenant_id,
            'change_type'    => 'RECHARGE_ROLLBACK',
            'amount'         => -$rechargeAmount,
            'bonus_amount'   => -$bonusAmount,
            'before_balance' => $beforeBalance,
            'after_balance'  => floatval($card->balance),
            'before_bonus'   => $beforeBonus,
            'after_bonus'    => floatval($card->bonus_balance),
            'related_id'     => $oldItem->order_id,
            'related_type'   => 'cashier_order',
            'remark'         => '改单回滚:充值返还 ' . $rechargeAmount . ' 元,赠金返还 ' . $bonusAmount . ' 元',
        ]);
    }
}
