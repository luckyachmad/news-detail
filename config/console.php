<?php
/**
 * =============================================================================
 * CONSOLE APPLICATION CONFIGURATION
 * =============================================================================
 *
 * Configuration for Yii2 console commands (migrations, etc.).
 * Shares the same .env loading and database configuration as the web app.
 *
 * @see https://www.yiiframework.com/doc/guide/2.0/en/tutorial-console
 * =============================================================================
 */

// Load environment variables from .env file
$dotenv = Dotenv\Dotenv::createUnsafeImmutable(dirname(__DIR__));
$dotenv->safeLoad();

$db = require __DIR__ . '/db.php';
$params = require __DIR__ . '/params.php';

$config = [
    'id' => 'news-detail-api-console',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'controllerNamespace' => 'app\commands',
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm' => '@vendor/npm-asset',
    ],
    'components' => [
        'db' => $db,
        'cache' => [
            'class' => 'yii\caching\FileCache',
        ],
        'log' => [
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
    ],
    'params' => $params,
];

return $config;
