<?php
declare(strict_types=1);

namespace app\adminapi\controller\member;

use app\adminapi\controller\Crud;
use app\adminapi\middleware\AccessTokenMiddleware;
use app\adminapi\middleware\OperationMiddleware;
use app\adminapi\middleware\PermissionMiddleware;
use app\adminapi\validate\member\customer\MemberLevelValidate;
use app\service\admin\member\customer\MemberLevelService;
use core\foundation\exception\handler\AdminException;
use core\foundation\tool\Json;
use madong\swagger\annotation\response\PageResponse;
use madong\swagger\annotation\response\SimpleResponse;
use madong\swagger\attribute\Permission;
use OpenApi\Attributes as OA;
use support\annotation\Middleware;
use support\Request;

/**
 * 会员等级控制器
 */
#[Middleware(AccessTokenMiddleware::class, PermissionMiddleware::class, OperationMiddleware::class)]
final class MemberLevelController extends Crud
{
    public function __construct(MemberLevelService $service, MemberLevelValidate $validate)
    {
        $this->service  = $service;
        $this->validate = $validate;
    }

    #[OA\Get(
        path: '/member/level',
        summary: '会员等级列表',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:level:list')]
    #[PageResponse]
    public function index(Request $request): \support\Response
    {
        return parent::index($request);
    }

    #[OA\Post(
        path: '/member/level',
        summary: '新增会员等级',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:level:create')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":{"id":"123"}}')]
    public function store(Request $request): \support\Response
    {
        try {
            $data = $this->insertInput($request);
            // 保留 benefits（关联字段，不在模型 getFields 中，会被 inputFilter 删除）
            $all = $request->all();
            if (isset($all['benefits'])) {
                $data['benefits'] = $all['benefits'];
            }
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
        path: '/member/level/{id}',
        summary: '更新会员等级',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:level:update')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function update(Request $request): \support\Response
    {
        try {
            $id   = $request->route->param('id');
            $data = $this->insertInput($request);
            // 保留 benefits
            $all = $request->all();
            if (isset($all['benefits'])) {
                $data['benefits'] = $all['benefits'];
            }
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
        path: '/member/level/{id}',
        summary: '会员等级详情',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:level:read')]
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
        path: '/member/level/{id}',
        summary: '删除会员等级',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:level:delete')]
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
}
