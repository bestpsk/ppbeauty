<?php
declare(strict_types=1);

namespace app\model\system\customer;

use core\foundation\base\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 会员等级配置模型
 *
 * 定义会员等级的升级规则、折扣、权益等
 */
class MemberLevel extends BaseModel
{
    use SoftDeletes;

    protected $primaryKey = 'id';

    protected $table = 'biz_member_level';

    protected $appends = ['created_date', 'updated_date', 'name'];

    protected $fillable = [
        'id',
        'tenant_id',
        'level_name',
        'upgrade_type',
        'upgrade_value',
        'discount_rate',
        'is_auto_upgrade',
        'is_auto_downgrade',
        'sort',
        'enabled',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
        'deleted_at',
        'remark',
    ];

    protected $casts = [
        'id'                 => 'string',
        'tenant_id'          => 'string',
        'upgrade_type'       => 'integer',
        'upgrade_value'      => 'decimal:2',
        'discount_rate'      => 'decimal:2',
        'is_auto_upgrade'    => 'integer',
        'is_auto_downgrade'  => 'integer',
        'sort'               => 'integer',
        'enabled'            => 'integer',
        'created_by'         => 'string',
        'updated_by'         => 'string',
    ];

    /**
     * 名称访问器（供 formatSelect 使用）
     */
    public function getNameAttribute(): string
    {
        return $this->attributes['level_name'] ?? '';
    }

    /**
     * 关联等级权益
     */
    public function benefits()
    {
        return $this->hasMany(MemberLevelBenefit::class, 'level_id', 'id');
    }

    /**
     * 关联顾客等级关联
     */
    public function customerLevels()
    {
        return $this->hasMany(CustomerMemberLevel::class, 'level_id', 'id');
    }

    public function scopeLevelName($query, $value)
    {
        if (!empty($value)) {
            $query->where('level_name', 'like', '%' . $value . '%');
        }
    }

    public function scopeUpgradeType($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('upgrade_type', $value);
        }
    }

    public function scopeEnabled($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('enabled', $value);
        }
    }
}
