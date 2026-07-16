<?php
declare(strict_types=1);

namespace app\adminapi\controller\member;

use app\adminapi\controller\Crud;
use app\adminapi\middleware\AccessTokenMiddleware;
use app\adminapi\middleware\OperationMiddleware;
use app\adminapi\middleware\PermissionMiddleware;
use app\adminapi\validate\member\customer\CustomerValidate;
use app\service\admin\member\customer\CustomerService;
use core\foundation\exception\handler\AdminException;
use core\foundation\tool\Json;
use madong\swagger\annotation\response\PageResponse;
use madong\swagger\annotation\response\SimpleResponse;
use madong\swagger\attribute\Permission;
use OpenApi\Attributes as OA;
use support\annotation\Middleware;
use support\Request;

/**
 * 会员管理控制器
 */
#[Middleware(AccessTokenMiddleware::class, PermissionMiddleware::class, OperationMiddleware::class)]
final class CustomerController extends Crud
{
    public function __construct(CustomerService $service, CustomerValidate $validate)
    {
        $this->service  = $service;
        $this->validate = $validate;
    }

    #[OA\Get(
        path: '/member/customer',
        summary: '会员管理列表',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:customer:list')]
    #[PageResponse]
    public function index(Request $request): \support\Response
    {
        return parent::index($request);
    }

    #[OA\Post(
        path: '/member/customer',
        summary: '新增顾客',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:customer:create')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":{"id":"123"}}')]
    public function store(Request $request): \support\Response
    {
        try {
            $data = $this->insertInput($request);
            // profile 是 biz_customer_profile 子表字段，inputFilter 会按主表字段过滤掉，需手动注入
            $data['profile'] = $request->input('profile', []);
            // 归属管理者/服务人是关联表字段，需手动注入
            $data['belong_manager_ids'] = $request->input('belong_manager_ids', []);
            $data['belong_server_ids'] = $request->input('belong_server_ids', []);
            if (isset($this->validate) && $this->validate) {
                if (!$this->validate->scene('store')->check($data)) {
                    throw new \Exception($this->validate->getError());
                }
            }
            $model = $this->service->save($data);
            if (empty($model)) {
                throw new AdminException('创建失败');
            }
            $pk = $model->getPk();
            return Json::success('ok', [$pk => $model->getAttribute($pk)]);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/member/customer/{id}',
        summary: '更新顾客',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:customer:update')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function update(Request $request): \support\Response
    {
        try {
            $id   = $request->route->param('id');
            $data = $this->insertInput($request);
            // profile 是 biz_customer_profile 子表字段，inputFilter 会按主表字段过滤掉，需手动注入
            $data['profile'] = $request->input('profile', []);
            // 归属管理者/服务人是关联表字段，需手动注入
            $data['belong_manager_ids'] = $request->input('belong_manager_ids', []);
            $data['belong_server_ids'] = $request->input('belong_server_ids', []);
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
        path: '/member/customer/{id}',
        summary: '顾客详情',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:customer:read')]
    #[SimpleResponse]
    public function show(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $model = $this->service->getDetail($id);
            if (empty($model)) {
                throw new AdminException('数据不存在');
            }
            return Json::success('ok', $model->toArray());
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Delete(
        path: '/member/customer/{id}',
        summary: '删除顾客',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:customer:delete')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function destroy(Request $request): \support\Response
    {
        try {
            $data = $this->getDeleteIds($request);
            if (empty($data)) {
                throw new AdminException('删除参数不能为空');
            }
            $ids = is_array($data) ? $data : explode(',', $data);
            foreach ($ids as $id) {
                $this->service->destroy($id);
            }
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/member/customer/{id}/consumption-summary',
        summary: '顾客消费记录汇总',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:customer:read')]
    #[SimpleResponse]
    public function consumptionSummary(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            // 获取消费统计
            $summary = $this->service->getConsumptionSummary($id);
            return Json::success('ok', $summary);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }
}
