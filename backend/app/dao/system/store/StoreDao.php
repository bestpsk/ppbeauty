<?php
declare(strict_types=1);

/**
 *+------------------
 * madong
 *+------------------
 * Copyright (c) https://gitee.com/motion-code  All rights reserved.
 *+------------------
 * Author: Mr. April (405784684@qq.com)
 *+------------------
 * Official Website: http://www.madong.tech
 */

namespace app\dao\system\store;

use app\model\system\store\Store;
use core\foundation\base\BaseDao;

/**
 * 门店数据访问层
 *
 * @author Mr.April
 * @since  1.0
 */
class StoreDao extends BaseDao
{
    /**
     * 设置当前模型
     *
     * @return string
     */
    protected function setModel(): string
    {
        return Store::class;
    }
}
