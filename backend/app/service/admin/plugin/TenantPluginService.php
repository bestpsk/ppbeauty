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

namespace app\service\admin\plugin;

use app\dao\plugin\TenantPluginDao;
use app\service\core\plugin\PluginBaseService;
use app\service\core\plugin\PluginInstallService;
use app\service\core\plugin\PluginUninstallService;
use app\service\core\plugin\PluginService;
use core\foundation\exception\handler\PluginException;
use support\Container;

/**
 * 租户插件服务
 *
 * 负责租户插件的权限检查、列表、安装编排、卸载编排
 *
 * @author Mr.April
 * @since  1.0
 */
class TenantPluginService extends PluginBaseService
{
    protected PluginService $pluginService;

    public function __construct(
        TenantPluginDao $dao,
        PluginService $pluginService
    ) {
        parent::__construct();
        $this->dao = $dao;
        $this->pluginService = $pluginService;
    }

    /**
     * 获取租户可用的插件列表（平台已安装的插件）
     */
    public function getAvailablePlugins(string|int $tenantId, string $keyword = ''): array
    {
        $localModules = $this->pluginService->getLocalModules();
        $installedKeys = $this->dao->getPluginKeysByTenant($tenantId);

        $items = [];
        foreach ($localModules as $module) {
            if (!$module['is_installed']) {
                continue;
            }

            if ($keyword && !str_contains(strtolower($module['name']), strtolower($keyword))
                && !str_contains(strtolower($module['title'] ?? ''), strtolower($keyword))) {
                continue;
            }

            $isInstalled = in_array($module['name'], $installedKeys);
            $tenantRecord = null;
            if ($isInstalled) {
                $tenantRecord = $this->dao->findByTenantAndKey($tenantId, $module['name']);
            }

            $items[] = [
                'code'             => $module['code'],
                'name'             => $module['name'],
                'version'          => $module['version'],
                'description'      => $module['description'],
                'author'           => $module['author'],
                'icon'             => $module['icon'],
                'cover'            => $module['cover'],
                'type'             => $module['type'],
                'is_installed'     => (int)$isInstalled,
                'is_purchased'     => $tenantRecord ? (int)$tenantRecord->is_purchased : 0,
                'installed_at'     => $tenantRecord ? $tenantRecord->installed_at : null,
                'expires_at'       => $tenantRecord ? $tenantRecord->expires_at : null,
                'can_install'      => $this->canInstall($tenantId, $module['name']),
            ];
        }

        return $items;
    }

    /**
     * 检查租户是否可以安装插件
     */
    public function canInstall(string|int $tenantId, string $pluginKey): array
    {
        $pluginDir = $this->plugin_path . DIRECTORY_SEPARATOR . $pluginKey;
        $installedConfigFile = $pluginDir . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'installed.php';
        if (!is_file($installedConfigFile)) {
            return ['allowed' => false, 'reason' => '插件尚未被平台安装'];
        }

        $existing = $this->dao->findByTenantAndKey($tenantId, $pluginKey);
        if ($existing) {
            return ['allowed' => false, 'reason' => '该租户已安装此插件'];
        }

        if ($existing && !$existing->is_purchased) {
            return ['allowed' => false, 'reason' => '请联系平台管理员获取授权'];
        }

        if ($existing && $existing->expires_at && $existing->expires_at < time()) {
            return ['allowed' => false, 'reason' => '插件授权已过期，请联系平台管理员续费'];
        }

        return ['allowed' => true, 'reason' => ''];
    }

    /**
     * 切换租户插件启用/停用状态
     */
    public function toggleStatus(string|int $tenantId, string $pluginKey, int $status): void
    {
        $record = $this->dao->findByTenantAndKey($tenantId, $pluginKey);
        if (!$record) {
            throw new PluginException('插件记录不存在');
        }
        $this->dao->update($record->id, ['status' => $status]);
    }

