<?php
declare(strict_types=1);

namespace app\adminapi\controller\catalog;

use app\adminapi\controller\Crud;
use app\adminapi\middleware\AccessTokenMiddleware;
use app\adminapi\middleware\OperationMiddleware;
use app\adminapi\middleware\PermissionMiddleware;
use app\adminapi\validate\catalog\service\ServiceValidate;
use app\service\admin\catalog\service\ServiceService;
use core\foundation\exception\handler\AdminException;
use core\foundation\tool\Json;
use madong\swagger\annotation\response\PageResponse;
use madong\swagger\annotation\response\SimpleResponse;
use madong\swagger\attribute\Permission;
use OpenApi\Attributes as OA;
use support\annotation\Middleware;
use support\Request;

/**
 * 项目（服务）管理控制器
 *
 * 项目基础档案 CRUD，管"事"的服务项目（含耗时、归属部门、动态耗料成本）
 */
#[Middleware(AccessTokenMiddleware::class, PermissionMiddleware::class, OperationMiddleware::class)]
final class ServiceController extends Crud
{
    public function __construct(ServiceService $service, ServiceValidate $validate)
    {
        $this->service  = $service;
        $this->validate = $validate;
    }

    #[OA\Get(
        path: '/catalog/service',
        summary: '项目列表',
        tags: ['项目管理'],
    )]
    #[Permission(code: 'catalog:service:list')]
    #[PageResponse]
    public function index(Request $request): \support\Response
    {
        return parent::index($request);
    }

    #[OA\Post(
        path: '/catalog/service',
        summary: '新增项目',
        tags: ['项目管理'],
    )]
    #[Permission(code: 'catalog:service:create')]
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
            $model = $this->service->save($data);
            if (empty($model)) {
                throw new AdminException('插入失败');
            }
            $pk = $model->getPk();
            return Json::success('ok', [$pk => $model->getAttribute($pk)]);
        } catch (\Throwable $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/catalog/service/{id}',
        summary: '更新项目',
        tags: ['项目管理'],
    )]
    #[Permission(code: 'catalog:service:update')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function update(Request $request): \support\Response
    {
        return parent::update($request);
    }

    #[OA\Get(
        path: '/catalog/service/{id}',
        summary: '项目详情',
        tags: ['项目管理'],
    )]
    #[Permission(code: 'catalog:service:read')]
    #[SimpleResponse]
    public function show(Request $request): \support\Response
    {
        return parent::show($request);
    }

    #[OA\Delete(
        path: '/catalog/service/{id}',
        summary: '删除项目',
        tags: ['项目管理'],
    )]
    #[Permission(code: 'catalog:service:delete')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function destroy(Request $request): \support\Response
    {
        return parent::destroy($request);
    }

    /**
     * 重写 formatSelect：返回 standard_price 供前端自动填充单价
     */
    protected function formatSelect($items): \support\Response
    {
        $formatted = [];
        foreach ($items as $item) {
            $formatted[] = [
                'label' => $item->name ?? $item->id,
                'value' => $item->id,
                'standard_price' => $item->standard_price ?? 0,
            ];
        }
        return Json::success('ok', $formatted);
    }
}
