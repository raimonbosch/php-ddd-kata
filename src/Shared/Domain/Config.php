<?php

declare(strict_types=1);

namespace App\Shared\Domain;

class Config {
    public static string $rootDir = '/var/www/html';

    public static array $solrConfig = [
        'endpoint' => [
            'solr' => [
                'host' => 'solr.kata',
                'port' => 8983,
                'path' => '/',
                'core' => 'schemaless_index',
            ]
        ]
    ];

    public static array $redisConfig = [
        'host' => 'redis.kata',
        'port' => 6379
    ];
}