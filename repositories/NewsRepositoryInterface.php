<?php
/**
 * =============================================================================
 * NEWS REPOSITORY INTERFACE
 * =============================================================================
 *
 * Defines the contract for news data access operations.
 * This interface enables loose coupling — controllers and services depend
 * on this abstraction rather than a concrete implementation.
 *
 * Benefits:
 *   - Easy to swap data source (e.g., PostgreSQL → MySQL → API)
 *   - Enables mock/stub injection for unit testing
 *   - Follows Dependency Inversion Principle (SOLID)
 *
 * @package app\repositories
 * @see     app\repositories\NewsRepository  Concrete implementation
 * @see     config/web.php                   DI container binding
 * =============================================================================
 */

namespace app\repositories;

/**
 * Interface NewsRepositoryInterface
 *
 * Contract for accessing news articles from any data source.
 * All methods should be stateless and return plain arrays (not ActiveRecord).
 *
 * @package app\repositories
 */
interface NewsRepositoryInterface
{
    /**
     * Find a single news article by its URL slug.
     *
     * Expected return format (associative array):
     * ```php
     * [
     *     'id'         => 1,
     *     'title'      => 'Article Title',
     *     'slug'       => 'article-title',
     *     'content'    => 'Full content...',
     *     'author'     => 'Author Name',
     *     'created_at' => '2026-03-10 00:00:00',
     * ]
     * ```
     *
     * @param  string     $slug The URL-friendly slug identifier
     * @return array|null       News article data as associative array, or null if not found
     */
    public function findBySlug(string $slug): ?array;
}
