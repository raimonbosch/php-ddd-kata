<?php

declare(strict_types=1);

namespace App\Events\Domain\Builders;

use App\Events\Domain\Models\Currency;
use App\Events\Domain\Models\DateRange;
use App\Events\Domain\Models\DistributionChannel;
use App\Events\Domain\Models\EventLite;
use App\Events\Domain\Models\Price;
use App\Events\Domain\Models\PriceRange;
use DateTimeImmutable;

class EventLiteBuilder
{
    public static function buildFromArray(array $eventLite): EventLite
    {
        $currency = new Currency((string) ($eventLite['currency'] ?? 'EUR'));

        return new EventLite(
            (string) $eventLite['id'],
            (string) $eventLite['title'],
            new DateRange(
                new DateTimeImmutable((string) $eventLite['startDate']),
                new DateTimeImmutable((string) $eventLite['endDate']),
            ),
            new PriceRange(
                new Price((int) round(((float) $eventLite['minPrice']) * 100), $currency),
                new Price((int) round(((float) $eventLite['maxPrice']) * 100), $currency),
            ),
            DistributionChannel::from((string) ($eventLite['channel'] ?? 'public')),
        );
    }
}
