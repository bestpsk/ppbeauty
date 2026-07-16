<?php
/**
 * 前端菜单种子
 */

declare(strict_types=1);
namespace resource\database\seeds;

use app\model\web\Menu;
use Illuminate\Database\Seeder;

class WebMenuSeeder extends Seeder
{
    public function run(): void
    {
        $menus = include base_path('resource/data/menu/web.php');

        // 递归插入或更新菜单（幂等，不使用 truncate 避免删除已有数据）
        foreach ($menus as $menu) {
            $this->insertMenu($menu, 0);
        }
    }

    /**
     * 递归插入或更新菜单
     */
    private function insertMenu(array $menu, int|string $pid): void
    {
        $menuModel = Menu::updateOrCreate(
            ['code' => $menu['code'] ?? ''],
            [
                'pid'        => $pid,
                'app'        => $menu['app'] ?? 'web',
                'category'   => $menu['category'] ?? 1,
                'source'     => $menu['source'] ?? 'system',
                'name'       => $menu['name'] ?? '',
                'url'        => $menu['url'] ?? '',
                'icon'       => $menu['icon'] ?? '',
                'level'      => $menu['level'] ?? 1,
                'type'       => $menu['type'] ?? 1,
                'sort'       => $menu['sort'] ?? 0,
                'target'     => $menu['target'] ?? 1,
                'is_show'    => $menu['is_show'] ?? 1,
                'enabled'    => $menu['enabled'] ?? 1,
                'deleted_at' => $menu['deleted_at'] ?? null,
            ]
        );

        // 递归插入子菜单
        if (!empty($menu['children'])) {
            foreach ($menu['children'] as $child) {
                $this->insertMenu($child, $menuModel->id);
            }
        }
    }
}