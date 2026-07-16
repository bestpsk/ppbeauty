<?php
declare(strict_types=1);

namespace app\dao\system\appointment;

use app\model\system\appointment\AppointmentEmployeeConfig;
use core\foundation\base\BaseDao;

/**
 * 员工预约配置数据访问层
 */
class AppointmentEmployeeConfigDao extends BaseDao
{
    protected function setModel(): string
    {
        return AppointmentEmployeeConfig::class;
    }
}
