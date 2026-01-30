-- Database: ecommerce_app
CREATE DATABASE IF NOT EXISTS ecommerce_app;
USE ecommerce_app;

-- Table: users
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table: products
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table: cart
CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Table: orders
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    status VARCHAR(50) DEFAULT 'pending',
    payment_method VARCHAR(50),
    shipping_address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Table: order_items
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Insert sample admin user (password: admin123)
INSERT INTO users (username, password, email, full_name) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@ecommerce.com', 'Administrator');

-- Insert sample products
INSERT INTO products (name, description, price, stock, image) VALUES
('Laptop ASUS ROG', 'Laptop gaming dengan spesifikasi tinggi, processor Intel i7, RAM 16GB, SSD 512GB', 15000000.00, 10, 'laptop.jpg'),
('Mouse Logitech G502', 'Mouse gaming dengan sensor optical terbaik dan customizable weight', 850000.00, 25, 'mouse.jpg'),
('Keyboard Mechanical', 'Keyboard gaming mechanical dengan RGB backlight dan switch blue', 1200000.00, 15, 'keyboard.jpg'),
('Monitor LG 27"', 'Monitor IPS 27 inch dengan resolusi 2K dan refresh rate 144Hz', 4500000.00, 8, 'monitor.jpg'),
('Headset HyperX', 'Headset gaming dengan surround sound 7.1 dan microphone noise cancelling', 950000.00, 20, 'headset.jpg'),
('Webcam Logitech C920', 'Webcam Full HD 1080p dengan autofocus dan stereo microphone', 1350000.00, 12, 'webcam.jpg'),
('SSD Samsung 1TB', 'SSD NVMe M.2 dengan kecepatan read 3500MB/s dan write 3000MB/s', 1800000.00, 30, 'ssd.jpg'),
('RAM Corsair 16GB', 'RAM DDR4 16GB (2x8GB) 3200MHz dengan RGB lighting', 1100000.00, 18, 'ram.jpg');
