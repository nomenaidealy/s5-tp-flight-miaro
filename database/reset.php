<?php

declare(strict_types=1);

/**
 * (Re)crée la base SQLite de Miaro : supprime le fichier, exécute schema.sql puis seed.sql.
 * Lancement : composer db:reset   (ou : php database/reset.php)
 */

use App\Utils\Config;
use App\Utils\DatabaseSetup;
use App\Utils\Env;

$projectRoot = dirname(__DIR__);
require $projectRoot . '/vendor/autoload.php';

// Même configuration que l'application : .env, puis config.php, fusionnés.
Env::load($projectRoot . '/.env');

$configFile = $projectRoot . '/app/config/config.php';
if (!is_file($configFile)) {
    fwrite(STDERR, "Fichier app/config/config.php introuvable : copiez app/config/config_sample.php.\n");
    exit(1);
}
$config = new Config(Config::mergeEnv(require $configFile, $_ENV));

if ($config->get('database.driver') !== 'sqlite') {
    fwrite(STDERR, "Cette commande ne gère que SQLite (database.driver = sqlite).\n");
    exit(1);
}

$path = (string) $config->get('database.file_path', '');
if ($path === '') {
    fwrite(STDERR, "Chemin de la base non défini (database.file_path ou DB_SQLITE_PATH).\n");
    exit(1);
}
// Un chemin relatif est compris depuis la racine du projet.
if (!preg_match('~^(/|[A-Za-z]:[\\\\/])~', $path)) {
    $path = $projectRoot . '/' . $path;
}

// On repart d'une base vide.
if (is_file($path) && !unlink($path)) {
    fwrite(STDERR, "Impossible de supprimer {$path} : la base est-elle ouverte ailleurs (serveur lancé) ?\n");
    exit(1);
}

try {
    $pdo = new PDO('sqlite:' . $path);
    DatabaseSetup::run($pdo, DatabaseSetup::SCHEMA, DatabaseSetup::SEED);
} catch (Throwable $e) {
    fwrite(STDERR, 'Échec de la création de la base : ' . $e->getMessage() . "\n");
    exit(1);
}

echo 'Base créée : ' . realpath($path) . "\n";

