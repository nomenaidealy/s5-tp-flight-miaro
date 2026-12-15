<?php

/**
 * Routes de l'application Miaro.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 * @var \Twig\Environment $twig  (créé dans services.php)
 */

use App\Controller\AdminUserController;
use App\Controller\AuditController;
use App\Controller\AuthController;
use App\Controller\CustomerController;
use App\Controller\EmailVerificationController;
use App\Controller\ProductController;
use App\Controller\OrderController;
use App\Controller\HomeController;
use App\Controller\ProfileController;
use App\Controller\RegisterController;
use App\Controller\TrashController;
use App\Middleware\RoleMiddleware;
use App\Controller\PasswordResetController;
use App\Controller\DashboardController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\Auth;
use flight\net\Router;

$auth    = $app->make(Auth::class);
$twigEnv = $twig;
$staff   = new RoleMiddleware($app, $auth, $twigEnv, ['user', 'manager']);
$manager = new RoleMiddleware($app, $auth, $twigEnv, ['manager']);
$admin   = new RoleMiddleware($app, $auth, $twigEnv, ['admin']);
$logged  = new RoleMiddleware($app, $auth, $twigEnv);

$router->group('', function (Router $router) use ($staff, $manager, $admin, $logged) {
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/dashboard', [DashboardController::class, 'index'])->addMiddleware($staff);

    $router->get('/profile', [ProfileController::class, 'show'])->addMiddleware($logged);
    $router->post('/profile/info', [ProfileController::class, 'updateInfo'])->addMiddleware($logged);
    $router->post('/profile/password', [ProfileController::class, 'updatePassword'])->addMiddleware($logged);

    // Authentification
    $router->get('/register', [RegisterController::class, 'show']);
    $router->post('/register', [RegisterController::class, 'register']);
    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->post('/logout', [AuthController::class, 'logout'])->addMiddleware($logged);

    $router->get('/forgot-password', [PasswordResetController::class, 'showRequest']);
    $router->post('/forgot-password', [PasswordResetController::class, 'sendLink']);
    $router->get('/reset-password', [PasswordResetController::class, 'showReset']);
    $router->post('/reset-password', [PasswordResetController::class, 'reset']);
    // Vérification de l'adresse e-mail (public : le lien est cliqué avant toute connexion)
    $router->get('/verify-email', [EmailVerificationController::class, 'verify']);
    $router->get('/verify-email/resend', [EmailVerificationController::class, 'showResend']);
    $router->post('/verify-email/resend', [EmailVerificationController::class, 'resend']);

    // Propriétaires : réservé aux rôles user et manager
    $router->group('/customers', function (Router $router) use ($manager) {
        $router->get('', [CustomerController::class, 'index']);
        $router->post('', [CustomerController::class, 'store']);
        $router->get('/new', [CustomerController::class, 'create']);
        $router->get('/search', [CustomerController::class, 'search']);
        $router->get('/@id:[0-9]+', [CustomerController::class, 'show']);
        $router->get('/@id:[0-9]+/edit', [CustomerController::class, 'edit']);
        $router->post('/@id:[0-9]+/edit', [CustomerController::class, 'update']);

        // Suppression : gestionnaire seulement
        $router->get('/@id:[0-9]+/delete', [CustomerController::class, 'confirmDelete'])
            ->addMiddleware($manager);
        $router->post('/@id:[0-9]+/delete', [CustomerController::class, 'destroy'])
            ->addMiddleware($manager);
    }, [$staff]);


    // Catalogue : lecture pour user et manager, écriture pour manager seulement
    $router->group('/products', function (Router $router) use ($manager) {
        $router->get('', [ProductController::class, 'index']);
        $router->get('/@id:[0-9]+', [ProductController::class, 'show']);

        $router->get('/new', [ProductController::class, 'create'])->addMiddleware($manager);
        $router->post('', [ProductController::class, 'store'])->addMiddleware($manager);
        $router->get('/@id:[0-9]+/edit', [ProductController::class, 'edit'])->addMiddleware($manager);
        $router->post('/@id:[0-9]+/edit', [ProductController::class, 'update'])->addMiddleware($manager);
        $router->get('/@id:[0-9]+/delete', [ProductController::class, 'confirmDelete'])->addMiddleware($manager);
        $router->post('/@id:[0-9]+/delete', [ProductController::class, 'destroy'])->addMiddleware($manager);
    }, [$staff]);

    // Passages : user et manager ; « ses propres passages » est vérifié dans le contrôleur
    $router->group('/orders', function (Router $router) use ($manager) {
        $router->get('', [OrderController::class, 'index']);
        $router->get('/new', [OrderController::class, 'create']);
        $router->post('', [OrderController::class, 'store']);
        $router->get('/@id:[0-9]+', [OrderController::class, 'show']);
        $router->get('/@id:[0-9]+/edit', [OrderController::class, 'edit']);
        $router->post('/@id:[0-9]+/edit', [OrderController::class, 'update']);
        $router->post('/@id:[0-9]+/status', [OrderController::class, 'changeStatus']);
        $router->get('/@id:[0-9]+/cancel', [OrderController::class, 'confirmCancel'])->addMiddleware($manager);
        $router->post('/@id:[0-9]+/delete', [OrderController::class, 'destroy'])->addMiddleware($manager);
    }, [$staff]);

    // Administration : administrateur seulement
    $router->group('/admin', function (Router $router) {
        // Comptes
        $router->get('/users', [AdminUserController::class, 'index']);
        $router->post('/users/@id:[0-9]+', [AdminUserController::class, 'update']);

        // Journal des actions sensibles
        $router->get('/journal', [AuditController::class, 'index']);

        // Corbeille
        $router->group('/trash', function (Router $router) {
            $router->get('', [TrashController::class, 'index']);
            $router->get('/@type:customers|products/@id:[0-9]+/purge', [TrashController::class, 'confirmPurge']);
            $router->post('/@type:customers|products/@id:[0-9]+/purge', [TrashController::class, 'purge']);
            $router->post('/@type:customers|products/@id:[0-9]+/restore', [TrashController::class, 'restore']);
        });
    }, [$admin]);
}, [SecurityHeadersMiddleware::class]);
