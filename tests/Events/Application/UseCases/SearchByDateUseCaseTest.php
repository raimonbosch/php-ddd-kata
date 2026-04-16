<?php

namespace AppTest\Events\Application\UseCases;

use App\Events\Application\Adapters\SearchByDateDtoAdapter;
use App\Events\Application\Dtos\SearchByDateRequest;
use App\Events\Application\Dtos\SearchByDateResponse;
use App\Events\Application\UseCases\SearchByDateUseCase;
use App\Events\Domain\Repositories\EventLiteSearchRepository;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class SearchByDateUseCaseTest extends TestCase
{
    private $repositoryMock;
    private $adapterMock;
    private $useCase;

    protected function setUp(): void
    {
        $this->repositoryMock = $this->createMock(EventLiteSearchRepository::class);
        $this->adapterMock = $this->createMock(SearchByDateDtoAdapter::class);
        
        $this->useCase = new SearchByDateUseCase(
            $this->repositoryMock,
            $this->adapterMock
        );
    }

    public function testExecutePassesCorrectDatesToRepository(): void
    {
        $request = new SearchByDateRequest();
        $request->fromDate = '2021-07-30T21:00:00Z';
        $request->untilDate = '2021-08-01T21:00:00Z';

        $rawResults = [['id' => '1', 'title' => ['Event']]];
        $finalResponse = $this->createStub(SearchByDateResponse::class);

        $this->repositoryMock->expects($this->once())
            ->method('search')
            ->with(
                $this->callback(fn($date) => $date instanceof DateTimeImmutable && $date->format('Y-m-d') === '2021-07-30'),
                $this->callback(fn($date) => $date instanceof DateTimeImmutable && $date->format('Y-m-d') === '2021-08-01')
            )
            ->willReturn($rawResults);

        $this->adapterMock->expects($this->once())
            ->method('map')
            ->with($rawResults)
            ->willReturn($finalResponse);

        $result = $this->useCase->execute($request);

        $this->assertSame($finalResponse, $result);
    }

    public function testExecuteHandlesNullDates(): void
    {
        $request = new SearchByDateRequest();
        $request->fromDate = null;
        $request->untilDate = '';

        $this->repositoryMock->expects($this->once())
            ->method('search')
            ->with(null, null)
            ->willReturn([]);

        $this->adapterMock->method('map')->willReturn($this->createStub(SearchByDateResponse::class));

        $this->useCase->execute($request);
    }
}