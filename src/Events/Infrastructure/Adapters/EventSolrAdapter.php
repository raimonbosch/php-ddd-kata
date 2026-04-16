<?php

declare(strict_types=1);

namespace App\Events\Infrastructure\Adapters;

use App\Events\Domain\Adapters\EventAdapter;
use App\Events\Domain\Models\Event;
use DateTimeImmutable;

class EventSolrAdapter implements EventAdapter
{
    public function map(Event $event): array
    {
        $docs = [];

        foreach ($event->plans() as $plan) {
            $priceRange = $plan->priceRange();
            $schedule = $plan->schedule();

            $docs[] = [
                'id' => $this->convertToUuid($plan->planId()),
                'title' => $event->title(),
                'channel' => $event->channel()->value,
                'isOnline' => $event->isPublic(),
                'startDate' => $schedule->start()->format('Y-m-d\TH:i:s\Z'),
                'endDate' => $schedule->end()->format('Y-m-d\TH:i:s\Z'),
                'minPrice' => (float) $priceRange->min()->getAmountInEuros(),
                'maxPrice' => (float) $priceRange->max()->getAmountInEuros(),
                'currency' => $priceRange->min()->currency()->getValue(),
                'lastUpdate' => (new DateTimeImmutable())->format('Y-m-d\TH:i:s\Z'),
            ];
        }

        return $docs;
    }

    private function convertToUuid(string $id): string
    {
        $hash = md5($id);

        return sprintf(
            '%08s-%04s-%04s-%04s-%12s',
            substr($hash, 0, 8),
            substr($hash, 8, 4),
            substr($hash, 12, 4),
            substr($hash, 16, 4),
            substr($hash, 20, 12)
        );
    }
}
