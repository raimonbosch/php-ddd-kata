<?php

declare(strict_types=1);

namespace App;

use App\Events\Application\Adapters\SearchByDateDtoAdapter;
use App\Shared\Application\ApplicationService;
use App\Events\Application\Command\IndexSearchEngineCommandWorker;
use App\Events\Application\Router;
use App\Events\Application\UseCases\SearchByDateUseCase;
use App\Events\Infrastructure\Adapters\EventLiteRedisAdapter;
use App\Events\Infrastructure\Adapters\EventSolrAdapter;
use App\Events\Infrastructure\Http\KataApiController;
use App\Events\Infrastructure\Repositories\Cache\RedisCache;
use App\Events\Infrastructure\Repositories\Cache\LocalFileCache;
use App\Events\Infrastructure\Repositories\EventLiteSolrSearchRepository;
use App\Events\Infrastructure\Repositories\EventLiteSearchCachedRepository;
use App\Events\Infrastructure\Repositories\EventSolrWriteRepository;
use App\Events\Infrastructure\Repositories\FakeKataApiRepository;
use App\Shared\Domain\Config;
use App\Events\Infrastructure\Search\IndexerEventDispatcher;
use Redis;
use RedisException;
use Solarium\Client;
use Solarium\Core\Client\Adapter\Curl;

//TODO: Use a injection library or use a more clean pattern
//TODO: Introduce App modules for each folder like in Nest.js
final class App {
    public function get($name): ApplicationService|null {
        if ($name === IndexSearchEngineCommandWorker::name()) {
            return new IndexSearchEngineCommandWorker(
                new EventSolrWriteRepository(
                    $this->getSolariumClient(), 
                    new EventSolrAdapter()
                ),
                new FakeKataApiRepository()
            );
        }

        if ($name === Router::name()) {
            $controller = null;
            try {
                $redisClient = $this->connectToRedis();
            } catch (RedisException $r) {
                error_log($r->getMessage() . '. Using solr instead.');
                $controller = new KataApiController(
                    new SearchByDateUseCase(
                        $this->getEventLiteSolrSearchRepository(),
                        new SearchByDateDtoAdapter()
                    )
                );
            }

            if (!$controller) {
                $controller = new KataApiController(
                    new SearchByDateUseCase(
                        $this->getEventLiteRedisSearchCachedRepository($redisClient),
                        new SearchByDateDtoAdapter()
                    )
                );
            }

            return new Router($controller);
        }

        return null;
    }

    private function getEventLiteSolrSearchRepository(): EventLiteSolrSearchRepository
    {
        return new EventLiteSolrSearchRepository(
            $this->getSolariumClient(), 
            new EventSolrAdapter()
        );
    }

    private function getEventLiteLocalCacheSearchCachedRepository(Redis $redisClient): EventLiteSearchCachedRepository
    {
        return new EventLiteSearchCachedRepository(
            new LocalFileCache(),
            $this->getEventLiteSolrSearchRepository(),
            new EventLiteRedisAdapter()
        );
    }

    private function getEventLiteRedisSearchCachedRepository(Redis $redisClient): EventLiteSearchCachedRepository
    {
        return new EventLiteSearchCachedRepository(
            new RedisCache($redisClient),
            $this->getEventLiteSolrSearchRepository(),
            new EventLiteRedisAdapter()
        );
    }

    private function getSolariumClient(): Client
    {
        return new Client(
            new Curl(), 
            new IndexerEventDispatcher(), 
            Config::$solrConfig
        );
    }

    private function connectToRedis(): Redis
    {
        $redisClient = new Redis();
        $redisClient->connect(
            Config::$redisConfig['host'], 
            Config::$redisConfig['port']
        );

        return $redisClient;
    }
}