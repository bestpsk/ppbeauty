<?php
declare(strict_types=1);

namespace app\dao\system\print;

use app\model\system\print\PrintSetting;
use core\foundation\base\BaseDao;

/**
 * 小票打印设置 DAO
 */
class PrintSettingDao extends BaseDao
{
    protected function setModel(): string
    {
        return PrintSetting::class;
    }
}
