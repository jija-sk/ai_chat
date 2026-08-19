<?php

namespace app\comm\service\jwt;

use app\comm\model\MemberModel;
use extend\jwt\JwtToken;

class JwtApiTempService {

    /**
     * @desc : 生成临时token
     * @param int $uuid
     * @param string $admin_uuid 临时访问的管理员
     * @return array
     */
    public static function createToken(int $uuid, int $admin_uuid): array {
        $member_info = MemberModel::getApcuInfo($uuid, ['uuid', 'account']);
        if (false === $member_info || empty($member_info)) {
            return showReturnCodeWithOutData(400, '获取token字段错误!');
        }
        //生成 token
        $token = JwtToken::generateToken([
            'flag' => 'temp',
            'uuid' => $uuid,
            'account' => $member_info['account'],
            'admin_uuid' => $admin_uuid,
        ]);
        return showReturnCode(200, $token['token']);
    }

}