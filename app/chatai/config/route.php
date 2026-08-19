<?php

use Webman\Route;

use app\middleware\ApiHandleLogMiddleware;
use app\middleware\ApiAccessMiddleware;


Route::group('/chatai', function () {

    //此组需要验证登录
    Route::group('/v1', function () {
        Route::group('/ai',function (){
            Route::post('/chat',[app\chatai\controller\ChatController::class,'chat']);
            Route::post('/stream',[app\chatai\controller\ChatController::class,'stream']);
            Route::post('/conversations',[app\chatai\controller\ChatController::class,'createConversation']);
            Route::get('/conversations',[app\chatai\controller\ChatController::class,'conversations']);
            Route::get('/history',[app\chatai\controller\ChatController::class,'history']);
            Route::get('/coroutine-check', [app\chatai\controller\ChatController::class,'coroutineCheck']);
        });

    })->middleware([
        // ApiHandleLogMiddleware::class,
        // ApiAccessMiddleware::class
    ]);
});
