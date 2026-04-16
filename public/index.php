<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\App;
use App\Events\Application\Exceptions\RouteNotFoundException;
use App\Events\Application\Router;
use App\Shared\Infrastructure\Http\Request;

try {
    $app = new App();
    /** @var Router $router */
    $router = $app->get(Router::name());

    if (!$router || !($router instanceof Router)) {
        throw new Exception('Router not ready!');
    }

    $response = $router->execute(
        new Request($_SERVER, 'ES')
    );

    foreach ($response->headers as $header => $headerValue) {
        header("$header: $headerValue");
    }
    http_response_code($response->status);
    echo $response->html;
    
} catch (\Throwable $e) {
    if ($e instanceof RouteNotFoundException) {
        http_response_code(404);
    } else {
        http_response_code(500);
    }
    
    $error['error'] = $e->getMessage();
    error_log($e->getTraceAsString());
    echo json_encode($error, JSON_PRETTY_PRINT);
}
