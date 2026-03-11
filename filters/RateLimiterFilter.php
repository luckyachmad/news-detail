<?php
/**
 * =============================================================================
 * IP-BASED RATE LIMITER FILTER
 * =============================================================================
 *
 * Custom ActionFilter that limits API requests per IP address.
 * Uses Yii2's cache component to track request counts per time window.
 *
 * This is a simplified alternative to Yii2's built-in RateLimitInterface
 * which requires a User model with authentication. This filter works for
 * public APIs without authentication.
 *
 * Configuration (via .env → params.php → DI or controller behaviors):
 *   - maxRequests : Maximum allowed requests per time window (default: 100)
 *   - perSeconds  : Time window in seconds (default: 600 = 10 minutes)
 *
 * HTTP Response Headers (RFC 6585 compliant):
 *   - X-Rate-Limit-Limit     : Maximum requests allowed
 *   - X-Rate-Limit-Remaining : Remaining requests in current window
 *   - X-Rate-Limit-Reset     : Unix timestamp when the window resets
 *
 * On limit exceeded → throws TooManyRequestsHttpException (HTTP 429)
 *
 * @package app\filters
 * @see     https://www.yiiframework.com/doc/api/2.0/yii-base-actionfilter
 * @see     https://tools.ietf.org/html/rfc6585#section-4
 * =============================================================================
 */

namespace app\filters;

use Yii;
use yii\base\ActionFilter;
use yii\web\TooManyRequestsHttpException;
use app\config\constants\ApiMessages;

/**
 * Class RateLimiterFilter
 *
 * IP-based rate limiter using cache storage.
 * Attach this filter to controller behaviors to protect API endpoints.
 *
 * @package app\filters
 *
 * @example
 * ```php
 * // In controller behaviors():
 * return [
 *     'rateLimiter' => [
 *         'class'       => RateLimiterFilter::class,
 *         'maxRequests' => Yii::$app->params['rateLimiter.maxRequests'],
 *         'perSeconds'  => Yii::$app->params['rateLimiter.perSeconds'],
 *     ],
 * ];
 * ```
 */
class RateLimiterFilter extends ActionFilter
{
    /**
     * @var int Maximum number of requests allowed within the time window.
     *          Read from Yii::$app->params['rateLimiter.maxRequests'].
     */
    public int $maxRequests = 100;

    /**
     * @var int Time window duration in seconds.
     *          Read from Yii::$app->params['rateLimiter.perSeconds'].
     */
    public int $perSeconds = 600;

    /**
     * Pre-action hook: checks rate limit before the controller action executes.
     *
     * Algorithm:
     *   1. Get client IP address
     *   2. Build cache key: "rate_limit_{ip}"
     *   3. Load current allowance from cache (or initialize if first request)
     *   4. Check if time window has expired → reset if needed
     *   5. Decrement allowance counter
     *   6. Set rate limit response headers
     *   7. If allowance < 0 → throw 429 exception
     *
     * @param  \yii\base\Action $action The action being executed
     * @return bool                     True if the request should proceed
     * @throws TooManyRequestsHttpException If rate limit is exceeded
     */
    public function beforeAction($action): bool
    {
        $ip = Yii::$app->request->getUserIP();
        $cacheKey = 'rate_limit_' . $ip;
        $cache = Yii::$app->cache;
        $now = time();

        // Load current rate limit state from cache
        $rateData = $cache->get($cacheKey);

        if ($rateData === false) {
            // First request from this IP — initialize
            $rateData = [
                'allowance' => $this->maxRequests - 1,
                'timestamp' => $now,
            ];
        }
        else {
            // Calculate time elapsed since last check
            $elapsed = $now - $rateData['timestamp'];

            // If time window has expired, reset the counter
            if ($elapsed >= $this->perSeconds) {
                $rateData = [
                    'allowance' => $this->maxRequests - 1,
                    'timestamp' => $now,
                ];
            }
            else {
                // Decrement allowance
                $rateData['allowance']--;
            }
        }

        // Persist updated rate data to cache (expires after window duration)
        $cache->set($cacheKey, $rateData, $this->perSeconds);

        // Calculate reset timestamp
        $resetAt = $rateData['timestamp'] + $this->perSeconds;
        $remaining = max(0, $rateData['allowance']);

        // Set informational rate limit headers
        $response = Yii::$app->response;
        $response->headers->set('X-Rate-Limit-Limit', $this->maxRequests);
        $response->headers->set('X-Rate-Limit-Remaining', $remaining);
        $response->headers->set('X-Rate-Limit-Reset', $resetAt);

        // If allowance is negative, rate limit has been exceeded
        if ($rateData['allowance'] < 0) {
            throw new TooManyRequestsHttpException(ApiMessages::RATE_LIMIT_EXCEEDED);
        }

        return parent::beforeAction($action);
    }
}
