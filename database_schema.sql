-- Gas Cylinder Management System Database Schema
-- Created: 2026-01-26

CREATE DATABASE IF NOT EXISTS gas_cylinder_db;
USE gas_cylinder_db;

-- Admin Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default admin user (password: admin123)
INSERT INTO users (username, password, full_name) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator');

-- Deliveries and Pickups Table
CREATE TABLE IF NOT EXISTS deliveries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date DATE NOT NULL,
    customer_name VARCHAR(100) NOT NULL,
    mobile VARCHAR(15) NOT NULL,
    cylinder_type ENUM('Small', 'Medium', 'Large') NOT NULL,
    quantity INT NOT NULL,
    action_type ENUM('Delivery', 'Pickup') NOT NULL,
    driver_name VARCHAR(100) DEFAULT NULL,
    remarks TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_date (date),
    INDEX idx_customer (customer_name),
    INDEX idx_action (action_type)
);

-- Filling Records Table
CREATE TABLE IF NOT EXISTS fillings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date DATE NOT NULL,
    cylinder_type ENUM('Small', 'Medium', 'Large') NOT NULL,
    quantity_filled INT NOT NULL,
    gas_weight DECIMAL(10,2) DEFAULT NULL,
    operator_name VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_date (date),
    INDEX idx_cylinder_type (cylinder_type)
);

-- Payments Table
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date DATE NOT NULL,
    customer_name VARCHAR(100) NOT NULL,
    mobile VARCHAR(15) DEFAULT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_type ENUM('Cash', 'Credit') NOT NULL,
    payment_status ENUM('Paid', 'Pending') NOT NULL DEFAULT 'Paid',
    remarks TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_date (date),
    INDEX idx_customer (customer_name),
    INDEX idx_status (payment_status)
);

-- Stock Log Table (Auto-calculated)
CREATE TABLE IF NOT EXISTS stock_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cylinder_type ENUM('Small', 'Medium', 'Large') NOT NULL UNIQUE,
    empty_stock INT DEFAULT 0,
    filled_stock INT DEFAULT 0,
    total_stock INT DEFAULT 0,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Initialize stock for all cylinder types
INSERT INTO stock_log (cylinder_type, empty_stock, filled_stock, total_stock) VALUES
('Small', 0, 0, 0),
('Medium', 0, 0, 0),
('Large', 0, 0, 0);

-- Trigger to update stock after delivery insert
DELIMITER //
CREATE TRIGGER after_delivery_insert 
AFTER INSERT ON deliveries
FOR EACH ROW
BEGIN
    IF NEW.action_type = 'Delivery' THEN
        -- Delivery (Send): Bottle leaves shop. Decrease filled stock and total stock.
        UPDATE stock_log 
        SET filled_stock = filled_stock - NEW.quantity,
            total_stock = total_stock - NEW.quantity
        WHERE cylinder_type = NEW.cylinder_type;
    ELSE
        -- Pickup (Receive): Bottle enters shop. Increase empty stock and total stock.
        UPDATE stock_log 
        SET empty_stock = empty_stock + NEW.quantity,
            total_stock = total_stock + NEW.quantity
        WHERE cylinder_type = NEW.cylinder_type;
    END IF;
END//
DELIMITER ;

-- Trigger to update stock after filling insert
DELIMITER //
CREATE TRIGGER after_filling_insert 
AFTER INSERT ON fillings
FOR EACH ROW
BEGIN
    -- Filling: Decrease empty stock, increase filled stock
    UPDATE stock_log 
    SET empty_stock = empty_stock - NEW.quantity_filled,
        filled_stock = filled_stock + NEW.quantity_filled,
        total_stock = filled_stock + empty_stock
    WHERE cylinder_type = NEW.cylinder_type;
END//
DELIMITER ;
