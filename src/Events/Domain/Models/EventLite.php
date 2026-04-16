<?php

declare(strict_types=1);

namespace App\Events\Domain\Models;

class EventLite
{
    public function __construct(
        private readonly string $eventSid,
        private readonly string $title,
        private readonly DateRange $schedule,
        private readonly PriceRange $priceRange,
        private readonly DistributionChannel $channel,
    ) {}

    public function eventSid(): string
    {
        return $this->eventSid;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function schedule(): DateRange
    {
        return $this->schedule;
    }

    public function priceRange(): PriceRange
    {
        return $this->priceRange;
    }

    public function channel(): DistributionChannel
    {
        return $this->channel;
    }
}
