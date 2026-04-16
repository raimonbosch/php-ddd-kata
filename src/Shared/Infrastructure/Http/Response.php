<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

class Response {
    public function __construct(
        public readonly string $html, 
        public readonly int $status,
        public readonly array $headers
    ) { }
}