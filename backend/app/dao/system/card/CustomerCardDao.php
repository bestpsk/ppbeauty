<?php
declare(strict_types=1);

namespace app\dao\system\card;

use app\model\system\card\CustomerCard;
use core\foundation\base\BaseDao;

/**
 * 顾客持卡数据访问层
 */
class CustomerCardDao extends BaseDao
{
    protected function setModel(): string
    {
        return CustomerCard::class;
    }
}
