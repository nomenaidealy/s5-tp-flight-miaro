<?php

declare(strict_types=1);

namespace App\Utils;

use App\Model\UserModel;
use flight\Session;

class Auth
{
    private const KEY = 'user_id';

    private Session $session;
    private UserModel $users;

    private ?array $current = null;

    private $loaded = false;

    public function __construct(Session $session, UserModel $users)
    {
        $this->session = $session;
        $this->users = $users;
    }

    public function login(array $user): void
    {
        $this->session->regenerate(true);
        $this->session->set(self::KEY, (int) $user['id']);
        $this->loaded = false;
    }

    public function logout(): void
    {
        $this->session->delete(self::KEY);
        $this->session->regenerate(true);
        $this->current = null;
    }

    public function user(): ?array
    {
        if ($this->loaded) {
            return $this->current;
        }

        $id = $this->session->get(self::KEY);
        $user = is_int($id) ? $this->users->find($id) : null;

        if ($user === null || (int) $user['is_active'] !== 1 || $user['role'] === null) {
            if ($id !== null) {
                $this->session->delete(self::KEY);
            }
            $user = null;
        }

        $this->current = $user;
        $this->loaded = true;

        return $this->current;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function hasRole(string ...$roles): bool
    {
        $user = $this->user();

        return $user !== null && in_array($user['role'], $roles, true);
    }
}
