<?php
declare(strict_types=1);

namespace app\dao\system\appointment;

use app\model\system\appointment\AppointmentRoomConfig;
use core\foundation\base\BaseDao;

/**
 * 房间预约配置数据访问层
 */
class AppointmentRoomConfigDao extends BaseDao
{
    protected function setModel(): string
    {
        return AppointmentRoomConfig::class;
    }
}
