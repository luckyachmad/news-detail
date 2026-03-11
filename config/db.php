<?php
/**
 * =============================================================================
 * DATABASE CONFIGURATION
 * =============================================================================
 *
 * Configures the database connection for the news-detail-api.
 * Reads credentials from environment variables (.env).
 *
 * @see https://www.yiiframework.com/doc/guide/2.0/en/db-dao
 * =============================================================================
 */

return [
    'class' => 'yii\db\Connection',
    'dsn' => $_SERVER['DB_DSN'] ?? $_ENV['DB_DSN'] ?? getenv('DB_DSN') ?: 'pgsql:host=localhost;port=5432;dbname=news_db',
    'username' => $_SERVER['DB_USERNAME'] ?? $_ENV['DB_USERNAME'] ?? getenv('DB_USERNAME') ?: 'postgres',
    'password' => $_SERVER['DB_PASSWORD'] ?? $_ENV['DB_PASSWORD'] ?? getenv('DB_PASSWORD') ?: '',
    'charset' => $_SERVER['DB_CHARSET'] ?? $_ENV['DB_CHARSET'] ?? getenv('DB_CHARSET') ?: 'utf8',
    'tablePrefix' => $_SERVER['DB_TABLE_PREFIX'] ?? $_ENV['DB_TABLE_PREFIX'] ?? getenv('DB_TABLE_PREFIX') ?: '',

    // Schema cache options (for production)
    //'enableSchemaCache' => true,
    //'schemaCacheDuration' => 60,
    //'schemaCache' => 'cache',
];
