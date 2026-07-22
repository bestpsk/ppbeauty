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
 *+------------------
 */

namespace app\adminapi\controller\system;

use app\adminapi\controller\Crud;
use app\adminapi\middleware\AccessTokenMiddleware;
use app\adminapi\middleware\OperationMiddleware;
use app\adminapi\middleware\PermissionMiddleware;
use app\adminapi\schema\request\system\store\StoreQueryRequest;
use app\adminapi\schema\response\system\StoreResponse;
use app\adminapi\validate\system\store\StoreValidate;
use app\schema\request\IdRequest;
use app\service\admin\system\store\StoreService;
use core\foundation\tool\Json;
use madong\swagger\annotation\response\PageResponse;
use madong\swagger\annotation\response\SimpleResponse;
use madong\swagger\attribute\Permission;
use OpenApi\Attributes as OA;
use WebmanTech\Swagger\DTO\SchemaConstants;
use support\annotation\Middleware;
use support\Request;

/**
 * 租户端门店管理控制器（只读 + 编辑门店配置）
 *
 * 门店创建/删除由平台端（platform）控制，按套餐配额收费
 * 租户端仅可查看门店列表、查看详情、编辑门店配置（不能修改 tenant_id/start_time/expire_time）
 */
#[Middleware(AccessTokenMiddleware::class, PermissionMiddleware::class, OperationMiddleware::class)]
final class StoreController extends Crud
{
    public function __construct(StoreService $service, StoreValidate $validate)
    {
        $this->service  = $service;
        $this->validate = $validate;
    }

    #[OA\Get(
        path: '/system/store',
        summary: '门店列表',
        tags: ['门店管理'],
        x: [SchemaConstants::X_SCHEMA_REQUEST => StoreQueryRequest::class]
    )]
    #[Permission(code: 'system:store:list')]
    #[PageResponse(StoreResponse::class)]
    public function index(Request $request): \support\Response
    {
        try {
            [$where, $format, $limit, $field, $order, $page] = $this->selectInput($request);
            $methods         = [
                'select' => 'formatSelect',
                'normal' => 'formatNormal',
            ];
            $format_function = $methods[$format] ?? 'formatNormal';
            $total           = $this->service->getCount($where);
            $list            = $this->service->selectList($where, $field, $page, $limit, $order, [], false);
            return call_user_func([$this, $format_function], $list, $total);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/system/store/{id}',
        summary: '更新门店配置',
        tags: ['门店管理'],
    )]
    #[Permission(code: 'system:store:update')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function update(Request $request): \support\Response
    {
        try {
            $id   = $request->route->param('id');
            $data = $this->inputFilter($request->all(), ['payment_config']);
            // 强制移除租户不可修改的字段（归属、时效由平台端控制）
            unset($data['tenant_id'], $data['start_time'], $data['expire_time']);
            if (isset($this->validate) && $this->validate) {
                if (!$this->validate->scene('update')->check($data)) {
                    throw new \Exception($this->validate->getError());
                }
            }
            $this->service->update($id, $data);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/system/store/{id}',
        summary: '门店详情',
        tags: ['门店管理'],
        x: [
            SchemaConstants::X_PROPERTY_IN => 'id',
            SchemaConstants::X_SCHEMA_REQUEST => IdRequest::class,
        ]
    )]
    #[Permission(code: 'system:store:read')]
    #[SimpleResponse(StoreResponse::class, example: '{"code":0,"msg":"ok","data":null}')]
    public function show(Request $request): \support\Response
    {
        return parent::show($request);
    }

    #[OA\Get(
        path: '/system/store/{id}/depts',
        summary: '门店已分配的部门列表',
        tags: ['门店管理'],
    )]
    #[Permission(code: 'system:store:assignDepts')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":[]}')]
    public function depts(Request $request, $id): \support\Response
    {
        try {
            $data = $this->service->getDepts((string)$id);
            return Json::success('ok', $data);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/system/store/{id}/depts',
        summary: '分配部门到门店（全量覆盖）',
        tags: ['门店管理'],
    )]
    #[Permission(code: 'system:store:assignDepts')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function assignDepts(Request $request, $id): \support\Response
    {
        try {
            $deptIds = (array)$request->input('dept_ids', []);
            $this->service->syncDepts((string)$id, $deptIds);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/system/store/accessible',
        summary: '获取当前用户可访问的门店列表',
        tags: ['门店管理'],
    )]
    public function accessible(Request $request): \support\Response
    {
        try {
            $list = $this->service->getAccessibleStores();
            return Json::success('ok', $list);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }
}
