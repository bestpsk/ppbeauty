<?php
declare(strict_types=1);

namespace app\service\admin\cashier\appointment;

use app\dao\system\appointment\AppointmentRoomConfigDao;
use core\business\tenant\context\TenantContext;
use core\foundation\base\BaseService;

/**
 * 房间预约配置服务层
 */
class AppointmentRoomConfigService extends BaseService
{
    public function __construct(AppointmentRoomConfigDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * 获取房间预约配置（不存在返回默认值）
     *
     * @param string $roomId
     * @return array
     */
    public function getConfig(string $roomId): array
    {
        $config = $this->dao->getOne(['room_id' => $roomId]);
        if (empty($config)) {
            return [
                'roomId'              => $roomId,
                'maxOccupancy'        => 1,
                'availableStartTime'  => '09:00',
                'availableEndTime'    => '21:00',
                'isAvailable'         => true,
                'remark'              => '',
            ];
        }

        return [
            'id'                  => (string)$config->id,
            'roomId'              => (string)$config->room_id,
            'maxOccupancy'        => (int)$config->max_occupancy,
            'availableStartTime'  => $config->available_start_time,
            'availableEndTime'    => $config->available_end_time,
            'isAvailable'         => (int)$config->is_available === 1,
            'remark'              => $config->remark,
        ];
    }

    /**
     * 更新房间预约配置
     *
     * @param string $roomId
     * @param array $data
     * @return bool
     */
    public function updateConfig(string $roomId, array $data): bool
    {
        $configData = [
            'room_id'                => $roomId,
            'max_occupancy'          => $data['maxOccupancy'] ?? $data['max_occupancy'] ?? 1,
            'available_start_time'   => $data['availableStartTime'] ?? $data['available_start_time'] ?? '09:00',
            'available_end_time'     => $data['availableEndTime'] ?? $data['available_end_time'] ?? '21:00',
            'is_available'           => isset($data['isAvailable'])
                ? ($data['isAvailable'] ? 1 : 0)
                : (int)($data['is_available'] ?? 1),
            'remark'                 => $data['remark'] ?? '',
        ];

        if (TenantContext::isInitialized()) {
            $configData['tenant_id'] = TenantContext::getTenantId();
        }

        $existing = $this->dao->getOne(['room_id' => $roomId]);
        if ($existing) {
            $this->dao->update($existing->id, $configData);
        } else {
            $this->dao->save($configData);
        }
        return true;
    }

    /**
     * 批量更新房间预约配置
     *
     * @param array $roomIds
     * @param array $data
     * @return int
     */
    public function batchUpdate(array $roomIds, array $data): int
    {
        $count = 0;
        foreach ($roomIds as $roomId) {
            $this->updateConfig((string)$roomId, $data);
            $count++;
        }
        return $count;
    }
}
