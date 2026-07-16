<?php
/**
 * 菜单数据种子
 */

declare(strict_types=1);
namespace resource\database\seeds;

use app\model\system\menu\Menu;
use Illuminate\Database\Seeder;


class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $menus = include base_path('resource/data/menu/admin.php');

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
                'title'      => $menu['title'] ?? '',
                'app'        => $menu['app'] ?? 'admin',
                'icon'       => $menu['icon'] ?? '',
                'sort'       => $menu['sort'] ?? 0,
                'type'       => $menu['type'] ?? 1,
                'level'      => $menu['level'] ?? null,
                'is_show'    => $menu['is_show'] ?? 1,
                'is_link'    => $menu['is_link'] ?? 0,
                'link_url'   => $menu['link_url'] ?? null,
                'is_cache'   => $menu['is_cache'] ?? 0,
                'path'       => $menu['path'] ?? '',
                'component'  => $menu['component'] ?? '',
                'redirect'   => $menu['redirect'] ?? '',
                'enabled'    => $menu['enabled'] ?? 1,
                'open_type'  => $menu['open_type'] ?? 0,
                'is_sync'    => $menu['is_sync'] ?? 1,
                'is_affix'   => $menu['is_affix'] ?? 0,
                'methods'    => $menu['methods'] ?? 'GET',
                'is_frame'   => $menu['is_frame'] ?? 0,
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
