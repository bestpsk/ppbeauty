<?php
declare(strict_types=1);

namespace app\service\admin\cashier\appointment;

use app\dao\system\appointment\AppointmentLogDao;
use app\model\system\appointment\AppointmentLog;
use core\foundation\base\BaseService;

/**
 * 预约操作日志服务层
 */
class AppointmentLogService extends BaseService
{
    public function __construct(AppointmentLogDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * 获取预约操作日志列表
     *
     * @param array $filters 支持 appointment_no、operation_type、start_date、end_date
     * @return array
     */
    public function getList(array $filters): array
    {
        $query = AppointmentLog::query();

        $appointmentNo = $filters['appointment_no'] ?? $filters['appointmentNo'] ?? '';
        if (!empty($appointmentNo)) {
            $query->where('appointment_no', $appointmentNo);
        }

        $operationType = $filters['operation_type'] ?? $filters['operationType'] ?? '';
        if (!empty($operationType)) {
            $query->where('operation_type', $operationType);
        }

        $startDate = $filters['start_date'] ?? $filters['startDate'] ?? '';
        if (!empty($startDate)) {
            $startTimestamp = strtotime($startDate . ' 00:00:00');
            if ($startTimestamp !== false) {
                $query->where('created_at', '>=', $startTimestamp);
            }
        }

        $endDate = $filters['end_date'] ?? $filters['endDate'] ?? '';
        if (!empty($endDate)) {
            $endTimestamp = strtotime($endDate . ' 23:59:59');
            if ($endTimestamp !== false) {
                $query->where('created_at', '<=', $endTimestamp);
            }
        }

        $logs = $query->orderBy('created_at', 'desc')->limit(100)->get();

        $result = [];
        foreach ($logs as $log) {
            $result[] = [
                'id'             => (string)$log->id,
                'appointmentId'  => (string)$log->appointment_id,
                'appointmentNo'  => $log->appointment_no,
                'operationType'  => $log->operation_type,
                'beforeData'     => $log->before_data ? json_decode($log->before_data, true) : null,
                'afterData'      => $log->after_data ? json_decode($log->after_data, true) : null,
                'changeFields'   => $log->change_fields,
                'operatorId'     => (string)$log->operator_id,
                'operatorName'   => $log->operator_name,
                'createdAt'      => (int)$log->created_at,
            ];
        }
        return $result;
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
     * @param string      $operatorId
     * @param string      $operatorName
     * @return void
     */
    public function logOperation(
        string $appointmentId,
        string $appointmentNo,
        string $operationType,
        ?array $beforeData = null,
        ?array $afterData = null,
        string $changeFields = '',
        string $operatorId = '',
        string $operatorName = ''
    ): void {
        AppointmentLog::create([
            'appointment_id' => $appointmentId,
            'appointment_no' => $appointmentNo,
            'operation_type' => $operationType,
            'before_data'    => $beforeData ? json_encode($beforeData, JSON_UNESCAPED_UNICODE) : null,
            'after_data'     => $afterData ? json_encode($afterData, JSON_UNESCAPED_UNICODE) : null,
            'change_fields'  => $changeFields,
            'operator_id'    => $operatorId,
            'operator_name'  => $operatorName,
        ]);
    }
}
