<?php
declare(strict_types=1);

namespace app\service\admin\member\card;

use app\dao\system\card\CardDefinitionDao;
use app\model\system\card\CardDefBind;
use app\model\system\card\CardDefItem;
use core\business\tenant\context\TenantContext;
use core\foundation\base\BaseService;
use core\foundation\exception\handler\AdminException;

/**
 * 卡种定义服务层
 */
class CardDefinitionService extends BaseService
{
    public function __construct(CardDefinitionDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * 获取卡种定义详情（含 items、binds 及关联的服务/产品）
     */
    public function getDetail(string $id): ?\Illuminate\Database\Eloquent\Model
    {
        return $this->dao->get($id, ['*'], ['items.service', 'items.product', 'binds.service', 'binds.product']);
    }

    /**
     * 创建卡种定义
     */
    public function save(array $data): mixed
    {
        try {
            return $this->transaction(function () use ($data) {
                // 显式注入 tenant_id
                if (empty($data['tenant_id']) && TenantContext::isInitialized()) {
                    $data['tenant_id'] = TenantContext::getTenantId();
                }

                // 校验 card_name 同租户唯一
                if (!empty($data['card_name'] ?? '')) {
                    $exists = $this->dao->be(['card_name' => $data['card_name']]);
                    if ($exists) {
                        throw new AdminException('卡种名称已存在');
                    }
                }

                // 跨部门/跨门店 JSON 字段空值处理：空数组转 null（表示不限制）
                $this->normalizeJsonFields($data);

                // 提取 items 数据
                $items = $data['items'] ?? [];
                unset($data['items']);

                // 提取 binds 数据（时效卡项目绑定）
                $binds = $data['binds'] ?? [];
                unset($data['binds']);

                // 按 card_type 校验 items
                $this->validateCardItems($data['card_type'] ?? 0, $items);

                // 保存主表
                $model = $this->dao->save($data);
                if (empty($model)) {
                    throw new AdminException('卡种定义创建失败');
                }

                // 保存 items
                $this->saveItems($model->id, $data['tenant_id'] ?? null, $items);

                // 保存 binds（时效卡项目绑定）
                $this->saveBinds($model->id, $data['tenant_id'] ?? null, $binds);

                return $model;
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 更新卡种定义
     */
    public function update($id, $data): void
    {
        try {
            $this->transaction(function () use ($id, $data) {
                // 校验 card_name 同租户唯一（排除自身）
                if (!empty($data['card_name'] ?? '')) {
                    $exists = $this->dao->getOne(['card_name' => $data['card_name']]);
                    if ($exists && (string)$exists->id !== (string)$id) {
                        throw new AdminException('卡种名称已存在');
                    }
                }

                // 跨部门/跨门店 JSON 字段空值处理
                $this->normalizeJsonFields($data);

                // 提取 items 数据
                $items = $data['items'] ?? [];
                unset($data['items']);

                // 提取 binds 数据（时效卡项目绑定）
                $binds = $data['binds'] ?? [];
                unset($data['binds']);

                // 一次性获取现有记录
                $existing = $this->dao->get($id);
                if (empty($existing)) {
                    throw new AdminException('卡种定义不存在');
                }

                // 按 card_type 校验 items
                $cardType = $data['card_type'] ?? $existing->card_type;
                $this->validateCardItems($cardType, $items);

                // 更新主表
                $this->dao->update($id, $data);

                // 删除旧 items，重新保存
                CardDefItem::where('def_id', $id)->delete();
                $this->saveItems($id, $existing->tenant_id, $items);

                // 删除旧 binds，重新保存
                CardDefBind::where('def_id', $id)->delete();
                $this->saveBinds($id, $existing->tenant_id, $binds);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 跨部门/跨门店 JSON 字段空值处理
     * 空数组转 null（表示不限制）
     */
    private function normalizeJsonFields(array &$data): void
    {
        $jsonFields = ['sale_department_ids', 'consume_department_ids', 'sale_store_ids', 'consume_store_ids'];
        foreach ($jsonFields as $field) {
            if (isset($data[$field]) && is_array($data[$field]) && empty($data[$field])) {
                $data[$field] = null;
            }
        }
    }

    /**
     * 删除卡种定义
     */
    public function destroy($id, $force = false): void
    {
        try {
            $this->transaction(function () use ($id, $force) {
                // 检查是否有顾客持卡引用此卡种
                $customerCardDao = new \app\dao\system\card\CustomerCardDao();
                $hasCards = $customerCardDao->be(['def_id' => $id]);
                if ($hasCards) {
                    throw new AdminException('该卡种已有顾客持卡，无法删除');
                }

                // 删除 items
                CardDefItem::where('def_id', $id)->delete();

                // 删除 binds
                CardDefBind::where('def_id', $id)->delete();

                // 删除主表
                $this->dao->destroy($id);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 校验卡种内容项
     */
    private function validateCardItems(int $cardType, array $items): void
    {
        switch ($cardType) {
            case 1: // 充值卡 - items 可选（赠送项目）
                break;
            case 2: // 疗程卡 - 必须有服务项
                $serviceItems = array_filter($items, fn($item) => ($item['item_type'] ?? 0) == 1);
                if (empty($serviceItems)) {
                    throw new AdminException('疗程卡必须包含至少一个服务项目');
                }
                break;
            case 3: // 套餐卡 - 至少有一项
                if (empty($items)) {
                    throw new AdminException('套餐卡必须包含至少一项内容');
                }
                break;
            case 4: // 时效卡 - items 可选（赠送项目），部门限制通过 consume_department_ids 控制
                break;
            default:
                throw new AdminException('无效的卡类型');
        }
    }

    /**
     * 保存卡种内容项
     */
    private function saveItems(string $defId, int|string|null $tenantId, array $items): void
    {
        $tenantIdStr = $tenantId !== null ? (string) $tenantId : null;
        foreach ($items as $index => $item) {
            $itemData = [
                'def_id'         => $defId,
                'tenant_id'      => $tenantIdStr,
                'item_type'      => $item['item_type'] ?? 0,
                'service_id'     => !empty($item['service_id']) ? $item['service_id'] : null,
                'product_id'     => !empty($item['product_id']) ? $item['product_id'] : null,
                'times'          => $item['times'] ?? 0,
                'qty'            => $item['qty'] ?? 0,
                'settle_price'   => $item['settle_price'] ?? 0,
                'unit_price'     => $item['unit_price'] ?? 0,
                'balance_amount' => $item['balance_amount'] ?? 0,
                'consume'        => $item['consume'] ?? 0,
                'manual_salary'  => $item['manual_salary'] ?? 0,
                'dept_id'        => !empty($item['dept_id']) ? $item['dept_id'] : null,
                'limit_times'    => $item['limit_times'] ?? 0,
                'sort'           => $item['sort'] ?? $index,
            ];
            CardDefItem::create($itemData);
        }
    }

    /**
     * 保存时效卡项目绑定
     */
    private function saveBinds(string $defId, int|string|null $tenantId, array $binds): void
    {
        $tenantIdStr = $tenantId !== null ? (string) $tenantId : null;
        foreach ($binds as $index => $bind) {
            $bindData = [
                'def_id'      => $defId,
                'tenant_id'    => $tenantIdStr,
                'bind_type'    => $bind['bind_type'] ?? 1,
                'service_id'   => !empty($bind['service_id']) ? $bind['service_id'] : null,
                'product_id'   => !empty($bind['product_id']) ? $bind['product_id'] : null,
                'sort'         => $bind['sort'] ?? $index,
            ];
            CardDefBind::create($bindData);
        }
    }
}
