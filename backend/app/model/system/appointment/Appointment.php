<?php
declare(strict_types=1);

namespace app\model\system\appointment;

use core\foundation\base\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 预约主表模型
 *
 * 记录顾客预约信息，包含顾客、员工、房间、时间、状态等
 */
class Appointment extends BaseModel
{
    use SoftDeletes;

    protected $primaryKey = 'id';

    protected $table = 'biz_cashier_appointment';

    protected $fillable = [
        'id',
        'tenant_id',
        'store_id',
        'appointment_no',
        'customer_id',
        'customer_name',
        'customer_phone',
        'employee_ids',
        'employee_names',
        'room_id',
        'room_name',
        'department_id',
        'appointment_date',
        'start_time',
        'end_time',
        'status',
        'checkin_time',
        'service_start_time',
        'service_end_time',
        'project_ids',
        'remark',
        'creator_id',
        'creator_name',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'id'                  => 'string',
        'tenant_id'           => 'string',
        'store_id'            => 'string',
        'customer_id'         => 'string',
        'room_id'             => 'string',
        'creator_id'          => 'string',
        'checkin_time'        => 'integer',
        'service_start_time'  => 'integer',
        'service_end_time'    => 'integer',
        'created_at'          => 'integer',
        'updated_at'          => 'integer',
    ];

    public function scopeStoreId($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('store_id', $value);
        }
    }

    public function scopeAppointmentDate($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('appointment_date', $value);
        }
    }

    public function scopeStatus($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('status', $value);
        }
    }

    public function scopeRoomId($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('room_id', $value);
        }
    }
}
