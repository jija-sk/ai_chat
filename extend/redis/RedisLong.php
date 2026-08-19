<?php

namespace extend\redis;

use Webman\Redis\Client;

class RedisLong {
    // 静态变量，用于存储 Redis 客户端实例
    private static $instance = null;

    // Redis 配置，稍后可以根据需要调整
    private $redis;

    // 私有化构造函数，防止外部实例化
    private function __construct() {
        // 连接到 Redis 服务器，默认连接本地 Redis 服务器
        $url = 'redis://'.config('redis.default.host').':'.config('redis.default.port');
        $password = config('redis.default.password');
        $this->redis = new Client($url);
        // 可选：设置连接超时和认证
        $this->redis->connect_timeout = 10; // 设置连接超时为 10 秒

        // 可选：身份验证
        $this->redis->auth($password, function ($result) {
            if (!$result) {
                echo "Redis authentication failed.\n";
            }
        });
        $this->redis->select(config('redis.default.database'));
    }

    // 获取 Redis 实例的静态方法
    public static function getInstance() {
        // 如果实例不存在，则创建它
        if (self::$instance === null) {
            self::$instance = new self();
        }

        // 返回 Redis 实例
        return self::$instance;
    }

    // 获取 Redis 客户端实例
    public function getClient() {
        return $this->redis;
    }
}