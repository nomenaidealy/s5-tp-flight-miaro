<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\UserModel;
use App\Utils\Auth;
use App\Utils\Csrf;
use App\Utils\Flash;
use flight\Engine;

class AuthController
{
    private const BAD_CREDENTIALS = 'Adresse e-mail ou mot de passe incorrect.';

    private $app;
    private Auth $auth;
    private UserModel $users;
    private Csrf $csrf;
    private Flash $flash;

    public function __construct(Engine $app, Auth $auth, UserModel $users, Csrf $csrf, Flash $flash)
    {
        $this->app   = $app;
        $this->auth  = $auth;
        $this->users = $users;
        $this->csrf  = $csrf;
        $this->flash = $flash;
    }

    public function showLogin(): void
    {
        if ($this->auth->check()) {
            $this->app->redirect('/');
            return;
        }

        $this->renderLogin('', (string) ($this->app->request()->query['next'] ?? ''), null);
    }

    public function login(): void
    {
        $data = $this->app->request()->data;

        $token = $data['csrf_token'] ?? null;
        if (!$this->csrf->check(is_string($token) ? $token : null)) {
            $this->app->halt(400, 'Requête invalide');
            return;
        }

        $email    = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $next     = (string) ($data['next'] ?? '');

        $user = $email === '' ? null : $this->users->findByEmail($email);

        if ($user === null || !password_verify($password, $user['password_hash'])) {
            $this->app->response()->status(401);
            $this->renderLogin($email, $next, self::BAD_CREDENTIALS);
            return;
        }

        // Compte non activé
        if ((int) $user['is_active'] !== 1 || $user['role'] === null) {
            $this->app->response()->status(403);
            $this->renderLogin($email, $next, "Votre compte n'est pas encore activé par un administrateur.");
            return;
        }

        $this->auth->login($user);
        $this->flash->add('success', 'Bienvenue, ' . $user['name'] . '.');
        $this->app->redirect($this->safeNext($next));
    }

    public function logout(): void
    {
        $token = $this->app->request()->data['csrf_token'] ?? null;
        if (!$this->csrf->check(is_string($token) ? $token : null)) {
            $this->app->halt(400, 'Requête invalide');
            return;
        }

        $this->auth->logout();
        $this->flash->add('success', 'Vous êtes déconnecté.');
        $this->app->redirect('/login');
    }

    private function renderLogin(string $email, string $next, ?string $error): void
    {
        $this->app->render('auth/login', [
            'email' => $email,
            'next'  => $next,
            'error' => $error,
        ]);
    }

    private function safeNext(string $next): string
    {
        if ($next === '' || $next[0] !== '/' || str_starts_with($next, '//') || str_contains($next, '\\')) {
            return '/';
        }

        return $next;
    }
}