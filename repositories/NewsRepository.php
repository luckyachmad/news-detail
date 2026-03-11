<?php
/**
 * =============================================================================
 * NEWS REPOSITORY (QUERY BUILDER IMPLEMENTATION)
 * =============================================================================
 *
 * Concrete implementation of NewsRepositoryInterface using Yii2 Query Builder.
 * This class handles all direct database access for news articles.
 *
 * Design decisions:
 *   - Uses yii\db\Query (Query Builder) instead of ActiveRecord
 *   - Table name is read from application params (data-driven, no hardcoding)
 *   - Database connection is injected via constructor (loose coupling)
 *   - Returns plain associative arrays, not model objects
 *
 * @package app\repositories
 * @see     app\repositories\NewsRepositoryInterface
 * @see     https://www.yiiframework.com/doc/guide/2.0/en/db-query-builder
 * =============================================================================
 */

namespace app\repositories;

use Yii;
use yii\db\Connection;
use yii\db\Query;

/**
 * Class NewsRepository
 *
 * Accesses the news table via Yii2 Query Builder.
 * Bound to NewsRepositoryInterface in the DI container (config/web.php).
 *
 * @package app\repositories
 */
class NewsRepository implements NewsRepositoryInterface
{
    /**
     * @var Connection Database connection instance
     */
    private Connection $db;

    /**
     * @var string The news table name (read from app params, data-driven)
     */
    private string $tableName;

    /**
     * NewsRepository constructor.
     *
     * @param mixed|null $db             Optional database connection or ID.
     *                                   Defaults to Yii::$app->db if not provided.
     * @param string|null     $tableName Optional table name override.
     *                                   Defaults to Yii::$app->params['tables.news'].
     */
    public function __construct($db = null, ?string $tableName = null)
    {
        $this->db = $db instanceof Connection ? $db : Yii::$app->db;
        $this->tableName = $tableName ?? Yii::$app->params['tables.news'] ?? 'news';
    }

    /**
     * Find a single news article by its URL slug using Query Builder.
     *
     * SQL equivalent:
     *   SELECT id, title, slug, content, author, created_at
     *   FROM news
     *   WHERE slug = :slug
     *   LIMIT 1
     *
     * @param  string     $slug The URL-friendly slug identifier
     * @return array|null       News article data as associative array, or null if not found
     *
     * @example
     * ```php
     * $repo   = new NewsRepository();
     * $result = $repo->findBySlug('judul-berita');
     * // Returns: ['id' => 1, 'title' => '...', ...] or null
     * ```
     */
    public function findBySlug(string $slug): ?array
    {
        // Guard clause: empty slug should return null immediately
        if (trim($slug) === '') {
            return null;
        }

        $result = (new Query())
            ->select(['id', 'title', 'slug', 'content', 'author', 'created_at'])
            ->from($this->tableName)
            ->where(['slug' => $slug])
            ->limit(1)
            ->one($this->db);

        // Query Builder returns false when no record found
        return $result === false ? null : $result;
    }
}
