<?php
/**
 * Redis 队列配置
 *
 * 覆盖 webman/redis-queue 插件默认配置，使用项目 .env 中的 Redis 连接参数
 * 确保队列复用与业务相同的 Redis 实例
 */

$host = env('REDIS_HOST', '127.0.0.1');
$port = env('REDIS_PORT', 6379);
$password = env('REDIS_PASSWORD', null);
$db = env('REDIS_DB', 0);

return [
    'default' => [
        'host'     => "redis://{$host}:{$port}",
        'options'  => [
            'auth'           => $password,
            'db'             => $db,
            'prefix'         => '',
            'max_attempts'   => 5,
            'retry_seconds'  => 5,
            'timeout'        => 2,
            'ping'           => 55,
        ],
        'pool' => [
            'max_connections'    => 5,
            'min_connections'    => 1,
            'wait_timeout'       => 3,
            'idle_timeout'       => 60,
            'heartbeat_interval' => 50,
        ],
    ],
];
