<?php
declare(strict_types=1);

namespace app\dao\system\customer;

use app\model\system\customer\CustomerFaceArchive;
use core\foundation\base\BaseDao;

/**
 * 顾客面部档案数据访问层
 */
class CustomerFaceArchiveDao extends BaseDao
{
    protected function setModel(): string
    {
        return CustomerFaceArchive::class;
    }
}
