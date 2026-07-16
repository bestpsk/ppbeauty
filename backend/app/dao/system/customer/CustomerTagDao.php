<?php
declare(strict_types=1);

namespace app\dao\system\customer;

use app\model\system\customer\CustomerTag;
use core\foundation\base\BaseDao;

/**
 * 顾客标签数据访问层
 */
class CustomerTagDao extends BaseDao
{
    protected function setModel(): string
    {
        return CustomerTag::class;
    }
}
