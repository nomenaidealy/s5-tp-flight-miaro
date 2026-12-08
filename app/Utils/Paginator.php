<?php

declare(strict_types=1);

namespace App\Utils;

use flight\database\SimplePdo;
use PDO;

final class Paginator
{
    public static function paginate(
        SimplePdo $db,
        string $select,
        string $from,
        array $where,
        array $params,
        string $orderBy,
        int $page,
        int $perPage = 20
    ): array {
        $sql = $from . ($where === [] ? '' : ' WHERE ' . implode(' AND ', $where));

        $stmt = $db->prepare('SELECT COUNT(*) ' . $sql);
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $pages = max(1, (int) ceil($total / $perPage));
        $page  = min(max(1, $page), $pages);

        $stmt = $db->prepare("SELECT $select $sql ORDER BY $orderBy LIMIT ? OFFSET ?");
        $stmt->execute([...$params, $perPage, ($page - 1) * $perPage]);

        return ['items' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'total' => $total, 'page' => $page, 'pages' => $pages];
    }
}
