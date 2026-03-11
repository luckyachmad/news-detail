<?php

namespace Tests\Unit;

use Yii;
use app\services\NewsService;
use app\repositories\NewsRepositoryInterface;

class NewsServiceTest extends \Codeception\Test\Unit
{
    public function testGetNewsBySlugWithValidSlugRepoReturnsData()
    {
        $mockRepo = $this->createMock(NewsRepositoryInterface::class);
        $mockRepo->expects($this->once())
            ->method('findBySlug')
            ->with('valid-slug')
            ->willReturn(['id' => 1, 'slug' => 'valid-slug', 'title' => 'Valid News']);

        $service = new NewsService($mockRepo);
        $result = $service->getNewsBySlug('valid-slug');

        $this->assertIsArray($result);
        $this->assertEquals('valid-slug', $result['slug']);
    }

    public function testGetNewsBySlugWithValidSlugRepoReturnsNull()
    {
        $mockRepo = $this->createMock(NewsRepositoryInterface::class);
        $mockRepo->expects($this->once())
            ->method('findBySlug')
            ->with('valid-slug-not-found')
            ->willReturn(null);

        $service = new NewsService($mockRepo);
        $result = $service->getNewsBySlug('valid-slug-not-found');

        $this->assertNull($result);
    }

    public function testGetNewsBySlugWithEmptySlugShortCircuits()
    {
        $mockRepo = $this->createMock(NewsRepositoryInterface::class);
        $mockRepo->expects($this->never())
            ->method('findBySlug');

        $service = new NewsService($mockRepo);
        $result = $service->getNewsBySlug('');

        $this->assertNull($result);
    }

    public function testGetNewsBySlugWithWhitespaceOnlySlug()
    {
        $mockRepo = $this->createMock(NewsRepositoryInterface::class);
        $mockRepo->expects($this->never())
            ->method('findBySlug');

        $service = new NewsService($mockRepo);
        $result = $service->getNewsBySlug('   ');

        $this->assertNull($result);
    }
}
