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

namespace app\platform\service\plugin;

use app\dao\plugin\TenantPluginDao;
use app\model\plugin\TenantPlugin;
use core\foundation\base\BaseService;
use core\foundation\exception\handler\AdminException;
use core\io\uuid\Snowflake;
use support\Container;

/**
 * 平台端租户授权服务 - 管理 sys_plugin_tenant 表
 */
class PluginTenantAuthService extends BaseService
{
    public function __construct(TenantPluginDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * 获取租户授权列表（系统已安装插件 × 租户授权状态）
     */
    public function getAuthList(string $tenantId): array
    {
        // 获取系统已安装的插件列表
        $pluginService = Container::make(\app\service\core\plugin\PluginService::class);
        $localModules = $pluginService->getLocalModules();

        $installedPlugins = [];
        foreach ($localModules as $module) {
            if (!$module['is_installed']) {
                continue;
            }
            $installedPlugins[] = [
                'key'         => $module['name'],
                'title'       => $module['title'] ?? $module['name'],
                'version'     => $module['version'],
                'author'      => $module['author'],
                'icon'        => $module['icon'],
                'description' => $module['description'],
            ];
        }

        // 获取该租户已有授权记录
        $authorizedKeys = $this->dao->getPluginKeysByTenant($tenantId);

        // 合并数据
        $items = [];
        foreach ($installedPlugins as $plugin) {
            $isAuthorized = in_array($plugin['key'], $authorizedKeys);
            $tenantRecord = null;
            if ($isAuthorized) {
                $tenantRecord = $this->dao->findByTenantAndKey($tenantId, $plugin['key']);
            }

            $items[] = [
                'plugin_key'   => $plugin['key'],
                'plugin_title' => $plugin['title'],
                'version'      => $plugin['version'],
                'author'       => $plugin['author'],
                'icon'         => $plugin['icon'],
                'description'  => $plugin['description'],
                'auth_status'  => $tenantRecord ? $tenantRecord->auth_status : 'none',
                'is_installed' => $tenantRecord && $tenantRecord->installed_at ? 1 : 0,
                'installed_at' => $tenantRecord ? $tenantRecord->installed_at : null,
            ];
        }

        return [
            'list'  => $items,
            'total' => count($items),
        ];
    }

    /**
     * 批量设置租户插件授权
     */
    public function setAuth(string $tenantId, array $pluginKeys, string $authStatus = 'authorized'): void
    {
        // 获取现有授权记录
        $existingKeys = $this->dao->getPluginKeysByTenant($tenantId);

        // 需要新增的授权
        $toAdd = array_diff($pluginKeys, $existingKeys);
        foreach ($toAdd as $key) {
            $this->dao->create([
                'id'          => Snowflake::next(),
                'tenant_id'   => $tenantId,
                'plugin_key'  => $key,
                'auth_status' => $authStatus,
                'status'      => 1,
                'is_purchased' => 0,
            ]);
        }

        // 需要取消的授权（在现有中但不在新列表中）
        $toRemove = array_diff($existingKeys, $pluginKeys);
        foreach ($toRemove as $key) {
            $record = $this->dao->findByTenantAndKey($tenantId, $key);
            if ($record) {
                $this->dao->delete($record->id);
            }
        }

        // 更新已有记录的 auth_status
        $toUpdate = array_intersect($pluginKeys, $existingKeys);
        foreach ($toUpdate as $key) {
            $record = $this->dao->findByTenantAndKey($tenantId, $key);
            if ($record) {
                $this->dao->update($record->id, ['auth_status' => $authStatus]);
            }
        }
    }
}
