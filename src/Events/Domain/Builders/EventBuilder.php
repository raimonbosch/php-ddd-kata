<?php

declare(strict_types=1);

namespace App\Events\Domain\Builders;

use App\Events\Domain\Models\Currency;
use App\Events\Domain\Models\DateRange;
use App\Events\Domain\Models\DistributionChannel;
use App\Events\Domain\Models\Event;
use App\Events\Domain\Models\Plan;
use App\Events\Domain\Models\Price;
use App\Events\Domain\Models\SaleWindow;
use App\Events\Domain\Models\Zone;
use DateTimeImmutable;

class EventBuilder
{
    public static function buildEventFromArray(array $item): Event
    {
        $eventId = (string) $item['external_id'];
        $title = (string) $item['title'];
        $channel = DistributionChannel::from((string) ($item['channel'] ?? 'public'));

        $plans = [];
        foreach ($item['sessions'] ?? [] as $session) {
            $planId = (string) $session['id'];
            $isSoldOut = ($session['sales']['status'] ?? 'available') === 'sold_out';
            $schedule = new DateRange(
                new DateTimeImmutable((string) $session['window']['start']),
                new DateTimeImmutable((string) $session['window']['end']),
            );
            $saleWindow = new SaleWindow(
                new DateTimeImmutable((string) $session['sales']['opens_at']),
                new DateTimeImmutable((string) $session['sales']['closes_at']),
            );

            $zones = [];
            foreach ($session['tiers'] ?? [] as $tier) {
                $zones[] = new Zone(
                    (string) $tier['id'],
                    (string) $tier['label'],
                    (bool) ($tier['assigned_seating'] ?? false),
                    new Price(
                        (int) $tier['price_cents'],
                        new Currency((string) ($tier['currency'] ?? 'EUR')),
                    ),
                    (int) $tier['seats'],
                );
            }

            $plans[] = new Plan($planId, $isSoldOut, $zones, $schedule, $saleWindow);
        }

        return new Event($eventId, $title, $channel, $plans);
    }

    /**
     * @return Event[]
     */
    public static function buildEventsFromCatalog(array $catalog): array
    {
        $events = [];
        foreach ($catalog['items'] ?? [] as $item) {
            $events[] = self::buildEventFromArray($item);
        }

        return $events;
    }
}
