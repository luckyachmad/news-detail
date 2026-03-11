<?php

namespace Tests\Unit;

use Yii;
use yii\web\Application;
use yii\web\Request;
use yii\web\Response;
use yii\caching\ArrayCache;
use yii\base\Controller;
use yii\base\Action;
use app\filters\RateLimiterFilter;
use yii\web\TooManyRequestsHttpException;

class RateLimiterFilterTest extends \Codeception\Test\Unit
{
    protected function _before()
    {
        if (\Yii::$app === null) {
            $config = require __DIR__ . '/../../config/web.php';
            unset($config['components']['log']);
            new Application($config);
        }

        // Mock cache for predictable test
        Yii::$app->set('cache', new ArrayCache());

        // Mock request to return a consistent IP
        $request = $this->getMockBuilder(Request::class)
            ->onlyMethods(['getUserIP'])
            ->getMock();
        $request->method('getUserIP')->willReturn('127.0.0.1');
        Yii::$app->set('request', $request);

        // Reset response
        Yii::$app->set('response', new Response());
    }

    protected function _after()
    {
        Yii::$app = null;
    }

    public function testFirstRequestWithinLimit()
    {
        $filter = new RateLimiterFilter(['maxRequests' => 2, 'perSeconds' => 60]);
        $action = new Action('test', new Controller('test', Yii::$app));

        $result = $filter->beforeAction($action);

        $this->assertTrue($result);
        $this->assertEquals(2, Yii::$app->response->headers->get('X-Rate-Limit-Limit'));
        $this->assertEquals(1, Yii::$app->response->headers->get('X-Rate-Limit-Remaining'));
        $this->assertNotNull(Yii::$app->response->headers->get('X-Rate-Limit-Reset'));
    }

    public function testRequestAtExactlyTheLimit()
    {
        $filter = new RateLimiterFilter(['maxRequests' => 2, 'perSeconds' => 60]);
        $action = new Action('test', new Controller('test', Yii::$app));

        // Request 1
        $filter->beforeAction($action);

        // Request 2 (Exactly at limit)
        $result = $filter->beforeAction($action);

        $this->assertTrue($result);
        $this->assertEquals(0, Yii::$app->response->headers->get('X-Rate-Limit-Remaining'));
    }

    public function testRequestExceedingLimitThrowsException()
    {
        $filter = new RateLimiterFilter(['maxRequests' => 2, 'perSeconds' => 60]);
        $action = new Action('test', new Controller('test', Yii::$app));

        $filter->beforeAction($action); // 1st
        $filter->beforeAction($action); // 2nd

        $this->expectException(TooManyRequestsHttpException::class);
        $filter->beforeAction($action); // 3rd - exceeding limit
    }

    public function testRequestsAfterWindowReset()
    {
        $filter = new RateLimiterFilter(['maxRequests' => 2, 'perSeconds' => 1]); // window is 1 second
        $action = new Action('test', new Controller('test', Yii::$app));

        $filter->beforeAction($action); // 1st
        $filter->beforeAction($action); // 2nd (0 remaining)

        // Wait for the window to definitely reset
        sleep(2);

        // Should pass through and counter reset
        $result = $filter->beforeAction($action); // 3rd request after reset

        $this->assertTrue($result);
        $this->assertEquals(1, Yii::$app->response->headers->get('X-Rate-Limit-Remaining'));
    }
}
