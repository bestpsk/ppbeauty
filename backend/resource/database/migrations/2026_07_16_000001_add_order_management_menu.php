<?php

/**
 * 添加「订单管理」菜单及权限按钮
 *
 * 在收银管理菜单组下新增订单管理页面菜单，含以下权限按钮：
 * - system:cashier-order:list   列表
 * - system:cashier-order:read   详情
 * - system:cashier-order:update 改单
 * - system:cashier-order:audit  审核
 * - system:cashier-order:cancel 作废
 */

use app\model\system\menu\Menu;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        // 查找收银管理父级菜单（path=/cashier 或 title 含"收银"的目录类菜单）
        $parent = Menu::where('path', '/cashier')->first();
        if (empty($parent)) {
            $parent = Menu::where('title', 'like', '%收银%')
                ->where('type', 1)
                ->first();
        }
        if (empty($parent)) {
            // 未找到父级，跳过（需手动在管理后台添加菜单）
            return;
        }

        $parentId = $parent->id;

        // 1. 订单管理页面菜单（type=2）
        $menu = Menu::updateOrCreate(
            ['path' => '/cashier/order-management'],
            [
                'pid'        => $parentId,
                'app'        => 'admin',
                'title'      => '订单管理',
                'code'       => 'system:cashier-order:list',
                'type'       => 2,
                'sort'       => 20,
                'component'  => '/cashier/order-management/index',
                'icon'       => 'ant-design:profile-outlined',
                'is_show'    => 1,
                'is_link'    => 0,
                'open_type'  => 0,
                'is_cache'   => 0,
                'is_sync'    => 1,
                'is_affix'   => 0,
                'methods'    => 'GET',
                'is_frame'   => 0,
                'enabled'    => 1,
            ]
        );

        $menuId = $menu->id;

        // 2. 权限按钮（type=3）
        $buttons = [
            ['title' => '列表', 'code' => 'system:cashier-order:list', 'sort' => 1, 'methods' => 'GET'],
            ['title' => '详情', 'code' => 'system:cashier-order:read', 'sort' => 2, 'methods' => 'GET'],
            ['title' => '改单', 'code' => 'system:cashier-order:update', 'sort' => 3, 'methods' => 'PUT'],
            ['title' => '审核', 'code' => 'system:cashier-order:audit', 'sort' => 4, 'methods' => 'PUT'],
            ['title' => '作废', 'code' => 'system:cashier-order:cancel', 'sort' => 5, 'methods' => 'PUT'],
        ];

        foreach ($buttons as $btn) {
            Menu::updateOrCreate(
                ['pid' => $menuId, 'code' => $btn['code']],
                [
                    'app'       => 'admin',
                    'title'     => $btn['title'],
                    'type'      => 3,
                    'sort'      => $btn['sort'],
                    'path'      => '',
                    'component' => null,
                    'is_show'   => 0,
                    'is_link'   => 0,
                    'open_type' => 0,
                    'is_cache'  => 0,
                    'is_sync'   => 1,
                    'is_affix'  => 0,
                    'methods'   => $btn['methods'],
                    'is_frame'  => 0,
                    'enabled'   => 1,
                ]
            );
        }
    }

    public function down(Builder $schema): void
    {
        $menu = Menu::where('path', '/cashier/order-management')->first();
        if ($menu) {
            Menu::where('pid', $menu->id)->delete();
            $menu->delete();
        }
    }
};
