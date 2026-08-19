<?php

namespace extend\redis;

class RedisSingleton {
    // 私有静态属性用于存储单例实例
    private static $instance = null;
    private $redis;
    private function __construct() {
        $config = config('redis.default');
        // 验证配置项的有效性
        if (!$config['host'] || !$config['port'] || !$config['password'] || !isset($config['database'])) {
            throw new \Exception('Redis configuration is invalid.');
        }
        $this->redis = new \Redis();
        try {
            $this->redis->connect($config['host'], intval($config['port']));
            if (!$this->redis->auth($config['password'])) {
                throw new \Exception('Failed to authenticate with Redis.');
            }
            $this->redis->select(intval($config['database']));
        } catch (\RedisException $e) {
            // 捕获Redis基类异常，作为兜底处理
            throw new \Exception("Error: An unexpected Redis exception occurred. " . $e->getMessage() );
        } finally {
            // 无论是否发生异常，这里都会执行的代码，如关闭连接（如果需要）
            if (isset($redis) && $redis instanceof \Redis) {
                $redis->close();
            }
        }
    }

    // 静态方法，提供获取单例实例的全局访问点
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    // 提供访问Redis连接对象的方法
    public function getRedis() {
        if($this->redis === null){
            self::__construct();
        }else{
            $this->checkAndReconnect();
        }
        return $this->redis;
    }
    private function checkAndReconnect(){
        try{
            $pass = $this->redis->ping();
        } catch(\Throwable $e){
            $pass = false;
        }
        if (!$pass) {
            $this->redis=null;
            self::__construct();
        }
    }

    // 可选：添加析构函数，在对象销毁时关闭Redis连接
    public function __destruct() {
        if ($this->redis) {
            $this->redis->close();
        }
    }
    private function __clone() {
    }
    // 配置验证辅助函数
//    private function validateConfig($config, $keys) {
//        foreach ($keys as $key) {
//            if (!isset($config[$key]) || empty($config[$key])) {
//                return false;
//            }
//        }
//        return true;
//    }
}