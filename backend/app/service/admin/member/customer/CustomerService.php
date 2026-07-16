<?php
declare(strict_types=1);

namespace app\service\admin\member\customer;

use app\adminapi\CurrentUser;
use app\dao\system\customer\CustomerDao;
use app\model\system\customer\CustomerProfile;
use core\business\tenant\context\TenantContext;
use core\foundation\base\BaseService;
use core\foundation\exception\handler\AdminException;
use support\Container;

/**
 * 顾客档案服务层
 */
class CustomerService extends BaseService
{
    public function __construct(CustomerDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * 获取顾客详情（含动态档案、标签、等级、家属、归属门店/管理者/服务人/推荐人 等关联）
     */
    public function getDetail(string $id): ?\Illuminate\Database\Eloquent\Model
    {
        return $this->dao->get($id, ['*'], [
            'profile',
            'tagRels.tag',
            'memberLevels.level',
            'relations.subCustomer',
            'belongStore',
            'belongManagers',
            'belongServers',
            'referrerCustomer',
            'referrerAdmin',
        ]);
    }

    /**
     * 创建顾客
     */
    public function save(array $data): mixed
    {
        try {
            return $this->transaction(function () use ($data) {
                // 提取 profile 子表数据（避免被主表保存时拒收）
                $profileData = $data['profile'] ?? [];
                unset($data['profile']);

                // 提取归属管理者/服务人关联数据
                $managerIds = $data['belong_manager_ids'] ?? [];
                $serverIds  = $data['belong_server_ids'] ?? [];
                unset($data['belong_manager_ids'], $data['belong_server_ids']);

                // 显式注入 tenant_id
                if (empty($data['tenant_id']) && TenantContext::isInitialized()) {
                    $data['tenant_id'] = TenantContext::getTenantId();
                }

                // 校验手机号同租户唯一
                if (!empty($data['phone'] ?? '')) {
                    $exists = $this->dao->be(['phone' => $data['phone']]);
                    if ($exists) {
                        throw new AdminException('该手机号已存在顾客');
                    }
                }

                // 自动生成顾客编号（若未提供）
                if (empty($data['customer_no'])) {
                    $data['customer_no'] = $this->generateCustomerNo();
                }

                // 保存主表
                $model = $this->dao->save($data);
                if (empty($model)) {
                    throw new AdminException('顾客创建失败');
                }

                // 同步归属管理者/服务人关联
                if (!empty($managerIds)) {
                    $model->belongManagers()->sync($managerIds);
                }
                if (!empty($serverIds)) {
                    $model->belongServers()->sync($serverIds);
                }

                // 保存动态档案（profile）
                if (!empty($profileData) && is_array($profileData)) {
                    $this->saveProfile($model->id, $model->tenant_id ?? $data['tenant_id'] ?? null, $profileData);
                }

                return $model;
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 更新顾客
     */
    public function update($id, $data): void
    {
        try {
            $this->transaction(function () use ($id, $data) {
                // 提取 profile 子表数据
                $profileData = $data['profile'] ?? null;
                unset($data['profile']);

                // 提取归属管理者/服务人关联数据
                $managerIds = $data['belong_manager_ids'] ?? [];
                $serverIds  = $data['belong_server_ids'] ?? [];
                unset($data['belong_manager_ids'], $data['belong_server_ids']);

                // 校验手机号同租户唯一（排除自身）
                if (!empty($data['phone'] ?? '')) {
                    $exists = $this->dao->getOne(['phone' => $data['phone']]);
                    if ($exists && (string)$exists->id !== (string)$id) {
                        throw new AdminException('该手机号已被其他顾客使用');
                    }
                }

                $existing = $this->dao->get($id);
                if (empty($existing)) {
                    throw new AdminException('顾客不存在');
                }

                $this->dao->update($id, $data);

                // 同步归属管理者/服务人关联
                $existing->belongManagers()->sync($managerIds ?? []);
                $existing->belongServers()->sync($serverIds ?? []);

                // 保存动态档案（profile）
                if ($profileData !== null && is_array($profileData)) {
                    $this->saveProfile($id, $existing->tenant_id ?? null, $profileData);
                }
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 删除顾客（软删除）
     */
    public function destroy($id, $force = false): void
    {
        try {
            $this->transaction(function () use ($id, $force) {
                $this->dao->destroy($id);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 保存顾客动态档案（profile）
     * 使用 updateOrCreate 支持新建和更新
     */
    private function saveProfile(string $customerId, ?string $tenantId, array $profileData): void
    {
        $operatorId = null;
        try {
            $currentUser = Container::make(CurrentUser::class);
            $operatorId = $currentUser->id();
        } catch (\Throwable $e) {
            // 容器未初始化时忽略
        }

        $payload = [
            'customer_id'           => $customerId,
            'skin_type'             => $profileData['skin_type'] ?? null,
            'hair_type'             => $profileData['hair_type'] ?? null,
            'allergy_history'       => $profileData['allergy_history'] ?? null,
            'medical_history'       => $profileData['medical_history'] ?? null,
            'cosmetology_history'  => $profileData['cosmetology_history'] ?? null,
            'operator_id'           => $operatorId,
        ];

        if (!empty($tenantId)) {
            $payload['tenant_id'] = $tenantId;
        } elseif (TenantContext::isInitialized()) {
            $payload['tenant_id'] = TenantContext::getTenantId();
        }

        CustomerProfile::updateOrCreate(
            ['customer_id' => $customerId],
            $payload
        );
    }

    /**
     * 生成顾客编号
     * 格式: C + 年月日 + 4位随机数
     */
    private function generateCustomerNo(): string
    {
        return 'C' . date('Ymd') . str_pad((string)mt_rand(0, 9999), 4, '0', STR_PAD_LEFT);
    }

    /**
     * 获取顾客消费记录汇总
     *
     * @param string $customerId
     * @return array
     */
    public function getConsumptionSummary(string $customerId): array
    {
        // TODO: 当收银订单模块完成后，从订单表统计消费数据
        // 当前为占位实现，返回默认值
        $customer = $this->dao->get($customerId);
        if (empty($customer)) {
            return [
                'total_amount' => 0,
                'total_count'  => 0,
                'avg_amount'   => 0,
            ];
        }
        // 从顾客主表获取累计消费数据
        return [
            'total_amount' => (float)($customer->total_paid_amount ?? 0),
            'total_count'  => (int)($customer->total_consume_times ?? 0),
            'avg_amount'   => ($customer->total_consume_times > 0)
                ? round((float)$customer->total_paid_amount / (int)$customer->total_consume_times, 2)
                : 0,
        ];
    }
}