    /**
     * 获取插件详情（含隔离模式信息）
     */
    public function getDetail(string|int $tenantId, string $pluginKey): array
    {
        $record = $this->dao->findByTenantAndKey($tenantId, $pluginKey);
        $pluginDir = $this->plugin_path . DIRECTORY_SEPARATOR . $pluginKey;

        $pluginInfo = $this->getPluginConfig($pluginKey);

        return [
            'key'               => $pluginKey,
            'title'             => $pluginInfo['title'] ?? '',
            'version'           => $pluginInfo['version'] ?? '',
            'description'       => $pluginInfo['desc'] ?? '',
            'author'            => $pluginInfo['author'] ?? '',
            'icon'              => $pluginInfo['icon'] ?? '',
            'cover'             => $pluginInfo['cover'] ?? '',
            'is_installed'      => $record ? (int)$record->status : 0,
            'installed_at'      => $record ? $record->installed_at : null,
            'expires_at'        => $record ? $record->expires_at : null,
            'isolation_mode'    => $this->getIsolationMode(),
            'has_migrations'    => is_dir($pluginDir . '/resource/database/migrations'),
            'migration_count'   => $this->countMigrations($pluginKey),
        ];
    }

    /**
     * 卸载前预览清理计划
     */
    public function getCleanupPlan(string|int $tenantId, string $pluginKey): array
    {
        $pluginDir = $this->plugin_path . DIRECTORY_SEPARATOR . $pluginKey;
        $isolationMode = $this->getIsolationMode();
        $pluginInfo = $this->getPluginConfig($pluginKey);

        $items = [];

        // 清理菜单
        $items[] = [
            'action' => '清理菜单',
            'detail' => '删除插件注册的菜单项',
            'level'  => 'safe',
        ];

        // 清理 tenant_plugin 记录
        $items[] = [
            'action' => '删除租户记录',
            'detail' => '删除 tenant_plugin 中的安装记录',
            'level'  => 'safe',
        ];

        // 库隔离模式额外操作
        if ($isolationMode === 'database') {
            $migrationCount = $this->countMigrations($pluginKey);
            $items[] = [
                'action' => '回滚迁移',
                'detail' => "回滚 {$migrationCount} 个数据库迁移文件",
                'level'  => 'caution',
            ];

            $dropTables = $pluginInfo['uninstall']['drop_tables'] ?? false;
            if ($dropTables) {
                $items[] = [
                    'action' => '删除业务表',
                    'detail' => '删除插件创建的业务表（根据 uninstall.drop_tables 配置）',
                    'level'  => 'danger',
                ];
            }
        }

        return [
            'mode'  => $isolationMode,
            'items' => $items,
        ];
    }

    /**
     * 租户安装插件（编排安装流程）
     */
    public function install(string $pluginKey, string|int $tenantId): \Generator
    {
        $check = $this->canInstall($tenantId, $pluginKey);
        if (!$check['allowed']) {
            yield \core\foundation\tool\Sse::error($check['reason'], ['plugin' => $pluginKey]);
            return;
        }

        $installService = Container::make(PluginInstallService::class);
        yield from $installService->install($pluginKey, 'local', (string)$tenantId);
    }

    /**
     * 租户卸载插件（编排卸载流程）
     */
    public function uninstall(string $pluginKey, string|int $tenantId): \Generator
    {
        $uninstallService = Container::make(PluginUninstallService::class);
        yield from $uninstallService->uninstall($pluginKey, (string)$tenantId);
    }

    /**
     * 获取隔离模式
     */
    private function getIsolationMode(): string
    {
        $config = config('database.connections.tenant', []);
        return $config['isolation_mode'] ?? 'field';
    }

    /**
     * 统计插件迁移文件数量
     */
    private function countMigrations(string $pluginKey): int
    {
        $migrationDir = $this->plugin_path . DIRECTORY_SEPARATOR
            . $pluginKey . DIRECTORY_SEPARATOR
            . 'resource' . DIRECTORY_SEPARATOR
            . 'database' . DIRECTORY_SEPARATOR
            . 'migrations';

        if (!is_dir($migrationDir)) {
            return 0;
        }

        $files = scandir($migrationDir);
        $count = 0;
        foreach ($files as $file) {
            if ($file !== '.' && $file !== '..' && pathinfo($file, PATHINFO_EXTENSION) === 'php') {
                $count++;
            }
        }

        return $count;
    }
}
