<?php
declare(strict_types=1);

namespace app\adminapi\controller\cashier;

use app\adminapi\controller\Crud;
use app\adminapi\middleware\AccessTokenMiddleware;
use app\adminapi\middleware\OperationMiddleware;
use app\adminapi\middleware\PermissionMiddleware;
use app\adminapi\validate\cashier\appointment\AppointmentValidate;
use app\service\admin\cashier\appointment\BedroomService;
use app\service\admin\cashier\appointment\AppointmentEmployeeConfigService;
use app\service\admin\cashier\appointment\AppointmentLogService;
use app\service\admin\cashier\appointment\AppointmentRoomConfigService;
use app\service\admin\cashier\appointment\AppointmentService;
use core\foundation\exception\handler\AdminException;
use core\foundation\tool\Json;
use madong\swagger\annotation\response\PageResponse;
use madong\swagger\annotation\response\SimpleResponse;
use madong\swagger\attribute\Permission;
use OpenApi\Attributes as OA;
use support\annotation\Middleware;
use support\Container;
use support\Request;

/**
 * 预约管理控制器
 */
#[Middleware(AccessTokenMiddleware::class, PermissionMiddleware::class, OperationMiddleware::class)]
final class AppointmentController extends Crud
{
    public function __construct(AppointmentService $service, AppointmentValidate $validate)
    {
        $this->service  = $service;
        $this->validate = $validate;
    }

