CREATE DATABASE IF NOT EXISTS dyna_pharmacy;
USE dyna_pharmacy;

-- Core tables
CREATE TABLE branches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    location VARCHAR(200) NOT NULL,
    contact VARCHAR(120) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'active',
    archived_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    CONSTRAINT uq_branches_name UNIQUE (name)
);

CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_key VARCHAR(50) NOT NULL,
    label VARCHAR(80) NOT NULL,
    CONSTRAINT uq_roles_key UNIQUE (role_key)
);

CREATE TABLE permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    perm_key VARCHAR(80) NOT NULL,
    description VARCHAR(200) NOT NULL,
    CONSTRAINT uq_permissions_key UNIQUE (perm_key)
);

CREATE TABLE role_permissions (
    role_id INT NOT NULL,
    permission_id INT NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    CONSTRAINT fk_role_permissions_role FOREIGN KEY (role_id) REFERENCES roles(id),
    CONSTRAINT fk_role_permissions_perm FOREIGN KEY (permission_id) REFERENCES permissions(id)
);

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(60) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'active',
    branch_id INT NULL,
    archived_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    CONSTRAINT uq_users_username UNIQUE (username),
    CONSTRAINT fk_users_branch FOREIGN KEY (branch_id) REFERENCES branches(id)
);

CREATE TABLE user_roles (
    user_id INT NOT NULL,
    role_id INT NOT NULL,
    PRIMARY KEY (user_id, role_id),
    CONSTRAINT fk_user_roles_user FOREIGN KEY (user_id) REFERENCES users(id),
    CONSTRAINT fk_user_roles_role FOREIGN KEY (role_id) REFERENCES roles(id)
);

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    branch_id INT NOT NULL,
    sku VARCHAR(60) NOT NULL,
    name VARCHAR(150) NOT NULL,
    generic_name VARCHAR(150) NOT NULL,
    category VARCHAR(80) NOT NULL,
    unit VARCHAR(40) NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    reorder_level INT NOT NULL DEFAULT 10,
    status VARCHAR(20) NOT NULL DEFAULT 'active',
    archived_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    CONSTRAINT uq_products_branch_sku UNIQUE (branch_id, sku),
    CONSTRAINT chk_products_reorder CHECK (reorder_level >= 0),
    CONSTRAINT fk_products_branch FOREIGN KEY (branch_id) REFERENCES branches(id)
);

CREATE TABLE inventory_batches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    batch_number VARCHAR(60) NOT NULL,
    expiry_date DATE NOT NULL,
    qty_on_hand INT NOT NULL,
    qty_reserved INT NOT NULL DEFAULT 0,
    received_at DATE NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    archived_at DATETIME NULL,
    CONSTRAINT uq_batches_product_batch UNIQUE (product_id, batch_number),
    CONSTRAINT chk_batches_qty CHECK (qty_on_hand >= 0),
    CONSTRAINT fk_batches_product FOREIGN KEY (product_id) REFERENCES products(id)
);

CREATE TABLE content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(20) NOT NULL,
    title VARCHAR(160) NOT NULL,
    body TEXT NOT NULL,
    publish_date DATE NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'draft',
    archived_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    CONSTRAINT chk_content_type CHECK (type IN ('announcement', 'promo', 'faq')),
    CONSTRAINT chk_content_status CHECK (status IN ('draft', 'published'))
);

CREATE TABLE site_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_group VARCHAR(40) NOT NULL,
    setting_key VARCHAR(60) NOT NULL,
    setting_value TEXT NOT NULL,
    updated_at DATETIME NULL,
    CONSTRAINT uq_site_settings_key UNIQUE (setting_group, setting_key)
);

CREATE TABLE sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    receipt_code VARCHAR(40) NOT NULL,
    user_id INT NOT NULL,
    branch_id INT NOT NULL,
    customer_name VARCHAR(120) NULL,
    discount_type VARCHAR(20) NOT NULL DEFAULT 'none',
    discount_amount DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    amount_paid DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    change_due DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    sold_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_sales_receipt UNIQUE (receipt_code),
    CONSTRAINT fk_sales_user FOREIGN KEY (user_id) REFERENCES users(id),
    CONSTRAINT fk_sales_branch FOREIGN KEY (branch_id) REFERENCES branches(id)
);

CREATE TABLE sales_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT NOT NULL,
    product_id INT NOT NULL,
    batch_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    line_total DECIMAL(12, 2) NOT NULL,
    CONSTRAINT fk_sales_items_sale FOREIGN KEY (sale_id) REFERENCES sales(id),
    CONSTRAINT fk_sales_items_product FOREIGN KEY (product_id) REFERENCES products(id),
    CONSTRAINT fk_sales_items_batch FOREIGN KEY (batch_id) REFERENCES inventory_batches(id)
);

CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(40) NOT NULL,
    entity VARCHAR(80) NOT NULL,
    entity_id INT NOT NULL,
    meta_json JSON NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_logs_user FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE security_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    event VARCHAR(60) NOT NULL,
    ip_address VARCHAR(50) NOT NULL,
    meta_json JSON NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_security_logs_user FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(60) NOT NULL,
    success TINYINT(1) NOT NULL,
    ip_address VARCHAR(50) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_type VARCHAR(60) NOT NULL,
    generated_by INT NULL,
    meta_json JSON NULL,
    generated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reports_user FOREIGN KEY (generated_by) REFERENCES users(id)
);

