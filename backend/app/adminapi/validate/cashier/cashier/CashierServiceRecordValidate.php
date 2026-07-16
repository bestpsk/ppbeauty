<?php
declare(strict_types=1);

namespace app\adminapi\validate\cashier\cashier;

use core\foundation\base\BaseValidate;

class CashierServiceRecordValidate extends BaseValidate
{
    protected array $rules = [
        'customer_id'      => 'nullable|string',
        'customer_name'    => 'nullable|string|max:64',
        'customer_phone'   => 'nullable|string|max:20',
        'store_id'         => 'nullable',
        'department_id'    => 'nullable',
        'service_progress' => 'nullable|in:已预约,已签到,服务中,已完成,已取消,退单,挂单',
        'appointment_time' => 'nullable|integer',
        'checkin_time'     => 'nullable|integer',
        'service_start_time' => 'nullable|integer',
        'service_end_time' => 'nullable|integer',
        'room_id'          => 'nullable|string|max:64',
        'room_name'        => 'nullable|string|max:64',
        'beautician_ids'   => 'nullable|array',
        'beautician_names' => 'nullable|array',
        'remark'           => 'nullable|string|max:500',
    ];

    protected array $messages = [
        'service_progress.in' => '服务进度只能是:已预约,已签到,服务中,已完成,已取消,退单,挂单',
    ];

    protected array $scenes = [
        'store'    => ['customer_id', 'customer_name', 'customer_phone', 'store_id', 'department_id', 'service_progress', 'appointment_time'],
        'update'   => ['customer_id', 'customer_name', 'customer_phone', 'store_id', 'department_id', 'service_progress', 'appointment_time', 'checkin_time', 'service_start_time', 'service_end_time', 'room_id', 'room_name', 'beautician_ids', 'beautician_names', 'remark'],
        'checkin'  => [],
        'progress' => ['service_progress'],
    ];
}
