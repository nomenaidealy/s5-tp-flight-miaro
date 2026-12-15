<?php

declare(strict_types=1);

namespace App\Api\V1;

use App\Api\Reponse;
use App\Model\OrderModel;

class OrderControllerV1
{
    private OrderModel $orders;
    private Reponse $reponse;

    public function __construct(OrderModel $orders, Reponse $reponse)
    {
        $this->orders  = $orders;
        $this->reponse = $reponse;
    }

    public function index(): void
    {
        $liste = $this->orders->all();
        $this->reponse->ok($liste);
    }

    public function show(string $id): void
    {
        $order = $this->orders->find((int) $id);
        if ($order === null) {
            $this->reponse->erreur('Passage introuvable', 404);
            return;
        }

        $this->reponse->ok($order);
    }
}
