<?php
/**
 * =============================================================================
 * YII2 WEB APPLICATION CONFIGURATION
 * =============================================================================
 *
 * Main configuration file for the Yii2 web application.
 * Loads environment variables from .env file using vlucas/phpdotenv.
 * Registers DI container bindings for loose coupling architecture.
 *
 * =============================================================================
 */

// ---------------------------------------------------------------------------
// (Environment variables are now loaded in web/index.php)
// ---------------------------------------------------------------------------

// ---------------------------------------------------------------------------
// Load database configuration
// ---------------------------------------------------------------------------
$db = require __DIR__ . '/db.php';

// ---------------------------------------------------------------------------
// Load application parameters
// ---------------------------------------------------------------------------
$params = require __DIR__ . '/params.php';

$config = [
    'id' => 'news-detail-api',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm' => '@vendor/npm-asset',
    ],

    // -----------------------------------------------------------------------
    // Components
    // -----------------------------------------------------------------------
    'components' => [
        'db' => $db,

        // Cache component (used by RateLimiterFilter for IP-based tracking)
        'cache' => [
            'class' => 'yii\caching\FileCache',
        ],

        // Request component — enable JSON parsing for REST API
        'request' => [
            'parsers' => [
                'application/json' => 'yii\web\JsonParser',
            ],
        ],

        // Response component — default to JSON format for API
        'response' => [
            'format' => yii\web\Response::FORMAT_JSON,
            'charset' => 'UTF-8',
            'on beforeSend' => function ($event) {
                $response = $event->sender;
                // Ensure consistent JSON output for API responses
                header_remove('X-Powered-By');
            },
        ],

        // URL Manager — pretty URLs and API routing
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'enableStrictParsing' => false,
            'rules' => [
                // API endpoint: GET /api/news/view?slug=judul-berita
                [
                    'pattern' => 'api/news/view',
                    'route' => 'api-news/view',
                    'verb' => 'GET',
                ],
            ],
        ],

        // Logging
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],

        // Error handler — JSON format for API errors
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
    ],

    // -----------------------------------------------------------------------
    // Application parameters (data-driven, no hardcoded values)
    // -----------------------------------------------------------------------
    'params' => $params,

    // -----------------------------------------------------------------------
    // DI Container — Loose Coupling Bindings
    // -----------------------------------------------------------------------
    'container' => [
        'definitions' => [
            // Bind interface to concrete implementation
            'app\repositories\NewsRepositoryInterface' => 'app\repositories\NewsRepository',
        ],
    ],
];

// ---------------------------------------------------------------------------
// Development-only modules (Gii, Debug)
// ---------------------------------------------------------------------------
if (YII_ENV_DEV) {
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => 'yii\debug\Module',
    ];

    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => 'yii\gii\Module',
    ];
}

return $config;
