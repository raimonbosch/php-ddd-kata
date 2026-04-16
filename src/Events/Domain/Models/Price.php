<?php

namespace App\Events\Domain\Models;

use Exception;

class Price {
    public function __construct(
        private readonly int $amountInCents,
        private readonly Currency $currency,
    ) { }

    public function getAmountInCents(): int {
        return $this->amountInCents;
    }

    public function currency(): Currency {
        return $this->currency;
    }

    public function getAmountInEuros(): string {
        if ($this->currency->getValue() === 'EUR') {
            if ($this->amountInCents < 0) {
                throw new Exception('Price cannot be negative.');
            }
        
            if ($this->amountInCents === 0) {
                return '0.00';
            }

            return "" . number_format($this->amountInCents/100, 2);
        }

        throw new Exception('Price not in euros.');
    }
}