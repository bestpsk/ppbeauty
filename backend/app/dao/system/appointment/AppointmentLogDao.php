<?php
declare(strict_types=1);

namespace app\dao\system\appointment;

use app\model\system\appointment\AppointmentLog;
use core\foundation\base\BaseDao;

/**
 * 预约操作日志数据访问层
 */
class AppointmentLogDao extends BaseDao
{
    protected function setModel(): string
    {
        return AppointmentLog::class;
    }
}
