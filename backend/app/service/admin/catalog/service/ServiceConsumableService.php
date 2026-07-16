<?php
declare(strict_types=1);

namespace app\service\admin\catalog\service;

use app\dao\system\product\ProductDao;
use app\dao\system\service\ServiceConsumableDao;
use app\dao\system\service\ServiceDao;
use core\business\tenant\context\TenantContext;
use core\foundation\base\BaseService;
use core\foundation\exception\handler\AdminException;

/**
 * 项目耗料配置服务层
 *
 * 管理项目的耗料配置，包含产品和项目存在性校验、唯一性校验
 */
class ServiceConsumableService extends BaseService
{
    public function __construct(
        ServiceConsumableDao $dao,
        private ServiceDao $serviceDao,
        private ProductDao $productDao,
    ) {
        $this->dao = $dao;
    }

    /**
     * 创建耗料配置
     *
     * @param array $data
     *
     * @return mixed
     * @throws \core\foundation\exception\handler\AdminException
     */
    public function save(array $data): mixed
    {
        try {
            return $this->transaction(function () use ($data) {
                // 显式注入 tenant_id，确保租户数据隔离
                if (empty($data['tenant_id']) && TenantContext::isInitialized()) {
                    $data['tenant_id'] = TenantContext::getTenantId();
                }

                // 校验项目存在
                $service = $this->serviceDao->getOne(['id' => $data['service_id']]);
                if (!$service) {
                    throw new AdminException('关联项目不存在');
                }

                // 校验产品存在
                $product = $this->productDao->getOne(['id' => $data['product_id']]);
                if (!$product) {
                    throw new AdminException('关联产品不存在');
                }

                // 校验同一项目内同一产品不重复（uk_tenant_service_product 唯一索引兜底）
                $exists = $this->dao->getOne([
                    'service_id' => $data['service_id'],
                    'product_id' => $data['product_id'],
                ]);
                if ($exists) {
                    throw new AdminException('该产品已在此项目的耗料配置中');
                }

                return $this->dao->save($data);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 更新耗料配置
     *
     * @param       $id
     * @param array $data
     *
     * @return void
     * @throws \core\foundation\exception\handler\AdminException
     */
    public function update($id, $data): void
    {
        try {
            $this->transaction(function () use ($id, $data) {
                if (!empty($data['product_id'] ?? '')) {
                    $exists = $this->dao->getOne([
                        'service_id' => $data['service_id'] ?? '',
                        'product_id' => $data['product_id'],
                    ]);
                    if ($exists && (string)$exists->id !== (string)$id) {
                        throw new AdminException('该产品已在此项目的耗料配置中');
                    }
                }
                $this->dao->update($id, $data);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 删除耗料配置
     *
     * @param     $id
     * @param     $force
     *
     * @return void
     * @throws \core\foundation\exception\handler\AdminException
     */
    public function destroy($id, $force = false): void
    {
        try {
            $this->transaction(function () use ($id, $force) {
                $this->dao->destroy($id);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }
}
