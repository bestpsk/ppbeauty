<?php
declare(strict_types=1);

namespace app\model\system\supplier;

use core\foundation\base\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 供应商模型
 *
 * 供应商基础档案，为后续产品管理模块提供前置依赖
 *
 * @author Mr.April
 * @since  1.0
 */
class Supplier extends BaseModel
{
    use SoftDeletes;

    protected $primaryKey = 'id';

    protected $table = 'biz_supplier';

    protected $appends = ['created_date', 'updated_date'];

    protected $fillable = [
        'id',
        'tenant_id',
        'code',
        'name',
        'supplier_type',
        'contact_person',
        'contact_phone',
        'bank_name',
        'bank_account',
        'settlement_cycle',
        'supply_categories',
        'cooperation_status',
        'remark',
        'sort',
        'enabled',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'id'                 => 'string',
        'tenant_id'          => 'string',
        'supplier_type'      => 'integer',
        'settlement_cycle'   => 'integer',
        'cooperation_status' => 'integer',
        'sort'               => 'integer',
        'enabled'            => 'integer',
        'created_by'         => 'string',
        'updated_by'         => 'string',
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
            $query->where('name', 'like', $value . '%');
        }
    }

    public function scopeSupplierType($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('supplier_type', $value);
        }
    }

    public function scopeCooperationStatus($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('cooperation_status', $value);
        }
    }

    public function scopeEnabled($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('enabled', $value);
        }
    }
}
