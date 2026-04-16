<?php

declare(strict_types=1);

namespace App\Events\Domain\Models;

use DateTimeImmutable;

final class SaleWindow
{
    public function __construct(
        private readonly DateTimeImmutable $opensAt,
        private readonly DateTimeImmutable $closesAt,
    ) {}

    public function opensAt(): DateTimeImmutable
    {
        return $this->opensAt;
    }

    public function closesAt(): DateTimeImmutable
    {
        return $this->closesAt;
    }
}
