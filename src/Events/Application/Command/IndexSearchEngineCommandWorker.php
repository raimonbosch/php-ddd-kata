<?php

declare(strict_types=1);

namespace App\Events\Application\Command;

use App\Events\Domain\Models\Event;
use App\Events\Domain\Repositories\EventRepository;
use App\Events\Domain\Repositories\EventWriteRepository;
use App\Shared\Application\ApplicationService;
use Exception;

final class IndexSearchEngineCommandWorker extends ApplicationService
{
    /** @var array<string, string> */
    private array $eventHashes = [];

    public function __construct(
        private readonly EventWriteRepository $eventWriteRepository,
        private readonly EventRepository $eventRepository,
    ) {}

    public function execute(): void
    {
        while (true) {
            try {
                $updated = $this->syncOnce();
                error_log("Update index done. Updated events: {$updated}");
            } catch (Exception $e) {
                error_log($e->getMessage());
            }

            sleep(15);
        }
    }

    public function syncOnce(): int
    {
        $events = $this->eventRepository->getEvents();
        $updated = 0;

        foreach ($events as $event) {
            $eventId = $event->eventId();
            $hash = $this->hashEvent($event);

            if (($this->eventHashes[$eventId] ?? null) === $hash) {
                continue;
            }

            $this->eventWriteRepository->put($event);
            $this->eventHashes[$eventId] = $hash;
            $updated++;
        }

        return $updated;
    }

    private function hashEvent(Event $event): string
    {
        $plans = [];
        foreach ($event->plans() as $plan) {
            $zones = [];
            foreach ($plan->getZones() as $zone) {
                $zones[] = [
                    'zoneId' => $zone->zoneId(),
                    'name' => $zone->name(),
                    'isAssignedSeating' => $zone->isAssignedSeating(),
                    'capacity' => $zone->capacity(),
                    'priceCents' => $zone->price()->getAmountInCents(),
                    'currency' => $zone->price()->currency()->getValue(),
                ];
            }

            $plans[] = [
                'planId' => $plan->planId(),
                'isSoldOut' => $plan->isSoldOut(),
                'start' => $plan->schedule()->start()->format('Y-m-d\TH:i:s\Z'),
                'end' => $plan->schedule()->end()->format('Y-m-d\TH:i:s\Z'),
                'opensAt' => $plan->saleWindow()->opensAt()->format('Y-m-d\TH:i:s\Z'),
                'closesAt' => $plan->saleWindow()->closesAt()->format('Y-m-d\TH:i:s\Z'),
                'zones' => $zones,
            ];
        }

        $payload = json_encode([
            'eventId' => $event->eventId(),
            'title' => $event->title(),
            'channel' => $event->channel()->value,
            'plans' => $plans,
        ], JSON_THROW_ON_ERROR);

        return hash('sha256', $payload);
    }
}
