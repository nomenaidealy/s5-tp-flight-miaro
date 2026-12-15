<?php

declare(strict_types=1);

namespace App\Validation;

class OrderValidator
{
    private const MAX_LINES = 30;

  
    public function validate(
        array $input,
        callable $customerExists,
        callable $productIsActive,
        array $allowedLineIds = [],
        ?callable $userExists = null
    ): array {
        $errors = [];

        // Propriétaire
        $customerRaw = $this->text($input['customer_id'] ?? null);
        $customerId  = 0;
        if (ctype_digit($customerRaw) && strlen($customerRaw) <= 9) {
            $customerId = (int) $customerRaw;
        }
        if ($customerId < 1 || !$customerExists($customerId)) {
            $errors['customer_id'] = 'Choisissez un propriétaire.';
        }

        // Auteur (API seulement : sur le web, il vient de la session)
        $createdBy = 0;
        if ($userExists !== null) {
            $createdByRaw = $this->text($input['created_by'] ?? null);
            if (ctype_digit($createdByRaw) && strlen($createdByRaw) <= 9) {
                $createdBy = (int) $createdByRaw;
            }
            if ($createdBy < 1 || !$userExists($createdBy)) {
                $errors['created_by'] = 'Choisissez un utilisateur valide.';
            }
        }

        // Date
        $date = $this->text($input['visit_date'] ?? null);
        $parsed = \DateTime::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            $errors['visit_date'] = 'Date invalide.';
        } elseif ($date > date('Y-m-d')) {
            $errors['visit_date'] = 'La date ne peut pas être dans le futur.';
        }

        // Lignes
        $lines   = [];
        $rawRows = $input['lines'] ?? null;

        if (!is_array($rawRows)) {
            $errors['lines'] = 'Ajoutez au moins un acte.';
        } else {
            foreach ($rawRows as $i => $row) {
                if (!is_array($row)) {
                    continue;
                }
                $productRaw  = $this->text($row['product_id'] ?? null);
                $quantityRaw = $this->text($row['quantity'] ?? null);

                // Ligne entièrement vide : ignorée
                if ($productRaw === '') {
                    continue;
                }

                // Acte
                $productId = 0;
                if (ctype_digit($productRaw) && strlen($productRaw) <= 9) {
                    $productId = (int) $productRaw;
                }
                if ($productId < 1 || !$productIsActive($productId)) {
                    $errors["lines.$i.product_id"] = 'Choisissez un acte du catalogue.';
                }

                // Quantité
                $quantity = 0;
                if (ctype_digit($quantityRaw) && strlen($quantityRaw) <= 3) {
                    $quantity = (int) $quantityRaw;
                }
                if ($quantity < 1 || $quantity > 999) {
                    $errors["lines.$i.quantity"] = 'Quantité entre 1 et 999.';
                }

                // Id de ligne existante
                $idRaw  = $this->text($row['id'] ?? null);
                $lineId = null;
                if ($idRaw !== '') {
                    if (ctype_digit($idRaw) && in_array((int) $idRaw, $allowedLineIds, true)) {
                        $lineId = (int) $idRaw;
                    } else {
                        $errors["lines.$i.id"] = 'Ligne invalide.';
                    }
                }

                $lines[] = ['id' => $lineId, 'product_id' => $productId, 'quantity' => $quantity];
            }

            if ($lines === []) {
                $errors['lines'] = 'Ajoutez au moins un acte.';
            } elseif (count($lines) > self::MAX_LINES) {
                $errors['lines'] = 'Un passage ne peut pas dépasser ' . self::MAX_LINES . ' lignes.';
            }
        }

        $data = [
            'customer_id' => $customerId,
            'visit_date'  => $date,
            'lines'       => $lines,
        ];
        if ($userExists !== null) {
            $data['created_by'] = $createdBy;
        }

        return ['data' => $data, 'errors' => $errors];
    }

    private function text($value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}