<?php

declare(strict_types=1);

namespace App\Events\Domain\Models;

class Zone
{
    public function __construct(
        private readonly string $zoneId,
        private readonly string $name,
        private readonly bool $isAssignedSeating,
        private readonly Price $price,
        private readonly int $capacity,
    ) {}

    public function zoneId(): string
    {
        return $this->zoneId;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function isAssignedSeating(): bool
    {
        return $this->isAssignedSeating;
    }

    public function price(): Price
    {
        return $this->price;
    }

    public function capacity(): int
    {
        return $this->capacity;
    }
}
