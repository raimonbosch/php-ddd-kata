<?php

declare(strict_types=1);

namespace App\Events\Infrastructure\Repositories;

use App\Events\Domain\Adapters\EventAdapter;
use App\Events\Domain\Models\Event;
use App\Events\Domain\Repositories\EventWriteRepository;
use Solarium\Client;

class EventSolrWriteRepository implements EventWriteRepository
{
    public function __construct(
        private readonly Client $client,
        private readonly EventAdapter $eventAdapter
    ) {}

    public function put(Event $event): void
    {
        $update = $this->client->createUpdate();

        foreach ($this->eventAdapter->map($event) as $docData) {
            $doc = $update->createDocument();
            foreach ($docData as $key => $value) {
                $doc->$key = $value;
            }

            $update->addDocument($doc);
        }

        $update->addCommit();
        $this->client->update($update);
    }
}
