<?php
declare(strict_types=1);

namespace app\adminapi\controller\member;

use app\adminapi\controller\Crud;
use app\adminapi\middleware\AccessTokenMiddleware;
use app\adminapi\middleware\OperationMiddleware;
use app\adminapi\middleware\PermissionMiddleware;
use app\service\admin\member\card\CardTransLogService;
use madong\swagger\annotation\response\PageResponse;
use madong\swagger\annotation\response\SimpleResponse;
use madong\swagger\attribute\Permission;
use OpenApi\Attributes as OA;
use support\annotation\Middleware;
use support\Request;

/**
 * 卡项交易流水控制器
 */
#[Middleware(AccessTokenMiddleware::class, PermissionMiddleware::class, OperationMiddleware::class)]
final class CardTransLogController extends Crud
{
    public function __construct(CardTransLogService $service)
    {
        $this->service = $service;
    }

    #[OA\Get(
        path: '/member/card-trans-log',
        summary: '交易流水列表',
        tags: ['卡项管理'],
    )]
    #[Permission(code: 'member:card-trans-log:list')]
    #[PageResponse]
    public function index(Request $request): \support\Response
    {
        return parent::index($request);
    }

    #[OA\Get(
        path: '/member/card-trans-log/{id}',
        summary: '交易流水详情',
        tags: ['卡项管理'],
    )]
    #[Permission(code: 'member:card-trans-log:read')]
    #[SimpleResponse]
    public function show(Request $request): \support\Response
    {
        return parent::show($request);
    }
}
