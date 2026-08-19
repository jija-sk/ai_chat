<?php

namespace app\controller;

use Workerman\Coroutine;
use Workerman\Http\Client;
use support\Request;
use support\Response;

class IndexController
{
    public function index(Request $request)
    {
        echo 23323232;exit;
    }

    public function view(Request $request)
    {
        return view('index/view', ['name' => 'webman']);
    }

    public function json(Request $request)
    {
        return json(['code' => 0, 'msg' => 'ok']);
    }

    public function coroutineCheck(Request $request): Response
    {
        return json([
            'coroutine' => Coroutine::isCoroutine(),
            'php' => PHP_VERSION,
        ]);
    }
}
