<?php
declare(strict_types=1);

namespace app\adminapi\controller\member;

use app\adminapi\controller\Crud;
use app\adminapi\middleware\AccessTokenMiddleware;
use app\adminapi\middleware\OperationMiddleware;
use app\adminapi\middleware\PermissionMiddleware;
use app\adminapi\validate\member\customer\CustomerValidate;
use app\model\system\cashier\CashierOrder;
use app\model\system\customer\Customer;
use app\service\admin\member\customer\CustomerService;
use core\foundation\exception\handler\AdminException;
use core\foundation\tool\Json;
use madong\swagger\annotation\response\PageResponse;
use madong\swagger\annotation\response\SimpleResponse;
use madong\swagger\attribute\Permission;
use OpenApi\Attributes as OA;
use support\annotation\Middleware;
use support\Request;

/**
 * 会员管理控制器
 */
#[Middleware(AccessTokenMiddleware::class, PermissionMiddleware::class, OperationMiddleware::class)]
final class CustomerController extends Crud
{
    public function __construct(CustomerService $service, CustomerValidate $validate)
    {
        $this->service  = $service;
        $this->validate = $validate;
    }

    #[OA\Get(
        path: '/member/customer',
        summary: '会员管理列表',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:customer:list')]
    #[PageResponse]
    public function index(Request $request): \support\Response
    {
        try {
            // 跨店消费：清空 X-Store-Id 头部，让 BaseDao 跳过门店过滤（仅租户隔离）
            if ($request->get('cross_store')) {
                $request->setHeader('X-Store-Id', '');
            }
            return parent::index($request);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    /**
     * 重写 formatSelect：添加 store_id / store_name 字段，用于跨店消费时显示门店 Tag
     */
    protected function formatSelect($items): \support\Response
    {
        $formatted_items = [];
        foreach ($items as $item) {
            $formatted_items[] = [
                'label'      => $item->title ?? $item->name ?? $item->real_name ?? $item->id,
                'value'      => $item->id,
                'store_id'   => $item->belong_store_id ?? '',
                'store_name' => $item->belongStore?->name ?? '',
            ];
        }
        return Json::success('ok', $formatted_items);
    }

    #[OA\Post(
        path: '/member/customer',
        summary: '新增顾客',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:customer:create')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":{"id":"123"}}')]
    public function store(Request $request): \support\Response
    {
        try {
            $data = $this->insertInput($request);
            // profile 是 biz_customer_profile 子表字段，inputFilter 会按主表字段过滤掉，需手动注入
            $data['profile'] = $request->input('profile', []);
            // 归属管理者/服务人是关联表字段，需手动注入
            $data['belong_manager_ids'] = $request->input('belong_manager_ids', []);
            $data['belong_server_ids'] = $request->input('belong_server_ids', []);
            if (isset($this->validate) && $this->validate) {
                if (!$this->validate->scene('store')->check($data)) {
                    throw new \Exception($this->validate->getError());
                }
            }
            $model = $this->service->save($data);
            if (empty($model)) {
                throw new AdminException('创建失败');
            }
            $pk = $model->getPk();
            return Json::success('ok', [$pk => $model->getAttribute($pk)]);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/member/customer/{id}',
        summary: '更新顾客',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:customer:update')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function update(Request $request): \support\Response
    {
        try {
            $id   = $request->route->param('id');
            $data = $this->insertInput($request);
            // profile 是 biz_customer_profile 子表字段，inputFilter 会按主表字段过滤掉，需手动注入
            $data['profile'] = $request->input('profile', []);
            // 归属管理者/服务人是关联表字段，需手动注入
            $data['belong_manager_ids'] = $request->input('belong_manager_ids', []);
            $data['belong_server_ids'] = $request->input('belong_server_ids', []);
            if (isset($this->validate) && $this->validate) {
                if (!$this->validate->scene('update')->check($data)) {
                    throw new \Exception($this->validate->getError());
                }
            }
            $this->service->update($id, $data);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/member/customer/{id}',
        summary: '顾客详情',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:customer:read')]
    #[SimpleResponse]
    public function show(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $model = $this->service->getDetail($id);
            if (empty($model)) {
                throw new AdminException('数据不存在');
            }
            return Json::success('ok', $model->toArray());
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Delete(
        path: '/member/customer/{id}',
        summary: '删除顾客',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:customer:delete')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function destroy(Request $request): \support\Response
    {
        try {
            $data = $this->getDeleteIds($request);
            if (empty($data)) {
                throw new AdminException('删除参数不能为空');
            }
            $ids = is_array($data) ? $data : explode(',', $data);
            foreach ($ids as $id) {
                $this->service->destroy($id);
            }
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/member/customer/{id}/consumption-summary',
        summary: '顾客消费记录汇总',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:customer:read')]
    #[SimpleResponse]
    public function consumptionSummary(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            // 获取消费统计
            $summary = $this->service->getConsumptionSummary($id);
            return Json::success('ok', $summary);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/member/customer/recent',
        summary: '近期消费顾客列表（按消费频次排序）',
        tags: ['顾客管理'],
    )]
    #[Permission(code: 'member:customer:list')]
    #[SimpleResponse]
    public function recentCustomers(Request $request): \support\Response
    {
        try {
            $limit       = (int)($request->get('limit', 20));
            $limit       = min($limit, 50);
            $crossStore  = (bool)$request->get('cross_store', 0);
            $storeId     = $request->header('X-Store-Id');
            $thirtyDaysAgo = time() - 30 * 86400;

            // 近30天消费频次查询
            $orderQuery = CashierOrder::query()
                ->select('customer_id')
                ->where('created_at', '>=', $thirtyDaysAgo)
                ->where('status', 1)
                ->groupBy('customer_id')
                ->orderByRaw('COUNT(id) DESC')
                ->limit($limit);
            if (!$crossStore && $storeId) {
                $orderQuery->where('store_id', $storeId);
            }
            $recentIds = $orderQuery->pluck('customer_id')->toArray();

            $customers = collect();
            if (!empty($recentIds)) {
                $orderByIds  = implode(',', array_map('intval', $recentIds));
                $custQuery   = Customer::query()
                    ->whereIn('id', $recentIds)
                    ->orderByRaw("FIELD(id, {$orderByIds})")
                    ->with('belongStore:id,name');
                if (!$crossStore && $storeId) {
                    $custQuery->where('belong_store_id', $storeId);
                }
                $customers = $custQuery->get();
            }

            // 兜底：按 total_consume_times 降序
            if ($customers->isEmpty()) {
                $fallbackQuery = Customer::query()
                    ->where('total_consume_times', '>', 0)
                    ->orderBy('total_consume_times', 'DESC')
                    ->orderBy('last_visit_time', 'DESC')
                    ->limit($limit)
                    ->with('belongStore:id,name');
                if (!$crossStore && $storeId) {
                    $fallbackQuery->where('belong_store_id', $storeId);
                }
                $customers = $fallbackQuery->get();
            }

            $formatted = $customers->map(function ($item) {
                $label = trim(($item->real_name ?? '') . ' ' . ($item->phone ?? ''));
                return [
                    'label'      => $label ?: (string)$item->id,
                    'value'      => $item->id,
                    'store_id'   => $item->belong_store_id ?? '',
                    'store_name' => $item->belongStore?->name ?? '',
                ];
            })->values()->toArray();

            return Json::success('ok', $formatted);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }
}
