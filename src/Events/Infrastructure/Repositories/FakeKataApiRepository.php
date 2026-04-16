<?php

declare(strict_types=1);

namespace App\Events\Infrastructure\Repositories;

use App\Events\Domain\Builders\EventBuilder;
use App\Events\Domain\Models\Event;
use App\Events\Domain\Repositories\EventRepository;
use Closure;
use Exception;

/**
 * In-memory fake of the event provider API repository.
 *
 * It emulates network latency and returns events parsed from a sample
 * JSON catalog payload, so callers receive the same domain objects as
 * a real HTTP provider repository without performing network requests. By
 * default it also simulates an HTTP 500 error on 1 out of every 20 calls.
 */
final class FakeKataApiRepository implements EventRepository
{
    public const DEFAULT_LATENCY_MICROSECONDS = 20_000;
    public const DEFAULT_LATENCY_MS = 20;
    public const FAILURE_RATE_DENOMINATOR = 20;
    public const INTERNAL_SERVER_ERROR_MESSAGE = 'Provider API returned non-200 status: 500';

    private const SAMPLE_CATALOG_JSON = <<<'JSON'
{
  "items": [
    {
      "external_id": "evt-9041",
      "title": "Harbor Jazz Quartet",
      "channel": "public",
      "venue": {
        "name": "Auditorium Nord",
        "city": "Barcelona"
      },
      "sessions": [
        {
          "id": "ses-101",
          "window": {
            "start": "2026-06-15T20:00:00Z",
            "end": "2026-06-15T22:00:00Z"
          },
          "sales": {
            "opens_at": "2026-01-10T09:00:00Z",
            "closes_at": "2026-06-15T19:30:00Z",
            "status": "available"
          },
          "tiers": [
            { "id": "t-1", "label": "Stalls", "price_cents": 2500, "currency": "EUR", "seats": 180, "assigned_seating": true },
            { "id": "t-2", "label": "Balcony", "price_cents": 1800, "currency": "EUR", "seats": 120, "assigned_seating": false },
            { "id": "t-3", "label": "Front Row", "price_cents": 4000, "currency": "EUR", "seats": 40, "assigned_seating": true }
          ]
        }
      ]
    },
    {
      "external_id": "evt-9042",
      "title": "Midnight Comedy Lab",
      "channel": "public",
      "venue": {
        "name": "Teatro Central",
        "city": "Madrid"
      },
      "sessions": [
        {
          "id": "ses-201",
          "window": {
            "start": "2026-03-12T21:00:00Z",
            "end": "2026-03-12T22:30:00Z"
          },
          "sales": {
            "opens_at": "2025-12-01T10:00:00Z",
            "closes_at": "2026-03-12T20:30:00Z",
            "status": "available"
          },
          "tiers": [
            { "id": "t-4", "label": "Standard", "price_cents": 2200, "currency": "EUR", "seats": 95, "assigned_seating": true }
          ]
        },
        {
          "id": "ses-202",
          "window": {
            "start": "2026-03-13T21:00:00Z",
            "end": "2026-03-13T22:30:00Z"
          },
          "sales": {
            "opens_at": "2025-12-01T10:00:00Z",
            "closes_at": "2026-03-13T20:30:00Z",
            "status": "available"
          },
          "tiers": [
            { "id": "t-5", "label": "Standard", "price_cents": 2200, "currency": "EUR", "seats": 95, "assigned_seating": true }
          ]
        }
      ]
    },
    {
      "external_id": "evt-9043",
      "title": "Indie Synth Night",
      "channel": "public",
      "venue": {
        "name": "Sala Mirador",
        "city": "Valencia"
      },
      "sessions": [
        {
          "id": "ses-301",
          "window": {
            "start": "2026-09-20T21:30:00Z",
            "end": "2026-09-20T23:30:00Z"
          },
          "sales": {
            "opens_at": "2026-04-01T08:00:00Z",
            "closes_at": "2026-09-20T21:00:00Z",
            "status": "available"
          },
          "tiers": [
            { "id": "t-6", "label": "Floor", "price_cents": 3200, "currency": "EUR", "seats": 250, "assigned_seating": false },
            { "id": "t-7", "label": "VIP Deck", "price_cents": 6000, "currency": "EUR", "seats": 30, "assigned_seating": true }
          ]
        }
      ]
    }
  ]
}
JSON;

    private readonly Closure $failureDecider;

    public function __construct(
        private readonly int $latencyMicroseconds = self::DEFAULT_LATENCY_MICROSECONDS,
        ?callable $failureDecider = null,
    ) {
        if ($latencyMicroseconds < 0) {
            throw new Exception('Latency cannot be negative.');
        }

        $this->failureDecider = $failureDecider !== null
            ? Closure::fromCallable($failureDecider)
            : static fn (): bool => random_int(1, self::FAILURE_RATE_DENOMINATOR) === 1;
    }

    /**
     * @return Event[]
     */
    public function getEvents(): array
    {
        $this->emulateLatency();

        if (($this->failureDecider)()) {
            throw new Exception(self::INTERNAL_SERVER_ERROR_MESSAGE);
        }

        $catalog = json_decode(self::SAMPLE_CATALOG_JSON, true);
        if (!is_array($catalog)) {
            throw new Exception('Failed to decode fake catalog JSON.');
        }

        return EventBuilder::buildEventsFromCatalog($catalog);
    }

    private function emulateLatency(): void
    {
        if ($this->latencyMicroseconds > 0) {
            usleep($this->latencyMicroseconds);
        }
    }
}
