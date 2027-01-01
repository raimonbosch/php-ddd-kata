<?php

declare(strict_types=1);

namespace AppTest\Events\Infrastructure\Repositories;

use App\Events\Domain\Models\DistributionChannel;
use App\Events\Domain\Models\Event;
use App\Events\Domain\Models\Plan;
use App\Events\Infrastructure\Repositories\FakeKataApiRepository;
use PHPUnit\Framework\TestCase;

class FakeKataApiRepositoryTest extends TestCase
{
    public function testItReturnsEventsFromTheSampleModel(): void
    {
        $repository = new FakeKataApiRepository(0, static fn (): bool => false);
        $events = $repository->getEvents();

        $this->assertCount(100, $events);
        $this->assertContainsOnlyInstancesOf(Event::class, $events);

        $this->assertSame('evt-9041', $events[0]->eventId());
        $this->assertSame('Harbor Jazz Quartet', $events[0]->title());
        $this->assertSame(DistributionChannel::Public, $events[0]->channel());
        $this->assertTrue($events[0]->isPublic());
        $this->assertCount(1, $events[0]->plans());

        $plan = $events[0]->plans()[0];
        $this->assertInstanceOf(Plan::class, $plan);
        $this->assertCount(3, $plan->getZones());

        $this->assertSame('evt-9042', $events[1]->eventId());
        $this->assertSame('Midnight Comedy Lab', $events[1]->title());
        $this->assertCount(2, $events[1]->plans());

        $this->assertSame('evt-9043', $events[2]->eventId());
        $this->assertSame('Indie Synth Night', $events[2]->title());
        $this->assertCount(1, $events[2]->plans());
        $this->assertCount(2, $events[2]->plans()[0]->getZones());
    }

    public function testItEmulatesAtLeast20msOfLatencyByDefault(): void
    {
        $repository = new FakeKataApiRepository(20_000, static fn (): bool => false);
        $start = hrtime(true);

        $repository->getEvents();

        $elapsedMs = (hrtime(true) - $start) / 1_000_000;

        $this->assertGreaterThanOrEqual(FakeKataApiRepository::DEFAULT_LATENCY_MS, $elapsedMs);
    }

    public function testItSimulatesAnInternalServerErrorWhenTheFailureDeciderReturnsTrue(): void
    {
        $repository = new FakeKataApiRepository(0, static fn (): bool => true);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage(FakeKataApiRepository::INTERNAL_SERVER_ERROR_MESSAGE);

        $repository->getEvents();
    }

    public function testItDoesNotFailWhenTheFailureDeciderReturnsFalse(): void
    {
        $repository = new FakeKataApiRepository(0, static fn (): bool => false);

        $this->assertCount(100, $repository->getEvents());
    }

    public function testItRejectsNegativeLatency(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Latency cannot be negative.');

        new FakeKataApiRepository(-1);
    }
}
