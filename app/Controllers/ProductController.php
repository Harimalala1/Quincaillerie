<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Repositories\ProductRepository;
use Flight;

final class ProductController extends Controller
{
    public function __construct(private readonly ProductRepository $products)
    {
    }

    public function index(): void
    {
        $this->render('products/index', [
            'title' => 'Produits',
            'products' => $this->products->allActive(),
        ]);
    }

    public function create(): void
    {
        $this->render('products/create', ['title' => 'Nouveau produit']);
    }

    public function store(): void
    {
        $name = trim((string) Flight::request()->data->name);
        $sku = trim((string) Flight::request()->data->sku);

        if ($name === '' || $sku === '') {
            Flight::response()->status(422);
            $this->render('products/create', [
                'title' => 'Nouveau produit',
                'error' => 'Le nom et la référence sont obligatoires.',
                'old' => ['name' => $name, 'sku' => $sku],
            ]);
            return;
        }

        try {
            $this->products->create($name, $sku);
        } catch (\PDOException $exception) {
            if (str_contains($exception->getMessage(), 'UNIQUE constraint failed')) {
                Flight::response()->status(422);
                $this->render('products/create', [
                    'title' => 'Nouveau produit',
                    'error' => 'Cette référence produit est déjà utilisée.',
                    'old' => ['name' => $name, 'sku' => $sku],
                ]);
                return;
            }

            throw $exception;
        }

        Flight::redirect('/produits');
    }
}
