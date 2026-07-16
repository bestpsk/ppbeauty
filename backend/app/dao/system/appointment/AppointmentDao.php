<?php
declare(strict_types=1);

namespace app\dao\system\appointment;

use app\model\system\appointment\Appointment;
use core\foundation\base\BaseDao;

/**
 * 预约主表数据访问层
 */
class AppointmentDao extends BaseDao
{
    protected function setModel(): string
    {
        return Appointment::class;
    }
}
