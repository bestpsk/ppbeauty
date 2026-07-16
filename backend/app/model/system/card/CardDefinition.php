<?php
declare(strict_types=1);

namespace app\model\system\card;

use core\foundation\base\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 卡种定义模型
 *
 * 定义卡种的基本信息、价格、有效期等
 *
 * @author Mr.April
 * @since  1.0
 */
class CardDefinition extends BaseModel
{
    use SoftDeletes;

    protected $primaryKey = 'id';

    protected $table = 'biz_card_definition';

    protected $appends = ['created_date', 'updated_date', 'name'];

    protected $fillable = [
        'id',
        'tenant_id',
        'card_type',
        'card_name',
        'card_code',
        'card_icon',
        'sale_price',
        'original_price',
        'valid_days',
        'expire_type',
        'expire_months',
        'expire_date',
        'discount_rate',
        'min_recharge_limit',
        'bonus_rule',
        'auto_activate',
        'allow_transfer',
        'is_modifiable',
        'is_limit_once',
        'is_expire_invalid',
        'is_prohibit_discount_modify',
        'is_add_new_item_forbidden',
        'is_gift_forbidden',
        'use_rule_type',
        'max_use_count',
        'use_interval',
        'project_bind_type',
        'sale_department_ids',
        'consume_department_ids',
        'sale_store_ids',
        'consume_store_ids',
        'description',
        'sort',
        'enabled',
        'online_time',
        'offline_time',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
        'deleted_at',
        'remark',
    ];

    protected $casts = [
        'id'                     => 'string',
        'tenant_id'              => 'string',
        'card_type'              => 'integer',
        'sale_price'             => 'decimal:2',
        'original_price'         => 'decimal:2',
        'valid_days'             => 'integer',
        'expire_type'            => 'integer',
        'expire_months'          => 'integer',
        'discount_rate'          => 'decimal:2',
        'min_recharge_limit'     => 'decimal:2',
        'bonus_rule'             => 'json',
        'auto_activate'          => 'integer',
        'allow_transfer'         => 'integer',
        'is_modifiable'          => 'integer',
        'is_limit_once'          => 'integer',
        'is_expire_invalid'      => 'integer',
        'is_prohibit_discount_modify' => 'integer',
        'is_add_new_item_forbidden'   => 'integer',
        'is_gift_forbidden'      => 'integer',
        'use_rule_type'          => 'integer',
        'max_use_count'          => 'integer',
        'use_interval'           => 'integer',
        'project_bind_type'      => 'integer',
        'sale_department_ids'    => 'json',
        'consume_department_ids' => 'json',
        'sale_store_ids'         => 'json',
        'consume_store_ids'      => 'json',
        'sort'                   => 'integer',
        'enabled'                => 'integer',
        'online_time'            => 'integer',
        'offline_time'           => 'integer',
        'created_by'             => 'string',
        'updated_by'             => 'string',
    ];

    /**
     * 名称访问器（供 formatSelect 使用）
     */
    public function getNameAttribute(): string
    {
        return $this->attributes['card_name'] ?? '';
    }

    /**
     * 关联卡种内容项
     */
    public function items()
    {
        return $this->hasMany(CardDefItem::class, 'def_id', 'id');
    }

    /**
     * 关联卡种项目绑定（时效卡）
     */
    public function binds()
    {
        return $this->hasMany(CardDefBind::class, 'def_id', 'id');
    }

    /**
     * 关联顾客持卡
     */
    public function customerCards()
    {
        return $this->hasMany(CustomerCard::class, 'def_id', 'id');
    }

    public function scopeCardType($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('card_type', $value);
        }
    }

    public function scopeCardName($query, $value)
    {
        if (!empty($value)) {
            $query->where('card_name', 'like', '%' . $value . '%');
        }
    }

    public function scopeCardCode($query, $value)
    {
        if (!empty($value)) {
            $query->where('card_code', 'like', '%' . $value . '%');
        }
    }

    public function scopeEnabled($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('enabled', $value);
        }
    }
}
