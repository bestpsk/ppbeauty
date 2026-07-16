<?php
declare(strict_types=1);

namespace app\dao\system\customer;

use app\model\system\customer\CustomerRelation;
use core\foundation\base\BaseDao;

/**
 * 顾客家属关系数据访问层
 */
class CustomerRelationDao extends BaseDao
{
    protected function setModel(): string
    {
        return CustomerRelation::class;
    }
}
