<?php
declare(strict_types=1);

namespace app\service\admin\member\customer;

use app\dao\system\customer\CustomerFaceArchiveDao;
use core\business\tenant\context\TenantContext;
use core\foundation\base\BaseService;
use core\foundation\exception\handler\AdminException;

/**
 * 顾客面部档案服务层
 */
class CustomerFaceArchiveService extends BaseService
{
    public function __construct(CustomerFaceArchiveDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * 通过 customer_id 获取面部档案
     */
    public function getByCustomerId($customerId): mixed
    {
        try {
            return $this->dao->getModel()->query()
                ->where('customer_id', $customerId)
                ->first();
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 保存或更新面部档案
     * 如果 customer_id 已存在记录则更新，否则创建
     */
    public function saveOrUpdate(array $data): mixed
    {
        try {
            // 显式注入 tenant_id
            if (empty($data['tenant_id']) && TenantContext::isInitialized()) {
                $data['tenant_id'] = TenantContext::getTenantId();
            }

            $customerId = $data['customer_id'] ?? null;
            if (empty($customerId)) {
                throw new AdminException('顾客ID必须填写');
            }

            $existing = $this->dao->getModel()->query()
                ->where('customer_id', $customerId)
                ->first();

            if ($existing) {
                $existing->fill($data);
                $existing->save();
                return $existing;
            }

            return $this->dao->save($data);
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }
}
