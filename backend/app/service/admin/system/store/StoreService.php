<?php
declare(strict_types=1);

/**
 *+------------------
 * madong
 *+------------------
 * Copyright (c) https://gitee.com/motion-code  All rights reserved.
 *+------------------
 * Author: Mr. April (405784684@qq.com)
 *+------------------
 * Official Website: http://www.madong.tech
 */

namespace app\service\admin\system\store;

use app\dao\system\store\StoreDao;
use app\model\system\store\StoreDept;
use core\foundation\base\BaseService;
use core\foundation\exception\handler\AdminException;
use support\Db;

/**
 * 门店服务层
 *
 * 提供门店 CRUD 业务逻辑，包含编码唯一性校验和门店配额校验
 *
 * @author Mr.April
 * @since  1.0
 */
class StoreService extends BaseService
{
    public function __construct(StoreDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * 获取租户门店配额信息
     *
     * @param int $tenantId
     *
     * @return array {max_stores, used_stores, remaining}
     */
    public function getTenantStoreQuota($tenantId): array
    {
        // 直接从租户表读取门店配额（每个租户独立配置）
        $tenant    = Db::table('saas_tenant')->where('id', (string)$tenantId)->first();
        $maxStores = $tenant ? (int)($tenant->max_stores ?? 1) : 0;
        // 统计租户已有门店数（未删除）
        $usedStores = $this->dao->getModel()->where('tenant_id', $tenantId)->count();
        return [
            'max_stores'  => $maxStores,
            'used_stores' => $usedStores,
            'remaining'   => $maxStores === 0 ? -1 : max(0, $maxStores - $usedStores), // -1 表示无限制
        ];
    }

    /**
     * 创建门店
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
                // 门店配额校验（平台端创建门店时必须指定 tenant_id）
                if (!empty($data['tenant_id'])) {
                    $quota = $this->getTenantStoreQuota((int)$data['tenant_id']);
                    if ($quota['max_stores'] > 0 && $quota['remaining'] <= 0) {
                        throw new AdminException("门店配额已用尽（上限 {$quota['max_stores']} 家，已使用 {$quota['used_stores']} 家）");
                    }
                }
                // 编码唯一性校验（同租户内）
                if (!empty($data['code'] ?? '')) {
                    $exists = $this->dao->be(['code' => $data['code']]);
                    if ($exists) {
                        throw new AdminException('门店编码已存在');
                    }
                }
                return $this->dao->save($data);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 更新门店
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
                // 编码唯一性校验（排除自身）
                if (!empty($data['code'] ?? '')) {
                    $exists = $this->dao->getOne(['code' => $data['code']]);
                    if ($exists && (string)$exists->id !== (string)$id) {
                        throw new AdminException('门店编码已存在');
                    }
                }
                $this->dao->update($id, $data);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 删除门店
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

    /**
     * 获取门店已分配的部门列表
     *
     * @param string $storeId
     *
     * @return array
     */
    public function getDepts(string $storeId): array
    {
        return StoreDept::where('store_id', $storeId)
            ->with('dept:id,code,name,dept_type,enabled,phone')
            ->get()
            ->toArray();
    }

    /**
     * 同步门店的部门关联（全量覆盖语义）
     * 传入的 dept_ids 为最终关联结果，自动差量增删
     *
     * @param string $storeId
     * @param array  $deptIds
     *
     * @return void
     * @throws \core\foundation\exception\handler\AdminException
     */
    public function syncDepts(string $storeId, array $deptIds): void
    {
        try {
            $this->transaction(function () use ($storeId, $deptIds) {
                $deptIds = array_values(array_unique(array_filter($deptIds, fn($v) => !empty($v))));
                $existing = StoreDept::where('store_id', $storeId)->pluck('dept_id')->toArray();
                $toAdd    = array_diff($deptIds, $existing);
                $toRemove = array_diff($existing, $deptIds);

                if (!empty($toRemove)) {
                    StoreDept::where('store_id', $storeId)
                        ->whereIn('dept_id', $toRemove)
                        ->delete();
                }

                foreach ($toAdd as $deptId) {
                    StoreDept::create([
                        'store_id'   => $storeId,
                        'dept_id'    => $deptId,
                        'is_primary' => 0,
                    ]);
                }
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }
}
