<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'name' => Env::get('APP_NAME', 'QRNova'),
    'env' => Env::get('APP_ENV', 'production'),
    'debug' => Env::bool('APP_DEBUG', false),
    'url' => rtrim((string) Env::get('APP_URL', 'http://localhost'), '/'),
    'base_path' => rtrim((string) Env::get('APP_BASE_PATH', ''), '/'),
    'key' => (string) Env::get('APP_KEY', ''),
    'timezone' => (string) Env::get('APP_TIMEZONE', 'UTC'),
    'deployment_profile' => (string) Env::get('DEPLOYMENT_PROFILE', 'infinityfree'),
    'locale' => [
        'default' => (string) Env::get('APP_DEFAULT_LOCALE', 'ar'),
        'fallback' => (string) Env::get('APP_FALLBACK_LOCALE', 'en'),
        'supported' => ['ar', 'fr', 'en'],
        'directions' => [
            'ar' => 'rtl',
            'fr' => 'ltr',
            'en' => 'ltr',
        ],
        'labels' => [
            'ar' => 'العربية',
            'fr' => 'Français',
            'en' => 'English',
        ],
    ],
    'logging' => [
        'path' => dirname(__DIR__) . '/storage/logs',
        'level' => (string) Env::get('LOG_LEVEL', 'warning'),
    ],
    'pagination' => [
        'per_page' => 15,
        'max_per_page' => 100,
    ],
    'version' => '0.1.0-phase1',
];
