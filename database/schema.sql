-- Big Blossom Pos single-database schema
-- Branch table and superadmin role removed.

DROP DATABASE IF EXISTS pos_blossom;

CREATE DATABASE pos_blossom
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE pos_blossom;

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'staff') NOT NULL,
    branch_id INT UNSIGNED NOT NULL DEFAULT 1,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_users_email (email),
    KEY idx_users_role_branch_active (`role`, branch_id, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS product_categories (
    category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    branch_id INT UNSIGNED NOT NULL DEFAULT 1,
    category_name VARCHAR(120) NOT NULL,
    description VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_categories_branch_name (branch_id, category_name),
    KEY idx_categories_branch_active (branch_id, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS products (
    product_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    branch_id INT UNSIGNED NOT NULL DEFAULT 1,
    category_id INT UNSIGNED NULL,
    product_name VARCHAR(160) NOT NULL,
    barcode VARCHAR(120) NOT NULL,
    unit VARCHAR(80) NOT NULL,
    image_path VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_products_branch_barcode (branch_id, barcode),
    KEY idx_products_branch_active_name (branch_id, is_active, product_name),
    KEY idx_products_branch_category (branch_id, category_id),
    CONSTRAINT fk_products_category
        FOREIGN KEY (category_id) REFERENCES product_categories(category_id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS branch_inventory (
    inventory_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    branch_id INT UNSIGNED NOT NULL DEFAULT 1,
    product_id BIGINT UNSIGNED NOT NULL,
    stock DECIMAL(12,3) NOT NULL DEFAULT 0.000,
    min_stock DECIMAL(12,3) NOT NULL DEFAULT 0.000,
    selling_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_inventory_branch_product (branch_id, product_id),
    KEY idx_inventory_branch_min (branch_id, min_stock),
    CONSTRAINT fk_inventory_product
        FOREIGN KEY (product_id) REFERENCES products(product_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_inventory_stock CHECK (stock >= 0),
    CONSTRAINT chk_inventory_min_stock CHECK (min_stock >= 0),
    CONSTRAINT chk_inventory_price CHECK (selling_price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ingredient_items (
    ingredient_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    branch_id INT UNSIGNED NOT NULL DEFAULT 1,
    ingredient_name VARCHAR(120) NOT NULL,
    unit VARCHAR(30) NOT NULL DEFAULT 'pc',
    stock DECIMAL(12,3) NOT NULL DEFAULT 0.000,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_ingredients_branch_name (branch_id, ingredient_name),
    KEY idx_ingredients_branch_active (branch_id, is_active),
    CONSTRAINT chk_ingredients_stock CHECK (stock >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS product_ingredient_requirements (
    requirement_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    branch_id INT UNSIGNED NOT NULL DEFAULT 1,
    product_id BIGINT UNSIGNED NOT NULL,
    ingredient_id INT UNSIGNED NOT NULL,
    quantity_per_unit DECIMAL(12,3) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_recipe_branch_product_ingredient (branch_id, product_id, ingredient_id),
    KEY idx_recipe_branch_product (branch_id, product_id),
    KEY idx_recipe_branch_ingredient (branch_id, ingredient_id),
    CONSTRAINT fk_recipe_product
        FOREIGN KEY (product_id) REFERENCES products(product_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_recipe_ingredient
        FOREIGN KEY (ingredient_id) REFERENCES ingredient_items(ingredient_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_recipe_qty CHECK (quantity_per_unit > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sales (
    sale_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    branch_id INT UNSIGNED NOT NULL DEFAULT 1,
    user_id INT UNSIGNED NULL,
    total_amount DECIMAL(12,2) NOT NULL,
    cash_received DECIMAL(12,2) NOT NULL,
    change_amount DECIMAL(12,2) NOT NULL,
    table_label VARCHAR(80) NULL,
    customer_name VARCHAR(120) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_sales_branch_date (branch_id, created_at),
    KEY idx_sales_user (user_id),
    CONSTRAINT fk_sales_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_sales_amounts CHECK (
        total_amount >= 0 AND cash_received >= 0 AND change_amount >= 0
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sale_items (
    sale_item_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sale_id BIGINT UNSIGNED NOT NULL,
    branch_id INT UNSIGNED NOT NULL DEFAULT 1,
    product_id BIGINT UNSIGNED NOT NULL,
    quantity DECIMAL(12,2) NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    line_total DECIMAL(12,2) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_sale_items_sale (sale_id),
    KEY idx_sale_items_branch_sale (branch_id, sale_id),
    KEY idx_sale_items_product (product_id),
    CONSTRAINT fk_sale_items_sale
        FOREIGN KEY (sale_id) REFERENCES sales(sale_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_sale_items_product
        FOREIGN KEY (product_id) REFERENCES products(product_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_sale_items_values CHECK (
        quantity > 0 AND price >= 0 AND line_total >= 0
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reorder_requests (
    request_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    branch_id INT UNSIGNED NOT NULL DEFAULT 1,
    product_id BIGINT UNSIGNED NOT NULL,
    requested_by INT UNSIGNED NULL,
    quantity DECIMAL(12,2) NOT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    note VARCHAR(255) NULL,
    processed_by INT UNSIGNED NULL,
    processed_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_reorders_branch_status (branch_id, status),
    KEY idx_reorders_product (product_id),
    KEY idx_reorders_requested_by (requested_by),
    KEY idx_reorders_status_created (status, created_at),
    KEY idx_reorders_branch_status_created (branch_id, status, created_at),
    CONSTRAINT fk_reorders_product
        FOREIGN KEY (product_id) REFERENCES products(product_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_reorders_requested_by
        FOREIGN KEY (requested_by) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_reorders_processed_by
        FOREIGN KEY (processed_by) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_reorders_qty CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sale_voids (
    void_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sale_id BIGINT UNSIGNED NOT NULL,
    branch_id INT UNSIGNED NOT NULL DEFAULT 1,
    void_reason VARCHAR(255) NOT NULL,
    voided_by INT UNSIGNED NULL,
    voided_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_sale_voids_sale (sale_id),
    KEY idx_sale_voids_branch_date (branch_id, voided_at),
    KEY idx_sale_voids_voided_by (voided_by),
    CONSTRAINT fk_sale_voids_sale
        FOREIGN KEY (sale_id) REFERENCES sales(sale_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_sale_voids_voided_by
        FOREIGN KEY (voided_by) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sale_ingredient_items (
    sale_ingredient_item_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sale_id BIGINT UNSIGNED NOT NULL,
    branch_id INT UNSIGNED NOT NULL DEFAULT 1,
    ingredient_id INT UNSIGNED NOT NULL,
    quantity_used DECIMAL(12,3) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_sale_ingredient_sale (sale_id),
    KEY idx_sale_ingredient_branch (branch_id),
    KEY idx_sale_ingredient_ingredient (ingredient_id),
    CONSTRAINT fk_sale_ingredient_sale
        FOREIGN KEY (sale_id) REFERENCES sales(sale_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_sale_ingredient_ingredient
        FOREIGN KEY (ingredient_id) REFERENCES ingredient_items(ingredient_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_sale_ingredient_qty CHECK (quantity_used > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sale_item_refunds (
    refund_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sale_id BIGINT UNSIGNED NOT NULL,
    sale_item_id BIGINT UNSIGNED NOT NULL,
    branch_id INT UNSIGNED NOT NULL DEFAULT 1,
    product_id BIGINT UNSIGNED NOT NULL,
    refunded_quantity DECIMAL(12,2) NOT NULL,
    refunded_amount DECIMAL(12,2) NOT NULL,
    reason VARCHAR(255) NOT NULL,
    approved_by INT UNSIGNED NULL,
    refunded_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_sale_item_refunds_sale_item (sale_id, sale_item_id),
    KEY idx_sale_item_refunds_branch_date (branch_id, created_at),
    KEY idx_sale_item_refunds_product (product_id),
    CONSTRAINT fk_sale_item_refunds_sale
        FOREIGN KEY (sale_id) REFERENCES sales(sale_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_sale_item_refunds_sale_item
        FOREIGN KEY (sale_item_id) REFERENCES sale_items(sale_item_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_sale_item_refunds_product
        FOREIGN KEY (product_id) REFERENCES products(product_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_sale_item_refunds_approved_by
        FOREIGN KEY (approved_by) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_sale_item_refunds_refunded_by
        FOREIGN KEY (refunded_by) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_sale_item_refunds_values CHECK (
        refunded_quantity > 0 AND refunded_amount >= 0
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS qr_orders (
    qr_order_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    branch_id INT UNSIGNED NOT NULL DEFAULT 1,
    order_code VARCHAR(48) NOT NULL,
    customer_name VARCHAR(120) NULL,
    table_label VARCHAR(80) NULL,
    items_count INT UNSIGNED NOT NULL DEFAULT 0,
    total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    order_payload LONGTEXT NOT NULL,
    status ENUM('pending', 'submitted', 'fulfilled', 'cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_qr_orders_code (order_code),
    KEY idx_qr_orders_branch_date (branch_id, created_at),
    KEY idx_qr_orders_branch_status (branch_id, status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS qr_order_items (
    qr_order_item_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    qr_order_id BIGINT UNSIGNED NOT NULL,
    branch_id INT UNSIGNED NOT NULL DEFAULT 1,
    product_id BIGINT UNSIGNED NOT NULL,
    product_name_snapshot VARCHAR(160) NOT NULL,
    quantity DECIMAL(12,2) NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    line_total DECIMAL(12,2) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_qr_order_items_order (qr_order_id),
    KEY idx_qr_order_items_branch (branch_id),
    KEY idx_qr_order_items_product (product_id),
    CONSTRAINT fk_qr_order_items_order
        FOREIGN KEY (qr_order_id) REFERENCES qr_orders(qr_order_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_qr_order_items_product
        FOREIGN KEY (product_id) REFERENCES products(product_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_qr_order_items_values CHECK (
        quantity > 0 AND price >= 0 AND line_total >= 0
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
