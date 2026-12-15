<?php

/**
 * Services + Dice DI wiring.
 *
 * Bootstrap (web) provides:
 *   @var \flight\Engine<object> $app
 *   @var \App\Utils\Config      $config
 *   @var string                 $projectRoot
 *   @var string                 $ds
 *   @var string                 $nonce
 *
 * Runway 1.x also requires this file after loading config.php, with $config as
 * the raw array and no $app. Skip full wiring in that CLI context.
 */

use App\Api\Reponse;
use App\Utils\Auth;
use App\Utils\Config;
use App\Utils\Csrf;
use App\Utils\DatabaseFactory;
use App\Utils\Flash;
use App\Utils\FormToken;
use App\Utils\Mailer;
use Dice\Dice;
use flight\database\SimplePdo;
use flight\debug\tracy\TracyExtensionLoader;
use flight\Engine;
use flight\Session;
use Tracy\Debugger;
use Tracy\ILogger;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

// Runway loads config.php then services.php for config:get/set. No Engine yet.
if (!isset($app) || !($app instanceof Engine) || !($config instanceof Config)) {
    return;
}

// ---------------------------------------------------------------------------
// Tracy
// ---------------------------------------------------------------------------
$logDir = $projectRoot . $ds . 'app' . $ds . 'log';
if (!is_dir($logDir)) {
    mkdir($logDir, 0775, true);
}

if ($config->isDebug()) {
    Debugger::enable(Debugger::Development);
} else {
    Debugger::enable(Debugger::Production);
}
Debugger::$logDirectory = $logDir;
Debugger::$strictMode = true;

if ($config->isDebug() && PHP_SAPI !== 'cli' && class_exists(TracyExtensionLoader::class)) {
    new TracyExtensionLoader($app);
}

// ---------------------------------------------------------------------------
// Database (SimplePdo) — optional if driver is empty
// ---------------------------------------------------------------------------
$db = null;
if (DatabaseFactory::isEnabled($config)) {
    $db = DatabaseFactory::create($config);
    $db->exec('PRAGMA foreign_keys=ON;');
    // Optional Flight::db() for ecosystem code; app layer should inject SimplePdo
    $app->map('db', function () use ($db) {
        return $db;
    });
}

// ---------------------------------------------------------------------------
// Twig
// ---------------------------------------------------------------------------
$viewsPath = $projectRoot . $ds . 'app' . $ds . 'views';
$twigCache = $projectRoot . $ds . 'app' . $ds . 'cache' . $ds . 'twig';
if (!is_dir($twigCache)) {
    mkdir($twigCache, 0775, true);
}

$loader = new FilesystemLoader($viewsPath);
$twig = new Environment($loader, [
    'cache' => $config->isDebug() ? false : $twigCache,
    'debug' => $config->isDebug(),
    'auto_reload' => $config->isDebug(),
]);

$twig->addGlobal('csp_nonce', $nonce);
$twig->addGlobal('app_env', $config->env());
// Always trailing slash so {{ base_url }}posts joins correctly under subpaths
$twig->addGlobal('base_url', $config->baseUrl());

// Map Flight render → Twig (single documented view path)
$app->map('render', function (string $template, array $data = []) use ($app, $twig) {
    // Allow "welcome" or "welcome.twig"
    if (substr($template, -5) !== '.twig') {
        $template .= '.twig';
    }
    $app->response()->write($twig->render($template, $data));
});

$reponse = new Reponse($app);

$app->map('notFound', function () use ($app, $twig, $reponse) {
    if (str_starts_with((string) $app->request()->url, '/api')) {
        $app->response()->clearBody();
        $reponse->erreur('Route introuvable', 404);
        $app->response()->send();
        return;
    }
    $app->response()->clearBody()->status(404)->write($twig->render('errors/404.twig'))->send();
});

