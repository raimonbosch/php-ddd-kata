# PHP DDD Events Kata

## Exercise goals

This project is a backend engineering kata designed to practice building a clean, high-throughput event search service in pure PHP (without a full-stack framework). Its main goals are:

- **Sync and index an external catalog:** periodically fetch event listings from a simulated flaky provider API (JSON catalog with emulated latency and occasional 500 errors) and index them into Apache Solr, skipping unchanged events via in-memory content hashing.
- **Serve fast date-range search queries:** expose a JSON `GET /search?from=...&to=...` endpoint backed by Redis caching and Solr.
- **Apply DDD & clean architecture:** separate Domain, Application, and Infrastructure layers using value objects, builders, adapters, DTOs, and repository decorators.
- **Benchmark and reason about scalability:** load-test the stack (`Caddy + PHP-FPM + Redis + Solr`) with a Python stress tester and analyze how to scale beyond the single-node bottleneck.

## Solution provided

> make install

> make start

Then you query:

> http://localhost:8082/search?from=2026-01-01T00:00:00Z&to=2027-01-01T00:00:00Z

You can run tests with the following:

> make test

> make stress-test

### Main components

If you look into the docker-compose.yml you will find the different components used for this solution.

#### fpm.kata

This has the configuration of the PHP-FPM worker. Provides a high-performance process manager for PHP. It is a standard way of serving PHP since version 7+.

However, there are other options such as FrankenPHP or OpenSwoole that might be interesting to consider because they use an architecture similar to the Node.js event-loop. I tested them other times, but the error rate was too high. So I decided to go with a more classical solution this time.

#### caddy.kata

This is a replacement for Apache2 and Nginx written in Golang. Is it known for being very performant and having a "no-headache" configuration. Furthermore, it provides a native integration with PHP-FPM and some extra features like static caching with Souin. Which would be a great addition to the architecture.

#### solr.kata

Solr is a open source search engine. For my backend I chose Solr as main storage because it provides a great performance filtering and it is a great pick for API-based solutions. Providing a great performance in requests per second. This is a pick to focus more on the high-performance part of the Challenge.

#### redis.kata

Redis is a in-memory data store that can act as caching layer for your apps, so you don't have to hit the slow database every time.

In this case I chose Redis as cache. So if a user queries twice for the same date range, the second time will retrieve from Redis instead of Solr. That would save one HTTP request and improve requests per second.

#### solr-indexer.kata

This is a backend process written in PHP that will be querying to the Kata API every 15 seconds and populate our Solr dataset, so it is ready for queries.

Here I created the Event model to support that with Event, Plan and Zone. Which pretty much holds the same information provided by the Kata API.

#### stress-test.kata

This is another python backend process which will allow you to test the requests/second of the app and figure out scenarions where you can't keep the pace. This script has been generated with Gemini Flash algorithm.

> make stress-test

or if you want to play with the parameters

> docker compose run --rm stress-test.kata python3 bin/stress_test.py -f tests/Datasets/stress-test.json --threads=10 --iterations=20 --delay=5

In this example I would iterate for the same urls of my dataset 20 times with 10 threads in parallel and providing a 5ms waiting time for each request.

```text
🚀 Testing 20000 total requests...
🧵 Threads: 10 | Iterations: 20 | Delay: 5.0ms
----------------------------------------
[Progress: 20000/20000 (100.0%)] ✅ OK: 20000 | ❌ Fail: 0
===================================
🏁 BENCHMARK COMPLETE
===================================
Total Time:      24.14s
Requests/sec:    828.35 rps
Success (200):   20000
```

I was able to get performances closer to 800-1000 rps before starting to degrade the application. By the nature of the Caddy configuration with PHP-FPM usually you would have to wait for Redis or Solr to finish the work and release processes for new queries. So unless you add more Solr or Redis instances the limit would be kept at 1000 rps at most. Even if you add more threads to do the stress test.

To see Solr really fail, you would need an event-loop approach that makes it exceed its memory limits with thousands of queries at the same time. But with the current solution PHP-FPM is bottlenecking and processing the stress test requests like a queue.

## Decisions made

### DDD + Design patterns:

In this case I focused more in the searching part of the problem providing a good business logic there. With the use-case `SearchByDateUseCase` and all the usual DDD layers.

In a pattern design side I used several known patterns such as:

- Decorator for the `EventLiteSearchCachedRepository`
- Builder for the `EventBuilder` and the `EventLiteBuilder`
- Dependency injection for the `App`. In this case is a manual one, but ideally you would introduce a framework here.
- Adapter for the `EventSolrAdapter` or the `EventLiteRedisAdapter`.

### Not using a PHP framework

As you'll see the solution is not using any framework such as Laravel or Symfony for the MVC modelling. I am currently developing my own PHP framework and this is a way of practicing and think about models for each part.

The goal of this is reaching a point where I could benchmark my own framework versus the standard ones. Also, provide something with less security risk and dependencies. But in production with a dedicated team I would probably choose Symfony since it is more battle tested.

### No database

Also another important decision is not introducing any database on this challenge. In the real-world solution the Event domain object would be persisted on a database, so we could develop dashboards or internal tools to edit the events. And this database information about Events would be materialized into EventLite objects when creating the API design. But in this case, since the source-of-truth is the Kata API I don't think it makes sense to create this layer.

### Backend players: Caddy + Solr + Redis

For the backend those are the 3 players I chose. Caddy provides a modern web server more easy to configure than Nginx or Apache2.

Introducing some kind of search engine such as ElasticSearch or Solr for me is a standard on any application. It provides a great response time and gives you features that you'll use in the future. Specially if you work with a catalog of content.

Redis is another important player and it provides a caching-layer for the backend. In that sense it allows you to cut-out some networking time. But I have found several limitations in the number of connections. So probably if I would redo the app I would try out Souin or another kind of in-memory cache.

## Scaling to high throughput (10k+ req/s)

As far as I could see we have several options to get there. One of them would be to use [Souin](https://github.com/darkweak/souin) and provide a cache level integrated into Caddy. Although that would only cover if most of the queries to the system are the same. If not Souin you could use Varnish or configure your api to use a CDN.

The other way would be scalling horizontally with more Solr instances by using [SolrCloud](https://cwiki.apache.org/confluence/display/solr/solrcloud). Also you can add more instances of Redis to do so.

The third way to get there without scaling would be pick some Rust, Elixir or pure Golang solution for the code. That would mean having a more complicated and difficult to maintain business logic, but probably the number of connections per second able to solve would get easily to those numbers.
