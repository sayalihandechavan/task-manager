<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'app' => [
        'env'   => Env::get('APP_ENV', 'production'),
        'debug' => Env::bool('APP_DEBUG'),
        'cors_origin' => Env::get('CORS_ORIGIN'),
    ],
    'db' => [
        'host'     => Env::get('DB_HOST', '127.0.0.1'),
        'port'     => Env::int('DB_PORT', 3306),
        'database' => Env::get('DB_DATABASE', 'task_manager'),
        'username' => Env::get('DB_USERNAME', 'root'),
        'password' => Env::get('DB_PASSWORD', ''),
    ],
    'session' => [
        'name'             => Env::get('SESSION_NAME', 'TMSESSID'),
        'idle_timeout'     => Env::int('SESSION_IDLE_TIMEOUT', 1800),
        'absolute_timeout' => Env::int('SESSION_ABSOLUTE_TIMEOUT', 28800),
        'secure_cookie'    => Env::bool('SESSION_SECURE_COOKIE'),
    ],
    'ai' => [
        'api_key' => Env::get('ANTHROPIC_API_KEY'),
        'model'   => Env::get('ANTHROPIC_MODEL', 'claude-opus-5-5'),
    ],
];
