<?php

declare(strict_types=1);

namespace App\Events\Domain\Models;

use Exception;

class Plan
{
    /**
     * @param Zone[] $zones
     */
    public function __construct(
        private readonly string $planId,
        private readonly bool $isSoldOut,
        private readonly array $zones,
        private readonly DateRange $schedule,
        private readonly SaleWindow $saleWindow,
    ) {}

    public function planId(): string
    {
        return $this->planId;
    }

    public function isSoldOut(): bool
    {
        return $this->isSoldOut;
    }

    /**
     * @return Zone[]
     */
    public function getZones(): array
    {
        return $this->zones;
    }

    public function schedule(): DateRange
    {
        return $this->schedule;
    }

    public function saleWindow(): SaleWindow
    {
        return $this->saleWindow;
    }

    public function priceRange(): PriceRange
    {
        return new PriceRange($this->minPrice(), $this->maxPrice());
    }

    public function minPrice(): Price
    {
        $price = null;
        foreach ($this->getZones() as $zone) {
            if ($price === null || $zone->price()->getAmountInCents() < $price->getAmountInCents()) {
                $price = $zone->price();
            }
        }

        if ($price === null) {
            throw new Exception('No min price found.');
        }

        return $price;
    }

    public function maxPrice(): Price
    {
        $price = null;
        foreach ($this->getZones() as $zone) {
            if ($price === null || $zone->price()->getAmountInCents() > $price->getAmountInCents()) {
                $price = $zone->price();
            }
        }

        if ($price === null) {
            throw new Exception('No max price found.');
        }

        return $price;
    }
}
