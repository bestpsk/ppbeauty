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

namespace app\adminapi\controller\plugin;

use app\adminapi\controller\Base;
use app\adminapi\middleware\AccessTokenMiddleware;
use app\adminapi\middleware\OperationMiddleware;
use app\adminapi\middleware\PermissionMiddleware;
use app\service\admin\plugin\TenantPluginService;
use core\business\plugin\traits\SseStreamTrait;
use core\foundation\tool\Sse;
use core\foundation\tool\Json;
use madong\swagger\annotation\response\SimpleResponse;
use madong\swagger\attribute\Permission;
use OpenApi\Attributes as OA;
use support\annotation\Middleware;
use support\Request;
use support\Response;

#[OA\Tag(name: '租户插件', description: '应用管理-租户插件')]
#[Middleware(AccessTokenMiddleware::class, PermissionMiddleware::class, OperationMiddleware::class)]
final class TenantPluginController extends Base
{
    use SseStreamTrait;
    public function __construct(
        private readonly TenantPluginService $tenantPluginService
    ) {
    }

    #[OA\Get(
        path: '/tenant/plugin',
        summary: '获取租户可用插件列表',
        tags: ['租户插件'],
        parameters: [
            new OA\Parameter(name: 'keyword', description: '搜索关键词', in: 'query', required: false, schema: new OA\Schema(type: 'string')),
        ]
    )]
    #[Permission('tenant:plugin:list')]
    #[SimpleResponse(example: '{"code": 0,"msg": "ok","data": []}')]
    public function index(Request $request): Response
    {
        $tenantId = $this->getTenantId();
        $keyword  = $request->input('keyword', '');
        $result   = $this->tenantPluginService->getAvailablePlugins($tenantId, $keyword);
        return Json::success('ok', $result);
    }

    #[OA\Put(
        path: '/tenant/plugin/{key}/status',
        summary: '切换插件启用/停用',
        tags: ['租户插件'],
        parameters: [
            new OA\Parameter(name: 'key', description: '插件标识', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'application/json',
                schema: new OA\Schema(
                    properties: [
                        new OA\Property(property: 'status', description: '0=停用 1=启用', type: 'integer'),
                    ]
                )
            )
        )
    )]
    #[Permission('tenant:plugin:toggle-status')]
    #[SimpleResponse(example: '{"code": 0,"msg": "操作成功"}')]
    public function toggleStatus(Request $request): Response
    {
        $key    = $request->route->param('key');
        $status = (int) $request->input('status', 0);
        $tenantId = $this->getTenantId();

        $this->tenantPluginService->toggleStatus($tenantId, $key, $status);
        return Json::success('操作成功');
    }

    #[OA\Get(
        path: '/tenant/plugin/{key}/detail',
        summary: '获取插件详情（含隔离模式信息）',
        tags: ['租户插件'],
        parameters: [
            new OA\Parameter(name: 'key', description: '插件标识', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ]
    )]
    #[Permission('tenant:plugin:detail')]
    #[SimpleResponse(example: '{"code": 0,"msg": "ok","data": {}}')]
    public function detail(Request $request): Response
    {
        $key      = $request->route->param('key');
        $tenantId = $this->getTenantId();

        $result = $this->tenantPluginService->getDetail($tenantId, $key);
        return Json::success('ok', $result);
    }

    #[OA\Get(
        path: '/tenant/plugin/{key}/cleanup-plan',
        summary: '卸载前预览清理计划',
        tags: ['租户插件'],
        parameters: [
            new OA\Parameter(name: 'key', description: '插件标识', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ]
    )]
    #[Permission('tenant:plugin:cleanup-plan')]
    #[SimpleResponse(example: '{"code": 0,"msg": "ok","data": {"items": [],"mode": "field"}}')]
    public function cleanupPlan(Request $request): Response
    {
        $key      = $request->route->param('key');
        $tenantId = $this->getTenantId();

        $result = $this->tenantPluginService->getCleanupPlan($tenantId, $key);
        return Json::success('ok', $result);
    }

    #[OA\Get(
        path: '/tenant/plugin/{key}/install',
        summary: '租户安装插件(SSE流式)',
        tags: ['租户插件'],
        parameters: [
            new OA\Parameter(name: 'key', description: '插件标识', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ]
    )]
    #[Permission('tenant:plugin:install')]
    public function install(Request $request): void
    {
        $key      = $request->route->param('key');
        $tenantId = $this->getTenantId();

        $connection = $request->connection;

        // 发送 SSE 响应头
        $this->sendSseHeaders($connection);

        try {
            // 延长执行时间，防止长时间安装被中断
            set_time_limit(0);

            $connection->send(Sse::progress('开始安装插件「' . $key . '」', 0));

            $generator = $this->tenantPluginService->install($key, $tenantId);
            foreach ($generator as $chunk) {
                $connection->send($chunk);
            }
        } catch (\Throwable $e) {
            $connection->send(Sse::error('安装失败：' . $e->getMessage()));
        }
    }

    #[OA\Get(
        path: '/tenant/plugin/{key}/uninstall',
        summary: '租户卸载插件(SSE流式)',
        tags: ['租户插件'],
        parameters: [
            new OA\Parameter(name: 'key', description: '插件标识', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ]
    )]
    #[Permission('tenant:plugin:uninstall')]
    public function uninstall(Request $request): void
    {
        $key      = $request->route->param('key');
        $tenantId = $this->getTenantId();

        $connection = $request->connection;

        // 发送 SSE 响应头
        $this->sendSseHeaders($connection);

        try {
            set_time_limit(0);
            $generator = $this->tenantPluginService->uninstall($key, $tenantId);
            foreach ($generator as $chunk) {
                $connection->send($chunk);
            }
        } catch (\Throwable $e) {
            $connection->send(Sse::error('卸载失败：' . $e->getMessage()));
        }
    }

    /**
     * 获取当前租户ID（从请求上下文获取）
     */
    private function getTenantId(): string
    {
        $tenantId = request()->tenantId ?? '';
        return (string) $tenantId;
    }
}
