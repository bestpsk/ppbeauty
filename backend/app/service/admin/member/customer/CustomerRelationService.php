<?php
declare(strict_types=1);

namespace app\service\admin\member\customer;

use app\dao\system\customer\CustomerRelationDao;
use core\business\tenant\context\TenantContext;
use core\foundation\base\BaseService;
use core\foundation\exception\handler\AdminException;

/**
 * 顾客家属关系服务层
 */
class CustomerRelationService extends BaseService
{
    public function __construct(CustomerRelationDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * 创建家属关系
     */
    public function save(array $data): mixed
    {
        try {
            if (empty($data['tenant_id']) && TenantContext::isInitialized()) {
                $data['tenant_id'] = TenantContext::getTenantId();
            }

            // 检查是否已存在相同的家属关系
            if (!empty($data['main_customer_id']) && !empty($data['sub_customer_id'])) {
                $exists = $this->dao->getOne([
                    'main_customer_id' => $data['main_customer_id'],
                    'sub_customer_id'  => $data['sub_customer_id'],
                ]);
                if ($exists) {
                    throw new AdminException('该家属关系已存在');
                }
            }

            return $this->dao->save($data);
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }
}
