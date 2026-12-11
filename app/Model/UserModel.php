<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;

class UserModel
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([mb_strtolower(trim($email))]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function create(string $name, string $email, string $passwordHash): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (name, email, password_hash, role, is_active) VALUES (?, ?, ?, NULL, 0)'
        );
        $stmt->execute([trim($name), mb_strtolower(trim($email)), $passwordHash]);

        return (int) $this->db->lastInsertId();
    }

    public function all(): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, email, role, is_active, created_at, email_verified_at
               FROM users
              ORDER BY created_at DESC, id DESC'
        );
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function setAccess(int $id, ?string $role, bool $active): void
    {
        $stmt = $this->db->prepare(
            "UPDATE users SET role = ?, is_active = ?, updated_at = datetime('now') WHERE id = ?"
        );
        $stmt->execute([$role, $active ? 1 : 0, $id]);
    }

    public function emailTaken(string $email, int $exceptId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM users WHERE email = ? AND id <> ?');
        $stmt->execute([mb_strtolower(trim($email)), $exceptId]);

        return $stmt->fetchColumn() !== false;
    }

    public function updateProfile(int $id, string $name, string $email): void
    {
        $stmt = $this->db->prepare(
            "UPDATE users SET name = ?, email = ?, updated_at = datetime('now') WHERE id = ?"
        );
        $stmt->execute([trim($name), mb_strtolower(trim($email)), $id]);
    }

    public function updatePassword(int $id, string $hash): void
    {
        $stmt = $this->db->prepare(
            "UPDATE users SET password_hash = ?, updated_at = datetime('now') WHERE id = ?"
        );
        $stmt->execute([$hash, $id]);
    }
}
