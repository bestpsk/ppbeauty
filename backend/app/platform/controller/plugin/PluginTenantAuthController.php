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

namespace app\platform\controller\plugin;

use app\platform\controller\Base;
use app\platform\service\plugin\PluginTenantAuthService;
use core\foundation\tool\Json;
use madong\swagger\annotation\response\SimpleResponse;
use madong\swagger\annotation\response\PageResponse;
use madong\swagger\attribute\Permission;
use OpenApi\Attributes as OA;
use support\annotation\Middleware;
use support\Request;

#[OA\Tag(name: '平台-租户授权', description: '平台端应用管理-租户插件授权')]
#[Middleware(\app\platform\middleware\AccessTokenMiddleware::class)]
final class PluginTenantAuthController extends Base
{
    public function __construct(
        private readonly PluginTenantAuthService $tenantAuthService
    ) {
    }

    #[OA\Get(
        path: '/plugin/tenant-auth',
        summary: '获取租户授权列表',
        tags: ['平台-租户授权'],
        parameters: [
            new OA\Parameter(name: 'page', description: '页码', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'limit', description: '每页数量', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'tenant_id', description: '租户ID', in: 'query', required: true, schema: new OA\Schema(type: 'string')),
        ]
    )]
    #[Permission('platform:plugin:tenant-auth:list')]
    #[PageResponse(example: '{"code": 0,"msg": "ok","data": {"list": [],"total": 0}}')]
    public function index(Request $request): \support\Response
    {
        $tenantId = $request->input('tenant_id', '');

        $result = $this->tenantAuthService->getAuthList($tenantId);
        // 统一响应字段名: list → items
        if (isset($result['list'])) {
            $result['items'] = $result['list'];
            unset($result['list']);
        }
        return Json::success('ok', $result);
    }

    #[OA\Post(
        path: '/plugin/tenant-auth',
        summary: '批量设置租户插件授权',
        tags: ['平台-租户授权'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'application/json',
                schema: new OA\Schema(
                    properties: [
                        new OA\Property(property: 'tenant_id', description: '租户ID', type: 'string'),
                        new OA\Property(property: 'plugin_keys', description: '插件标识列表', type: 'array', items: new OA\Items(type: 'string')),
                        new OA\Property(property: 'auth_status', description: '授权状态: authorized/trial', type: 'string'),
                    ]
                )
            )
        )
    )]
    #[Permission('platform:plugin:tenant-auth:store')]
    #[SimpleResponse(example: '{"code": 0,"msg": "授权设置成功"}')]
    public function store(Request $request): \support\Response
    {
        $tenantId   = $request->input('tenant_id', '');
        $pluginKeys = $request->input('plugin_keys', []);
        $authStatus = $request->input('auth_status', 'authorized');

        $this->tenantAuthService->setAuth($tenantId, $pluginKeys, $authStatus);
        return Json::success('授权设置成功');
    }
}
