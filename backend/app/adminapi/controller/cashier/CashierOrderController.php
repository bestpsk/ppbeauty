<?php
declare(strict_types=1);

namespace app\adminapi\controller\cashier;

use app\adminapi\controller\Crud;
use app\adminapi\middleware\AccessTokenMiddleware;
use app\adminapi\middleware\OperationMiddleware;
use app\adminapi\middleware\PermissionMiddleware;
use app\adminapi\validate\cashier\cashier\CashierOrderValidate;
use app\adminapi\validate\cashier\cashier\CashierPendingOrderValidate;
use app\adminapi\validate\cashier\cashier\CashierServiceRecordValidate;
use app\service\admin\cashier\cashier\CashierOrderService;
use core\foundation\exception\handler\AdminException;
use core\foundation\tool\Json;
use madong\swagger\annotation\response\PageResponse;
use madong\swagger\annotation\response\SimpleResponse;
use madong\swagger\attribute\Permission;
use OpenApi\Attributes as OA;
use support\annotation\Middleware;
use support\Request;

/**
 * 收银订单控制器
 */
#[Middleware(AccessTokenMiddleware::class, PermissionMiddleware::class, OperationMiddleware::class)]
final class CashierOrderController extends Crud
{
    public function __construct(CashierOrderService $service, CashierOrderValidate $validate)
    {
        $this->service  = $service;
        $this->validate = $validate;
    }

    #[OA\Get(
        path: '/cashier/order',
        summary: '收银订单列表',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:list')]
    #[PageResponse]
    public function index(Request $request): \support\Response
    {
        return parent::index($request);
    }

    #[OA\Post(
        path: '/cashier/order',
        summary: '创建收银订单',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:create')]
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
            $pk = $model->getPk();
            return Json::success('ok', [$pk => $model->getAttribute($pk)]);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/order/pending-list',
        summary: '挂单列表（store_id 为空时按租户隔离返回全部）',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:list')]
    #[SimpleResponse]
    public function pendingList(Request $request): \support\Response
    {
        try {
            $storeId = $request->input('store_id', '');
            $list = $this->service->getPendingList($storeId !== '' ? (string)$storeId : null);
            return Json::success('ok', $list);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/order/pending-by-customer/{customerId}',
        summary: '按顾客查询挂单',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:list')]
    #[SimpleResponse]
    public function pendingByCustomer(Request $request): \support\Response
    {
        try {
            $customerId = $request->route->param('customerId');
            if (empty($customerId)) {
                throw new AdminException('参数错误');
            }
            $list = $this->service->getPendingByCustomer((string)$customerId);
            return Json::success('ok', $list);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Post(
        path: '/cashier/order/pending',
        summary: '保存挂单',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:create')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":{"id":"123"}}')]
    public function savePending(Request $request): \support\Response
    {
        try {
            $data            = $request->all();
            $pendingValidate = new CashierPendingOrderValidate();
            if (!$pendingValidate->scene('store')->check($data)) {
                throw new \Exception($pendingValidate->getError());
            }
            $model = $this->service->savePendingOrder($data);
            if (empty($model)) {
                throw new AdminException('保存挂单失败');
            }
            $pk = $model->getPk();
            return Json::success('ok', [$pk => $model->getAttribute($pk)]);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/order/pending/{id}',
        summary: '获取挂单详情',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:read')]
    #[SimpleResponse]
    public function getPending(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $model = $this->service->getPendingOrder((string)$id);
            if (empty($model)) {
                throw new AdminException('挂单不存在');
            }
            return Json::success('ok', $model->toArray());
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Delete(
        path: '/cashier/order/pending/{id}',
        summary: '删除挂单',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:delete')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function deletePending(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $this->service->deletePendingOrder((string)$id);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    // ==================== 服务记录 ====================

    #[OA\Get(
        path: '/cashier/order/service-record',
        summary: '服务记录列表（支持按进度/门店/部门/顾客筛选）',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:service-record:list')]
    #[SimpleResponse]
    public function serviceRecordList(Request $request): \support\Response
    {
        try {
            $filters = [
                'store_id'         => $request->input('store_id', ''),
                'department_id'    => $request->input('department_id', ''),
                'customer_id'      => $request->input('customer_id', ''),
                'service_progress' => $request->input('service_progress', ''),
            ];
            $list = $this->service->getServiceRecordList($filters);
            return Json::success('ok', $list);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Post(
        path: '/cashier/order/service-record',
        summary: '创建服务记录（选顾客开 Tab 时调用）',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:service-record:create')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":{"id":"123"}}')]
    public function serviceRecordCreate(Request $request): \support\Response
    {
        try {
            $data = $request->all();
            $validate = new CashierServiceRecordValidate();
            if (!$validate->scene('store')->check($data)) {
                throw new \Exception($validate->getError());
            }
            $model = $this->service->createServiceRecord($data);
            if (empty($model)) {
                throw new AdminException('创建服务记录失败');
            }
            $pk = $model->getPk();
            return Json::success('ok', [$pk => $model->getAttribute($pk)]);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/cashier/order/service-record/{id}',
        summary: '更新服务记录',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:service-record:update')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function serviceRecordUpdate(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $data = $request->all();
            $validate = new CashierServiceRecordValidate();
            if (!$validate->scene('update')->check($data)) {
                throw new \Exception($validate->getError());
            }
            $this->service->updateServiceRecord((string)$id, $data);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/cashier/order/service-record/{id}/checkin',
        summary: '服务记录签到',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:service-record:checkin')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function serviceRecordCheckin(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $this->service->checkin((string)$id);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/cashier/order/service-record/{id}/progress',
        summary: '更新服务进度',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:service-record:progress')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function serviceRecordProgress(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $progress = $request->input('service_progress', '');
            if (empty($progress)) {
                throw new AdminException('服务进度不能为空');
            }
            $this->service->updateServiceProgress((string)$id, (string)$progress);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Delete(
        path: '/cashier/order/service-record/{id}',
        summary: '删除服务记录',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:service-record:delete')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function serviceRecordDelete(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $this->service->deleteServiceRecord((string)$id);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/cashier/order/audit/{id}',
        summary: '审核订单',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:audit')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function audit(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $this->service->auditOrder((string)$id);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/cashier/order/cancel/{id}',
        summary: '取消订单',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:cancel')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function cancel(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $this->service->cancelOrder((string)$id);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/order/{id}',
        summary: '收银订单详情',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:read')]
    #[SimpleResponse]
    public function show(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $model = $this->service->getDetail((string)$id);
            if (empty($model)) {
                throw new AdminException('数据不存在');
            }
            return Json::success('ok', $model->toArray());
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/cashier/order/{id}',
        summary: '更新收银订单',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:update')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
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
            if (empty($id)) {
                $model      = $this->service->getModel();
                $primaryKey = $model->getKeyName();
                if (!array_key_exists($primaryKey, $data)) {
                    throw new \Exception('参数异常缺少参数:' . $primaryKey);
                }
                $id = $data[$primaryKey];
            }
            $this->service->update($id, $data);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Delete(
        path: '/cashier/order/{id}',
        summary: '删除收银订单',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:delete')]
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
