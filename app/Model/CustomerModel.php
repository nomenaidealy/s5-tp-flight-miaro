<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;

class CustomerModel
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function paginate(string $q, string $sort, string $dir, int $page, int $perPage = 10): array
    {
        $sorts = [
            'last_name'  => 'last_name, first_name',
            'created_at' => 'created_at',
        ];
        $orderBy   = $sorts[$sort] ?? $sorts['last_name'];
        $direction = strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC';

        $where  = 'deleted_at IS NULL';
        $params = [];
        if ($q !== '') {
            $where .= ' AND (last_name LIKE ? OR first_name LIKE ? OR phone LIKE ?)';
            $like   = '%' . $q . '%';
            $params = [$like, $like, $like];
        }

        $total  = (int) $this->db->fetchField("SELECT COUNT(*) FROM customers WHERE $where", $params);
        $pages  = max(1, (int) ceil($total / $perPage));
        $page   = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;

        $items = $this->db->fetchAll(
            "SELECT * FROM customers WHERE $where
             ORDER BY $orderBy $direction
             LIMIT $perPage OFFSET $offset",
            $params
        );

        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->runQuery(
            'SELECT * FROM customers WHERE id = ? AND deleted_at IS NULL',
            [$id]
        );
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function currentAnimals(int $customerId): array
    {
        return $this->db->fetchAll(
            'SELECT a.*, ao.is_primary
             FROM animal_owners ao
             JOIN animals a ON a.id = ao.animal_id
             WHERE ao.customer_id = ?
               AND ao.until IS NULL
               AND a.deleted_at IS NULL
             ORDER BY a.name',
            [$customerId]
        );
    }

    public function create(array $data): int
    {
        $this->db->runQuery(
            'INSERT INTO customers (last_name, first_name, phone, email, address)
             VALUES (?, ?, ?, ?, ?)',
            $this->fields($data)
        );
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $params   = $this->fields($data);
        $params[] = $id;
        $this->db->runQuery(
            "UPDATE customers
             SET last_name = ?, first_name = ?, phone = ?, email = ?, address = ?,
                 updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NULL",
            $params
        );
    }

    public function softDelete(int $id): void
    {
        $this->db->beginTransaction();
        try {
            $animalIds = $this->db->fetchAll(
                'SELECT animal_id FROM animal_owners WHERE customer_id = ? AND until IS NULL',
                [$id]
            );

            $this->db->runQuery(
                "UPDATE customers SET deleted_at = datetime('now') WHERE id = ? AND deleted_at IS NULL",
                [$id]
            );
            $this->db->runQuery(
                "UPDATE animal_owners SET until = date('now') WHERE customer_id = ? AND until IS NULL",
                [$id]
            );

            foreach ($animalIds as $row) {
                $animalId = $row['animal_id'];
                $this->db->runQuery(
                    "UPDATE animals SET deleted_at = datetime('now')
                     WHERE id = ? AND deleted_at IS NULL
                       AND NOT EXISTS (
                           SELECT 1 FROM animal_owners WHERE animal_id = ? AND until IS NULL
                       )",
                    [$animalId, $animalId]
                );
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Les 5 champs, dans l'ordre des « ? » de create() et update(). */
    private function fields(array $data): array
    {
        return [
            $data['last_name']  ?? null,
            $data['first_name'] ?? null,
            $data['phone']      ?? null,
            $data['email']      ?? null,
            $data['address']    ?? null,
        ];
    }


    public function orphanAnimals(int $customerId): array
    {
        return $this->db->fetchAll(
            'SELECT a.*
            FROM animal_owners ao
            JOIN animals a ON a.id = ao.animal_id
            WHERE ao.customer_id = ?
            AND ao.until IS NULL
            AND a.deleted_at IS NULL
            AND NOT EXISTS (
                SELECT 1 FROM animal_owners o2
                WHERE o2.animal_id = a.id
                    AND o2.customer_id <> ?
                    AND o2.until IS NULL
            )
            ORDER BY a.name',
            [$customerId, $customerId]
        );
    }

    /**
     * Suggestions pour l'autocomplétion de la fiche passage : propriétaires dont
     * le nom, le prénom, le téléphone ou le nom d'un animal actuel contient $q.
     *
     * @return list<array{id: int, name: string, phone: string, animals: string}>
     */
    public function suggest(string $q, int $limit = 8): array
    {
        $q = trim($q);
        if (mb_strlen($q) < 2) {
            return [];
        }
        $limit = max(1, min(20, $limit));
        $like  = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';

        $rows = $this->db->fetchAll(
            "SELECT c.id,
                    c.last_name || COALESCE(' ' || c.first_name, '') AS name,
                    c.phone,
                    COALESCE((SELECT GROUP_CONCAT(a.name, ', ')
                                FROM animal_owners ao
                                JOIN animals a ON a.id = ao.animal_id
                               WHERE ao.customer_id = c.id
                                 AND ao.until IS NULL
                                 AND a.deleted_at IS NULL), '') AS animals
               FROM customers c
              WHERE c.deleted_at IS NULL
                AND (c.last_name LIKE ? ESCAPE '\\'
                     OR c.first_name LIKE ? ESCAPE '\\'
                     OR c.phone LIKE ? ESCAPE '\\'
                     OR EXISTS (SELECT 1
                                  FROM animal_owners ao
                                  JOIN animals a ON a.id = ao.animal_id
                                 WHERE ao.customer_id = c.id
                                   AND ao.until IS NULL
                                   AND a.deleted_at IS NULL
                                   AND a.name LIKE ? ESCAPE '\\'))
              ORDER BY c.last_name, c.first_name
              LIMIT $limit",
            [$like, $like, $like, $like]
        );

        return array_map(static fn($r): array => [
            'id'      => (int) $r['id'],
            'name'    => (string) $r['name'],
            'phone'   => (string) $r['phone'],
            'animals' => (string) $r['animals'],
        ], $rows);
    }

    /** Liste courte pour les menus déroulants : id et nom des propriétaires non supprimés. */
    public function options(): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, last_name || COALESCE(' ' || first_name, '') AS name
               FROM customers
              WHERE deleted_at IS NULL
              ORDER BY last_name, first_name"
        );
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function deleted(): array
    {
        $stmt = $this->db->prepare(
            "SELECT c.id, c.last_name || COALESCE(' ' || c.first_name, '') AS name, c.deleted_at,
                    (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id) AS orders_count
               FROM customers c
              WHERE c.deleted_at IS NOT NULL
              ORDER BY c.deleted_at DESC"
        );
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function findDeleted(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM customers WHERE id = ? AND deleted_at IS NOT NULL');
        $stmt->execute([$id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function ordersCount(int $id): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM orders WHERE customer_id = ?');
        $stmt->execute([$id]);

        return (int) $stmt->fetchColumn();
    }

    public function restore(int $id): void
    {
        $stmt = $this->db->prepare(
            "UPDATE customers SET deleted_at = NULL, updated_at = datetime('now') WHERE id = ? AND deleted_at IS NOT NULL"
        );
        $stmt->execute([$id]);
    }

    public function purge(int $id): bool
    {
        if ($this->findDeleted($id) === null || $this->ordersCount($id) > 0) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT animal_id FROM animal_owners WHERE customer_id = ?');
            $stmt->execute([$id]);
            $animalIds = array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));

            $this->db->prepare('DELETE FROM animal_owners WHERE customer_id = ?')->execute([$id]);

            $deleteAnimal = $this->db->prepare(
                'DELETE FROM animals
                  WHERE id = ?
                    AND NOT EXISTS (SELECT 1 FROM animal_owners WHERE animal_id = animals.id)
                    AND NOT EXISTS (SELECT 1 FROM consultations WHERE animal_id = animals.id)'
            );
            foreach ($animalIds as $animalId) {
                $deleteAnimal->execute([$animalId]);
            }

            $this->db->prepare('DELETE FROM customers WHERE id = ? AND deleted_at IS NOT NULL')->execute([$id]);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return true;
    }
}
