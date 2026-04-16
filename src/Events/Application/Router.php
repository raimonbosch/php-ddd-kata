<?php

declare(strict_types=1);

namespace App\Events\Application;

use App\Events\Infrastructure\Http\KataApiController;
use App\Shared\Application\ApplicationService;
use App\Events\Application\Exceptions\RouteNotFoundException;
use App\Shared\Infrastructure\Http\Request;
use App\Shared\Infrastructure\Http\Response;
use Exception;

//TODO: Include a Router from a framework
final class Router extends ApplicationService {
    public function __construct(
        private readonly KataApiController $kataApiController
    ) { }
    
    public function execute(Request $request): Response
    {
        if (str_starts_with($request->getRequestUri(), '/search')) {
            return $this->kataApiController->execute($request);
        }
        

        throw new RouteNotFoundException('No route found');
    }
}
