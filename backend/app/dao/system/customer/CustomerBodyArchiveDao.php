<?php
declare(strict_types=1);

namespace app\dao\system\customer;

use app\model\system\customer\CustomerBodyArchive;
use core\foundation\base\BaseDao;

/**
 * 顾客体档案数据访问层
 */
class CustomerBodyArchiveDao extends BaseDao
{
    protected function setModel(): string
    {
        return CustomerBodyArchive::class;
    }
}
