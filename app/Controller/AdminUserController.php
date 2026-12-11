<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\UserModel;
use App\Utils\AuditLog;
use App\Utils\Auth;
use App\Utils\Csrf;
use App\Utils\Flash;
use flight\Engine;


class AdminUserController
{
    public const ROLES = [
        'user'    => 'Utilisateur',
        'manager' => 'Gestionnaire',
        'admin'   => 'Administrateur',
    ];

    private $app;
    private Auth $auth;
    private UserModel $users;
    private Csrf $csrf;
    private Flash $flash;
    private AuditLog $audit;

    public function __construct(Engine $app, Auth $auth, UserModel $users, Csrf $csrf, Flash $flash, AuditLog $audit)
    {
        $this->app   = $app;
        $this->auth  = $auth;
        $this->users = $users;
        $this->csrf  = $csrf;
        $this->flash = $flash;
        $this->audit = $audit;
    }

    public function index(): void
    {
        $this->app->render('admin/users', [
            'users'      => $this->users->all(),
            'roles'      => self::ROLES,
            'current_id' => (int) $this->auth->user()['id'],
        ]);
    }

    public function update($id): void
    {
        $id = (int) $id;
        $data = $this->app->request()->data;

        $token = $data['csrf_token'] ?? null;
        if (!$this->csrf->check(is_string($token) ? $token : null)) {
            $this->app->badRequest();
            return;
        }

        $before = $this->users->find($id);
        if ($before === null) {
            $this->app->notFound();
            return;
        }

        if ($id === (int) $this->auth->user()['id']) {
            $this->flash->add('error', 'Vous ne pouvez pas modifier votre propre compte.');
            $this->app->redirect('/admin/users');
            return;
        }

        $role   = is_string($data['role'] ?? null) ? $data['role'] : '';
        $active = isset($data['is_active']);

        if ($role !== '' && !array_key_exists($role, self::ROLES)) {
            $this->flash->add('error', 'Rôle inconnu.');
            $this->app->redirect('/admin/users');
            return;
        }
        if ($active && $role === '') {
            $this->flash->add('error', 'Un compte actif doit avoir un rôle.');
            $this->app->redirect('/admin/users');
            return;
        }

        $this->users->setAccess($id, $role === '' ? null : $role, $active);
        $this->audit->record('user.access', 'user', $id, sprintf(
            'rôle : %s → %s ; actif : %d → %d',
            $before['role'] ?? 'aucun',
            $role === '' ? 'aucun' : $role,
            (int) $before['is_active'],
            $active ? 1 : 0
        ));
        $this->flash->add('success', 'Compte mis à jour.');
        $this->app->redirect('/admin/users');
    }
}
