<?php
declare(strict_types=1);

namespace app\adminapi\validate\cashier\appointment;

use core\foundation\base\BaseValidate;

class AppointmentEmployeeConfigValidate extends BaseValidate
{
    protected array $rules = [
        'max_appointments_per_day' => 'nullable|integer|min:1|max:100',
        'work_start_time'          => 'nullable|string',
        'work_end_time'            => 'nullable|string',
        'work_days'                => 'nullable|string',
        'is_appointmentable'       => 'nullable|integer',
    ];
}
