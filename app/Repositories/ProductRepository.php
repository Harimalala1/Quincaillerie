<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ProductRepository
{
    public function __construct(
        private readonly PDO $database
    ) {
    }

    /**
     * Récupère tous les produits actifs avec leur catégorie et leur stock.
     */
    public function allActive(): array
    {
        $sql = "
            SELECT
                p.id,
                p.category_id,
                c.name AS category_name,
                p.name,
                p.sku,
                p.description,
                p.purchase_price,
                p.sale_price,
                p.unit,
                p.minimum_stock,
                p.is_active,
                COALESCE(ps.available_quantity, 0) AS stock,
                p.created_at,
                p.updated_at
            FROM products p
            INNER JOIN categories c ON c.id = p.category_id
            LEFT JOIN product_stock ps ON ps.product_id = p.id
            WHERE p.deleted_at IS NULL
              AND p.is_active = 1
              AND c.deleted_at IS NULL
            ORDER BY p.name ASC
        ";

        return $this->database->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Recherche un produit par son identifiant.
     */
    public function findById(int $id): ?array
    {
        $sql = "
            SELECT
                p.id,
                p.category_id,
                c.name AS category_name,
                p.name,
                p.sku,
                p.description,
                p.purchase_price,
                p.sale_price,
                p.unit,
                p.minimum_stock,
                p.is_active,
                COALESCE(ps.available_quantity, 0) AS stock,
                p.created_at,
                p.updated_at
            FROM products p
            INNER JOIN categories c ON c.id = p.category_id
            LEFT JOIN product_stock ps ON ps.product_id = p.id
            WHERE p.id = :id
              AND p.deleted_at IS NULL
            LIMIT 1
        ";

        $statement = $this->database->prepare($sql);
        $statement->execute(['id' => $id]);

        $product = $statement->fetch(PDO::FETCH_ASSOC);

        return $product ?: null;
    }

    /**
     * Crée un nouveau produit.
     * Retourne l'identifiant du produit créé.
     */
    public function create(array $data): int
    {
        $sql = "
            INSERT INTO products (
                category_id,
                name,
                sku,
                description,
                purchase_price,
                sale_price,
                unit,
                minimum_stock
            ) VALUES (
                :category_id,
                :name,
                :sku,
                :description,
                :purchase_price,
                :sale_price,
                :unit,
                :minimum_stock
            )
        ";

        $statement = $this->database->prepare($sql);

        $statement->execute([
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'sku' => $data['sku'],
            'description' => $data['description'] ?? null,
            'purchase_price' => $data['purchase_price'] ?? 0,
            'sale_price' => $data['sale_price'] ?? 0,
            'unit' => $data['unit'] ?? 'piece',
            'minimum_stock' => $data['minimum_stock'] ?? 0,
        ]);

        return (int) $this->database->lastInsertId();
    }

    /**
     * Modifie les informations d'un produit.
     */
    public function update(int $id, array $data): bool
    {
        $sql = "
            UPDATE products
            SET
                category_id = :category_id,
                name = :name,
                sku = :sku,
                description = :description,
                purchase_price = :purchase_price,
                sale_price = :sale_price,
                unit = :unit,
                minimum_stock = :minimum_stock,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
              AND deleted_at IS NULL
        ";

        $statement = $this->database->prepare($sql);

        $statement->execute([
            'id' => $id,
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'sku' => $data['sku'],
            'description' => $data['description'] ?? null,
            'purchase_price' => $data['purchase_price'] ?? 0,
            'sale_price' => $data['sale_price'] ?? 0,
            'unit' => $data['unit'] ?? 'piece',
            'minimum_stock' => $data['minimum_stock'] ?? 0,
        ]);

        return $statement->rowCount() > 0;
    }

    /**
     * Envoie un produit dans la corbeille.
     */
    public function softDelete(int $id): bool
    {
        $sql = "
            UPDATE products
            SET
                deleted_at = CURRENT_TIMESTAMP,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
              AND deleted_at IS NULL
        ";

        $statement = $this->database->prepare($sql);
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    /**
     * Récupère tous les produits supprimés.
     */
    public function allDeleted(): array
    {
        $sql = "
            SELECT
                p.id,
                p.category_id,
                c.name AS category_name,
                p.name,
                p.sku,
                p.purchase_price,
                p.sale_price,
                p.unit,
                p.deleted_at,
                COALESCE(ps.available_quantity, 0) AS stock
            FROM products p
            INNER JOIN categories c ON c.id = p.category_id
            LEFT JOIN product_stock ps ON ps.product_id = p.id
            WHERE p.deleted_at IS NOT NULL
            ORDER BY p.deleted_at DESC
        ";

        return $this->database->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Restaure un produit supprimé.
     */
    public function restore(int $id): bool
    {
        $sql = "
            UPDATE products
            SET
                deleted_at = NULL,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
              AND deleted_at IS NOT NULL
        ";

        $statement = $this->database->prepare($sql);
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    /**
     * Recherche les produits actifs par nom ou référence.
     */
    public function search(string $term): array
    {
        $sql = "
            SELECT
                p.id,
                p.category_id,
                c.name AS category_name,
                p.name,
                p.sku,
                p.sale_price,
                p.unit,
                p.minimum_stock,
                COALESCE(ps.available_quantity, 0) AS stock
            FROM products p
            INNER JOIN categories c ON c.id = p.category_id
            LEFT JOIN product_stock ps ON ps.product_id = p.id
            WHERE p.deleted_at IS NULL
              AND p.is_active = 1
              AND c.deleted_at IS NULL
              AND (
                  p.name LIKE :term
                  OR p.sku LIKE :term
              )
            ORDER BY p.name ASC
        ";

        $statement = $this->database->prepare($sql);
        $statement->execute([
            'term' => '%' . $term . '%',
        ]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Vérifie qu'une catégorie existe et qu'elle est active.
     */
    public function categoryIsAvailable(int $categoryId): bool
    {
        $sql = "
            SELECT COUNT(*)
            FROM categories
            WHERE id = :id
            AND is_active = 1
            AND deleted_at IS NULL
        ";

        $statement = $this->database->prepare($sql);
        $statement->execute(['id' => $categoryId]);

        return (int) $statement->fetchColumn() > 0;
    }

    /**
     * Vérifie si une référence SKU est déjà utilisée.
     */
    public function skuExists(string $sku, ?int $excludeId = null): bool
    {
        $sql = "
            SELECT COUNT(*)
            FROM products
            WHERE sku = :sku
            AND deleted_at IS NULL
        ";

        $parameters = ['sku' => $sku];

        if ($excludeId !== null) {
            $sql .= " AND id != :exclude_id";
            $parameters['exclude_id'] = $excludeId;
        }

        $statement = $this->database->prepare($sql);
        $statement->execute($parameters);

        return (int) $statement->fetchColumn() > 0;
    }
}
