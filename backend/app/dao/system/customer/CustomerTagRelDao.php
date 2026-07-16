<?php
declare(strict_types=1);

namespace app\dao\system\customer;

use app\model\system\customer\CustomerTagRel;
use core\foundation\base\BaseDao;

/**
 * 顾客标签关联数据访问层
 */
class CustomerTagRelDao extends BaseDao
{
    protected function setModel(): string
    {
        return CustomerTagRel::class;
    }
}
