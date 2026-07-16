<?php
declare(strict_types=1);

namespace app\dao\system\customer;

use app\model\system\customer\CustomerMemberLevel;
use core\foundation\base\BaseDao;

/**
 * 顾客会员等级关联数据访问层
 */
class CustomerMemberLevelDao extends BaseDao
{
    protected function setModel(): string
    {
        return CustomerMemberLevel::class;
    }
}
