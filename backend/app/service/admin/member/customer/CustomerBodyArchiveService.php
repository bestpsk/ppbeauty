<?php
declare(strict_types=1);

namespace app\service\admin\member\customer;

use app\adminapi\CurrentUser;
use app\dao\system\customer\CustomerBodyArchiveDao;
use core\business\tenant\context\TenantContext;
use core\foundation\base\BaseService;
use core\foundation\exception\handler\AdminException;
use support\Container;

/**
 * 顾客体档案服务层
 */
class CustomerBodyArchiveService extends BaseService
{
    public function __construct(CustomerBodyArchiveDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * 通过 customer_id 获取体档案
     *
     * @param mixed $customerId
     *
     * @return mixed
     */
    public function getByCustomerId(mixed $customerId): mixed
    {
        try {
            return $this->dao->getModel()->customerId($customerId)->first();
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 保存或更新体档案
     *
     * @param array $data
     *
     * @return mixed
     */
    public function saveOrUpdate(array $data): mixed
    {
        try {
            // 显式注入 tenant_id
            if (empty($data['tenant_id']) && TenantContext::isInitialized()) {
                $data['tenant_id'] = TenantContext::getTenantId();
            }

            // 注入操作人
            if (empty($data['operator_id'])) {
                $currentUser = Container::make(CurrentUser::class);
                $data['operator_id'] = $currentUser->id();
            }

            // 如果有 id 则更新
            if (!empty($data['id'])) {
                $this->dao->update($data['id'], $data);
                return $this->dao->get($data['id']);
            }

            // 通过 customer_id 查找已有记录
            $model = null;
            if (!empty($data['customer_id'])) {
                $model = $this->dao->getModel()->customerId($data['customer_id'])->first();
            }

            if ($model) {
                // 已存在记录则更新
                $this->dao->update($model->id, $data);
                return $this->dao->get($model->id);
            }

            // 否则创建
            return $this->dao->save($data);
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }
}
