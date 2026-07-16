<?php
declare(strict_types=1);

namespace app\service\admin\cashier\appointment;

use app\adminapi\CurrentUser;
use app\dao\system\appointment\AppointmentDao;
use app\model\system\admin\Admin;
use app\model\system\appointment\Appointment;
use app\model\system\appointment\AppointmentEmployeeConfig;
use app\model\system\card\CardServiceItem;
use app\model\system\card\CustomerCard;
use app\model\system\customer\Customer;
use app\model\system\org\Bedroom;
use app\model\system\service\Service;
use core\business\tenant\context\TenantContext;
use core\foundation\base\BaseService;
use core\foundation\exception\handler\AdminException;
use support\Container;

/**
 * 预约管理服务层
 *
 * 实现预约的创建、更新、删除、状态变更、可用性检查等业务逻辑
 */
class AppointmentService extends BaseService
{
    /**
     * 状态映射（英文 => 中文）
     */
    protected const STATUS_MAP = [
        'pending'    => '已预约',
        'checked_in' => '已签到',
        'in_service' => '服务中',
        'completed'  => '已完成',
        'cancelled'  => '已取消',
    ];

    public function __construct(AppointmentDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * 获取当前用户信息
     *
     * @return array [userId, userName]
     */
    private function getCurrentUserInfo(): array
    {
        $currentUser = Container::make(CurrentUser::class);
        $userId      = $currentUser->id();
        $userName    = '';
        $admin       = $currentUser->admin();
        if ($admin) {
            $userName = $admin->real_name ?: ($admin->user_name ?? '');
        }
        return [(string)$userId, (string)$userName];
    }

    /**
     * 生成预约编号
     * 格式：APT + 年月日 + 4位序号
     *
     * @return string
     */
    private function generateAppointmentNo(): string
    {
        $date = date('Ymd');
        $count = Appointment::query()
            ->where('appointment_no', 'like', 'APT' . $date . '%')
            ->count();
        $seq = str_pad((string)($count + 1), 4, '0', STR_PAD_LEFT);
        return 'APT' . $date . $seq;
    }

    /**
     * 获取员工姓名（通过 sys_admin 表）
     *
     * @param array $employeeIds
     * @return array [id => name]
     */
    private function getEmployeeNames(array $employeeIds): array
    {
        if (empty($employeeIds)) {
            return [];
        }
        $admins = Admin::query()
            ->whereIn('id', $employeeIds)
            ->get(['id', 'real_name', 'user_name', 'nick_name']);
        $result = [];
        foreach ($admins as $admin) {
            $result[(string)$admin->id] = $admin->real_name ?: ($admin->nick_name ?: ($admin->user_name ?? ''));
        }
        return $result;
    }

    /**
     * 获取单个员工姓名
     *
     * @param string $employeeId
     * @return string
     */
    private function getEmployeeName(string $employeeId): string
    {
        $names = $this->getEmployeeNames([$employeeId]);
        return $names[$employeeId] ?? '';
    }

    /**
     * 获取预约列表
     *
     * @param array $filters 支持 appointmentDate/status/employeeId/roomId/customerName/storeId
     * @return array
     */
    public function getList(array $filters): array
    {
        $query = Appointment::query();

        $storeId = $filters['storeId'] ?? $filters['store_id'] ?? '';
        if (!empty($storeId)) {
            $query->where('store_id', $storeId);
        }

        $appointmentDate = $filters['appointmentDate'] ?? $filters['appointment_date'] ?? '';
        if (!empty($appointmentDate)) {
            $query->where('appointment_date', $appointmentDate);
        }

        $status = $filters['status'] ?? '';
        if (!empty($status)) {
            $query->where('status', $status);
        }

        $employeeId = $filters['employeeId'] ?? $filters['employee_id'] ?? '';
        if (!empty($employeeId)) {
            $query->whereRaw('FIND_IN_SET(?, employee_ids)', [$employeeId]);
        }

        $roomId = $filters['roomId'] ?? $filters['room_id'] ?? '';
        if (!empty($roomId)) {
            $query->where('room_id', $roomId);
        }

        $customerName = $filters['customerName'] ?? $filters['customer_name'] ?? '';
        if (!empty($customerName)) {
            $query->where('customer_name', 'like', '%' . $customerName . '%');
        }

        $appointments = $query->orderBy('created_at', 'desc')->get();

        // 批量获取员工姓名
        $allEmployeeIds = [];
        foreach ($appointments as $appt) {
            $ids = $appt->employee_ids ? explode(',', $appt->employee_ids) : [];
            $allEmployeeIds = array_merge($allEmployeeIds, $ids);
        }
        $allEmployeeIds = array_unique(array_filter($allEmployeeIds));
        $employeeNameMap = $this->getEmployeeNames($allEmployeeIds);

        $result = [];
        foreach ($appointments as $appt) {
            $employeeIds = $appt->employee_ids ? explode(',', $appt->employee_ids) : [];
            $employeeNames = [];
            foreach ($employeeIds as $eid) {
                if (isset($employeeNameMap[$eid])) {
                    $employeeNames[] = $employeeNameMap[$eid];
                }
            }

            $result[] = [
                'id'              => (string)$appt->id,
                'appointmentNo'   => $appt->appointment_no,
                'customerId'      => (string)$appt->customer_id,
                'customerName'    => $appt->customer_name,
                'customerPhone'   => $appt->customer_phone,
                'departmentId'    => (string)$appt->department_id,
                'employeeIds'     => $employeeIds,
                'employeeNames'   => $employeeNames,
                'roomId'          => (string)$appt->room_id,
                'roomName'        => $appt->room_name,
                'appointmentDate' => $appt->appointment_date,
                'startTime'       => $appt->start_time,
                'endTime'         => $appt->end_time,
                'status'          => $appt->status,
                'statusText'      => self::STATUS_MAP[$appt->status] ?? $appt->status,
                'projectIds'      => $appt->project_ids ? json_decode($appt->project_ids, true) : [],
                'remark'          => $appt->remark,
                'creatorId'       => (string)$appt->creator_id,
                'creatorName'     => $appt->creator_name,
                'createdAt'       => (int)$appt->created_at,
            ];
        }
        return $result;
    }

    /**
     * 创建预约
     *
     * @param array $data
     * @return array
     * @throws AdminException
     */
    public function create(array $data): array
    {
        try {
            // 兼容前端 data 嵌套结构
            if (isset($data['data']) && is_array($data['data'])) {
                $data = $data['data'];
            }

            $customerIds = $data['customerIds'] ?? $data['customer_ids'] ?? [];
            if (!is_array($customerIds)) {
                $customerIds = [$customerIds];
            }
            $customerIds = array_values(array_filter($customerIds, function ($id) {
                return !empty($id);
            }));

            $employeeIds = $data['employeeIds'] ?? $data['employee_ids'] ?? [];
            if (!is_array($employeeIds)) {
                $employeeIds = [$employeeIds];
            }
            $employeeIds = array_values(array_filter($employeeIds, function ($id) {
                return !empty($id);
            }));

            if (empty($customerIds)) {
                throw new AdminException('顾客ID不能为空');
            }
            if (empty($employeeIds)) {
                throw new AdminException('员工ID不能为空');
            }
            if (empty($data['appointmentDate'] ?? $data['appointment_date'] ?? '')) {
                throw new AdminException('预约日期不能为空');
            }
            if (empty($data['startTime'] ?? $data['start_time'] ?? '')) {
                throw new AdminException('开始时间不能为空');
            }
            if (empty($data['endTime'] ?? $data['end_time'] ?? '')) {
                throw new AdminException('结束时间不能为空');
            }

            $appointmentDate = $data['appointmentDate'] ?? $data['appointment_date'];
            $startTime = $data['startTime'] ?? $data['start_time'];
            $endTime = $data['endTime'] ?? $data['end_time'];
            $storeId = $data['storeId'] ?? $data['store_id'] ?? '';
            $roomId = $data['roomId'] ?? $data['room_id'] ?? null;
            $departmentId = $data['departmentId'] ?? $data['department_id'] ?? null;
            $remark = $data['remark'] ?? '';
            $projectIds = $data['projectIds'] ?? $data['project_ids'] ?? [];
            $status = $data['status'] ?? 'pending';

            [$userId, $userName] = $this->getCurrentUserInfo();

            // 获取顾客信息
            $customerId = (string)$customerIds[0];
            $customer = Customer::query()->where('id', $customerId)->first();
            if (empty($customer)) {
                throw new AdminException('顾客不存在');
            }
            $customerName = $customer->real_name ?: '';
            $customerPhone = $customer->phone ?: '';

            // 获取房间名称
            $roomName = '';
            if (!empty($roomId)) {
                $room = Bedroom::query()->where('id', $roomId)->first();
                if ($room) {
                    $roomName = $room->room_name;
                }
            }

            // 生成预约编号
            $appointmentNo = $this->generateAppointmentNo();

            // 员工姓名列表
            $employeeNameMap = $this->getEmployeeNames($employeeIds);
            $employeeNames = [];
            foreach ($employeeIds as $eid) {
                $employeeNames[] = $employeeNameMap[$eid] ?? '';
            }

            // 检查员工休息日与冲突
            $busyEmployees = [];
            $availableEmployeeIds = [];
            foreach ($employeeIds as $employeeId) {
                $restDayCheck = $this->checkEmployeeRestDay((string)$employeeId, $appointmentDate);
                if (!$restDayCheck['available']) {
                    $busyEmployees[] = [
                        'employeeId'   => (string)$employeeId,
                        'employeeName' => $employeeNameMap[$employeeId] ?? '',
                        'reason'       => $restDayCheck['message'],
                    ];
                    continue;
                }

                // 检查时间冲突
                $conflict = Appointment::query()
                    ->whereNotIn('status', ['completed', 'cancelled'])
                    ->whereRaw('FIND_IN_SET(?, employee_ids)', [$employeeId])
                    ->where('appointment_date', $appointmentDate)
                    ->where(function ($q) use ($startTime, $endTime) {
                        $q->where('start_time', '<', $endTime)
                          ->where('end_time', '>', $startTime);
                    })
                    ->first();
                if ($conflict) {
                    $busyEmployees[] = [
                        'employeeId'   => (string)$employeeId,
                        'employeeName' => $employeeNameMap[$employeeId] ?? '',
                        'reason'       => '该时间段已有预约',
                    ];
                    continue;
                }
                $availableEmployeeIds[] = (string)$employeeId;
            }

            if (empty($availableEmployeeIds)) {
                $busyMessages = array_map(function ($e) {
                    return $e['employeeName'] . ': ' . $e['reason'];
                }, $busyEmployees);
                throw new AdminException('所有员工在该时间段都不可预约: ' . implode('; ', $busyMessages));
            }

            // 注入 tenant_id
            $tenantId = null;
            if (TenantContext::isInitialized()) {
                $tenantId = TenantContext::getTenantId();
            }

            $appointmentData = [
                'tenant_id'         => $tenantId,
                'store_id'          => $storeId,
                'appointment_no'    => $appointmentNo,
                'customer_id'       => $customerId,
                'customer_name'     => $customerName,
                'customer_phone'    => $customerPhone,
                'employee_ids'      => implode(',', $availableEmployeeIds),
                'employee_names'    => implode(',', $employeeNames),
                'room_id'           => $roomId,
                'room_name'         => $roomName,
                'department_id'     => $departmentId,
                'appointment_date'  => $appointmentDate,
                'start_time'        => $startTime,
                'end_time'          => $endTime,
                'status'            => $status,
                'project_ids'       => !empty($projectIds) ? json_encode($projectIds) : null,
                'remark'            => $remark,
                'creator_id'        => $userId,
                'creator_name'      => $userName,
            ];

            $appointment = $this->dao->save($appointmentData);
            if (empty($appointment)) {
                throw new AdminException('创建预约失败');
            }

            // 记录操作日志
            $this->logOperation(
                (string)$appointment->id,
                $appointmentNo,
                'create',
                null,
                $appointment->toArray()
            );

            $result = [
                'id'              => (string)$appointment->id,
                'appointmentNo'   => $appointmentNo,
                'createdCount'    => 1,
            ];
            if (!empty($busyEmployees)) {
                $result['busyEmployees'] = $busyEmployees;
            }
            return $result;
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 更新预约
     *
     * @param string $id
     * @param array $data
     * @return bool
     * @throws AdminException
     */
    public function update(string $id, array $data): bool
    {
        try {
            if (isset($data['data']) && is_array($data['data'])) {
                $data = $data['data'];
            }

            $appointment = $this->dao->get($id);
            if (empty($appointment)) {
                throw new AdminException('预约不存在');
            }

            $beforeData = $appointment->toArray();

            // 处理员工
            $employeeIds = $data['employeeIds'] ?? $data['employee_ids'] ?? [];
            if (!is_array($employeeIds)) {
                $employeeIds = [$employeeIds];
            }
            $employeeIds = array_values(array_filter($employeeIds, function ($eid) {
                return !empty($eid);
            }));

            $newAppointmentDate = $data['appointmentDate'] ?? $data['appointment_date'] ?? $appointment->appointment_date;
            $newStartTime = $data['startTime'] ?? $data['start_time'] ?? $appointment->start_time;
            $newEndTime = $data['endTime'] ?? $data['end_time'] ?? $appointment->end_time;
            $newRoomId = $data['roomId'] ?? $data['room_id'] ?? $appointment->room_id;

            // 检查员工冲突（时间或房间变化时）
            if (!empty($employeeIds) &&
                ($newAppointmentDate != $appointment->appointment_date ||
                 $newStartTime != $appointment->start_time ||
                 $newEndTime != $appointment->end_time)) {
                foreach ($employeeIds as $employeeId) {
                    $conflict = Appointment::query()
                        ->where('id', '!=', $id)
                        ->whereNotIn('status', ['completed', 'cancelled'])
                        ->whereRaw('FIND_IN_SET(?, employee_ids)', [$employeeId])
                        ->where('appointment_date', $newAppointmentDate)
                        ->where(function ($q) use ($newStartTime, $newEndTime) {
                            $q->where('start_time', '<', $newEndTime)
                              ->where('end_time', '>', $newStartTime);
                        })
                        ->first();
                    if ($conflict) {
                        throw new AdminException('该时间段员工已有其他预约');
                    }
                }
            }

            // 更新员工姓名
            $employeeNames = [];
            if (!empty($employeeIds)) {
                $employeeNameMap = $this->getEmployeeNames($employeeIds);
                foreach ($employeeIds as $eid) {
                    $employeeNames[] = $employeeNameMap[$eid] ?? '';
                }
            }

            // 更新房间名
            $roomName = $appointment->room_name;
            if (!empty($newRoomId) && $newRoomId != $appointment->room_id) {
                $room = Bedroom::query()->where('id', $newRoomId)->first();
                $roomName = $room ? $room->room_name : '';
            }

            // 更新顾客信息
            $customerId = $data['customerId'] ?? $data['customer_id'] ?? $appointment->customer_id;
            $customerName = $appointment->customer_name;
            $customerPhone = $appointment->customer_phone;
            if (!empty($customerId) && $customerId != $appointment->customer_id) {
                $customer = Customer::query()->where('id', $customerId)->first();
                if (empty($customer)) {
                    throw new AdminException('顾客不存在');
                }
                $customerName = $customer->real_name ?: '';
                $customerPhone = $customer->phone ?: '';
            }

            $projectIds = $data['projectIds'] ?? $data['project_ids'] ?? null;

            $updateData = [
                'customer_id'      => $customerId,
                'customer_name'    => $customerName,
                'customer_phone'   => $customerPhone,
                'department_id'    => $data['departmentId'] ?? $data['department_id'] ?? $appointment->department_id,
                'room_id'          => $newRoomId,
                'room_name'        => $roomName,
                'appointment_date' => $newAppointmentDate,
                'start_time'       => $newStartTime,
                'end_time'         => $newEndTime,
                'remark'           => $data['remark'] ?? $appointment->remark,
            ];

            if (!empty($employeeIds)) {
                $updateData['employee_ids'] = implode(',', $employeeIds);
                $updateData['employee_names'] = implode(',', $employeeNames);
            }

            if (isset($data['status'])) {
                $updateData['status'] = $data['status'];
            }

            if ($projectIds !== null) {
                $updateData['project_ids'] = !empty($projectIds) ? json_encode($projectIds) : null;
            }

            $this->dao->update($id, $updateData);

            // 记录操作日志
            $afterData = array_merge($beforeData, $updateData);
            $changeFields = implode(',', array_keys($updateData));
            $this->logOperation(
                $id,
                $appointment->appointment_no,
                'update',
                $beforeData,
                $afterData,
                $changeFields
            );

            return true;
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 删除预约（软删除并更新状态为 cancelled）
     *
     * @param string $id
     * @return bool
     * @throws AdminException
     */
    public function delete(string $id): bool
    {
        try {
            $appointment = $this->dao->get($id);
            if (empty($appointment)) {
                throw new AdminException('预约不存在');
            }

            $beforeData = $appointment->toArray();
            $this->dao->update($id, ['status' => 'cancelled']);
            $appointment->delete();

            $this->logOperation(
                $id,
                $appointment->appointment_no,
                'delete',
                $beforeData,
                null
            );

            return true;
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 更新预约状态（记录签到/服务开始/服务结束时间戳）
     *
     * @param string $id
     * @param string $status
     * @return bool
     * @throws AdminException
     */
    public function updateStatus(string $id, string $status): bool
    {
        try {
            if (!isset(self::STATUS_MAP[$status])) {
                throw new AdminException('无效的预约状态');
            }

            $appointment = $this->dao->get($id);
            if (empty($appointment)) {
                throw new AdminException('预约不存在');
            }

            $beforeData = $appointment->toArray();
            $now = time();
            $updateData = ['status' => $status];

            if ($status === 'checked_in') {
                $updateData['checkin_time'] = $now;
            } elseif ($status === 'in_service') {
                $updateData['service_start_time'] = $now;
            } elseif ($status === 'completed') {
                $updateData['service_end_time'] = $now;
            }

            $this->dao->update($id, $updateData);

            $this->logOperation(
                $id,
                $appointment->appointment_no,
                'status_change',
                $beforeData,
                array_merge($beforeData, $updateData),
                'status'
            );

            return true;
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 检查员工可用性
     *
     * @param array $params 支持 employeeIds/appointmentDate/startTime/endTime
     * @return array
     */
    public function checkAvailability(array $params): array
    {
        $employeeIds = $params['employeeIds'] ?? $params['employee_ids'] ?? [];
        if (!is_array($employeeIds)) {
            $employeeIds = array_filter(explode(',', (string)$employeeIds), function ($id) {
                return !empty($id);
            });
        }

        $appointmentDate = $params['appointmentDate'] ?? $params['appointment_date'] ?? '';
        $startTime = $params['startTime'] ?? $params['start_time'] ?? '';
        $endTime = $params['endTime'] ?? $params['end_time'] ?? '';

        if (empty($employeeIds) || empty($appointmentDate) || empty($startTime) || empty($endTime)) {
            return ['busyEmployeeIds' => []];
        }

        $busyEmployeeIds = [];
        foreach ($employeeIds as $employeeId) {
            $conflict = Appointment::query()
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->whereRaw('FIND_IN_SET(?, employee_ids)', [$employeeId])
                ->where('appointment_date', $appointmentDate)
                ->where(function ($q) use ($startTime, $endTime) {
                    $q->where('start_time', '<', $endTime)
                      ->where('end_time', '>', $startTime);
                })
                ->first();
            if ($conflict) {
                $busyEmployeeIds[] = (string)$employeeId;
            }
        }
        return ['busyEmployeeIds' => $busyEmployeeIds];
    }

    /**
     * 获取预约详情
     *
     * @param string $id
     * @return array
     * @throws AdminException
     */
    public function getDetail(string $id): array
    {
        $appointment = $this->dao->get($id);
        if (empty($appointment)) {
            throw new AdminException('预约不存在');
        }

        $employeeIds = $appointment->employee_ids ? explode(',', $appointment->employee_ids) : [];
        $employeeNames = [];
        if (!empty($employeeIds)) {
            $employeeNameMap = $this->getEmployeeNames($employeeIds);
            foreach ($employeeIds as $eid) {
                $employeeNames[] = $employeeNameMap[$eid] ?? '';
            }
        }

        return [
            'id'                => (string)$appointment->id,
            'appointmentNo'     => $appointment->appointment_no,
            'customerId'        => (string)$appointment->customer_id,
            'customerName'      => $appointment->customer_name,
            'customerPhone'     => $appointment->customer_phone,
            'departmentId'      => (string)$appointment->department_id,
            'employeeIds'       => $employeeIds,
            'employeeNames'     => $employeeNames,
            'roomId'            => (string)$appointment->room_id,
            'roomName'          => $appointment->room_name,
            'appointmentDate'   => $appointment->appointment_date,
            'startTime'         => $appointment->start_time,
            'endTime'           => $appointment->end_time,
            'status'            => $appointment->status,
            'statusText'        => self::STATUS_MAP[$appointment->status] ?? $appointment->status,
            'checkinTime'       => $appointment->checkin_time,
            'serviceStartTime'  => $appointment->service_start_time,
            'serviceEndTime'    => $appointment->service_end_time,
            'projectIds'        => $appointment->project_ids ? json_decode($appointment->project_ids, true) : [],
            'remark'            => $appointment->remark,
            'creatorId'         => (string)$appointment->creator_id,
            'creatorName'       => $appointment->creator_name,
            'createdAt'         => (int)$appointment->created_at,
            'updatedAt'         => (int)$appointment->updated_at,
        ];
    }

    /**
     * 获取员工列表（查 sys_admin 表，含预约配置）
     *
     * @param string|null $storeId
     * @return array
     */
    public function getEmployees(string $storeId = null): array
    {
        $query = Admin::query()->where('enabled', 1);
        if ($storeId !== '' && $storeId !== null) {
            // 使用 store_id 字段直接筛选
            $query->where('store_id', $storeId);
        }
        $employees = $query->orderBy('created_at', 'desc')->get();

        $employeeIds = $employees->pluck('id')->toArray();
        $configs = [];
        if (!empty($employeeIds)) {
            $configList = AppointmentEmployeeConfig::query()
                ->whereIn('employee_id', $employeeIds)
                ->get();
            foreach ($configList as $config) {
                $configs[(string)$config->employee_id] = $config;
            }
        }

        $result = [];
        foreach ($employees as $employee) {
            $employeeName = $employee->real_name ?: ($employee->nick_name ?: ($employee->user_name ?? ''));
            $config = $configs[(string)$employee->id] ?? null;
            $result[] = [
                'id'             => (string)$employee->id,
                'name'           => $employeeName,
                'departmentId'   => (string)$employee->dept_id,
                'config'         => $config ? [
                    'maxAppointmentsPerDay' => (int)$config->max_appointments_per_day,
                    'workStartTime'         => $config->work_start_time,
                    'workEndTime'           => $config->work_end_time,
                    'restStartTime'         => $config->rest_start_time,
                    'restEndTime'           => $config->rest_end_time,
                    'workDays'              => $config->work_days,
                    'holidayDates'          => $config->holiday_dates ?? '',
                    'isAppointmentable'     => (int)$config->is_appointmentable === 1,
                    'remark'                => $config->remark,
                ] : null,
            ];
        }
        return $result;
    }

    /**
     * 获取房间列表（含配置）
     *
     * @param string|null $storeId
     * @return array
     */
    public function getRooms(string $storeId = null): array
    {
        $bedroomService = Container::make(BedroomService::class);
        return $bedroomService->getList($storeId);
    }

    /**
     * 获取顾客列表（查 biz_customer 表）
     *
     * @param string|null $keyword
     * @param string|null $storeId
     * @return array
     */
    public function getCustomers(string $keyword = null, string $storeId = null): array
    {
        $query = Customer::query();
        if ($storeId !== '' && $storeId !== null) {
            $query->where('belong_store_id', $storeId);
        }
        if (!empty($keyword)) {
            $keyword = trim($keyword);
            $query->where(function ($q) use ($keyword) {
                $q->where('real_name', 'like', '%' . $keyword . '%')
                  ->orWhere('phone', 'like', '%' . $keyword . '%')
                  ->orWhere('member_card_no', 'like', '%' . $keyword . '%');
            });
        }
        $customers = $query->orderBy('created_at', 'desc')->limit(50)->get();

        $result = [];
        foreach ($customers as $customer) {
            $result[] = [
                'id'           => (string)$customer->id,
                'name'         => $customer->real_name ?: '',
                'phone'        => $customer->phone ?: '',
                'memberCardNo' => $customer->member_card_no ?: '',
                'belongStoreId' => (string)$customer->belong_store_id,
            ];
        }
        return $result;
    }

    /**
     * 获取项目列表（查 biz_service 表）
     *
     * @param string|null $storeId
     * @return array
     */
    public function getProjects(string $storeId = null): array
    {
        $query = Service::query()->where('enabled', 1);
        $projects = $query->orderBy('created_at', 'desc')->get();

        $result = [];
        foreach ($projects as $project) {
            $result[] = [
                'id'             => (string)$project->id,
                'projectName'    => $project->name,
                'price'          => (float)$project->standard_price,
                'projectType'    => 'service',
                'duration'       => (int)$project->duration,
                'categoryId'     => (int)$project->category_id,
            ];
        }
        return $result;
    }

    /**
     * 获取顾客卡项（查 biz_customer_card + CardServiceItem）
     *
     * @param string $customerId
     * @return array
     */
    public function getCustomerCards(string $customerId): array
    {
        $cards = CustomerCard::query()
            ->where('cust_id', $customerId)
            ->where('status', 2)
            ->get();

        $result = [];
        foreach ($cards as $card) {
            $items = CardServiceItem::query()
                ->where('card_id', $card->id)
                ->get();
            foreach ($items as $item) {
                $serviceName = '';
                if ($item->service) {
                    $serviceName = $item->service->name ?? '';
                }
                $result[] = [
                    'id'             => (string)$item->id,
                    'cardId'         => (string)$card->id,
                    'cardName'       => $card->def_name ?? '',
                    'serviceName'    => $serviceName,
                    'totalTimes'     => (int)$item->total_times,
                    'remainTimes'    => (int)$item->remain_times,
                    'settlePrice'    => (float)$item->settle_price,
                ];
            }
        }
        return $result;
    }

    /**
     * 检查员工休息日
     *
     * @param string $employeeId
     * @param string $appointmentDate
     * @return array
     */
    public function checkEmployeeRestDay(string $employeeId, string $appointmentDate): array
    {
        $config = AppointmentEmployeeConfig::query()
            ->where('employee_id', $employeeId)
            ->first();

        if (empty($config)) {
            return ['available' => true];
        }

        if ((int)$config->is_appointmentable === 0) {
            return ['available' => false, 'message' => '该员工暂不接受预约'];
        }

        if ($config->holiday_dates) {
            $holidayDates = explode(',', $config->holiday_dates);
            if (in_array($appointmentDate, $holidayDates)) {
                return ['available' => false, 'message' => '该员工当天休假，不可预约'];
            }
        }

        $dayOfWeek = date('N', strtotime($appointmentDate));
        $workDays = $config->work_days ? explode(',', $config->work_days) : ['1', '2', '3', '4', '5', '6', '7'];
        if (!in_array($dayOfWeek, $workDays)) {
            $dayNames = [
                '1' => '周一', '2' => '周二', '3' => '周三', '4' => '周四',
                '5' => '周五', '6' => '周六', '7' => '周日',
            ];
            return ['available' => false, 'message' => '该员工' . ($dayNames[$dayOfWeek] ?? '当天') . '休息，不可预约'];
        }

        return ['available' => true];
    }

    /**
     * 记录操作日志
     *
     * @param string      $appointmentId
     * @param string      $appointmentNo
     * @param string      $operationType
     * @param array|null  $beforeData
     * @param array|null  $afterData
     * @param string      $changeFields
     * @return void
     */
    public function logOperation(
        string $appointmentId,
        string $appointmentNo,
        string $operationType,
        ?array $beforeData = null,
        ?array $afterData = null,
        string $changeFields = ''
    ): void {
        try {
            [$userId, $userName] = $this->getCurrentUserInfo();
            $logService = Container::make(AppointmentLogService::class);
            $logService->logOperation(
                $appointmentId,
                $appointmentNo,
                $operationType,
                $beforeData,
                $afterData,
                $changeFields,
                $userId,
                $userName
            );
        } catch (\Throwable $e) {
            // 日志记录失败不影响主业务
        }
    }
}
