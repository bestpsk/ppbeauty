<?php
declare(strict_types=1);

namespace app\service\admin\member\card;

use app\dao\system\card\CardTransLogDao;
use core\foundation\base\BaseService;

/**
 * 卡项交易流水服务层
 *
 * 使用标准 BaseService CRUD 方法，搜索过滤通过模型搜索器实现：
 * @see \app\model\system\card\CardTransLog::scopeCardId()
 * @see \app\model\system\card\CardTransLog::scopeChangeType()
 */
class CardTransLogService extends BaseService
{
    public function __construct(CardTransLogDao $dao)
    {
        $this->dao = $dao;
    }
}
