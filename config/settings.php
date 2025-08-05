<?php
declare(strict_types=1);

return [
    'settings' => [
        'displayErrorDetails' => $_ENV['APP_ENV'] === 'development',
        'logErrors' => true,
        'logErrorDetails' => $_ENV['APP_ENV'] === 'development',
        'logger' => [
            'name' => 'git-analytics',
            'path' => __DIR__ . '/../storage/logs/app.log',
            'level' => \Monolog\Logger::DEBUG,
        ],
        'db' => [
            'host' => $_ENV['DB_HOST'] ?? 'localhost',
            'dbname' => $_ENV['DB_NAME'] ?? 'git_analytics',
            'user' => $_ENV['DB_USER'] ?? 'root',
            'pass' => $_ENV['DB_PASS'] ?? '',
        ],
        'git' => [
            'storage_path' => $_ENV['GIT_STORAGE_PATH'] ?? '/var/www/html/storage/repos',
            'timeout' => $_ENV['GIT_TIMEOUT'] ?? 300,
        ],
    ],
];