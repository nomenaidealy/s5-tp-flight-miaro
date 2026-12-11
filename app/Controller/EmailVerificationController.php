<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\EmailVerificationModel;
use App\Model\UserModel;
use App\Utils\AuditLog;
use App\Utils\Auth;
use App\Utils\Csrf;
use App\Utils\EmailVerifier;
use App\Utils\Flash;
use flight\Engine;

class EmailVerificationController
{
    private const RESEND_MESSAGE = "Si cette adresse attend une confirmation, un nouveau lien vient d'être envoyé.";

    private $app;

    private EmailVerificationModel $verifications;
    private EmailVerifier $verifier;
    private UserModel $users;
    private Auth $auth;
    private AuditLog $audit;
    private Csrf $csrf;
    private Flash $flash;

    public function __construct(
        Engine $app,
        EmailVerificationModel $verifications,
        EmailVerifier $verifier,
        UserModel $users,
        Auth $auth,
        AuditLog $audit,
        Csrf $csrf,
        Flash $flash
    ) {
        $this->app           = $app;
        $this->verifications = $verifications;
        $this->verifier      = $verifier;
        $this->users         = $users;
        $this->auth          = $auth;
        $this->audit         = $audit;
        $this->csrf          = $csrf;
        $this->flash         = $flash;
    }

    public function verify(): void
    {
        $raw   = $this->app->request()->query['token'] ?? '';
        $token = is_string($raw) ? $raw : '';
        $row   = $token === '' ? null : $this->verifications->findValid($token);

        if ($row === null) {
            $this->app->response()->status(400);
            $this->app->render('auth/verify', ['state' => 'invalid']);
            return;
        }

        if (!$this->verifications->confirm($row)) {
            $this->app->response()->status(409);
            $this->app->render('auth/verify', ['state' => 'taken']);
            return;
        }

        $userId = (int) $row['user_id'];
        $this->audit->record('email.verify', 'user', $userId, 'Adresse : ' . $row['new_email'], $userId);

        $me = $this->auth->user();
        if ($me !== null && (int) $me['id'] === $userId) {
            $fresh = $this->users->find($userId);
            if ($fresh !== null) {
                $this->auth->login($fresh);
            }
        }

        $user = $this->users->find($userId);
        $this->app->render('auth/verify', [
            'state'  => 'ok',
            'email'  => $row['new_email'],
            'active' => $user !== null && (int) $user['is_active'] === 1 && $user['role'] !== null,
        ]);
    }

    public function showResend(): void
    {
        $raw = $this->app->request()->query['email'] ?? '';
        $this->app->render('auth/verify-resend', ['email' => is_string($raw) ? $raw : '']);
    }

    public function resend(): void
    {
        $data  = $this->app->request()->data;
        $token = $data['csrf_token'] ?? null;
        if (!$this->csrf->check(is_string($token) ? $token : null)) {
            $this->app->badRequest();
            return;
        }

        $raw   = $data['email'] ?? '';
        $email = mb_strtolower(trim(is_string($raw) ? $raw : ''));
        $user  = ($email === '' || mb_strlen($email) > 255) ? null : $this->users->findByEmail($email);

        if ($user !== null && $user['email_verified_at'] === null) {
            if ($this->verifications->canResend((int) $user['id'])) {
                $this->verifier->send((int) $user['id'], $email);
            } else {
                error_log("Vérification d'e-mail : limite de renvoi atteinte pour $email");
            }
        }

        $this->flash->add('success', self::RESEND_MESSAGE);
        $this->app->redirect('/login');
    }
}