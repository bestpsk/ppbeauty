<?php
declare(strict_types=1);

/**
 *+------------------
 * madong
 *+------------------
 * Copyright (c) https://gitee.com/motion-code.com  All rights reserved.
 *+------------------
 * Author: Mr. April (405784684@qq.com)
 *+------------------
 * Official Website: http://www.madong.tech
 */
namespace app\adminapi\listener\system;

use app\adminapi\event\system\OperationLogEvent;
use core\foundation\base\BaseListener;
use support\Log;
use Webman\RedisQueue\Client as RedisQueueClient;

/**
 * 操作日志监听器
 *
 * 将操作日志数据投递到 Redis 队列 `operation_log`，
 * 由 app\queue\redis\OperationLogConsumer 异步消费写入数据库
 *
 * 这样 HTTP 响应不再被同步 INSERT 阻塞，每次 API 请求可减少 5-50ms
 */
class OperationLogListener extends BaseListener
{
    protected function process($event): void
    {
        $this->dispatchToQueue($event);
    }

    /**
     * 投递操作日志到 Redis 队列
     */
    private function dispatchToQueue(OperationLogEvent $event): void
    {
        $data = [
            'name'           => $event->name,
            'app'            => $event->app,
            'ip'             => $event->ip,
            'ip_location'    => $event->ipLocation,
            'browser'        => $event->browser,
            'os'             => $event->os,
            'url'            => $event->url,
            'class_name'     => $event->className,
            'action'         => $event->action,
            'method'         => $event->method,
            'param'          => $event->param,
            'result'         => is_array($event->result) ? json_encode($event->result, JSON_UNESCAPED_UNICODE) : $event->result,
            'user_name'      => $event->userName,
            'user_id'        => $event->userId,
        ];

        try {
            // 异步投递，立即返回；由后台 worker 进程消费写入 DB
            RedisQueueClient::send('operation_log', $data);
        } catch (\Throwable $e) {
            // 队列不可用时降级为同步写，避免操作日志丢失
            try {
                $dao = \support\Container::make(\app\dao\ops\logs\OperateLogDao::class);
                $dao->save($data);
            } catch (\Throwable $e2) {
                Log::error('[OperationLogListener] 投递队列失败且降级同步写入也失败: ' . $e2->getMessage());
            }
        }
    }
}
