<?php
declare(strict_types=1);

namespace app\adminapi\controller\member;

use app\adminapi\controller\Crud;
use app\adminapi\middleware\AccessTokenMiddleware;
use app\adminapi\middleware\OperationMiddleware;
use app\adminapi\middleware\PermissionMiddleware;
use app\adminapi\validate\member\card\CustomerCardValidate;
use app\service\admin\member\card\CustomerCardService;
use core\foundation\exception\handler\AdminException;
use core\foundation\tool\Json;
use madong\swagger\annotation\response\PageResponse;
use madong\swagger\annotation\response\SimpleResponse;
use madong\swagger\attribute\Permission;
use OpenApi\Attributes as OA;
use support\annotation\Middleware;
use support\Request;

/**
 * 顾客持卡控制器
 */
#[Middleware(AccessTokenMiddleware::class, PermissionMiddleware::class, OperationMiddleware::class)]
final class CustomerCardController extends Crud
{
    public function __construct(CustomerCardService $service, CustomerCardValidate $validate)
    {
        $this->service  = $service;
        $this->validate = $validate;
    }

    #[OA\Get(
        path: '/member/customer-card',
        summary: '顾客持卡列表',
        tags: ['卡项管理'],
    )]
    #[Permission(code: 'member:customer-card:list')]
    #[PageResponse]
    public function index(Request $request): \support\Response
    {
        try {
            [$where, $format, $limit, $field, $order, $page] = $this->selectInput($request);
            $methods         = [
                'select'     => 'formatSelect',
                'tree'       => 'formatTree',
                'table_tree' => 'formatTableTree',
                'normal'     => 'formatNormal',
            ];
            $format_function = $methods[$format] ?? 'formatNormal';
            $total           = $this->service->getCount($where);
            // 预加载 definition 关联，避免 def_name 访问时 N+1 查询
            $list            = $this->service->selectList($where, $field, $page, $limit, $order, ['definition'], false);
            return call_user_func([$this, $format_function], $list, $total);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Post(
        path: '/member/customer-card',
        summary: '开卡',
        tags: ['卡项管理'],
    )]
    #[Permission(code: 'member:customer-card:create')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":{"id":"123"}}')]
    public function store(Request $request): \support\Response
    {
        try {
            $data = $this->insertInput($request);
            if (isset($this->validate) && $this->validate) {
                if (!$this->validate->scene('store')->check($data)) {
                    throw new \Exception($this->validate->getError());
                }
            }
            $model = $this->service->openCard($data);
            if (empty($model)) {
                throw new AdminException('开卡失败');
            }
            $pk = $model->getPk();
            return Json::success('ok', [$pk => $model->getAttribute($pk)]);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/member/customer-card/balance/{customerId}',
        summary: '顾客卡余列表（按卡类型分组）',
        tags: ['卡项管理'],
    )]
    #[Permission(code: 'member:customer-card:list')]
    #[SimpleResponse]
    public function balance(Request $request): \support\Response
    {
        try {
            $customerId = $request->route->param('customerId');
            if (empty($customerId)) {
                throw new AdminException('参数错误');
            }
            $data = $this->service->getCardBalanceList($customerId);
            return Json::success('ok', $data);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/member/customer-card/{id}',
        summary: '持卡详情',
        tags: ['卡项管理'],
    )]
    #[Permission(code: 'member:customer-card:read')]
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

    #[OA\Post(
        path: '/member/customer-card/{id}/recharge',
        summary: '充值',
        tags: ['卡项管理'],
    )]
    #[Permission(code: 'member:customer-card:recharge')]
    #[SimpleResponse]
    public function recharge(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            $data = $request->post();
            $data['id'] = $id;
            if (isset($this->validate) && $this->validate) {
                if (!$this->validate->scene('recharge')->check($data)) {
                    throw new \Exception($this->validate->getError());
                }
            }
            $this->service->recharge($id, $data);
            return Json::success('充值成功');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/member/customer-card/{id}/freeze',
        summary: '冻结卡',
        tags: ['卡项管理'],
    )]
    #[Permission(code: 'member:customer-card:freeze')]
    #[SimpleResponse]
    public function freeze(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            $reason = $request->input('reason', '');
            $this->service->freeze($id, $reason);
            return Json::success('冻结成功');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/member/customer-card/{id}/unfreeze',
        summary: '解冻卡',
        tags: ['卡项管理'],
    )]
    #[Permission(code: 'member:customer-card:unfreeze')]
    #[SimpleResponse]
    public function unfreeze(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            $this->service->unfreeze($id);
            return Json::success('解冻成功');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Post(
        path: '/member/customer-card/{id}/refund-calc',
        summary: '退卡核算(预览)',
        tags: ['卡项管理'],
    )]
    #[Permission(code: 'member:customer-card:refund')]
    #[SimpleResponse]
    public function refundCalc(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            $result = $this->service->refundCalc($id);
            return Json::success('ok', $result);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Post(
        path: '/member/customer-card/{id}/refund',
        summary: '执行退卡',
        tags: ['卡项管理'],
    )]
    #[Permission(code: 'member:customer-card:refund')]
    #[SimpleResponse]
    public function refund(Request $request): \support\Response
    {
        try {
            $id = $request->route->param('id');
            $reason = $request->input('reason', '');
            $this->service->executeRefund($id, $reason);
            return Json::success('退卡成功');
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }
}
