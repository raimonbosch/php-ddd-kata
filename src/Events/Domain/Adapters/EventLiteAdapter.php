<?php

namespace App\Events\Domain\Adapters;

use App\Events\Domain\Models\EventLite;

interface EventLiteAdapter {
    public function map(EventLite $event): array;
}