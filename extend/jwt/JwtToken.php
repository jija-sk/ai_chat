<?php

namespace extend\jwt;

use Firebase\JWT\BeforeValidException;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\SignatureInvalidException;

class JwtToken{
    private const ACCESS_TOKEN = 1;

    private const REFRESH_TOKEN = 2;

    /**
     * 生成Token
     * @param array $extend
     * @return array
     */
    public static function generateToken(array $extend) :array{
        $config = self::_getConfig();
        $config['access_exp'] = $extend['access_exp']??$config['access_exp'];
        $config['refresh_exp'] = $extend['refresh_exp']??$config['refresh_exp'];
        $payload = self::generatePayload($config,$extend);
        $secretKey = self::getPrivateKey($config);
        $token = [
            'token_type'=>'Bearer',
            'expires_in'=>$config['access_exp'],
            'access_token'=>self::makeToken($payload['accessPayload'],$secretKey,$config['algorithms'])
        ];
        if(!isset($config['refresh_disable']) || (isset($config['refresh_disable']) && $config['refresh_disable'] === false)){
            $refreshSecretKey = self::getPrivateKey($config,self::REFRESH_TOKEN);
            $token['refresh_token'] = self::makeToken($payload['refreshPayload'],$refreshSecretKey,$config['algorithms']);
        }
        return [
            'token'=>$token,
            'access_issued_at'=>$payload['accessPayload']['iat'],
            'access_exp_at'=>$payload['accessPayload']['exp'],
            'refresh_issued_at'=>$payload['refreshPayload']['iat'],
            'refresh_exp_at'=>$payload['refreshPayload']['exp'],
        ];
    }

    /**
     * @desc 刷新Token
     * @return array
     */
    public static function refreshToken(string $token=''){
        $token = !empty($token)?$token:self::getTokenFromHeaders();
        $config = self::_getConfig();
        try {
            $extend = self::verifyToken($token,self::REFRESH_TOKEN);
        }catch (SignatureInvalidException $signatureInvalidException){
            throw new JwtRefreshTokenExpiredException('刷新令牌无效');
        }catch (BeforeValidException $beforeValidException){
            throw new JwtRefreshTokenExpiredException('刷新令牌尚未生效');
        }catch (ExpiredException $expiredException){
            throw new JwtRefreshTokenExpiredException('刷新令牌会话已过期，请再次登录！');
        }catch (\UnexpectedValueException $unexpectedValueException){
            throw new JwtRefreshTokenExpiredException('刷新令牌获取的扩展字段不存在');
        }catch (JwtTokenException | \Exception $exception){
            throw new JwtRefreshTokenExpiredException($exception->getMessage());
        }
        $payload = self::generatePayload($config,$extend['extend']);
        $secretKey = self::getPrivateKey($config);
        $extend['exp'] = time() + $config['access_exp'];
        $newToken['expires_in'] = $config['access_exp'];
        $newToken['access_token'] = self::makeToken($extend,$secretKey,$config['algorithms']);
        if (!isset($config['refresh_disable']) || (isset($config['refresh_disable']) && $config['refresh_disable'] === false)) {
            $refreshSecretKey = self::getPrivateKey($config, self::REFRESH_TOKEN);
            $payload['exp'] = time() + $config['refresh_exp'];
            $newToken['refresh_token'] = self::makeToken($payload['refreshPayload'], $refreshSecretKey, $config['algorithms']);
        }
        $newToken['token_type']='Bearer';
        return [
            'token'=>$newToken,
            'access_issued_at'=>$payload['accessPayload']['iat'],
            'access_exp_at'=>$payload['accessPayload']['exp'],
            'refresh_issued_at'=>$payload['refreshPayload']['iat'],
            'refresh_exp_at'=>$payload['refreshPayload']['exp'],
        ];
    }

    private static function generatePayload(array $config,array $extend):array{
        $time = time();
        $basePayload = [
            'iss' => $config['iss'], // 签发者
            'aud' => $config['iss'], // 接收该JWT的一方
            'iat' => $time, // 签发时间
            'nbf' => $time + ($config['nbf'] ?? 0), // 某个时间点后才能访问
            'exp' => $time + $config['access_exp'], // 过期时间
            'extend' => $extend // 自定义扩展信息
        ];
        $resPayLoad['accessPayload'] = $basePayload;
        $basePayload['exp'] = time()+$config['refresh_exp'];
        $resPayLoad['refreshPayload'] = $basePayload;
        return $resPayLoad;
    }

    /**
     * @desc: 生成令牌
     * @param array $payload
     * @param string $secretKey
     * @param string $alg
     * @return string
     */
    private static function makeToken(array $payload,string $secretKey,string $alg):string{
        return JWT::encode($payload,$secretKey,$alg);
    }

