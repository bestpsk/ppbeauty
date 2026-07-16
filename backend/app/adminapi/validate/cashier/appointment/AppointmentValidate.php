<?php
declare(strict_types=1);

namespace app\adminapi\validate\cashier\appointment;

use core\foundation\base\BaseValidate;

class AppointmentValidate extends BaseValidate
{
    protected array $rules = [
        'customer_ids'     => 'nullable|array',
        'employee_ids'     => 'nullable|array',
        'appointment_date' => 'nullable|date',
        'start_time'       => 'nullable|string',
        'end_time'         => 'nullable|string',
        'status'           => 'nullable|in:pending,checked_in,in_service,completed,cancelled',
        'room_id'          => 'nullable|string',
        'remark'           => 'nullable|string|max:500',
        'store_id'         => 'nullable',
    ];

    protected array $messages = [
        'status.in' => '状态只能是:pending,checked_in,in_service,completed,cancelled',
    ];

    protected array $scenes = [
        'store'  => ['customer_ids', 'employee_ids', 'appointment_date', 'start_time', 'end_time'],
        'update' => ['employee_ids', 'appointment_date', 'start_time', 'end_time', 'status', 'room_id', 'remark'],
    ];
}
