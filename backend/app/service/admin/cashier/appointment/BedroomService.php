<?php
declare(strict_types=1);

namespace app\service\admin\cashier\appointment;

use app\dao\system\appointment\BedroomDao;
use app\dao\system\appointment\AppointmentRoomConfigDao;
use app\model\system\org\Bedroom;
use core\foundation\base\BaseService;
use support\Container;

/**
 * 房间服务层
 */
class BedroomService extends BaseService
{
    public function __construct(BedroomDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * 获取房间列表（含配置信息）
     *
     * @param string|null $storeId
     * @return array
     */
    public function getList(string $storeId = null): array
    {
        $query = Bedroom::query()->where('enabled', 1);
        if ($storeId !== '' && $storeId !== null) {
            $query->where('store_id', $storeId);
        }
        $rooms = $query->orderBy('sort', 'asc')->orderBy('created_at', 'desc')->get();

        if ($rooms->isEmpty()) {
            return [];
        }

        $roomIds = $rooms->pluck('id')->toArray();
        $configs = [];
        if (!empty($roomIds)) {
            $configDao = Container::make(AppointmentRoomConfigDao::class);
            $configList = $configDao->getModel()->query()
                ->whereIn('room_id', $roomIds)
                ->get();
            foreach ($configList as $config) {
                $configs[(string)$config->room_id] = $config;
            }
        }

        $result = [];
        foreach ($rooms as $room) {
            $config = $configs[(string)$room->id] ?? null;
            $result[] = [
                'id'         => (string)$room->id,
                'storeId'    => (string)$room->store_id,
                'roomName'   => $room->room_name,
                'bedCount'   => (int)$room->bed_count,
                'enabled'    => (int)$room->enabled,
                'sort'       => (int)$room->sort,
                'remark'     => $room->remark,
                'config'     => $config ? [
                    'maxOccupancy'         => (int)$config->max_occupancy,
                    'availableStartTime'   => $config->available_start_time,
                    'availableEndTime'     => $config->available_end_time,
                    'isAvailable'          => (int)$config->is_available === 1,
                    'remark'               => $config->remark,
                ] : null,
            ];
        }
        return $result;
    }

    /**
     * 创建房间
     *
     * @param array $data
     * @return array
     */
    public function createRoom(array $data): array
    {
        $room = $this->dao->save([
            'store_id'  => $data['storeId'] ?? $data['store_id'] ?? '',
            'room_name' => $data['roomName'] ?? $data['room_name'] ?? '',
            'bed_count' => (int)($data['bedCount'] ?? $data['bed_count'] ?? 1),
            'enabled'   => isset($data['enabled']) ? (int)$data['enabled'] : 1,
            'sort'      => (int)($data['sort'] ?? 0),
            'remark'    => $data['remark'] ?? '',
        ]);
        return ['id' => (string)$room->id];
    }

    /**
     * 更新房间
     *
     * @param string $id
     * @param array $data
     * @return bool
     */
    public function updateRoom(string $id, array $data): bool
    {
        $updateData = [];
        if (isset($data['roomName']) || isset($data['room_name'])) {
            $updateData['room_name'] = $data['roomName'] ?? $data['room_name'];
        }
        if (isset($data['bedCount']) || isset($data['bed_count'])) {
            $updateData['bed_count'] = (int)($data['bedCount'] ?? $data['bed_count']);
        }
        if (isset($data['enabled'])) {
            $updateData['enabled'] = (int)$data['enabled'];
        }
        if (isset($data['sort'])) {
            $updateData['sort'] = (int)$data['sort'];
        }
        if (isset($data['remark'])) {
            $updateData['remark'] = $data['remark'];
        }
        $this->dao->update($id, $updateData);
        return true;
    }

    /**
     * 删除房间（软删除）
     *
     * @param string $id
     * @return bool
     */
    public function deleteRoom(string $id): bool
    {
        $this->dao->destroy($id);
        return true;
    }
}
