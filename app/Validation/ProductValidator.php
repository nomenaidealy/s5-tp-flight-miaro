<?php

declare(strict_types=1);

namespace App\Validation;

class ProductValidator
{
    private const MAX_PRICE = 10000000;

    public function validate(array $input, callable $categoryExists): array
    {
        $name     = $this->clean($input['name'] ?? null);
        $category = $this->clean($input['category_id'] ?? null);
        $price    = $this->clean($input['unit_price'] ?? null);

        $data = [
            'name'        => $name,
            'category_id' => $category,
            'unit_price'  => $price,
            'is_active'   => isset($input['is_active']) ? 1 : 0,
        ];

        $errors = [];

        if ($name === null) {
            $errors['name'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors['name'] = 'Le nom doit faire entre 2 et 100 caractères.';
        }

        if ($category === null || !ctype_digit($category) || !$categoryExists((int) $category)) {
            $errors['category_id'] = 'Choisissez une catégorie.';
        } else {
            $data['category_id'] = (int) $category;
        }

        if ($price === null || !ctype_digit($price) || (int) $price > self::MAX_PRICE) {
            $errors['unit_price'] = "Le prix doit être un nombre entier d'ariary, sans virgule (10 000 000 au maximum).";
        } else {
            $data['unit_price'] = (int) $price;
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