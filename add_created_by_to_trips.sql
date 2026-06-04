-- Run this script in phpMyAdmin or MySQL command line to apply the new feature
USE driver_tracking;

-- Add created_by column to trips table
ALTER TABLE trips ADD COLUMN created_by INT NULL;
ALTER TABLE trips ADD FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL;
