<?php
/**
 * Here is your custom functions.
 */
function isDateFormat($date, $format) {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

function normalize_number($num) {
    if (stripos($num, 'e') !== false) {
        return sprintf('%.0f', $num); // 转成无小数的完整数字
    }
    return (string)$num;
}

function getFirstChar($str) {
    if (empty($str)) {
        return '';
    }

    $len = mb_strlen($str, 'UTF-8');

    for ($i = 0; $i < $len; $i++) {
        $char = mb_substr($str, $i, 1, 'UTF-8');
        if (preg_match('/[A-Za-z]/u', $char)) {
            return strtoupper($char);
        }
        if (preg_match('/[\x{4e00}-\x{9fa5}]/u', $char)) {
            // 转成 GB2312 编码
            $s1 = iconv('UTF-8', 'GB2312//IGNORE', $char);
            $s2 = iconv('GB2312', 'UTF-8//IGNORE', $s1);
            $s = $s2 == $char ? $s1 : $char;
            $asc = ord($s[0]) * 256 + ord($s[1]) - 65536;
            if ($asc >= -20319 && $asc <= -20284) return 'A';
            if ($asc >= -20283 && $asc <= -19776) return 'B';
            if ($asc >= -19775 && $asc <= -19219) return 'C';
            if ($asc >= -19218 && $asc <= -18711) return 'D';
            if ($asc >= -18710 && $asc <= -18527) return 'E';
            if ($asc >= -18526 && $asc <= -18240) return 'F';
            if ($asc >= -18239 && $asc <= -17923) return 'G';
            if ($asc >= -17922 && $asc <= -17418) return 'H';
            if ($asc >= -17417 && $asc <= -16475) return 'J';
            if ($asc >= -16474 && $asc <= -16213) return 'K';
            if ($asc >= -16212 && $asc <= -15641) return 'L';
            if ($asc >= -15640 && $asc <= -15166) return 'M';
            if ($asc >= -15165 && $asc <= -14923) return 'N';
            if ($asc >= -14922 && $asc <= -14915) return 'O';
            if ($asc >= -14914 && $asc <= -14631) return 'P';
            if ($asc >= -14630 && $asc <= -14150) return 'Q';
            if ($asc >= -14149 && $asc <= -14091) return 'R';
            if ($asc >= -14090 && $asc <= -13319) return 'S';
            if ($asc >= -13318 && $asc <= -12839) return 'T';
            if ($asc >= -12838 && $asc <= -12557) return 'W';
            if ($asc >= -12556 && $asc <= -11848) return 'X';
            if ($asc >= -11847 && $asc <= -11056) return 'Y';
            if ($asc >= -11055 && $asc <= -10247) return 'Z';
        }
        // 如果是数字或符号，跳过
        continue;
    }

    return '';
}

function getVerifyStatus(array $data, int $type) {
    $result = array_filter($data, fn($item) => $item['type'] == $type);
    return array_values($result)[0]['status'] ?? null;
}


function generate_sign(array $params, string $secretKey = ''): string {
    // 1. 过滤掉 null 和空字符串
    $filtered = array_filter($params, function ($value) {
        return $value !== null && $value !== '';
    });
    // 2. 按 key ASCII 升序排序
    ksort($filtered);
    // 3. 手动拼接为 key=value&... 格式（避免 urlencode）
    $pairs = [];
    foreach ($filtered as $key => $value) {
        $pairs[] = $key . '=' . $value;
    }
    // 4. 加上密钥
    $signStr = implode('&', $pairs) . '&key=' . $secretKey;

    // 5. 返回 md5 小写
    return strtolower(md5($signStr));
}

function verify_sigin(array $params, string $secretKey = ''): bool {
    // 提取传入参数中的 sign
    if (!isset($params['sign'])) {
        return false; // 没有签名字段
    }
    $providedSign = strtolower($params['sign']);
    // 移除 sign 字段用于生成签名
    unset($params['sign']);

    // 调用签名函数重新生成签名
    $generatedSign = generate_sign($params, $secretKey);

    // 比较签名是否一致
    return $providedSign === $generatedSign;
}

function TronHexToBase58($hexAddress) {
    $address = hex2bin($hexAddress);
    $hash0 = hash("sha256", $address, true);
    $hash1 = hash("sha256", $hash0, true);
    $checksum = substr($hash1, 0, 4);
    $base58 = base58_encode($address . $checksum);
    return $base58;
}

// Base58 编码（可引入 Composer 包或使用现成实现）
function base58_encode($string) {
    $alphabet = '123456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';
    $out = '';
    $num = gmp_init(bin2hex($string), 16);
    while (gmp_cmp($num, 0) > 0) {
        list($num, $rem) = gmp_div_qr($num, 58);
        $out = $alphabet[gmp_intval($rem)] . $out;
    }
    return $out;
}

function ceil_decimal(string $number, int $precision = 5): string {
    $pow = bcpow('10', $precision + 1); // 比实际精度多一位，确保判断准确
    $scaled = bcmul($number, $pow, 0);  // 去掉小数，保留整数部分用于判断

    $lastDigit = (int)bcmod($scaled, '10'); // 取多出来的一位用于判断进位
    $base = bcdiv($scaled, '10', 0); // 去掉多出来的那一位，得到原始目标位数的放大整数

    if ($lastDigit > 0) {
        $base = bcadd($base, '1'); // 只要多出来的那一位大于 0，就进 1
    }
    $str = bcdiv($base, bcpow('10', $precision), $precision);
    return trim_trailing_zeros($str);
}

function is_date_str($date) {
    return strtotime($date) !== false;
}

function trim_trailing_zeros($number) {
    if (str_contains($number, '.')) {
        $number = rtrim(rtrim($number, '0'), '.');
    }
    return $number;
}

function showReturnCode(int $code = 500, array $data = [], string $msg = '', string $type = 'array'): array {
    if (!in_array($type, ['array', 'json'], true)) {
        $return_data['msg'] = '类型不合法!';
        return $return_data;
    }
    $return_data = [
        'code' => 500,
        'msg' => '未知的消息提示语!',
        'data' => ($type === 'array') ? $data : (empty($data) ? (object)[] : $data)
    ];

    if (empty($code) || $code === 0) {
        return $return_data;
    } else {
        $return_data['code'] = $code;
    }
    if (!empty($msg)) {
        $return_data['msg'] = $msg;
    } elseif (config('code.' . $code) !== null) {
        $return_data['msg'] = config('code.' . $code);
    }
    return $return_data;
}

function showReturnCodeWithOutData(int $code = 500, string $msg = ''): array {
    return showReturnCode($code, [], $msg);
}

function showJsonReturnCode(int $code = 500, array $data = [], string $msg = '') {

    return json(showReturnCode($code, $data, $msg, 'json'));
}

function showJsonReturnCodeWithOutData(int $code = 500, string $msg = '') {
    return json(showReturnCode($code, [], $msg, 'json'));
}

/**
 * 统一分页数据格式
 */
function showReturnPageData(array $list = [], int $total = 0, int $pageSize = 0, int $pageNo = 0): array {
    if ($pageNo <= 0) $pageNo = 1;
    $return_data = [
        'list' => $list,
        'total' => $total,
        'pageSize' => $pageSize,
        'pageNo' => $pageNo,
    ];
    return $return_data;
}

/**
 * 根据时间戳 获取某个时间秒的数字
 */
function getIntTime(int $time = 0) {
    //获取当天0点的时间戳
    $today_start = strtotime(date('Y-m-d', $time));

    return $time - $today_start;
}

/**
 * @desc 获取随机整数
 * @param int|float $money
 * @return int
 */
function getRandInt(int|float $money): int {
    $redis = \extend\redis\RedisSingleton::getInstance()->getRedis();
    $redis->select(0);
    $unique_key = 'unique_money:' . $money;
    if (!$redis->exists($unique_key)) {
        $numbers = range(1, 50);
        shuffle($numbers);
        foreach ($numbers as $number) {
            $redis->rpush($unique_key, $number);
        }
        $redis->expire($unique_key, 3600);
    }
    $num = $redis->rPop($unique_key);
    return $num;
}

/**
 * @desc 常见币种转分割(/)
 * @param string $symbol
 * @return string
 */
function formatSymbol(string $symbol): string {
    $symbol = strtoupper($symbol);
    $quoteAssets = ['USDT', 'BTC', 'ETH'];
    foreach ($quoteAssets as $quote) {
        if (str_ends_with($symbol, $quote)) {
            $base = substr($symbol, 0, -strlen($quote));
            return $base . '/' . $quote;
        }
    }
    return $symbol; // fallback
}

/**
 * 是否是邮箱或手机号
 */

function isEmailOrPhone($account) {
    $res = [];
    $res['email'] = preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,6}$/', $account);
    $res['phone'] = preg_match('/^(?:\+?86)?1[3-9]\d{9}$/', $account);
    return $res;
}
