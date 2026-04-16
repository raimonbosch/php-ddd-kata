<?php

namespace App\Events\Infrastructure\Repositories\Cache;

use App\Events\Domain\Repositories\CacheRepository;
use Redis;

class RedisCache implements CacheRepository {
    public const EVENT_LITE_CACHE_TTL = 86400;

    public function __construct(
        private readonly Redis $redisClient
    ) { }

    public function get(string $key): array {
        $value = $this->redisClient->get($key);
        $arr = json_decode($value, true);
        if (!is_array($arr)) {
            return [];
        }

        return $arr;
    }

    public function put(string $key, array $value): void {
        $strValue = json_encode($value);
        if ($strValue !== false) {
            $this->redisClient->set($key, $strValue, ['ex' => self::EVENT_LITE_CACHE_TTL]);
        }
    }
}