<?php

namespace app\comm\service\jwt;

use app\comm\model\AdminUserModel;
use app\comm\model\AdminUserTokenModel;
use extend\jwt\JwtToken;
use extend\jwt\JwtTokenException;
use support\Db;
use support\Log;

class JwtAdminService {
    const ACCESS_TOKEN_TYPE = 1;
    const REFRESH_TOKEN_TYPE = 2;

    /**
     * @desc : 生成 token
     * @param int $uuid
     * @param string $ip
     * @return array
     */
    public static function createToken(int $uuid, string $ip = ''): array {
        if (empty($ip)) {
            return showReturnCodeWithOutData(400, '缺少 ip 字段!');
        }
        $userInfo = AdminUserModel::getApcuInfo($uuid,['uuid','account','status','is_must','last_login_ip']);
        if (false === $userInfo || empty($userInfo)) {
            return showReturnCodeWithOutData(400, '获取token字段错误!');
        }
        //生成 token
        $token = JwtToken::generateToken([
            'flag'          => 'admin',
            'uuid'          => $userInfo['uuid'],
            'account'       => $userInfo['account'],
            'status'        => $userInfo['status'],
            'is_must'       => $userInfo['is_must'],
            'last_login_ip' => $userInfo['last_login_ip'],
        ]);
        //写入数据库表
        try {
            Db::beginTransaction();
            //更新 旧token 为失效
            AdminUserTokenModel::where('uuid', $uuid)->where('jwt_status', 1)->update(['jwt_status' => 2]);
//            Log::info('设置新token时，使之前有效的token失效');
            //生成新的 token 记录
            $create_result = AdminUserTokenModel::create([
                'uuid'              => $uuid,
                'access_token'      => $token['token']['access_token'],
                'access_exp_at'     => $token['access_exp_at'],
                'refresh_token'     => $token['token']['refresh_token'],
                'refresh_exp_at'    => $token['refresh_exp_at'],
            ]);
            if (!$create_result) {
                Db::rollBack();
                return showReturnCodeWithOutData(400, '生成记录失败!');
            }
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollBack();
            return showReturnCodeWithOutData(400, $e->getMessage());
        }
        return showReturnCode(200, [ 'token' => $token['token'], 'user' => $userInfo ]);
    }

    /**
     * @desc : 检查 token 是否有效
     * @param int $uuid  用户唯一标识
     * @param string $token
     * @param int $type 1 access_token ;2 refresh_token
     * @return array
     */
    public static function checkToken(int $uuid, string $token, int $type): array {
        if (empty($token)) {
            $authorization = request()->header('authorization');
            [$type_auth, $token] = explode(' ', $authorization);
        } else {
            [$type_auth, $token] = explode(' ', $token);
        }
        $time = time();
        $model = AdminUserTokenModel::where('uuid', $uuid)->where('jwt_status', 1);
        switch ($type) {
            case self::ACCESS_TOKEN_TYPE:
                $token_info = $model->first(['access_token', 'access_exp_at', 'jwt_status']);
                if (is_null($token_info)) {
                    return showReturnCodeWithOutData(4001, '不存在的 access_token!');
                }
                if ($time > $token_info->access_exp_at) {
                    return showReturnCodeWithOutData(4002, 'access_token 已过期!');
                }
                if($token != $token_info->access_token){
                    return showReturnCodeWithOutData(4003, 'access_token 无效!');
                }
                break;
            case self::REFRESH_TOKEN_TYPE:
                $token_info = $model->first(['refresh_token', 'refresh_exp_at', 'jwt_status']);
                if (is_null($token_info)) {
                    return showReturnCodeWithOutData(4007, '不存在的 refresh_token!');
                }
                if ($time > $token_info->refresh_exp_at) {
                    return showReturnCodeWithOutData(4008, 'refresh_token 已过期!');
                }
                if($token != $token_info->refresh_token){
                    return showReturnCodeWithOutData(4009, 'refresh_token 无效!');
                }
                break;
            default:
                return showReturnCodeWithOutData(400, '不支持的鉴权类型!');
        }
        return showReturnCodeWithOutData(200, '检查成功!');
    }

    /**
     * 刷新token
     */
    public static function refreshToken(string $ip=''): array {
        // 检查 token 是否符合 jwt 要求
        try {
            $verify_info = JwtToken::verify(self::REFRESH_TOKEN_TYPE);
        } catch (JwtTokenException|\Exception $e) {
            return showReturnCodeWithOutData(4007, $e->getMessage() ?: '身份失效');
        }
        $uuid = (int)$verify_info['extend']['uuid'];
        // 检查token有效性
        $check_result = self::checkToken($uuid, '', self::REFRESH_TOKEN_TYPE);
        if(!isset($check_result['code']) || $check_result['code'] != 200){
            return showReturnCodeWithOutData($check_result['code'] ?? 400, $check_result['msg'] ?? '检查 refresh_token 错误!');
        }
        // 刷新token
        $userInfo = AdminUserModel::getApcuInfo($uuid,['uuid' ,'account', 'status', 'is_must']);
        if (false === $userInfo || empty($userInfo)) {
            return showReturnCodeWithOutData(400, '获取token字段错误!');
        }
        // 生成 token
        $token = JwtToken::generateToken([
            'flag'          => 'admin',
            'uuid'          => $userInfo['uuid'],
            'account'       => $userInfo['account'],
            'status'        => $userInfo['status'],
            'is_must'       => $userInfo['is_must'],
            'last_login_ip' => $ip,
        ]);
        //写入数据库表
        try {
            Db::beginTransaction();
            //更新 旧token 为失效
            AdminUserTokenModel::where('uuid', $uuid)->where('jwt_status', 1)->update(['jwt_status' => 2]);
//            Log::info('刷新token时，使之前有效的token失效');
            //生成新的 token 记录
            $create_result = AdminUserTokenModel::create([
                'uuid'              => $uuid,
                'access_token'      => $token['token']['access_token'],
                'access_exp_at'     => $token['access_exp_at'],
                'refresh_token'     => $token['token']['refresh_token'],
                'refresh_exp_at'    => $token['refresh_exp_at'],
            ]);
            if (!$create_result) {
                Db::rollBack();
                return showReturnCodeWithOutData(400, '生成记录失败!');
            }
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollBack();
            return showReturnCodeWithOutData(400, $e->getMessage());
        }
        return showReturnCode(200, [ 'token' => $token['token'], 'user' => $userInfo ]);
    }

    /**
     * 登出,使token失效
     */
    public static function invalidateToken(): array {
        // 检查 token 是否符合 jwt 要求
        try {
            $verify_info = JwtToken::verify(self::ACCESS_TOKEN_TYPE);
        } catch (JwtTokenException|\Exception $e) {
            return showReturnCodeWithOutData(400, '无效的token');
        }
        $uuid = (int)$verify_info['extend']['uuid'];
        //写入数据库表
        try {
            Db::beginTransaction();
            //更新 旧token 为失效
            AdminUserTokenModel::where('uuid', $uuid)->where('jwt_status', 1)->update(['jwt_status' => 2]);
            Log::info('退出登录时，使token失效');
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollBack();
            return showReturnCodeWithOutData(400, '更新token状态失败');
        }
        return showReturnCode(200, ['uuid' => $uuid]);
    }
    
}