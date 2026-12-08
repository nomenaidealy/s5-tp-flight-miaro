<?php

declare(strict_types=1);

namespace App\Utils;

use PDO;
use RuntimeException;

class DatabaseSetup
{
    public const SCHEMA = __DIR__ . '/../../database/schema.sql';

    public const SEED = __DIR__ . '/../../database/seed.sql';

    public static function run(PDO $pdo, string ...$sqlFiles): void
    {
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $pdo->exec('PRAGMA foreign_keys = ON');

        $scripts = [];
        foreach ($sqlFiles as $file) {
            if (!is_file($file) || !is_readable($file)) {
                throw new RuntimeException("Fichier SQL introuvable : {$file}");
            }

            $sql = file_get_contents($file);
            if ($sql === false) {
                throw new RuntimeException("Impossible de lire : {$file}");
            }
            $scripts[] = $sql;
        }

        $pdo->beginTransaction();
        try {
            foreach ($scripts as $sql) {
                $pdo->exec($sql);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}