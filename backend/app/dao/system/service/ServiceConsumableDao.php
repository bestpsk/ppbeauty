<?php
declare(strict_types=1);

namespace app\dao\system\service;

use app\model\system\service\ServiceConsumable;
use core\foundation\base\BaseDao;

/**
 * 项目耗料配置数据访问层
 */
class ServiceConsumableDao extends BaseDao
{
    protected function setModel(): string
    {
        return ServiceConsumable::class;
    }
}
