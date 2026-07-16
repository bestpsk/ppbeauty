<?php
declare(strict_types=1);

namespace app\service\admin\member\customer;

use app\dao\system\customer\CustomerTagRelDao;
use core\business\tenant\context\TenantContext;
use core\foundation\base\BaseService;
use core\foundation\exception\handler\AdminException;

/**
 * 顾客标签关联服务层
 */
class CustomerTagRelService extends BaseService
{
    public function __construct(CustomerTagRelDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * 创建标签关联（打标签）
     */
    public function save(array $data): mixed
    {
        try {
            // 显式注入 tenant_id
            if (empty($data['tenant_id']) && TenantContext::isInitialized()) {
                $data['tenant_id'] = TenantContext::getTenantId();
            }

            // 校验同一顾客不能重复打同一标签
            if (!empty($data['customer_id']) && !empty($data['tag_id'])) {
                $exists = $this->dao->be([
                    'customer_id' => $data['customer_id'],
                    'tag_id'      => $data['tag_id'],
                ]);
                if ($exists) {
                    throw new AdminException('该顾客已添加过此标签');
                }
            }

            // 补充 created_at（因 $timestamps=false）
            if (empty($data['created_at'])) {
                $data['created_at'] = time();
            }

            return $this->dao->save($data);
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 删除标签关联（移除标签）
     */
    public function destroy($id, $force = false): void
    {
        try {
            $this->dao->destroy($id);
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }
}
