<?php

declare(strict_types=1);

namespace AppTest\Events\Infrastructure\Repositories;

use App\Events\Domain\Models\DistributionChannel;
use App\Events\Domain\Models\EventLite;
use App\Events\Infrastructure\Repositories\EventLiteSolrSearchRepository;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Solarium\Client;
use Solarium\QueryType\Select\Query\Query;
use Solarium\QueryType\Select\Result\Document;
use Solarium\QueryType\Select\Result\Result;

class EventLiteSolrSearchRepositoryTest extends TestCase
{
    private $clientMock;
    private $queryMock;
    private $repository;

    protected function setUp(): void
    {
        $this->clientMock = $this->createMock(Client::class);
        $this->queryMock = $this->createMock(Query::class);

        $this->queryMock->method('setStart')->willReturnSelf();
        $this->queryMock->method('setRows')->willReturnSelf();
        $this->queryMock->method('setQueryDefaultOperator')->willReturnSelf();

        $this->repository = new EventLiteSolrSearchRepository($this->clientMock);
    }

    public function testSearchWithDateRangeBuildsCorrectQuery(): void
    {
        $fromDate = new DateTimeImmutable('2023-01-01 10:00:00');
        $untilDate = new DateTimeImmutable('2023-01-02 10:00:00');

        $expectedQuery = "startDate:[2023-01-01T10:00:00Z TO *] AND endDate:[* TO 2023-01-02T10:00:00Z]";

        $this->clientMock->expects($this->once())
            ->method('createSelect')
            ->willReturn($this->queryMock);

        $this->queryMock->expects($this->once())
            ->method('setQuery')
            ->with($expectedQuery);

        $document = new Document([
            'id' => '81c650ca-ac28-cdef-ce4d-e5ddc18befa0',
            'title' => ['Test Event'],
            'startDate' => ['2023-01-01T12:00:00Z'],
            'endDate' => ['2023-01-01T14:00:00Z'],
            'minPrice' => [10.50],
            'maxPrice' => [50.00],
            'currency' => ['EUR'],
            'channel' => ['public'],
        ]);

        $resultMock = $this->createMock(Result::class);
        $resultMock->method('getDocuments')->willReturn([$document]);

        $this->clientMock->expects($this->once())
            ->method('select')
            ->with($this->queryMock)
            ->willReturn($resultMock);

        $results = $this->repository->search($fromDate, $untilDate);

        $this->assertCount(1, $results);
        $this->assertInstanceOf(EventLite::class, $results[0]);
        $this->assertEquals('81c650ca-ac28-cdef-ce4d-e5ddc18befa0', $results[0]->eventSid());
        $this->assertEquals('10.50', $results[0]->priceRange()->min()->getAmountInEuros());
        $this->assertEquals('50.00', $results[0]->priceRange()->max()->getAmountInEuros());
        $this->assertSame(DistributionChannel::Public, $results[0]->channel());
    }

    public function testSearchWithOnlyFromDate(): void
    {
        $fromDate = new DateTimeImmutable('2023-01-01 00:00:00');

        $this->clientMock->method('createSelect')->willReturn($this->queryMock);

        $this->queryMock->expects($this->once())
            ->method('setQuery')
            ->with($this->stringContains('startDate:[2023-01-01T00:00:00Z TO *]'));

        $resultMock = $this->createMock(Result::class);
        $resultMock->method('getDocuments')->willReturn([]);
        $this->clientMock->method('select')->willReturn($resultMock);

        $this->repository->search($fromDate, null);
    }
}
