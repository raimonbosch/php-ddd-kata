<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

class Request {
    public function __construct(
        public array $server, 
        public string $country
    ) {
        $this->server = array_change_key_case($server, CASE_LOWER);
        $this->country = $country;
    }

    public function getParams(): array
    {
        if (!empty($this->server['query_string'])) {
            $params = [];
            $queryString = $this->server['query_string'];
            parse_str($queryString, $params);

            return $params;
        }

        return [];
    }

    public function getRequestUri(): string
    {
        return $this->server['request_uri'];
    }
}