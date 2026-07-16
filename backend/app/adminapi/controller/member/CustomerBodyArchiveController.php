<?php
declare(strict_types=1);

namespace app\adminapi\controller\member;

use app\adminapi\controller\Crud;
use app\adminapi\middleware\AccessTokenMiddleware;
use app\adminapi\middleware\OperationMiddleware;
use app\adminapi\middleware\PermissionMiddleware;
use app\adminapi\validate\member\customer\CustomerBodyArchiveValidate;
use app\service\admin\member\customer\CustomerBodyArchiveService;
use core\foundation\exception\handler\AdminException;
use core\foundation\tool\Json;
use madong\swagger\annotation\response\SimpleResponse;
use madong\swagger\attribute\Permission;
use OpenApi\Attributes as OA;
use support\annotation\Middleware;
use support\Request;

/**
 * 顾客体档案控制器
 */
#[Middleware(AccessTokenMiddleware::class, PermissionMiddleware::class, OperationMiddleware::class)]
final class CustomerBodyArchiveController extends Crud
{
    public function __construct(CustomerBodyArchiveService $service, CustomerBodyArchiveValidate $validate)
    {
        $this->service  = $service;
        $this->validate = $validate;
    }

    #[OA\Get(
        path: '/member/customer-body-archive/{customerId}',
        summary: '获取顾客体档案',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:customer-body-archive:get')]
    #[SimpleResponse]
    public function getByCustomer(Request $request, $customerId): \support\Response
    {
        try {
            if (empty($customerId)) {
                throw new AdminException('参数错误');
            }
            $model = $this->service->getByCustomerId($customerId);
            return Json::success('ok', $model ? $model->toArray() : null);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Post(
        path: '/member/customer-body-archive',
        summary: '保存顾客体档案',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:customer-body-archive:save')]
    #[SimpleResponse]
    public function save(Request $request): \support\Response
    {
        try {
            $data = $request->all();
            if (isset($this->validate) && $this->validate) {
                if (!$this->validate->scene('store')->check($data)) {
                    throw new \Exception($this->validate->getError());
                }
            }
            $model = $this->service->saveOrUpdate($data);
            if (empty($model)) {
                throw new AdminException('保存失败');
            }
            return Json::success('ok', ['id' => $model->id]);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }
}
