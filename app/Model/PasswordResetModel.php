<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;

final class PasswordResetModel
{
    public const LIFETIME_MINUTES = 30;

    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function tooManyRequests(string $email, string $ip): bool
    {
        $byEmail = (int) $this->db->fetchField(
            "SELECT COUNT(*) FROM password_reset_requests
             WHERE email = ? AND created_at > datetime('now', '-1 hour')",
            [mb_strtolower($email)]
        );
        $byIp = (int) $this->db->fetchField(
            "SELECT COUNT(*) FROM password_reset_requests
             WHERE ip = ? AND created_at > datetime('now', '-1 hour')",
            [$ip]
        );
        return $byEmail >= 3 || $byIp >= 10;
    }

    public function logRequest(string $email, string $ip): void
    {
        $this->db->runQuery(
            'INSERT INTO password_reset_requests (email, ip) VALUES (?, ?)',
            [mb_strtolower($email), $ip]
        );
    }

    /** Renvoie le jeton EN CLAIR ; seul son hachage est stocké. */
    public function create(int $userId): string
    {
        $this->db->runQuery(
            "UPDATE password_resets SET used_at = datetime('now') WHERE user_id = ? AND used_at IS NULL",
            [$userId]
        );
        $token = bin2hex(random_bytes(32));
        $this->db->runQuery(
            "INSERT INTO password_resets (user_id, token_hash, expires_at)
             VALUES (?, ?, datetime('now', '+" . self::LIFETIME_MINUTES . " minutes'))",
            [$userId, hash('sha256', $token)]
        );
        return $token;
    }

    public function findValid(string $token): ?array
    {
        $stmt = $this->db->runQuery(
            "SELECT * FROM password_resets
             WHERE token_hash = ? AND used_at IS NULL AND expires_at > datetime('now')",
            [hash('sha256', $token)]
        );
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function consume(int $resetId): void
    {
        $this->db->runQuery(
            "UPDATE password_resets SET used_at = datetime('now') WHERE id = ?",
            [$resetId]
        );
    }
}