$app->map('error', function (\Throwable $e) use ($app, $twig, $reponse) {
    Debugger::log($e, ILogger::EXCEPTION);
    if (str_starts_with((string) $app->request()->url, '/api')) {
        $app->response()->clearBody();
        $reponse->erreur('Erreur interne du serveur', 500);
        $app->response()->send();
        return;
    }
    $app->response()->clearBody()->status(500)->write($twig->render('errors/500.twig'))->send();
});

$app->map('badRequest', function () use ($app, $twig) {
    $app->halt(400, $twig->render('errors/400.twig'));
});

// ---------------------------------------------------------------------------
// Session (flightphp/session)
// ---------------------------------------------------------------------------
$sessionOptions = [
    'prefix' => (string) $config->get('session.prefix', 'flight_sess_'),
    'auto_commit' => true,
];
$savePath = $config->get('session.save_path');
if ($savePath !== null && $savePath !== '') {
    $sessionOptions['save_path'] = (string) $savePath;
}
// Defer session start on CLI
if (PHP_SAPI === 'cli') {
    $sessionOptions['start_session'] = false;
}
$session = new Session($sessionOptions);

$csrf = new Csrf($session);
$flash = new Flash($session);

$twig->addFunction(new TwigFunction('remember_list', function (string $name) use ($app, $session): string {
    $session->set('list_url.' . $name, $app->request()->url);
    return '';
}));
$twig->addFunction(new TwigFunction('list_url', function (string $name) use ($session): string {
    $url = ltrim((string) $session->get('list_url.' . $name), '/');
    return str_starts_with($url, $name) ? $url : $name;
}));

// Chemin courant sans base_url ni query string, pour marquer l'onglet actif du menu
$twig->addFunction(new TwigFunction('current_path', function () use ($app, $config): string {
    $path = (string) parse_url((string) $app->request()->url, PHP_URL_PATH);
    $base = rtrim((string) parse_url($config->baseUrl(), PHP_URL_PATH), '/');
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }
    return trim($path, '/');
}));

$formToken = new FormToken($session);

$twig->addGlobal('csrf_token', ($csrf->token()));
$twig->addFunction(new TwigFunction('flash_messages', function () use ($flash) {
    return $flash->pull();
}));
$twig->addFunction(new TwigFunction('form_token', function () use ($formToken) {
    return $formToken->issue();
}));

// ---------------------------------------------------------------------------
// Dice + Engine substitutions (required — see Flight DI docs)
// ---------------------------------------------------------------------------
$container = new Dice();

// Critical: reuse the same Engine instance; do not construct a new one
$substitutions = [
    Engine::class => $app,
    Config::class => $config,
    Environment::class => $twig,
    Session::class => $session,
];

if ($db instanceof SimplePdo) {
    $substitutions[SimplePdo::class] = $db;
}

// Mailer créé ici : Dice n'a pas à lire son paramètre string
// (avec PHP 8.5, Dice déclenche un avertissement « deprecated » sur les paramètres scalaires)
$substitutions[Mailer::class] = new Mailer($logDir . $ds . 'mail.log');

$container = $container->addRule('*', [
    'substitutions' => $substitutions,
]);

// Shared rules for classes resolved by name (belt + suspenders)
$container = $container->addRule(Config::class, ['shared' => true]);
$container = $container->addRule(Environment::class, ['shared' => true]);
$container = $container->addRule(Session::class, ['shared' => true]);
$container = $container->addRule(Auth::class, ['shared' => true]);
if ($db instanceof SimplePdo) {
    $container = $container->addRule(SimplePdo::class, ['shared' => true]);
}

$twig->addFunction(new TwigFunction('current_user', function () use ($app) {
    return $app->make(Auth::class)->user();
}));

$app->registerContainerHandler(function ($class, $params) use ($container) {
    return $container->create($class, $params);
});

// Helper for non-route code: $app->make(SomeClass::class)
$app->map('make', function ($class, $params = []) use ($container) {
    return $container->create($class, $params);
});