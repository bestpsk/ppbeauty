<?php
declare(strict_types=1);

namespace app\service\admin\cashier\appointment;

use app\dao\system\appointment\AppointmentEmployeeConfigDao;
use core\business\tenant\context\TenantContext;
use core\foundation\base\BaseService;

/**
 * 员工预约配置服务层
 */
class AppointmentEmployeeConfigService extends BaseService
{
    public function __construct(AppointmentEmployeeConfigDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * 获取员工预约配置（不存在返回默认值）
     *
     * @param string $employeeId
     * @return array
     */
    public function getConfig(string $employeeId): array
    {
        $config = $this->dao->getOne(['employee_id' => $employeeId]);
        if (empty($config)) {
            return [
                'employeeId'             => $employeeId,
                'maxAppointmentsPerDay'  => 20,
                'workStartTime'          => '09:00',
                'workEndTime'            => '21:00',
                'restStartTime'          => null,
                'restEndTime'            => null,
                'workDays'               => '1,2,3,4,5,6,7',
                'holidayDates'           => '',
                'isAppointmentable'      => true,
                'remark'                 => '',
            ];
        }

        return [
            'id'                     => (string)$config->id,
            'employeeId'             => (string)$config->employee_id,
            'maxAppointmentsPerDay'  => (int)$config->max_appointments_per_day,
            'workStartTime'          => $config->work_start_time,
            'workEndTime'            => $config->work_end_time,
            'restStartTime'          => $config->rest_start_time,
            'restEndTime'            => $config->rest_end_time,
            'workDays'               => $config->work_days,
            'holidayDates'           => $config->holiday_dates ?? '',
            'isAppointmentable'      => (int)$config->is_appointmentable === 1,
            'remark'                 => $config->remark,
        ];
    }

    /**
     * 更新员工预约配置
     *
     * @param string $employeeId
     * @param array $data
     * @return bool
     */
    public function updateConfig(string $employeeId, array $data): bool
    {
        $configData = [
            'employee_id'               => $employeeId,
            'max_appointments_per_day'  => $data['maxAppointmentsPerDay'] ?? $data['max_appointments_per_day'] ?? 20,
            'work_start_time'           => $data['workStartTime'] ?? $data['work_start_time'] ?? '09:00',
            'work_end_time'             => $data['workEndTime'] ?? $data['work_end_time'] ?? '21:00',
            'rest_start_time'           => $data['restStartTime'] ?? $data['rest_start_time'] ?? null,
            'rest_end_time'             => $data['restEndTime'] ?? $data['rest_end_time'] ?? null,
            'work_days'                 => $data['workDays'] ?? $data['work_days'] ?? '1,2,3,4,5,6,7',
            'holiday_dates'             => $data['holidayDates'] ?? $data['holiday_dates'] ?? '',
            'is_appointmentable'        => isset($data['isAppointmentable'])
                ? ($data['isAppointmentable'] ? 1 : 0)
                : (int)($data['is_appointmentable'] ?? 1),
            'remark'                    => $data['remark'] ?? '',
        ];

        if (TenantContext::isInitialized()) {
            $configData['tenant_id'] = TenantContext::getTenantId();
        }

        $existing = $this->dao->getOne(['employee_id' => $employeeId]);
        if ($existing) {
            $this->dao->update($existing->id, $configData);
        } else {
            $this->dao->save($configData);
        }
        return true;
    }

    /**
     * 批量更新员工预约配置
     *
     * @param array $employeeIds
     * @param array $data
     * @return int
     */
    public function batchUpdate(array $employeeIds, array $data): int
    {
        $count = 0;
        foreach ($employeeIds as $employeeId) {
            $this->updateConfig((string)$employeeId, $data);
            $count++;
        }
        return $count;
    }
}
