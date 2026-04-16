<?php

declare(strict_types=1);

namespace AppTest\Events\Infrastructure\Adapters;

use App\Events\Domain\Models\Currency;
use App\Events\Domain\Models\DateRange;
use App\Events\Domain\Models\DistributionChannel;
use App\Events\Domain\Models\Event;
use App\Events\Domain\Models\Plan;
use App\Events\Domain\Models\Price;
use App\Events\Domain\Models\PriceRange;
use App\Events\Infrastructure\Adapters\EventSolrAdapter;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class EventSolrAdapterTest extends TestCase
{
    public function testMapConvertsEventPlansIntoSolrDocuments(): void
    {
        $schedule = new DateRange(
            new DateTimeImmutable('2026-04-14T10:00:00Z'),
            new DateTimeImmutable('2026-04-14T12:00:00Z'),
        );
        $price = new Price(5000, new Currency('EUR'));
        $priceRange = new PriceRange($price, $price);

        $planStub = $this->createStub(Plan::class);
        $planStub->method('planId')->willReturn('12345');
        $planStub->method('schedule')->willReturn($schedule);
        $planStub->method('priceRange')->willReturn($priceRange);

        $eventStub = $this->createStub(Event::class);
        $eventStub->method('title')->willReturn('Summer Festival');
        $eventStub->method('channel')->willReturn(DistributionChannel::Public);
        $eventStub->method('isPublic')->willReturn(true);
        $eventStub->method('plans')->willReturn([$planStub]);

        $adapter = new EventSolrAdapter();
        $result = $adapter->map($eventStub);

        $this->assertCount(1, $result);
        $doc = $result[0];

        $this->assertEquals('Summer Festival', $doc['title']);
        $this->assertEquals('public', $doc['channel']);
        $this->assertTrue($doc['isOnline']);
        $this->assertEquals('2026-04-14T10:00:00Z', $doc['startDate']);
        $this->assertEquals('2026-04-14T12:00:00Z', $doc['endDate']);
        $this->assertEquals(50.0, $doc['minPrice']);
        $this->assertEquals(50.0, $doc['maxPrice']);
        $this->assertEquals('EUR', $doc['currency']);
        $this->assertEquals('827ccb0e-ea8a-706c-4c34-a16891f84e7b', $doc['id']);

        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/',
            $doc['lastUpdate']
        );
    }
}
