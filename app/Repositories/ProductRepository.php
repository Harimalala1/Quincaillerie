<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ProductRepository
{
    public function __construct(private readonly PDO $database)
    {
    }


    public function allActive(): array
    {
        $statement = $this->database->query(
            "SELECT p.id, p.name, p.sku, p.minimum_stock,
                COALESCE(SUM(
                    CASE
                        WHEN m.movement_type IN ('entry', 'initialization')
                        THEN m.quantity
                        WHEN m.movement_type = 'exit'
                        THEN -m.quantity
                        ELSE 0
                    END
                ), 0) AS stock
            FROM products p
            LEFT JOIN stock_movements m ON m.product_id = p.id
            WHERE p.deleted_at IS NULL AND p.is_active = 1
            GROUP BY p.id
            ORDER BY p.name"
        );

        return $statement->fetchAll();
    }

    public function create(string $name, string $sku): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO products (name, sku) VALUES (:name, :sku)'
        );
        $statement->execute(['name' => $name, 'sku' => $sku]);
    }
}
