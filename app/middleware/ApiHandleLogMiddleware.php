<?php

namespace app\middleware;

use app\comm\model\ApiHandleLogModel;
use extend\tool\OpensslTool;
use support\Log;
use Webman\Http\Request;
use Webman\Http\Response;
use Webman\MiddlewareInterface;

class ApiHandleLogMiddleware implements MiddlewareInterface {
    private const DEVICE_INVALID = [
        '未获取到',
        '解密失败',
        '空',
    ];
    protected static array $block_ips = [
        '43.142.50.111',
        '61.154.52.115',
        '58.42.62.12',
        '61.235.131.213',
        '203.191.25.219',
        '202.158.160.70',
        '118.25.44.239',
    ];

    protected static array $no_check_route = [
        '/api/v1/kccallback/callback_kpay',
        '/api/v1/kccallback/callback_kremit',
        '/api/v1/kccallback/callback_cpay',
        '/api/v1/kccallback/callback_cremit',
        '/api/v1/winpaycallback/remit',
        '/api/v1/winpaycallback/pay',
        '/api/v1/pay365callback/remit',
        '/api/v1/pay365callback/pay',
    ];

    public function process(Request $request, callable $handler): Response {
        $req_x_device_id = $request->header('x-device-id', '');
        if ($req_x_device_id == '') {
            $device_id = '未获取到';
            $req_timestamp = 0;
        } else {
            $p = config('app.n_passphrase');
            $i = config('app.n_iv');
            $decrypt_device_id = OpensslTool::decrypt($req_x_device_id, $p, $i);
            if ($decrypt_device_id === false) {
                $device_id = '解密失败';
                $req_timestamp = 0;
            } else {
                $pos = strpos($decrypt_device_id, '|');
                if ($pos !== false) {
                    $device_id = substr($decrypt_device_id, 0, $pos);
                    $req_timestamp = (int)substr($decrypt_device_id, $pos + 1);
                } else {
                    $device_id = '空'; // 没有 | 的情况
                    $req_timestamp = 0;
                }
            }
        }
        $req_path = $request->path();

        $lines = [
            '请求日志:' . date('Y-m-d H:i:s'),
            $this->logLine('device_id', $device_id),
            $this->logLine('ip', $request->ip),
            $this->logLine('当前方法', $request->method()),
            $this->logLine('POST参数', $request->post()),
            $this->logLine('uri', $request->uri()),
            $this->logLine('log_path', $req_path),
            $this->logLine('header', $this->maskHeader($request->header())),
        ];

//        $create_log = ApiHandleLogModel::create([
//            'x-device-id'=>$device_id,
//            'logPath' => $request->path(),
//            'method'  => $request->method(),
//            'header' => json_encode($request->header() ?: (object)[], JSON_UNESCAPED_UNICODE),
//            'logParams'=>json_encode($request->all() ?: (object)[], JSON_UNESCAPED_UNICODE),
//            'logIp'=>$request->ip
//        ]);
//        $request->logid = $create_log->id;



        if(config('app.check_device', true)){
            if(!in_array(strtolower($req_path),self::$no_check_route)){
                if(in_array($request->ip, self::$block_ips) || in_array($device_id, self::DEVICE_INVALID, true)){
                    $this->writeLog($lines);
                    return showJsonReturnCodeWithOutData(400, '密码错误!');
                }
                if($device_id !== 'im'){
                    if(abs(time() - $req_timestamp) > 60){
                        $lines[] = $this->logLine('响应体', '用户不存在!!'.abs(time() - $req_timestamp));
                        $this->writeLog($lines);
                        return showJsonReturnCodeWithOutData(400, '用户不存在!');
                    }
                }
            }
        }

        $response = $handler($request);
        $responseBody = $response->rawBody();
        if (is_string($responseBody) && strlen($responseBody) > 2000) {
//            var_dump('大于2000字符');
            $responseBody = substr($responseBody, 0, 2000) . '...';
        }

        $lines[] = $this->logLine('响应状态', $response->getStatusCode());
        $lines[] = $this->logLine('响应体', $responseBody);
        $this->writeLog($lines);

        return $response;

    }

    private function logLine(string $key, $value, int $width = 14): string {
        // 中文宽度修正
        $keyWidth = mb_strwidth($key, 'UTF-8');
        $pad = $width - $keyWidth;
        if ($pad < 0) $pad = 0;

        return sprintf(
            "[ %s%s ] : %s",
            $key,
            str_repeat(' ', $pad),
            is_scalar($value) ? $value : print_r($value, true)
        );
    }

    private function maskHeader(array $header): array {
//        foreach (['authorization', 'x-device-id'] as $key) {
//            if (isset($header[$key])) {
//                $header[$key] = '***';
//            }
//        }
        return $header;
    }
    private function writeLog(array $lines, string $suffix = ''): void {
        $indent = '     ';
        $msg = PHP_EOL
            . implode(PHP_EOL, array_map(fn($l) => $indent . $l, $lines))
            . ($suffix ? PHP_EOL . $indent . $suffix : '')
            . PHP_EOL;

        Log::channel('log_api_req')->info($msg);
    }
}