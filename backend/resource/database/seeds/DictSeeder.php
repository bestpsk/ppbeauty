<?php
/**
 * 数据字典种子
 */

declare(strict_types=1);
namespace resource\database\seeds;

use app\model\system\dict\Dict;
use app\model\system\dict\DictItem;
use Illuminate\Database\Seeder;

class DictSeeder extends Seeder
{
    public function run(): void
    {
        $dict = include base_path('resource/data/dict/dict.php');

        // 插入或更新字典组（幂等，不使用 truncate 避免删除已有数据）
        foreach ($dict as $group) {
            $dictModel = Dict::updateOrCreate(
                ['code' => $group['code'] ?? ''],
                [
                    'group_code'  => $group['group_code'] ?? '',
                    'name'        => $group['name'] ?? '',
                    'sort'        => $group['sort'] ?? 0,
                    'data_type'   => $group['data_type'] ?? 0,
                    'description' => $group['description'] ?? '',
                    'enabled'     => $group['enabled'] ?? 1,
                    'created_by'  => 1,
                    'updated_by'  => 1,
                ]
            );
            $dictId = $dictModel->id;

            // 插入或更新字典项
            if (!empty($group['items'])) {
                foreach ($group['items'] as $item) {
                    // 匹配条件使用 dict_id + value（同一字典组内 value 唯一），
                    // 而非 code（同一组内所有 item 的 code 相同会导致互相覆盖）
                    DictItem::updateOrCreate(
                        ['dict_id' => $dictId, 'value' => $item['value'] ?? ''],
                        [
                            'label'      => $item['label'] ?? '',
                            'value'      => $item['value'] ?? '',
                            'code'       => $item['code'] ?? '',
                            'sort'       => $item['sort'] ?? 0,
                            'enabled'    => $item['enabled'] ?? 1,
                            'created_by' => 1,
                            'updated_by' => 1,
                            'remark'     => $item['remark'] ?? '',
                        ]
                    );
                }
            }
        }
    }
}
