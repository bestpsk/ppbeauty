<?php
declare(strict_types=1);

namespace app\model\system\cashier;

use core\foundation\base\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 收银服务记录模型
 */
class CashierServiceRecord extends BaseModel
{
    use SoftDeletes;

    protected $primaryKey = 'id';

    protected $table = 'biz_cashier_service_record';

    protected $fillable = [
        'id',
        'tenant_id',
        'store_id',
        'department_id',
        'customer_id',
        'customer_name',
        'customer_phone',
        'appointment_time',
        'checkin_time',
        'service_start_time',
        'service_end_time',
        'room_id',
        'room_name',
        'beautician_ids',
        'beautician_names',
        'service_progress',
        'order_id',
        'pending_id',
        'remark',
        'creator_id',
        'creator_name',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'id'                 => 'string',
        'tenant_id'          => 'string',
        'store_id'           => 'string',
        'department_id'      => 'string',
        'customer_id'        => 'string',
        'creator_id'         => 'string',
        'order_id'           => 'string',
        'pending_id'         => 'string',
        'beautician_ids'     => 'array',
        'beautician_names'   => 'array',
        'appointment_time'   => 'integer',
        'checkin_time'       => 'integer',
        'service_start_time' => 'integer',
        'service_end_time'   => 'integer',
        'created_at'         => 'integer',
        'updated_at'         => 'integer',
        'deleted_at'         => 'integer',
    ];

    public function scopeStoreId($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('store_id', $value);
        }
    }

    public function scopeDepartmentId($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('department_id', $value);
        }
    }

    public function scopeCustomerId($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('customer_id', $value);
        }
    }

    public function scopeServiceProgress($query, $value)
    {
        if ($value !== '' && $value !== null && $value !== '全部') {
            $query->where('service_progress', $value);
        }
    }
}
