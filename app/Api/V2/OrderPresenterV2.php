<?php

declare(strict_types=1);

namespace App\Api\V2;

class OrderPresenterV2
{
    public static function present(array $order): array
    {
        return [
            'id'            => (int) $order['id'],
            'customer_id'   => (int) $order['customer_id'],
            'customer_name' => (string) $order['customer_name'],
            'created_by'    => (int) $order['created_by'],
            'montant'       => [
                'valeur' => (int) $order['total'],
                'devise' => 'MGA',
            ],
            'status'        => (string) $order['status'],
            'date_visite'   => (string) $order['visit_date'],
        ];
    }
}
