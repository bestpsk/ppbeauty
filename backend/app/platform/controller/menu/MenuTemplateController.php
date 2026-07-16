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
namespace app\platform\controller\menu;
use app\platform\controller\Base;
use app\service\platform\template\MenuTemplateService;
use core\foundation\tool\Json;
use madong\swagger\annotation\response\SimpleResponse;
use OpenApi\Attributes as OA;
use support\annotation\Middleware;
use support\Request;
#[Middleware(\app\platform\middleware\AccessTokenMiddleware::class)]
final class MenuTemplateController extends Base
{
    public function __construct(MenuTemplateService $service)
    {
        $this->service = $service;
    }
    #[OA\Get(path: '/menu-template/tree', summary: '获取菜单模板树', tags: ['菜单模板'])]
    #[OA\Parameter(name: 'app', description: '菜单归属：admin=租户模板(默认)，platform=平台菜单', in: 'query', required: false, schema: new OA\Schema(type: 'string', default: 'admin'))]
    #[SimpleResponse(schema: [], example: [])]
    public function tree(Request $request): \support\Response
    {
        try {
            $app = $request->input('app', 'admin');
            $data = $this->service->getTree($app);
            return Json::success('ok', $data);
        } catch (\Throwable $e) { return Json::fail($e->getMessage()); }
    }
    #[OA\Get(path: '/menu-template', summary: '获取菜单模板列表（扁平，给CRUD组件使用）', tags: ['菜单模板'])]
    #[OA\Parameter(name: 'app', description: '菜单归属：admin=租户模板(默认)，platform=平台菜单', in: 'query', required: false, schema: new OA\Schema(type: 'string', default: 'admin'))]
    #[SimpleResponse(schema: [], example: [])]
    public function index(Request $request): \support\Response { return $this->list($request); }
    #[OA\Get(path: '/menu-template/list', summary: '获取菜单模板列表（扁平）', tags: ['菜单模板'])]
    #[OA\Parameter(name: 'app', description: '菜单归属：admin=租户模板(默认)，platform=平台菜单', in: 'query', required: false, schema: new OA\Schema(type: 'string', default: 'admin'))]
    #[SimpleResponse(schema: [], example: [])]
    public function list(Request $request): \support\Response
    {
        try {
            $app = $request->input('app', 'admin');
            $data = $this->service->getList($app);
            return Json::success('ok', $data);
        } catch (\Throwable $e) { return Json::fail($e->getMessage()); }
    }
    #[OA\Post(path: '/menu-template', summary: '创建菜单模板', tags: ['菜单模板'])]
    #[SimpleResponse(schema: [], example: [])]
    public function create(Request $request): \support\Response
    {
        try {
            $data = $request->all();
            $menu = $this->service->create($data);
            return Json::success('创建成功', $menu->toArray());
        } catch (\Throwable $e) { return Json::fail($e->getMessage()); }
    }
    #[OA\Put(path: '/menu-template/{id}', summary: '更新菜单模板', tags: ['菜单模板'])]
    #[SimpleResponse(schema: [], example: [])]
    public function update(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            $data = $request->all();
            $menu = $this->service->update((int)$id, $data);
            return Json::success('更新成功', $menu->toArray());
        } catch (\Throwable $e) { return Json::fail($e->getMessage()); }
    }
    #[OA\Delete(path: '/menu-template/{id}', summary: '删除菜单模板', tags: ['菜单模板'])]
    #[SimpleResponse(schema: [], example: [])]
    public function delete(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            $this->service->delete((int)$id);
            return Json::success('删除成功');
        } catch (\Throwable $e) { return Json::fail($e->getMessage()); }
    }

    #[OA\Post(
        path: '/system/menu/batch-store',
        summary: '批量添加菜单（从接口选择器）',
        tags: ['菜单模板'],
    )]
    #[SimpleResponse(schema: [], example: [])]
    public function batchStore(Request $request): \support\Response
    {
        try {
            $params = $request->input('menus', []);
            foreach ($params as $item) {
                $this->service->create($item);
            }
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }
}
