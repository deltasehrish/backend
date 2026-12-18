<?php

use Illuminate\Support\Str;
use Pdo\Mysql;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Database Connection Name
    |--------------------------------------------------------------------------
    |
    | Here you may specify which of the database connections below you wish
    | to use as your default connection for database operations. This is
    | the connection which will be utilized unless another connection
    | is explicitly specified when you execute a query / statement.
    |
    */

    'default' => (function () {
        $conn = env('DB_CONNECTION');
        if ($conn === 'sqlite') {
            return 'sqlite';
        }
        if ($conn === 'mysql' || $conn === 'mariadb') {
            if (! env('DB_URL') && ! env('DATABASE_URL') && (empty(env('DB_HOST')) || env('DB_HOST') === '127.0.0.1' || env('DB_HOST') === 'localhost') && empty(env('DB_DATABASE'))) {
                return 'sqlite';
            }
            return $conn;
        }
        if ($conn === 'pgsql') {
            if (! env('DB_URL') && ! env('DATABASE_URL') && (empty(env('DB_HOST')) || env('DB_HOST') === '127.0.0.1' || env('DB_HOST') === 'localhost') && empty(env('DB_DATABASE'))) {
                return 'sqlite';
            }
            return 'pgsql';
        }
        if (env('DATABASE_URL') || env('DB_URL')) {
            return 'pgsql';
        }
        if (env('DB_HOST') && env('DB_HOST') !== '127.0.0.1' && env('DB_HOST') !== 'localhost') {
            return 'mysql';
        }
        return 'sqlite';
    })(),

    /*
    |--------------------------------------------------------------------------
    | Database Connections
    |--------------------------------------------------------------------------
    |
    | Below are all of the database connections defined for your application.
    | An example configuration is provided for each database system which
    | is supported by Laravel. You're free to add / remove connections.
    |
    */

    'connections' => [

        'sqlite' => [
            'driver' => 'sqlite',
            'url' => env('DB_URL'),
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => '',
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
            'busy_timeout' => null,
            'journal_mode' => null,
            'synchronous' => null,
            'transaction_mode' => 'DEFERRED',
        ],

        'mysql' => [
            'driver' => 'mysql',
            'url' => env('DB_URL', env('DATABASE_URL')),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                (PHP_VERSION_ID >= 80500 ? Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA) => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'mariadb' => [
            'driver' => 'mariadb',
            'url' => env('DB_URL', env('DATABASE_URL')),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                (PHP_VERSION_ID >= 80500 ? Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA) => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'pgsql' => [
            'driver' => 'pgsql',
            'url' => (function () {
                $url = env('DB_URL', env('DATABASE_URL'));
                if ($url && (str_contains($url, 'neon.tech') || str_contains($url, 'dpg-') || str_contains($url, 'ep-noisy-dust') || str_contains($url, 'ep-quiet-paper'))) {
                    return null;
                }
                return $url;
            })(),
            'host' => (function () {
                $url = env('DB_URL', env('DATABASE_URL'));
                $host = env('DB_HOST', '');
                if (str_contains($host, 'dpg-') || str_contains($host, 'ep-noisy-dust') || str_contains($host, 'ep-quiet-paper') || str_contains($host, 'us-west-2')) {
                    $host = '';
                }
                if ($url && !str_contains($url, 'dpg-') && !str_contains($url, 'ep-noisy-dust') && !str_contains($url, 'ep-quiet-paper') && !str_contains($url, 'us-west-2')) {
                    $parsed = parse_url($url);
                    if (!empty($parsed['host'])) {
                        $host = $parsed['host'];
                    }
                }
                if (empty($host) || str_contains($host, 'ep-noisy-dust') || str_contains($host, 'ep-quiet-paper') || str_contains($host, 'us-west-2')) {
                    $host = 'ep-snowy-mud-b3s2q2yt.c-4.ap-southeast-1.aws.neon.tech';
                }
                // Strip pooler to use direct connection for row locks (SELECT FOR UPDATE) and transactions
                $host = str_replace('-pooler', '', $host);

                // Strip any existing options if passed in DB_HOST
                $cleanHost = explode(';', $host)[0];

                if (str_contains($cleanHost, 'neon.tech')) {
                    $parts = explode('.', $cleanHost);
                    return $cleanHost . ";options='endpoint={$parts[0]}'";
                }

                return $cleanHost;
            })(),
            'port' => '5432',
            'database' => (function () {
                $url = env('DB_URL', env('DATABASE_URL'));
                $db = env('DB_DATABASE', '');
                if ($db === 'deltaglobal' || empty($db) || ($url && (str_contains($url, 'neon.tech') || str_contains($url, 'ep-noisy-dust') || str_contains($url, 'ep-quiet-paper')))) {
                    return 'neondb';
                }
                if ($url && !str_contains($url, 'dpg-') && !str_contains($url, 'ep-noisy-dust') && !str_contains($url, 'ep-quiet-paper')) {
                    $parsed = parse_url($url);
                    if (!empty($parsed['path']) && $parsed['path'] !== '/') {
                        return ltrim($parsed['path'], '/');
                    }
                }
                return $db ?: 'neondb';
            })(),
            'username' => (function () {
                $url = env('DB_URL', env('DATABASE_URL'));
                $user = env('DB_USERNAME', '');
                if ($user === 'deltaglobal' || empty($user) || ($url && (str_contains($url, 'neon.tech') || str_contains($url, 'ep-noisy-dust') || str_contains($url, 'ep-quiet-paper')))) {
                    return 'neondb_owner';
                }
                if ($url && !str_contains($url, 'dpg-') && !str_contains($url, 'ep-noisy-dust') && !str_contains($url, 'ep-quiet-paper')) {
                    $parsed = parse_url($url);
                    if (!empty($parsed['user'])) {
                        return $parsed['user'];
                    }
                }
                return $user ?: 'neondb_owner';
            })(),
            'password' => (function () {
                $url = env('DB_URL', env('DATABASE_URL'));
                $pass = env('DB_PASSWORD', '');
                if (empty($pass) || ($url && (str_contains($url, 'neon.tech') || str_contains($url, 'ep-noisy-dust') || str_contains($url, 'ep-quiet-paper')))) {
                    return 'npg_I9x5EUsJnjQr';
                }
                if ($url && !str_contains($url, 'dpg-') && !str_contains($url, 'ep-noisy-dust') && !str_contains($url, 'ep-quiet-paper')) {
                    $parsed = parse_url($url);
                    if (isset($parsed['pass'])) {
                        return $parsed['pass'];
                    }
                }
                return $pass ?: 'npg_I9x5EUsJnjQr';
            })(),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'require',
            'connect_timeout' => 10,
            'options' => [
                PDO::ATTR_PERSISTENT => true,
                PDO::ATTR_TIMEOUT => 5,
            ],
        ],

        'sqlsrv' => [
            'driver' => 'sqlsrv',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', 'localhost'),
            'port' => env('DB_PORT', '1433'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            // 'encrypt' => env('DB_ENCRYPT', 'yes'),
            // 'trust_server_certificate' => env('DB_TRUST_SERVER_CERTIFICATE', 'false'),
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Migration Repository Table
    |--------------------------------------------------------------------------
    |
    | This table keeps track of all the migrations that have already run for
    | your application. Using this information, we can determine which of
    | the migrations on disk haven't actually been run on the database.
    |
    */

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Redis Databases
    |--------------------------------------------------------------------------
    |
    | Redis is an open source, fast, and advanced key-value store that also
    | provides a richer body of commands than a typical key-value system
    | such as Memcached. You may define your connection settings here.
    |
    */

    'redis' => [

        'client' => env('REDIS_CLIENT', 'phpredis'),

        'options' => [
            'cluster' => env('REDIS_CLUSTER', 'redis'),
            'prefix' => env('REDIS_PREFIX', Str::slug((string) env('APP_NAME', 'laravel')).'-database-'),
            'persistent' => env('REDIS_PERSISTENT', false),
        ],

        'default' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_DB', '0'),
            'max_retries' => env('REDIS_MAX_RETRIES', 3),
            'backoff_algorithm' => env('REDIS_BACKOFF_ALGORITHM', 'decorrelated_jitter'),
            'backoff_base' => env('REDIS_BACKOFF_BASE', 100),
            'backoff_cap' => env('REDIS_BACKOFF_CAP', 1000),
        ],

        'cache' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_CACHE_DB', '1'),
            'max_retries' => env('REDIS_MAX_RETRIES', 3),
            'backoff_algorithm' => env('REDIS_BACKOFF_ALGORITHM', 'decorrelated_jitter'),
            'backoff_base' => env('REDIS_BACKOFF_BASE', 100),
            'backoff_cap' => env('REDIS_BACKOFF_CAP', 1000),
        ],

    ],

];
