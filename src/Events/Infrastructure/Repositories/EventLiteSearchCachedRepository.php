<?php

namespace App\Events\Infrastructure\Repositories;

use App\Events\Domain\Adapters\EventLiteAdapter;
use App\Events\Domain\Builders\EventLiteBuilder;
use App\Events\Domain\Models\EventLite;
use App\Events\Domain\Repositories\CacheRepository;
use App\Events\Domain\Repositories\EventLiteSearchRepository;
use DateTimeImmutable;

class EventLiteSearchCachedRepository implements EventLiteSearchRepository {
    public const EVENT_LITE_CACHE_TTL = 86400;

    public function __construct(
        private readonly CacheRepository $cache,
        private readonly EventLiteSearchRepository $eventLiteSearchRepository,
        private readonly EventLiteAdapter $eventLiteAdapter
    ) { }

    public function search(?DateTimeImmutable $fromDate, ?DateTimeImmutable $untilDate): array
    {
        $startDateKey = ($fromDate) ? $fromDate->format('Y-m-d H') : 'null';
        $endDateKey = ($untilDate) ? $untilDate->format('Y-m-d H') : 'null';
        $cacheKey = "search_by_date#$startDateKey#$endDateKey";

        $cachedResults = $this->deliverFromCache($cacheKey);
        if (!empty($cachedResults)) {
            return $cachedResults;
        }
        
        $searchResults = $this->eventLiteSearchRepository->search($fromDate, $untilDate);
        if ($searchResults && count($searchResults) > 0) {
            $this->persistInCache($searchResults, $cacheKey);
        }
        
        return $searchResults;
    }

    /**
     * @param EventLite[] $searchResults
     */
    private function persistInCache(array $searchResults, string $cacheKey): void {
        $cacheableEvents = [];
        foreach ($searchResults as $searchResult) {
            $cacheableEvents []= $this->eventLiteAdapter->map($searchResult);
        }

        $this->cache->put(
            $cacheKey, 
            $cacheableEvents
        );
    }

    /**
     * @param array $cacheResults
     * 
     * @return EventLite[]
     */
    private function deliverFromCache(string $cacheKey): array
    {
        $cacheEvents = [];

        $cacheResults = $this->cache->get($cacheKey);
        foreach ($cacheResults as $cacheResult) {
            $cacheEvents []= EventLiteBuilder::buildFromArray($cacheResult);
        }

        return $cacheEvents;
    }
}