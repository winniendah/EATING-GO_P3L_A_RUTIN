<?php

declare(strict_types=1);

return [
    'host' => getenv('EATING_GO_DB_HOST') ?: (
        (getenv('EATING_GO_ENV') ?: 'development') === 'production' ? 'db' : '127.0.0.1'
    ),
    'port' => getenv('EATING_GO_DB_PORT') ?: '3306',
    'name' => getenv('EATING_GO_DB_NAME') ?: 'eating_go',
    'user' => getenv('EATING_GO_DB_USER') ?: 'root',
    'password' => getenv('EATING_GO_DB_PASSWORD') ?: '',
];