<?php
declare(strict_types=1);

namespace app\model\system\appointment;

use core\foundation\base\BaseModel;

/**
 * 预约操作日志模型
 *
 * 记录预约的创建、更新、删除、状态变更等操作日志
 */
class AppointmentLog extends BaseModel
{
    protected $primaryKey = 'id';

    protected $table = 'biz_cashier_appointment_log';

    public $timestamps = false;

    protected $fillable = [
        'id',
        'tenant_id',
        'appointment_id',
        'appointment_no',
        'operation_type',
        'before_data',
        'after_data',
        'change_fields',
        'operator_id',
        'operator_name',
        'created_at',
    ];

    protected $casts = [
        'id'             => 'string',
        'tenant_id'      => 'string',
        'appointment_id' => 'string',
        'operator_id'    => 'string',
    ];
}
