<?php
declare(strict_types=1);

namespace app\service\admin\member\customer;

use app\dao\system\customer\CustomerVisitDao;
use core\business\tenant\context\TenantContext;
use core\foundation\base\BaseService;
use core\foundation\exception\handler\AdminException;

/**
 * 顾客回访记录服务层
 */
class CustomerVisitService extends BaseService
{
    public function __construct(CustomerVisitDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * 创建回访记录
     */
    public function save(array $data): mixed
    {
        try {
            if (empty($data['tenant_id']) && TenantContext::isInitialized()) {
                $data['tenant_id'] = TenantContext::getTenantId();
            }
            return $this->dao->save($data);
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }
}
