<?php

declare(strict_types=1);

namespace AppTest\Events\Infrastructure\Repositories;

use App\Events\Domain\Adapters\EventAdapter;
use App\Events\Domain\Models\Event;
use App\Events\Infrastructure\Repositories\EventSolrWriteRepository;
use PHPUnit\Framework\TestCase;
use Solarium\Client;
use Solarium\QueryType\Update\Query\Document;
use Solarium\QueryType\Update\Query\Query as UpdateQuery;

class EventSolrWriteRepositoryTest extends TestCase
{
    public function testPutMapsEventAndAddsDocumentsToSolr(): void
    {
        $event = $this->createStub(Event::class);
        $adapterData = [
            ['id' => 'uuid-1', 'title' => 'Concert A'],
            ['id' => 'uuid-2', 'title' => 'Concert B'],
        ];

        $adapterStub = $this->createStub(EventAdapter::class);
        $adapterStub->method('map')->with($event)->willReturn($adapterData);

        $clientMock = $this->createMock(Client::class);
        $updateMock = $this->createMock(UpdateQuery::class);

        $docMock1 = $this->createMock(Document::class);
        $docMock2 = $this->createMock(Document::class);

        $clientMock->expects($this->once())->method('createUpdate')->willReturn($updateMock);
        $updateMock->expects($this->exactly(2))
            ->method('createDocument')
            ->willReturnOnConsecutiveCalls($docMock1, $docMock2);
        $updateMock->expects($this->exactly(2))->method('addDocument');
        $updateMock->expects($this->once())->method('addCommit');

        $clientMock->expects($this->once())->method('update')->with($updateMock);

        $repository = new EventSolrWriteRepository($clientMock, $adapterStub);
        $repository->put($event);
    }
}
