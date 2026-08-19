<?php
/**
 * This file is part of webman.
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the MIT-LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @author    walkor<walkor@workerman.net>
 * @copyright walkor<walkor@workerman.net>
 * @link      http://www.workerman.net/
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 */

use support\Request;
use Webman\Route;

require_once app_path('chatai/config/route.php');

Route::head('/ping',function(){
   return json(['code'=>200,'msg'=>'pong']);
});
Route::disableDefaultRoute();
Route::fallback(function (Request $request) {
    if(strtoupper($request->method()) ==='OPTIONS'){
        $response = response('', 204);
    }else{
        $response = json(['code' => 404, 'msg' => 'not found route']);
    }
    $response->withHeaders([
        'Access-Control-Allow-Credentials' => 'true',
        'Access-Control-Allow-Origin' => "*",
        'Access-Control-Allow-Methods' => '*',
        'Access-Control-Allow-Headers' => '*',
        'Server' => 'Tengine'
    ]);
    return $response;
});

