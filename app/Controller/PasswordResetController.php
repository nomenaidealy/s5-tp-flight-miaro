<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\PasswordResetModel;
use App\Model\UserModel;
use App\Utils\AuditLog;
use App\Utils\Csrf;
use App\Utils\Flash;
use App\Utils\Mailer;
use flight\Engine;

class PasswordResetController
{
    private const MESSAGE = "Si un compte existe pour cette adresse, un lien vient d'être envoyé.";

    /** @var Engine<object> */
    private $app;

    private PasswordResetModel $resets;
    private UserModel $users;
    private Mailer $mailer;
    private Csrf $csrf;
    private Flash $flash;
    private AuditLog $audit;

    /** @param Engine<object> $app */
    public function __construct(
        Engine $app,
        PasswordResetModel $resets,
        UserModel $users,
        Mailer $mailer,
        Csrf $csrf,
        Flash $flash,
        AuditLog $audit
    ) {
        $this->app    = $app;
        $this->resets = $resets;
        $this->users  = $users;
        $this->mailer = $mailer;
        $this->csrf   = $csrf;
        $this->flash  = $flash;
        $this->audit  = $audit;
    }

    public function showRequest(): void
    {
        $this->app->render('auth/forgot', []);
    }

    public function sendLink(): void
    {
        $data = $this->app->request()->data;
        if (!$this->validCsrf($data['csrf_token'] ?? null)) {
            $this->app->badRequest();
            return;
        }

        $raw   = $data['email'] ?? '';
        $email = mb_strtolower(trim(is_string($raw) ? $raw : ''));
        $ip    = (string) ($this->app->request()->ip ?? '0.0.0.0');

        if ($email !== '' && mb_strlen($email) <= 255) {
            if ($this->resets->tooManyRequests($email, $ip)) {
                error_log("Réinitialisation : limite atteinte pour $email / $ip");
            } else {
                $this->resets->logRequest($email, $ip);
                $user = $this->users->findByEmail($email);
                if ($user !== null && (int) $user['is_active'] === 1) {
                    $token = $this->resets->create((int) $user['id']);
                    $this->mailer->send(
                        $email,
                        'Réinitialisation de votre mot de passe',
                        "Bonjour,\n\nPour choisir un nouveau mot de passe (lien valable "
                        . PasswordResetModel::LIFETIME_MINUTES . " minutes, usage unique) :\n"
                        . $this->baseUrl() . 'reset-password?token=' . $token . "\n\n"
                        . "Si vous n'êtes pas à l'origine de cette demande, ignorez ce message."
                    );
                }
            }
        }

        $this->flash->add('success', self::MESSAGE);
        $this->app->redirect('/login');
    }

    public function showReset(): void
    {
        $raw   = $this->app->request()->query['token'] ?? '';
        $token = is_string($raw) ? $raw : '';

        if ($token === '' || $this->resets->findValid($token) === null) {
            $this->app->response()->status(400);
            $this->app->render('auth/reset', ['valid' => false, 'token' => '', 'errors' => []]);
            return;
        }
        $this->app->render('auth/reset', ['valid' => true, 'token' => $token, 'errors' => []]);
    }

    public function reset(): void
    {
        $data = $this->app->request()->data;
        if (!$this->validCsrf($data['csrf_token'] ?? null)) {
            $this->app->badRequest();
            return;
        }

        $rawToken = $data['token'] ?? '';
        $token    = is_string($rawToken) ? $rawToken : '';
        $row      = $token === '' ? null : $this->resets->findValid($token);
        if ($row === null) {
            $this->app->response()->status(400);
            $this->app->render('auth/reset', ['valid' => false, 'token' => '', 'errors' => []]);
            return;
        }

        $new     = is_string($data['new'] ?? null) ? $data['new'] : '';
        $confirm = is_string($data['confirm'] ?? null) ? $data['confirm'] : '';
        $errors  = [];
        if (mb_strlen($new) < 8) {
            $errors['new'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($new !== $confirm) {
            $errors['confirm'] = 'Les deux mots de passe ne correspondent pas.';
        }
        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->app->render('auth/reset', ['valid' => true, 'token' => $token, 'errors' => $errors]);
            return;
        }

        $this->users->updatePassword((int) $row['user_id'], password_hash($new, PASSWORD_DEFAULT));
        $this->resets->consume((int) $row['id']);

        $this->audit->record('password.reset', 'user', (int) $row['user_id'], null, (int) $row['user_id']);

        $this->flash->add('success', 'Mot de passe modifié. Vous pouvez vous connecter.');
        $this->app->redirect('/login');
    }

    private function validCsrf(mixed $token): bool
    {
        return $this->csrf->check(is_string($token) ? $token : null);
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