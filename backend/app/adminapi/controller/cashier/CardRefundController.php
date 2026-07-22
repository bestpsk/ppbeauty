<?php
declare(strict_types=1);

namespace app\adminapi\controller\cashier;

use app\adminapi\middleware\AccessTokenMiddleware;
use app\adminapi\middleware\OperationMiddleware;
use app\adminapi\middleware\PermissionMiddleware;
use app\dao\system\cashier\CashierOrderDao;
use app\service\admin\cashier\refund\CardRefundOrderService;
use core\foundation\exception\handler\AdminException;
use core\foundation\tool\Json;
use madong\swagger\annotation\response\SimpleResponse;
use madong\swagger\attribute\Permission;
use OpenApi\Attributes as OA;
use support\annotation\Middleware;
use support\Container;
use support\Request;

/**
 * 退单控制器（统一退卡/退项目/退产品）
 *
 * 提供退单核算、创建退款单、财务审核（通过/驳回）、历史订单查询接口
 * 退款单复用 biz_cashier_order 表（consume_type=refund），列表查询走 CashierOrderController
 */
#[Middleware(AccessTokenMiddleware::class, PermissionMiddleware::class, OperationMiddleware::class)]
final class CardRefundController
{
    public function __construct() {}

    /**
     * 获取服务实例(延迟解析,避免构造函数DI失败导致全局500)
     */
    private function getService(): CardRefundOrderService
    {
        return Container::make(CardRefundOrderService::class);
    }

    #[OA\Get(
        path: '/cashier/card-refund/cards',
        summary: '获取顾客可退卡列表(仅正常状态主卡)',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:card-refund:list')]
    #[SimpleResponse]
    public function cards(Request $request): \support\Response
    {
        try {
            $customerId = $request->input('customer_id', '');
            if (empty($customerId)) {
                throw new AdminException('顾客ID不能为空');
            }
            $list = $this->getService()->getCustomerRefundableCards((string)$customerId);
            return Json::success('ok', $list);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/card-refund/history-orders',
        summary: '查询顾客历史消费订单(退单数据源: 退卡/退项目/退产品)',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:card-refund:list')]
    #[SimpleResponse]
    public function historyOrders(Request $request): \support\Response
    {
        try {
            $customerId = $request->input('customer_id', '');
            $refundType = $request->input('refund_type', '');
            if (empty($customerId)) {
                throw new AdminException('顾客ID不能为空');
            }
            if (empty($refundType)) {
                throw new AdminException('退单类型不能为空');
            }
            $list = $this->getService()->getCustomerHistoryOrders((string)$customerId, (string)$refundType);
            return Json::success('ok', $list);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/card-refund/card-consume-history',
        summary: '查询卡历史消费记录(退卡核算辅助)',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:card-refund:list')]
    #[SimpleResponse]
    public function cardConsumeHistory(Request $request): \support\Response
    {
        try {
            $cardId = $request->input('card_id', '');
            if (empty($cardId)) {
                throw new AdminException('卡ID不能为空');
            }
            $list = $this->getService()->getCardConsumeHistory((string)$cardId);
            return Json::success('ok', $list);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Post(
        path: '/cashier/card-refund/calc-refund',
        summary: '批量核算退单金额(退卡+退项目+退产品混合)',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:card-refund:calc')]
    #[SimpleResponse]
    public function calcRefund(Request $request): \support\Response
    {
        try {
            $items = $request->input('items', []);
            if (empty($items) || !is_array($items)) {
                throw new AdminException('请选择要退的内容');
            }
            $result = $this->getService()->calcRefund($items);
            return Json::success('ok', $result);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Post(
        path: '/cashier/card-refund/calc',
        summary: '批量退卡核算预览(多卡)',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:card-refund:calc')]
    #[SimpleResponse]
    public function calc(Request $request): \support\Response
    {
        try {
            $cardIds = $request->input('card_ids', []);
            if (empty($cardIds) || !is_array($cardIds)) {
                throw new AdminException('请选择要退的卡');
            }
            $result = $this->getService()->calcMulti($cardIds);
            return Json::success('ok', $result);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Post(
        path: '/cashier/card-refund',
        summary: '创建退款单(退卡冻结卡,退项目/退产品不冻结,待财务审核)',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:card-refund:create')]
    #[SimpleResponse(example: '{"code":0,"msg":"退款单创建成功","data":{"order_id":"123","order_no":"ORD20260722001"}}')]
    public function store(Request $request): \support\Response
    {
        try {
            $data   = $request->all();
            $result = $this->getService()->create($data);

            return Json::success('退款单创建成功', [
                'order_id' => $result['order']->id,
                'order_no' => $result['order']->order_no,
            ]);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/cashier/card-refund/{id}',
        summary: '退款单详情',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:card-refund:read')]
    #[SimpleResponse]
    public function show(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }

            $dao = Container::make(CashierOrderDao::class);
            $order = $dao->get($id, ['*'], ['orderItem', 'performance']);
            if (empty($order)) {
                throw new AdminException('退款单不存在');
            }
            if ($order->consume_type !== 'refund') {
                throw new AdminException('该订单不是退款单');
            }

            return Json::success('ok', $order->toArray());
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/cashier/card-refund/{id}/audit',
        summary: '财务审核通过(执行退卡+生成负业绩单)',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:card-refund:audit')]
    #[SimpleResponse]
    public function audit(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $auditData = $request->all();
            $this->getService()->audit((string)$id, $auditData);
            return Json::success('审核通过，退卡已执行');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/cashier/card-refund/{id}/reject',
        summary: '财务审核驳回(解冻卡)',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:card-refund:audit')]
    #[SimpleResponse]
    public function reject(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            if (empty($id)) {
                throw new AdminException('参数错误');
            }
            $reason = $request->input('reason', '');
            if (empty($reason)) {
                throw new AdminException('请填写驳回原因');
            }
            $this->getService()->reject((string)$id, (string)$reason);
            return Json::success('已驳回，卡已解冻');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }
}
