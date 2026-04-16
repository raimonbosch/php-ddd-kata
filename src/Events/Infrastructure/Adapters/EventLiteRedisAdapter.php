<?php

declare(strict_types=1);

namespace App\Events\Infrastructure\Adapters;

use App\Events\Domain\Adapters\EventLiteAdapter;
use App\Events\Domain\Models\EventLite;

class EventLiteRedisAdapter implements EventLiteAdapter
{
    public function map(EventLite $event): array
    {
        return [
            'id' => $event->eventSid(),
            'title' => $event->title(),
            'channel' => $event->channel()->value,
            'startDate' => $event->schedule()->start()->format('Y-m-d\TH:i:s\Z'),
            'endDate' => $event->schedule()->end()->format('Y-m-d\TH:i:s\Z'),
            'minPrice' => $event->priceRange()->min()->getAmountInEuros(),
            'maxPrice' => $event->priceRange()->max()->getAmountInEuros(),
            'currency' => $event->priceRange()->min()->currency()->getValue(),
        ];
    }
}
