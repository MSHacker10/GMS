<?php
// Create Admin User - Run this file once to create admin user
// Access: http://localhost/gas-cylinder/create_admin.php

require_once 'config/database.php';

$conn = getDBConnection();

if (!$conn) {
    die("Database connection failed!");
}

// Admin credentials
$username = 'admin';
$password = 'admin123';
$full_name = 'System Administrator';

// Hash password
$hashed_password = password_hash($password, PASSWORD_BCRYPT);

// Delete existing admin if any
$conn->query("DELETE FROM users WHERE username = 'admin'");

// Insert new admin
$stmt = $conn->prepare("INSERT INTO users (username, password, full_name) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $username, $hashed_password, $full_name);

if ($stmt->execute()) {
    echo "<h2 style='color: green;'>✅ Admin user created successfully!</h2>";
    echo "<p><strong>Username:</strong> admin</p>";
    echo "<p><strong>Password:</strong> admin123</p>";
    echo "<hr>";
    echo "<p><a href='index.html' style='background: #2563eb; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login Page</a></p>";
    echo "<hr>";
    echo "<p style='color: red;'><strong>IMPORTANT:</strong> Delete this file (create_admin.php) after creating admin user for security!</p>";
} else {
    echo "<h2 style='color: red;'>❌ Error creating admin user</h2>";
    echo "<p>Error: " . $stmt->error . "</p>";
    echo "<p>Make sure database 'gas_cylinder_db' exists and tables are created.</p>";
}

$stmt->close();
$conn->close();
?>
