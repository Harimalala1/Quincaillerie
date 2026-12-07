<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class DashboardRepository
{
    public function __construct(private readonly PDO $database)
    {
    }

   
    public function summary(): array
    {
        $statement = $this->database->query(
            "SELECT
                COUNT(p.id) AS product_count,
                COALESCE(SUM(
                    CASE WHEN COALESCE(stock.quantity, 0) = 0
                    THEN 1 ELSE 0 END
                ), 0) AS out_of_stock_count,
                COALESCE(SUM(
                    CASE
                        WHEN COALESCE(stock.quantity, 0) > 0
                        AND COALESCE(stock.quantity, 0) <= p.minimum_stock
                        THEN 1 ELSE 0
                    END
                ), 0) AS low_stock_count
            FROM products p
            LEFT JOIN (
                SELECT product_id,
                    SUM(
                        CASE
                            WHEN movement_type IN ('entry', 'initialization')
                            THEN quantity
                            WHEN movement_type = 'exit'
                            THEN -quantity
                            ELSE 0
                        END
                    ) AS quantity
                FROM stock_movements
                GROUP BY product_id
            ) stock ON stock.product_id = p.id
            WHERE p.deleted_at IS NULL AND p.is_active = 1"
        );

        return $statement->fetch() ?: [
            'product_count' => 0,
            'out_of_stock_count' => 0,
            'low_stock_count' => 0,
        ];
    }

    public function movementChart(): array
    {
        $statement = $this->database->query(
            "SELECT date(movement_date) AS day,
                SUM(CASE WHEN movement_type = 'entry' THEN quantity ELSE 0 END) AS entries,
                SUM(CASE WHEN movement_type = 'exit' THEN quantity ELSE 0 END) AS exits
            FROM stock_movements
            WHERE date(movement_date) >= date('now', '-6 days')
            GROUP BY date(movement_date)
            ORDER BY day"
        );

        return $statement->fetchAll();
    }
}
