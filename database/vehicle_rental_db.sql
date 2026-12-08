-- Import once using phpMyAdmin. No database tables are dropped.
CREATE DATABASE IF NOT EXISTS vehicle_rental_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vehicle_rental_db;
CREATE TABLE IF NOT EXISTS users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 full_name VARCHAR(80) NOT NULL,
 email VARCHAR(254) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS categories (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS vehicles (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 category_id INT UNSIGNED NOT NULL,
 name VARCHAR(100) NOT NULL,
 registration_no VARCHAR(30) NOT NULL UNIQUE,
 daily_rate DECIMAL(9,2) NOT NULL,
 seats SMALLINT UNSIGNED NOT NULL,
 description VARCHAR(500) NOT NULL DEFAULT '',
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 CONSTRAINT fk_vehicle_category FOREIGN KEY(category_id) REFERENCES categories(id) ON DELETE RESTRICT,
 CHECK(daily_rate > 0), CHECK(seats BETWEEN 1 AND 60)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS bookings (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 vehicle_id INT UNSIGNED NOT NULL,
 start_date DATE NOT NULL,
 end_date DATE NOT NULL,
 daily_rate_snapshot DECIMAL(9,2) NOT NULL,
 total_cost DECIMAL(12,2) NOT NULL,
 status ENUM('pending','confirmed','cancelled','completed') NOT NULL DEFAULT 'pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_booking_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE RESTRICT,
 CONSTRAINT fk_booking_vehicle FOREIGN KEY(vehicle_id) REFERENCES vehicles(id) ON DELETE RESTRICT,
 INDEX idx_booking_overlap(vehicle_id,status,start_date,end_date),
 CHECK(end_date > start_date), CHECK(total_cost > 0)
) ENGINE=InnoDB;
INSERT IGNORE INTO categories(id,name) VALUES (1,'Sedan'),(2,'SUV'),(3,'Van'),(4,'Hatchback');
INSERT IGNORE INTO users(full_name,email,password_hash,role) VALUES
('Demo Administrator','admin@example.test','$2y$12$ccns8qz9ZF9A2niu1lOdMezPk/vmFtQbiO2JkaHxkcjagH4fi9QMO','admin'),
('Demo Customer','customer@example.test','$2y$12$nIPR0NnkRjcRLZvWvDpVHe2GXM16Ct6PO9LrIs2ibiPGN3NZjlEiS','customer');
INSERT IGNORE INTO vehicles(category_id,name,registration_no,daily_rate,seats,description) VALUES
(1,'Toyota Corolla','DEMO-101',3000,5,'Comfortable city sedan'),
(2,'Honda Vezel','DEMO-102',4500,5,'Compact SUV for longer trips'),
(3,'Toyota Hiace','DEMO-103',6000,12,'Spacious passenger van'),
(4,'Suzuki Swift','DEMO-104',2500,5,'Compact and economical');
