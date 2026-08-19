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

// return [
//     'default' => [
//         'handlers' => [
//             [
//                 'class' => Monolog\Handler\RotatingFileHandler::class,
//                 'constructor' => [
//                     runtime_path() . '/logs/webman.log',
//                     7, //$maxFiles
//                     Monolog\Logger::DEBUG,
//                 ],
//                 'formatter' => [
//                     'class' => Monolog\Formatter\LineFormatter::class,
//                     'constructor' => [null, 'Y-m-d H:i:s', true],
//                 ],
//             ]
//         ],
//     ],
// ];
return [
    'default' => [
        'handlers' => [
            [
                'class' => Monolog\Handler\RotatingFileHandler::class,
                'constructor' => [
                    runtime_path() . '/logs/webman.log',
                    7, //$maxFiles
                    Monolog\Logger::DEBUG,
                ],
                'formatter' => [
                    'class' => Monolog\Formatter\LineFormatter::class,
                    'constructor' => [null, 'Y-m-d H:i:s', false],
                ],
            ]
        ],
    ],
    'admin_exception' => [
        'handlers'=>[
            [
                'class' => Monolog\Handler\RotatingFileHandler::class,
                'constructor' => [
                    runtime_path() . '/exception/admin/exception.log',
                    7, //$maxFiles
                    Monolog\Logger::DEBUG
                ],
                'formatter' => [
                    'class' => Monolog\Formatter\LineFormatter::class,
                    'constructor' => [null, 'Y-m-d H:i:s', true],
                ],
            ]
        ],
    ],
    'api_exception' => [
        'handlers'=>[
            [
                'class' => Monolog\Handler\RotatingFileHandler::class,
                'constructor' => [
                    runtime_path() . '/exception/api/exception.log',
                    7, //$maxFiles
                    Monolog\Logger::DEBUG
                ],
                'formatter' => [
                    'class' => Monolog\Formatter\LineFormatter::class,
                    'constructor' => [null, 'Y-m-d H:i:s', true],
                ],
            ]
        ],
    ],
    'process_log' => [
        'handlers'=>[
            [
                'class' => Monolog\Handler\RotatingFileHandler::class,
                'constructor' => [
                    runtime_path() . '/exception/process/process.log',
                    7, //$maxFiles
                    Monolog\Logger::DEBUG
                ],
                'formatter' => [
                    'class' => Monolog\Formatter\LineFormatter::class,
                    'constructor' => [null, 'Y-m-d H:i:s', true],
                ],
            ]
        ],
    ],
    'process_log_result' => [
        'handlers'=>[
            [
                'class' => Monolog\Handler\RotatingFileHandler::class,
                'constructor' => [
                    runtime_path() . '/process_result/process.log',
                    7, //$maxFiles
                    Monolog\Logger::DEBUG
                ],
                'formatter' => [
                    'class' => Monolog\Formatter\LineFormatter::class,
                    'constructor' => [null, 'Y-m-d H:i:s', true],
                ],
            ]
        ],
    ],
    'default_exception' => [
        'handlers'=>[
            [
                'class' => Monolog\Handler\RotatingFileHandler::class,
                'constructor' => [
                    runtime_path() . '/exception/default/exception.log',
                    7, //$maxFiles
                    Monolog\Logger::DEBUG
                ],
                'formatter' => [
                    'class' => Monolog\Formatter\LineFormatter::class,
                    'constructor' => [null, 'Y-m-d H:i:s', true],
                ],
            ]
        ],
    ],

    'queue_register' => [
        'handlers'=>[
            [
                'class' => Monolog\Handler\RotatingFileHandler::class,
                'constructor' => [
                    runtime_path() . '/exception/default/queue_register.log',
                    7, //$maxFiles
                    Monolog\Logger::DEBUG
                ],
                'formatter' => [
                    'class' => Monolog\Formatter\LineFormatter::class,
                    'constructor' => [null, 'Y-m-d H:i:s', true],
                ],
            ]
        ],
    ],
    'wallet_creater' => [
        'handlers'=>[
            [
                'class' => Monolog\Handler\RotatingFileHandler::class,
                'constructor' => [
                    runtime_path() . '/wallet/wallet.log',
                    7, //$maxFiles
                    Monolog\Logger::DEBUG
                ],
                'formatter' => [
                    'class' => Monolog\Formatter\LineFormatter::class,
                    'constructor' => [null, 'Y-m-d H:i:s', true],
                ],
            ]
        ],
    ],
    'log_api_req' => [
        'handlers'=>[
            [
                'class' => Monolog\Handler\RotatingFileHandler::class,
                'constructor' => [
                    runtime_path() . '/req/req.log',
                    4, //$maxFiles
                    Monolog\Logger::INFO,
                    true,
                    0664
                ],
                'formatter' => [
                    'class' => Monolog\Formatter\LineFormatter::class,
                    'constructor' => [null, 'Y-m-d H:i:s', true,true],
                ],
            ]
        ],
    ],

];