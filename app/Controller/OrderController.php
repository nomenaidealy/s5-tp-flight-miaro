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


    public function changeStatus($id): void
{
    $id = (int) $id;

    // 1. CSRF
    $token = $this->app->request()->data['csrf_token'] ?? null;
    if (!$this->csrf->check(is_string($token) ? $token : null)) {
        $this->app->halt(400, 'Requête invalide');
        return;
    }

    // 2. 404
    $order = $this->orders->find($id);
    if ($order === null) {
        $this->app->notFound();
        return;
    }

    // 3. Doit pouvoir modifier ce passage
    if (!$this->canEdit($order)) {
        $this->app->halt(403, $this->forbiddenPage());
        return;
    }

    // 4. Annulation : gestionnaire seulement
    $status = (string) ($this->app->request()->data['status'] ?? '');
    $me     = $this->auth->user();
    if ($status === 'cancelled' && ($me === null || $me['role'] !== 'manager')) {
        $this->app->halt(403, $this->forbiddenPage());
        return;
    }

    // 5. Transition autorisée ?
    if (!$this->orders->canChange((string) $order['status'], $status)) {
        $this->flash->add('error', 'Changement de statut impossible.');
        $this->app->redirect('/orders/' . $id);
        return;
    }

    $this->orders->setStatus($id, $status);

    $messages = [
        'done'      => 'Passage validé',
        'paid'      => 'Paiement enregistré',
        'cancelled' => 'Passage annulé',
    ];
    $this->flash->add('success', $messages[$status] . '.');
    $this->app->redirect('/orders/' . $id);
}

    public function confirmCancel($id): void
    {
        $id    = (int) $id;
        $order = $this->orders->find($id);

        if ($order === null) {
            $this->app->notFound();
            return;
        }

        $this->app->render('orders/cancel', [
            'order' => $order,
        ]);
    }

    private function forbiddenPage(): string
    {
        return $this->app->get('twig')->render('errors/403.twig');
    }

    private function canEdit(array $order): bool
    {
        $me = $this->auth->user();
        return $me !== null
            && ($me['role'] === 'manager' || (int) $order['created_by'] === (int) $me['id']);
    }
}