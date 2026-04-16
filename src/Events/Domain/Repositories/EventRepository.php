<?php

namespace App\Events\Domain\Repositories;

use App\Events\Domain\Models\Event;

interface EventRepository {
    /**
     * @return Event[]
     */
    public function getEvents(): array;
}