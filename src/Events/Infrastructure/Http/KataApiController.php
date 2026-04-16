<?php

declare(strict_types=1);

namespace App\Events\Infrastructure\Http;

use App\Events\Application\Dtos\SearchByDateRequest;
use App\Events\Application\UseCases\SearchByDateUseCase;
use App\Shared\Infrastructure\Http\Request;
use App\Shared\Infrastructure\Http\Response;
use Exception;

final class KataApiController
{
    public function __construct(
        private readonly SearchByDateUseCase $useCase,
    ) {}

    public function execute(Request $request): Response
    {
        try {
            $searchRequest = $this->prepareSearchRequest($request);
            $result = $this->useCase->execute($searchRequest);
        } catch (Exception $e) {
            $errorMessage = $e->getMessage();
            error_log($e->getTraceAsString());

            return new Response(
                json_encode(['error' => $errorMessage]),
                500,
                ['Content-Type' => 'application/json']
            );
        }

        $items = $result->toArray();
        $dataOutput = [
            'items' => $items,
            'meta' => [
                'total' => count($items),
                'from' => $searchRequest->fromDate,
                'to' => $searchRequest->untilDate,
            ],
        ];

        return new Response(
            json_encode($dataOutput, JSON_PRETTY_PRINT),
            200,
            ['Content-Type' => 'application/json']
        );
    }

    private function prepareSearchRequest(Request $request): SearchByDateRequest
    {
        $params = $request->getParams();

        if (!empty($params['from']) && !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $params['from'])) {
            throw new Exception('from parameter format is invalid.');
        }

        if (!empty($params['to']) && !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $params['to'])) {
            throw new Exception('to parameter format is invalid.');
        }

        $searchRequest = new SearchByDateRequest();
        $searchRequest->fromDate = $params['from'] ?? null;
        $searchRequest->untilDate = $params['to'] ?? null;

        return $searchRequest;
    }
}
