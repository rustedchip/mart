ALTER TABLE inventory_products
    ADD COLUMN supplier_id BIGINT UNSIGNED NULL AFTER supplier,
    ADD COLUMN sale_unit ENUM('unit', 'weight') NOT NULL DEFAULT 'unit',
    ADD COLUMN weight_unit VARCHAR(10) NULL;

ALTER TABLE inventory_transactions
    MODIFY COLUMN quantity DECIMAL(12, 3) NOT NULL,
    ADD COLUMN purchase_order_id BIGINT UNSIGNED NULL,
    ADD COLUMN purchase_order_receipt_id BIGINT UNSIGNED NULL;

ALTER TABLE invoice_items
    MODIFY COLUMN quantity DECIMAL(12, 3) NOT NULL,
    ADD COLUMN price_list_id BIGINT UNSIGNED NULL;

ALTER TABLE customers
    ADD COLUMN price_list_id BIGINT UNSIGNED NULL;

ALTER TABLE users
    ADD COLUMN price_list_id BIGINT UNSIGNED NULL;

ALTER TABLE invoices
    ADD COLUMN price_list_id BIGINT UNSIGNED NULL;

CREATE TABLE suppliers (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(255) COLLATE utf8mb4_unicode_ci NOT NULL,
    contact_name VARCHAR(255) COLLATE utf8mb4_unicode_ci NULL,
    email VARCHAR(255) COLLATE utf8mb4_unicode_ci NULL,
    phone VARCHAR(255) COLLATE utf8mb4_unicode_ci NULL,
    address VARCHAR(255) COLLATE utf8mb4_unicode_ci NULL,
    notes TEXT COLLATE utf8mb4_unicode_ci NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE purchase_orders (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    po_number VARCHAR(20) COLLATE utf8mb4_unicode_ci NOT NULL,
    supplier_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
    currency VARCHAR(3) COLLATE utf8mb4_unicode_ci NULL,
    order_date DATE NULL,
    expected_date DATE NULL,
    notes TEXT COLLATE utf8mb4_unicode_ci NULL,
    created_by BIGINT UNSIGNED NULL,
    sent_at TIMESTAMP NULL DEFAULT NULL,
    closed_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY purchase_orders_po_number_unique (po_number),
    KEY purchase_orders_supplier_id_status_index (supplier_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE purchase_order_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    purchase_order_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NULL,
    name VARCHAR(255) COLLATE utf8mb4_unicode_ci NOT NULL,
    barcode VARCHAR(255) COLLATE utf8mb4_unicode_ci NULL,
    category_id INT NULL,
    selling_price DECIMAL(9, 2) NULL,
    ordered_qty DECIMAL(12, 3) NOT NULL,
    estimated_unit_cost DECIMAL(12, 2) NOT NULL,
    tax_rate DECIMAL(5, 2) NOT NULL DEFAULT 0.00,
    sale_unit VARCHAR(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unit',
    weight_unit VARCHAR(10) COLLATE utf8mb4_unicode_ci NULL,
    status VARCHAR(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY purchase_order_items_purchase_order_id_index (purchase_order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE purchase_order_receipts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    purchase_order_id BIGINT UNSIGNED NOT NULL,
    received_at TIMESTAMP NOT NULL,
    received_by BIGINT UNSIGNED NULL,
    notes TEXT COLLATE utf8mb4_unicode_ci NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY purchase_order_receipts_purchase_order_id_index (purchase_order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE purchase_order_receipt_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    purchase_order_receipt_id BIGINT UNSIGNED NOT NULL,
    purchase_order_item_id BIGINT UNSIGNED NOT NULL,
    received_qty DECIMAL(12, 3) NOT NULL,
    actual_unit_cost DECIMAL(12, 2) NOT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY purchase_order_receipt_items_purchase_order_receipt_id_index (purchase_order_receipt_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE purchase_order_revisions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    purchase_order_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    field VARCHAR(255) COLLATE utf8mb4_unicode_ci NOT NULL,
    old_value TEXT COLLATE utf8mb4_unicode_ci NULL,
    new_value TEXT COLLATE utf8mb4_unicode_ci NULL,
    reason TEXT COLLATE utf8mb4_unicode_ci NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY purchase_order_revisions_purchase_order_id_index (purchase_order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE purchase_order_emails (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    purchase_order_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    to_address VARCHAR(255) COLLATE utf8mb4_unicode_ci NOT NULL,
    subject VARCHAR(255) COLLATE utf8mb4_unicode_ci NOT NULL,
    sent_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY purchase_order_emails_purchase_order_id_index (purchase_order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE price_lists (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(255) COLLATE utf8mb4_unicode_ci NOT NULL,
    type VARCHAR(50) COLLATE utf8mb4_unicode_ci NOT NULL,
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE price_list_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    price_list_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    price DECIMAL(9, 2) NOT NULL,
    min_quantity DECIMAL(12, 3) NOT NULL DEFAULT 1.000,
    valid_from DATE NULL,
    valid_to DATE NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY price_list_items_unique (price_list_id, product_id, min_quantity, valid_from)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE price_change_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    price_list_item_id BIGINT UNSIGNED NOT NULL,
    old_price DECIMAL(9, 2) NULL,
    new_price DECIMAL(9, 2) NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY price_change_logs_price_list_item_id_index (price_list_item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE invoice_price_overrides (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    invoice_item_id BIGINT UNSIGNED NOT NULL,
    original_price DECIMAL(9, 2) NOT NULL,
    applied_price DECIMAL(9, 2) NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    reason TEXT COLLATE utf8mb4_unicode_ci NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY invoice_price_overrides_invoice_item_id_index (invoice_item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tag_batches (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(255) COLLATE utf8mb4_unicode_ci NULL,
    status VARCHAR(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
    printed_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY tag_batches_user_id_status_index (user_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tag_batch_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tag_batch_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    tag_count INT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY tag_batch_items_tag_batch_id_product_id_unique (tag_batch_id, product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tag_print_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tag_batch_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    tag_size VARCHAR(20) COLLATE utf8mb4_unicode_ci NULL,
    total_tags INT UNSIGNED NOT NULL,
    printed_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY tag_print_logs_tag_batch_id_index (tag_batch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO migrations (migration, batch)
SELECT m.migration, (SELECT COALESCE(MAX(batch), 0) + 1 FROM (SELECT batch FROM migrations) AS b)
FROM (
    SELECT '2026_12_03_100001_create_suppliers_table' AS migration
    UNION ALL SELECT '2026_12_03_100002_create_purchase_orders_table'
    UNION ALL SELECT '2026_12_03_100003_create_purchase_order_items_table'
    UNION ALL SELECT '2026_12_03_100004_create_purchase_order_receipts_table'
    UNION ALL SELECT '2026_12_03_100005_create_purchase_order_receipt_items_table'
    UNION ALL SELECT '2026_12_03_100006_create_purchase_order_revisions_table'
    UNION ALL SELECT '2026_12_03_100007_create_purchase_order_emails_table'
    UNION ALL SELECT '2026_12_03_100008_create_price_lists_table'
    UNION ALL SELECT '2026_12_03_100009_create_price_list_items_table'
    UNION ALL SELECT '2026_12_03_100010_create_price_change_logs_table'
    UNION ALL SELECT '2026_12_03_100011_create_invoice_price_overrides_table'
    UNION ALL SELECT '2026_12_03_100012_create_tag_batches_table'
    UNION ALL SELECT '2026_12_03_100013_create_tag_batch_items_table'
    UNION ALL SELECT '2026_12_03_100014_create_tag_print_logs_table'
) AS m;

INSERT INTO price_lists (name, type, is_default, is_active, created_at, updated_at)
VALUES ('Default', 'default', 1, 1, NOW(), NOW());
