-- Create Database
CREATE DATABASE IF NOT EXISTS restaurant_db;
USE restaurant_db;

-- 1. Admin Table
CREATE TABLE admin (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert Default Admin
INSERT INTO admin (name, email, password) 
VALUES ('Administrator', 'admin@restaurant.com', MD5('admin123'));

-- 2. Customers Table
CREATE TABLE customers (
    customer_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(15) NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Tables Table
CREATE TABLE tables (
    table_id INT AUTO_INCREMENT PRIMARY KEY,
    table_number INT UNIQUE NOT NULL,
    capacity INT NOT NULL,
    status ENUM('Available', 'Reserved') DEFAULT 'Available'
);

-- Insert Sample Tables
INSERT INTO tables (table_number, capacity, status) VALUES
(1, 2, 'Available'),
(2, 4, 'Available'),
(3, 4, 'Available'),
(4, 6, 'Available'),
(5, 8, 'Available');

-- 4. Reservations Table
CREATE TABLE reservations (
    reservation_id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    table_id INT NOT NULL,
    reservation_date DATE NOT NULL,
    reservation_time TIME NOT NULL,
    guests INT NOT NULL,
    status ENUM('Pending', 'Confirmed', 'Cancelled') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id) ON DELETE CASCADE,
    CONSTRAINT fk_table FOREIGN KEY (table_id) REFERENCES tables(table_id) ON DELETE CASCADE
);

-- Insert Sample Reservations
INSERT INTO reservations (customer_id, table_id, reservation_date, reservation_time, guests, status)
VALUES
(1, 2, '2025-08-28', '19:30:00', 4, 'Confirmed');

-- 5. Add Indexes for Better Performance
CREATE INDEX idx_reservation_date ON reservations (reservation_date);
CREATE INDEX idx_reservation_status ON reservations (status);
