<?php
declare(strict_types=1);

namespace app\adminapi\controller\catalog;

use app\adminapi\controller\Crud;
use app\adminapi\middleware\AccessTokenMiddleware;
use app\adminapi\middleware\OperationMiddleware;
use app\adminapi\middleware\PermissionMiddleware;
use app\adminapi\validate\catalog\service\ServiceConsumableValidate;
use app\service\admin\catalog\service\ServiceConsumableService;
use core\foundation\exception\handler\AdminException;
use core\foundation\tool\Json;
use madong\swagger\annotation\response\PageResponse;
use madong\swagger\annotation\response\SimpleResponse;
use madong\swagger\attribute\Permission;
use OpenApi\Attributes as OA;
use support\annotation\Middleware;
use support\Request;

/**
 * 项目耗料配置控制器
 *
 * 管理项目消耗的产品配置，动态成本核算依据
 */
#[Middleware(AccessTokenMiddleware::class, PermissionMiddleware::class, OperationMiddleware::class)]
final class ServiceConsumableController extends Crud
{
    public function __construct(ServiceConsumableService $service, ServiceConsumableValidate $validate)
    {
        $this->service  = $service;
        $this->validate = $validate;
    }

    #[OA\Get(
        path: '/catalog/service-consumable',
        summary: '耗料配置列表',
        tags: ['项目管理'],
    )]
    #[Permission(code: 'catalog:service-consumable:list')]
    #[PageResponse]
    public function index(Request $request): \support\Response
    {
        return parent::index($request);
    }

    #[OA\Post(
        path: '/catalog/service-consumable',
        summary: '新增耗料配置',
        tags: ['项目管理'],
    )]
    #[Permission(code: 'catalog:service-consumable:create')]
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
        path: '/catalog/service-consumable/{id}',
        summary: '更新耗料配置',
        tags: ['项目管理'],
    )]
    #[Permission(code: 'catalog:service-consumable:update')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function update(Request $request): \support\Response
    {
        return parent::update($request);
    }

    #[OA\Get(
        path: '/catalog/service-consumable/{id}',
        summary: '耗料配置详情',
        tags: ['项目管理'],
    )]
    #[Permission(code: 'catalog:service-consumable:read')]
    #[SimpleResponse]
    public function show(Request $request): \support\Response
    {
        return parent::show($request);
    }

    #[OA\Delete(
        path: '/catalog/service-consumable/{id}',
        summary: '删除耗料配置',
        tags: ['项目管理'],
    )]
    #[Permission(code: 'catalog:service-consumable:delete')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function destroy(Request $request): \support\Response
    {
        return parent::destroy($request);
    }
}
