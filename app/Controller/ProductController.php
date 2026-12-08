<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\ProductModel;
use App\Utils\Csrf;
use App\Utils\Flash;
use App\Validation\ProductValidator;
use flight\Engine;

class ProductController
{
    /** @var Engine<object> */
    private $app;

    private ProductModel $products;
    private Csrf $csrf;
    private Flash $flash;
    private ProductValidator $validator;

    /**
     * @param Engine<object> $app
     */
    public function __construct(
        Engine $app,
        ProductModel $products,
        Csrf $csrf,
        Flash $flash,
        ProductValidator $validator
    ) {
        $this->app       = $app;
        $this->products  = $products;
        $this->csrf      = $csrf;
        $this->flash     = $flash;
        $this->validator = $validator;
    }

    public function index(): void
    {
        $this->app->render('products/index', [
            'products' => $this->products->all(),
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
            $this->app->halt(400, 'Requête invalide');
            return false;
        }

        return true;
    }
}
