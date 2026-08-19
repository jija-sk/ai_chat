<?php

namespace app\chatai\controller;

use app\comm\model\AiConversationsModel;
use app\comm\model\AiMessagesModel;
use support\Log;
use Workerman\Coroutine;
use Workerman\Http\Client;
use Workerman\Protocols\Http\Chunk;
use support\Request;
use support\Response;

class ChatController{

    public function index(Request $req): Response {
        return showJsonReturnCode(200,[],'success');
    }

    /**
     * 检测是否协程--TODO：使用完注释或去掉
     */
    public function coroutineCheck(): Response
    {
        return json([
            'coroutine' => Coroutine::isCoroutine(),
            'php_version' => PHP_VERSION,
        ]);
    }

    /**聊天对话接口 - 暂时备份-不使用 */
    public function chat(Request $request): Response
    {
        $message = trim((string)$request->post('message', ''));
        $uuid = $request->uuid;

        if ($message === '') {
            return showJsonReturnCode(400, [], '请输入消息');
        }

        $apiKey = env('OPENAI_API_KEY');

        if (empty($apiKey)) {
            return showJsonReturnCode(500, [], 'OPENAI_API_KEY 未配置');
        }

        if (!Coroutine::isCoroutine()) {
            return showJsonReturnCode(500, [], '当前 Webman 进程未开启协程');
        }

        try {
            $http = new Client([
                'connect_timeout' => 15,
                'timeout' => 300,
            ]);

            // 协程环境下，不传 success/error 回调，
            // request() 会等待上游响应并返回 Response。
            $response = $http->request(
                'https://api.codexzh.com/v1/responses',
                [
                    'method' => 'POST',
                    'version' => '1.1',
                    'headers' => [
                        'Content-Type' => 'application/json',
                        'Accept' => 'application/json',
                        'Authorization' => 'Bearer ' . $apiKey,
                    ],
                    'data' => json_encode([
                        'model' => 'gpt-5.6-sol',
                        'input' => $message,
                    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                ]
            );

            $statusCode = (int)$response->getStatusCode();
            $responseBody = (string)$response->getBody();

            $data = json_decode(
                $responseBody,
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            if ($statusCode < 200 || $statusCode >= 300) {
                $errorMessage = $data['error']['message']
                    ?? $data['message']
                    ?? '上游接口请求失败';

                return showJsonReturnCode(
                    502,
                    [],
                    $errorMessage
                );
            }

            $answer = '';

            foreach ($data['output'] ?? [] as $output) {
                if (($output['type'] ?? '') !== 'message') {
                    continue;
                }

                foreach ($output['content'] ?? [] as $content) {
                    if (($content['type'] ?? '') === 'output_text') {
                        $answer .= (string)($content['text'] ?? '');
                    }
                }
            }

            if ($answer === '') {
                return showJsonReturnCode(
                    502,
                    [],
                    '上游未返回有效回答'
                );
            }

            return showJsonReturnCode(
                200,
                [
                    'message' => $answer,
                    'response_id' => $data['id'] ?? null,
                ],
                '请求成功'
            );
        } catch (\JsonException $exception) {
            return showJsonReturnCode(
                502,
                [],
                '上游响应解析失败：' . $exception->getMessage()
            );
        } catch (\Throwable $exception) {
            return showJsonReturnCode(
                502,
                [],
                'AI 服务请求失败：' . $exception->getMessage()
            );
        }
    }

    /**
     * 聊天对话接口
     */
    public function stream(Request $request): Response
    {
        $memberUuid = (int)($request->uuid ?? 1);
        // $conversationId = trim((string)$request->post('conversation_id', '1787038381'));
        $message = trim((string)$request->post('message', ''));


        if ($message === '') {
            return showJsonReturnCode(400, [], '请输入消息');
        }

        $apiKey = env('OPENAI_API_KEY');
        // $apiKey = env('OPENAI_API_KEY2');


        if (empty($apiKey)) {
            return showJsonReturnCode(500, [], 'OPENAI_API_KEY 未配置');
        }
        $conversationId = '';
        try {

            //一个用户采取一个会话，会话的标题是新对话，那么会话的标题需要更新为消息的前40个字符
            //如果会话的标题不是新对话，那么会话的标题不需要更新
            //如果会话不存在，那么会话需要创建
            //如果会话存在，但是会话的标题不是新对话，那么会话的标题不需要更新
            $conversation = AiConversationsModel::where('member_uuid',$memberUuid)->first(['id', 'title']);
        
            if(!$conversation) {
                $conversation = AiConversationsModel::create([
                    'member_uuid'=>$memberUuid,
                    'title' =>mb_substr($message, 0, 40),
                ]);
                $conversationId = $conversation->id;
            }
            $conversationId = $conversation->id;

            AiMessagesModel::query()->create([
                'conversation_id' => $conversationId,
                'role' => 1,
                'content' => $message,
            ]);

            $messages = AiMessagesModel::query()
                ->where('conversation_id', $conversationId)
                ->orderByDesc('id')
                ->limit(20)
                ->get(['role', 'content'])
                ->reverse()
                ->values()
                ->map(static fn (AiMessagesModel $item) => [
                    'role' => $item->role,
                    'content' => $item->content,
                ])
                ->all();
        } catch (\Throwable $exception) {
            Log::error('AI会话写入失败', [
                'conversation_id' => $conversationId,
                'message' => $exception->getMessage(),
            ]);

            return showJsonReturnCode(500, [], '会话保存失败');
        }

        $connection = $request->connection;

        $http = new Client([
            'connect_timeout' => 15,
            'timeout' => 300,
        ]);
        $sseBuffer = '';
        $assistantText = '';
        $upstreamFailed = false;
        $downstreamEnded = false;

        $http->request(
            'https://api.codexzh.com/v1/responses',
            [
                'method' => 'POST',
                'version' => '1.1',

                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept' => 'text/event-stream',
                    'Authorization' => 'Bearer ' . $apiKey,
                ],

                'data' => json_encode([
                    'model' => 'gpt-5.6-sol',
                    'input' => $messages,
                    'stream' => true,
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),

                'response' => function ($upstreamResponse) use (
                    $connection,
                    &$upstreamFailed,
                    &$downstreamEnded
                ) {
                    $statusCode = (int)$upstreamResponse->getStatusCode();

                    if ($statusCode >= 200 && $statusCode < 300) {
                        return;
                    }

                    $upstreamFailed = true;
                    $downstreamEnded = true;

                    if ($connection->getStatus() === \Workerman\Connection\TcpConnection::STATUS_ESTABLISHED) {
                        $fallbackData = "data: " . json_encode([
                            'content' => "AI 服务暂时不可用，请稍后重试。（HTTP {$statusCode}）",
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";
                        $connection->send(new Chunk($fallbackData));
                        $connection->send(new Chunk("data: [DONE]\n\n"));
                        $connection->send(new Chunk(''));
                    }
                },

                'progress' => function ($buffer) use (
                    $connection,
                    &$sseBuffer,
                    &$assistantText,
                    &$upstreamFailed,
                    &$downstreamEnded
                ) {
                    if ($downstreamEnded) {
                        return;
                    }

                    // 一个 progress 不一定刚好对应一个完整 SSE 事件
                    $sseBuffer .= $buffer;
                    $sseBuffer = str_replace("\r\n", "\n", $sseBuffer);

                    // 按 SSE 空行拆分事件
                    while (($pos = strpos($sseBuffer, "\n\n")) !== false) {
                        $event = substr($sseBuffer, 0, $pos);
                        $sseBuffer = substr($sseBuffer, $pos + 2);

                        $eventName = '';
                        $dataLine = '';

                        foreach (preg_split("/\r?\n/", $event) as $line) {
                            if (str_starts_with($line, 'event:')) {
                                $eventName = trim(substr($line, 6));
                            } elseif (str_starts_with($line, 'data:')) {
                                $dataLine .= trim(substr($line, 5));
                            }
                        }

                        if ($dataLine === '') {
                            continue;
                        }

                        $data = json_decode($dataLine, true);

                        if (!is_array($data)) {
                            continue;
                        }

                        /*
                        * OpenAI Responses API:
                        *
                        * response.output_text.delta
                        *
                        * data:
                        * {
                        *     "type": "response.output_text.delta",
                        *     "delta": "你好"
                        * }
                        */
                        if ($eventName === 'response.output_text.delta'
                            || ($data['type'] ?? '') === 'response.output_text.delta') {

                            $delta = (string)($data['delta'] ?? '');

                            if ($delta === '') {
                                continue;
                            }

                            $assistantText .= $delta;

                            $clientData = "data: " . json_encode([
                                'content' => $delta,
                            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";

                            $connection->send(
                                new Chunk($clientData)
                            );

                        }

                        /*
                        * 上游响应完成
                        */
                        if ($eventName === 'response.completed'
                            || ($data['type'] ?? '') === 'response.completed') {

                            $connection->send(
                                new Chunk("data: [DONE]\n\n")
                            );
                        }

                        /*
                        * 上游错误
                        */
                        if ($eventName === 'error'
                            || ($data['type'] ?? '') === 'error') {

                            $upstreamFailed = true;

                            $errorMessage = $data['error']['message']
                                ?? $data['message']
                                ?? '上游 AI 请求失败';

                            $errorData = "event: error\n";
                            $errorData .= "data: " . json_encode([
                                'message' => $errorMessage,
                            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";

                            $connection->send(
                                new Chunk($errorData)
                            );
                        }
                    }
                },

                'success' => function ($upstreamResponse) use (
                    $connection,
                    $conversation,
                    $conversationId,
                    &$assistantText,
                    &$upstreamFailed,
                    &$downstreamEnded
                ) {
                    if (!$upstreamFailed && $assistantText !== '') {
                        try {
                            AiMessagesModel::query()->create([
                                'conversation_id' => $conversationId,
                                'role' => 2,
                                'content' => $assistantText,
                            ]);
                            $conversation->touch();
                        } catch (\Throwable $exception) {
                            Log::error('AI回答保存失败', [
                                'conversation_id' => $conversationId,
                                'message' => $exception->getMessage(),
                            ]);
                        }
                    }

                    if (!$downstreamEnded && $assistantText === '') {
                        $responseBody = (string)$upstreamResponse->getBody();
                        $responseData = json_decode($responseBody, true);
                        $errorMessage = $responseData['error']['message']
                            ?? $responseData['message']
                            ?? '上游未返回有效内容';

                        Log::error('AI上游未返回文本', [
                            'status' => $upstreamResponse->getStatusCode(),
                            'body' => $responseBody,
                        ]);

                        if ($connection->getStatus() === \Workerman\Connection\TcpConnection::STATUS_ESTABLISHED) {
                            $errorData = "event: error\n";
                            $errorData .= "data: " . json_encode([
                                'message' => $errorMessage,
                            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";
                            $connection->send(new Chunk($errorData));
                        }
                    }

                    if (!$downstreamEnded
                        && $connection->getStatus() === \Workerman\Connection\TcpConnection::STATUS_ESTABLISHED) {
                        $connection->send(new Chunk(''));
                    }
                },

                'error' => function ($exception) use ($connection, &$downstreamEnded) {
                    if (!$downstreamEnded
                        && $connection->getStatus() === \Workerman\Connection\TcpConnection::STATUS_ESTABLISHED) {
                        $downstreamEnded = true;
                        $errorData = "event: error\n";
                        $errorData .= "data: " . json_encode([
                            'message' => $exception->getMessage()
                        ], JSON_UNESCAPED_UNICODE) . "\n\n";

                        $connection->send(
                            new Chunk($errorData)
                        );

                        // 结束响应
                        $connection->send(
                            new Chunk('')
                        );
                    }
                },
            ]
        );

        // 这里只负责把 HTTP 响应头交给客户端
        return response('', 200, [
            'Content-Type' => 'text/event-stream; charset=utf-8',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'Transfer-Encoding' => 'chunked',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * 获取当前用户的会话列表
     */
    public function conversations(Request $request): Response
    {
        // TODO: 恢复 ApiAccessMiddleware 后改回 (int)$request->uuid。
        $memberUuid = (int)($request->uuid ?? 1);

        $conversations = AiConversationsModel::query()
            ->where('member_uuid', $memberUuid)
            ->orderByDesc('updated_at')
            ->limit(50)
            ->get(['id', 'title', 'created_at', 'updated_at'])
            ->toArray();

        return showJsonReturnCode(200, [
            'conversations' => $conversations,
        ], '请求成功');
    }


    /**
     * 创建一个会话id
     */
    public function createConversation(Request $request): Response
    {

        $memberUuid = (int)($request->uuid ?? '');
        $conversationTitle = trim((string)$request->post('conversation_title', ''));

        if ($conversationTitle === '') {
            return showJsonReturnCode(400, [], '会话标题不能为空');
        }

        $conversation = AiConversationsModel::query()->create([
            'member_uuid' => $memberUuid,
            'title' => $conversationTitle,
        ]);

        return showJsonReturnCode(200, [
            'conversation' => [
                'id' => $conversation->id,
                'title' => $conversation->title,
                'created_at' => $conversation->created_at,
                'updated_at' => $conversation->updated_at,
            ],
        ], '请求成功');
    }



    /**
     * 获取单个会话的历史消息
     */
    public function history(Request $req): Response
    {
     
        $params = [
            'page'=>$req->get('page',1),
            'pageSize'=>$req->get('pageSize',10),
            'uuid'=>$req->uuid ?? 1,
        ];

        //根据用户id查出会话id

        $conversation = AiConversationsModel::where('member_uuid',$params['uuid'])->first(['id', 'title']);
        if(!$conversation) {
           return showJsonReturnCodeWithOutData(400,'未找到历史会话');
        }
        $conversationId = $conversation->id;


        // TODO: 完善会话管理后恢复严格的会话ID校验。
        if ($conversationId === '') {
            return showJsonReturnCodeWithOutData(400,'会话不存在');
        }

        $model = AiMessagesModel::where('conversation_id', $conversationId)
            ->offset(($params['page']-1)*$params['pageSize'])
            ->limit($params['pageSize'])
            ->orderBy('id', 'desc')
            // ->pages($params['pageSize'], $params['page']);
            ->paginate($params['pageSize'], ['id', 'conversation_id', 'role', 'content', 'created_at'], 'page', $params['page']);
       
        if($model->isEmpty()){
            return showJsonReturnCodeWithOutData( 2003, '没有历史消息');
        }

        $total = $model->total();
        $list  = $model->items();
        return showJsonReturnCode(200, ['list'=>$list,'total'=>$total], 'success');

        // return showJsonReturnCode(200, [
        //     'conversation' => [
        //         'id' => $conversation->id,
        //         'title' => $conversation->title,
        //         'created_at' => $conversation->created_at,
        //         'updated_at' => $conversation->updated_at,
        //     ],
        //     'messages' => $messages,
        // ], '请求成功');
    }
}
