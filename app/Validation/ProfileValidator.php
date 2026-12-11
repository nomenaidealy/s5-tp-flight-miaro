<?php

declare(strict_types=1);

namespace App\Validation;

class ProfileValidator
{
    public function validateProfile(array $input, callable $emailTaken): array
    {
        $name  = $this->text($input['name'] ?? null);
        $email = mb_strtolower($this->text($input['email'] ?? null));

        $errors = [];

        if ($name === '') {
            $errors['name'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($name) > 100) {
            $errors['name'] = 'Le nom ne doit pas dépasser 100 caractères.';
        }

        if ($email === '' || mb_strlen($email) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Adresse e-mail invalide.';
        } elseif ($emailTaken($email)) {
            $errors['email'] = 'Un compte existe déjà avec cette adresse.';
        }

        return ['data' => ['name' => $name, 'email' => $email], 'errors' => $errors];
    }

    public function validatePassword(array $input, string $currentHash): array
    {
        $current = is_string($input['current_password'] ?? null) ? $input['current_password'] : '';
        $new     = is_string($input['new_password'] ?? null) ? $input['new_password'] : '';
        $confirm = is_string($input['new_password_confirm'] ?? null) ? $input['new_password_confirm'] : '';

        $errors = [];

        if (!password_verify($current, $currentHash)) {
            $errors['current_password'] = 'Mot de passe actuel incorrect.';
        }

        if (mb_strlen($new) < 8) {
            $errors['new_password'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        } elseif (password_verify($new, $currentHash)) {
            $errors['new_password'] = "Le nouveau mot de passe doit être différent de l'ancien.";
        }

        if ($new !== $confirm) {
            $errors['new_password_confirm'] = 'Les deux mots de passe ne correspondent pas.';
        }

        return ['data' => ['password' => $new], 'errors' => $errors];
    }

    private function text($value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}