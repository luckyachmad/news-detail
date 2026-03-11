<?php

namespace Tests\Unit;

use Yii;
use app\repositories\NewsRepository;
use yii\db\Connection;

class NewsRepositoryTest extends \Codeception\Test\Unit
{
    private string $dbPath;

    protected function _before()
    {
        $this->dbPath = __DIR__ . '/../_output/test_repo.sqlite';

        if (file_exists($this->dbPath)) {
            unlink($this->dbPath);
        }


        if (\Yii::$app === null) {
            $config = require __DIR__ . '/../../config/web.php';
            // Disable actual application logging during tests
            unset($config['components']['log']);
            new \yii\web\Application($config);
        }

        $db = new Connection([
            'dsn' => 'sqlite:' . $this->dbPath,
            'charset' => 'utf8',
        ]);
        Yii::$app->set('db', $db);

        $db->createCommand()->createTable('news', [
            'id' => $db->getSchema()->createColumnSchemaBuilder('pk'),
            'title' => $db->getSchema()->createColumnSchemaBuilder('string', 255)->notNull(),
            'slug' => $db->getSchema()->createColumnSchemaBuilder('string', 255)->notNull()->unique(),
            'content' => $db->getSchema()->createColumnSchemaBuilder('text')->notNull(),
            'author' => $db->getSchema()->createColumnSchemaBuilder('string', 255)->notNull(),
            'created_at' => $db->getSchema()->createColumnSchemaBuilder('timestamp')->defaultExpression('CURRENT_TIMESTAMP'),
        ])->execute();

        $db->createCommand()->insert('news', [
            'title' => 'Test News',
            'slug' => 'valid-existing-slug',
            'content' => 'Content 1',
            'author' => 'Author 1',
        ])->execute();
    }

    protected function _after()
    {
        Yii::$app->db->close();

        if (file_exists($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testFindBySlugWithValidExistingSlug()
    {
        $repo = new NewsRepository();
        $result = $repo->findBySlug('valid-existing-slug');

        $this->assertIsArray($result);
        $this->assertEquals('valid-existing-slug', $result['slug']);
        $this->assertEquals('Test News', $result['title']);
    }

    public function testFindBySlugWithNonExistentSlug()
    {
        $repo = new NewsRepository();
        $result = $repo->findBySlug('non-existent-slug');

        $this->assertNull($result);
    }

    public function testFindBySlugWithEmptyString()
    {
        $repo = new NewsRepository();
        $result = $repo->findBySlug('');

        $this->assertNull($result);
    }
}
