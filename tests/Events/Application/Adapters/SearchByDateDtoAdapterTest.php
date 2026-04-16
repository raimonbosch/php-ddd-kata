<?php

declare(strict_types=1);

namespace AppTest\Events\Application\Adapters;

use App\Events\Application\Adapters\SearchByDateDtoAdapter;
use App\Events\Application\Dtos\EventDataDto;
use App\Events\Application\Dtos\SearchByDateResponse;
use App\Events\Domain\Models\Currency;
use App\Events\Domain\Models\DateRange;
use App\Events\Domain\Models\DistributionChannel;
use App\Events\Domain\Models\EventLite;
use App\Events\Domain\Models\Price;
use App\Events\Domain\Models\PriceRange;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class SearchByDateDtoAdapterTest extends TestCase
{
    public function testMapTransformsEventLiteArrayIntoSearchByDateResponse(): void
    {
        $eventsData = [
            new EventLite(
                'uuid-123',
                'Summer Concert',
                new DateRange(
                    new DateTimeImmutable('2026-04-14T10:00:00Z'),
                    new DateTimeImmutable('2026-04-14T22:00:00Z'),
                ),
                new PriceRange(
                    new Price(2550, new Currency('EUR')),
                    new Price(10000, new Currency('EUR')),
                ),
                DistributionChannel::Public,
            ),
        ];

        $adapter = new SearchByDateDtoAdapter();
        $response = $adapter->map($eventsData);

        $this->assertInstanceOf(SearchByDateResponse::class, $response);
        $this->assertCount(1, $response->events);

        $dto = $response->events[0];
        $this->assertInstanceOf(EventDataDto::class, $dto);

        $this->assertEquals('uuid-123', $dto->id);
        $this->assertEquals('Summer Concert', $dto->title);
        $this->assertEquals('public', $dto->channel);
        $this->assertEquals('2026-04-14T10:00:00Z', $dto->startsAt);
        $this->assertEquals('2026-04-14T22:00:00Z', $dto->endsAt);
        $this->assertEquals('25.50', $dto->minPrice);
        $this->assertEquals('100.00', $dto->maxPrice);
        $this->assertEquals('EUR', $dto->currency);

        $this->assertEquals([
            [
                'id' => 'uuid-123',
                'title' => 'Summer Concert',
                'channel' => 'public',
                'schedule' => [
                    'start' => '2026-04-14T10:00:00Z',
                    'end' => '2026-04-14T22:00:00Z',
                ],
                'pricing' => [
                    'min' => '25.50',
                    'max' => '100.00',
                    'currency' => 'EUR',
                ],
            ],
        ], $response->toArray());
    }

    public function testMapHandlesEmptyInput(): void
    {
        $adapter = new SearchByDateDtoAdapter();
        $response = $adapter->map([]);

        $this->assertInstanceOf(SearchByDateResponse::class, $response);
        $this->assertEmpty($response->events);
    }
}