-- Indexes for performance
CREATE INDEX idx_products_branch ON products (branch_id, status);
CREATE INDEX idx_batches_product_received ON inventory_batches (product_id, received_at, expiry_date);
CREATE INDEX idx_sales_dates ON sales (sold_at, branch_id, user_id);
CREATE INDEX idx_sales_items_sale ON sales_items (sale_id);
CREATE FULLTEXT INDEX ft_products_name ON products (name, generic_name, sku, category);
CREATE FULLTEXT INDEX ft_batches_number ON inventory_batches (batch_number);
CREATE FULLTEXT INDEX ft_users_search ON users (username, full_name);
CREATE FULLTEXT INDEX ft_branches_search ON branches (name, location, contact);
CREATE FULLTEXT INDEX ft_audit_entity ON audit_logs (entity, action);

-- Views for reusable query logic
CREATE VIEW v_inventory_status AS
SELECT p.id AS product_id, p.name AS product_name, p.branch_id, br.name AS branch_name,
    b.id AS batch_id, b.batch_number, b.expiry_date, b.qty_on_hand,
    CASE WHEN b.qty_on_hand <= p.reorder_level THEN 'Low' ELSE 'OK' END AS stock_status
FROM inventory_batches b
JOIN products p ON p.id = b.product_id
JOIN branches br ON br.id = p.branch_id
JOIN (SELECT 0 AS archived) a ON (a.archived = 0 AND p.archived_at IS NULL AND b.archived_at IS NULL);

CREATE VIEW v_sales_daily AS
SELECT DATE(s.sold_at) AS sale_day, SUM(s.total_amount) AS total_sales, COUNT(s.id) AS total_transactions
FROM sales s
JOIN (SELECT 1 AS ok) f ON f.ok = 1
GROUP BY DATE(s.sold_at);

-- Stored procedures and triggers
DELIMITER $$

CREATE PROCEDURE sp_record_audit(
    IN p_user_id INT,
    IN p_action VARCHAR(40),
    IN p_entity VARCHAR(80),
    IN p_entity_id INT,
    IN p_meta JSON
)
BEGIN
    INSERT INTO audit_logs (user_id, action, entity, entity_id, meta_json, created_at)
    VALUES (p_user_id, p_action, p_entity, p_entity_id, p_meta, NOW());
END $$

CREATE PROCEDURE sp_consume_fifo(
    IN p_product_id INT,
    IN p_quantity INT
)
BEGIN
    DECLARE done INT DEFAULT 0;
    DECLARE v_batch_id INT;
    DECLARE v_qty INT;
    DECLARE v_needed INT DEFAULT p_quantity;

    DECLARE cur CURSOR FOR
        SELECT b.id, b.qty_on_hand
        FROM inventory_batches b
        JOIN (SELECT p_product_id AS product_id) p ON b.product_id = p.product_id
        JOIN (SELECT 1 AS positive) q ON b.qty_on_hand > 0
        ORDER BY b.received_at ASC, b.expiry_date ASC;

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;

    OPEN cur;
    read_loop: LOOP
        FETCH cur INTO v_batch_id, v_qty;
        IF done = 1 THEN
            LEAVE read_loop;
        END IF;
        IF v_needed <= 0 THEN
            LEAVE read_loop;
        END IF;
        IF v_qty >= v_needed THEN
            UPDATE inventory_batches b
            JOIN (SELECT v_batch_id AS id) x ON b.id = x.id
            SET b.qty_on_hand = b.qty_on_hand - v_needed, b.updated_at = NOW();
            SET v_needed = 0;
        ELSE
            UPDATE inventory_batches b
            JOIN (SELECT v_batch_id AS id) x ON b.id = x.id
            SET b.qty_on_hand = b.qty_on_hand - v_qty, b.updated_at = NOW();
            SET v_needed = v_needed - v_qty;
        END IF;
    END LOOP;
    CLOSE cur;
END $$

CREATE PROCEDURE sp_generate_low_stock_report(
    IN p_branch_id INT
)
BEGIN
    INSERT INTO reports (report_type, generated_by, meta_json, generated_at)
    SELECT 'low_stock', NULL,
        JSON_OBJECT('branch_id', p_branch_id, 'generated_at', NOW(), 'total', COUNT(b.id)),
        NOW()
    FROM inventory_batches b
    JOIN products p ON p.id = b.product_id
    JOIN (SELECT p_branch_id AS branch_id) fb ON (fb.branch_id = 0 OR p.branch_id = fb.branch_id)
    JOIN (SELECT 1 AS low) f ON b.qty_on_hand <= p.reorder_level;
END $$

CREATE TRIGGER trg_products_update
AFTER UPDATE ON products
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (user_id, action, entity, entity_id, meta_json, created_at)
    VALUES (NULL, 'update', 'product', NEW.id,
        JSON_OBJECT('old_status', OLD.status, 'new_status', NEW.status),
        NOW());
END $$

CREATE TRIGGER trg_sales_items_insert
AFTER INSERT ON sales_items
FOR EACH ROW
BEGIN
    UPDATE sales s
    JOIN (SELECT NEW.sale_id AS id) x ON s.id = x.id
    SET s.total_amount = s.total_amount + NEW.line_total;
END $$

DELIMITER ;
