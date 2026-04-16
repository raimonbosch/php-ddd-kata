<?php

namespace App\Events\Domain\Models;

class Currency {
    public function __construct(
        private readonly string $currency
    ){ }

    public function getValue(): string {
        return $this->currency;
    }
}