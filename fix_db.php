<?php
/**
 * ONE-CLICK DATABASE SETUP & REPAIR SCRIPT
 * This script will:
 * 1. Connect to MySQL
 * 2. Create the database if it doesn't exist
 * 3. Create all required tables
 * 4. Create/Reset the admin user (admin / admin123)
 * 5. Initialize stock levels
 */

// 1. Connection settings (Update if needed)
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'gas_cylinder_db';

echo "<html><body style='font-family: sans-serif; padding: 20px; line-height: 1.6;'>";
echo "<h1 style='color: #2563eb;'>🛠️ System Diagnosis & Fix</h1>";

// 2. Connect to MySQL (without DB first)
$mysqli = new mysqli($db_host, $db_user, $db_pass);

if ($mysqli->connect_error) {
    echo "<div style='background: #fee2e2; border-left: 5px solid #ef4444; padding: 15px; margin-bottom: 20px;'>";
    echo "<h3 style='color: #991b1b; margin-top: 0;'>❌ MySQL Connection Failed</h3>";
    echo "Error: " . $mysqli->connect_error . "<br>";
    echo "<strong>Check if XAMPP MySQL is running!</strong>";
    echo "</div>";
    exit;
} else {
    echo "<p style='color: green;'>✅ Connected to MySQL server.</p>";
}

// 3. Create Database
if (!$mysqli->query("CREATE DATABASE IF NOT EXISTS $db_name")) {
    echo "<p style='color: red;'>❌ Error creating database: " . $mysqli->error . "</p>";
} else {
    echo "<p style='color: green;'>✅ Database '$db_name' ready.</p>";
}

$mysqli->select_db($db_name);

// 4. Create Tables
$tables = [
    "users" => "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(100) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "deliveries" => "CREATE TABLE IF NOT EXISTS deliveries (
        id INT AUTO_INCREMENT PRIMARY KEY,
        date DATE NOT NULL,
        customer_name VARCHAR(100) NOT NULL,
        mobile VARCHAR(15) NOT NULL,
        cylinder_type ENUM('Small', 'Medium', 'Large') NOT NULL,
        quantity INT NOT NULL,
        action_type ENUM('Delivery', 'Pickup') NOT NULL,
        driver_name VARCHAR(100) DEFAULT NULL,
        remarks TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "fillings" => "CREATE TABLE IF NOT EXISTS fillings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        date DATE NOT NULL,
        cylinder_type ENUM('Small', 'Medium', 'Large') NOT NULL,
        quantity_filled INT NOT NULL,
        gas_weight DECIMAL(10,2) DEFAULT NULL,
        operator_name VARCHAR(100) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "payments" => "CREATE TABLE IF NOT EXISTS payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        date DATE NOT NULL,
        customer_name VARCHAR(100) NOT NULL,
        mobile VARCHAR(15) DEFAULT NULL,
        amount DECIMAL(10,2) NOT NULL,
        payment_type ENUM('Cash', 'Credit') NOT NULL,
        payment_status ENUM('Paid', 'Pending') NOT NULL DEFAULT 'Paid',
        remarks TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )",
    "stock_log" => "CREATE TABLE IF NOT EXISTS stock_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        cylinder_type ENUM('Small', 'Medium', 'Large') NOT NULL UNIQUE,
        empty_stock INT DEFAULT 0,
        filled_stock INT DEFAULT 0,
        total_stock INT DEFAULT 0,
        last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )"
];

foreach ($tables as $name => $sql) {
    if ($mysqli->query($sql)) {
        echo "<p style='color: green;'>✅ Table '$name' ready.</p>";
    } else {
        echo "<p style='color: red;'>❌ Error creating table '$name': " . $mysqli->error . "</p>";
    }
}

// 5. Create Triggers (Drop if exist first to ensure they are updated)
$mysqli->query("DROP TRIGGER IF EXISTS after_delivery_insert");
$mysqli->query("
    CREATE TRIGGER after_delivery_insert 
    AFTER INSERT ON deliveries
    FOR EACH ROW
    BEGIN
        IF NEW.action_type = 'Delivery' THEN
            UPDATE stock_log 
            SET filled_stock = filled_stock - NEW.quantity,
                empty_stock = empty_stock + NEW.quantity,
                total_stock = filled_stock + empty_stock
            WHERE cylinder_type = NEW.cylinder_type;
        ELSE
            UPDATE stock_log 
            SET empty_stock = empty_stock + NEW.quantity,
                total_stock = filled_stock + empty_stock
            WHERE cylinder_type = NEW.cylinder_type;
        END IF;
    END
");

$mysqli->query("DROP TRIGGER IF EXISTS after_filling_insert");
$mysqli->query("
    CREATE TRIGGER after_filling_insert 
    AFTER INSERT ON fillings
    FOR EACH ROW
    BEGIN
        UPDATE stock_log 
        SET empty_stock = empty_stock - NEW.quantity_filled,
            filled_stock = filled_stock + NEW.quantity_filled,
            total_stock = filled_stock + empty_stock
        WHERE cylinder_type = NEW.cylinder_type;
    END
");

echo "<p style='color: green;'>✅ Database triggers ready.</p>";

// 6. Initialize Stock
$mysqli->query("INSERT IGNORE INTO stock_log (cylinder_type, empty_stock, filled_stock, total_stock) VALUES 
('Small', 0, 0, 0),
('Medium', 0, 0, 0),
('Large', 0, 0, 0)");
echo "<p style='color: green;'>✅ Stock initialization ready.</p>";

// 7. Reset Admin Password
$admin_user = 'admin';
$admin_pass = 'admin123';
$hashed_pass = password_hash($admin_pass, PASSWORD_BCRYPT);

$mysqli->query("DELETE FROM users WHERE username = '$admin_user'");
$stmt = $mysqli->prepare("INSERT INTO users (username, password, full_name) VALUES (?, ?, ?)");
$full_name = "System Administrator";
$stmt->bind_param("sss", $admin_user, $hashed_pass, $full_name);

if ($stmt->execute()) {
    echo "<div style='background: #dcfce7; border-left: 5px solid #10b981; padding: 15px; margin-top: 20px;'>";
    echo "<h3 style='color: #166534; margin-top: 0;'>🎉 Setup Complete!</h3>";
    echo "Admin user has been reset successfully.<br>";
    echo "<strong>Username:</strong> admin<br>";
    echo "<strong>Password:</strong> admin123<br>";
    echo "</div>";
} else {
    echo "<p style='color: red;'>❌ Error resetting admin: " . $stmt->error . "</p>";
}

echo "<div style='margin-top: 30px;'>";
echo "<a href='index.html' style='background: #2563eb; color: white; padding: 12px 25px; text-decoration: none; border-radius: 8px; font-weight: bold;'>Go to Login Page</a>";
echo "</div>";

echo "</body></html>";
$mysqli->close();
?>
