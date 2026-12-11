<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\CustomerModel;
use App\Utils\AuditLog;
use App\Utils\Csrf;
use App\Utils\Flash;
use App\Utils\FormToken;
use App\Validation\CustomerValidator;
use flight\Engine;

class CustomerController
{
    /** @var Engine<object> */
    private $app;

    private CustomerModel $customers;
    private Csrf $csrf;
    private Flash $flash;
    private FormToken $formToken;
    private CustomerValidator $validator;
    private AuditLog $audit;

    public function __construct(Engine $app, CustomerModel $customers, Csrf $csrf, Flash $flash, FormToken $formToken, CustomerValidator $validator, AuditLog $audit)
    {
        $this->app       = $app;
        $this->customers = $customers;
        $this->csrf      = $csrf;
        $this->flash     = $flash;
        $this->formToken = $formToken;
        $this->validator = $validator;
        $this->audit     = $audit;
    }

    public function index(): void
    {
        $query = $this->app->request()->query;

        $q    = trim((string) ($query['q'] ?? ''));
        $sort = (string) ($query['sort'] ?? 'last_name');
        $dir  = (string) ($query['dir'] ?? 'asc');
        $page = (int) ($query['page'] ?? 1);

        $result = $this->customers->paginate($q, $sort, $dir, $page);

        $this->app->render('customers/index', [
            'result' => $result,
            'q'      => $q,
            'sort'   => $sort,
            'dir'    => $dir,
        ]);
    }

    public function search(): void
    {
        $raw = $this->app->request()->query['q'] ?? '';
        $q   = is_string($raw) ? mb_substr(trim($raw), 0, 100) : '';

        $this->app->json($this->customers->suggest($q));
    }

    public function show($id): void
    {
        $id = (int) $id;
        $customer = $this->customers->find($id);

        if ($customer === null) {
            $this->app->notFound();
            return;
        }

        $this->app->render('customers/show', [
            'customer' => $customer,
            'animals'  => $this->customers->currentAnimals($id),
        ]);
    }

    public function confirmDelete($id): void
    {
        $id = (int) $id;
        $customer = $this->customers->find($id);

        if ($customer === null) {
            $this->app->notFound();
            return;
        }

        $this->app->render('customers/delete', [
            'customer' => $customer,
            'animals'  => $this->customers->orphanAnimals($id),
        ]);
    }

    public function destroy($id): void
    {
        $id = (int) $id;
        $token = $this->app->request()->data['csrf_token'] ?? null;

        if (!$this->hasValidCsrf()) {
            return;
        }

        if ($this->customers->find($id) === null) {
            $this->app->notFound();
            return;
        }

        $this->customers->softDelete($id);
        $this->audit->record('customer.delete', 'customer', $id);
        $this->flash->add('success', 'Propriétaire supprimé.');
        $this->app->redirect('/customers');
    }

    public function create(): void
    {
        $this->renderForm(null, [], []);
    }

    public function store(): void
    {
        if (!$this->hasValidCsrf()) {
            return;
        }

        if (!$this->formToken->consume($this->app->request()->data['form_token'] ?? null)) {
            $this->flash->add('error', 'Ce formulaire a déjà été envoyé.');
            $this->app->redirect('/customers');
            return;
        }

        $result = $this->validator->validate($this->formInput());
        if ($result['errors'] !== []) {
            $this->app->response()->status(422);
            $this->renderForm(null, $result['data'], $result['errors']);
            return;
        }

        $id = $this->customers->create($result['data']);
        $this->flash->add('success', 'Propriétaire ajouté.');

        $this->app->redirect('/customers/' . $id);
    }

    public function edit($id): void
    {
        $customer = $this->customers->find((int) $id);
        if ($customer === null) {
            $this->app->notFound();
            return;
        }

        $this->renderForm($customer, $customer, []);
    }

    public function update($id): void
    {
        $id = (int) $id;
        $customer = $this->customers->find($id);
        if ($customer === null) {
            $this->app->notFound();
            return;
        }

        if (!$this->hasValidCsrf()) {
            return;
        }

        $result = $this->validator->validate($this->formInput());
        if ($result['errors'] !== []) {
            $this->app->response()->status(422);
            $this->renderForm($customer, $result['data'], $result['errors']);
            return;
        }

        $this->customers->update($id, $result['data']);
        $this->flash->add('success', 'Propriétaire modifié.');
        $this->app->redirect('/customers/' . $id);
    }

    private function renderForm(?array $customer, array $values, array $errors): void
    {
        $this->app->render('customers/form', [
            'customer' => $customer,
            'values'   => $values,
            'errors'   => $errors,
        ]);
    }

    private function formInput(): array
    {
        $data = $this->app->request()->data;

        return [
            'last_name'  => $data['last_name'] ?? null,
            'first_name' => $data['first_name'] ?? null,
            'phone'      => $data['phone'] ?? null,
            'email'      => $data['email'] ?? null,
            'address'    => $data['address'] ?? null,
        ];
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
}
