-- Driver Tracking System Database Setup
-- Run this script in phpMyAdmin or MySQL command line

CREATE DATABASE IF NOT EXISTS driver_tracking;
USE driver_tracking;

-- Drivers table
CREATE TABLE drivers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    license_number VARCHAR(50),
    status ENUM('available', 'out') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Trips table
CREATE TABLE trips (
    id INT AUTO_INCREMENT PRIMARY KEY,
    driver_id INT NOT NULL,
    destination VARCHAR(255) NOT NULL,
    time_out DATETIME NOT NULL,
    time_in DATETIME NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE CASCADE
);

-- Insert sample drivers based on the logbook
INSERT INTO drivers (name, phone, license_number) VALUES
('Mazwi', '+27123456789', 'DL001'),
('Kapita', '+27123456790', 'DL002'),
('Mazwi Bishop', '+27123456791', 'DL003');

-- Insert some sample trip data
INSERT INTO trips (driver_id, destination, time_out, time_in) VALUES
(1, 'Ballantine', '2023-10-26 09:40:00', '2023-10-26 14:00:00'),
(2, 'ADC Auctions, Satio, Eaton', '2023-10-26 10:59:00', '2023-10-26 14:46:00'),
(1, 'SA2', '2023-10-26 14:30:00', '2023-10-26 14:37:00'),
(3, 'Box Marche', '2023-10-27 08:53:00', '2023-10-27 09:05:00'),
(2, 'Eaton, Highlands Police', '2023-10-27 10:24:00', '2023-10-27 10:56:00');

-- Users table for authentication
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    status ENUM('active', 'inactive') DEFAULT 'active',
    last_login DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- User sessions table
CREATE TABLE user_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_token VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_session_token (session_token),
    INDEX idx_expires_at (expires_at)
);

-- Activity log table
CREATE TABLE activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Insert default admin user (password: admin123)
INSERT INTO users (username, email, password_hash, full_name, role) VALUES
('admin', 'admin@allianceinsurance.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin'),
('user1', 'user1@allianceinsurance.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Fleet Manager', 'user');

-- Create view for current driver status
CREATE VIEW current_driver_status AS
SELECT 
    d.id,
    d.name,
    d.status,
    t.destination,
    t.time_out,
    t.id as trip_id
FROM drivers d
LEFT JOIN trips t ON d.id = t.driver_id AND t.time_in IS NULL
ORDER BY d.name;
