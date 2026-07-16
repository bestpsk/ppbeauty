<?php
declare(strict_types=1);

namespace app\adminapi\controller\member;

use app\adminapi\controller\Crud;
use app\adminapi\middleware\AccessTokenMiddleware;
use app\adminapi\middleware\OperationMiddleware;
use app\adminapi\middleware\PermissionMiddleware;
use app\adminapi\validate\member\customer\CustomerFaceArchiveValidate;
use app\service\admin\member\customer\CustomerFaceArchiveService;
use core\foundation\exception\handler\AdminException;
use core\foundation\tool\Json;
use madong\swagger\annotation\response\SimpleResponse;
use madong\swagger\attribute\Permission;
use OpenApi\Attributes as OA;
use support\annotation\Middleware;
use support\Request;

/**
 * 顾客面部档案控制器
 */
#[Middleware(AccessTokenMiddleware::class, PermissionMiddleware::class, OperationMiddleware::class)]
final class CustomerFaceArchiveController extends Crud
{
    public function __construct(CustomerFaceArchiveService $service, CustomerFaceArchiveValidate $validate)
    {
        $this->service  = $service;
        $this->validate = $validate;
    }

    #[OA\Get(
        path: '/member/customer-face-archive/{customerId}',
        summary: '获取顾客面部档案',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:customer-face-archive:get')]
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
        path: '/member/customer-face-archive',
        summary: '保存顾客面部档案',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:customer-face-archive:save')]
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
