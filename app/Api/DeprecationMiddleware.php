<?php

declare(strict_types=1);

namespace App\Api;

use flight\Engine;

class DeprecationMiddleware
{
    /** @var Engine<object> */
    private $app;

    /** @param Engine<object> $app */
    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /** @param array<int|string,mixed> $params */
    public function before(array $params): void
    {
        $response = $this->app->response();
        $response->header('Deprecation', 'true');
        $response->header('Sunset', 'Wed, 30 Jun 2027 23:59:59 GMT');
        $response->header('Link', '</api/v2>; rel="successor-version"');
    }
}