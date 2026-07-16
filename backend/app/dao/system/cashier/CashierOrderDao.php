<?php
declare(strict_types=1);

namespace app\dao\system\cashier;

use app\model\system\cashier\CashierOrder;
use core\foundation\base\BaseDao;

/**
 * 收银订单数据访问层
 */
class CashierOrderDao extends BaseDao
{
    protected function setModel(): string
    {
        return CashierOrder::class;
    }
}
