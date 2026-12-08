<?php


use App\Controller\CustomerController;
use App\Controller\HomeController;
use App\Controller\RegisterController;
use App\Middleware\RoleMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\Auth;
use flight\net\Router;
use Twig\Environment;
use App\Controller\AuthController;

$auth    = $app->make(Auth::class);
$twigEnv = $app->get('twig');
$staff   = new RoleMiddleware($app, $auth, $twigEnv, ['user', 'manager']);
$manager = new RoleMiddleware($app, $auth, $twigEnv, ['manager']);
$admin   = new RoleMiddleware($app, $auth, $twigEnv, ['admin']);
$logged  = new RoleMiddleware($app, $auth, $twigEnv);

$router->group('', function (Router $router) use ($config, $staff, $manager) {
    $router->get('/', [HomeController::class, 'index']);

    // Propriétaires : réservé aux rôles user et manager
    $router->group('/customers', function (Router $router) use ($manager) {
        $router->get('', [CustomerController::class, 'index']);
        $router->post('', [CustomerController::class, 'store']);
        $router->get('/new', [CustomerController::class, 'create']);
        $router->get('/@id:[0-9]+', [CustomerController::class, 'show']);
        $router->get('/@id:[0-9]+/edit', [CustomerController::class, 'edit']);
        $router->post('/@id:[0-9]+/edit', [CustomerController::class, 'update']);

        // Suppression : gestionnaire seulement
        $router->get('/@id:[0-9]+/delete', [CustomerController::class, 'confirmDelete'])
            ->addMiddleware($manager);
        $router->post('/@id:[0-9]+/delete', [CustomerController::class, 'destroy'])
            ->addMiddleware($manager);
    }, [$staff]);

    $router->get('/register', [RegisterController::class, 'show']);
    $router->post('/register', [RegisterController::class, 'register']);
    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->post('/logout', [AuthController::class, 'logout']);
}, [SecurityHeadersMiddleware::class]);