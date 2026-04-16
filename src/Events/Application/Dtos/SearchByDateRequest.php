<?php

namespace App\Events\Application\Dtos;

class SearchByDateRequest {
    public ?string $fromDate;
    public ?string $untilDate;
}