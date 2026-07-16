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

namespace app\platform\controller\tenant;

use app\adminapi\validate\system\store\StoreValidate;
use app\platform\controller\Base;
use app\service\admin\system\store\StoreService;
use core\foundation\tool\Json;
use madong\swagger\annotation\response\PageResponse;
use madong\swagger\annotation\response\SimpleResponse;
use OpenApi\Attributes as OA;
use support\annotation\Middleware;
use support\Request;

/**
 * 平台端门店管理控制器
 *
 * 平台端负责创建/删除门店（控制收费），按套餐配额限制门店数量
 * 路由前缀 /platformapi/tenant/store
 */
#[Middleware(\app\platform\middleware\AccessTokenMiddleware::class, \app\platform\middleware\OperationMiddleware::class)]
final class StoreController extends Base
{
    public function __construct(StoreService $service, StoreValidate $validate)
    {
        $this->service  = $service;
        $this->validate = $validate;
    }

    #[OA\Get(
        path: '/tenant/store',
        summary: '门店列表',
        tags: ['门店管理'])
    ]
    #[PageResponse(schema: [], example: [])]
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

    #[OA\Post(
        path: '/tenant/store',
        summary: '创建门店',
        tags: ['门店管理'])
    ]
    #[SimpleResponse(schema: [], example: [])]
    public function store(Request $request): \support\Response
    {
        try {
            $data = $this->inputFilter($request->all(), ['payment_config']);
            if (isset($this->validate) && $this->validate) {
                if (!$this->validate->scene('store')->check($data)) {
                    throw new \Exception($this->validate->getError());
                }
            }
            $model = $this->service->save($data);
            if (empty($model)) {
                throw new \RuntimeException('创建失败');
            }
            $pk = $model->getPk();
            return Json::success('创建成功', [$pk => $model->getData($pk)]);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/tenant/store/{id}',
        summary: '门店详情',
        tags: ['门店管理'])
    ]
    #[SimpleResponse(schema: [], example: [])]
    public function show(Request $request): \support\Response
    {
        return parent::show($request);
    }

    #[OA\Put(
        path: '/tenant/store/{id}',
        summary: '更新门店',
        tags: ['门店管理'])
    ]
    #[SimpleResponse(schema: [], example: [])]
    public function update(Request $request): \support\Response
    {
        try {
            $id   = $request->route->param('id');
            $data = $this->inputFilter($request->all(), ['payment_config']);
            if (isset($this->validate) && $this->validate) {
                if (!$this->validate->scene('update')->check($data)) {
                    throw new \Exception($this->validate->getError());
                }
            }
            $this->service->update($id, $data);
            return Json::success('更新成功');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Delete(
        path: '/tenant/store/{id}',
        summary: '删除门店',
        tags: ['门店管理'])
    ]
    #[SimpleResponse(schema: [], example: [])]
    public function destroy(Request $request): \support\Response
    {
        return parent::destroy($request);
    }

    #[OA\Delete(
        path: '/tenant/store',
        summary: '批量删除门店',
        tags: ['门店管理'])
    ]
    #[SimpleResponse(schema: [], example: [])]
    public function batchDelete(Request $request): \support\Response
    {
        return parent::destroy($request);
    }

    #[OA\Get(
        path: '/tenant/store/quota/{tenantId}',
        summary: '查询租户门店配额',
        tags: ['门店管理'],
        parameters: [
            new OA\Parameter(name: 'tenantId', description: '租户ID', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ])
    ]
    #[SimpleResponse(schema: [], example: [])]
    public function quota(Request $request): \support\Response
    {
        try {
            $tenantId = $request->route->param('tenantId');
            $quota    = $this->service->getTenantStoreQuota($tenantId);
            return Json::success('ok', $quota);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }
}
