<?php

declare(strict_types=1);

namespace App\Model;

use App\Utils\Paginator;
use flight\database\SimplePdo;
use PDO;

class AuditLogModel
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function search(array $filters, int $page, int $perPage = 20): array
    {
        $where  = [];
        $params = [];

        if ($filters['action'] !== '') {
            $where[]  = 'a.action = ?';
            $params[] = $filters['action'];
        }
        if ($filters['user'] > 0) {
            $where[]  = 'a.user_id = ?';
            $params[] = $filters['user'];
        }
        // created_at est enregistré en UTC par SQLite ; les dates du filtre sont des jours locaux
        // (Madagascar) : on convertit le début et la fin de journée en UTC avant de comparer.
        if ($filters['from'] !== '') {
            $where[]  = 'a.created_at >= ?';
            $params[] = self::toUtc($filters['from'] . ' 00:00:00');
        }
        if ($filters['to'] !== '') {
            $where[]  = 'a.created_at < ?';
            $params[] = self::toUtc($filters['to'] . ' 00:00:00 +1 day');
        }

        return Paginator::paginate(
            $this->db,
            'a.*, u.name AS user_name',
            'FROM audit_log a LEFT JOIN users u ON u.id = a.user_id',
            $where,
            $params,
            'a.created_at DESC, a.id DESC',
            $page,
            $perPage
        );
    }

    private static function toUtc(string $local): string
    {
        return (new \DateTimeImmutable($local))->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    public function users(): array
    {
        $stmt = $this->db->prepare(
            'SELECT DISTINCT u.id, u.name FROM audit_log a JOIN users u ON u.id = a.user_id ORDER BY u.name'
        );
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function insert(?int $userId, string $action, ?string $targetType, ?int $targetId, ?string $details, ?string $ip): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO audit_log (user_id, action, target_type, target_id, details, ip) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $action, $targetType, $targetId, $details, $ip]);
    }
}
