<?php

namespace App\Events\Application\UseCases;

use App\Events\Application\Adapters\SearchByDateDtoAdapter;
use App\Events\Application\Dtos\SearchByDateRequest;
use App\Events\Application\Dtos\SearchByDateResponse;
use App\Events\Domain\Repositories\EventLiteSearchRepository;
use DateTimeImmutable;

class SearchByDateUseCase {
    public function __construct(
        private readonly EventLiteSearchRepository $eventSearchRepository,
        private readonly SearchByDateDtoAdapter $searchByDateAdapter,
    ) { }

    public function execute(SearchByDateRequest $searchByDateRequest): SearchByDateResponse
    {
        $fromDate = $this->parseDate($searchByDateRequest->fromDate ?? null);
        $untilDate = $this->parseDate($searchByDateRequest->untilDate ?? null);
        
        return $this->searchByDateAdapter->map(
            $this->eventSearchRepository->search($fromDate, $untilDate)
        );
    }

    private function parseDate($date = null): ?DateTimeImmutable
    {
        return !empty($date) ? new DateTimeImmutable($date) : null;
    }
}