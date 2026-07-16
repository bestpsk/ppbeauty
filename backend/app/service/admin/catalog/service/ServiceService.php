<?php
declare(strict_types=1);

namespace app\service\admin\catalog\service;

use app\dao\system\service\ServiceDao;
use core\business\tenant\context\TenantContext;
use core\foundation\base\BaseService;
use core\foundation\exception\handler\AdminException;

/**
 * 项目（服务）服务层
 *
 * 提供项目 CRUD 业务逻辑，包含编码唯一性校验
 */
class ServiceService extends BaseService
{
    public function __construct(ServiceDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * 创建项目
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
                if (!empty($data['code'] ?? '')) {
                    $exists = $this->dao->be(['code' => $data['code']]);
                    if ($exists) {
                        throw new AdminException('项目编码已存在');
                    }
                }
                return $this->dao->save($data);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 更新项目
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
                if (!empty($data['code'] ?? '')) {
                    $exists = $this->dao->getOne(['code' => $data['code']]);
                    if ($exists && (string)$exists->id !== (string)$id) {
                        throw new AdminException('项目编码已存在');
                    }
                }
                $this->dao->update($id, $data);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 删除项目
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
