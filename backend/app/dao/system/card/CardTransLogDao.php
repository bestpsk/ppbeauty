<?php
declare(strict_types=1);

namespace app\dao\system\card;

use app\model\system\card\CardTransLog;
use core\foundation\base\BaseDao;

/**
 * 卡项交易流水数据访问层
 */
class CardTransLogDao extends BaseDao
{
    protected function setModel(): string
    {
        return CardTransLog::class;
    }
}
