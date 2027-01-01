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
 * It emulates network latency and returns events parsed from a JSON
 * catalog dataset file (100 events by default), so callers receive the
 * same domain objects as a real HTTP provider repository without
 * performing network requests. By default it also simulates an HTTP 500
 * error on 1 out of every 20 calls.
 */
final class FakeKataApiRepository implements EventRepository
{
    public const DEFAULT_LATENCY_MICROSECONDS = 20_000;
    public const DEFAULT_LATENCY_MS = 20;
    public const FAILURE_RATE_DENOMINATOR = 20;
    public const INTERNAL_SERVER_ERROR_MESSAGE = 'Provider API returned non-200 status: 500';
    public const DEFAULT_CATALOG_PATH = __DIR__ . '/../../../../tests/Datasets/catalog-100.json';

    private readonly Closure $failureDecider;

    public function __construct(
        private readonly int $latencyMicroseconds = self::DEFAULT_LATENCY_MICROSECONDS,
        ?callable $failureDecider = null,
        private readonly string $catalogPath = self::DEFAULT_CATALOG_PATH,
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

        if (!is_file($this->catalogPath)) {
            throw new Exception("Fake catalog JSON file not found: {$this->catalogPath}");
        }

        $raw = file_get_contents($this->catalogPath);
        if ($raw === false) {
            throw new Exception("Failed to read fake catalog JSON file: {$this->catalogPath}");
        }

        $catalog = json_decode($raw, true);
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
