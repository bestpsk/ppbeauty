<?php
declare(strict_types=1);

namespace app\dao\system\customer;

use app\model\system\customer\MemberLevel;
use core\foundation\base\BaseDao;

/**
 * 会员等级数据访问层
 */
class MemberLevelDao extends BaseDao
{
    protected function setModel(): string
    {
        return MemberLevel::class;
    }
}
