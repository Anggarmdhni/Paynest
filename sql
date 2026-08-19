-- Database: paynest

CREATE DATABASE IF NOT EXISTS paynest;
USE paynest;

-- Tabel: users
C-- Table: users
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    profile_photo VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table: categories
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT DEFAULT NULL
ALTER TABLE categories ADD COLUMN image VARCHAR(255) DEFAULT NULL;
);

-- Table: products
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category_id INT,
    price INT NOT NULL,
    stock INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Table: transactions
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
ALTER TABLE transactions ADD COLUMN pay_method VARCHAR(20) DEFAULT NULL, ADD COLUMN customer_pay INT DEFAULT 0;
);

-- Table: transaction_items
CREATE TABLE transaction_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price INT NOT NULL,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Optionally, for receipts/struk, you can add a table if you want to store generated files/paths
-- Table: receipts (optional)
-- CREATE TABLE receipts (
--     id INT AUTO_INCREMENT PRIMARY KEY,
--     transaction_id INT NOT NULL,
--     file_path VARCHAR(255) NOT NULL,
--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE
-- );

-- Example initial categories
INSERT INTO categories (name) VALUES
('Makanan'),
('Minuman'),
('Snack');

-- Example admin user (password: 'admin123', hashed)
INSERT INTO users (first_name, last_name, email, phone, password)
VALUES ('Admin', 'Kasir', 'admin@paynest.com', '08123456789', '$2y$10$KIXxJcF3d4U4o5pA4yF9XufvWJjYyHfZc9QdC3g8Vxq3bBqPzvP7q'); -- password: admin123