    /**
     * @desc验证token
     * @param int $tokenType
     * @param string|null $token
     * @return array|mixed
     */
    public static function verify(int $tokenType = self::ACCESS_TOKEN,string $token = ''){
        $token = !empty($token) ? $token : self::getTokenFromHeaders();
        try {
            return self::verifyToken($token,$tokenType);
        }catch (SignatureInvalidException $e){
            throw new JwtTokenException('身份验证令牌无效');
        }catch (BeforeValidException $beforeValidException) {
            throw new JwtTokenException('身份验证令牌尚未生效');
        }catch (ExpiredException $e){
            throw new ExpiredException('身份验证会话已过期，请重新登录！');
        }catch (\UnexpectedValueException $unexpectedValueException) {
            throw new JwtTokenException('获取的扩展字段不存在: '.$unexpectedValueException->getMessage());
        }catch(JwtCacheTokenException  | \Exception $e){
            throw new JwtTokenException($e->getMessage());
        }


    }

    /**
     * 获取当前登录id(暂时不用)
     * @return int|mixed|string
     */
    public static function getCurrentId(){
        return self::getExtendVal('uuid')??0;
    }

    /**
     * @desc:  获取指定令牌扩展内容字段的值
     * @param string $val
     * @return mixed|string
     */
    public static function getExtendVal(string $val){
        return self::getTokenExtend()[$val] ?? '';
    }
    public static function getJti(){
        return self::verify()['jti'];
    }

    /**
     * @desc 获取扩展字段
     * @return array
     */
    private static function getTokenExtend():array{
        return (array)self::verify()['extend'];
    }

    /**
     * @desc:获取Header头部authorization令牌
     * @return string
     * @throws
     */
    private static function getTokenFromHeaders():string{
        $authorization = request()->header('authorization');

        if(!$authorization || 'undefined' == $authorization){
            if(empty($authorization)){
                throw new \RuntimeException('请求未携带authorization信息!');
            }
            $authorization = 'Bearer '.$authorization;
        }
        if (self::REFRESH_TOKEN != substr_count($authorization,'.')) {
//            throw new JwtTokenException('非法的authorization信息!');
            throw new JwtTokenException('登录状态失效!');
        }
        if(2 != count(explode(' ', $authorization))){
            throw new JwtTokenException('Bearer验证中的凭证格式有误,中间必须有个空格!');
        }
        [$type, $token] = explode(' ', $authorization);
        if ('Bearer' !== $type) {
            throw new JwtTokenException('接口认证方式需为Bearer');
        }
        if (!$token || 'undefined' === $token) {
            throw new JwtTokenException('尝试获取的Authorization信息不存在');
        }

        return $token;
    }

    /**
     * @desc: 验证token
     * @param string $token
     * @param string $alg
     * @return mixed
     */
    private static function verifyToken(string $token,int $tokenType):array{
        $config = self::_getConfig();
        $publicKey = self::ACCESS_TOKEN == $tokenType ? self::getPublicKey($config['algorithms']) : self::getPublicKey($config['algorithms'], self::REFRESH_TOKEN);
        JWT::$leeway = $config['leeway'];
        $decoded = JWT::decode($token,new Key($publicKey,$config['algorithms']));
        $decodeToken = json_decode(json_encode($decoded), true);
        return $decodeToken;
    }

    /**
     * @desc: 获取配置信息
     * @return array|mixed
     */
    private static function _getConfig(){
        $config = config('jwt');
        if(empty($config)){
            throw new JwtTokenException('jwt配置信息不存在!');
        }
        return $config;
    }

    /**
     * @desc: 根据签名算法获取【公钥】签名值
     * @param string $algorithm
     * @param int $tokenType
     * @return string
     */
    private static function getPublicKey(string $algorithm, int $tokenType = self::ACCESS_TOKEN):string{
        $config = self::_getConfig();
        switch ($algorithm){
            case 'HS256':
                $key = self::ACCESS_TOKEN == $tokenType ? $config['access_secret_key'] : $config['refresh_secret_key'];
                break;
            case 'RS512':
                break;
            case 'RS256':
                $key = self::ACCESS_TOKEN == $tokenType ? $config['access_public_key'] : $config['refresh_public_key'];
                break;
            default:
                $key = $config['access_secret_key'];
        }
        return $key;
    }

    /**
     * @desc: 根据签名算法获取【私钥】签名值
     * @param array $config 配置文件
     * @param int $tokenType 令牌类型
     * @return string
     */
    private static function getPrivateKey(array $config, int $tokenType = self::ACCESS_TOKEN): string {
        switch ($config['algorithms']) {
            case 'HS256':
                $key = self::ACCESS_TOKEN == $tokenType ? $config['access_secret_key'] : $config['refresh_secret_key'];
                break;
            case 'RS512':
            case 'RS256':
                $key = self::ACCESS_TOKEN == $tokenType ? $config['access_private_key'] : $config['refresh_private_key'];
                break;
            default:
                $key = $config['access_secret_key'];
        }

        return $key;
    }

}