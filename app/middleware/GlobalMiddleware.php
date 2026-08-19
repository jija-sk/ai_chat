<?php

namespace app\middleware;

use app\comm\model\ApiHandleLogModel;
use extend\tool\OpensslTool;
use support\Db;
use support\Log;
use Webman\Http\Request;
use Webman\Http\Response;
use Webman\MiddlewareInterface;

class GlobalMiddleware implements MiddlewareInterface{
    public function process(Request $request, callable $handler): Response{

        $request->ip = $request->getRealIp();
        $origin = $request->header('origin') ?: '*';

        $headers = [
            'Access-Control-Allow-Origin'      => $origin,
            'Access-Control-Allow-Methods'     => 'GET, POST, OPTIONS, PUT, DELETE',
            'Access-Control-Allow-Headers'     => 'Content-Type, Authorization, X-Requested-With, x-device-id',
            'Access-Control-Allow-Credentials' => 'true',
            'Access-Control-Max-Age'           => 600,
            'Vary'                             => 'Origin',
            'Server'                           => 'Tengine',
        ];
        if(strtoupper($request->method()) ==='OPTIONS'){
            return response('', 204,$headers);
        }else{
            $response = $handler($request);
        }
            // 给响应添加跨域相关的http头
        $response->withHeaders($headers);
        if(Db::transactionLevel() >0){
            var_dump('后置中间件,回滚事务:'. date('Y-m-d H:i:s'));
            Db::rollBack();
        }

        return $response;
    }
}