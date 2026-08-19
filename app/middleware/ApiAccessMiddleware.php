<?php

namespace app\middleware;

use app\comm\model\ApiHandleLogModel;
use app\comm\model\MemberModel;
use app\comm\service\jwt\JwtApiService;
use extend\jwt\JwtToken;
use extend\jwt\JwtTokenException;
use Firebase\JWT\ExpiredException;
use support\Log;
use Webman\Http\Request;
use Webman\Http\Response;
use Webman\MiddlewareInterface;

class ApiAccessMiddleware implements MiddlewareInterface {

    /**
     * @desc 登陆验证
     * @param Request $request
     * @param callable $handler
     * @return Response
     */
    public function process(Request $request, callable $handler): Response {

        //1,检查 token 是否符合 jwt 要求
        try {
            $verify_info = JwtToken::verify(1);
        }catch (ExpiredException $e){
            return showJsonReturnCodeWithOutData(4002,'已过期');
        } catch (JwtTokenException|\Exception $e) {
            return showJsonReturnCodeWithOutData(4001, $e->getMessage().'请先登录');
        }
        //2,检查 token 是否正确，临时token不检查
        $uuid = (int)$verify_info['extend']['uuid'];
        if($verify_info['extend']['flag'] !== 'temp'){
            // 非临时token，验证是否有效
            $check_result = JwtApiService::checkToken($uuid,'',1);
            if(!isset($check_result['code'])||$check_result['code']!=200){
                return showJsonReturnCodeWithOutData($check_result['code']??400,$check_result['msg']??'检查 access_token 错误!');
            }
        }
        //3,用户状态检查
        $member_info = MemberModel::where('uuid',$uuid)->first(['uuid','status','deleted_at']);
        if($verify_info['extend']['flag'] === 'api'){
            MemberModel::where('uuid',$uuid)->update([
                'last_operation_time'=>time()
            ]);
        }
        

        if(is_null($member_info)){
//            Log::info(4004 . ' uuid:'. $uuid, $request->header());
            return showJsonReturnCodeWithOutData(4004,'用户查询不到!');
        }
        if($member_info->status!==1){
            return showJsonReturnCodeWithOutData(4005,'用户已被禁用!');
        }
        $request->uuid = $uuid;
        if(!is_null($member_info['deleted_at'])){
            return showJsonReturnCodeWithOutData(4006,'查询 access_token 软删除的用户!');
        }

//        if(!empty($request->logid)){
//            ApiHandleLogModel::where('id', (int)$request->logid)->update(['uuid' => $request->uuid]);
//        }
        return $handler($request);
    }
}