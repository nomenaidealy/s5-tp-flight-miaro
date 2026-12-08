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
}