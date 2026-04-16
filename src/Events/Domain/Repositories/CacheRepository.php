<?php

namespace App\Events\Domain\Repositories;

interface CacheRepository {
    public function get(string $key): array;
    public function put(string $key, array $value): void;
}