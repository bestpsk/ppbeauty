<?php
declare(strict_types=1);

namespace app\dao\system\card;

use app\model\system\card\CardDefinition;
use core\foundation\base\BaseDao;

/**
 * 卡种定义数据访问层
 */
class CardDefinitionDao extends BaseDao
{
    protected function setModel(): string
    {
        return CardDefinition::class;
    }
}
