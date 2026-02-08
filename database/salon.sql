-- Salon Management System Database
-- Run this file in phpMyAdmin or MySQL

CREATE DATABASE IF NOT EXISTS salon_system;
USE salon_system;

-- Users table
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'staff') NOT NULL DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Services table
DROP TABLE IF EXISTS services;
CREATE TABLE services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    duration INT NOT NULL COMMENT 'Duration in minutes',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Chairs table
DROP TABLE IF EXISTS chairs;
CREATE TABLE chairs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    chair_number INT NOT NULL UNIQUE,
    status ENUM('free', 'busy') DEFAULT 'free',
    current_booking_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bookings table
DROP TABLE IF EXISTS bookings;
CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_no VARCHAR(10) NOT NULL,
    customer_name VARCHAR(100) NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    service_id INT NOT NULL,
    service_name VARCHAR(100) NOT NULL,
    service_price DECIMAL(10,2) NOT NULL,
    service_duration INT NOT NULL,
    chair_id INT DEFAULT NULL,
    status ENUM('waiting', 'serving', 'done', 'cancelled') DEFAULT 'waiting',
    estimated_time DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    started_at DATETIME DEFAULT NULL,
    completed_at DATETIME DEFAULT NULL,
    FOREIGN KEY (service_id) REFERENCES services(id),
    FOREIGN KEY (chair_id) REFERENCES chairs(id)
);

-- Settings table
DROP TABLE IF EXISTS settings;
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    salon_name VARCHAR(100) DEFAULT 'Smart Salon',
    ticket_counter INT DEFAULT 0,
    opening_time TIME DEFAULT '09:00:00',
    closing_time TIME DEFAULT '21:00:00'
);

-- Insert default admin user (password: admin123)
INSERT INTO users (username, password, name, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin'),
('staff', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Staff Member', 'staff');

-- Insert default services
INSERT INTO services (name, price, duration) VALUES 
('Haircut', 25.00, 15),
('Beard Trim', 15.00, 10),
('Hair + Beard', 35.00, 25),
('Facial', 40.00, 30),
('Hair Color', 60.00, 45),
('Kids Haircut', 18.00, 15);

-- Insert default chairs
INSERT INTO chairs (chair_number, status) VALUES 
(1, 'free'),
(2, 'free'),
(3, 'free');

-- Insert default settings
INSERT INTO settings (salon_name, ticket_counter) VALUES ('Smart Salon', 0);
