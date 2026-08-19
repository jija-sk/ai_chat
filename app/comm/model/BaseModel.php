<?php

namespace app\comm\model;

use extend\redis\RedisSingleton;
use Illuminate\Database\Eloquent\SoftDeletes;
use support\Db;
use support\Log;
use support\Model;
use Exception;
use Workbunny\WebmanSharedCache\Cache;

class BaseModel extends Model {
    const TABLE_FIELD_CACHE_KEY = 'table:field:%s';
    const CREATED_AT = 'created_at';
    const UPDATED_AT = 'updated_at';
    protected $dateFormat = 'U';
    protected static $cache_key_info;

    /**   ========================以下为redis缓存  方法========================  **/

    public static function getRedisCacheInfo(int $id, array $table_fields = ['*']) :array{
        //过滤$table_fields中的非数据库字段
        $table_fields_and_type = self::fetchTableField();
        $valid_fields = ($table_fields === ['*']) ? array_keys($table_fields_and_type) : array_intersect($table_fields, array_keys($table_fields_and_type));
        // 如果没有有效字段，直接返回空数组
        if (empty($valid_fields)) {
            return [];
        }
        $redis = RedisSingleton::getInstance()->getRedis();
        $redis->select(1);
        $instance = new static();
        $cache_key = sprintf($instance::$cache_key_info, $id);
        if (!$redis->exists($cache_key)) {//不存在则删除
            $set_redis_result = self::setRedisCacheInfo($id);
            if($set_redis_result === false){
                return [];
            }
        }

        $info = $redis->hMget($cache_key, $valid_fields);
        if (empty($info)) {
            return [];
        }
        //转换为对应类型
        foreach ($info as $k => $v) {
            switch ($table_fields_and_type[$k]) {
                case 'tinyint':
                case 'int':
                case 'bigint':
                    $info[$k] = intval($v);
                    break;
                case 'float':
                case 'decimal':
                    $info[$k] = floatval($v);
                    break;
                case 'varchar':
                case 'text':
                    $info[$k] = strval($v);
                    break;
                default:
                    $info[$k] = $k;
            }
        }
        return $info;
    }

    public static function setRedisCacheInfo(int $id): bool {
        //获取mysql 数据
        $info = self::fetchInfo($id);
        if (false === $info) {
            return false;//获取 mysql数据失败
        }
        if (empty($info)) {
            return false;
        }

        $instance = new static();
        $cache_key = sprintf($instance::$cache_key_info, $id);
        $redis = RedisSingleton::getInstance()->getRedis();
        $redis->select(1);
        if ($redis->exists($cache_key)) {//存在则删除
            $redis->del($cache_key);
        }
        //生成缓存
        $set_result = $redis->hMset($cache_key, $info);
        if (!$set_result) {
            return false;
        }
        $redis->expire($cache_key,600);
        return true;
    }

    /**
     * 清除redis缓存
     */
    public static function delRedisCacheInfo(int $id): bool {
        $instance = new static();
        $cache_key = sprintf($instance::$cache_key_info, $id);
        $redis = RedisSingleton::getInstance()->getRedis();
        $redis->select(1);
        if ($redis->exists($cache_key)) {
            $redis->del($cache_key);
        }
        return true;
    }

    /**   ========================以上为redis缓存  方法========================  **/


    /**   ========================以下为apcu  方法========================  **/
    /**
     * @desc:获取 apcu 缓存
     * @param int $id
     * @param array $table_fields
     * @return false|array
     */
    public static function getApcuInfo(int $id, array $table_fields = ['*']): false|array {
        //过滤$table_fields中的非数据库字段
        $table_fields_and_type = self::fetchTableField();
        $valid_fields = ($table_fields === ['*']) ? array_keys($table_fields_and_type) : array_intersect($table_fields, array_keys($table_fields_and_type));
        // 如果没有有效字段，直接返回空数组
        if (empty($valid_fields)) {
            return [];
        }

        $instance = new static();
        $cache_key = sprintf($instance::$cache_key_info, $id);
        // 如果 缓存 key 未定义，返回 false
        if (empty($cache_key)) {
            return false;
        }
        //1判断 apcu key 不存在则生成
        if (empty(Cache::Exists($cache_key))) {
            self::setApcuInfo($id);
        }else{
            foreach ($valid_fields as $k) {
                if($k != 'deleted_at'){
                    $is_hexists = Cache::HExists($cache_key, $k);
                    if(is_array($is_hexists)&&empty($is_hexists)){//值为 空数据
                        self::setApcuInfo($id);
                        break;
                    }
                }
            }
        }
        //获取缓存
        $values = array_map(fn($field) => Cache::HGet($cache_key, $field), $valid_fields);
        $data = array_combine($valid_fields, $values);

        return array_filter($data) ? $data : [];
    }

