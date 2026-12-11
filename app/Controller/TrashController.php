<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\CustomerModel;
use App\Model\ProductModel;
use App\Utils\AuditLog;
use App\Utils\Csrf;
use App\Utils\Flash;
use flight\Engine;

class TrashController
{
    private $app;
    private CustomerModel $customers;
    private ProductModel $products;
    private Csrf $csrf;
    private Flash $flash;
    private AuditLog $audit;

    public function __construct(Engine $app, CustomerModel $customers, ProductModel $products, Csrf $csrf, Flash $flash, AuditLog $audit)
    {
        $this->app       = $app;
        $this->customers = $customers;
        $this->products  = $products;
        $this->csrf      = $csrf;
        $this->flash     = $flash;
        $this->audit     = $audit;
    }

    public function index(): void
    {
        $this->app->render('admin/trash', [
            'customers' => $this->customers->deleted(),
            'products'  => $this->products->deleted(),
        ]);
    }

    public function confirmPurge($type, $id): void
    {
        $item = $this->find((string) $type, (int) $id);
        if ($item === null) {
            $this->app->notFound();
            return;
        }

        $this->app->render('admin/trash_purge', [
            'type'     => $type,
            'item'     => $item,
            'blockers' => $this->blockers((string) $type, (int) $id),
        ]);
    }

    public function purge($type, $id): void
    {
        [$type, $id] = [(string) $type, (int) $id];
        if (!$this->hasValidCsrf()) {
            return;
        }
        if ($this->find($type, $id) === null) {
            $this->app->notFound();
            return;
        }

        $done = $type === 'customers' ? $this->customers->purge($id) : $this->products->purge($id);

        if ($done) {
            $this->audit->record('trash.purge', rtrim($type, 's'), $id);
        }

        if ($done) {
            $this->flash->add('success', ($type === 'customers' ? 'Propriétaire' : 'Produit') . ' supprimé définitivement.');
        } else {
            $this->flash->add('error', 'Suppression impossible : ' . $this->blockers($type, $id) . '.');
        }
        $this->app->redirect('/admin/trash');
    }

    public function restore($type, $id): void
    {
        [$type, $id] = [(string) $type, (int) $id];
        if (!$this->hasValidCsrf()) {
            return;
        }
        if ($this->find($type, $id) === null) {
            $this->app->notFound();
            return;
        }

        $this->audit->record('trash.restore', rtrim($type, 's'), $id);

        if ($type === 'customers') {
            $this->customers->restore($id);
            $this->flash->add('success', 'Propriétaire restauré.');
        } else {
            $this->products->restore($id);
            $this->flash->add('success', 'Produit restauré.');
        }
        $this->app->redirect('/admin/trash');
    }

    private function find(string $type, int $id): ?array
    {
        return $type === 'customers' ? $this->customers->findDeleted($id) : $this->products->findDeleted($id);
    }

    private function blockers(string $type, int $id): string
    {
        if ($type === 'customers') {
            $n = $this->customers->ordersCount($id);
            return $n > 0 ? "ce propriétaire a $n passage" . ($n > 1 ? 's' : '') . ', ses factures doivent être conservées' : '';
        }

        $n = $this->products->linesCount($id);
        return $n > 0 ? "ce produit figure sur $n ligne" . ($n > 1 ? 's' : '') . ' de facture' : '';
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
