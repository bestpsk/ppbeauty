<?php
declare(strict_types=1);

namespace app\service\admin\member\card;

use app\dao\system\card\CustomerCardDao;
use app\model\system\card\CardDefItem;
use app\model\system\card\CardServiceItem;
use app\model\system\card\CardProductItem;
use app\model\system\card\CardDeptAccess;
use app\model\system\card\CardTransLog;
use app\model\system\card\CustomerCard;
use app\model\system\service\Service;
use app\model\system\product\Product;
use core\business\tenant\context\TenantContext;
use core\foundation\base\BaseService;
use core\foundation\exception\handler\AdminException;

/**
 * 顾客持卡服务层
 *
 * 核心业务逻辑：开卡、充值、耗卡、退卡、冻结
 */
class CustomerCardService extends BaseService
{
    public function __construct(CustomerCardDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * 获取持卡详情（含关联数据）
     */
    public function getDetail(string $id): ?\Illuminate\Database\Eloquent\Model
    {
        return $this->dao->get($id, ['*'], [
            'definition', 'serviceItems.service', 'productItems.product',
            'deptAccessList', 'childCards',
        ]);
    }

    /**
     * 开卡（核心方法）
     */
    public function openCard(array $data): CustomerCard
    {
        try {
            return $this->transaction(function () use ($data) {
                // 校验顾客ID
                if (empty($data['cust_id'])) {
                    throw new AdminException('请选择顾客');
                }

                // 显式注入 tenant_id
                if (empty($data['tenant_id']) && TenantContext::isInitialized()) {
                    $data['tenant_id'] = TenantContext::getTenantId();
                }
                $tenantId = $data['tenant_id'];

                // 查询卡种定义
                $defId = $data['def_id'];
                $definitionDao = new \app\dao\system\card\CardDefinitionDao();
                $definition = $definitionDao->get($defId);
                if (empty($definition)) {
                    throw new AdminException('卡种定义不存在');
                }
                if (!$definition->enabled) {
                    throw new AdminException('该卡种已停用');
                }

                // 生成卡号
                if (empty($data['card_no'])) {
                    $data['card_no'] = $this->generateCardNo();
                }

                // 设置基本字段
                $data['card_type'] = $definition->card_type;
                $data['balance'] = 0;
                $data['bonus_balance'] = 0;
                $data['freeze_amount'] = 0;
                $data['status'] = $definition->auto_activate ? 2 : 1;
                $data['open_time'] = time();
                $data['expire_time'] = time() + ($definition->valid_days * 86400);
                $data['source_type'] = 1; // 直接购买

                // 获取 items
                $items = CardDefItem::where('def_id', $defId)->get();

                // 按卡类型处理
                switch ($definition->card_type) {
                    case 1: // 充值卡
                        $data['balance'] = $definition->sale_price;
                        // 计算赠金
                        $bonusRule = $definition->bonus_rule;
                        if (!empty($bonusRule) && is_array($bonusRule)) {
                            $threshold = $bonusRule['threshold'] ?? 0;
                            $bonusAmount = $bonusRule['bonus_amount'] ?? 0;
                            if ($threshold > 0 && $definition->sale_price >= $threshold && $bonusAmount > 0) {
                                $data['bonus_balance'] = $bonusAmount;
                            }
                        }
                        break;

                    case 2: // 疗程卡
                        // 不设余额，创建服务次数项
                        break;

                    case 3: // 套餐卡
                        // 不设主卡余额，子项分别处理
                        break;

                    case 4: // 时效卡
                        // 不设余额，创建部门权限项
                        break;
                }

                // 保存主卡
                $model = $this->dao->save($data);
                if (empty($model)) {
                    throw new AdminException('开卡失败');
                }
                $cardId = $model->id;

                // 创建子表记录
                switch ($definition->card_type) {
                    case 2: // 疗程卡 - 创建服务次数项
                        foreach ($items as $item) {
                            if ($item->item_type === 1 && $item->service_id) {
                                CardServiceItem::create([
                                    'tenant_id'     => $tenantId,
                                    'card_id'       => $cardId,
                                    'service_id'    => $item->service_id,
                                    'total_times'   => $item->times,
                                    'remain_times'  => $item->times,
                                    'settle_price'  => $item->settle_price,
                                ]);
                            }
                        }
                        break;

                    case 3: // 套餐卡 - 创建服务项+产品项+子余额卡
                        foreach ($items as $item) {
                            if ($item->item_type === 1 && $item->service_id) {
                                CardServiceItem::create([
                                    'tenant_id'     => $tenantId,
                                    'card_id'       => $cardId,
                                    'service_id'    => $item->service_id,
                                    'total_times'   => $item->times,
                                    'remain_times'  => $item->times,
                                    'settle_price'  => $item->settle_price,
                                ]);
                            }
                            if ($item->item_type === 2 && $item->product_id) {
                                CardProductItem::create([
                                    'tenant_id'     => $tenantId,
                                    'card_id'       => $cardId,
                                    'product_id'    => $item->product_id,
                                    'total_qty'     => $item->qty,
                                    'remain_qty'    => $item->qty,
                                    'settle_price'  => $item->settle_price,
                                    'claimed'       => 0,
                                ]);
                            }
                            if ($item->item_type === 3 && $item->balance_amount > 0) {
                                // 创建子余额卡（充值卡类型）
                                CustomerCard::create([
                                    'tenant_id'      => $tenantId,
                                    'def_id'         => $defId,
                                    'card_no'        => $this->generateCardNo(),
                                    'parent_card_id' => $cardId,
                                    'card_type'      => 1, // 子充值卡
                                    'balance'        => $item->balance_amount,
                                    'bonus_balance'  => 0,
                                    'status'         => $definition->auto_activate ? 2 : 1,
                                    'open_time'      => time(),
                                    'expire_time'    => time() + ($definition->valid_days * 86400),
                                    'source_type'    => 2, // 套餐拆分
                                    'store_id'       => $data['store_id'] ?? null,
                                    'sales_emp_id'   => $data['sales_emp_id'] ?? null,
                                ]);
                            }
                        }
                        break;

                    case 4: // 时效卡 - 创建部门权限项
                        foreach ($items as $item) {
                            if ($item->item_type === 4 && $item->dept_id) {
                                CardDeptAccess::create([
                                    'tenant_id'    => $tenantId,
                                    'card_id'      => $cardId,
                                    'dept_id'      => $item->dept_id,
                                    'limit_times'  => $item->limit_times,
                                    'used_times'   => 0,
                                ]);
                            }
                        }
                        break;
                }

                // 记录 OPEN_CARD 流水
                $this->recordLog([
                    'card_id'        => $cardId,
                    'tenant_id'      => $tenantId,
                    'change_type'    => 'OPEN_CARD',
                    'amount'         => $definition->sale_price,
                    'before_balance' => 0,
                    'after_balance'  => $data['balance'] ?? 0,
                    'before_bonus'   => 0,
                    'after_bonus'    => $data['bonus_balance'] ?? 0,
                    'remark'         => '开卡：' . $definition->card_name,
                ]);

                // 如果有赠金，记录 BONUS_GRANT 流水
                if (!empty($data['bonus_balance']) && $data['bonus_balance'] > 0) {
                    $this->recordLog([
                        'card_id'        => $cardId,
                        'tenant_id'      => $tenantId,
                        'change_type'    => 'BONUS_GRANT',
                        'bonus_amount'   => $data['bonus_balance'],
                        'before_balance' => $data['balance'] ?? 0,
                        'after_balance'  => $data['balance'] ?? 0,
                        'before_bonus'   => 0,
                        'after_bonus'    => $data['bonus_balance'],
                        'remark'         => '开卡赠送赠金',
                    ]);
                }

                return $model;
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 充值（仅充值卡）
     */
    public function recharge(string $cardId, array $data): void
    {
        try {
            $this->transaction(function () use ($cardId, $data) {
                $card = $this->dao->get($cardId);
                if (empty($card)) {
                    throw new AdminException('持卡记录不存在');
                }
                if ($card->card_type != 1) {
                    throw new AdminException('只有充值卡才能充值');
                }
                if ($card->status != 2) {
                    throw new AdminException('只有正常状态的卡才能充值');
                }

                $amount = floatval($data['amount'] ?? 0);
                if ($amount <= 0) {
                    throw new AdminException('充值金额必须大于0');
                }

                $beforeBalance = floatval($card->balance);
                $beforeBonus = floatval($card->bonus_balance);
                $bonusAmount = 0;

                // 计算赠金
                $definition = $card->definition;
                if ($definition && !empty($definition->bonus_rule)) {
                    $bonusRule = is_array($definition->bonus_rule)
                        ? $definition->bonus_rule
                        : json_decode($definition->bonus_rule, true);
                    if (!empty($bonusRule)) {
                        $threshold = floatval($bonusRule['threshold'] ?? 0);
                        $bonus = floatval($bonusRule['bonus_amount'] ?? 0);
                        if ($threshold > 0 && $amount >= $threshold && $bonus > 0) {
                            $bonusAmount = $bonus;
                        }
                    }
                }

                // 更新余额
                $card->balance = $beforeBalance + $amount;
                $card->bonus_balance = $beforeBonus + $bonusAmount;
                $card->last_used_time = time();
                $card->save();

                // 记录 RECHARGE 流水
                $this->recordLog([
                    'card_id'        => $cardId,
                    'tenant_id'      => $card->tenant_id,
                    'change_type'    => 'RECHARGE',
                    'amount'         => $amount,
                    'before_balance' => $beforeBalance,
                    'after_balance'  => $card->balance,
                    'before_bonus'   => $beforeBonus,
                    'after_bonus'    => $card->bonus_balance,
                    'remark'         => '充值：' . $amount . '元',
                ]);

                // 赠金流水
                if ($bonusAmount > 0) {
                    $this->recordLog([
                        'card_id'        => $cardId,
                        'tenant_id'      => $card->tenant_id,
                        'change_type'    => 'BONUS_GRANT',
                        'bonus_amount'   => $bonusAmount,
                        'before_balance' => $card->balance,
                        'after_balance'  => $card->balance,
                        'before_bonus'   => $beforeBonus,
                        'after_bonus'    => $card->bonus_balance,
                        'remark'         => '充值赠送赠金：' . $bonusAmount . '元',
                    ]);
                }
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 冻结卡
     */
    public function freeze(string $cardId, string $reason = ''): void
    {
        try {
            $card = $this->dao->get($cardId);
            if (empty($card)) {
                throw new AdminException('持卡记录不存在');
            }
            if ($card->status != 2) {
                throw new AdminException('只有正常状态的卡才能冻结');
            }

            $beforeBalance = floatval($card->balance);
            $beforeBonus = floatval($card->bonus_balance);

            $card->status = 3;
            $card->closed_reason = $reason;
            $card->save();

            $this->recordLog([
                'card_id'        => $cardId,
                'tenant_id'      => $card->tenant_id,
                'change_type'    => 'FREEZE',
                'before_balance' => $beforeBalance,
                'after_balance'  => $beforeBalance,
                'before_bonus'   => $beforeBonus,
                'after_bonus'    => $beforeBonus,
                'remark'         => '冻结原因：' . ($reason ?: '无'),
            ]);
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 解冻卡
     */
    public function unfreeze(string $cardId): void
    {
        try {
            $card = $this->dao->get($cardId);
            if (empty($card)) {
                throw new AdminException('持卡记录不存在');
            }
            if ($card->status != 3) {
                throw new AdminException('只有冻结状态的卡才能解冻');
            }

            $beforeBalance = floatval($card->balance);
            $beforeBonus = floatval($card->bonus_balance);

            $card->status = 2;
            $card->closed_reason = null;
            $card->save();

            $this->recordLog([
                'card_id'        => $cardId,
                'tenant_id'      => $card->tenant_id,
                'change_type'    => 'UNFREEZE',
                'before_balance' => $beforeBalance,
                'after_balance'  => $beforeBalance,
                'before_bonus'   => $beforeBonus,
                'after_bonus'    => $beforeBonus,
                'remark'         => '解冻',
            ]);
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 退卡核算（仅计算，不执行）
     */
    public function refundCalc(string $cardId): array
    {
        $card = $this->dao->get($cardId);
        if (empty($card)) {
            throw new AdminException('持卡记录不存在');
        }
        if (!in_array($card->status, [2, 3])) {
            throw new AdminException('只有正常或冻结状态的卡才能退卡');
        }

        $definition = $card->definition;
        $refundAmount = 0;
        $details = [];

        switch ($card->card_type) {
            case 1: // 充值卡
                $balance = floatval($card->balance);
                $bonusBalance = floatval($card->bonus_balance);
                $refundAmount = max(0, $balance);
                $details = [
                    'balance'      => $balance,
                    'bonus_balance' => $bonusBalance,
                    'note'         => '赠金(' . $bonusBalance . '元)清零，不予退还',
                ];
                break;

            case 2: // 疗程卡
                $salePrice = floatval($definition->sale_price);
                $consumedAmount = 0;
                $serviceItems = CardServiceItem::where('card_id', $cardId)->get();
                foreach ($serviceItems as $si) {
                    $usedTimes = $si->total_times - $si->remain_times;
                    $service = Service::find($si->service_id);
                    $standardPrice = $service ? floatval($service->standard_price) : floatval($si->settle_price);
                    $consumedAmount += $usedTimes * $standardPrice;
                }
                $refundAmount = max(0, $salePrice - $consumedAmount);
                $details = [
                    'sale_price'      => $salePrice,
                    'consumed_amount' => $consumedAmount,
                    'service_details' => $serviceItems->map(function ($si) {
                        $service = Service::find($si->service_id);
                        return [
                            'service_name'  => $service ? $service->name : '未知项目',
                            'total_times'   => $si->total_times,
                            'remain_times'  => $si->remain_times,
                            'used_times'    => $si->total_times - $si->remain_times,
                            'standard_price' => $service ? floatval($service->standard_price) : 0,
                        ];
                    })->toArray(),
                ];
                break;

            case 3: // 套餐卡
                $salePrice = floatval($definition->sale_price);
                $consumedAmount = 0;

                // 已做服务
                $serviceItems = CardServiceItem::where('card_id', $cardId)->get();
                $serviceDetails = [];
                foreach ($serviceItems as $si) {
                    $usedTimes = $si->total_times - $si->remain_times;
                    $service = Service::find($si->service_id);
                    $standardPrice = $service ? floatval($service->standard_price) : floatval($si->settle_price);
                    $consumed = $usedTimes * $standardPrice;
                    $consumedAmount += $consumed;
                    $serviceDetails[] = [
                        'service_name'   => $service ? $service->name : '未知项目',
                        'used_times'     => $usedTimes,
                        'standard_price' => $standardPrice,
                        'consumed'       => $consumed,
                    ];
                }

                // 已领产品
                $productItems = CardProductItem::where('card_id', $cardId)->get();
                $productDetails = [];
                foreach ($productItems as $pi) {
                    if ($pi->claimed) {
                        $product = Product::find($pi->product_id);
                        $salePriceProduct = $product ? floatval($product->sale_price) : floatval($pi->settle_price);
                        $consumedAmount += $salePriceProduct;
                        $productDetails[] = [
                            'product_name' => $product ? $product->name : '未知产品',
                            'sale_price'   => $salePriceProduct,
                            'claimed'      => true,
                        ];
                    }
                }

                // 子卡已用余额
                $childCards = CustomerCard::where('parent_card_id', $cardId)->get();
                $balanceUsed = 0;
                foreach ($childCards as $child) {
                    // 子卡原始余额 - 当前余额 = 已用余额
                    // 通过 OPEN_CARD 流水获取原始余额
                    $openLog = CardTransLog::where('card_id', $child->id)
                        ->where('change_type', 'OPEN_CARD')
                        ->first();
                    $originalBalance = $openLog ? floatval($openLog->after_balance) : 0;
                    $currentBalance = floatval($child->balance);
                    $used = $originalBalance - $currentBalance;
                    $consumedAmount += $used;
                    $balanceUsed += $used;
                }

                $refundAmount = max(0, $salePrice - $consumedAmount);
                $details = [
                    'sale_price'       => $salePrice,
                    'consumed_amount'  => $consumedAmount,
                    'service_details'  => $serviceDetails,
                    'product_details'  => $productDetails,
                    'balance_used'     => $balanceUsed,
                ];
                break;

            case 4: // 时效卡
                $salePrice = floatval($definition->sale_price);
                $totalDays = $definition->valid_days;
                $now = time();
                $remainingDays = $card->expire_time > $now
                    ? ceil(($card->expire_time - $now) / 86400)
                    : 0;
                $proportion = $totalDays > 0 ? $remainingDays / $totalDays : 0;
                $refundAmount = max(0, round($salePrice * $proportion, 2));
                $details = [
                    'sale_price'      => $salePrice,
                    'total_days'      => $totalDays,
                    'remaining_days'  => $remainingDays,
                    'proportion'      => round($proportion, 4),
                ];
                break;
        }

        return [
            'card_id'       => $cardId,
            'card_type'     => $card->card_type,
            'card_name'     => $definition ? $definition->card_name : '',
            'refund_amount' => round($refundAmount, 2),
            'details'       => $details,
        ];
    }

    /**
     * 执行退卡
     */
    public function executeRefund(string $cardId, string $reason = ''): void
    {
        try {
            $this->transaction(function () use ($cardId, $reason) {
                $card = $this->dao->get($cardId);
                if (empty($card)) {
                    throw new AdminException('持卡记录不存在');
                }
                if (!in_array($card->status, [2, 3])) {
                    throw new AdminException('只有正常或冻结状态的卡才能退卡');
                }

                $beforeBalance = floatval($card->balance);
                $beforeBonus = floatval($card->bonus_balance);

                // 更新状态
                $card->status = 5;
                $card->closed_reason = $reason;
                $card->balance = 0;
                $card->bonus_balance = 0;
                $card->save();

                // 套餐卡子卡全部作废
                if ($card->card_type == 3) {
                    $childCards = CustomerCard::where('parent_card_id', $cardId)->get();
                    foreach ($childCards as $child) {
                        $childBeforeBalance = floatval($child->balance);
                        $childBeforeBonus = floatval($child->bonus_balance);
                        $child->status = 4; // 作废
                        $child->balance = 0;
                        $child->bonus_balance = 0;
                        $child->closed_reason = '主卡退卡，子卡作废';
                        $child->save();

                        $this->recordLog([
                            'card_id'        => $child->id,
                            'tenant_id'      => $child->tenant_id,
                            'change_type'    => 'REFUND',
                            'amount'         => -$childBeforeBalance,
                            'bonus_amount'   => -$childBeforeBonus,
                            'before_balance' => $childBeforeBalance,
                            'after_balance'  => 0,
                            'before_bonus'   => $childBeforeBonus,
                            'after_bonus'    => 0,
                            'remark'         => '主卡退卡，子卡作废',
                        ]);
                    }
                }

                // 记录退卡流水
                $this->recordLog([
                    'card_id'        => $cardId,
                    'tenant_id'      => $card->tenant_id,
                    'change_type'    => 'REFUND',
                    'amount'         => -$beforeBalance,
                    'bonus_amount'   => -$beforeBonus,
                    'before_balance' => $beforeBalance,
                    'after_balance'  => 0,
                    'before_bonus'   => $beforeBonus,
                    'after_bonus'    => 0,
                    'remark'         => '退卡原因：' . ($reason ?: '无'),
                ]);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 充值卡消费扣款
     */
    public function consumeBalance(string $cardId, float $amount, ?string $relatedId = null, ?string $relatedType = null): void
    {
        try {
            $this->transaction(function () use ($cardId, $amount, $relatedId, $relatedType) {
                $card = $this->dao->get($cardId);
                if (empty($card)) {
                    throw new AdminException('持卡记录不存在');
                }
                if ($card->status != 2) {
                    throw new AdminException('只有正常状态的卡才能消费');
                }

                $balance = floatval($card->balance);
                $bonus = floatval($card->bonus_balance);
                $totalAvailable = $balance + $bonus;

                if ($totalAvailable < $amount) {
                    throw new AdminException('卡内余额不足，当前可用：' . $totalAvailable . '元');
                }

                $beforeBalance = $balance;
                $beforeBonus = $bonus;

                // 优先扣除赠金，不足再扣本金
                if ($bonus >= $amount) {
                    $card->bonus_balance = $bonus - $amount;
                } else {
                    $remaining = $amount - $bonus;
                    $card->bonus_balance = 0;
                    $card->balance = $balance - $remaining;
                }
                $card->last_used_time = time();
                $card->save();

                $this->recordLog([
                    'card_id'        => $cardId,
                    'tenant_id'      => $card->tenant_id,
                    'change_type'    => 'CONSUME_BALANCE',
                    'amount'         => -$amount,
                    'related_id'     => $relatedId,
                    'related_type'   => $relatedType,
                    'before_balance' => $beforeBalance,
                    'after_balance'  => floatval($card->balance),
                    'before_bonus'   => $beforeBonus,
                    'after_bonus'    => floatval($card->bonus_balance),
                    'remark'         => '余额消费：' . $amount . '元',
                ]);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 疗程卡/套餐卡扣次
     */
    public function consumeTimes(string $cardId, string $serviceId, int $times = 1, ?string $relatedId = null, ?string $relatedType = null): void
    {
        try {
            $this->transaction(function () use ($cardId, $serviceId, $times, $relatedId, $relatedType) {
                $card = $this->dao->get($cardId);
                if (empty($card)) {
                    throw new AdminException('持卡记录不存在');
                }
                if ($card->status != 2) {
                    throw new AdminException('只有正常状态的卡才能核销');
                }

                $serviceItem = CardServiceItem::where('card_id', $cardId)
                    ->where('service_id', $serviceId)
                    ->first();
                if (empty($serviceItem)) {
                    throw new AdminException('该卡不包含此服务项目');
                }
                if ($serviceItem->remain_times < $times) {
                    throw new AdminException('剩余次数不足，当前剩余：' . $serviceItem->remain_times . '次');
                }

                $serviceItem->remain_times -= $times;
                $serviceItem->save();

                $card->last_used_time = time();
                $card->save();

                $this->recordLog([
                    'card_id'        => $cardId,
                    'tenant_id'      => $card->tenant_id,
                    'change_type'    => 'CONSUME_TIMES',
                    'times_change'   => -$times,
                    'service_id'     => $serviceId,
                    'related_id'     => $relatedId,
                    'related_type'   => $relatedType,
                    'before_balance' => floatval($card->balance),
                    'after_balance'  => floatval($card->balance),
                    'before_bonus'   => floatval($card->bonus_balance),
                    'after_bonus'    => floatval($card->bonus_balance),
                    'remark'         => '次数核销：' . $times . '次',
                ]);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 套餐卡领取产品
     */
    public function consumeProduct(string $cardId, string $productId, ?string $relatedId = null, ?string $relatedType = null): void
    {
        try {
            $this->transaction(function () use ($cardId, $productId, $relatedId, $relatedType) {
                $card = $this->dao->get($cardId);
                if (empty($card)) {
                    throw new AdminException('持卡记录不存在');
                }
                if ($card->status != 2) {
                    throw new AdminException('只有正常状态的卡才能领取产品');
                }

                $productItem = CardProductItem::where('card_id', $cardId)
                    ->where('product_id', $productId)
                    ->first();
                if (empty($productItem)) {
                    throw new AdminException('该卡不包含此产品');
                }
                if ($productItem->remain_qty <= 0) {
                    throw new AdminException('产品已领取完毕');
                }
                if ($productItem->claimed) {
                    throw new AdminException('该产品已领取');
                }

                $productItem->remain_qty -= 1;
                $productItem->claimed = 1;
                $productItem->save();

                $card->last_used_time = time();
                $card->save();

                $this->recordLog([
                    'card_id'        => $cardId,
                    'tenant_id'      => $card->tenant_id,
                    'change_type'    => 'CONSUME_PRODUCT',
                    'product_id'     => $productId,
                    'related_id'     => $relatedId,
                    'related_type'   => $relatedType,
                    'before_balance' => floatval($card->balance),
                    'after_balance'  => floatval($card->balance),
                    'before_bonus'   => floatval($card->bonus_balance),
                    'after_bonus'    => floatval($card->bonus_balance),
                    'remark'         => '产品领取',
                ]);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 时效卡消费记录
     */
    public function consumeTimeLimit(string $cardId, string $deptId, ?string $relatedId = null, ?string $relatedType = null): void
    {
        try {
            $this->transaction(function () use ($cardId, $deptId, $relatedId, $relatedType) {
                $card = $this->dao->get($cardId);
                if (empty($card)) {
                    throw new AdminException('持卡记录不存在');
                }
                if ($card->status != 2) {
                    throw new AdminException('只有正常状态的卡才能核销');
                }

                $deptAccess = CardDeptAccess::where('card_id', $cardId)
                    ->where('dept_id', $deptId)
                    ->first();
                if (empty($deptAccess)) {
                    throw new AdminException('该卡不适用于此部门');
                }
                if ($deptAccess->limit_times > 0 && $deptAccess->used_times >= $deptAccess->limit_times) {
                    throw new AdminException('该部门使用次数已用完');
                }

                $deptAccess->used_times += 1;
                $deptAccess->save();

                $card->last_used_time = time();
                $card->save();

                $this->recordLog([
                    'card_id'        => $cardId,
                    'tenant_id'      => $card->tenant_id,
                    'change_type'    => 'CONSUME_TIMELIMIT',
                    'dept_id'        => $deptId,
                    'related_id'     => $relatedId,
                    'related_type'   => $relatedType,
                    'before_balance' => floatval($card->balance),
                    'after_balance'  => floatval($card->balance),
                    'before_bonus'   => floatval($card->bonus_balance),
                    'after_bonus'    => floatval($card->bonus_balance),
                    'remark'         => '时效卡消费',
                ]);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 生成卡号
     */
    private function generateCardNo(): string
    {
        $prefix = 'CARD' . date('Ymd');
        $attempts = 0;
        do {
            $random = str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
            $cardNo = $prefix . $random;
            $exists = CustomerCard::where('card_no', $cardNo)->exists();
            $attempts++;
        } while ($exists && $attempts < 10);

        if ($exists) {
            throw new AdminException('卡号生成失败，请稍后重试');
        }

        return $cardNo;
    }

    /**
     * 记录交易流水
     */
    private function recordLog(array $logData): CardTransLog
    {
        // 自动填充操作人
        if (empty($logData['operator_id'])) {
            try {
                $request = request();
                if ($request && method_exists($request, 'uid')) {
                    $logData['operator_id'] = $request->uid();
                }
            } catch (\Throwable $e) {
                // 忽略
            }
        }

        return CardTransLog::create($logData);
    }
}
