<?php
declare(strict_types=1);

namespace app\adminapi\controller\hr;

use app\adminapi\controller\Crud;
use app\adminapi\middleware\AccessTokenMiddleware;
use app\adminapi\middleware\OperationMiddleware;
use app\adminapi\middleware\PermissionMiddleware;
use app\adminapi\validate\hr\employee\EmployeeValidate;
use app\service\admin\hr\employee\EmployeeService;
use core\foundation\exception\handler\AdminException;
use core\foundation\tool\Json;
use madong\swagger\attribute\Permission;
use OpenApi\Attributes as OA;
use support\annotation\Middleware;
use support\Request;

/**
 * 员工管理控制器
 *
 * 管理员工档案，支持无登录账号员工创建
 */
#[Middleware(AccessTokenMiddleware::class, PermissionMiddleware::class, OperationMiddleware::class)]
final class EmployeeController extends Crud
{
    public function __construct(EmployeeService $service, EmployeeValidate $validate)
    {
        $this->service  = $service;
        $this->validate = $validate;
    }

    #[OA\Get(path: '/hr/employee', summary: '员工列表', tags: ['员工管理'])]
    #[Permission(code: 'hr:employee:list')]
    public function index(Request $request): \support\Response
    {
        return parent::index($request);
    }

    #[OA\Post(path: '/hr/employee', summary: '新增员工', tags: ['员工管理'])]
    #[Permission(code: 'hr:employee:create')]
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

    #[OA\Put(path: '/hr/employee/{id}', summary: '更新员工', tags: ['员工管理'])]
    #[Permission(code: 'hr:employee:update')]
    public function update(Request $request): \support\Response
    {
        try {
            $id   = $request->route->param('id');
            $data = $this->insertInput($request);
            if (isset($this->validate) && $this->validate) {
                if (!$this->validate->scene('update')->check($data)) {
                    throw new \Exception($this->validate->getError());
                }
            }
            $this->service->update($id, $data);
            return Json::success('ok', []);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    /**
     * 重写 insertInput：跳过密码哈希（由 EmployeeService 处理），保留非数据库字段
     */
    protected function insertInput(Request $request): array
    {
        $data = $this->inputFilter($request->all(), ['dept_id_list', 'post_id_list', 'profile']);
        return $data;
    }

    #[OA\Get(path: '/hr/employee/{id}', summary: '员工详情', tags: ['员工管理'])]
    #[Permission(code: 'hr:employee:read')]
    public function show(Request $request): \support\Response
    {
        try {
            $id   = $request->route->param('id');
            $data = $this->service->get($id);
            if (empty($data)) {
                throw new AdminException('数据未找到', 400);
            }
            return Json::success('ok', $data->toArray());
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage(), [], $e->getCode());
        }
    }

    #[OA\Delete(path: '/hr/employee/{id}', summary: '删除员工', tags: ['员工管理'])]
    #[Permission(code: 'hr:employee:delete')]
    public function destroy(Request $request): \support\Response
    {
        return parent::destroy($request);
    }

    /**
     * 为无登录员工开通账号
     */
    #[OA\Post(path: '/hr/employee/{id}/enable-login', summary: '开通登录账号', tags: ['员工管理'])]
    #[Permission(code: 'hr:employee:update')]
    public function enableLogin(Request $request): \support\Response
    {
        try {
            $id   = $request->route->param('id');
            $data = $request->post();
            $this->service->enableLogin($id, $data);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }
}
