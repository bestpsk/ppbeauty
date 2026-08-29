<?php
declare(strict_types=1);

namespace app\service\admin\cashier\cashier;

use app\adminapi\CurrentUser;
use app\dao\system\cashier\CashierOrderDao;
use app\dao\system\cashier\CashierPendingOrderDao;
use app\dao\system\cashier\CashierServiceRecordDao;
use app\model\system\cashier\CashierOrderItem;
use app\model\system\cashier\CashierOrderPerformance;
use app\model\system\cashier\CashierPendingOrder;
use app\model\system\cashier\CashierPersonCount;
use app\model\system\cashier\CashierServiceRecord;
use app\model\system\customer\CustomerDebt;
use core\business\tenant\context\TenantContext;
use core\foundation\base\BaseService;
use core\foundation\exception\handler\AdminException;
use Illuminate\Database\Eloquent\Collection;
use support\Container;

/**
 * 收银订单服务层（含订单、挂单、审核等业务逻辑）
 */
class CashierOrderService extends BaseService
{
    public function __construct(CashierOrderDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * 查询列表（重写：默认加载订单明细，用于消费记录弹窗展示消费内容）
     *
     * 精简 orderItem 字段，避免 extra_data 等大字段返回。
     *
     * @param array        $where
     * @param string|array $field
     * @param int          $page
     * @param int          $limit
     * @param string       $order
     * @param array        $with
     * @param bool         $search
     * @param array|null   $withoutScopes
     *
     * @return Collection|null
     */
    public function selectList(
        array $where,
        string|array $field = '*',
        int $page = 0,
        int $limit = 0,
        string $order = '',
        array $with = [],
        bool $search = false,
        ?array $withoutScopes = null
    ): ?Collection {
        $with[] = 'orderItem:id,order_id,item_name,quantity,unit_price,total_price';
        return $this->dao->selectList($where, $field, $page, $limit, $order, $with, $search, $withoutScopes);
    }

    /**
     * 获取当前用户信息
     *
     * @return array [userId, userName]
     */
    private function getCurrentUserInfo(): array
    {
        $currentUser = Container::make(CurrentUser::class);
        $userId      = $currentUser->id();
        $userName    = '';
        $admin       = $currentUser->admin();
        if ($admin) {
            $userName = $admin->real_name ?: ($admin->user_name ?? '');
        }
        return [(string)$userId, (string)$userName];
    }

    /**
     * 生成订单编号
     * 格式：ORD + 年月日时分秒 + 3位随机数
     *
     * @return string
     */
    private function generateOrderNo(): string
    {
        return 'ORD' . date('YmdHis') . str_pad((string)mt_rand(0, 999), 3, '0', STR_PAD_LEFT);
    }

    /**
     * 获取挂单DAO
     *
     * @return CashierPendingOrderDao
     */
    private function getPendingDao(): CashierPendingOrderDao
    {
        return Container::make(CashierPendingOrderDao::class);
    }

    /**
     * 获取服务记录DAO
     *
     * @return CashierServiceRecordDao
     */
    private function getServiceRecordDao(): CashierServiceRecordDao
    {
        return Container::make(CashierServiceRecordDao::class);
    }

    /**
     * 创建收银订单（含明细、业绩分成、人次统计、欠款处理）
     *
     * @param array $data 订单数据，包含 items 数组
     * @return mixed 创建的订单模型
     */
    public function save(array $data): mixed
    {
        try {
            // 提取子数据
            $items       = $data['items'] ?? [];
            $performances = $data['performances'] ?? [];
            $personCounts = $data['person_counts'] ?? [];

            // 注入 tenant_id
            if (empty($data['tenant_id']) && TenantContext::isInitialized()) {
                $data['tenant_id'] = TenantContext::getTenantId();
            }

            // 注入创建人
            [$userId, $userName] = $this->getCurrentUserInfo();
            if (empty($data['creator_id'])) {
                $data['creator_id'] = $userId;
            }
            if (empty($data['creator_name'])) {
                $data['creator_name'] = $userName;
            }

            // 生成订单编号
            $data['order_no'] = $this->generateOrderNo();

            // 设置订单日期和时间
            $now = time();
            if (empty($data['order_date'])) {
                $data['order_date'] = date('Y-m-d', $now);
            }
            if (empty($data['order_time'])) {
                $data['order_time'] = $now;
            }

            // 默认状态为待审核
            if (!isset($data['status'])) {
                $data['status'] = 0;
            }

            // 计算应收金额
            $totalAmount = (string)($data['total_amount'] ?? '0');
            $discount    = (string)($data['discount'] ?? '100');
            if (bccomp($discount, '0', 2) === 0) {
                $discount = '100';
            }
            $discountRatio            = bcdiv($discount, '100', 4);
            $receivableAmount         = bcmul($totalAmount, $discountRatio, 2);
            $data['receivable_amount'] = $receivableAmount;

            // 计算欠款金额
            $paidAmount = (string)($data['paid_amount'] ?? '0');
            $debtAmount = bcsub($receivableAmount, $paidAmount, 2);
            if (bccomp($debtAmount, '0', 2) < 0) {
                $debtAmount = '0';
            }
            $data['debt_amount'] = $debtAmount;

            // 移除非数据库字段
            unset($data['items'], $data['performances'], $data['person_counts']);

            $tenantId   = $data['tenant_id'] ?? '';
            $storeId    = $data['store_id'] ?? request()->header('X-Store-Id', '');
            $customerId = $data['customer_id'] ?? '';

            return $this->transaction(function () use ($data, $items, $performances, $personCounts, $debtAmount, $tenantId, $storeId, $customerId) {
                // 创建主订单
                $order = $this->dao->save($data);
                if (empty($order)) {
                    throw new AdminException('创建订单失败');
                }
                $orderId = $order->id;

                // 创建订单明细
                foreach ($items as $itemData) {
                    $itemData['tenant_id'] = $tenantId;
                    $itemData['order_id']  = $orderId;
                    $itemData['store_id']  = $storeId;
                    CashierOrderItem::create($itemData);
                }

                // 创建业绩分成
                foreach ($performances as $perfData) {
                    $perfData['tenant_id'] = $tenantId;
                    $perfData['order_id']  = $orderId;
                    $perfData['store_id']  = $storeId;
                    CashierOrderPerformance::create($perfData);
                }

                // 创建人次统计
                foreach ($personCounts as $pcData) {
                    $pcData['tenant_id']  = $tenantId;
                    $pcData['store_id']   = $storeId;
                    $pcData['customer_id'] = $customerId;
                    $pcData['order_id']   = $orderId;
                    $pcData['date']       = $data['order_date'] ?? date('Y-m-d');
                    CashierPersonCount::create($pcData);
                }

                // 创建欠款记录
                if (bccomp($debtAmount, '0', 2) > 0 && !empty($customerId)) {
                    [$userId, $userName] = $this->getCurrentUserInfo();
                    CustomerDebt::create([
                        'tenant_id'    => $tenantId,
                        'customer_id'  => $customerId,
                        'debt_type'    => 1,
                        'related_id'   => $orderId,
                        'total_amount' => $debtAmount,
                        'paid_amount'  => '0',
                        'status'       => 1,
                        'operator_id'  => $userId,
                        'remark'       => '收银订单挂账：' . $order->order_no,
                    ]);
                }

                return $order;
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 审核订单
     *
     * @param string $id 订单ID
     * @return void
     */
    public function auditOrder(string $id): void
    {
        try {
            $this->transaction(function () use ($id) {
                $order = $this->dao->get($id);
                if (empty($order)) {
                    throw new AdminException('订单不存在');
                }
                if ($order->status != 0) {
                    throw new AdminException('订单状态不正确，无法审核');
                }

                [$userId, $userName] = $this->getCurrentUserInfo();

                $this->dao->update($id, [
                    'status'          => 1,
                    'audit_user_id'   => $userId,
                    'audit_user_name' => $userName,
                    'audit_time'      => time(),
                ]);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 更新收银订单（完整改单：重算金额、重建明细/业绩/人次、处理欠款差额）
     * 仅待审核（status=0）订单可修改
     *
     * @param string $id 订单ID
     * @param array $data 订单数据，包含 items/performances/person_counts
     * @return mixed
     */
    public function update(string $id, array $data): mixed
    {
        try {
            $order = $this->dao->get($id);
            if (empty($order)) {
                throw new AdminException('订单不存在');
            }
            if ((int)$order->status !== 0) {
                $statusText = (int)$order->status === 1 ? '已审核' : '已作废';
                throw new AdminException("订单{$statusText}，不可修改");
            }

            // 提取子数据
            $items        = $data['items'] ?? [];
            $performances = $data['performances'] ?? [];
            $personCounts = $data['person_counts'] ?? [];

            // 重算应收金额
            $totalAmount = (string)($data['total_amount'] ?? $order->total_amount);
            $discount    = (string)($data['discount'] ?? $order->discount ?? '100');
            if (bccomp($discount, '0', 2) === 0) {
                $discount = '100';
            }
            $discountRatio             = bcdiv($discount, '100', 4);
            $receivableAmount          = bcmul($totalAmount, $discountRatio, 2);
            $data['receivable_amount'] = $receivableAmount;

            // 重算欠款金额
            $paidAmount = (string)($data['paid_amount'] ?? $order->paid_amount ?? '0');
            $debtAmount = bcsub($receivableAmount, $paidAmount, 2);
            if (bccomp($debtAmount, '0', 2) < 0) {
                $debtAmount = '0';
            }
            $data['debt_amount'] = $debtAmount;

            // 移除非数据库字段
            unset($data['items'], $data['performances'], $data['person_counts'], $data['id'], $data['order_no']);

            $tenantId   = $data['tenant_id'] ?? $order->tenant_id;
            $storeId    = $data['store_id'] ?? $order->store_id ?? request()->header('X-Store-Id', '');
            $customerId = $data['customer_id'] ?? $order->customer_id;

            return $this->transaction(function () use ($id, $order, $data, $items, $performances, $personCounts, $debtAmount, $tenantId, $storeId, $customerId) {
                // 更新主订单
                $this->dao->update($id, $data);

                // 删除旧明细/业绩/人次，按新数据重建
                CashierOrderItem::where('order_id', $id)->delete();
                CashierOrderPerformance::where('order_id', $id)->delete();
                CashierPersonCount::where('order_id', $id)->delete();

                foreach ($items as $itemData) {
                    $itemData['tenant_id'] = $tenantId;
                    $itemData['order_id']  = $id;
                    $itemData['store_id']  = $storeId;
                    CashierOrderItem::create($itemData);
                }

                foreach ($performances as $perfData) {
                    $perfData['tenant_id'] = $tenantId;
                    $perfData['order_id']  = $id;
                    $perfData['store_id']  = $storeId;
                    CashierOrderPerformance::create($perfData);
                }

                foreach ($personCounts as $pcData) {
                    $pcData['tenant_id']  = $tenantId;
                    $pcData['store_id']   = $storeId;
                    $pcData['customer_id'] = $customerId;
                    $pcData['order_id']   = $id;
                    $pcData['date']       = $data['order_date'] ?? $order->order_date ?? date('Y-m-d');
                    CashierPersonCount::create($pcData);
                }

                // 处理欠款差额
                $existingDebt = CustomerDebt::where('related_id', $id)
                    ->where('debt_type', 1)
                    ->where('status', 1)
                    ->first();

                if (bccomp($debtAmount, '0', 2) > 0 && !empty($customerId)) {
                    // 有欠款
                    if ($existingDebt) {
                        // 更新现有欠款金额
                        $existingDebt->total_amount = $debtAmount;
                        $existingDebt->save();
                    } else {
                        // 创建新欠款
                        [$userId, $userName] = $this->getCurrentUserInfo();
                        CustomerDebt::create([
                            'tenant_id'    => $tenantId,
                            'customer_id'  => $customerId,
                            'debt_type'    => 1,
                            'related_id'   => $id,
                            'total_amount' => $debtAmount,
                            'paid_amount'  => '0',
                            'status'       => 1,
                            'operator_id'  => $userId,
                            'remark'       => '收银订单改单挂账：' . $order->order_no,
                        ]);
                    }
                } else {
                    // 无欠款，若存在旧欠款则标记结清
                    if ($existingDebt) {
                        $existingDebt->status = 2;
                        $existingDebt->save();
                    }
                }

                return $this->dao->get($id);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 取消订单（作废）- 仅待审核（status=0）订单可作废
     *
     * @param string $id 订单ID
     * @return void
     */
    public function cancelOrder(string $id): void
    {
        try {
            $this->transaction(function () use ($id) {
                $order = $this->dao->get($id);
                if (empty($order)) {
                    throw new AdminException('订单不存在');
                }
                if ((int)$order->status === 1) {
                    throw new AdminException('订单已审核，不可作废');
                }
                if ((int)$order->status === 2) {
                    throw new AdminException('订单已作废');
                }

                $this->dao->update($id, ['status' => 2]);

                // 处理关联欠款记录
                $debt = CustomerDebt::where('related_id', $id)
                    ->where('debt_type', 1)
                    ->where('status', 1)
                    ->first();
                if ($debt) {
                    $debt->status = 3;
                    $debt->save();
                }
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 反审核订单 - 仅已审核（status=1）订单可反审核
     *
     * @param string $id 订单ID
     * @return void
     */
    public function unauditOrder(string $id): void
    {
        try {
            $this->transaction(function () use ($id) {
                $order = $this->dao->get($id);
                if (empty($order)) {
                    throw new AdminException('订单不存在');
                }
                if ((int)$order->status !== 1) {
                    throw new AdminException('订单非已审核状态，无法反审核');
                }

                $this->dao->update($id, [
                    'status'          => 0,
                    'audit_user_id'   => null,
                    'audit_user_name' => null,
                    'audit_time'      => null,
                ]);

                // 恢复关联欠款记录状态（3-已取消 → 1-待还款）
                $debt = CustomerDebt::where('related_id', $id)
                    ->where('debt_type', 1)
                    ->where('status', 3)
                    ->first();
                if ($debt) {
                    $debt->status = 1;
                    $debt->save();
                }
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 获取订单详情（含明细和业绩分成）
     *
     * @param string $id
     * @return mixed
     */
    public function getDetail(string $id): mixed
    {
        try {
            return $this->dao->get($id, null, ['orderItem', 'performance']);
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 保存挂单
     *
     * @param array $data
     * @return mixed
     */
    public function savePendingOrder(array $data): mixed
    {
        try {
            $pendingDao = $this->getPendingDao();

            // 注入 tenant_id
            if (empty($data['tenant_id']) && TenantContext::isInitialized()) {
                $data['tenant_id'] = TenantContext::getTenantId();
            }

            // 注入创建人
            [$userId, $userName] = $this->getCurrentUserInfo();
            if (empty($data['creator_id'])) {
                $data['creator_id'] = $userId;
            }
            if (empty($data['creator_name'])) {
                $data['creator_name'] = $userName;
            }

            $customerId = $data['customer_id'] ?? '';
            $orderType  = $data['order_type'] ?? '';

            return $this->transaction(function () use ($pendingDao, $data, $customerId, $orderType) {
                // 同一顾客 + 订单类型已有挂单，先删除旧的
                if (!empty($customerId) && !empty($orderType)) {
                    $pendingDao->getModel()
                        ->where('customer_id', $customerId)
                        ->where('order_type', $orderType)
                        ->delete();
                }

                return $pendingDao->save($data);
            });
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 获取挂单
     *
     * @param string $id
     * @return mixed
     */
    public function getPendingOrder(string $id): mixed
    {
        try {
            return $this->getPendingDao()->get($id);
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 删除挂单
     *
     * @param string $id
     * @return void
     */
    public function deletePendingOrder(string $id): void
    {
        try {
            $this->getPendingDao()->destroy($id);
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 获取挂单列表（按门店，store_id 为空时按租户隔离返回全部）
     *
     * @param string|null $storeId 门店ID（可选）
     * @return array
     */
    public function getPendingList(?string $storeId = null): array
    {
        try {
            $query = CashierPendingOrder::query();
            if (!empty($storeId)) {
                $query->where('store_id', $storeId);
            }
            return $query->orderBy('created_at', 'desc')
                ->get()
                ->toArray();
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 按顾客查询挂单
     *
     * @param string $customerId
     * @return array
     */
    public function getPendingByCustomer(string $customerId): array
    {
        try {
            return CashierPendingOrder::where('customer_id', $customerId)
                ->orderBy('created_at', 'desc')
                ->get()
                ->toArray();
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 获取服务记录列表（支持按 store_id / department_id / customer_id / service_progress 筛选）
     *
     * @param array $filters
     * @return array
     */
    public function getServiceRecordList(array $filters = []): array
    {
        try {
            $query = CashierServiceRecord::query();
            if (!empty($filters['store_id'])) {
                $query->where('store_id', $filters['store_id']);
            }
            if (!empty($filters['department_id'])) {
                $query->where('department_id', $filters['department_id']);
            }
            if (!empty($filters['customer_id'])) {
                $query->where('customer_id', $filters['customer_id']);
            }
            if (!empty($filters['service_progress']) && $filters['service_progress'] !== '全部') {
                $query->where('service_progress', $filters['service_progress']);
            }
            return $query->orderBy('created_at', 'desc')
                ->get()
                ->toArray();
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 创建服务记录（选顾客开 Tab 时调用，默认 service_progress='已预约'）
     *
     * @param array $data
     * @return CashierServiceRecord
     */
    public function createServiceRecord(array $data): CashierServiceRecord
    {
        try {
            // 注入 tenant_id
            if (empty($data['tenant_id']) && TenantContext::isInitialized()) {
                $data['tenant_id'] = TenantContext::getTenantId();
            }

            // 注入创建人
            [$userId, $userName] = $this->getCurrentUserInfo();
            if (empty($data['creator_id'])) {
                $data['creator_id'] = $userId;
            }
            if (empty($data['creator_name'])) {
                $data['creator_name'] = $userName;
            }

            // 默认服务进度
            if (empty($data['service_progress'])) {
                $data['service_progress'] = '已预约';
            }

            // 默认预约时间为当前时间
            if (empty($data['appointment_time'])) {
                $data['appointment_time'] = time();
            }

            return CashierServiceRecord::create($data);
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 更新服务记录
     *
     * @param string $id
     * @param array $data
     * @return CashierServiceRecord
     */
    public function updateServiceRecord(string $id, array $data): CashierServiceRecord
    {
        try {
            $model = $this->getServiceRecordDao()->get($id);
            if (empty($model)) {
                throw new AdminException('服务记录不存在');
            }
            $this->getServiceRecordDao()->update($id, $data);
            return $this->getServiceRecordDao()->get($id);
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 签到（设置 checkin_time + service_progress='已签到'）
     *
     * @param string $id
     * @return CashierServiceRecord
     */
    public function checkin(string $id): CashierServiceRecord
    {
        try {
            $model = $this->getServiceRecordDao()->get($id);
            if (empty($model)) {
                throw new AdminException('服务记录不存在');
            }
            $this->getServiceRecordDao()->update($id, [
                'checkin_time'      => time(),
                'service_progress'  => '已签到',
            ]);
            return $this->getServiceRecordDao()->get($id);
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 更新服务进度
     *
     * @param string $id
     * @param string $progress
     * @return CashierServiceRecord
     */
    public function updateServiceProgress(string $id, string $progress): CashierServiceRecord
    {
        try {
            $model = $this->getServiceRecordDao()->get($id);
            if (empty($model)) {
                throw new AdminException('服务记录不存在');
            }
            $this->getServiceRecordDao()->update($id, [
                'service_progress' => $progress,
            ]);
            return $this->getServiceRecordDao()->get($id);
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }

    /**
     * 删除服务记录
     *
     * @param string $id
     * @return void
     */
    public function deleteServiceRecord(string $id): void
    {
        try {
            $this->getServiceRecordDao()->destroy($id);
        } catch (\Throwable $e) {
            throw new AdminException($e->getMessage());
        }
    }
}
