<?php
return [
    'app' => [
        'name' => 'School Management System',
        'env' => 'production', // development, testing, production
        'debug' => false,
        'url' => 'https://school.example.com',
        'timezone' => 'Europe/Paris',
        'locale' => 'fr_FR',
        'key' => 'your-secret-key-here' // Clé pour le chiffrement
    ],
    'database' => [
        'driver' => 'pgsql',
        'host' => 'localhost',
        'port' => 5432,
        'database' => 'school_management',
        'username' => 'school_user',
        'password' => 'secure-password-here',
        'charset' => 'utf8',
        'collation' => 'utf8_unicode_ci',
        'prefix' => '',
        'options' => [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    ],
    'cache' => [
        'default' => 'file', // file, redis, memcached
        'stores' => [
            'file' => [
                'driver' => 'file',
                'path' => __DIR__ . '/../cache',
                'prefix' => 'app_'
            ],
            'redis' => [
                'driver' => 'redis',
                'host' => '127.0.0.1',
                'port' => 6379,
                'password' => null,
                'database' => 0,
                'prefix' => 'app_'
            ],
            'memcached' => [
                'driver' => 'memcached',
                'servers' => [
                    [
                        'host' => '127.0.0.1',
                        'port' => 11211,
                        'weight' => 100
                    ]
                ],
                'prefix' => 'app_'
            ]
        ]
    ],
    'logging' => [
        'default' => 'file', // file, syslog, errorlog
        'channels' => [
            'file' => [
                'driver' => 'file',
                'path' => __DIR__ . '/../logs',
                'level' => 'debug'
            ],
            'syslog' => [
                'driver' => 'syslog',
                'level' => 'info'
            ],
            'errorlog' => [
                'driver' => 'errorlog',
                'level' => 'debug'
            ]
        ]
    ],
    'backup' => [
        'path' => __DIR__ . '/../backups',
        'retention_days' => 30,
        'compression' => 'gzip' // gzip, none
    ],
    'api' => [
        'rate_limit' => 100, // Requêtes par heure
        'auth_method' => 'token', // token, jwt
        'cors' => [
            'allowed_origins' => ['*'],
            'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'],
            'allowed_headers' => ['Content-Type', 'Authorization', 'X-Requested-With'],
            'max_age' => 3600
        ]
    ],
    'security' => [
        'password_min_length' => 8,
        'password_require_uppercase' => true,
        'password_require_lowercase' => true,
        'password_require_number' => true,
        'password_require_special_char' => true,
        'session_timeout' => 1800, // 30 minutes
        'max_login_attempts' => 5,
        'lockout_time' => 900, // 15 minutes
        'csrf_protection' => true,
        'xss_protection' => true,
        'hsts' => true,
        'csp' => true
    ]
];
?>