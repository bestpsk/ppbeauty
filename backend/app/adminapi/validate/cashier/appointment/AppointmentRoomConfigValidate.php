<?php
declare(strict_types=1);

namespace app\adminapi\validate\cashier\appointment;

use core\foundation\base\BaseValidate;

class AppointmentRoomConfigValidate extends BaseValidate
{
    protected array $rules = [
        'max_occupancy'          => 'nullable|integer|min:1|max:20',
        'available_start_time'   => 'nullable|string',
        'available_end_time'     => 'nullable|string',
        'is_available'           => 'nullable|integer',
    ];
}
