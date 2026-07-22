<?php
declare(strict_types=1);

namespace app\adminapi\controller\cashier;

use app\adminapi\controller\Crud;
use app\adminapi\middleware\AccessTokenMiddleware;
use app\adminapi\middleware\OperationMiddleware;
use app\adminapi\middleware\PermissionMiddleware;
use app\adminapi\validate\cashier\cashier\CashierOrderValidate;
use app\adminapi\validate\cashier\cashier\CashierPendingOrderValidate;
use app\adminapi\validate\cashier\cashier\CashierServiceRecordValidate;
use app\service\admin\cashier\cashier\CashierOrderService;
use app\service\admin\cashier\consume\CardConsumeOrderService;
use app\service\admin\cashier\recharge\RechargeOrderService;
use app\service\admin\cashier\recharge\RechargeSwipeOrderService;
use app\service\admin\cashier\upgrade\CardUpgradeOrderService;
use core\foundation\exception\handler\AdminException;
use core\foundation\tool\Json;
use madong\swagger\annotation\response\PageResponse;
use madong\swagger\annotation\response\SimpleResponse;
use madong\swagger\attribute\Permission;
use OpenApi\Attributes as OA;
use support\annotation\Middleware;
use support\Request;

/**
 * 收银订单控制器
 */
#[Middleware(AccessTokenMiddleware::class, PermissionMiddleware::class, OperationMiddleware::class)]
final class CashierOrderController extends Crud
{
    protected CardConsumeOrderService  $cardConsumeService;
    protected RechargeOrderService     $rechargeService;
    protected RechargeSwipeOrderService $rechargeSwipeService;
    protected CardUpgradeOrderService  $cardUpgradeService;

    public function __construct(
        CashierOrderService      $service,
        CashierOrderValidate     $validate,
        CardConsumeOrderService  $cardConsumeService,
        RechargeOrderService     $rechargeService,
        RechargeSwipeOrderService $rechargeSwipeService,
        CardUpgradeOrderService  $cardUpgradeService
    ) {
        $this->service             = $service;
        $this->validate            = $validate;
        $this->cardConsumeService  = $cardConsumeService;
        $this->rechargeService     = $rechargeService;
        $this->rechargeSwipeService = $rechargeSwipeService;
        $this->cardUpgradeService  = $cardUpgradeService;
    }

    #[OA\Get(
        path: '/cashier/order',
        summary: '收银订单列表',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:list')]
    #[PageResponse]
    public function index(Request $request): \support\Response
    {
        return parent::index($request);
    }

