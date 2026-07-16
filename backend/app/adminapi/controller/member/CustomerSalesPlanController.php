<?php
declare(strict_types=1);

namespace app\adminapi\controller\member;

use app\adminapi\controller\Crud;
use app\adminapi\middleware\AccessTokenMiddleware;
use app\adminapi\middleware\OperationMiddleware;
use app\adminapi\middleware\PermissionMiddleware;
use app\adminapi\validate\member\customer\CustomerSalesPlanValidate;
use app\service\admin\member\customer\CustomerSalesPlanService;
use core\foundation\exception\handler\AdminException;
use core\foundation\tool\Json;
use madong\swagger\annotation\response\PageResponse;
use madong\swagger\annotation\response\SimpleResponse;
use madong\swagger\attribute\Permission;
use OpenApi\Attributes as OA;
use support\annotation\Middleware;
use support\Request;

/**
 * 顾客开单方案控制器
 */
#[Middleware(AccessTokenMiddleware::class, PermissionMiddleware::class, OperationMiddleware::class)]
final class CustomerSalesPlanController extends Crud
{
    public function __construct(CustomerSalesPlanService $service, CustomerSalesPlanValidate $validate)
    {
        $this->service  = $service;
        $this->validate = $validate;
    }

    #[OA\Get(
        path: '/member/customer-sales-plan',
        summary: '开单方案列表',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:customer-sales-plan:list')]
    #[PageResponse]
    public function index(Request $request): \support\Response
    {
        return parent::index($request);
    }

    #[OA\Get(
        path: '/member/customer-sales-plan/{id}',
        summary: '开单方案详情',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:customer-sales-plan:read')]
    #[SimpleResponse]
    public function show(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $model = $this->service->getDetailWithItems($id);
            if (empty($model)) {
                throw new AdminException('数据不存在');
            }
            return Json::success('ok', $model->toArray());
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Post(
        path: '/member/customer-sales-plan',
        summary: '新增开单方案',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:customer-sales-plan:create')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":{"id":"123"}}')]
    public function store(Request $request): \support\Response
    {
        try {
            $data = $request->all();
            if (isset($this->validate) && $this->validate) {
                if (!$this->validate->scene('store')->check($data)) {
                    throw new \Exception($this->validate->getError());
                }
            }
            $model = $this->service->save($data);
            if (empty($model)) {
                throw new AdminException('创建失败');
            }
            return Json::success('ok', ['id' => $model->id]);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/member/customer-sales-plan/{id}',
        summary: '更新开单方案',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:customer-sales-plan:update')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function update(Request $request): \support\Response
    {
        try {
            $id   = $request->route->param('id');
            $data = $request->all();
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

    #[OA\Delete(
        path: '/member/customer-sales-plan/{id}',
        summary: '删除开单方案',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:customer-sales-plan:delete')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function destroy(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $this->service->delete($id);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }
}
