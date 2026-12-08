<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Config;
use App\Controller\HomeController;
use flight\database\SimplePdo;
use flight\Engine;
use PHPUnit\Framework\TestCase;

class HomeControllerTest extends TestCase
{
    public function testIndexRendersWelcomeViaEngine(): void
    {
        // Base SQLite en mémoire avec 2 propriétaires actifs et 1 supprimé
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE customers (id INTEGER PRIMARY KEY, deleted_at TEXT NULL)');
        $db->exec("INSERT INTO customers (deleted_at) VALUES (NULL), (NULL), ('2026-12-01 10:00:00')");

        // render() is a mapped Engine method (via __call), not a real method
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with(
                'welcome',
                $this->callback(static function (array $data): bool {
                    return isset($data['message'], $data['env'], $data['debug'])
                        && $data['env'] === 'testing'
                        && $data['debug'] === true
                        && $data['customerCount'] === 2;
                })
            );

        $config = new Config([
            'app' => [
                'env' => 'testing',
                'debug' => true,
            ],
        ]);

        $controller = new HomeController($app, $config, $db);
        $controller->index();
    }
}