<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 */

use App\Controller\HomeController;
use App\Controller\PostController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;
use App\Controller\CustomerController;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/customers', [CustomerController::class, 'index']);
    $router->get('/customers/@id:[0-9]+', [CustomerController::class, 'show']);
$router->get('/customers/@id:[0-9]+/delete', [CustomerController::class, 'confirmDelete']);
$router->post('/customers/@id:[0-9]+/delete', [CustomerController::class, 'destroy']);
   
}, [SecurityHeadersMiddleware::class]);
