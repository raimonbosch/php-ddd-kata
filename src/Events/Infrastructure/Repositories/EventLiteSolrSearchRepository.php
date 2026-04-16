<?php

declare(strict_types=1);

namespace App\Events\Infrastructure\Repositories;

use App\Events\Domain\Models\Currency;
use App\Events\Domain\Models\DateRange;
use App\Events\Domain\Models\DistributionChannel;
use App\Events\Domain\Models\EventLite;
use App\Events\Domain\Models\Price;
use App\Events\Domain\Models\PriceRange;
use App\Events\Domain\Repositories\EventLiteSearchRepository;
use DateTimeImmutable;
use Solarium\Client;

class EventLiteSolrSearchRepository implements EventLiteSearchRepository
{
    public function __construct(
        private readonly Client $client
    ) {}

    public function search(?DateTimeImmutable $fromDate, ?DateTimeImmutable $untilDate): array
    {
        $query = $this->client->createSelect();

        if ($fromDate && $untilDate) {
            $startDate = $fromDate->format('Y-m-d\TH:i:s\Z');
            $endDate = $untilDate->format('Y-m-d\TH:i:s\Z');
            $query->setQuery("startDate:[$startDate TO *] AND endDate:[* TO $endDate]");
        } elseif ($fromDate) {
            $startDate = $fromDate->format('Y-m-d\TH:i:s\Z');
            $query->setQuery("startDate:[$startDate TO *]");
        } elseif ($untilDate) {
            $endDate = $untilDate->format('Y-m-d\TH:i:s\Z');
            $query->setQuery("endDate:[* TO $endDate]");
        }

        $query->setQueryDefaultOperator('OR');
        $query->setStart(0)->setRows(20);
        $resultSet = $this->client->select($query);

        $docs = [];
        foreach ($resultSet->getDocuments() as $document) {
            $data = $document->getFields();
            $currency = new Currency((string) ($data['currency'][0] ?? 'EUR'));

            $docs[] = new EventLite(
                (string) $data['id'],
                (string) $data['title'][0],
                new DateRange(
                    new DateTimeImmutable((string) $data['startDate'][0]),
                    new DateTimeImmutable((string) $data['endDate'][0]),
                ),
                new PriceRange(
                    new Price((int) round(((float) $data['minPrice'][0]) * 100), $currency),
                    new Price((int) round(((float) $data['maxPrice'][0]) * 100), $currency),
                ),
                DistributionChannel::from((string) ($data['channel'][0] ?? 'public')),
            );
        }

        return $docs;
    }
}
