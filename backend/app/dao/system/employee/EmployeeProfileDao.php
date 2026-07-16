<?php
declare(strict_types=1);

namespace app\dao\system\employee;

use app\model\system\employee\EmployeeProfile;
use core\foundation\base\BaseDao;

/**
 * 员工入职信息数据访问层
 */
class EmployeeProfileDao extends BaseDao
{
    protected function setModel(): string
    {
        return EmployeeProfile::class;
    }
}
