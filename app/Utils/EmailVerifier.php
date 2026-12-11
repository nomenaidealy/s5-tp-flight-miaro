<?php

declare(strict_types=1);

namespace App\Utils;

use App\Model\EmailVerificationModel;
use flight\Engine;

final class EmailVerifier
{
    private $app;
    private EmailVerificationModel $verifications;
    private Mailer $mailer;

    public function __construct(Engine $app, EmailVerificationModel $verifications, Mailer $mailer)
    {
        $this->app           = $app;
        $this->verifications = $verifications;
        $this->mailer        = $mailer;
    }

    public function send(int $userId, string $email): void
    {
        $token = $this->verifications->create($userId, $email);

        $this->mailer->send(
            $email,
            'Confirmez votre adresse e-mail',
            "Bonjour,\n\nPour confirmer cette adresse (lien valable "
            . EmailVerificationModel::LIFETIME_HOURS . " heures, usage unique) :\n"
            . $this->baseUrl() . 'verify-email?token=' . $token . "\n\n"
            . "Si vous n'êtes pas à l'origine de cette demande, ignorez ce message."
        );
    }

    private function baseUrl(): string
    {
        $req    = $this->app->request();
        $scheme = $req->secure ? 'https' : 'http';
        $host   = (string) ($req->host ?? 'localhost');
        $base   = rtrim((string) ($this->app->get('base_url') ?? '/'), '/') . '/';
        return $scheme . '://' . $host . $base;
    }
}