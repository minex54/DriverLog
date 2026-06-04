-- Add reception role to existing database
-- Run this if you already have the authentication system and want to add reception role

USE driver_tracking;

-- Modify the users table to include reception role
ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'user', 'reception') DEFAULT 'user';

-- Add reception user if it doesn't exist
INSERT IGNORE INTO users (username, email, password_hash, full_name, role) VALUES
('reception', 'reception@allianceinsurance.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Reception Staff', 'reception');

-- Display success message
SELECT 'Reception role added successfully! You can now login with: reception / admin123' as Status;
