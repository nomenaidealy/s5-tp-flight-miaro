<?php

declare(strict_types=1);

namespace App\Api\V1;

class OrderPresenterV1
{
    public static function present(array $order): array
    {
        return $order;
    }
}
