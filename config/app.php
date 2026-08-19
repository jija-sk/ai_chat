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
return [
    'debug' => getenv('APP_DEBUG') === 'false' ? false : (getenv('APP_DEBUG') === 'true' ? true : getenv('APP_DEBUG') ?? true),
    'error_reporting' => E_ALL,
    'default_timezone' => 'Asia/Shanghai',
    'request_class' => Request::class,
    'public_path' => base_path() . DIRECTORY_SEPARATOR . 'public',
    'runtime_path' => base_path(false) . DIRECTORY_SEPARATOR . 'runtime',
//    'runtime_path' => '/runtime',
    'controller_suffix' => 'Controller',
    'controller_reuse' => false,
    'log_level' => getenv('LOG_LEVEL') ?: 'info',
    'n_passphrase' => getenv('N_PASSPHRASE') ?: '',
    'n_iv'         => getenv('N_IV') ?: '',
    'check_device' => getenv('CHECK_DEVICE') === 'false' ? false : true, 
];