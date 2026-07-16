<?php
declare(strict_types=1);

namespace app\dao\system\customer;

use app\model\system\customer\CustomerSalesPlan;
use core\foundation\base\BaseDao;

/**
 * 顾客开单方案数据访问层
 */
class CustomerSalesPlanDao extends BaseDao
{
    protected function setModel(): string
    {
        return CustomerSalesPlan::class;
    }
}
