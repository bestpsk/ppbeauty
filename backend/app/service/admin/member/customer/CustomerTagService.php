<?php
declare(strict_types=1);

namespace app\service\admin\member\customer;

use app\dao\system\customer\CustomerTagDao;
use app\model\system\customer\CustomerTagRel;
use core\business\tenant\context\TenantContext;
use core\foundation\base\BaseService;
use core\foundation\exception\handler\AdminException;

/**
 * 顾客标签服务层
 */
class CustomerTagService extends BaseService
{
    public function __construct(CustomerTagDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * 创建顾客标签
     */
    public function save(array $data): mixed
    {
        try {
            // 显式注入 tenant_id
            if (empty($data['tenant_id']) && TenantContext::isInitialized()) {
                $data['tenant_id'] = TenantContext::getTenantId();
            }

            // 校验 tag_name 同租户唯一
            if (!empty($data['tag_name'] ?? '')) {
                $exists = $this->dao->be(['tag_name' => $data['tag_name']]);
                if ($exists) {
                    throw new AdminException('标签名称已存在');
                }
            }

            return $this->dao->save($data);
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 更新顾客标签
     */
    public function update($id, $data): void
    {
        try {
            // 校验 tag_name 同租户唯一（排除自身）
            if (!empty($data['tag_name'] ?? '')) {
                $exists = $this->dao->getOne(['tag_name' => $data['tag_name']]);
                if ($exists && (string)$exists->id !== (string)$id) {
                    throw new AdminException('标签名称已存在');
                }
            }

            $this->dao->update($id, $data);
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 删除顾客标签
     */
    public function destroy($id, $force = false): void
    {
        try {
            // 检查是否有顾客使用此标签
            $hasCustomers = CustomerTagRel::where('tag_id', $id)->exists();
            if ($hasCustomers) {
                throw new AdminException('该标签已有顾客使用，无法删除');
            }

            $this->dao->destroy($id);
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }
}
