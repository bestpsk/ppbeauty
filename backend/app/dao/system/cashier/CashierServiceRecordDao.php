<?php
declare(strict_types=1);

namespace app\dao\system\cashier;

use app\model\system\cashier\CashierServiceRecord;
use core\foundation\base\BaseDao;

/**
 * 收银服务记录数据访问层
 */
class CashierServiceRecordDao extends BaseDao
{
    protected function setModel(): string
    {
        return CashierServiceRecord::class;
    }
}
