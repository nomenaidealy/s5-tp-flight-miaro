<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\CustomerModel;
use App\Model\OrderModel;
use App\Utils\Auth;
use App\Utils\Csrf;
use App\Utils\Flash;
use App\Utils\FormToken;
use App\Utils\ListParams;
use App\Validation\OrderValidator;
use flight\Engine;
use App\Utils\AuditLog;

class OrderController
{

    private $app;

    private OrderModel $orders;
    private CustomerModel $customers;
    private Auth $auth;
    private Csrf $csrf;
    private Flash $flash;
    private FormToken $formToken;
    private OrderValidator $validator;
        private AuditLog $audit;
    


    public function __construct(
        Engine $app,
        OrderModel $orders,
        CustomerModel $customers,
        Auth $auth,
        Csrf $csrf,
        Flash $flash,
        FormToken $formToken,
                OrderValidator $validator,
        AuditLog $audit
    ) {
        $this->app       = $app;
        $this->orders    = $orders;
        $this->customers = $customers;
        $this->auth      = $auth;
        $this->csrf      = $csrf;
        $this->flash     = $flash;
        $this->formToken = $formToken;
        $this->validator = $validator;
                $this->audit     = $audit;
    }

    public function index(): void
    {
        $query = (array) $this->app->request()->query->getData();

        $filters = [
            'q'      => ListParams::text($query, 'q'),
            'status' => ListParams::oneOf($query, 'status', ['open', 'done', 'paid', 'cancelled']),
            'from'   => ListParams::date($query, 'from'),
            'to'     => ListParams::date($query, 'to'),
            'exclude_cancelled' => ListParams::oneOf($query, 'exclude_cancelled', ['1']) === '1',
        ];
        $sort = ListParams::sort($query, OrderModel::SORTS, 'date', 'desc');
        $perPage = ListParams::perPage($query);

        $result = $this->orders->search($filters, $sort['orderBy'], ListParams::page($query), $perPage);
        $totals = $this->orders->totals($filters);

        $this->app->render('orders/index', [
            'result'  => $result,
            'filters' => $filters,
            'sort'    => $sort['sort'],
            'dir'     => $sort['dir'],
            'perPage' => $perPage,
            'totals'  => $totals,
            'query'   => array_filter($filters + [
                'sort' => $sort['sort'],
                'dir' => $sort['dir'],
                'per_page' => $perPage === 20 ? '' : $perPage
            ], static fn($v): bool => $v !== ''),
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
                        'history' => $this->orders->history($id),
        ]);
    }


