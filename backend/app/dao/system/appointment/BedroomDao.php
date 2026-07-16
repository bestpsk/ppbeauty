<?php
declare(strict_types=1);

namespace app\dao\system\appointment;

use app\model\system\org\Bedroom;
use core\foundation\base\BaseDao;

/**
 * 房间数据访问层
 */
class BedroomDao extends BaseDao
{
    protected function setModel(): string
    {
        return Bedroom::class;
    }
}
