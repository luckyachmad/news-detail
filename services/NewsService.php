<?php
/**
 * =============================================================================
 * NEWS SERVICE (BUSINESS LOGIC LAYER)
 * =============================================================================
 *
 * Contains business logic for news article operations.
 * Acts as an intermediary between the Controller and Repository layers.
 *
 * Design decisions:
 *   - Depends on NewsRepositoryInterface (not concrete class) → loose coupling
 *   - Handles input validation and sanitization
 *   - Keeps controller thin — all logic lives here
 *   - Easy to unit test with mock repository
 *
 * Architecture flow:
 *   Controller → NewsService → NewsRepositoryInterface → Database
 *
 * @package app\services
 * @see     app\repositories\NewsRepositoryInterface
 * @see     app\controllers\ApiNewsController
 * =============================================================================
 */

namespace app\services;

use app\repositories\NewsRepositoryInterface;

/**
 * Class NewsService
 *
 * Business logic service for news article retrieval.
 * Injected into controllers via DI constructor injection.
 *
 * @package app\services
 */
class NewsService
{
    /**
     * @var NewsRepositoryInterface The data access layer (injected, not hardcoded)
     */
    private NewsRepositoryInterface $repository;

    /**
     * NewsService constructor.
     *
     * @param NewsRepositoryInterface $repository Data access layer, injected via DI container
     *
     * @example
     * ```php
     * // Automatic DI injection (configured in config/web.php):
     * $service = Yii::$container->get(NewsService::class);
     *
     * // Manual injection (e.g., in tests):
     * $mockRepo = $this->createMock(NewsRepositoryInterface::class);
     * $service  = new NewsService($mockRepo);
     * ```
     */
    public function __construct(NewsRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Retrieve a news article by its URL slug.
     *
     * Performs input validation before delegating to the repository:
     *   1. Checks that slug is not empty/whitespace
     *   2. Trims the slug to remove accidental whitespace
     *   3. Delegates to repository for database lookup
     *
     * @param  string     $slug The URL-friendly slug identifier
     * @return array|null       News article data, or null if not found or invalid slug
     *
     * @example
     * ```php
     * $service = new NewsService($repository);
     *
     * // Valid slug:
     * $news = $service->getNewsBySlug('judul-berita');
     * // Returns: ['id' => 1, 'title' => '...', ...] or null
     *
     * // Empty/invalid slug:
     * $news = $service->getNewsBySlug('');
     * // Returns: null (short-circuits, no DB query)
     * ```
     */
    public function getNewsBySlug(string $slug): ?array
    {
        // Trim whitespace and validate
        $slug = trim($slug);

        // Short-circuit: empty or whitespace-only slug → no DB query needed
        if ($slug === '') {
            return null;
        }

        return $this->repository->findBySlug($slug);
    }
}
