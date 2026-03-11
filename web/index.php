<?php
/**
 * =============================================================================
 * WEB APPLICATION ENTRY POINT
 * =============================================================================
 *
 * This is the main entry script for the Yii2 web application.
 * It loads the autoloader, defines environment constants, loads config,
 * and runs the application.
 *
 * @see https://www.yiiframework.com/doc/guide/2.0/en/start-installation
 * =============================================================================
 */

// Composer autoloader
require __DIR__ . '/../vendor/autoload.php';

// Load environment variables early
$dotenv = Dotenv\Dotenv::createUnsafeImmutable(dirname(__DIR__));
$dotenv->safeLoad();


// Yii2 framework bootstrap
require __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';

// ---------------------------------------------------------------------------
// Environment constants — controlled via .env, defaults to production
// ---------------------------------------------------------------------------
defined('YII_DEBUG') or define('YII_DEBUG', filter_var($_ENV['YII_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN));
defined('YII_ENV') or define('YII_ENV', $_ENV['YII_ENV'] ?? 'prod');

// Load application configuration
$config = require __DIR__ . '/../config/web.php';


// Create and run the application
(new yii\web\Application($config))->run();
