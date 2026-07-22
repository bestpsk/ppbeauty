<?php
declare(strict_types=1);

namespace app\service\admin\hr\employee;

use app\dao\system\admin\AdminDao;
use app\dao\system\employee\EmployeeProfileDao;
use app\model\system\admin\Admin;
use core\business\tenant\context\TenantContext;
use core\foundation\base\BaseService;
use core\foundation\exception\handler\AdminException;

/**
 * 员工服务层
 *
 * 管理 sys_admin 记录的员工视角 CRUD，支持无登录账号员工创建
 */
class EmployeeService extends BaseService
{
    protected EmployeeProfileDao $profileDao;

    public function __construct(AdminDao $dao, EmployeeProfileDao $profileDao)
    {
        $this->dao = $dao;
        $this->profileDao = $profileDao;
    }

    /**
     * 重写列表查询：加载职位关联并追加 main_post_name 字段
     */
    public function selectList(array $where, string|array $field = '*', int $page = 0, int $limit = 0, string $order = '', array $with = [], bool $search = false, ?array $withoutScopes = null): ?\Illuminate\Support\Collection
    {
        if (empty($with)) {
            $with = ['mainInfo.mainPost'];
        }
        $result = $this->dao->selectList($where, $field, $page, $limit, $order, $with, $search, $withoutScopes);

        if ($result) {
            $result->each(function ($item) {
                $item->main_post_name = $item->mainInfo?->mainPost?->name ?? '';
            });
        }

        return $result;
    }

    /**
     * 创建员工
     */
    public function save(array $data): ?Admin
    {
        try {
            return $this->transaction(function () use ($data) {
                // 显式注入 tenant_id
                if (empty($data['tenant_id']) && TenantContext::isInitialized()) {
                    $data['tenant_id'] = TenantContext::getTenantId();
                }

                // 校验工号同租户唯一
                if (!empty($data['employee_no'] ?? '')) {
                    $exists = $this->dao->be(['employee_no' => $data['employee_no']]);
                    if ($exists) {
                        throw new AdminException('工号已存在');
                    }
                }

                // 处理登录账号
                if (empty($data['user_name'] ?? '')) {
                    $data['user_name'] = null;
                }
                if (empty($data['password'] ?? '')) {
                    $data['password'] = null;
                } else {
                    $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
                }

                // 默认值
                $data['is_super'] = $data['is_super'] ?? 0;
                $data['enabled'] = $data['enabled'] ?? 1;
                $data['is_locked'] = $data['is_locked'] ?? 0;

                // 提取关联数据
                $depts = $data['dept_id_list'] ?? [];
                $posts = $data['post_id_list'] ?? [];
                unset($data['dept_id_list'], $data['post_id_list']);

                // 提取入职信息
                $profileData = $data['profile'] ?? null;
                unset($data['profile']);

                // 创建 admin 记录
                $model = $this->dao->save($data);

                // 同步部门、岗位
                if (!empty($depts)) {
                    $model->depts()->sync($depts);
                }
                if (!empty($posts)) {
                    $model->posts()->sync($posts);
                }

                // 创建入职信息
                if ($profileData && is_array($profileData)) {
                    $profileData['admin_id'] = $model->id;
                    $profileData['tenant_id'] = $data['tenant_id'] ?? null;
                    $this->profileDao->save($profileData);
                }

                return $model;
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 更新员工
     */
    public function update($id, array $data): ?Admin
    {
        try {
            return $this->transaction(function () use ($id, $data) {
                // 校验工号唯一性
                if (!empty($data['employee_no'] ?? '')) {
                    $exists = $this->dao->getOne(['employee_no' => $data['employee_no']]);
                    if ($exists && (string)$exists->id !== (string)$id) {
                        throw new AdminException('工号已存在');
                    }
                }

                // 处理密码
                if (empty($data['password'] ?? '')) {
                    unset($data['password']);
                } else {
                    $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
                }

                // 处理登录账号
                if (empty($data['user_name'] ?? '')) {
                    $data['user_name'] = null;
                }

                // 提取关联数据
                $depts = $data['dept_id_list'] ?? null;
                $posts = $data['post_id_list'] ?? null;
                unset($data['dept_id_list'], $data['post_id_list']);

                // 提取入职信息
                $profileData = $data['profile'] ?? null;
                unset($data['profile']);

                // 更新 admin 记录
                $this->dao->update($id, $data);

                // 同步部门、岗位
                $model = $this->dao->getModel()->find($id);
                if ($model) {
                    if ($depts !== null) {
                        $model->depts()->sync($depts);
                    }
                    if ($posts !== null) {
                        $model->posts()->sync($posts);
                    }
                }

                // 更新入职信息
                if ($profileData && is_array($profileData)) {
                    $profileData['admin_id'] = $id;
                    $existing = $this->profileDao->getOne(['admin_id' => $id]);
                    if ($existing) {
                        $this->profileDao->update($existing->id, $profileData);
                    } else {
                        $profileData['tenant_id'] = $model?->tenant_id;
                        $this->profileDao->save($profileData);
                    }
                }

                return $model;
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 获取员工详情
     */
    public function get($id, ?array $field = null, ?array $with = [], string $order = '', ?array $withoutScopes = null): ?Admin
    {
        $model = $this->dao->getModel()
            ->with(['store', 'depts', 'posts', 'employeeProfile'])
            ->where('id', $id)
            ->first();

        if ($model) {
            $model->makeHidden(['password', 'backend_setting']);
        }

        return $model;
    }

    /**
     * 删除员工
     */
    public function destroy($id, $force = false): mixed
    {
        try {
            return $this->transaction(function () use ($id, $force) {
                // 禁止删除超级管理员
                $superCount = $this->dao->getModel()
                    ->whereIn('id', is_array($id) ? $id : [$id])
                    ->where('is_super', 1)
                    ->count();
                if ($superCount > 0) {
                    throw new AdminException('系统内置用户不允许删除');
                }

                // 清理关联
                $admins = $this->dao->getModel()->whereIn('id', is_array($id) ? $id : [$id])->get();
                foreach ($admins as $admin) {
                    $admin->depts()->detach();
                    $admin->posts()->detach();
                    $admin->roles()->detach();
                }

                return $this->dao->destroy($id);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 为无登录员工开通账号
     */
    public function enableLogin($id, array $data): void
    {
        try {
            $this->transaction(function () use ($id, $data) {
                $admin = $this->dao->getModel()->find($id);
                if (!$admin) {
                    throw new AdminException('员工不存在');
                }

                $updateData = [];
                if (!empty($data['user_name'] ?? '')) {
                    // 校验用户名唯一
                    $exists = $this->dao->getOne(['user_name' => $data['user_name']]);
                    if ($exists && (string)$exists->id !== (string)$id) {
                        throw new AdminException('登录账号已存在');
                    }
                    $updateData['user_name'] = $data['user_name'];
                }
                if (!empty($data['password'] ?? '')) {
                    $updateData['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
                }

                if (empty($updateData)) {
                    throw new AdminException('请填写登录账号和密码');
                }

                $this->dao->update($id, $updateData);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }
}
