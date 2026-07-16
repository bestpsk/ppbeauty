<?php
declare(strict_types=1);

namespace app\dao\system\customer;

use app\model\system\customer\Customer;
use core\foundation\base\BaseDao;

/**
 * 顾客档案数据访问层
 */
class CustomerDao extends BaseDao
{
    protected function setModel(): string
    {
        return Customer::class;
    }
}
