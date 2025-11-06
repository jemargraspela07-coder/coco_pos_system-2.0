DROP DATABASE IF EXISTS coco_pos_system;
CREATE DATABASE coco_pos_system;
USE coco_pos_system;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    cp_number VARCHAR(20),
    address VARCHAR(255),
    role ENUM('admin', 'customer') NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    price DECIMAL(10,2) NOT NULL CHECK (price >= 0),
    stock INT NOT NULL CHECK (stock >= 0 AND stock <= 1000),
    image VARCHAR(255),
    is_featured BOOLEAN DEFAULT FALSE,
    is_archived BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE restock_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    quantity_added INT NOT NULL CHECK (quantity_added > 0),
    restocked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total DECIMAL(10,2) NOT NULL CHECK (total >= 0),
    status ENUM('Pending', 'Ready for Pick Up', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
    shipping_address TEXT,
    contact_number VARCHAR(20),
    payment_method VARCHAR(50) DEFAULT 'Cash on Pickup',
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL CHECK (quantity > 0),
    price DECIMAL(10,2) NOT NULL CHECK (price >= 0),
    product_name VARCHAR(100),
    product_image VARCHAR(255),
    subtotal DECIMAL(10,2) GENERATED ALWAYS AS (quantity * price) STORED,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE TABLE visitor_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip_address VARCHAR(45),
    user_agent TEXT,
    visited_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

DELIMITER //
CREATE PROCEDURE RestockProduct(IN prod_id INT, IN qty INT)
BEGIN
    DECLARE current_stock INT;

    SELECT stock INTO current_stock 
    FROM products 
    WHERE id = prod_id;

    IF current_stock + qty > 1000 THEN
        SIGNAL SQLSTATE '45000' 
        SET MESSAGE_TEXT = 'Restock failed: Stock limit of 1000 exceeded.';
    ELSE
        UPDATE products 
        SET stock = stock + qty 
        WHERE id = prod_id;

        INSERT INTO restock_logs (product_id, quantity_added) 
        VALUES (prod_id, qty);
    END IF;
END //
DELIMITER ;

INSERT INTO users (username, password, cp_number, role, status) 
VALUES ('admin','admin123','09170000000','admin','active')
ON DUPLICATE KEY UPDATE username=username;

INSERT INTO users (username, password, cp_number, role, status) 
VALUES ('customer1','cust123','09171234567','customer','active')
ON DUPLICATE KEY UPDATE username=username;

INSERT INTO products (name, price, stock, image, is_featured) 
VALUES 
    ('Coco Doormat', 200.00, 50, 'images/coco_doormat.jpg', TRUE),
    ('Coco Nets', 70.00, 100, 'images/coco_nets.jpg', FALSE),
    ('Coco Peat', 100.00, 80, 'images/coco_peat.jpg', TRUE),
    ('Coco Poles', 120.00, 60, 'images/coco_poles.jpg', FALSE),
    ('Coco Pot', 65.00, 90, 'images/coco_pot.jpg', FALSE),
    ('Coco Wattles', 65.00, 90, 'images/coco_wattles.jpg', TRUE)
ON DUPLICATE KEY UPDATE name=name;
