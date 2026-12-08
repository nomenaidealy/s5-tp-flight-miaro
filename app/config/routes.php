<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 */

use App\Controller\HomeController;
use App\Middleware\SecurityHeadersMiddleware;
use flight\net\Router;
use App\Controller\CustomerController;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [HomeController::class, 'index']);

    // Propriétaires : toutes les adresses commencent par /customers
    $router->group('/customers', function (Router $router) {
        $router->get('', [CustomerController::class, 'index']);
        $router->post('', [CustomerController::class, 'store']);
        $router->get('/new', [CustomerController::class, 'create']);
        $router->get('/@id:[0-9]+', [CustomerController::class, 'show']);
        $router->get('/@id:[0-9]+/edit', [CustomerController::class, 'edit']);
        $router->post('/@id:[0-9]+/edit', [CustomerController::class, 'update']);
        $router->get('/@id:[0-9]+/delete', [CustomerController::class, 'confirmDelete']);
        $router->post('/@id:[0-9]+/delete', [CustomerController::class, 'destroy']);
    });
}, [SecurityHeadersMiddleware::class]);
