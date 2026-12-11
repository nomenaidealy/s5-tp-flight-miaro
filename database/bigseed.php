<?php

declare(strict_types=1);

use App\Utils\Config;
use App\Utils\Env;

$projectRoot = dirname(__DIR__);
require $projectRoot . '/vendor/autoload.php';

Env::load($projectRoot . '/.env');
$config = new Config(Config::mergeEnv(require $projectRoot . '/app/config/config.php', $_ENV));

$path = (string) $config->get('database.file_path', '');
if (!preg_match('~^(/|[A-Za-z]:[\\\\/])~', $path)) {
    $path = $projectRoot . '/' . $path;
}
if (!is_file($path)) {
    fwrite(STDERR, "Base introuvable : lancez d'abord composer db:reset.\n");
    exit(1);
}

const CUSTOMERS = 2000;
const ORDERS    = 20000;

mt_srand(42);

$pdo = new PDO('sqlite:' . $path);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');

$lastNames  = ['Rakoto', 'Rabe', 'Randria', 'Razafy', 'Rasoa', 'Andria', 'Ravelo', 'Rakotonirina', 'Rajaonarison', 'Ramanantsoa'];
$firstNames = ['Jean', 'Hery', 'Fanja', 'Tiana', 'Mamy', 'Lova', 'Toky', 'Nomena', 'Faly', 'Zo', null];
$statuses   = ['paid', 'paid', 'paid', 'done', 'open', 'cancelled'];

$userIds    = $pdo->query("SELECT id FROM users WHERE role IN ('user', 'manager')")->fetchAll(PDO::FETCH_COLUMN);
$products   = $pdo->query('SELECT id, unit_price FROM products WHERE is_active = 1 AND deleted_at IS NULL')->fetchAll(PDO::FETCH_ASSOC);

$start = microtime(true);

$pdo->beginTransaction();

$insertCustomer = $pdo->prepare('INSERT INTO customers (last_name, first_name, phone) VALUES (?, ?, ?)');
$customerIds = [];
for ($i = 0; $i < CUSTOMERS; $i++) {
    $insertCustomer->execute([
        $lastNames[mt_rand(0, count($lastNames) - 1)],
        $firstNames[mt_rand(0, count($firstNames) - 1)],
        '034' . str_pad((string) (1000000 + $i), 7, '0', STR_PAD_LEFT),
    ]);
    $customerIds[] = (int) $pdo->lastInsertId();
}

$insertOrder = $pdo->prepare('INSERT INTO orders (customer_id, created_by, visit_date, status) VALUES (?, ?, ?, ?)');
$insertLine  = $pdo->prepare('INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)');
$lineCount = 0;
for ($i = 0; $i < ORDERS; $i++) {
    $insertOrder->execute([
        $customerIds[mt_rand(0, CUSTOMERS - 1)],
        $userIds[mt_rand(0, count($userIds) - 1)],
        date('Y-m-d', strtotime('-' . mt_rand(0, 730) . ' days')),
        $statuses[mt_rand(0, count($statuses) - 1)],
    ]);
    $orderId = (int) $pdo->lastInsertId();

    for ($l = mt_rand(1, 5); $l > 0; $l--) {
        $product = $products[mt_rand(0, count($products) - 1)];
        $insertLine->execute([$orderId, $product['id'], mt_rand(1, 3), $product['unit_price']]);
        $lineCount++;
    }
}

// Historique minimal des nouveaux passages : création, puis chaque étape jusqu'au statut actuel.
$pdo->exec(<<<'SQL'
    INSERT INTO order_status_history (order_id, from_status, to_status, user_id, created_at)
    SELECT id, NULL, 'open', created_by, datetime(visit_date, '+8 hours')
      FROM orders WHERE id NOT IN (SELECT order_id FROM order_status_history);
    INSERT INTO order_status_history (order_id, from_status, to_status, user_id, created_at)
    SELECT id, 'open', 'done', created_by, datetime(visit_date, '+9 hours')
      FROM orders WHERE status IN ('done', 'paid') AND id NOT IN (SELECT order_id FROM order_status_history WHERE to_status = 'done');
    INSERT INTO order_status_history (order_id, from_status, to_status, user_id, created_at)
    SELECT id, 'done', 'paid', created_by, datetime(visit_date, '+10 hours')
      FROM orders WHERE status = 'paid' AND id NOT IN (SELECT order_id FROM order_status_history WHERE to_status = 'paid');
    INSERT INTO order_status_history (order_id, from_status, to_status, user_id, created_at)
    SELECT id, 'open', 'cancelled', created_by, datetime(visit_date, '+9 hours')
      FROM orders WHERE status = 'cancelled' AND id NOT IN (SELECT order_id FROM order_status_history WHERE to_status = 'cancelled');
    SQL);

$pdo->commit();

printf(
    "Ajouté : %d propriétaires, %d passages, %d lignes en %.1f s.\n",
    CUSTOMERS,
    ORDERS,
    $lineCount,
    microtime(true) - $start
);