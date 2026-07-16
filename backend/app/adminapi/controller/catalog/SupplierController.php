<?php
declare(strict_types=1);

namespace app\adminapi\controller\catalog;

use app\adminapi\controller\Crud;
use app\adminapi\middleware\AccessTokenMiddleware;
use app\adminapi\middleware\OperationMiddleware;
use app\adminapi\middleware\PermissionMiddleware;
use app\adminapi\validate\catalog\supplier\SupplierValidate;
use app\service\admin\catalog\supplier\SupplierService;
use core\foundation\exception\handler\AdminException;
use core\foundation\tool\Json;
use madong\swagger\annotation\response\PageResponse;
use madong\swagger\annotation\response\SimpleResponse;
use madong\swagger\attribute\Permission;
use OpenApi\Attributes as OA;
use support\annotation\Middleware;
use support\Request;

/**
 * 供应商管理控制器
 *
 * 供应商基础档案 CRUD，为产品管理模块提供前置依赖
 */
#[Middleware(AccessTokenMiddleware::class, PermissionMiddleware::class, OperationMiddleware::class)]
final class SupplierController extends Crud
{
    public function __construct(SupplierService $service, SupplierValidate $validate)
    {
        $this->service  = $service;
        $this->validate = $validate;
    }

    #[OA\Get(
        path: '/catalog/supplier',
        summary: '供应商列表',
        tags: ['供应商管理'],
    )]
    #[Permission(code: 'catalog:supplier:list')]
    #[PageResponse]
    public function index(Request $request): \support\Response
    {
        return parent::index($request);
    }

    #[OA\Post(
        path: '/catalog/supplier',
        summary: '新增供应商',
        tags: ['供应商管理'],
    )]
    #[Permission(code: 'catalog:supplier:create')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":{"id":"123"}}')]
    public function store(Request $request): \support\Response
    {
        try {
            $data = $this->insertInput($request);
            if (isset($this->validate) && $this->validate) {
                if (!$this->validate->scene('store')->check($data)) {
                    throw new \Exception($this->validate->getError());
                }
            }
            $model = $this->service->save($data);
            if (empty($model)) {
                throw new AdminException('插入失败');
            }
            $pk = $model->getPk();
            return Json::success('ok', [$pk => $model->getAttribute($pk)]);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/catalog/supplier/{id}',
        summary: '更新供应商',
        tags: ['供应商管理'],
    )]
    #[Permission(code: 'catalog:supplier:update')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function update(Request $request): \support\Response
    {
        return parent::update($request);
    }

    #[OA\Get(
        path: '/catalog/supplier/{id}',
        summary: '供应商详情',
        tags: ['供应商管理'],
    )]
    #[Permission(code: 'catalog:supplier:read')]
    #[SimpleResponse]
    public function show(Request $request): \support\Response
    {
        return parent::show($request);
    }

    #[OA\Delete(
        path: '/catalog/supplier/{id}',
        summary: '删除供应商',
        tags: ['供应商管理'],
    )]
    #[Permission(code: 'catalog:supplier:delete')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function destroy(Request $request): \support\Response
    {
        return parent::destroy($request);
    }
}
