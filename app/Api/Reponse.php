<?php
declare(strict_types=1);

namespace App\Api;

use flight\Engine;

class Reponse
{
    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function ok($data, int $code = 200): void
    {
        $this->app->json($data, $code);
    }

    public function created($data, $location): void
    {
        $this->app->response()->header('Location', $location);
        $this->app->json($data, 201);
    }

    public function erreur(string $message, int $code): void
    {
        $this->app->json(['erreur' => $message], $code);
    }

    public function erreurV2(string $codeErreur, string $message, int $httpCode, array $champs = []): void
    {
        $erreur = [
            'code'    => $codeErreur,
            'message' => $message,
        ];
        if ($champs !== []) {
            $erreur['champs'] = $champs;
        }

        $this->app->json(['erreur' => $erreur], $httpCode);
    }

    public function noContent(): void
    {
        $this->app->response()->clearBody()->status(204);
    }
}