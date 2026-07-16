<?php
declare(strict_types=1);
namespace resource\database\seeds;

use app\model\member\MemberLevel;
use Illuminate\Database\Seeder;

class MemberLevelSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [
                'name'        => '黄金',
                'level'       => 1,
                'min_points'  => 0,
                'max_points'  => 99,
                'discount'    => 0.00,
                'icon'        => 'ant-design:account-book-filled',
                'color'       => null,
                'description' => '',
                'enabled'     => 1,
                'created_at'  => time(),
                'updated_at'  => time(),
            ],
            [
                'name'        => '铂金',
                'level'       => 2,
                'min_points'  => 100,
                'max_points'  => 999,
                'discount'    => 9.80,
                'icon'        => 'ant-design:android-outlined',
                'color'       => null,
                'description' => '',
                'enabled'     => 1,
                'created_at'  => time(),
                'updated_at'  => time(),
            ],
            [
                'name'        => '钻石',
                'level'       => 3,
                'min_points'  => 1000,
                'max_points'  => 4999,
                'discount'    => 9.00,
                'icon'        => 'ant-design:ant-cloud-outlined',
                'color'       => null,
                'description' => '',
                'enabled'     => 1,
                'created_at'  => time(),
                'updated_at'  => time(),
            ],
            [
                'name'        => '星耀',
                'level'       => 4,
                'min_points'  => 5000,
                'max_points'  => 9999,
                'discount'    => 8.00,
                'icon'        => 'ant-design:ant-cloud-outlined',
                'color'       => null,
                'description' => '',
                'enabled'     => 1,
                'created_at'  => time(),
                'updated_at'  => time(),
            ],
            [
                'name'        => '王者',
                'level'       => 5,
                'min_points'  => 10000,
                'max_points'  => 9999999,
                'discount'    => 7.00,
                'icon'        => 'ant-design:ant-cloud-outlined',
                'color'       => null,
                'description' => '',
                'enabled'     => 1,
                'created_at'  => time(),
                'updated_at'  => time(),
            ],
        ];

        // 插入或更新会员等级（幂等，不使用 truncate 避免删除已有数据）
        foreach ($data as $item) {
            MemberLevel::updateOrCreate(
                ['level' => $item['level']],
                [
                    'name'        => $item['name'],
                    'min_points'  => $item['min_points'],
                    'max_points'  => $item['max_points'],
                    'discount'    => $item['discount'],
                    'icon'        => $item['icon'],
                    'color'       => $item['color'],
                    'description' => $item['description'],
                    'enabled'     => $item['enabled'],
                ]
            );
        }
        echo "Member level seed completed successfully!\n";
    }
}