    public function changeStatus($id): void
    {
        $id = (int) $id;

        // 1. CSRF
        $token = $this->app->request()->data['csrf_token'] ?? null;
        if (!$this->csrf->check(is_string($token) ? $token : null)) {
            $this->app->badRequest();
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
            $this->forbidden();
            return;
        }

        // 4. Annulation : gestionnaire seulement
        $raw    = $this->app->request()->data['status'] ?? '';
        $status = is_string($raw) ? $raw : '';
        $me     = $this->auth->user();
        if ($status === 'cancelled' && ($me === null || $me['role'] !== 'manager')) {
            $this->forbidden();
            return;
        }

        // 5. Transition autorisée ?
        if (!$this->orders->canChange((string) $order['status'], $status)) {
            $this->flash->add('error', 'Changement de statut impossible.');
            $this->app->redirect('/orders/' . $id);
            return;
        }

                // setStatus revérifie la transition dans sa transaction (double envoi, deux onglets…)
        if (!$this->orders->setStatus($id, $status, (int) $me['id'])) {
            $this->flash->add('error', 'Changement de statut impossible.');
            $this->app->redirect('/orders/' . $id);
            return;
        }

        if ($status === 'cancelled') {
            $this->audit->record('order.cancel', 'order', $id);
        }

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

    private function forbidden(): void
    {
        $this->app->response()->status(403);
        $this->app->render('errors/403');
    }

    private function canEdit(array $order): bool
    {
        $me = $this->auth->user();
        return $me !== null
            && ($me['role'] === 'manager' || (int) $order['created_by'] === (int) $me['id']);
    }

    public function create(): void
    {
        $customer = (string) ($this->app->request()->query['customer'] ?? '');

        $this->renderForm(null, ['customer_id' => $customer, 'visit_date' => date('Y-m-d'), 'lines' => []], []);
    }

    public function store(): void
    {
        if (!$this->hasValidCsrf()) {
            return;
        }

        if (!$this->formToken->consume($this->app->request()->data['form_token'] ?? null)) {
            $this->flash->add('error', 'Ce formulaire a déjà été envoyé.');
            $this->app->redirect('/orders');
            return;
        }

        $input  = $this->formInput();
        $result = $this->validate($input, null);
        if ($result['errors'] !== []) {
            $this->app->response()->status(422);
            $this->renderForm(null, $input, $result['errors']);
            return;
        }

        $me   = $this->auth->user();
        $data = $result['data'];
        $id   = $this->orders->create($data['customer_id'], (int) $me['id'], $data['visit_date'], $data['lines']);

        $this->flash->add('success', 'Passage créé.');
        $this->app->redirect('/orders/' . $id);
    }

    public function edit($id): void
    {
        $order = $this->editableOrder((int) $id);
        if ($order === null) {
            return;
        }

        $lines = array_map(static fn(array $l): array => [
            'id'         => $l['id'],
            'product_id' => $l['product_id'],
            'quantity'   => $l['quantity'],
        ], $this->orders->lines((int) $order['id']));

        $this->renderForm($order, [
            'customer_id' => $order['customer_id'],
            'visit_date'  => $order['visit_date'],
            'lines'       => $lines,
        ], []);
    }

    public function update($id): void
    {
        if (!$this->hasValidCsrf()) {
            return;
        }

        $order = $this->editableOrder((int) $id);
        if ($order === null) {
            return;
        }

        $input  = $this->formInput();
        $result = $this->validate($input, (int) $order['id']);
        if ($result['errors'] !== []) {
            $this->app->response()->status(422);
            $this->renderForm($order, $input, $result['errors']);
            return;
        }

        $data = $result['data'];
        $this->orders->update((int) $order['id'], $data['customer_id'], $data['visit_date'], $data['lines']);

        $this->flash->add('success', 'Passage modifié.');
        $this->app->redirect('/orders/' . $order['id']);
    }

    private function editableOrder(int $id): ?array
    {
        $order = $this->orders->find($id);

        if ($order === null) {
            $this->app->notFound();
            return null;
        }

        if (!$this->canEdit($order)) {
            $this->app->response()->status(403);
            $this->app->render('errors/403');
            return null;
        }

        if ($order['status'] !== 'open') {
            $this->flash->add('error', "Ce passage n'est plus modifiable.");
            $this->app->redirect('/orders/' . $id);
            return null;
        }

        return $order;
    }

    private function formInput(): array
    {
        $data  = $this->app->request()->data;
        $text  = static fn($v): string => is_scalar($v) ? (string) $v : '';
        $lines = $data['lines'] ?? [];

        if (is_array($lines)) {
            $lines = array_map(static fn($row): array => [
                'id'         => $text(is_array($row) ? ($row['id'] ?? '') : ''),
                'product_id' => $text(is_array($row) ? ($row['product_id'] ?? '') : ''),
                'quantity'   => $text(is_array($row) ? ($row['quantity'] ?? '') : ''),
            ], array_values($lines));
        }

        return [
            'customer_id' => $text($data['customer_id'] ?? ''),
            'visit_date'  => $text($data['visit_date'] ?? ''),
            'lines'       => $lines,
        ];
    }

    private function validate(array $input, ?int $orderId): array
    {
        $productIds = array_map('intval', array_column($this->products($orderId), 'id'));

        return $this->validator->validate(
            $input,
            fn(int $id): bool => $this->customers->find($id) !== null,
            static fn(int $id): bool => in_array($id, $productIds, true),
            $orderId === null ? [] : $this->orders->lineIds($orderId)
        );
    }

    private function products(?int $orderId): array
    {
        $products = $this->orders->activeProducts();
        if ($orderId === null) {
            return $products;
        }

        $known = array_map('intval', array_column($products, 'id'));
        foreach ($this->orders->lines($orderId) as $line) {
            if (!in_array((int) $line['product_id'], $known, true)) {
                $products[] = [
                    'id'            => $line['product_id'],
                    'name'          => $line['product_name'] . ' (retiré du catalogue)',
                    'unit_price'    => $line['unit_price'],
                    'category_name' => 'Hors catalogue',
                ];
                $known[] = (int) $line['product_id'];
            }
        }

        return $products;
    }

    private function renderForm(?array $order, array $values, array $errors): void
    {
        $products   = $this->products($order === null ? null : (int) $order['id']);
        $customerId = (int) ($values['customer_id'] ?? 0);
        $selected   = $customerId > 0 ? $this->customers->find($customerId) : null;

        $this->app->render('orders/form', [
            'order'     => $order,
            'values'    => $values,
            'errors'    => $errors,
            'selectedCustomer' => $selected === null ? null : [
                'id'    => (int) $selected['id'],
                'name'  => trim($selected['last_name'] . ' ' . ($selected['first_name'] ?? '')),
                'phone' => (string) $selected['phone'],
            ],
            'customers' => $this->customers->options(),
            'categories' => $this->categoriesOf($products),
            'products'  => $products,
        ]);
    }

    /**
     * Catégories distinctes, dans l'ordre du catalogue, pour le choix en deux temps.
     *
     * @param array<int, array<string, mixed>> $products
     * @return list<string>
     */
    private function categoriesOf(array $products): array
    {
        $names = [];
        foreach ($products as $p) {
            $names[(string) $p['category_name']] = true;
        }
        return array_keys($names);
    }

    private function hasValidCsrf(): bool
    {
        $token = $this->app->request()->data['csrf_token'] ?? null;

        if (!$this->csrf->check(is_string($token) ? $token : null)) {
            $this->app->badRequest();
            return false;
        }

        return true;
    }

    public function destroy($id): void
    {
        $id = (int) $id;

        if (!$this->hasValidCsrf()) {
            return;
        }

        if (!$this->orders->supprimer($id)) {
            $this->app->notFound();
            return;
        }

        $this->flash->add('success', 'Passage supprimé.');
        $this->app->redirect('/orders');
    }
    
}
