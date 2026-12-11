-- Smart Rental Item Management System - Database Schema (MySQL)

CREATE DATABASE IF NOT EXISTS project_dbms;
USE project_dbms;

SET FOREIGN_KEY_CHECKS = 0;

DROP VIEW  IF EXISTS overdue_rentals;
DROP VIEW  IF EXISTS rental_summary;
DROP TABLE IF EXISTS rentals;
DROP TABLE IF EXISTS items;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- Users: customers and admins in one table, separated by role
CREATE TABLE users (
    user_id   INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email     VARCHAR(120) NOT NULL UNIQUE,
    phone     VARCHAR(25),
    role      VARCHAR(50) NOT NULL DEFAULT 'customer'
              CHECK (role IN ('customer', 'admin'))
);

-- Items: category, daily rent, stock and availability
CREATE TABLE items (
    item_id      INT AUTO_INCREMENT PRIMARY KEY,
    item_name    VARCHAR(120) NOT NULL,
    category     VARCHAR(80)  NOT NULL,
    daily_rent   DECIMAL(10,2) NOT NULL CHECK (daily_rent > 0),
    stock        INT NOT NULL DEFAULT 0 CHECK (stock >= 0),
    availability VARCHAR(20) NOT NULL DEFAULT 'Available'
                 CHECK (availability IN ('Available', 'Unavailable'))
);

-- Rentals: joining table between users and items
CREATE TABLE rentals (
    rental_id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id            INT NOT NULL,
    item_id            INT NOT NULL,
    quantity           INT NOT NULL DEFAULT 1 CHECK (quantity > 0),
    rental_date        DATE NOT NULL,
    return_date        DATE NOT NULL,
    actual_return_date DATE DEFAULT NULL,
    status             VARCHAR(20) NOT NULL DEFAULT 'Pending'
                       CHECK (status IN ('Pending', 'Active', 'Returned', 'Cancelled')),
    total_amount       DECIMAL(10,2) NOT NULL DEFAULT 0,
    fine_amount        DECIMAL(10,2) NOT NULL DEFAULT 0,
    payment_method     VARCHAR(20) DEFAULT NULL
                       CHECK (payment_method IS NULL OR payment_method IN ('bKash', 'Nagad')),
    transaction_id     VARCHAR(100) DEFAULT NULL,
    payment_status     VARCHAR(20) NOT NULL DEFAULT 'Unpaid'
                       CHECK (payment_status IN ('Unpaid', 'Pending', 'Paid')),
    verified_by        INT DEFAULT NULL,
    CHECK (return_date >= rental_date),
    CHECK (payment_status <> 'Paid' OR verified_by IS NOT NULL),
    FOREIGN KEY (user_id)     REFERENCES users(user_id),
    FOREIGN KEY (item_id)     REFERENCES items(item_id),
    FOREIGN KEY (verified_by) REFERENCES users(user_id)
);

-- View 1: full rental details (rental + customer + item)
CREATE VIEW rental_summary AS
SELECT
    rentals.rental_id,
    users.full_name AS customer,
    items.item_name,
    items.category,
    rentals.quantity,
    rentals.rental_date,
    rentals.return_date,
    rentals.actual_return_date,
    rentals.total_amount,
    rentals.fine_amount,
    rentals.status,
    rentals.payment_status
FROM rentals
JOIN users ON users.user_id = rentals.user_id
JOIN items ON items.item_id = rentals.item_id;

-- View 2: active rentals past their return date (fine = late days x daily rent x quantity x 50%)
CREATE VIEW overdue_rentals AS
SELECT
    rentals.rental_id,
    users.full_name AS customer,
    users.phone,
    items.item_name,
    rentals.quantity,
    rentals.return_date,
    DATEDIFF(CURDATE(), rentals.return_date) AS days_late,
    DATEDIFF(CURDATE(), rentals.return_date) * items.daily_rent * rentals.quantity * 0.5 AS fine_so_far
FROM rentals
JOIN users ON users.user_id = rentals.user_id
JOIN items ON items.item_id = rentals.item_id
WHERE rentals.status = 'Active' AND rentals.return_date < CURDATE();
