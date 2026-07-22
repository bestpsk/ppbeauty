<?php
declare(strict_types=1);

namespace app\service\admin\cashier\open;

use app\model\system\card\CardDefItem;
use app\model\system\card\CardDefinition;
use app\model\system\cashier\CashierOrderItem;
use app\service\admin\cashier\cashier\CashierOrderService;
use app\service\admin\member\card\CustomerCardService;
use core\foundation\base\BaseService;
use core\foundation\exception\handler\AdminException;

/**
 * 开卡订单编排服务
 *
 * 在单个事务中完成"创建收银订单 + 开卡"的完整流程:
 * 1. 调用 CashierOrderService::save() 创建订单(consume_type=open_card)
 * 2. 遍历订单 items,对每个卡种调用 CustomerCardService::openCard() 创建会员卡
 * 3. 回写 CashierOrderItem.extra_data.card_id 关联订单与卡
 */
class OpenCardOrderService extends BaseService
{
    protected CashierOrderService $orderService;
    protected CustomerCardService $cardService;

    public function __construct(
        CashierOrderService $orderService,
        CustomerCardService $cardService
    ) {
        $this->orderService = $orderService;
        $this->cardService  = $cardService;
    }

    /**
     * 开卡下单(订单+开卡 事务性)
     *
     * @param array $data 开卡订单数据(含 items/performances/person_counts)
     * @return array ['order' => CashierOrder, 'cards' => CustomerCard[]]
     */
    public function create(array $data): array
    {
        try {
            // 强制 consume_type = open_card
            $data['consume_type'] = 'open_card';

            // 提取 items(开卡明细),CashierOrderService::save() 会消费 items
            $items = $data['items'] ?? [];
            if (empty($items)) {
                throw new AdminException('开卡明细不能为空');
            }

            // 校验顾客
            if (empty($data['customer_id'])) {
                throw new AdminException('请选择顾客');
            }

            return $this->transaction(function () use ($data, $items) {
                // 1. 创建收银订单
                $order = $this->orderService->save($data);
                if (empty($order)) {
                    throw new AdminException('创建订单失败');
                }
                $orderId   = $order->id;
                $tenantId  = $order->tenant_id;
                $storeId   = $order->store_id;

                // 2. 遍历 items,根据 is_free_card 分别调用 openCard / openFreeCard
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

                        // 透传规则字段到 openFreeCard()，供其存入 card_config JSON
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

                        // 可选：沉淀为卡种定义模板
                        if (!empty($extraData['save_as_definition'])) {
                            $defId = $this->createCardDefinitionFromFreeCard($cardData, $tenantId);
                            // 回写 def_id 到持卡表
                            $card->def_id = $defId;
                            $card->save();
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

                    // 3. 回写 CashierOrderItem.extra_data.card_id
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

                return ['order' => $order, 'cards' => $cards];
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 获取开卡可用卡种选项(含 items 关联)
     *
     * @return \Illuminate\Support\Collection
     */
    public function getCardOptions(): \Illuminate\Support\Collection
    {
        $query = CardDefinition::with(['items.service', 'items.product'])
            ->where('enabled', 1)
            ->orderBy('sort')
            ->orderBy('card_type');

        return $query->get();
    }

    /**
     * 将自由组卡数据沉淀为新的卡种定义模板
     *
     * 保存完整规则字段（与卡种定义页一致），包括：
     * - 基础信息：card_type, card_name, card_code, sale_price, original_price, valid_days
     * - 充值卡专属：discount_rate, min_recharge_limit, is_prohibit_discount_modify, bonus_rule
     * - 时效卡专属：use_rule_type, project_bind_type, max_use_count, use_interval
     * - 通用规则：auto_activate, allow_transfer, is_limit_once, is_expire_invalid, is_gift_forbidden, is_modifiable, is_add_new_item_forbidden
     * - 适用范围：sale_department_ids, consume_department_ids, sale_store_ids, consume_store_ids
     * - 描述：description
     *
     * @param array $cardData openFreeCard() 使用的卡数据
     * @param int|string $tenantId 租户ID
     * @return string 新创建的卡种定义ID
     */
    private function createCardDefinitionFromFreeCard(array $cardData, $tenantId): string
    {
        // 生成卡种编码（如未传入则基于时间戳）
        $cardCode = $cardData['card_code'] ?? ('FREE' . date('Ymd') . substr((string)time(), -4));

        // 1. 构建卡种定义数据（含完整规则字段）
        $defData = [
            'tenant_id'                 => $tenantId,
            'card_type'                 => intval($cardData['card_type'] ?? 0),
            'card_name'                 => $cardData['card_name'] ?? '自由组卡模板',
            'card_code'                 => $cardCode,
            'sale_price'                => floatval($cardData['sale_price'] ?? 0),
            'original_price'            => floatval($cardData['original_price'] ?? $cardData['sale_price'] ?? 0),
            'valid_days'                => intval($cardData['valid_days'] ?? 365),
            'enabled'                   => 1,
            'auto_activate'             => intval($cardData['auto_activate'] ?? 1),
            'is_modifiable'             => intval($cardData['is_modifiable'] ?? 1),
            'allow_transfer'            => intval($cardData['allow_transfer'] ?? 0),
            'is_limit_once'             => intval($cardData['is_limit_once'] ?? 0),
            'is_expire_invalid'         => intval($cardData['is_expire_invalid'] ?? 0),
            'is_gift_forbidden'         => intval($cardData['is_gift_forbidden'] ?? 0),
            'is_add_new_item_forbidden' => intval($cardData['is_add_new_item_forbidden'] ?? 0),
            'sort'                      => 0,
        ];

        // 卡类型专属字段
        $cardType = intval($cardData['card_type'] ?? 0);
        if ($cardType === 1) {
            // 充值卡专属
            $defData['discount_rate']              = floatval($cardData['discount_rate'] ?? 1);
            $defData['min_recharge_limit']         = floatval($cardData['min_recharge_limit'] ?? 0);
            $defData['is_prohibit_discount_modify'] = intval($cardData['is_prohibit_discount_modify'] ?? 0);
            $defData['bonus_rule']                 = $cardData['bonus_rule'] ?? null;
        }
        if ($cardType === 4) {
            // 时效卡专属
            $defData['use_rule_type']     = intval($cardData['use_rule_type'] ?? 1);
            $defData['project_bind_type'] = intval($cardData['project_bind_type'] ?? 1);
            $defData['max_use_count']     = intval($cardData['max_use_count'] ?? 0);
            $defData['use_interval']      = intval($cardData['use_interval'] ?? 0);
        }

        // 适用范围（JSON 字段）
        $jsonFields = ['sale_department_ids', 'consume_department_ids', 'sale_store_ids', 'consume_store_ids'];
        foreach ($jsonFields as $field) {
            if (isset($cardData[$field])) {
                $defData[$field] = $cardData[$field];
            }
        }

        // 描述
        if (isset($cardData['description'])) {
            $defData['description'] = $cardData['description'];
        }

        $definition = CardDefinition::create($defData);
        $defId = $definition->id;

        // 2. 创建卡种子项（沿用自由组卡的 items 数据结构）
        $items = $cardData['items'] ?? [];
        foreach ($items as $item) {
            $itemType = intval($item['item_type'] ?? 0);
            CardDefItem::create([
                'tenant_id'      => $tenantId,
                'def_id'         => $defId,
                'item_type'      => $itemType,
                'service_id'     => $item['service_id'] ?? null,
                'product_id'     => $item['product_id'] ?? null,
                'times'          => intval($item['times'] ?? 0),
                'qty'            => intval($item['qty'] ?? 0),
                'settle_price'   => floatval($item['settle_price'] ?? 0),
                'balance_amount' => floatval($item['balance_amount'] ?? 0),
                'dept_id'        => $item['dept_id'] ?? null,
                'limit_times'    => intval($item['limit_times'] ?? 0),
                'sort'           => 0,
            ]);
        }

        return (string)$defId;
    }
}
