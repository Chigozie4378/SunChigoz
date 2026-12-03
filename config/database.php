<?php

use Pdo\Mysql;

// Local foundation only. CI, staging and production require explicit later configuration.
$environment = env('APP_ENV', 'production');
$connection = env('DB_CONNECTION', 'unconfigured');
$database = env('DB_DATABASE');
$username = env('DB_USERNAME');
$password = env('DB_PASSWORD');
$ca = env('MYSQL_ATTR_SSL_CA');
$connections = [];

if ($environment === 'testing' && $connection === 'unconfigured') {
    // The ordinary PHPUnit suite is deliberately disconnected from all databases.
} else {
    $suffix = match ($environment) {
        'local' => 'dev',
        'testing' => 'test',
        default => throw new RuntimeException('Unsupported foundation environment.'),
    };
    $allowedUsers = ['scz_'.$suffix.'_app'];
    if (PHP_SAPI === 'cli') {
        $allowedUsers[] = 'scz_'.$suffix.'_migrate';
    }
    if ($connection !== 'mysql' || env('DB_HOST') !== '127.0.0.1'
        || (string) env('DB_PORT') !== '3307' || $database !== 'sunchigoz_'.$suffix
        || ! in_array($username, $allowedUsers, true) || ! is_string($password) || $password === ''
        || env('DB_URL', '') !== '' || env('DB_SOCKET', '') !== ''
        || $ca !== 'C:/sunchigoz-runtime/mysql84-data/ca.pem' || ! is_file($ca)
        || ! extension_loaded('pdo_mysql')) {
        throw new RuntimeException('Unsafe or incomplete SunChigoz database configuration.');
    }
    $connections['mysql'] = [
        'driver' => 'mysql',
        'host' => '127.0.0.1',
        'port' => 3307,
        'database' => $database,
        'username' => $username,
        'password' => $password,
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_0900_ai_ci',
        'prefix' => '',
        'prefix_indexes' => true,
        'strict' => true,
        'engine' => 'InnoDB',
        // MySQL's generated certificate does not carry the loopback hostname.
        // Local-only encrypted transport; service ownership is checked by the installer.
        'options' => [Mysql::ATTR_SSL_CA => $ca, Mysql::ATTR_SSL_VERIFY_SERVER_CERT => false],
    ];
}

return [
    'default' => $connection,
    'connections' => $connections,
    'migrations' => ['table' => 'migrations', 'update_date_on_publish' => true],
];
