<?php
declare(strict_types=1);

/**
 * 操作日志异步消费者
 *
 * 从 Redis 队列 `operation_log` 消费操作日志数据，批量写入 sys_operate_log 表
 *
 * 由 webman/redis-queue 插件自动发现并启动（插件扫描 app/queue/redis/ 目录）
 * 进程数量由 vendor/webman/redis-queue/src/config/plugin/webman/redis-queue/process.php 中 count=8 决定
 *
 * 投递方：app/adminapi/listener/system/OperationLogListener.php
 * 通过 Webman\RedisQueue\Client::send('operation_log', $logData) 投递
 */

namespace app\queue\redis;

use app\dao\ops\logs\OperateLogDao;
use support\Container;
use Webman\RedisQueue\Consumer;
use support\Log;

class OperationLogConsumer implements Consumer
{
    /**
     * 队列名
     */
    public string $queue = 'operation_log';

    /**
     * 连接名（默认 default）
     */
    public string $connection = 'default';

    /**
     * 消费操作日志
     *
     * @param array $data 操作日志数据，字段对应 sys_operate_log 列
     */
    public function consume($data): void
    {
        try {
            /** @var OperateLogDao $dao */
            $dao = Container::make(OperateLogDao::class);
            $dao->save($data);
        } catch (\Throwable $e) {
            // 消费失败时记录日志，由 redis-queue 的 max_attempts 机制自动重试
            Log::error('[OperationLogConsumer] 消费失败: ' . $e->getMessage(), [
                'data' => $data,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            throw $e;
        }
    }
}
