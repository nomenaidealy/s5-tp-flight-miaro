<?php

declare(strict_types=1);

namespace App\Validation;

class CustomerValidator
{
    private const PHONE_PATTERN = '/^(?:0|\+261)(32|33|34|37|38)\d{7}$/';

    public function validate(array $input): array
    {
        $data = [
            'last_name'  => $this->clean($input['last_name'] ?? null),
            'first_name' => $this->clean($input['first_name'] ?? null),
            'phone'      => $this->clean(preg_replace('/\s+/', '', (string) ($input['phone'] ?? ''))),
            'email'      => $this->clean($input['email'] ?? null),
            'address'    => $this->clean($input['address'] ?? null),
        ];

        $errors = [];

        if ($data['last_name'] === null) {
            $errors['last_name'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($data['last_name']) > 100) {
            $errors['last_name'] = 'Le nom ne doit pas dépasser 100 caractères.';
        }

        if ($data['first_name'] !== null && mb_strlen($data['first_name']) > 100) {
            $errors['first_name'] = 'Le prénom ne doit pas dépasser 100 caractères.';
        }

        if ($data['phone'] === null) {
            $errors['phone'] = 'Le téléphone est obligatoire.';
        } elseif (preg_match(self::PHONE_PATTERN, $data['phone']) !== 1) {
            $errors['phone'] = 'Numéro invalide (ex. 034 11 223 34 ou + 261 34 11 223 34).';
        } else {
            $data['phone'] = '0' . substr($data['phone'], -9);
        }

        if ($data['email'] !== null && filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Adresse e-mail invalide.';
        }

        if ($data['address'] !== null && mb_strlen($data['address']) > 255) {
            $errors['address'] = "L'adresse ne doit pas dépasser 255 caractères.";
        }

        return ['data' => $data, 'errors' => $errors];
    }

    private function clean($value): ?string
    {
        if (!is_scalar($value)) {
            return null;
        }
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}