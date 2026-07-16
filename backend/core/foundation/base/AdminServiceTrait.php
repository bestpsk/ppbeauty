<?php
declare(strict_types=1);

/**
 *+------------------
 * madong
 *+------------------
 * Copyright (c) https://gitee.com/motion-code  All rights reserved.
 *+------------------
 * Author: Mr. April (405784684@qq.com)
 *+------------------
 * Official Website: http://www.madong.tech
 */

namespace core\foundation\base;

use app\model\system\admin\Admin;

/**
 * AdminService 共享 Trait
 *
 * 提供 adminapi AdminService 与 platform AdminService 之间可复用的辅助方法。
 * 仅包含实现一致（或可统一签名）的方法；差异较大的方法仍保留在各 Service 中。
 *
 * 当前包含：
 *   - updatePasswordIfNeeded：密码处理（空密码跳过，非空加密）
 *   - syncMainInfo：同步管理员主信息（主部门/主岗位）
 *
 * 未包含（实现差异较大，保留原样）：
 *   - updateModel：admin 版总是 sync（含 roles 参数），platform 版条件 sync（无 roles 参数）
 *   - syncRoles：admin 版直接 $model->roles()->sync()，platform 版通过 Container 调用 AdminRoleService
 */
trait AdminServiceTrait
{

    /**
     * 密码处理
     *
     * 如果 data 中包含 password 字段：
     * - 空值：移除字段（不更新密码）
     * - 非空：进行 password_hash 加密
     *
     * @param array $data
     */
    protected function updatePasswordIfNeeded(array &$data): void
    {
        if (isset($data['password'])) {
            if (empty($data['password'])) {
                unset($data['password']);
            } else {
                $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
            }
        }
    }

    /**
     * 同步管理员主信息（主部门/主岗位）
     *
     * 仅在 mainDeptId 或 mainPosId 非空时触发更新/创建，
     * 避免为管理员创建空记录。
     *
     * @param Admin       $model
     * @param string|null $mainDeptId
     * @param string|null $mainPosId
     */
    protected function syncMainInfo(Admin $model, ?string $mainDeptId, ?string $mainPosId): void
    {
        if ($mainDeptId || $mainPosId) {
            $model->mainInfo()->updateOrCreate(
                ['admin_id' => $model->id],
                [
                    'main_dept_id' => $mainDeptId,
                    'main_post_id' => $mainPosId,
                ]
            );
        }
    }
}
