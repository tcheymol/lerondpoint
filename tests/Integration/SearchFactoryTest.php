<?php

namespace App\Tests\Integration;

use App\Domain\Search\SearchFactory;
use App\Repository\TrackTagRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class SearchFactoryTest extends KernelTestCase
{
    private SearchFactory $factory;

    protected function setUp(): void
    {
        $this->factory = self::getContainer()->get(SearchFactory::class);
    }

    public function testUnknownIdsAreIgnored(): void
    {
        $search = $this->factory->create(['tags' => '999999,abc']);

        $this->assertCount(0, $search->tags);
        $this->assertSame(['sortBy' => $search->sortBy], $search->toParamsArray());
    }

    public function testRoundTripsParams(): void
    {
        $tag = self::getContainer()->get(TrackTagRepository::class)->findOneBy([]);
        $this->assertNotNull($tag);

        $search = $this->factory->create(['q' => 'vélo', 'location' => 'Lyon', 'tags' => (string) $tag->getId(), 'ignored' => ['x']]);

        $this->assertSame('vélo', $search->text);
        $this->assertFalse($search->isEmpty());
        $this->assertSame((string) $tag->getId(), $search->toParamsArray()['tags']);
    }

    public function testEmptySearch(): void
    {
        $this->assertTrue($this->factory->create([])->isEmpty());
    }
}
