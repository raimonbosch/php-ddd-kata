<?php

declare(strict_types=1);

namespace App\Events\Application\Adapters;

use App\Events\Application\Dtos\EventDataDto;
use App\Events\Application\Dtos\SearchByDateResponse;
use App\Events\Domain\Models\EventLite;

class SearchByDateDtoAdapter
{
    /**
     * @param EventLite[] $events
     */
    public function map(array $events): SearchByDateResponse
    {
        $eventDtos = [];
        foreach ($events as $event) {
            $eventDto = new EventDataDto();
            $eventDto->id = $event->eventSid();
            $eventDto->title = $event->title();
            $eventDto->channel = $event->channel()->value;
            $eventDto->startsAt = $event->schedule()->start()->format('Y-m-d\TH:i:s\Z');
            $eventDto->endsAt = $event->schedule()->end()->format('Y-m-d\TH:i:s\Z');
            $eventDto->minPrice = $event->priceRange()->min()->getAmountInEuros();
            $eventDto->maxPrice = $event->priceRange()->max()->getAmountInEuros();
            $eventDto->currency = $event->priceRange()->min()->currency()->getValue();

            $eventDtos[] = $eventDto;
        }

        return $this->prepareSearchResponse($eventDtos);
    }

    /**
     * @param EventDataDto[] $events
     */
    private function prepareSearchResponse(array $events): SearchByDateResponse
    {
        $response = new SearchByDateResponse();
        $response->events = $events;

        return $response;
    }
}
