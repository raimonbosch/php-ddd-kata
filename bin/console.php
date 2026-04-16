<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\App;
use App\Events\Application\Command\IndexSearchEngineCommandWorker;

$app = new App();

switch ($argv[1]) {
    case IndexSearchEngineCommandWorker::name():
        /** @var IndexSearchEngineCommandWorker $indexer */
        $indexer = $app->get(IndexSearchEngineCommandWorker::name());
        $indexer->execute();
        break;
    default:
        echo "Provide a valid command";
        break;

}