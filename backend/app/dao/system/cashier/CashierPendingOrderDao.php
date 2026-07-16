<?php
declare(strict_types=1);

namespace app\dao\system\cashier;

use app\model\system\cashier\CashierPendingOrder;
use core\foundation\base\BaseDao;

/**
 * 收银挂单数据访问层
 */
class CashierPendingOrderDao extends BaseDao
{
    protected function setModel(): string
    {
        return CashierPendingOrder::class;
    }
}
