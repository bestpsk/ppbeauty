<?php
declare(strict_types=1);

namespace app\service\admin\member\customer;

use app\dao\system\customer\MemberLevelDao;
use app\model\system\customer\MemberLevelBenefit;
use core\business\tenant\context\TenantContext;
use core\foundation\base\BaseService;
use core\foundation\exception\handler\AdminException;

/**
 * 会员等级服务层
 */
class MemberLevelService extends BaseService
{
    public function __construct(MemberLevelDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * 获取等级详情（含权益）
     */
    public function getDetail(string $id): ?\Illuminate\Database\Eloquent\Model
    {
        return $this->dao->get($id, ['*'], ['benefits']);
    }

    /**
     * 创建会员等级
     */
    public function save(array $data): mixed
    {
        try {
            return $this->transaction(function () use ($data) {
                // 显式注入 tenant_id
                if (empty($data['tenant_id']) && TenantContext::isInitialized()) {
                    $data['tenant_id'] = TenantContext::getTenantId();
                }

                // 校验 level_name 同租户唯一
                if (!empty($data['level_name'] ?? '')) {
                    $exists = $this->dao->be(['level_name' => $data['level_name']]);
                    if ($exists) {
                        throw new AdminException('等级名称已存在');
                    }
                }

                // 提取 benefits 数据
                $benefits = $data['benefits'] ?? [];
                unset($data['benefits']);

                // 保存主表
                $model = $this->dao->save($data);
                if (empty($model)) {
                    throw new AdminException('会员等级创建失败');
                }

                // 保存 benefits
                $this->saveBenefits($model->id, $data['tenant_id'] ?? null, $benefits);

                return $model;
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 更新会员等级
     */
    public function update($id, $data): void
    {
        try {
            $this->transaction(function () use ($id, $data) {
                // 校验 level_name 同租户唯一（排除自身）
                if (!empty($data['level_name'] ?? '')) {
                    $exists = $this->dao->getOne(['level_name' => $data['level_name']]);
                    if ($exists && (string)$exists->id !== (string)$id) {
                        throw new AdminException('等级名称已存在');
                    }
                }

                // 提取 benefits 数据
                $benefits = $data['benefits'] ?? [];
                unset($data['benefits']);

                $existing = $this->dao->get($id);
                if (empty($existing)) {
                    throw new AdminException('会员等级不存在');
                }

                // 更新主表
                $this->dao->update($id, $data);

                // 删除旧 benefits，重新保存
                MemberLevelBenefit::where('level_id', $id)->delete();
                $this->saveBenefits($id, $existing->tenant_id, $benefits);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 删除会员等级
     */
    public function destroy($id, $force = false): void
    {
        try {
            $this->transaction(function () use ($id, $force) {
                // 检查是否有顾客使用此等级
                $customerLevelDao = new \app\dao\system\customer\CustomerMemberLevelDao();
                $hasCustomers = $customerLevelDao->be(['level_id' => $id]);
                if ($hasCustomers) {
                    throw new AdminException('该等级已有顾客使用，无法删除');
                }

                // 删除 benefits
                MemberLevelBenefit::where('level_id', $id)->delete();

                // 删除主表
                $this->dao->destroy($id);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 保存等级权益
     */
    private function saveBenefits(string $levelId, int|string|null $tenantId, array $benefits): void
    {
        $tenantIdStr = $tenantId !== null ? (string) $tenantId : null;
        foreach ($benefits as $benefit) {
            $benefitData = [
                'level_id'              => $levelId,
                'tenant_id'             => $tenantIdStr,
                'benefit_type'          => $benefit['benefit_type'] ?? 'discount',
                'benefit_value'         => $benefit['benefit_value'] ?? null,
                'exclude_service_ids'   => $benefit['exclude_service_ids'] ?? null,
                'created_at'            => time(),
            ];
            MemberLevelBenefit::create($benefitData);
        }
    }
}
