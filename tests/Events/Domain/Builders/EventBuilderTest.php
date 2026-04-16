<?php

declare(strict_types=1);

namespace AppTest\Events\Domain\Builders;

use App\Events\Domain\Builders\EventBuilder;
use App\Events\Domain\Models\DistributionChannel;
use App\Events\Domain\Models\Event;
use PHPUnit\Framework\TestCase;

class EventBuilderTest extends TestCase
{
    public function testBuildEventsFromCatalog(): void
    {
        $catalog = [
            'items' => [
                [
                    'external_id' => 'evt-9041',
                    'title' => 'Harbor Jazz Quartet',
                    'channel' => 'public',
                    'sessions' => [
                        [
                            'id' => 'ses-101',
                            'window' => ['start' => '2026-06-15T20:00:00Z', 'end' => '2026-06-15T22:00:00Z'],
                            'sales' => ['opens_at' => '2026-01-10T09:00:00Z', 'closes_at' => '2026-06-15T19:30:00Z', 'status' => 'available'],
                            'tiers' => [
                                ['id' => 't-1', 'label' => 'Stalls', 'price_cents' => 2500, 'currency' => 'EUR', 'seats' => 180, 'assigned_seating' => true],
                                ['id' => 't-2', 'label' => 'Balcony', 'price_cents' => 1800, 'currency' => 'EUR', 'seats' => 120, 'assigned_seating' => false],
                                ['id' => 't-3', 'label' => 'Front Row', 'price_cents' => 4000, 'currency' => 'EUR', 'seats' => 40, 'assigned_seating' => true],
                            ],
                        ],
                    ],
                ],
                [
                    'external_id' => 'evt-9042',
                    'title' => 'Midnight Comedy Lab',
                    'channel' => 'public',
                    'sessions' => [
                        [
                            'id' => 'ses-201',
                            'window' => ['start' => '2026-03-12T21:00:00Z', 'end' => '2026-03-12T22:30:00Z'],
                            'sales' => ['opens_at' => '2025-12-01T10:00:00Z', 'closes_at' => '2026-03-12T20:30:00Z', 'status' => 'available'],
                            'tiers' => [
                                ['id' => 't-4', 'label' => 'Standard', 'price_cents' => 2200, 'currency' => 'EUR', 'seats' => 95, 'assigned_seating' => true],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $events = EventBuilder::buildEventsFromCatalog($catalog);

        $this->assertCount(2, $events);
        $this->assertInstanceOf(Event::class, $events[0]);
        $this->assertEquals('Harbor Jazz Quartet', $events[0]->title());
        $this->assertInstanceOf(Event::class, $events[1]);
        $this->assertEquals('Midnight Comedy Lab', $events[1]->title());
    }

    public function testBuildEventFromArray(): void
    {
        $item = [
            'external_id' => 'evt-9041',
            'title' => 'Harbor Jazz Quartet',
            'channel' => 'public',
            'sessions' => [
                [
                    'id' => 'ses-101',
                    'window' => ['start' => '2026-06-15T20:00:00Z', 'end' => '2026-06-15T22:00:00Z'],
                    'sales' => ['opens_at' => '2026-01-10T09:00:00Z', 'closes_at' => '2026-06-15T19:30:00Z', 'status' => 'available'],
                    'tiers' => [
                        ['id' => 't-1', 'label' => 'Stalls', 'price_cents' => 2500, 'currency' => 'EUR', 'seats' => 180, 'assigned_seating' => true],
                        ['id' => 't-2', 'label' => 'Balcony', 'price_cents' => 1800, 'currency' => 'EUR', 'seats' => 120, 'assigned_seating' => false],
                        ['id' => 't-3', 'label' => 'Front Row', 'price_cents' => 4000, 'currency' => 'EUR', 'seats' => 40, 'assigned_seating' => true],
                    ],
                ],
            ],
        ];

        $event = EventBuilder::buildEventFromArray($item);

        $this->assertEquals('Harbor Jazz Quartet', $event->title());
        $this->assertEquals('evt-9041', $event->eventId());
        $this->assertSame(DistributionChannel::Public, $event->channel());
        $this->assertTrue($event->isPublic());

        $plan = $event->plans()[0];
        $this->assertEquals('ses-101', $plan->planId());
        $this->assertFalse($plan->isSoldOut());
        $this->assertEquals('2026-06-15 20:00:00', $plan->schedule()->start()->format('Y-m-d H:i:s'));
        $this->assertEquals('2026-06-15 22:00:00', $plan->schedule()->end()->format('Y-m-d H:i:s'));
        $this->assertEquals('2026-01-10 09:00:00', $plan->saleWindow()->opensAt()->format('Y-m-d H:i:s'));
        $this->assertEquals('2026-06-15 19:30:00', $plan->saleWindow()->closesAt()->format('Y-m-d H:i:s'));
        $this->assertEquals('18.00', $plan->minPrice()->getAmountInEuros());
        $this->assertEquals('40.00', $plan->maxPrice()->getAmountInEuros());

        $zone = $plan->getZones()[0];
        $this->assertEquals('t-1', $zone->zoneId());
        $this->assertEquals(180, $zone->capacity());
        $this->assertEquals('25.00', $zone->price()->getAmountInEuros());
        $this->assertTrue($zone->isAssignedSeating());
        $this->assertEquals('Stalls', $zone->name());
    }
}
