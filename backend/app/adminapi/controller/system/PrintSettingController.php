<?php
declare(strict_types=1);

namespace app\adminapi\controller\system;

use app\adminapi\controller\Base;
use app\adminapi\middleware\AccessTokenMiddleware;
use app\adminapi\middleware\OperationMiddleware;
use app\adminapi\middleware\PermissionMiddleware;
use app\service\admin\system\print\PrintSettingService;
use core\business\tenant\context\TenantContext;
use core\foundation\tool\Json;
use madong\swagger\annotation\response\SimpleResponse;
use madong\swagger\attribute\Permission;
use OpenApi\Attributes as OA;
use support\annotation\Middleware;
use support\Request;

/**
 * 小票打印设置控制器
 */
#[Middleware(AccessTokenMiddleware::class, PermissionMiddleware::class, OperationMiddleware::class)]
class PrintSettingController extends Base
{
    public function __construct(PrintSettingService $service)
    {
        $this->service = $service;
    }

    /**
     * 从请求中获取 storeId 和 tenantId
     */
    private function getContext(Request $request): array
    {
        $storeId = (int)$request->header('X-Store-Id', 0);
        $tenantId = (int)TenantContext::getTenantId();
        return [$storeId, $tenantId];
    }

    #[OA\Get(
        path: '/system/print-setting/type/{consumeType}',
        summary: '获取指定消费场景的打印设置',
        tags: ['打印设置'],
    )]
    #[OA\Parameter(
        name: 'consumeType',
        description: '消费场景:cash/open_card/recharge/card_consume/repay',
        in: 'path',
        required: true,
        schema: new OA\Schema(type: 'string'),
    )]
    #[Permission(code: 'system:print-setting:read')]
    #[SimpleResponse(schema: [], example: [])]
    public function getByType(Request $request, string $consumeType): \support\Response
    {
        try {
            [$storeId, $tenantId] = $this->getContext($request);
            $result = $this->service->getByConsumeType($consumeType, $storeId, $tenantId);
            return Json::success('操作成功', $result);
        } catch (\Exception $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Put(
        path: '/system/print-setting/type/{consumeType}',
        summary: '更新指定消费场景的打印设置',
        tags: ['打印设置'],
    )]
    #[OA\Parameter(
        name: 'consumeType',
        description: '消费场景:cash/open_card/recharge/card_consume/repay',
        in: 'path',
        required: true,
        schema: new OA\Schema(type: 'string'),
    )]
    #[Permission(code: 'system:print-setting:update')]
    #[SimpleResponse(schema: [], example: [])]
    public function updateByType(Request $request, string $consumeType): \support\Response
    {
        try {
            $settings = $request->post('settings', []);
            $welcomeMsg = $request->post('welcome_msg_content', null);

            if (!is_array($settings)) {
                return Json::fail('参数错误: settings 必须是对象');
            }

            [$storeId, $tenantId] = $this->getContext($request);
            $this->service->updateSettings($consumeType, $settings, $welcomeMsg, $storeId, $tenantId);
            return Json::success('保存成功');
        } catch (\Exception $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Post(
        path: '/system/print-setting/init',
        summary: '初始化默认打印设置',
        tags: ['打印设置'],
    )]
    #[Permission(code: 'system:print-setting:update')]
    #[SimpleResponse(schema: [], example: [])]
    public function init(Request $request): \support\Response
    {
        try {
            $consumeType = $request->post('consume_type');
            [$storeId, $tenantId] = $this->getContext($request);

            if (!empty($consumeType)) {
                $this->service->initSettings($storeId, $tenantId, $consumeType);
            } else {
                foreach (array_keys(\app\model\system\print\PrintSetting::CONSUME_TYPES) as $type) {
                    $this->service->initSettings($storeId, $tenantId, $type);
                }
            }

            return Json::success('初始化成功');
        } catch (\Exception $e) {
            return Json::fail($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/system/print-setting/enabled-keys',
        summary: '获取已启用的打印字段（供收银面板调用）',
        tags: ['打印设置'],
    )]
    #[OA\Parameter(
        name: 'consume_type',
        description: '消费场景',
        in: 'query',
        required: true,
        schema: new OA\Schema(type: 'string'),
    )]
    #[Permission(code: 'system:print-setting:read')]
    #[SimpleResponse(schema: [], example: [])]
    public function getEnabledKeys(Request $request): \support\Response
    {
        try {
            $consumeType = $request->input('consume_type', '');
            if (empty($consumeType)) {
                return Json::fail('consume_type 不能为空');
            }

            [$storeId, $tenantId] = $this->getContext($request);
            $result = $this->service->getEnabledKeys($consumeType, $storeId, $tenantId);
            return Json::success('操作成功', $result);
        } catch (\Exception $e) {
            return Json::fail($e->getMessage());
        }
    }
}
