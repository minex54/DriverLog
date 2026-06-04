-- Update existing database to add reception role
-- Run this script in phpMyAdmin to add reception role to your existing users table

USE driver_tracking;

-- First, let's see the current structure
DESCRIBE users;

-- Modify the users table to include reception role
-- This will update the ENUM to include reception
ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'user', 'reception') DEFAULT 'user';

-- Add the reception user if it doesn't exist
INSERT IGNORE INTO users (username, email, password_hash, full_name, role, status) VALUES
('reception', 'reception@allianceinsurance.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Reception Staff', 'reception', 'active');

-- Verify the changes
SELECT 'Reception role has been added successfully!' as Status;
SELECT username, full_name, role, status FROM users ORDER BY role;

-- Show the updated table structure
SHOW COLUMNS FROM users LIKE 'role';
