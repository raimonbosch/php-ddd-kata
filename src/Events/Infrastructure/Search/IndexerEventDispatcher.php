<?php
declare(strict_types=1);

namespace App\Events\Infrastructure\Search;

use Psr\EventDispatcher\EventDispatcherInterface;

class IndexerEventDispatcher implements EventDispatcherInterface {
    public function dispatch(object $event)
    {
        //This dispatcher is required by Solarium, nothing to do here by now...
    }
}