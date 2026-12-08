<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;

/**
 * Welcome page controller — canonical controller example for the skeleton.
 *
 * No Flight:: facade. No $_ENV. Inject what you need.
 */
class HomeController
{
    /** @var Engine<object> */
    private $app;

    /** @var Config */
    private $config;

    /** @var SimplePdo */
    private $db;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, Config $config, SimplePdo $db)
    {
        $this->app = $app;
        $this->config = $config;
        $this->db = $db;
    }

    public function index(): void
    {
        $customerCount = (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL'
        );

        $this->app->render('welcome', [
            'message' => 'You are gonna do great things!',
            'env' => $this->config->env(),
            'debug' => $this->config->isDebug(),
            'customerCount' => $customerCount,
        ]);
    }
}