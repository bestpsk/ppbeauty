<?php
declare(strict_types=1);

namespace app\adminapi\controller\catalog;

use app\adminapi\controller\Crud;
use app\adminapi\middleware\AccessTokenMiddleware;
use app\adminapi\middleware\OperationMiddleware;
use app\adminapi\middleware\PermissionMiddleware;
use app\adminapi\validate\catalog\product\ProductValidate;
use app\service\admin\catalog\product\ProductService;
use core\foundation\exception\handler\AdminException;
use core\foundation\tool\Json;
use madong\swagger\annotation\response\PageResponse;
use madong\swagger\annotation\response\SimpleResponse;
use madong\swagger\attribute\Permission;
use OpenApi\Attributes as OA;
use support\annotation\Middleware;
use support\Request;

/**
 * 产品管理控制器
 *
 * 产品（实物耗材/零售商品）基础档案 CRUD
 */
#[Middleware(AccessTokenMiddleware::class, PermissionMiddleware::class, OperationMiddleware::class)]
final class ProductController extends Crud
{
    public function __construct(ProductService $service, ProductValidate $validate)
    {
        $this->service  = $service;
        $this->validate = $validate;
    }

    #[OA\Get(
        path: '/catalog/product',
        summary: '产品列表',
        tags: ['产品管理'],
    )]
    #[Permission(code: 'catalog:product:list')]
    #[PageResponse]
    public function index(Request $request): \support\Response
    {
        return parent::index($request);
    }

    #[OA\Post(
        path: '/catalog/product',
        summary: '新增产品',
        tags: ['产品管理'],
    )]
    #[Permission(code: 'catalog:product:create')]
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
        path: '/catalog/product/{id}',
        summary: '更新产品',
        tags: ['产品管理'],
    )]
    #[Permission(code: 'catalog:product:update')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function update(Request $request): \support\Response
    {
        return parent::update($request);
    }

    #[OA\Get(
        path: '/catalog/product/{id}',
        summary: '产品详情',
        tags: ['产品管理'],
    )]
    #[Permission(code: 'catalog:product:read')]
    #[SimpleResponse]
    public function show(Request $request): \support\Response
    {
        return parent::show($request);
    }

    #[OA\Delete(
        path: '/catalog/product/{id}',
        summary: '删除产品',
        tags: ['产品管理'],
    )]
    #[Permission(code: 'catalog:product:delete')]
    #[SimpleResponse(example: '{"code":0,"msg":"ok","data":null}')]
    public function destroy(Request $request): \support\Response
    {
        return parent::destroy($request);
    }

    /**
     * 重写 formatSelect：返回 sale_price 供前端自动填充单价
     */
    protected function formatSelect($items): \support\Response
    {
        $formatted = [];
        foreach ($items as $item) {
            $formatted[] = [
                'label' => $item->name ?? $item->id,
                'value' => $item->id,
                'sale_price' => $item->sale_price ?? 0,
            ];
        }
        return Json::success('ok', $formatted);
    }
}
