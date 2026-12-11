<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\UserModel;
use App\Utils\AuditLog;
use App\Utils\Auth;
use App\Utils\Csrf;
use App\Utils\Flash;
use App\Validation\ProfileValidator;
use flight\Engine;

class ProfileController
{
    /** @var Engine<object> */
    private $app;

    private Auth $auth;
    private UserModel $users;
    private ProfileValidator $validator;
    private Csrf $csrf;
    private Flash $flash;
    private AuditLog $audit;

    /**
     * @param Engine<object> $app
     */
    public function __construct(
        Engine $app,
        Auth $auth,
        UserModel $users,
        ProfileValidator $validator,
        Csrf $csrf,
        Flash $flash,
        AuditLog $audit
    ) {
        $this->app       = $app;
        $this->auth      = $auth;
        $this->users     = $users;
        $this->validator = $validator;
        $this->csrf      = $csrf;
        $this->flash     = $flash;
        $this->audit     = $audit;
    }

    public function show(): void
    {
        $user = $this->auth->user();
        $this->renderPage($user, [], [], [], []);
    }

    public function updateInfo(): void
    {
        $input = (array) $this->app->request()->data->getData();
        if (!$this->hasValidCsrf($input)) {
            $this->app->badRequest();
            return;
        }

        $user = $this->auth->user();
        if ($user === null) {
            $this->app->redirect('/login');
            return;
        }

        // Liste blanche : seuls name et email sont lus (jamais role)
        $result = $this->validator->validateProfile(
            [
                'name'  => $input['name'] ?? null,
                'email' => $input['email'] ?? null,
            ],
            fn(string $email): bool => $this->users->emailTaken($email, (int) $user['id'])
        );

        if ($result['errors'] !== []) {
            $this->app->response()->status(422);
            $this->renderPage($user, $result['data'], $result['errors'], [], []);
            return;
        }

        $this->users->updateProfile((int) $user['id'], $result['data']['name'], $result['data']['email']);

        // Session rafraîchie : le menu affiche tout de suite le nouveau nom
        $fresh = $this->users->find((int) $user['id']);
        if ($fresh !== null) {
            $this->auth->login($fresh);
        }

        $this->flash->add('success', 'Profil mis à jour.');
        $this->app->redirect('/profile');
    }

    public function updatePassword(): void
    {
        $input = (array) $this->app->request()->data->getData();
        if (!$this->hasValidCsrf($input)) {
            $this->app->badRequest();
            return;
        }

        $user = $this->auth->user();
        if ($user === null) {
            $this->app->redirect('/login');
            return;
        }

        $result = $this->validator->validatePassword(
            [
                'current_password'     => $input['current'] ?? null,
                'new_password'         => $input['new'] ?? null,
                'new_password_confirm' => $input['confirm'] ?? null,
            ],
            (string) $user['password_hash']
        );

        if ($result['errors'] !== []) {
            $this->app->response()->status(422);
            // Aucun mot de passe n'est renvoyé à la vue
            $this->renderPage($user, [], [], [], $result['errors']);
            return;
        }

        $newPassword = (string) $input['new'];
        $this->users->updatePassword((int) $user['id'], password_hash($newPassword, PASSWORD_DEFAULT));
        $this->audit->record('password.change', 'user', (int) $user['id']);


        // Une session volée avant le changement ne fonctionne plus
        $this->auth->login($user);

        $this->flash->add('success', 'Mot de passe modifié.');
        $this->app->redirect('/profile');
    }

    /**
     * @param array<string,mixed>|null $user
     * @param array<string,string> $old
     * @param array<string,string> $infoErrors
     * @param array<string,string> $passwordErrors
     */
    private function renderPage(?array $user, array $old, array $infoErrors, array $unused, array $passwordErrors): void
    {
        $this->app->render('profile/index', [
            'user'           => $user,
            'old'            => $old + ['name' => $user['name'] ?? '', 'email' => $user['email'] ?? ''],
            'infoErrors'     => $infoErrors,
            'passwordErrors' => $passwordErrors,
        ]);
    }

    private function hasValidCsrf($input): bool
    {
        $token = $input['csrf_token'] ?? null;
        return $this->csrf->check(is_string($token) ? $token : null);
    }
}
