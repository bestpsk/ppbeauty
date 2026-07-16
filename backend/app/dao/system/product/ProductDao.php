<?php
declare(strict_types=1);

namespace app\dao\system\product;

use app\model\system\product\Product;
use core\foundation\base\BaseDao;

/**
 * 产品数据访问层
 *
 * @author Mr.April
 * @since  1.0
 */
class ProductDao extends BaseDao
{
    protected function setModel(): string
    {
        return Product::class;
    }
}
