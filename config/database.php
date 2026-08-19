<?php
return  [
    'default' => 'mysql',
    'connections' => [
        'mysql' => [
            'driver'      => 'mysql',
            'host' => getenv('DB_HOST','localhost'),
            'port' => getenv('DB_PORT','3306'),
            'username' => getenv('DB_USERNAME','root'),
            'password' => getenv('DB_PASSWORD',''),
            'database' => getenv('DB_DATABASE','test'),
            'charset' => getenv('DB_CHARSET','utf8mb4'),
            'collation' => getenv('DB_COLLATION','utf8mb4_unicode_ci'),
            'prefix' => getenv('DB_PREFIX',''),
            'strict'      => true,
            'engine'      => null,
            'options'   => [
                PDO::ATTR_EMULATE_PREPARES => false, // Must be false for Swoole and Swow drivers.
            ],
            'pool' => [
                'max_connections' => 5,
                'min_connections' => 1,
                'wait_timeout' => 3,
                'idle_timeout' => 60,
                'heartbeat_interval' => 50,
            ],
        ],
    ],
];