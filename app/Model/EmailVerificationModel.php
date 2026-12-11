<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;

final class EmailVerificationModel
{
    public const LIFETIME_HOURS = 24;
    public const MAX_PER_HOUR   = 3;

    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function create(int $userId, string $email): string
    {
        $this->db->runQuery(
            "UPDATE email_verifications SET used_at = datetime('now') WHERE user_id = ? AND used_at IS NULL",
            [$userId]
        );
        $token = bin2hex(random_bytes(32));
        $this->db->runQuery(
            "INSERT INTO email_verifications (user_id, new_email, token_hash, expires_at)
             VALUES (?, ?, ?, datetime('now', '+" . self::LIFETIME_HOURS . " hours'))",
            [$userId, mb_strtolower(trim($email)), hash('sha256', $token)]
        );
        return $token;
    }

    public function canResend(int $userId): bool
    {
        $count = (int) $this->db->fetchField(
            "SELECT COUNT(*) FROM email_verifications
             WHERE user_id = ? AND created_at > datetime('now', '-1 hour')",
            [$userId]
        );
        return $count < self::MAX_PER_HOUR;
    }

    public function findValid(string $token): ?array
    {
        $row = $this->db->runQuery(
            "SELECT * FROM email_verifications
             WHERE token_hash = ? AND used_at IS NULL AND expires_at > datetime('now')",
            [hash('sha256', $token)]
        )->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function pendingEmail(int $userId): ?string
    {
        $email = $this->db->fetchField(
            "SELECT new_email FROM email_verifications
             WHERE user_id = ? AND used_at IS NULL AND expires_at > datetime('now')
             ORDER BY id DESC LIMIT 1",
            [$userId]
        );
        return is_string($email) ? $email : null;
    }

    public function confirm(array $row): bool
    {
        $userId = (int) $row['user_id'];

        $this->db->beginTransaction();
        try {
            $taken = (int) $this->db->fetchField(
                'SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?',
                [$row['new_email'], $userId]
            ) > 0;

            if (!$taken) {
                $this->db->runQuery(
                    "UPDATE users SET email = ?, email_verified_at = datetime('now'), updated_at = datetime('now')
                     WHERE id = ?",
                    [$row['new_email'], $userId]
                );
            }
            $this->db->runQuery(
                "UPDATE email_verifications SET used_at = datetime('now') WHERE user_id = ? AND used_at IS NULL",
                [$userId]
            );
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return !$taken;
    }
}