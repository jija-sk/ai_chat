<?php

namespace app\comm\controller;

use support\Log;
use Exception;

class BaseController{
    /**
     * @desc : controller层 错误记录
     * @param string $msg
     * @param Exception $e
     * @param array $field
     * @param string $channel_name
     * @return void
     */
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