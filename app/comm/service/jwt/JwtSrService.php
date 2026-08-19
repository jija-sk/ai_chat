<?php

namespace app\comm\service\jwt;

use app\comm\model\AdminUserTokenModel;
use app\comm\model\MemberModel;
use app\comm\model\SrTokenModel;
use extend\jwt\JwtToken;
use extend\jwt\JwtTokenException;
use Firebase\JWT\ExpiredException;
use support\Db;
use support\Log;

class JwtSrService {
    const ACCESS_TOKEN_TYPE = 1;
    const REFRESH_TOKEN_TYPE = 2;

    /**
     * @desc : 生成 token
     * @param int $uuid
     * @param string $ip
     * @return array
     */
    public static function createToken(int $uuid, string $ip): array {
        if (empty($ip)) {
            return showReturnCodeWithOutData(400, '缺少 ip 字段!');
        }
        $member_info = MemberModel::getApcuInfo($uuid, ['uuid', 'account', 'status', 'last_login_ip']);
        if (false === $member_info || empty($member_info)) {
            return showReturnCodeWithOutData(400, '获取token字段错误!');
        }
        //生成 token
        $token = JwtToken::generateToken([
            'flag'=>'sr',
            'uuid' => (string)$member_info['uuid'],
            'account' => $member_info['account'],
            'status' => $member_info['status'],
            'last_login_ip' => $member_info['last_login_ip'],
        ]);

        //写入数据库表
        try {
            Db::beginTransaction();
            //更新 旧token 为失效
            SrTokenModel::where('uuid', $uuid)->where('jwt_status', 1)->update(['jwt_status' => 2]);
            //生成新的 token 记录
            $create_result = SrTokenModel::create([
                'uuid' => (string)$uuid,
                'access_token' => $token['token']['access_token'],
                'access_exp_at' => $token['access_exp_at'],
                'refresh_token' => $token['token']['refresh_token'],
                'refresh_exp_at' => $token['refresh_exp_at'],
            ]);
            if (!$create_result) {
                Db::rollBack();
                return showReturnCodeWithOutData(400, '生成记录失败!');
            }
            Db::commit();
        } catch (\Exception $e) {
            Db::rollBack();
            return showReturnCodeWithOutData(400, $e->getMessage());
        }
        return showReturnCode(200, $token['token']);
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
//        $model = SrTokenModel::where('uuid', $uuid)->where('jwt_status',1);
        $model = SrTokenModel::where('uuid', $uuid);

        switch ($type) {
            case self::ACCESS_TOKEN_TYPE:
                $token_info = $model->where('access_token',$token)->first(['access_token','access_exp_at', 'jwt_status']);
                if (is_null($token_info)) {
                    return showReturnCodeWithOutData(4001, '不存在的 access_token!');
                }
                if($token_info->jwt_status!=1){
                    return showReturnCodeWithOutData(4002,'access_token已过期!');
                }
                if ($time > $token_info->access_exp_at) {
                    return showReturnCodeWithOutData(4002,'access_token已过期!');
                }
                if($token != $token_info->access_token){
                    return showReturnCodeWithOutData(4003,'access_token无效!');
                }
                break;
            case self::REFRESH_TOKEN_TYPE:
                $token_info = $model->where('refresh_token',$token)->first(['refresh_token', 'refresh_exp_at', 'jwt_status']);
                if (is_null($token_info)) {
                    return showReturnCodeWithOutData(4007, '不存在的 refresh_token!');
                }
                if($token_info->jwt_status!=1){
//                    Log::info(4008 . ' 失效token:'. $token, $token_info->toArray());
                    return showReturnCodeWithOutData(4008,'refresh_token已失效!');
                }
                if ($time > $token_info->refresh_exp_at) {
//                    Log::info(4008 . ' 过期token:'. $token, $token_info->toArray());
                    return showReturnCodeWithOutData(4008,'refresh_token已过期!');
                }
                if($token != $token_info->refresh_token){
                    return showReturnCodeWithOutData(4009,'refresh_token无效!');
                }
                break;
            default:
                return showReturnCodeWithOutData(400, '不支持的鉴权类型!');
        }
        return showReturnCodeWithOutData(200,'检查成功!');
    }

    public static function refreshToken(string $token = '',string $ip=''): array {
        // 检查 token 是否符合 jwt 要求
        try {
            if(!empty($token))  [$type, $refreshToken] = explode(' ', $token);
            $verify_info = JwtToken::verify(self::REFRESH_TOKEN_TYPE,$refreshToken??'');
        } catch (ExpiredException $e){
            return showReturnCodeWithOutData(4008,'refresh已过期');
        }catch (JwtTokenException|\Exception $e) {
            return showReturnCodeWithOutData(4007, $e->getMessage() ?: '身份失效');
        }
        $uuid = (int)$verify_info['extend']['uuid'];
        // 检查token有效性
        $check_result = self::checkToken($uuid, $token, self::REFRESH_TOKEN_TYPE);

        if(!isset($check_result['code']) || $check_result['code'] != 200){
            return showReturnCodeWithOutData($check_result['code'] ?? 400, $check_result['msg'] ?? '检查 refresh_token 错误!');
        }
        $member_info = MemberModel::getApcuInfo($uuid, ['uuid', 'account', 'status']);
        if (false === $member_info || empty($member_info)) {
            return showReturnCodeWithOutData(400, '获取token字段错误!');
        }
        // 刷新token
//        $token = JwtToken::refreshToken($refreshToken??'');
        //生成 token
        $token = JwtToken::generateToken([
            'flag'=>'sr',
            'uuid' => (string)$uuid,
            'account' => $member_info['account'],
            'status' => $member_info['status'],
            'last_login_ip' => $ip,
        ]);
        //写入数据库表
        try {
            Db::beginTransaction();
            //更新 旧token 为失效
            SrTokenModel::where('uuid', $uuid)->where('jwt_status', 1)->update(['jwt_status' => 2]);
            //生成新的 token 记录
            $create_result = SrTokenModel::create([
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
        return showReturnCode(200, $token['token']);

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
            SrTokenModel::where('uuid', $uuid)->where('jwt_status', 1)->update(['jwt_status' => 2]);
            Log::info('退出登录时，使token失效');
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollBack();
            return showReturnCodeWithOutData(400, '更新token状态失败');
        }
        return showReturnCode(200, ['uuid' => $uuid]);
    }
}