-- Fix for login issue: Create admin user with simple password hash
-- Run this SQL in phpMyAdmin after importing database_schema.sql

-- First, delete existing admin user if any
DELETE FROM users WHERE username = 'admin';

-- Insert admin user with password: admin123
-- Using PHP password_hash() equivalent
INSERT INTO users (username, password, full_name) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator');

-- Verify the user was created
SELECT id, username, full_name FROM users;
