<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\ProductModel;
use App\Utils\AuditLog;
use App\Utils\Csrf;
use App\Utils\Flash;
use App\Utils\FormToken;
use App\Validation\ProductValidator;
use flight\Engine;
use App\Utils\ListParams;

class ProductController
{
    /** @var Engine<object> */
    private $app;

    private ProductModel $products;
    private Csrf $csrf;
    private Flash $flash;
    private FormToken $formToken;
    private ProductValidator $validator;
    private AuditLog $audit;

    /**
     * @param Engine<object> $app
     */
    public function __construct(
        Engine $app,
        ProductModel $products,
        Csrf $csrf,
        Flash $flash,
        FormToken $formToken,
        ProductValidator $validator,
        AuditLog $audit
    ) {
        $this->app       = $app;
        $this->products  = $products;
        $this->csrf      = $csrf;
        $this->flash     = $flash;
        $this->formToken = $formToken;
        $this->validator = $validator;
        $this->audit     = $audit;
    }

    public function index(): void
    {
        $query = $this->app->request()->query->getData();

        $sort = ListParams::sort($query, ProductModel::SORTS, 'name', 'asc');
        $page    = ListParams::page($query);
        $perPage = ListParams::perPage($query);

        $categories  = $this->products->categories();
        $categoryIds = array_map(static fn($c) => (string) $c['id'], $categories);

        $filters = [
            'q'        => ListParams::text($query, 'q'),
            'category' => (int) ListParams::oneOf($query, 'category', $categoryIds),
            'state'    => ListParams::oneOf($query, 'state', ['active', 'inactive']),
        ];

        // Paramètres actifs non vides, pour reconstruire les liens
        $active = array_filter([
            'q'        => $filters['q'],
            'category' => $filters['category'] > 0 ? $filters['category'] : '',
            'state'    => $filters['state'],
        ], static fn($v) => $v !== '');

        $query = $active + ['sort' => $sort['sort'], 'dir' => $sort['dir']];

        if ($perPage !== 20) {
            $query['per_page'] = $perPage;
        }

        $this->app->render('products/index', [
            'result'     => $this->products->search($filters, $sort['orderBy'], $page, $perPage),
            'filters'    => $filters,
            'categories' => $categories,
            'sort'       => $sort['sort'],
            'dir'        => $sort['dir'],
            'query'      => $query,
            'perPage'    => $perPage,
            'hasFilter'  => $active !== [],
        ]);
    }

    public function show($id): void
    {
        $id = (int) $id;
        $product = $this->products->find($id);

        if ($product === null) {
            $this->app->notFound();
            return;
        }

        $this->app->render('products/show', [
            'product' => $product,
        ]);
    }

    public function create(): void
    {
        $this->renderForm(null, ['is_active' => 1], []);
    }

    public function store(): void
    {
        if (!$this->hasValidCsrf()) {
            return;
        }

        if (!$this->formToken->consume($this->app->request()->data['form_token'] ?? null)) {
            $this->flash->add('error', 'Ce formulaire a déjà été envoyé.');
            $this->app->redirect('/products');
            return;
        }

        $result = $this->validate();
        if ($result['errors'] !== []) {
            $this->app->response()->status(422);
            $this->renderForm(null, $result['data'], $result['errors']);
            return;
        }

        $id = $this->products->create($result['data']);
        $this->flash->add('success', 'Produit ajouté.');
        $this->app->redirect('/products/' . $id);
    }

    public function edit($id): void
    {
        $product = $this->products->find((int) $id);
        if ($product === null) {
            $this->app->notFound();
            return;
        }

        $this->renderForm($product, $product, []);
    }

    public function update($id): void
    {
        $id = (int) $id;
        $product = $this->products->find($id);
        if ($product === null) {
            $this->app->notFound();
            return;
        }

        if (!$this->hasValidCsrf()) {
            return;
        }

        $result = $this->validate();
        if ($result['errors'] !== []) {
            $this->app->response()->status(422);
            $this->renderForm($product, $result['data'], $result['errors']);
            return;
        }

        $this->products->update($id, $result['data']);
        $this->flash->add('success', 'Produit modifié.');
        $this->app->redirect('/products/' . $id);
    }

    private function validate(): array
    {
        $data = $this->app->request()->data;
        $input = [
            'name'        => $data['name'] ?? null,
            'category_id' => $data['category_id'] ?? null,
            'unit_price'  => $data['unit_price'] ?? null,
        ];
        if (isset($data['is_active'])) {
            $input['is_active'] = $data['is_active'];
        }

        return $this->validator->validate($input, fn(int $id): bool => $this->products->categoryExists($id));
    }

    private function renderForm(?array $product, array $values, array $errors): void
    {
        $this->app->render('products/form', [
            'product'    => $product,
            'values'     => $values,
            'errors'     => $errors,
            'categories' => $this->products->categories(),
        ]);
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

    public function confirmDelete($id): void
    {
        $id = (int) $id;
        $product = $this->products->find($id);
        if ($product === null) {
            $this->app->notFound();
            return;
        }
        $this->app->render('products/delete', ['product' => $product]);
    }

    public function destroy($id): void
    {
        $id = (int) $id;
        $token = $this->app->request()->data['csrf_token'] ?? null;
        if (!$this->csrf->check(is_string($token) ? $token : null)) {
            $this->app->badRequest();
            return;
        }
        if ($this->products->find($id) === null) {
            $this->app->notFound();
            return;
        }
        $this->products->softDelete($id);
        $this->audit->record('product.delete', 'product', $id);
        $this->flash->add('success', 'Produit supprimé.');
        $this->app->redirect('/products');
    }
}
