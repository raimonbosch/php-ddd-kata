<?php

namespace App\Events\Domain\Repositories;

use App\Events\Domain\Models\EventLite;
use DateTimeImmutable;

interface EventLiteSearchRepository {
    /**
     * @return EventLite[]
     */
    public function search(?DateTimeImmutable $fromDate, ?DateTimeImmutable $untilDate): array;
}