    #[OA\Get(
        path: '/cashier/appointment',
        summary: '预约列表',
        tags: ['预约管理'],
    )]
    #[Permission(code: 'cashier:appointment:list')]
    #[SimpleResponse]
    public function index(Request $request): \support\Response
    {
        try {
            $list = $this->service->getList($request->all());
            return Json::success('ok', $list);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Post(
        path: '/cashier/appointment',
        summary: '创建预约',
        tags: ['预约管理'],
    )]
    #[Permission(code: 'cashier:appointment:create')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":{"id":"123","appointmentNo":"APT202607150001"}}')]
    public function store(Request $request): \support\Response
    {
        try {
            $data = $request->all();
            if (isset($this->validate) && $this->validate) {
                if (!$this->validate->scene('store')->check($data)) {
                    throw new \Exception($this->validate->getError());
                }
            }
            $result = $this->service->create($data);
            return Json::success('ok', $result);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/cashier/appointment/{id}',
        summary: '更新预约',
        tags: ['预约管理'],
    )]
    #[Permission(code: 'cashier:appointment:update')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function update(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $data = $request->all();
            if (isset($this->validate) && $this->validate) {
                if (!$this->validate->scene('update')->check($data)) {
                    throw new \Exception($this->validate->getError());
                }
            }
            $this->service->update((string)$id, $data);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Delete(
        path: '/cashier/appointment/{id}',
        summary: '删除预约',
        tags: ['预约管理'],
    )]
    #[Permission(code: 'cashier:appointment:delete')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function delete(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $this->service->delete((string)$id);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/appointment/{id}',
        summary: '预约详情',
        tags: ['预约管理'],
    )]
    #[Permission(code: 'cashier:appointment:read')]
    #[SimpleResponse]
    public function show(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $data = $this->service->getDetail((string)$id);
            return Json::success('ok', $data);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/cashier/appointment/{id}/status',
        summary: '更新预约状态',
        tags: ['预约管理'],
    )]
    #[Permission(code: 'cashier:appointment:status')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function updateStatus(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $status = $request->input('status', '');
            if (empty($status)) {
                throw new AdminException('状态不能为空');
            }
            $this->service->updateStatus((string)$id, (string)$status);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/appointment/check-availability',
        summary: '检查员工可用性',
        tags: ['预约管理'],
    )]
    #[Permission(code: 'cashier:appointment:list')]
    #[SimpleResponse]
    public function checkAvailability(Request $request): \support\Response
    {
        try {
            $params = $request->all();
            $result = $this->service->checkAvailability($params);
            return Json::success('ok', $result);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/appointment/employees',
        summary: '员工列表（含预约配置）',
        tags: ['预约管理'],
    )]
    #[Permission(code: 'cashier:appointment:list')]
    #[SimpleResponse]
    public function employees(Request $request): \support\Response
    {
        try {
            $storeId = $request->input('store_id', '');
            $list = $this->service->getEmployees($storeId !== '' ? (string)$storeId : null);
            return Json::success('ok', $list);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/appointment/rooms',
        summary: '房间列表（含配置）',
        tags: ['预约管理'],
    )]
    #[Permission(code: 'cashier:appointment:list')]
    #[SimpleResponse]
    public function rooms(Request $request): \support\Response
    {
        try {
            $storeId = $request->input('store_id', '');
            $list = $this->service->getRooms($storeId !== '' ? (string)$storeId : null);
            return Json::success('ok', $list);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/appointment/customers',
        summary: '顾客列表',
        tags: ['预约管理'],
    )]
    #[Permission(code: 'cashier:appointment:list')]
    #[SimpleResponse]
    public function customers(Request $request): \support\Response
    {
        try {
            $keyword = $request->input('keyword', '');
            $storeId = $request->input('store_id', '');
            $list = $this->service->getCustomers(
                $keyword !== '' ? (string)$keyword : null,
                $storeId !== '' ? (string)$storeId : null
            );
            return Json::success('ok', $list);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/appointment/projects',
        summary: '项目列表',
        tags: ['预约管理'],
    )]
    #[Permission(code: 'cashier:appointment:list')]
    #[SimpleResponse]
    public function projects(Request $request): \support\Response
    {
        try {
            $storeId = $request->input('store_id', '');
            $list = $this->service->getProjects($storeId !== '' ? (string)$storeId : null);
            return Json::success('ok', $list);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/appointment/customer-cards/{customerId}',
        summary: '顾客卡项列表',
        tags: ['预约管理'],
    )]
    #[Permission(code: 'cashier:appointment:list')]
    #[SimpleResponse]
    public function customerCards(Request $request): \support\Response
    {
        try {
            $customerId = $request->route->param('customerId');
            if (empty($customerId)) {
                throw new AdminException('参数错误');
            }
            $list = $this->service->getCustomerCards((string)$customerId);
            return Json::success('ok', $list);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/appointment/employee-config/{id}',
        summary: '获取员工预约配置',
        tags: ['预约管理'],
    )]
    #[Permission(code: 'cashier:appointment:read')]
    #[SimpleResponse]
    public function employeeConfigShow(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $service = Container::make(AppointmentEmployeeConfigService::class);
            $data = $service->getConfig((string)$id);
            return Json::success('ok', $data);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/cashier/appointment/employee-config/{id}',
        summary: '更新员工预约配置',
        tags: ['预约管理'],
    )]
    #[Permission(code: 'cashier:appointment:update')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function employeeConfigUpdate(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $data = $request->all();
            $service = Container::make(AppointmentEmployeeConfigService::class);
            $service->updateConfig((string)$id, $data);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Post(
        path: '/cashier/appointment/batch-employee-config',
        summary: '批量更新员工预约配置',
        tags: ['预约管理'],
    )]
    #[Permission(code: 'cashier:appointment:update')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":{"count":3}}')]
    public function batchEmployeeConfig(Request $request): \support\Response
    {
        try {
            $data = $request->all();
            $employeeIds = $data['employeeIds'] ?? $data['employee_ids'] ?? [];
            if (empty($employeeIds) || !is_array($employeeIds)) {
                throw new AdminException('请选择要配置的员工');
            }
            $service = Container::make(AppointmentEmployeeConfigService::class);
            $count = $service->batchUpdate($employeeIds, $data);
            return Json::success('ok', ['count' => $count]);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/appointment/room-config/{id}',
        summary: '获取房间预约配置',
        tags: ['预约管理'],
    )]
    #[Permission(code: 'cashier:appointment:read')]
    #[SimpleResponse]
    public function roomConfigShow(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $service = Container::make(AppointmentRoomConfigService::class);
            $data = $service->getConfig((string)$id);
            return Json::success('ok', $data);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/cashier/appointment/room-config/{id}',
        summary: '更新房间预约配置',
        tags: ['预约管理'],
    )]
    #[Permission(code: 'cashier:appointment:update')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function roomConfigUpdate(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $data = $request->all();
            $service = Container::make(AppointmentRoomConfigService::class);
            $service->updateConfig((string)$id, $data);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Post(
        path: '/cashier/appointment/batch-room-config',
        summary: '批量更新房间预约配置',
        tags: ['预约管理'],
    )]
    #[Permission(code: 'cashier:appointment:update')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":{"count":3}}')]
    public function batchRoomConfig(Request $request): \support\Response
    {
        try {
            $data = $request->all();
            $roomIds = $data['roomIds'] ?? $data['room_ids'] ?? [];
            if (empty($roomIds) || !is_array($roomIds)) {
                throw new AdminException('请选择要配置的房间');
            }
            $service = Container::make(AppointmentRoomConfigService::class);
            $count = $service->batchUpdate($roomIds, $data);
            return Json::success('ok', ['count' => $count]);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/appointment/logs',
        summary: '预约操作日志',
        tags: ['预约管理'],
    )]
    #[Permission(code: 'cashier:appointment:read')]
    #[SimpleResponse]
    public function logs(Request $request): \support\Response
    {
        try {
            $filters = $request->all();
            $service = Container::make(AppointmentLogService::class);
            $list = $service->getList($filters);
            return Json::success('ok', $list);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Post(
        path: '/cashier/appointment/rooms',
        summary: '创建房间',
        tags: ['预约管理'],
    )]
    #[Permission(code: 'cashier:appointment:create')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":{"id":"123"}}')]
    public function storeRoom(Request $request): \support\Response
    {
        try {
            $data = $request->all();
            $service = Container::make(BedroomService::class);
            $result = $service->createRoom($data);
            return Json::success('ok', $result);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/cashier/appointment/rooms/{id}',
        summary: '更新房间',
        tags: ['预约管理'],
    )]
    #[Permission(code: 'cashier:appointment:update')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function updateRoom(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $data = $request->all();
            $service = Container::make(BedroomService::class);
            $service->updateRoom((string)$id, $data);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Delete(
        path: '/cashier/appointment/rooms/{id}',
        summary: '删除房间',
        tags: ['预约管理'],
    )]
    #[Permission(code: 'cashier:appointment:delete')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function deleteRoom(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $service = Container::make(BedroomService::class);
            $service->deleteRoom((string)$id);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }
}
