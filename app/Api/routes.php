<?php

declare(strict_types=1);

/**
 * Routes de l'API REST.
 *
 * @var \flight\net\Router $router
 */

use App\Api\V1\OrderControllerV1;
use flight\net\Router;

$router->group('/api/v1', function (Router $router): void {
    $router->get('/orders', [OrderControllerV1::class, 'index']);
    $router->get('/orders/@id:[0-9]+', [OrderControllerV1::class, 'show']);

});
