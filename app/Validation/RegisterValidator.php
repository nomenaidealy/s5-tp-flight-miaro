<?php

declare(strict_types=1);

namespace App\Validation;

class RegisterValidator
{
   
    public function validate(array $input): array
    {
        $name     = trim((string) ($input['name'] ?? ''));
        $email    = mb_strtolower(trim((string) ($input['email'] ?? '')));
        $password = (string) ($input['password'] ?? '');
        $confirm  = (string) ($input['password_confirm'] ?? '');

        $errors = [];

        if ($name === '') {
            $errors['name'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($name) > 100) {
            $errors['name'] = 'Le nom ne doit pas dépasser 100 caractères.';
        }

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Adresse e-mail invalide.';
        }

        if (mb_strlen($password) < 8) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }

        if ($password !== $confirm) {
            $errors['password_confirm'] = 'Les deux mots de passe ne correspondent pas.';
        }

        // Le mot de passe n'est jamais renvoyé : le contrôleur le lit lui-même pour le hacher.
        return ['data' => ['name' => $name, 'email' => $email], 'errors' => $errors];
    }
}