<?php

declare(strict_types=1);

/**
 * Routes de l'API REST.
 *
 * @var \flight\net\Router $router
 */

use App\Api\V1\OrderControllerV1;
use App\Api\V2\OrderControllerV2;
use flight\net\Router;

$router->group('/api/v1', function (Router $router): void {
    $router->get('/orders', [OrderControllerV1::class, 'index']);
    $router->get('/orders/@id:[0-9]+', [OrderControllerV1::class, 'show']);
    $router->post('/orders', [OrderControllerV1::class, 'store']);
    $router->put('/orders/@id:[0-9]+', [OrderControllerV1::class, 'update']);
    $router->delete('/orders/@id:[0-9]+', [OrderControllerV1::class, 'destroy']);
});

$router->group('/api/v2', function (Router $router): void {
    $router->get('/orders', [OrderControllerV2::class, 'index']);
    $router->get('/orders/@id:[0-9]+', [OrderControllerV2::class, 'show']);
    $router->post('/orders', [OrderControllerV2::class, 'store']);
    $router->put('/orders/@id:[0-9]+', [OrderControllerV2::class, 'update']);
    $router->delete('/orders/@id:[0-9]+', [OrderControllerV2::class, 'destroy']);
});
