<?php

namespace App\Events\Domain\Adapters;

use App\Events\Domain\Models\Event;

interface EventAdapter {
    public function map(Event $event): array;
}