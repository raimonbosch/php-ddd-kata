<?php

declare(strict_types=1);

namespace AppTest\Events\Application\Command;

use App\Events\Application\Command\IndexSearchEngineCommandWorker;
use App\Events\Domain\Models\Currency;
use App\Events\Domain\Models\DateRange;
use App\Events\Domain\Models\DistributionChannel;
use App\Events\Domain\Models\Event;
use App\Events\Domain\Models\Plan;
use App\Events\Domain\Models\Price;
use App\Events\Domain\Models\SaleWindow;
use App\Events\Domain\Models\Zone;
use App\Events\Domain\Repositories\EventRepository;
use App\Events\Domain\Repositories\EventWriteRepository;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class IndexSearchEngineCommandWorkerTest extends TestCase
{
    public function testSyncOnceIndexesOnFirstRunSkipsUnchangedAndReindexesModified(): void
    {
        $eventV1 = $this->makeEvent('evt-1', 'Jazz Night', 2500);
        $eventV2 = $this->makeEvent('evt-1', 'Jazz Night', 3000);

        $eventRepository = $this->createMock(EventRepository::class);
        $eventRepository->expects($this->exactly(3))
            ->method('getEvents')
            ->willReturnOnConsecutiveCalls([$eventV1], [$eventV1], [$eventV2]);

        $writeRepository = $this->createMock(EventWriteRepository::class);
        $writeRepository->expects($this->exactly(2))
            ->method('put')
            ->with($this->isInstanceOf(Event::class));

        $worker = new IndexSearchEngineCommandWorker($writeRepository, $eventRepository);

        $this->assertSame(1, $worker->syncOnce());
        $this->assertSame(0, $worker->syncOnce());
        $this->assertSame(1, $worker->syncOnce());
    }

    private function makeEvent(string $id, string $title, int $priceCents): Event
    {
        return new Event(
            $id,
            $title,
            DistributionChannel::Public,
            [
                new Plan(
                    'ses-1',
                    false,
                    [new Zone('t-1', 'General', false, new Price($priceCents, new Currency('EUR')), 100)],
                    new DateRange(
                        new DateTimeImmutable('2026-06-15T20:00:00Z'),
                        new DateTimeImmutable('2026-06-15T22:00:00Z'),
                    ),
                    new SaleWindow(
                        new DateTimeImmutable('2026-01-10T09:00:00Z'),
                        new DateTimeImmutable('2026-06-15T19:30:00Z'),
                    ),
                ),
            ],
        );
    }
}
