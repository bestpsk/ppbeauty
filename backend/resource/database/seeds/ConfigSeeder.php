<?php
/**
 * 系统配置种子
 */

declare(strict_types=1);
namespace resource\database\seeds;

use app\model\system\Config;
use Illuminate\Database\Seeder;

class ConfigSeeder extends Seeder
{
    public function run(): void
    {
        $configs = include base_path('resource/data/config/config.php');

        // 插入或更新配置项（幂等，不使用 truncate 避免删除已有数据）
        foreach ($configs as $config) {
            Config::updateOrCreate(
                ['code' => $config['code'] ?? ''],
                [
                    'group_code' => $config['group_code'] ?? '',
                    'name'       => $config['name'] ?? '',
                    'content'    => is_array($config['content'] ?? '') ? json_encode($config['content'], JSON_UNESCAPED_UNICODE) : ($config['content'] ?? ''),
                    'is_sys'     => $config['is_sys'] ?? 0,
                    'enabled'    => $config['enabled'] ?? 1,
                    'deleted_at' => $config['deleted_at'] ?? null,
                    'remark'     => $config['remark'] ?? '',
                ]
            );
        }
    }
}
