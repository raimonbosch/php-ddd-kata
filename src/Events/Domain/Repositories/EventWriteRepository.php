<?php

namespace App\Events\Domain\Repositories;

use App\Events\Domain\Models\Event;

interface EventWriteRepository {
    public function put(Event $event): void;
}