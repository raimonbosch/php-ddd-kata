<?php
declare(strict_types=1);

namespace App\Events\Application\Command;

use App\Events\Domain\Repositories\EventRepository;
use App\Events\Domain\Repositories\EventWriteRepository;
use App\Shared\Application\ApplicationService;
use Exception;

final class IndexSearchEngineCommandWorker extends ApplicationService {
    public function __construct(
        private readonly EventWriteRepository $eventWriteRepository,
        private readonly EventRepository $eventRepository,
    ) { }

    public function execute()
    {
        while (true) {
            try {
                $events = $this->eventRepository->getEvents();
                foreach ($events as $event) {
                    $this->eventWriteRepository->put($event);
                }
                error_log('Update index done.');
            } catch (Exception $e) {
                error_log($e->getMessage());
            }

            sleep(15);
        }
    }
}
