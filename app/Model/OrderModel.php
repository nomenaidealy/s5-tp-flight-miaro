<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use App\Utils\ListParams;
use App\Utils\Paginator;
use PDO;

class OrderModel
{
    public const TRANSITIONS = [
        'open'      => ['done', 'cancelled'],
        'done'      => ['paid', 'cancelled'],
        'paid'      => [],
        'cancelled' => [],
    ];

    /** Colonnes tri */
    public const SORTS = [
        'date'      => 'visit_date',
        'id'        => 'id',
        'customer'  => 'customer_name',
        'total'     => 'total',
        'status'    => 'status'
    ];

    /** Colonnes communes à all() et find() : une seule requête, sans N+1. */
    private const SELECT = "
        SELECT o.*,
               c.last_name || COALESCE(' ' || c.first_name, '') AS customer_name,
               u.name AS created_by_name,
               (SELECT COALESCE(SUM(l.quantity * l.unit_price), 0)
                  FROM order_lines l
                 WHERE l.order_id = o.id) AS total
          FROM orders o
          JOIN customers c ON c.id = o.customer_id
          JOIN users u     ON u.id = o.created_by";

    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function all(): array
    {
        $stmt = $this->db->prepare(self::SELECT . ' ORDER BY o.visit_date DESC, o.id DESC');
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function search(array $filters, string $orderBy, int $page, int $perPage = 20): array
    {
        [$where, $params] = $this->where($filters);

        return Paginator::paginate(
            $this->db,
            '*',
            'FROM (' . self::SELECT . ') AS t',
            $where,
            $params,
            $orderBy . ', id DESC',
            $page,
            $perPage
        );
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE o.id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function lines(int $orderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT l.*, p.name AS product_name, l.quantity * l.unit_price AS line_total
               FROM order_lines l
               JOIN products p ON p.id = l.product_id
              WHERE l.order_id = ?
              ORDER BY l.id'
        );
        $stmt->execute([$orderId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function lineIds(int $orderId): array
    {
        $stmt = $this->db->prepare('SELECT id FROM order_lines WHERE order_id = ?');
        $stmt->execute([$orderId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function create(int $customerId, int $createdBy, string $visitDate, array $lines): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO orders (customer_id, created_by, visit_date, status) VALUES (?, ?, ?, 'open')"
            );
            $stmt->execute([$customerId, $createdBy, $visitDate]);
            $orderId = (int) $this->db->lastInsertId();
                       
            $this->recordStatus($orderId, null, 'open', $createdBy);

            foreach ($lines as $line) {
                $this->insertLine($orderId, (int) $line['product_id'], (int) $line['quantity']);
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return $orderId;
    }

    public function update(int $orderId, int $customerId, string $visitDate, array $lines): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "UPDATE orders SET customer_id = ?, visit_date = ?, updated_at = datetime('now') WHERE id = ?"
            );
            $stmt->execute([$customerId, $visitDate, $orderId]);

            $kept = [];
            foreach ($lines as $line) {
                if (($line['id'] ?? null) !== null) {
                    $kept[] = (int) $line['id'];
                }
            }
            $delete = $this->db->prepare('DELETE FROM order_lines WHERE id = ? AND order_id = ?');
            foreach (array_diff($this->lineIds($orderId), $kept) as $id) {
                $delete->execute([$id, $orderId]);
            }

            foreach ($lines as $line) {
                if (($line['id'] ?? null) === null) {
                    $this->insertLine($orderId, (int) $line['product_id'], (int) $line['quantity']);
                } else {
                    $this->updateLine($orderId, (int) $line['id'], (int) $line['product_id'], (int) $line['quantity']);
                }
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

        /**
     * Change le statut et l'inscrit dans l'historique, dans une seule transaction.
     * Renvoie false (sans rien écrire) si le passage n'existe pas ou si la transition est refusée.
     */
    public function setStatus(int $orderId, string $status, int $userId): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT status FROM orders WHERE id = ?');
            $stmt->execute([$orderId]);
            $from = $stmt->fetchColumn();

            if ($from === false || !$this->canChange((string) $from, $status)) {
                $this->db->rollBack();
                return false;
            }

            // « AND status = ? » : si un autre envoi a changé le statut entre-temps, rien n'est modifié.
            $stmt = $this->db->prepare(
                "UPDATE orders SET status = ?, updated_at = datetime('now') WHERE id = ? AND status = ?"
            );
            $stmt->execute([$status, $orderId, $from]);
            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $this->recordStatus($orderId, (string) $from, $status, $userId);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return true;
    }

    /** Historique des statuts, du plus ancien au plus récent. */
    public function history(int $orderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT h.created_at, h.from_status, h.to_status, u.name AS user_name
               FROM order_status_history h
               JOIN users u ON u.id = h.user_id
              WHERE h.order_id = ?
              ORDER BY h.created_at, h.id'
        );
        $stmt->execute([$orderId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function recordStatus(int $orderId, ?string $from, string $to, int $userId): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO order_status_history (order_id, from_status, to_status, user_id) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$orderId, $from, $to, $userId]);
    }
    public function canChange(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    public function activeProducts(): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.id, p.name, p.unit_price, c.name AS category_name
               FROM products p
               JOIN categories c ON c.id = p.category_id
              WHERE p.is_active = 1 AND p.deleted_at IS NULL
              ORDER BY c.name, p.name'
        );
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function insertLine(int $orderId, int $productId, int $quantity): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO order_lines (order_id, product_id, quantity, unit_price)
             SELECT ?, id, ?, unit_price FROM products WHERE id = ?'
        );
        $stmt->execute([$orderId, $quantity, $productId]);
    }

    private function updateLine(int $orderId, int $lineId, int $productId, int $quantity): void
    {
        $stmt = $this->db->prepare(
            'UPDATE order_lines
                SET quantity   = ?,
                    unit_price = CASE WHEN product_id = ? THEN unit_price
                                      ELSE (SELECT unit_price FROM products WHERE id = ?) END,
                    product_id = ?
              WHERE id = ? AND order_id = ?'
        );
        $stmt->execute([$quantity, $productId, $productId, $productId, $lineId, $orderId]);
    }

    public function totals(array $filters): array
    {
        [$where, $params] = $this->where($filters);

        $stmt = $this->db->prepare(
            'SELECT COUNT(*) AS count, COALESCE(SUM(total), 0) AS amount
               FROM (' . self::SELECT . ') AS t'
                . ($where === [] ? '' : ' WHERE ' . implode(' AND ', $where))
        );
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return ['count' => (int) $row['count'], 'amount' => (int) $row['amount']];
    }

    public function revenueByPeriod(string $from, string $to, string $unit): array
    {
        $key = $unit === 'month' ? 'substr(o.visit_date, 1, 7)' : 'o.visit_date';

        $stmt = $this->db->prepare(
            "SELECT $key AS period, SUM(l.quantity * l.unit_price) AS amount
               FROM orders o
               JOIN order_lines l ON l.order_id = o.id
              WHERE o.status = 'paid' AND o.visit_date BETWEEN ? AND ?
              GROUP BY period"
        );
        $stmt->execute([$from, $to]);
        $amounts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        $format = $unit === 'month' ? 'Y-m' : 'Y-m-d';
        $start  = new \DateTimeImmutable($unit === 'month' ? substr($from, 0, 7) . '-01' : $from);
        $end    = new \DateTimeImmutable($to . ' +1 day');
        $step   = new \DateInterval($unit === 'month' ? 'P1M' : 'P1D');

        $points = [];
        foreach (new \DatePeriod($start, $step, $end) as $date) {
            $label    = $date->format($format);
            $points[] = ['period' => $label, 'amount' => (int) ($amounts[$label] ?? 0)];
        }

        return $points;
    }

    public function revenueByCategory(string $from, string $to): array
    {
        $stmt = $this->db->prepare(
            "SELECT c.name AS category, COALESCE(SUM(l.quantity * l.unit_price), 0) AS amount
               FROM categories c
               LEFT JOIN products p    ON p.category_id = c.id
               LEFT JOIN order_lines l ON l.product_id = p.id
                    AND l.order_id IN (SELECT id FROM orders WHERE status = 'paid' AND visit_date BETWEEN ? AND ?)
              GROUP BY c.id, c.name
              ORDER BY amount DESC, c.name"
        );
        $stmt->execute([$from, $to]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function where(array $filters): array
    {
        $where  = [];
        $params = [];

        if ($filters['q'] !== '') {
            $where[]  = "(customer_name LIKE ? ESCAPE '\\' OR CAST(id AS TEXT) = ?)";
            $params[] = ListParams::like($filters['q']);
            $params[] = $filters['q'];
        }
        if ($filters['status'] !== '') {
            $where[]  = 'status = ?';
            $params[] = $filters['status'];
        }

        [$from, $to] = [$filters['from'], $filters['to']];
        if ($from !== '' && $to !== '' && $from > $to) {
            [$from, $to] = [$to, $from];
        }
        if ($from !== '') {
            $where[]  = 'visit_date >= ?';
            $params[] = $from;
        }
        if ($to !== '') {
            $where[]  = 'visit_date <= ?';
            $params[] = $to;
        }

        if ($filters['status'] === '' && !empty($filters['exclude_cancelled'])) {
            $where[] = "status <> 'cancelled'";
        }

        return [$where, $params];
    }

    public function supprimer(int $id): bool
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare('DELETE FROM order_status_history WHERE order_id = ?')->execute([$id]);
            $this->db->prepare('DELETE FROM order_lines WHERE order_id = ?')->execute([$id]);
            $this->db->prepare('DELETE FROM consultations WHERE order_id = ?')->execute([$id]);

            $stmt = $this->db->prepare('DELETE FROM orders WHERE id = ?');
            $stmt->execute([$id]);
            $deleted = $stmt->rowCount() > 0;

            $this->db->commit();
            return $deleted;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
