<?php
/**
 * =============================================================================
 * API RESPONSE MESSAGES (CENTRALIZED CONSTANTS)
 * =============================================================================
 *
 * All user-facing API response messages are defined here in one place.
 * This ensures:
 *   - No hardcoded strings scattered across controllers/services
 *   - Easy translation/localization in the future
 *   - Consistent messaging across all API endpoints
 *   - Data-driven approach — all text is configurable
 *
 * Usage:
 *   use app\config\constants\ApiMessages;
 *   return ['message' => ApiMessages::NEWS_NOT_FOUND];
 *
 * @package app\config\constants
 * =============================================================================
 */

namespace app\config\constants;

/**
 * Class ApiMessages
 *
 * Centralized store for all API response messages.
 * Grouped by feature area for easy navigation.
 */
final class ApiMessages
{
    // -------------------------------------------------------------------------
    // NEWS ENDPOINT MESSAGES
    // -------------------------------------------------------------------------

    /** @var string Success message when news article is found */
    const NEWS_FOUND = 'News article retrieved successfully.';

    /** @var string Error message when news article is not found by slug */
    const NEWS_NOT_FOUND = 'News article not found.';

    /** @var string Error message when required slug parameter is missing */
    const SLUG_REQUIRED = 'The "slug" query parameter is required.';

    /** @var string Error message when slug parameter is empty or invalid */
    const SLUG_INVALID = 'The "slug" query parameter must be a non-empty string.';

    // -------------------------------------------------------------------------
    // RATE LIMITER MESSAGES
    // -------------------------------------------------------------------------

    /** @var string Error message when rate limit is exceeded */
    const RATE_LIMIT_EXCEEDED = 'Too many requests. Please try again later.';

    // -------------------------------------------------------------------------
    // GENERAL API MESSAGES
    // -------------------------------------------------------------------------

    /** @var string Generic internal server error */
    const INTERNAL_ERROR = 'An unexpected error occurred. Please try again later.';

    /** @var string Method not allowed */
    const METHOD_NOT_ALLOWED = 'This endpoint only accepts GET requests.';

    /**
     * Private constructor to prevent instantiation.
     * This class should only be used for its constants.
     */
    private function __construct()
    {
    }
}
