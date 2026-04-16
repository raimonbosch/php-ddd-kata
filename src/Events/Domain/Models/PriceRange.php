<?php

declare(strict_types=1);

namespace App\Events\Domain\Models;

final class PriceRange
{
    public function __construct(
        private readonly Price $min,
        private readonly Price $max,
    ) {}

    public function min(): Price
    {
        return $this->min;
    }

    public function max(): Price
    {
        return $this->max;
    }
}
