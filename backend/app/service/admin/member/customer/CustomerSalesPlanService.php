<?php
declare(strict_types=1);

namespace app\service\admin\member\customer;

use app\adminapi\CurrentUser;
use app\dao\system\customer\CustomerSalesPlanDao;
use app\model\system\customer\CustomerSalesPlanItem;
use core\business\tenant\context\TenantContext;
use core\foundation\base\BaseService;
use core\foundation\exception\handler\AdminException;
use support\Container;

/**
 * 顾客开单方案服务层
 */
class CustomerSalesPlanService extends BaseService
{
    public function __construct(CustomerSalesPlanDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * 分页查询某顾客的开单方案列表（不含 items）
     *
     * @param int|string $customerId
     * @param int        $page
     * @param int        $limit
     *
     * @return array
     */
    public function listByCustomer(int|string $customerId, int $page = 1, int $limit = 10): array
    {
        try {
            $where = ['customer_id' => $customerId];
            $total = $this->dao->getCount($where);
            $list  = $this->dao->selectList($where, '*', $page, $limit, 'created_at desc', [], false);

            return [
                'items' => $list ? $list->toArray() : [],
                'total' => $total,
            ];
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 获取单条方案详情（含 items 子表数据）
     *
     * @param int|string $id
     *
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function getDetailWithItems(int|string $id): ?\Illuminate\Database\Eloquent\Model
    {
        return $this->dao->get($id, ['*'], ['items']);
    }

    /**
     * 创建方案，含级联保存 items 子表
     *
     * @param array $data
     *
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function save(array $data): mixed
    {
        try {
            return $this->transaction(function () use ($data) {
                // 显式注入 tenant_id
                if (empty($data['tenant_id']) && TenantContext::isInitialized()) {
                    $data['tenant_id'] = TenantContext::getTenantId();
                }

                // 注入 sales_id / sales_name（从 CurrentUser）
                if (empty($data['sales_id'])) {
                    $currentUser = Container::make(CurrentUser::class);
                    $data['sales_id'] = (string)$currentUser->id();
                    if (empty($data['sales_name'])) {
                        $admin = $currentUser->admin();
                        if (!empty($admin)) {
                            $data['sales_name'] = $admin->real_name ?: ($admin->user_name ?? '');
                        }
                    }
                }

                // 提取 items 数据
                $items = $data['items'] ?? [];
                unset($data['items']);

                // 保存主表
                $model = $this->dao->save($data);
                if (empty($model)) {
                    throw new AdminException('开单方案创建失败');
                }

                // 批量保存 items 子表
                $this->saveItems($model->id, $data['tenant_id'] ?? null, $items);

                return $model;
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 更新方案，含级联更新 items 子表
     *
     * @param int|string $id
     * @param array      $data
     *
     * @return void
     */
    public function update($id, $data): void
    {
        try {
            $this->transaction(function () use ($id, $data) {
                // 提取 items 数据
                $items = $data['items'] ?? [];
                unset($data['items']);

                // 一次性获取现有记录
                $existing = $this->dao->get($id);
                if (empty($existing)) {
                    throw new AdminException('开单方案不存在');
                }

                // 更新主表
                $this->dao->update($id, $data);

                // 简单实现：先删除原有 items，再重新创建
                CustomerSalesPlanItem::where('sales_plan_id', $id)->delete();
                $this->saveItems($id, $existing->tenant_id, $items);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 删除方案，级联删除 items 子表
     * 软删除主表，物理删除子表
     *
     * @param int|string $id
     *
     * @return void
     */
    public function delete(int|string $id): void
    {
        try {
            $this->transaction(function () use ($id) {
                // 物理删除子表 items
                CustomerSalesPlanItem::where('sales_plan_id', $id)->delete();

                // 软删除主表
                $this->dao->destroy($id);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 批量保存方案明细子表
     *
     * @param int|string      $planId
     * @param int|string|null $tenantId
     * @param array           $items
     *
     * @return void
     */
    private function saveItems(int|string $planId, int|string|null $tenantId, array $items): void
    {
        if (empty($items)) {
            return;
        }

        $tenantIdStr = $tenantId !== null ? (string)$tenantId : null;

        foreach ($items as $item) {
            $itemData = [
                'sales_plan_id' => (string)$planId,
                'tenant_id'     => $tenantIdStr,
                'item_type'     => $item['item_type'] ?? 0,
                'item_name'     => $item['item_name'] ?? '',
                'unit_price'    => $item['unit_price'] ?? 0,
                'quantity'      => $item['quantity'] ?? 1,
                'subtotal'      => $item['subtotal'] ?? 0,
                'remark'        => $item['remark'] ?? null,
            ];
            CustomerSalesPlanItem::create($itemData);
        }
    }
}
