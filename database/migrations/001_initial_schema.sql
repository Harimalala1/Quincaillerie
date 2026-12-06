PRAGMA foreign_keys = ON;

CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL COLLATE NOCASE UNIQUE,
    password_hash TEXT NOT NULL,

    role TEXT NOT NULL DEFAULT 'manager'
        CHECK (role IN ('admin', 'manager')),

    is_active INTEGER NOT NULL DEFAULT 1
        CHECK (is_active IN (0, 1)),

    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);


CREATE TABLE categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL COLLATE NOCASE UNIQUE,
    description TEXT,

    is_active INTEGER NOT NULL DEFAULT 1
        CHECK (is_active IN (0, 1)),

    deleted_at TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);


CREATE TABLE products (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    category_id INTEGER NOT NULL,

    name TEXT NOT NULL,
    sku TEXT NOT NULL COLLATE NOCASE UNIQUE,
    description TEXT,

    purchase_price INTEGER NOT NULL DEFAULT 0
        CHECK (purchase_price >= 0),

    sale_price INTEGER NOT NULL DEFAULT 0
        CHECK (sale_price >= 0),

    unit TEXT NOT NULL DEFAULT 'piece',

    minimum_stock REAL NOT NULL DEFAULT 0
        CHECK (minimum_stock >= 0),

    is_active INTEGER NOT NULL DEFAULT 1
        CHECK (is_active IN (0, 1)),

    deleted_at TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (category_id)
        REFERENCES categories(id)
        ON DELETE RESTRICT
);

CREATE TABLE stock_movements (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    product_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,

    movement_type TEXT NOT NULL
        CHECK (
            movement_type IN (
                'initialization',
                'entry',
                'exit'
            )
        ),

    quantity REAL NOT NULL
        CHECK (quantity > 0),

    unit_cost INTEGER
        CHECK (unit_cost IS NULL OR unit_cost >= 0),

    reason TEXT NOT NULL,
    document_reference TEXT,

    movement_date TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (product_id)
        REFERENCES products(id)
        ON DELETE RESTRICT,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE RESTRICT
);


CREATE TABLE audit_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    user_id INTEGER,

    action TEXT NOT NULL,
    entity_type TEXT NOT NULL,
    entity_id INTEGER,

    details TEXT,

    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE SET NULL
);



CREATE INDEX idx_products_category_id
    ON products(category_id);

CREATE INDEX idx_stock_movements_product_date
    ON stock_movements(product_id, movement_date);

CREATE INDEX idx_stock_movements_user_id
    ON stock_movements(user_id);

CREATE INDEX idx_stock_movements_type_date
    ON stock_movements(movement_type, movement_date);

CREATE INDEX idx_audit_logs_user_date
    ON audit_logs(user_id, created_at);

CREATE VIEW product_stock AS
SELECT
    p.id AS product_id,

    COALESCE(
        SUM(
            CASE
                WHEN sm.movement_type IN (
                    'initialization',
                    'entry'
                )
                THEN sm.quantity

                WHEN sm.movement_type = 'exit'
                THEN -sm.quantity

                ELSE 0
            END
        ),
        0
    ) AS available_quantity

FROM products p

LEFT JOIN stock_movements sm
    ON sm.product_id = p.id

GROUP BY p.id;
