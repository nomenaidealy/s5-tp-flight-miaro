<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Utils\Auth;
use flight\Engine;
use Twig\Environment;

class RoleMiddleware
{
    /** @var Engine<object> */
    private $app;

    private Auth $auth;
    private Environment $twig;

    /** @var string[] */
    private array $roles;

  
    public function __construct(Engine $app, Auth $auth, Environment $twig, array $roles = [])
    {
        $this->app   = $app;
        $this->auth  = $auth;
        $this->twig = $twig;
        $this->roles = $roles;
    }

   
    public function before(array $params): void
    {
       
        if (!$this->auth->check()) {
            $next = $this->app->request()->url;
            $this->app->response()->header('Location', '/login?next=' . rawurlencode($next));
            $this->app->halt(303);
            return;
        }


        if ($this->roles !== [] && !$this->auth->hasRole(...$this->roles)) {
            $this->app->halt(403, $this->twig->render('errors/403.twig'));
        }
    }
}