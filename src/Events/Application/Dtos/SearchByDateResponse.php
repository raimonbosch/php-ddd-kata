<?php

declare(strict_types=1);

namespace App\Events\Application\Dtos;

class SearchByDateResponse
{
    /** @var EventDataDto[] */
    public array $events = [];

    public function toArray(): array
    {
        $result = [];
        foreach ($this->events as $event) {
            $result[] = $this->eventToArray($event);
        }

        return $result;
    }

    private function eventToArray(EventDataDto $event): array
    {
        return [
            'id' => $event->id,
            'title' => $event->title,
            'channel' => $event->channel,
            'schedule' => [
                'start' => $event->startsAt,
                'end' => $event->endsAt,
            ],
            'pricing' => [
                'min' => $event->minPrice,
                'max' => $event->maxPrice,
                'currency' => $event->currency,
            ],
        ];
    }
}
