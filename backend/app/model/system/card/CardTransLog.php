<?php
declare(strict_types=1);

namespace app\model\system\card;

use core\foundation\base\BaseModel;

/**
 * 卡项交易流水模型
 *
 * 记录卡项的充值、消费、退卡等交易流水
 *
 * @author Mr.April
 * @since  1.0
 */
class CardTransLog extends BaseModel
{
    /**
     * 流水表只追加不更新，禁用 updated_at（表结构只有 created_at）
     */
    const UPDATED_AT = null;

    protected $primaryKey = 'id';

    protected $table = 'biz_card_trans_log';

    protected $appends = ['created_date'];

    protected $fillable = [
        'id',
        'tenant_id',
        'card_id',
        'change_type',
        'amount',
        'bonus_amount',
        'times_change',
        'service_id',
        'product_id',
        'dept_id',
        'related_id',
        'related_type',
        'operator_id',
        'before_balance',
        'after_balance',
        'before_bonus',
        'after_bonus',
        'created_at',
        'remark',
    ];

    protected $casts = [
        'id'             => 'string',
        'tenant_id'      => 'string',
        'card_id'        => 'string',
        'amount'         => 'decimal:2',
        'bonus_amount'   => 'decimal:2',
        'times_change'   => 'integer',
        'service_id'     => 'string',
        'product_id'     => 'string',
        'dept_id'        => 'string',
        'related_id'     => 'string',
        'operator_id'    => 'string',
        'before_balance' => 'decimal:2',
        'after_balance'  => 'decimal:2',
        'before_bonus'   => 'decimal:2',
        'after_bonus'    => 'decimal:2',
    ];

    /**
     * 关联顾客持卡
     */
    public function card()
    {
        return $this->belongsTo(CustomerCard::class, 'card_id', 'id');
    }

    public function scopeCardId($query, $value)
    {
        if (!empty($value)) {
            $query->where('card_id', $value);
        }
    }

    public function scopeChangeType($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('change_type', $value);
        }
    }
}
