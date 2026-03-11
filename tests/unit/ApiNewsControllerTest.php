<?php

namespace Tests\Unit;

use Yii;
use yii\web\Application;
use yii\db\Connection;
use app\controllers\ApiNewsController;
use yii\web\MethodNotAllowedHttpException;
use yii\web\TooManyRequestsHttpException;
use yii\caching\ArrayCache;

class ApiNewsControllerTest extends \Codeception\Test\Unit
{
    private string $dbPath;

    protected function _before()
    {
        $this->dbPath = __DIR__ . '/../_output/test_controller.sqlite';

        if (file_exists($this->dbPath)) {
            unlink($this->dbPath);
        }


        if (\Yii::$app === null) {
            $config = require __DIR__ . '/../../config/web.php';
            unset($config['components']['log']);
            new Application($config);
        }

        // Mock cache for rate limiter
        Yii::$app->set('cache', new ArrayCache());

        // Override DB
        $db = new Connection([
            'dsn' => 'sqlite:' . $this->dbPath,
            'charset' => 'utf8',
        ]);
        Yii::$app->set('db', $db);

        Yii::$container->set(\yii\db\Connection::class, $db);
        Yii::$container->set(\app\repositories\NewsRepositoryInterface::class, function () use ($db) {
            return new \app\repositories\NewsRepository($db);
        });

        $db->createCommand()->createTable('news', [
            'id' => $db->getSchema()->createColumnSchemaBuilder('pk'),
            'title' => $db->getSchema()->createColumnSchemaBuilder('string', 255)->notNull(),
            'slug' => $db->getSchema()->createColumnSchemaBuilder('string', 255)->notNull()->unique(),
            'content' => $db->getSchema()->createColumnSchemaBuilder('text')->notNull(),
            'author' => $db->getSchema()->createColumnSchemaBuilder('string', 255)->notNull(),
            'created_at' => $db->getSchema()->createColumnSchemaBuilder('timestamp')->defaultExpression('CURRENT_TIMESTAMP'),
        ])->execute();

        $db->createCommand()->insert('news', [
            'title' => 'Test News 1',
            'slug' => 'test-news-1',
            'content' => 'Content 1',
            'author' => 'Author 1',
        ])->execute();

        Yii::$app->set('response', ['class' => \yii\web\Response::class]);
    }

    protected function _after()
    {
        Yii::$app->db->close();

        if (file_exists($this->dbPath)) {
            unlink($this->dbPath);
        }

        Yii::$app = null;
    }

    public function testViewSuccess()
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        Yii::$app->request->setQueryParams(['slug' => 'test-news-1']);

        $controller = Yii::createObject(ApiNewsController::class, ['api-news', Yii::$app]);
        $result = $controller->runAction('view');

        $this->assertEquals(200, Yii::$app->response->statusCode);
        $this->assertTrue($result['success']);
        $this->assertEquals('test-news-1', $result['data']['slug']);
        $this->assertEquals('Test News 1', $result['data']['title']);
    }

    public function testViewNotFound()
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        Yii::$app->request->setQueryParams(['slug' => 'non-existent-slug']);

        $controller = Yii::createObject(ApiNewsController::class, ['api-news', Yii::$app]);
        $result = $controller->runAction('view');

        $this->assertEquals(404, Yii::$app->response->statusCode);
        $this->assertFalse($result['success']);
        $this->assertEquals('News article not found.', $result['message']);
    }

    public function testViewMissingSlug()
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        Yii::$app->request->setQueryParams([]);

        $controller = Yii::createObject(ApiNewsController::class, ['api-news', Yii::$app]);
        $result = $controller->runAction('view');

        $this->assertEquals(422, Yii::$app->response->statusCode);
        $this->assertFalse($result['success']);
        $this->assertEquals('The "slug" query parameter is required.', $result['message']);
    }

    public function testViewEmptySlug()
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        Yii::$app->request->setQueryParams(['slug' => '   ']);

        $controller = Yii::createObject(ApiNewsController::class, ['api-news', Yii::$app]);
        $result = $controller->runAction('view');

        $this->assertEquals(422, Yii::$app->response->statusCode);
        $this->assertFalse($result['success']);
    }

    public function testViewWrongMethodPost()
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        Yii::$app->request->setQueryParams(['slug' => 'test-news-1']);

        $controller = Yii::createObject(ApiNewsController::class, ['api-news', Yii::$app]);

        $this->expectException(\yii\web\MethodNotAllowedHttpException::class);
        $controller->runAction('view');
    }

    public function testViewRateLimitExceeded()
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        Yii::$app->request->setQueryParams(['slug' => 'test-news-1']);

        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';

        $controller = Yii::createObject(ApiNewsController::class, ['api-news', Yii::$app]);

        Yii::$app->params['rateLimiter.maxRequests'] = 2;
        Yii::$app->params['rateLimiter.perSeconds'] = 60;

        $controller->runAction('view'); // 1st
        $controller->runAction('view'); // 2nd

        $this->expectException(\yii\web\TooManyRequestsHttpException::class);
        $controller->runAction('view'); // 3rd, throws ToManyRequests
    }

    public function testResponseContentTypeJson()
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        Yii::$app->request->setQueryParams(['slug' => 'test-news-1']);

        $controller = Yii::createObject(ApiNewsController::class, ['api-news', Yii::$app]);
        $controller->runAction('view');

        $this->assertEquals(200, Yii::$app->response->statusCode);
        $this->assertEquals(\yii\web\Response::FORMAT_JSON, Yii::$app->response->format);
    }
}
