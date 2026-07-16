<?php
declare(strict_types=1);

namespace app\dao\system\customer;

use app\model\system\customer\CustomerVisit;
use core\foundation\base\BaseDao;

/**
 * 顾客回访记录数据访问层
 */
class CustomerVisitDao extends BaseDao
{
    protected function setModel(): string
    {
        return CustomerVisit::class;
    }
}
