<?php
declare(strict_types=1);

namespace app\service\admin\system\print;

use app\dao\system\print\PrintSettingDao;
use app\model\system\print\PrintSetting;
use core\foundation\base\BaseService;
use core\io\uuid\Snowflake;

/**
 * 小票打印设置服务
 */
class PrintSettingService extends BaseService
{
    public function __construct(PrintSettingDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * 获取指定消费场景的打印设置（不存在则自动初始化）
     *
     * @param string $consumeType
     * @param int    $storeId
     * @param int    $tenantId
     *
     * @return array
     */
    public function getByConsumeType(string $consumeType, int $storeId, int $tenantId): array
    {
        // 检查该场景是否有设置，没有则初始化
        $existingCount = PrintSetting::where('tenant_id', $tenantId)
            ->where('store_id', $storeId)
            ->where('consume_type', $consumeType)
            ->count();

        if ($existingCount === 0) {
            $this->initSettings($storeId, $tenantId, $consumeType);
        }

        // 获取该场景所有设置
        $settings = PrintSetting::where('tenant_id', $tenantId)
            ->where('store_id', $storeId)
            ->where('consume_type', $consumeType)
            ->pluck('setting_value', 'setting_key');

        // 获取欢迎语文本
        $welcomeMsgRecord = PrintSetting::where('tenant_id', $tenantId)
            ->where('store_id', $storeId)
            ->where('consume_type', $consumeType)
            ->where('setting_key', 'welcome_msg')
            ->first();

        return [
            'settings'          => $settings,
            'consumeType'       => $consumeType,
            'settingKeys'       => $this->getAvailableKeys($consumeType),
            'welcomeMsgContent' => $welcomeMsgRecord ? $welcomeMsgRecord->text_value : '',
        ];
    }

    /**
     * 更新指定消费场景的打印设置
     *
     * @param string      $consumeType
     * @param array       $settings   key => 0/1
     * @param string|null $welcomeMsg 欢迎语内容
     * @param int         $storeId
     * @param int         $tenantId
     *
     * @return bool
     */
    public function updateSettings(string $consumeType, array $settings, ?string $welcomeMsg, int $storeId, int $tenantId): bool
    {
        foreach ($settings as $key => $value) {
            PrintSetting::updateOrCreate(
                [
                    'tenant_id'     => $tenantId,
                    'store_id'      => $storeId,
                    'consume_type'  => $consumeType,
                    'setting_key'   => $key,
                ],
                [
                    'setting_value' => (int)$value ? 1 : 0,
                ]
            );
        }

        // 保存欢迎语文本
        if ($welcomeMsg !== null) {
            PrintSetting::updateOrCreate(
                [
                    'tenant_id'     => $tenantId,
                    'store_id'      => $storeId,
                    'consume_type'  => $consumeType,
                    'setting_key'   => 'welcome_msg',
                ],
                [
                    'setting_value' => !empty($welcomeMsg) ? 1 : 0,
                    'text_value'    => $welcomeMsg,
                ]
            );
        }

        return true;
    }

    /**
     * 初始化指定消费场景的默认设置
     *
     * @param int    $storeId
     * @param int    $tenantId
     * @param string $consumeType
     *
     * @return void
     */
    public function initSettings(int $storeId, int $tenantId, string $consumeType): void
    {
        $availableKeys = $this->getAvailableKeys($consumeType);

        foreach ($availableKeys as $keyConfig) {
            PrintSetting::firstOrCreate(
                [
                    'id'            => Snowflake::generate(),
                    'tenant_id'     => $tenantId,
                    'store_id'      => $storeId,
                    'consume_type'  => $consumeType,
                    'setting_key'   => $keyConfig['key'],
                ],
                [
                    'setting_value' => 1,
                ]
            );
        }
    }

    /**
     * 获取指定消费场景可用的字段列表
     *
     * @param string $consumeType
     *
     * @return array
     */
    public function getAvailableKeys(string $consumeType): array
    {
        return array_values(array_filter(PrintSetting::SETTING_KEYS, function ($item) use ($consumeType) {
            return in_array('all', $item['types']) || in_array($consumeType, $item['types']);
        }));
    }

    /**
     * 获取已启用的打印字段 key 数组（供收银面板调用）
     *
     * @param string $consumeType
     * @param int    $storeId
     * @param int    $tenantId
     *
     * @return array
     */
    public function getEnabledKeys(string $consumeType, int $storeId, int $tenantId): array
    {
        $data = $this->getByConsumeType($consumeType, $storeId, $tenantId);
        $settings = $data['settings'];

        $enabledKeys = [];
        foreach ($settings as $key => $value) {
            if ($value == 1 || $value === true) {
                $enabledKeys[] = $key;
            }
        }

        return [
            'enabledKeys'       => $enabledKeys,
            'welcomeMsgContent' => $data['welcomeMsgContent'],
        ];
    }
}
