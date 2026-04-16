<?php

declare(strict_types=1);

namespace App\Events\Application\Dtos;

class EventDataDto
{
    public string $id;
    public string $title;
    public string $channel;
    public string $startsAt;
    public string $endsAt;
    public string $minPrice;
    public string $maxPrice;
    public string $currency;
}
