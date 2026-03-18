<?php

use RonasIT\AutoDoc\Drivers\LocalDriver;
use RonasIT\AutoDoc\Drivers\RemoteDriver;
use RonasIT\AutoDoc\Drivers\StorageDriver;

return [
    'route' => 'docs',
    'global_prefix' => env('SWAGGER_GLOBAL_PREFIX', ''),

    'info' => [
        'description' => 'auto-doc::swagger-description',
        'version' => '1.0.0',
        'title' => env('APP_NAME', 'Orders API'),
        'termsOfService' => '',
        'contact' => [
            'email' => env('SWAGGER_CONTACT_EMAIL', 'dev@example.com'),
        ],
        'license' => [
            'name' => '',
            'url' => '',
        ],
    ],

    'basePath' => '',
    'schemes' => [],
    'definitions' => [],

    'security' => '',
    'security_drivers' => [
        'jwt' => [
            'type' => 'apiKey',
            'name' => 'Authorization',
            'in' => 'header',
        ],
        'laravel' => [
            'type' => 'apiKey',
            'name' => '__ym_uid',
            'in' => 'cookie',
        ],
    ],

    'defaults' => [
        'code-descriptions' => [
            '200' => 'Operation successfully done',
            '201' => 'Resource created',
            '204' => 'Operation successfully done',
            '404' => 'This entity not found',
        ],
        'error' => 'auto-doc::error',
    ],

    'driver' => env('SWAGGER_DRIVER', 'local'),
    'documentation_viewer' => env('SWAGGER_SPEC_VIEWER', 'swagger'),

    'drivers' => [
        'local' => [
            'class' => LocalDriver::class,
            'production_path' => storage_path('documentation.json'),
        ],
        'remote' => [
            'class' => RemoteDriver::class,
            'key' => env('SWAGGER_REMOTE_DRIVER_KEY', 'project_name'),
            'url' => env('SWAGGER_REMOTE_DRIVER_URL', 'https://example.com'),
        ],
        'storage' => [
            'class' => StorageDriver::class,
            'disk' => env('SWAGGER_STORAGE_DRIVER_DISK', 'public'),
            'production_path' => 'documentation.json',
        ],
    ],

    'additional_paths' => [],
    'response_example_limit_count' => 5,

    'display_environments' => [
        'local',
        'development',
        'testing',
    ],
];
