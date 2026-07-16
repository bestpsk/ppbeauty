<?php
declare(strict_types=1);

namespace app\dao\system\service;

use app\model\system\service\Service;
use core\foundation\base\BaseDao;

/**
 * 项目（服务）数据访问层
 */
class ServiceDao extends BaseDao
{
    protected function setModel(): string
    {
        return Service::class;
    }
}
