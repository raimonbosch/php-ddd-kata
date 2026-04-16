<?php

declare(strict_types=1);

namespace App\Events\Domain\Models;

class Event
{
    /**
     * @param Plan[] $plans
     */
    public function __construct(
        private readonly string $eventId,
        private readonly string $title,
        private readonly DistributionChannel $channel,
        private readonly array $plans,
    ) {}

    public function eventId(): string
    {
        return $this->eventId;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function channel(): DistributionChannel
    {
        return $this->channel;
    }

    public function isPublic(): bool
    {
        return $this->channel->isPublic();
    }

    /**
     * @return Plan[]
     */
    public function plans(): array
    {
        return $this->plans;
    }
}
