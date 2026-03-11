<?php
/**
 * =============================================================================
 * API NEWS CONTROLLER
 * =============================================================================
 *
 * REST API controller for news article endpoints.
 * Handles HTTP request/response and delegates to NewsService for business logic.
 *
 * Endpoint:
 *   GET /api/news/view?slug=judul-berita
 *
 * Response Format (JSON):
 *   Success (200):
 *     { "success": true, "data": { "id": 1, "title": "...", ... } }
 *
 *   Not Found (404):
 *     { "success": false, "message": "News article not found." }
 *
 *   Missing Parameter (422):
 *     { "success": false, "message": "The slug parameter is required." }
 *
 *   Rate Limited (429):
 *     { "success": false, "message": "Too many requests..." }
 *
 * Design:
 *   - Extends yii\rest\Controller for JSON response handling
 *   - Uses RateLimiterFilter for IP-based rate limiting
 *   - Depends on NewsService (injected via constructor, loose coupling)
 *   - All messages come from ApiMessages constants (data-driven)
 *   - Only accepts GET requests (enforced by URL rule in config/web.php)
 *
 * @package app\controllers
 * @see     app\services\NewsService
 * @see     app\filters\RateLimiterFilter
 * @see     app\config\constants\ApiMessages
 * =============================================================================
 */

namespace app\controllers;

use Yii;
use yii\rest\Controller;
use yii\web\Response;
use app\services\NewsService;
use app\filters\RateLimiterFilter;
use app\config\constants\ApiMessages;

/**
 * Class ApiNewsController
 *
 * Handles the /api/news/* endpoints.
 * Controller ID: 'api-news' (mapped from URL 'api/news/view' in config/web.php).
 *
 * @package app\controllers
 */
class ApiNewsController extends Controller
{
    /**
     * @var NewsService Business logic service (injected via DI constructor)
     */
    private NewsService $newsService;

    /**
     * ApiNewsController constructor.
     *
     * @param string      $id           Controller ID
     * @param \yii\base\Module $module  The module this controller belongs to
     * @param NewsService $newsService  Business logic service (auto-injected by Yii2 DI)
     * @param array       $config       Name-value pairs for initializing object properties
     */
    public function __construct(
        string $id,
        \yii\base\Module $module,
        NewsService $newsService,
        array $config = []
    ) {
        $this->newsService = $newsService;
        parent::__construct($id, $module, $config);
    }

    /**
     * Configures controller behaviors.
     *
     * Behaviors applied:
     *   1. Content Negotiator — forces JSON response format
     *   2. Rate Limiter       — IP-based request throttling (configurable via .env)
     *
     * @return array Behavior configurations
     */
    public function behaviors(): array
    {
        $behaviors = parent::behaviors();

        // Ensure JSON response format
        $behaviors['contentNegotiator'] = [
            'class' => \yii\filters\ContentNegotiator::class,
            'formats' => [
                'application/json' => Response::FORMAT_JSON,
            ],
        ];

        // IP-based rate limiter with configurable limits from .env
        $behaviors['rateLimiter'] = [
            'class' => RateLimiterFilter::class,
            'maxRequests' => Yii::$app->params['rateLimiter.maxRequests'],
            'perSeconds' => Yii::$app->params['rateLimiter.perSeconds'],
        ];

        // Ensure only GET requests are allowed
        $behaviors['verbs'] = [
            'class' => \yii\filters\VerbFilter::class,
            'actions' => [
                'view' => ['GET'],
            ],
        ];

        // Remove default authenticator — this is a public API
        unset($behaviors['authenticator']);

        return $behaviors;
    }

    /**
     * GET /api/news/view?slug=judul-berita
     *
     * Retrieves a single news article by its URL slug.
     *
     * Query Parameters:
     *   - slug (string, required): The URL-friendly article identifier
     *
     * Response Codes:
     *   - 200: Article found and returned
     *   - 404: No article matching the slug
     *   - 422: Missing or invalid slug parameter
     *   - 429: Rate limit exceeded (handled by RateLimiterFilter)
     *
     * @return array JSON response with success status and data/message
     */
    public function actionView(): array
    {
        $slug = Yii::$app->request->get('slug');

        // ---------------------------------------------------------------
        // Validate: slug parameter must be present and non-empty
        // ---------------------------------------------------------------
        if ($slug === null) {
            Yii::$app->response->statusCode = 422;
            return [
                'success' => false,
                'message' => ApiMessages::SLUG_REQUIRED,
            ];
        }

        if (trim($slug) === '') {
            Yii::$app->response->statusCode = 422;
            return [
                'success' => false,
                'message' => ApiMessages::SLUG_INVALID,
            ];
        }

        // ---------------------------------------------------------------
        // Delegate to service layer for business logic
        // ---------------------------------------------------------------
        $news = $this->newsService->getNewsBySlug($slug);

        if ($news === null) {
            Yii::$app->response->statusCode = 404;
            return [
                'success' => false,
                'message' => ApiMessages::NEWS_NOT_FOUND,
            ];
        }

        // ---------------------------------------------------------------
        // Success response
        // ---------------------------------------------------------------
        Yii::$app->response->statusCode = 200;
        return [
            'success' => true,
            'data' => $news,
        ];
    }
}
