<?php
declare(strict_types=1);

namespace app\dao\system\supplier;

use app\model\system\supplier\Supplier;
use core\foundation\base\BaseDao;

/**
 * 供应商数据访问层
 *
 * @author Mr.April
 * @since  1.0
 */
class SupplierDao extends BaseDao
{
    protected function setModel(): string
    {
        return Supplier::class;
    }
}
