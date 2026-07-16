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
 * Official Website: https://madong.tech
 */

namespace app\dao\plugin;

use app\model\plugin\TenantPlugin;
use core\foundation\base\BaseDao;
use madong\query\QueryBuilderHelper;

/**
 * 租户插件数据访问层
 *
 * @author Mr.April
 * @since  1.0
 */
class TenantPluginDao extends BaseDao
{
    protected function setModel(): string
    {
        return TenantPlugin::class;
    }

    /**
     * 获取租户插件列表（分页）
     *
     * @param array $where 查询条件（标准filters格式）
     * @param int   $page  页码
     * @param int   $limit 每页数量
     *
     * @return array
     * @throws \Exception
     */
    public function getList(array $where = [], int $page = 1, int $limit = 15): array
    {
        $query = $this->query();

        // 应用filters条件
        if (isset($where['filters']) && is_array($where['filters'])) {
            QueryBuilderHelper::applyFiltersToQuery($query, $where['filters']);
        }

        $total = $query->count();
        $list  = $query->orderBy('created_at', 'desc')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get()
            ->toArray();

        return [
            'total' => $total,
            'items' => $list,
        ];
    }

    /**
     * 根据租户ID和插件key查询
     *
     * @param int|string $tenantId  租户ID
     * @param string     $pluginKey 插件key
     *
     * @return TenantPlugin|null
     * @throws \Exception
     */
    public function findByTenantAndKey(int|string $tenantId, string $pluginKey): ?TenantPlugin
    {
        return $this->query()
            ->where('tenant_id', $tenantId)
            ->where('plugin_key', $pluginKey)
            ->first();
    }

    /**
     * 获取租户已安装的所有插件key列表
     *
     * @param int|string $tenantId 租户ID
     *
     * @return array
     * @throws \Exception
     */
    public function getPluginKeysByTenant(int|string $tenantId): array
    {
        return $this->query()
            ->where('tenant_id', $tenantId)
            ->pluck('plugin_key')
            ->toArray();
    }

    /**
     * 获取租户已安装且启用的插件列表
     *
     * @param int|string $tenantId 租户ID
     *
     * @return array
     * @throws \Exception
     */
    public function getActivePluginsByTenant(int|string $tenantId): array
    {
        return $this->query()
            ->where('tenant_id', $tenantId)
            ->where('status', 1)
            ->get()
            ->toArray();
    }
}