    /**
     * @desc : 设置 apcu 缓存
     * @param int $id
     * @return bool
     */
    protected static function setApcuInfo(int $id): bool {
        //获取mysql 数据
        $info = self::fetchInfo($id);
        if (false === $info) {
            return false;//获取 mysql数据失败
        }
        if (empty($info)) {
            return false;
        }
        $instance = new static();
        $cache_key = sprintf($instance::$cache_key_info, $id);
        if (Cache::Exists($cache_key)) {
            Cache::Del($cache_key);
        }
        //设置数据到缓存
        foreach ($info as $key => $value) {
            Cache::HSet($cache_key, $key, $value,60);
        }
        return true;
    }

    /**
     * @desc : 清理 apcu 缓存
     * @param int $id
     * @return bool
     */
    protected static function delApcuInfo(int $id): bool {
        $instance = new static();
        $cache_key = sprintf($instance::$cache_key_info, $id);
        if (Cache::Exists($cache_key)) {
            Cache::Del($cache_key);
        }
        return true;
    }
    /**   ========================以上为apcu 方法========================  **/

    /**
     * @desc :根据主键查最新一条数据
     * @param int $id 主键
     * @return array|void
     */
    protected static function fetchInfo(int $id): array|false {
        try {
            $instance = new static();
            $primaryKey = $instance->getKeyName();
            $query = self::query();
            if (in_array(SoftDeletes::class, class_uses(get_called_class()))) {
                $query->withTrashed();
            }
            $result = $query->where($primaryKey, $id)->orderBy($primaryKey, 'desc')->first();
            return $result ? $result->toArray() : [];
        } catch (\Exception $e) {
            self::logError('获取数据总数失败', $e, ['id' => $id]);
            return false;
        }
    }

    /**
     * @desc : 获取表中所有字段
     * @return array
     */
    public static function fetchTableField(): array {

        $instance = new static();
        $table_name = $instance->getTable();
        $key = sprintf(self::TABLE_FIELD_CACHE_KEY, $table_name);
        $redis = RedisSingleton::getInstance()->getRedis();
        $redis->select(1);
        if (!$redis->exists($key)) {
            $columns = Db::schema()->getColumns($table_name);
            $column_types = [];
            foreach ($columns as $column) {
                $column_types[$column['name']] = $column['type_name'];
            }

            $redis->hMset($key, $column_types);
            $redis->expire($key, 100);
        }
        return $redis->hGetAll($key);
    }


    /**   ========================以下为get set 方法========================  **/

    /**
     * @desc :强转为时间戳
     * @param $value
     * @return false|int
     */
    public function getCreatedAtAttribute($value) {
        return is_numeric($value) ? (int)$value : strtotime($value);
    }

    /**
     * @desc :强转为时间戳
     * @param $value
     * @return false|int
     */
    public function getUpdatedAtAttribute($value) {
        return is_numeric($value) ? (int)$value : strtotime($value);
    }

    /**
     * @desc :强转为时间戳
     * @param $value
     * @return false|int
     */
    public function getDeletedAtAttribute($value) {
        return is_numeric($value) ? $value : null;
    }

    /**
     * @desc :uuid转为字符串
     * @param $value
     * @return false|int
     */
    public function getUuidAttribute($value) {
        return is_string($value) ? $value : strval($value);
    }

    /**   ========================以上为get set 方法========================  **/

    protected static function logError(string $msg, Exception $e, array $field = ['*'], string $channel_name = 'default'): void {
        $app = request()->app;
        $controller = request()->controller;
        $action = request()->action;

        switch (true) {
            case str_contains($app, 'admin') :
                $channel_name = 'admin_exception';
                break;
            case str_contains($app, 'api') :
                $channel_name = 'api_exception';
                break;
            default:
                $channel_name = 'default_exception';
        }
        $backtrace = debug_backtrace(2, 3);

        $child_class = get_called_class();
        $parent_class = get_parent_class($child_class);
        $controller_str = '';

        if (!is_null($controller) && !is_null($action)) {
            $controller_str = '[请求方法  ] : ' . ' controller: ' . $controller . ' action: ' . $action . PHP_EOL;
        }
        $logMsg = PHP_EOL . $msg . PHP_EOL . $controller_str.
            '[父类     ] : ' . $parent_class . PHP_EOL .
            '[当前类    ] : ' . $child_class . PHP_EOL .
            '[当前方法  ] : ' . $backtrace[1]['function'] . PHP_EOL .
            '[请求参数  ] : ' . PHP_EOL;
        foreach ($field as $k => $v) {
            $logMsg .= '   [' . $k . '] : ' . $v . PHP_EOL;
        }
        $logMsg .= '[message] : ' . $e->getMessage() . PHP_EOL .
            '[File   ] : ' . $e->getFile() . PHP_EOL .
            '[Line   ] : ' . $e->getLine() . PHP_EOL ;
//            '<===============================================================>';
        Log::channel($channel_name)->info($logMsg);

    }

}