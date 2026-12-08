<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\CustomerModel;
use App\Utils\Csrf;
use App\Utils\Flash;
use flight\Engine;

class CustomerController
{
    /** @var Engine<object> */
    private $app;

    private CustomerModel $customers;
    private Csrf $csrf;
    private Flash $flash;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, CustomerModel $customers)
    {
        $this->app       = $app;
        $this->customers = $customers;
    }

    /* 
            public function __construct(Engine $app, CustomerModel $customers, Csrf $csrf, Flash $flash)
    {
        $this->app       = $app;
        $this->customers = $customers;
        $this->csrf      = $csrf;
        $this->flash     = $flash;
    }
    */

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

        if (!$this->csrf->check(is_string($token) ? $token : null)) {
            $this->app->halt(400, 'Requête invalide');
            return;
        }

        if ($this->customers->find($id) === null) {
            $this->app->notFound();
            return;
        }

        $this->customers->softDelete($id);
        $this->flash->add('success', 'Propriétaire supprimé.');
        $this->app->redirect('/customers');
    }
}