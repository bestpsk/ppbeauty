<?php
declare(strict_types=1);

namespace app\adminapi\controller\cashier;

use app\adminapi\middleware\AccessTokenMiddleware;
use app\adminapi\middleware\OperationMiddleware;
use app\adminapi\middleware\PermissionMiddleware;
use app\service\admin\cashier\open\OpenCardOrderService;
use core\foundation\tool\Json;
use madong\swagger\annotation\response\SimpleResponse;
use madong\swagger\attribute\Permission;
use OpenApi\Attributes as OA;
use support\annotation\Middleware;
use support\Container;
use support\Request;

/**
 * 开卡控制器
 *
 * 提供开卡下单(订单+开卡)和卡种选项查询接口
 */
#[Middleware(AccessTokenMiddleware::class, PermissionMiddleware::class, OperationMiddleware::class)]
final class OpenCardController
{
    public function __construct() {}

    /**
     * 获取服务实例(延迟解析,避免构造函数DI失败导致全局500)
     */
    private function getService(): OpenCardOrderService
    {
        return Container::make(OpenCardOrderService::class);
    }

    #[OA\Post(
        path: '/cashier/open-card',
        summary: '开卡下单(创建收银订单+开会员卡)',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:open-card:create')]
    #[SimpleResponse(example: '{"code":0,"msg":"开卡成功","data":{"order_id":"123","order_no":"ORD20260717001","cards":[{"id":"456","card_no":"CARD001"}]}}')]
    public function store(Request $request): \support\Response
    {
        try {
            $data   = $request->all();
            $result = $this->getService()->create($data);

            return Json::success('开卡成功', [
                'order_id' => $result['order']->id,
                'order_no' => $result['order']->order_no,
                'cards'    => array_map(function ($c) {
                    return ['id' => $c->id, 'card_no' => $c->card_no];
                }, $result['cards']),
            ]);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage() . ' [' . get_class($e) . ']');
        }
    }

    #[OA\Get(
        path: '/cashier/open-card/card-options',
        summary: '获取开卡可用卡种(含 items 关联)',
        tags: ['收银管理'],
    )]
    #[Permission(code: 'cashier:open-card:list')]
    #[SimpleResponse]
    public function cardOptions(): \support\Response
    {
        try {
            $list = $this->getService()->getCardOptions();
            return Json::success('ok', $list->toArray());
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage() . ' [' . get_class($e) . ']');
        }
    }
}
