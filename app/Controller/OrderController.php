<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\CustomerModel;
use App\Model\OrderModel;
use App\Utils\Auth;
use App\Utils\Csrf;
use App\Utils\Flash;
use App\Validation\OrderValidator;
use flight\Engine;

class OrderController
{
    
    private $app;

    private OrderModel $orders;
    private CustomerModel $customers;
    private Auth $auth;
    private Csrf $csrf;
    private Flash $flash;
    private OrderValidator $validator;

 
    public function __construct(
        Engine $app,
        OrderModel $orders,
        CustomerModel $customers,
        Auth $auth,
        Csrf $csrf,
        Flash $flash,
        OrderValidator $validator
    ) {
        $this->app       = $app;
        $this->orders    = $orders;
        $this->customers = $customers;
        $this->auth      = $auth;
        $this->csrf      = $csrf;
        $this->flash     = $flash;
        $this->validator = $validator;
    }

    public function index(): void
    {
        $this->app->render('orders/index', [
            'orders' => $this->orders->all(),
        ]);
    }

    public function show($id): void
    {
        $id    = (int) $id;
        $order = $this->orders->find($id);

        if ($order === null) {
            $this->app->notFound();
            return;
        }

        $this->app->render('orders/show', [
            'order'   => $order,
            'lines'   => $this->orders->lines($id),
            'canEdit' => $this->canEdit($order),
        ]);
    }


    private function canEdit(array $order): bool
    {
        $me = $this->auth->user();
        return $me !== null
            && ($me['role'] === 'manager' || (int) $order['created_by'] === (int) $me['id']);
    }
}