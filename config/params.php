<?php
/**
 * =============================================================================
 * APPLICATION PARAMETERS
 * =============================================================================
 *
 * Centralized, data-driven parameters for the application.
 * All configurable values are read from environment variables.
 * No hardcoded values — everything is externally configurable.
 *
 * @see config/web.php  Uses these params via Yii::$app->params['key']
 * =============================================================================
 */

return [
    // -------------------------------------------------------------------------
    // Rate Limiter Settings
    // -------------------------------------------------------------------------
    'rateLimiter.maxRequests' => (int) ($_SERVER['RATE_LIMIT_REQUESTS'] ?? $_ENV['RATE_LIMIT_REQUESTS'] ?? 100),
    'rateLimiter.perSeconds' => (int) ($_SERVER['RATE_LIMIT_PERIOD'] ?? $_ENV['RATE_LIMIT_PERIOD'] ?? 600),

    // -------------------------------------------------------------------------
    // Database Table Names (data-driven, no hardcoding in repositories)
    // -------------------------------------------------------------------------
    'tables.news' => 'news',
];
