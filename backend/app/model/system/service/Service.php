<?php
declare(strict_types=1);

namespace app\model\system\service;

use core\foundation\base\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 项目（服务）模型
 *
 * 项目管"事"：有耗时、有归属部门、有动态耗料成本。
 * 标准价为挂牌基准价，会员价由收银时全局折扣引擎实时计算。
 */
class Service extends BaseModel
{
    use SoftDeletes;

    protected $primaryKey = 'id';

    protected $table = 'biz_service';

    protected $appends = ['created_date', 'updated_date'];

    protected $fillable = [
        'id', 'tenant_id', 'code', 'name', 'category_id', 'dept_id',
        'standard_price', 'duration', 'commission_type', 'commission_value',
        'is_bookable', 'is_discountable', 'image', 'description',
        'sort', 'enabled', 'created_by', 'updated_by',
        'created_at', 'updated_at', 'deleted_at', 'remark',
    ];

    protected $casts = [
        'id'               => 'string',
        'tenant_id'        => 'string',
        'dept_id'          => 'string',
        'category_id'      => 'integer',
        'duration'         => 'integer',
        'commission_type'  => 'integer',
        'is_bookable'      => 'integer',
        'is_discountable'  => 'integer',
        'sort'             => 'integer',
        'enabled'          => 'integer',
        'standard_price'   => 'decimal:2',
        'commission_value' => 'decimal:2',
        'created_by'       => 'string',
        'updated_by'       => 'string',
    ];

    public function scopeCode($query, $value)
    {
        if (!empty($value)) {
            $query->where('code', $value);
        }
    }

    public function scopeName($query, $value)
    {
        if (!empty($value)) {
            $query->where('name', 'like', '%' . $value . '%');
        }
    }

    public function scopeCategoryId($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('category_id', $value);
        }
    }

    public function scopeDeptId($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('dept_id', $value);
        }
    }

    public function scopeIsBookable($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('is_bookable', $value);
        }
    }

    public function scopeIsDiscountable($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('is_discountable', $value);
        }
    }

    public function scopeEnabled($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('enabled', $value);
        }
    }
}
