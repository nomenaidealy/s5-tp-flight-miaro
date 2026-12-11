<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\UserModel;
use App\Utils\Auth;
use App\Utils\Csrf;
use App\Utils\EmailVerifier;
use App\Utils\Flash;
use App\Validation\RegisterValidator;
use flight\Engine;

class RegisterController
{
  
    private $app;

    private Auth $auth;
    private UserModel $users;
    private RegisterValidator $validator;
    private Csrf $csrf;
    private Flash $flash;
    private EmailVerifier $verifier;

    public function __construct(
        Engine $app,
        Auth $auth,
        UserModel $users,
        RegisterValidator $validator,
        Csrf $csrf,
        Flash $flash,
        EmailVerifier $verifier
    ) {
        $this->app       = $app;
        $this->auth      = $auth;
        $this->users     = $users;
        $this->validator = $validator;
        $this->csrf      = $csrf;
        $this->flash     = $flash;
        $this->verifier  = $verifier;
    }

    public function show(): void
    {
        if ($this->auth->check()) {
            $this->app->redirect('/');
            return;
        }

        $this->app->render('auth/register', [
            'errors' => [],
            'old'    => [],
        ]);
    }

    public function register(): void
    {
        $input = $this->app->request()->data;

        $token = $input['csrf_token'] ?? null;
        if (!$this->csrf->check(is_string($token) ? $token : null)) {
            $this->app->badRequest();
            return;
        }

        $result = $this->validator->validate([
            'name'             => $input['name'] ?? '',
            'email'            => $input['email'] ?? '',
            'password'         => $input['password'] ?? '',
            'password_confirm' => $input['password_confirm'] ?? '',
        ]);

        $data   = $result['data'];
        $errors = $result['errors'];

       
        if (!isset($errors['email']) && $this->users->findByEmail($data['email']) !== null) {
            $errors['email'] = 'Un compte existe déjà avec cette adresse.';
        }

        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->app->render('auth/register', [
                'errors' => $errors,
                'old'    => $data, 
            ]);
            return;
        }

        $id = $this->users->create(
            $data['name'],
            $data['email'],
            password_hash((string) ($input['password'] ?? ''), PASSWORD_DEFAULT)
        );
        $this->verifier->send($id, $data['email']);

        $this->flash->add(
            'success',
            'Compte créé. Confirmez votre adresse avec le lien envoyé à ' . $data['email']
            . ', puis un administrateur activera votre compte.'
        );
        $this->app->redirect('/login');
    }
}