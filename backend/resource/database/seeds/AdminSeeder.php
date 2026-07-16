<?php
/**
 *+------------------
 * madong
 *+------------------
 * Copyright (c) https://gitee.com/motion-code  All rights reserved.
 *+------------------
 * Author: Mr. April (405784684@qq.com)
 *+------------------
 * Official Website: https://madong.tech
 */

declare(strict_types=1);

namespace resource\database\seeds;

use app\model\system\admin\Admin;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    private ?array $adminParams = null;

    /**
     * 设置管理员参数
     */
    public function setAdminParams(array $params): void
    {
        $this->adminParams = $params;
    }

    public function run(): void
    {
        $username = $this->adminParams['username'] ?? 'admin';
        $password = $this->adminParams['password'] ?? '123456';
        $email    = $this->adminParams['email'] ?? 'admin@example.com';

        // 使用 updateOrCreate：存在则更新，不存在则创建
        // 不使用 truncate，避免删除已有租户成员数据
        Admin::updateOrCreate(
            ['id' => 1],
            [
                'user_name'  => $username,
                'real_name'  => '超级管理员',
                'nick_name'  => '超级管理员',
                'password'   => password_hash($password, PASSWORD_DEFAULT),
                'email'      => $email,
                'avatar'     => '',
                'is_super'   => 1,
                'enabled'    => 1,
                'updated_at' => time(),
            ]
        );
    }
}
