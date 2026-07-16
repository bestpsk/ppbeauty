<?php
declare(strict_types=1);

namespace app\model\system\appointment;

use core\foundation\base\BaseModel;

/**
 * 房间预约配置模型
 *
 * 记录房间是否可预约、可用时间段、最大容纳人数等配置
 */
class AppointmentRoomConfig extends BaseModel
{
    protected $primaryKey = 'id';

    protected $table = 'biz_cashier_appointment_room_config';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'tenant_id',
        'room_id',
        'max_occupancy',
        'available_start_time',
        'available_end_time',
        'is_available',
        'remark',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'id'            => 'string',
        'tenant_id'     => 'string',
        'room_id'       => 'string',
        'is_available'  => 'integer',
        'max_occupancy' => 'integer',
    ];
}