    #[OA\Post(
        path: '/cashier/order',
        summary: '创建收银订单',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:create')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":{"id":"123"}}')]
    public function store(Request $request): \support\Response
    {
        try {
            $data = $request->all();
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

    #[OA\Get(
        path: '/cashier/order/pending-list',
        summary: '挂单列表（store_id 为空时按租户隔离返回全部）',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:list')]
    #[SimpleResponse]
    public function pendingList(Request $request): \support\Response
    {
        try {
            $storeId = $request->input('store_id', '');
            $list = $this->service->getPendingList($storeId !== '' ? (string)$storeId : null);
            return Json::success('ok', $list);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/order/pending-by-customer/{customerId}',
        summary: '按顾客查询挂单',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:list')]
    #[SimpleResponse]
    public function pendingByCustomer(Request $request): \support\Response
    {
        try {
            $customerId = $request->route->param('customerId');
            if (empty($customerId)) {
                throw new AdminException('参数错误');
            }
            $list = $this->service->getPendingByCustomer((string)$customerId);
            return Json::success('ok', $list);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Post(
        path: '/cashier/order/pending',
        summary: '保存挂单',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:create')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":{"id":"123"}}')]
    public function savePending(Request $request): \support\Response
    {
        try {
            $data            = $request->all();
            $pendingValidate = new CashierPendingOrderValidate();
            if (!$pendingValidate->scene('store')->check($data)) {
                throw new \Exception($pendingValidate->getError());
            }
            $model = $this->service->savePendingOrder($data);
            if (empty($model)) {
                throw new AdminException('保存挂单失败');
            }
            $pk = $model->getPk();
            return Json::success('ok', [$pk => $model->getAttribute($pk)]);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/order/pending/{id}',
        summary: '获取挂单详情',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:read')]
    #[SimpleResponse]
    public function getPending(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $model = $this->service->getPendingOrder((string)$id);
            if (empty($model)) {
                throw new AdminException('挂单不存在');
            }
            return Json::success('ok', $model->toArray());
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Delete(
        path: '/cashier/order/pending/{id}',
        summary: '删除挂单',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:delete')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function deletePending(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $this->service->deletePendingOrder((string)$id);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    // ==================== 服务记录 ====================

    #[OA\Get(
        path: '/cashier/order/service-record',
        summary: '服务记录列表（支持按进度/门店/部门/顾客筛选）',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:service-record:list')]
    #[SimpleResponse]
    public function serviceRecordList(Request $request): \support\Response
    {
        try {
            $filters = [
                'store_id'         => $request->input('store_id', ''),
                'department_id'    => $request->input('department_id', ''),
                'customer_id'      => $request->input('customer_id', ''),
                'service_progress' => $request->input('service_progress', ''),
            ];
            $list = $this->service->getServiceRecordList($filters);
            return Json::success('ok', $list);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Post(
        path: '/cashier/order/service-record',
        summary: '创建服务记录（选顾客开 Tab 时调用）',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:service-record:create')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":{"id":"123"}}')]
    public function serviceRecordCreate(Request $request): \support\Response
    {
        try {
            $data = $request->all();
            $validate = new CashierServiceRecordValidate();
            if (!$validate->scene('store')->check($data)) {
                throw new \Exception($validate->getError());
            }
            $model = $this->service->createServiceRecord($data);
            if (empty($model)) {
                throw new AdminException('创建服务记录失败');
            }
            $pk = $model->getPk();
            return Json::success('ok', [$pk => $model->getAttribute($pk)]);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/cashier/order/service-record/{id}',
        summary: '更新服务记录',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:service-record:update')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function serviceRecordUpdate(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $data = $request->all();
            $validate = new CashierServiceRecordValidate();
            if (!$validate->scene('update')->check($data)) {
                throw new \Exception($validate->getError());
            }
            $this->service->updateServiceRecord((string)$id, $data);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/cashier/order/service-record/{id}/checkin',
        summary: '服务记录签到',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:service-record:checkin')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function serviceRecordCheckin(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $this->service->checkin((string)$id);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/cashier/order/service-record/{id}/progress',
        summary: '更新服务进度',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:service-record:progress')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function serviceRecordProgress(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $progress = $request->input('service_progress', '');
            if (empty($progress)) {
                throw new AdminException('服务进度不能为空');
            }
            $this->service->updateServiceProgress((string)$id, (string)$progress);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Delete(
        path: '/cashier/order/service-record/{id}',
        summary: '删除服务记录',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:service-record:delete')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function serviceRecordDelete(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $this->service->deleteServiceRecord((string)$id);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/cashier/order/audit/{id}',
        summary: '审核订单',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:audit')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function audit(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $this->service->auditOrder((string)$id);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/cashier/order/unaudit/{id}',
        summary: '反审核订单',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:audit')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function unaudit(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $this->service->unauditOrder((string)$id);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/cashier/order/cancel/{id}',
        summary: '取消订单',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:cancel')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function cancel(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $this->service->cancelOrder((string)$id);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    // ==================== 卡项消耗 ====================

    #[OA\Post(
        path: '/cashier/order/card-consume',
        summary: '卡项消耗下单（事务性：创建订单+扣减会员卡）',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:card-consume')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":{"order_id":"123"}}')]
    public function cardConsumeStore(Request $request): \support\Response
    {
        try {
            $data = $request->all();
            $result = $this->cardConsumeService->create($data);
            $order = $result['order'];
            return Json::success('ok', [
                'order_id' => $order->id,
                'order_no' => $order->order_no ?? '',
            ]);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/cashier/order/card-consume/{id}',
        summary: '卡项消耗改单（先回滚旧扣减再重新扣减）',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:card-consume')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function cardConsumeUpdate(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $data = $request->all();
            $this->cardConsumeService->update((string)$id, $data);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/order/customer-cards/{customerId}',
        summary: '获取顾客可用会员卡（含服务项/产品项/部门权限）',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:card-consume')]
    #[SimpleResponse]
    public function customerCards(Request $request): \support\Response
    {
        try {
            $customerId = $request->route->param('customerId');
            if (empty($customerId)) {
                throw new AdminException('参数错误');
            }
            $list = $this->cardConsumeService->getCustomerCards((string)$customerId);
            return Json::success('ok', $list);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    // ==================== 充值划卡 ====================

    #[OA\Post(
        path: '/cashier/order/recharge',
        summary: '充值划卡下单（事务性：创建订单+为顾客充值卡续充）',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:recharge')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":{"order_id":"123","order_no":"ORD..."}}')]
    public function rechargeStore(Request $request): \support\Response
    {
        try {
            $data = $request->all();
            $result = $this->rechargeService->create($data);
            $order = $result['order'];
            return Json::success('ok', [
                'order_id' => $order->id,
                'order_no' => $order->order_no ?? '',
            ]);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/cashier/order/recharge/{id}',
        summary: '充值划卡改单（先回滚旧充值再重新充值）',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:recharge')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function rechargeUpdate(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $data = $request->all();
            $this->rechargeService->update((string)$id, $data);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/order/customer-recharge-cards/{customerId}',
        summary: '获取顾客可充值的充值卡列表（仅充值卡类型）',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:recharge')]
    #[SimpleResponse]
    public function customerRechargeCards(Request $request): \support\Response
    {
        try {
            $customerId = $request->route->param('customerId');
            if (empty($customerId)) {
                throw new AdminException('参数错误');
            }
            $list = $this->rechargeService->getCustomerRechargeCards((string)$customerId);
            return Json::success('ok', $list);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    // ==================== 划卡消费（充值卡余额购买新卡） ====================

    #[OA\Post(
        path: '/cashier/order/recharge-swipe',
        summary: '划卡下单（事务性：创建订单+开新卡+从充值卡余额扣款）',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:recharge-swipe')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":{"order_id":"123","order_no":"ORD..."}}')]
    public function rechargeSwipeStore(Request $request): \support\Response
    {
        try {
            $data = $request->all();
            if (empty($data['customer_id'])) {
                throw new AdminException('请选择顾客');
            }
            if (empty($data['items'])) {
                throw new AdminException('请选择要购买的卡');
            }
            if (empty($data['payment_recharge_cards'])) {
                throw new AdminException('请选择支付用的充值卡');
            }
            $result = $this->rechargeSwipeService->create($data);
            $order  = $result['order'];
            return Json::success('ok', [
                'order_id' => $order->id,
                'order_no' => $order->order_no ?? '',
            ]);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/order/recharge-swipe/card-options',
        summary: '划卡可购买的卡种列表（仅疗程/套餐/时效卡）',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:recharge-swipe')]
    #[SimpleResponse]
    public function rechargeSwipeCardOptions(Request $request): \support\Response
    {
        try {
            $list = $this->rechargeSwipeService->getCardOptions();
            return Json::success('ok', $list->toArray());
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/order/recharge-swipe/customer-cards/{customerId}',
        summary: '获取顾客可用支付充值卡列表（仅充值卡类型，用于划卡支付）',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:recharge-swipe')]
    #[SimpleResponse]
    public function rechargeSwipeCustomerCards(Request $request): \support\Response
    {
        try {
            $customerId = $request->route->param('customerId');
            if (empty($customerId)) {
                throw new AdminException('参数错误');
            }
            $list = $this->rechargeSwipeService->getCustomerRechargeCards((string)$customerId);
            return Json::success('ok', $list);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    // ==================== 转卡升级 ====================

    #[OA\Post(
        path: '/cashier/order/card-upgrade/calc',
        summary: '批量折算预览（选卡后实时计算旧卡剩余价值）',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:card-upgrade')]
    #[SimpleResponse]
    public function cardUpgradeCalc(Request $request): \support\Response
    {
        try {
            $cardIds = $request->input('card_ids', []);
            if (!is_array($cardIds)) {
                $cardIds = [];
            }
            $result = $this->cardUpgradeService->calcUpgrade($cardIds);
            return Json::success('ok', $result);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Post(
        path: '/cashier/order/card-upgrade',
        summary: '转卡升级下单（事务性：创建订单+开新卡+作废旧卡）',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:card-upgrade')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":{"order_id":"123","order_no":"ORD...","new_card_id":"456"}}')]
    public function cardUpgradeStore(Request $request): \support\Response
    {
        try {
            $data = $request->all();
            if (empty($data['customer_id'])) {
                throw new AdminException('请选择顾客');
            }
            if (empty($data['items'])) {
                throw new AdminException('请选择要购买的新卡');
            }
            if (empty($data['old_cards'])) {
                throw new AdminException('请选择要转卡的旧卡');
            }
            $result  = $this->cardUpgradeService->create($data);
            $order   = $result['order'];
            $newCard = $result['new_card'];
            return Json::success('ok', [
                'order_id'    => $order->id,
                'order_no'    => $order->order_no ?? '',
                'new_card_id' => $newCard->id,
            ]);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/order/card-upgrade/card-options',
        summary: '转卡升级可购新卡种列表（4 类卡种全支持）',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:card-upgrade')]
    #[SimpleResponse]
    public function cardUpgradeCardOptions(Request $request): \support\Response
    {
        try {
            $list = $this->cardUpgradeService->getCardOptions();
            return Json::success('ok', $list->toArray());
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/order/card-upgrade/old-cards/{customerId}',
        summary: '获取顾客可转旧卡列表（status=2 的主卡，含服务项/产品项/部门权限）',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:card-upgrade')]
    #[SimpleResponse]
    public function cardUpgradeOldCards(Request $request): \support\Response
    {
        try {
            $customerId = $request->route->param('customerId');
            if (empty($customerId)) {
                throw new AdminException('参数错误');
            }
            $list = $this->cardUpgradeService->getCustomerOldCards((string)$customerId);
            return Json::success('ok', $list);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/order/{id}',
        summary: '收银订单详情',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:read')]
    #[SimpleResponse]
    public function show(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $model = $this->service->getDetail((string)$id);
            if (empty($model)) {
                throw new AdminException('数据不存在');
            }
            return Json::success('ok', $model->toArray());
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/cashier/order/{id}',
        summary: '更新收银订单',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:update')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function update(Request $request): \support\Response
    {
        try {
            $id   = $request->route->param('id');
            $data = $request->all();
            if (isset($this->validate) && $this->validate) {
                if (!$this->validate->scene('update')->check($data)) {
                    throw new \Exception($this->validate->getError());
                }
            }
            if (empty($id)) {
                $model      = $this->service->getModel();
                $primaryKey = $model->getKeyName();
                if (!array_key_exists($primaryKey, $data)) {
                    throw new \Exception('参数异常缺少参数:' . $primaryKey);
                }
                $id = $data[$primaryKey];
            }
            $this->service->update($id, $data);
            return Json::success('ok');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Delete(
        path: '/cashier/order/{id}',
        summary: '删除收银订单',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:order:delete')]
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
}
