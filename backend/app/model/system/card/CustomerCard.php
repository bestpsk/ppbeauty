<?php
declare(strict_types=1);

namespace app\model\system\card;

use core\foundation\base\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 顾客持卡模型
 *
 * 记录顾客持有的卡信息、余额、状态等
 *
 * @author Mr.April
 * @since  1.0
 */
class CustomerCard extends BaseModel
{
    use SoftDeletes;

    protected $primaryKey = 'id';

    protected $table = 'biz_customer_card';

    protected $appends = ['created_date', 'updated_date', 'def_name', 'status_text', 'open_date', 'expire_date'];

    protected $fillable = [
        'id',
        'tenant_id',
        'cust_id',
        'def_id',
        'card_no',
        'parent_card_id',
        'card_type',
        'balance',
        'bonus_balance',
        'freeze_amount',
        'status',
        'open_time',
        'expire_time',
        'last_used_time',
        'sales_emp_id',
        'store_id',
        'source_type',
        'card_config',
        'closed_reason',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
        'deleted_at',
        'remark',
    ];

    protected $casts = [
        'id'              => 'string',
        'tenant_id'       => 'string',
        'cust_id'         => 'string',
        'def_id'          => 'string',
        'parent_card_id'  => 'string',
        'card_type'       => 'integer',
        'balance'         => 'decimal:2',
        'bonus_balance'   => 'decimal:2',
        'freeze_amount'   => 'decimal:2',
        'status'          => 'integer',
        'open_time'       => 'integer',
        'expire_time'     => 'integer',
        'last_used_time'  => 'integer',
        'sales_emp_id'    => 'string',
        'store_id'        => 'string',
        'source_type'     => 'integer',
        'card_config'     => 'json',
        'created_by'      => 'string',
        'updated_by'      => 'string',
    ];

    /**
     * 关联卡种定义
     */
    public function definition()
    {
        return $this->belongsTo(CardDefinition::class, 'def_id', 'id');
    }

    /**
     * 关联卡服务次数
     */
    public function serviceItems()
    {
        return $this->hasMany(CardServiceItem::class, 'card_id', 'id');
    }

    /**
     * 关联卡产品额度
     */
    public function productItems()
    {
        return $this->hasMany(CardProductItem::class, 'card_id', 'id');
    }

    /**
     * 关联卡部门权限
     */
    public function deptAccessList()
    {
        return $this->hasMany(CardDeptAccess::class, 'card_id', 'id');
    }

    /**
     * 关联卡交易流水
     */
    public function transLogs()
    {
        return $this->hasMany(CardTransLog::class, 'card_id', 'id');
    }

    /**
     * 关联父卡
     */
    public function parentCard()
    {
        return $this->belongsTo(CustomerCard::class, 'parent_card_id', 'id');
    }

    /**
     * 关联子卡
     */
    public function childCards()
    {
        return $this->hasMany(CustomerCard::class, 'parent_card_id', 'id');
    }

    public function getDefNameAttribute()
    {
        return $this->definition?->card_name;
    }

    public function getStatusTextAttribute()
    {
        $map = [
            1 => '待激活',
            2 => '正常',
            3 => '冻结',
            4 => '作废',
            5 => '退卡',
            6 => '过期',
        ];
        return $map[$this->status] ?? '未知';
    }

    public function getOpenDateAttribute(): ?string
    {
        $timestamp = $this->getRawOriginal('open_time');
        if (empty($timestamp)) {
            return null;
        }
        try {
            return \Carbon\Carbon::createFromTimestamp($timestamp)
                ->setTimezone(config('app.default_timezone'))
                ->format('Y-m-d H:i:s');
        } catch (\Exception $e) {
            return null;
        }
    }

    public function getExpireDateAttribute(): ?string
    {
        $timestamp = $this->getRawOriginal('expire_time');
        if (empty($timestamp)) {
            return null;
        }
        try {
            return \Carbon\Carbon::createFromTimestamp($timestamp)
                ->setTimezone(config('app.default_timezone'))
                ->format('Y-m-d H:i:s');
        } catch (\Exception $e) {
            return null;
        }
    }

    public function scopeCardNo($query, $value)
    {
        if (!empty($value)) {
            $query->where('card_no', $value);
        }
    }

    public function scopeCardType($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('card_type', $value);
        }
    }

    public function scopeStatus($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('status', $value);
        }
    }

    public function scopeCustId($query, $value)
    {
        if (!empty($value)) {
            $query->where('cust_id', $value);
        }
    }

    public function scopeDefId($query, $value)
    {
        if (!empty($value)) {
            $query->where('def_id', $value);
        }
    }
}
