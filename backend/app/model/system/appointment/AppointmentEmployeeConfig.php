<?php
declare(strict_types=1);

namespace app\model\system\appointment;

use core\foundation\base\BaseModel;

/**
 * 员工预约配置模型
 *
 * 记录员工的可预约状态、工作时间、休息日等配置
 */
class AppointmentEmployeeConfig extends BaseModel
{
    protected $primaryKey = 'id';

    protected $table = 'biz_cashier_appointment_employee_config';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'tenant_id',
        'employee_id',
        'max_appointments_per_day',
        'work_start_time',
        'work_end_time',
        'rest_start_time',
        'rest_end_time',
        'work_days',
        'holiday_dates',
        'is_appointmentable',
        'remark',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'id'                    => 'string',
        'tenant_id'             => 'string',
        'employee_id'           => 'string',
        'is_appointmentable'    => 'integer',
        'max_appointments_per_day' => 'integer',
    ];
}
