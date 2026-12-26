-- College Canteen Ordering & Management System Schema
-- Database: canteen_db
DROP DATABASE IF EXISTS `canteen_db`;
CREATE DATABASE `canteen_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `canteen_db`;
-- 1. Users Table (Consolidated)
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) UNIQUE NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('STUDENT', 'TEACHER', 'ADMIN') NOT NULL,
  `phone` VARCHAR(15) NOT NULL,
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX(`role`),
  INDEX(`status`),
  INDEX(`email`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- 1b. Admins, Teachers, Students profile tables (Clean Table Inheritance)
CREATE TABLE IF NOT EXISTS `students` (
  `student_id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNIQUE NOT NULL,
  `college_id` VARCHAR(50) UNIQUE NOT NULL,
  `department` VARCHAR(100) DEFAULT NULL,
  `wallet_balance` DECIMAL(10, 2) DEFAULT 0.00,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS `teachers` (
  `teacher_id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNIQUE NOT NULL,
  `college_id` VARCHAR(50) UNIQUE NOT NULL,
  `department` VARCHAR(100) DEFAULT NULL,
  `wallet_balance` DECIMAL(10, 2) DEFAULT 0.00,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS `admins` (
  `admin_id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNIQUE NOT NULL,
  `department` VARCHAR(100) DEFAULT NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- 2. Login Attempts Table (Security: Attack prevention)
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `ip_address` VARCHAR(45) NOT NULL,
  `identity` VARCHAR(100) NOT NULL,
  `attempts` INT DEFAULT 1,
  `last_attempt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ip_address`, `identity`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
-- 3. Categories Table
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(50) UNIQUE NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
-- 4. Menu Items Table
CREATE TABLE IF NOT EXISTS `menu_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `category_id` INT,
  `description` TEXT,
  `price` DECIMAL(10, 2) NOT NULL,
  `prep_time` INT NOT NULL,
  -- in minutes
  `calories` INT DEFAULT 0,
  `ingredients` TEXT,
  -- comma-separated readable list
  `allergens` VARCHAR(255) DEFAULT NULL,
  `image_path` VARCHAR(255) DEFAULT 'default_food.jpg',
  `is_veg` TINYINT(1) DEFAULT 1,
  -- 1 = Veg, 0 = Non-veg
  `is_available` TINYINT(1) DEFAULT 1,
  `daily_limit` INT DEFAULT 100,
  `remaining_quantity` INT DEFAULT 100,
  `is_high_protein` TINYINT(1) DEFAULT 0,
  `is_low_cal` TINYINT(1) DEFAULT 0,
  `rating` DECIMAL(3, 2) DEFAULT 5.00,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE
  SET NULL,
    INDEX(`name`),
    INDEX(`is_available`),
    INDEX(`category_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
-- 5. Inventory Table
CREATE TABLE IF NOT EXISTS `inventory` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `item_name` VARCHAR(50) UNIQUE NOT NULL,
  `current_stock` DECIMAL(10, 2) NOT NULL,
  `unit` VARCHAR(10) NOT NULL DEFAULT 'g',
  -- 'g', 'ml', 'pcs'
  `low_stock_limit` DECIMAL(10, 2) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX(`item_name`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
-- 6. Menu Item Ingredients (Mapping Table for Auto-Sold-Out)
CREATE TABLE IF NOT EXISTS `menu_item_ingredients` (
  `menu_item_id` INT,
  `inventory_id` INT,
  `quantity_needed` DECIMAL(10, 2) NOT NULL,
  PRIMARY KEY (`menu_item_id`, `inventory_id`),
  FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`inventory_id`) REFERENCES `inventory`(`id`) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
-- 7. Orders Table
CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `token_number` VARCHAR(10) UNIQUE NOT NULL,
  `pickup_time` DATETIME NOT NULL,
  `status` ENUM(
    'placed',
    'accepted',
    'preparing',
    'ready',
    'collected',
    'cancelled'
  ) DEFAULT 'placed',
  `total_price` DECIMAL(10, 2) NOT NULL,
  `payment_method` ENUM('cash', 'upi', 'card', 'wallet') NOT NULL,
  `payment_status` ENUM('pending', 'completed', 'refunded') DEFAULT 'pending',
  `queue_priority` INT DEFAULT 0,
  `cancellation_reason` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`),
  INDEX(`status`),
  INDEX(`pickup_time`),
  INDEX(`queue_priority`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
-- 8. Order Items Table
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT,
  `menu_item_id` INT,
  `quantity` INT NOT NULL,
  `price` DECIMAL(10, 2) NOT NULL,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items`(`id`) ON DELETE RESTRICT,
  INDEX(`order_id`),
  INDEX(`menu_item_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
-- 9. Coupons Table
CREATE TABLE IF NOT EXISTS `coupons` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(20) UNIQUE NOT NULL,
  `discount_percent` INT NOT NULL,
  `expiry_date` DATE NOT NULL,
  `is_active` TINYINT(1) DEFAULT 1
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
-- 9b. Coupon Usage Table (Security: Prevent duplicate coupon use)
CREATE TABLE IF NOT EXISTS `coupon_usage` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `coupon_id` INT NOT NULL,
  `used_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `user_coupon_unique` (`user_id`, `coupon_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE,
  FOREIGN KEY (`coupon_id`) REFERENCES `coupons`(`id`) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
-- 10. Ratings & Reviews Table
CREATE TABLE IF NOT EXISTS `ratings_reviews` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT,
  `menu_item_id` INT,
  `rating` INT CHECK (
    `rating` >= 1
    AND `rating` <= 5
  ),
  `review` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE,
  FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items`(`id`) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
-- 11. Problems Reported Table
CREATE TABLE IF NOT EXISTS `problems_reported` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT,
  `order_id` INT DEFAULT NULL,
  `title` VARCHAR(100) NOT NULL,
  `description` TEXT NOT NULL,
  `status` ENUM('open', 'resolved') DEFAULT 'open',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE
  SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
-- 12. System Settings Table
CREATE TABLE IF NOT EXISTS `system_settings` (
  `setting_key` VARCHAR(50) PRIMARY KEY,
  `setting_value` VARCHAR(255) NOT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
-- 13. Notifications Table
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NULL,
  -- NULL = Global Broadcast
  `title` VARCHAR(100) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM(
    'broadcast',
    'order_status',
    'stock_alert',
    'emergency'
  ) DEFAULT 'broadcast',
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX(`user_id`),
  INDEX(`is_read`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
-- 14. Audit Logs Table
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NULL,
  `action` VARCHAR(255) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE
  SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
-- 15. Favorites Table
CREATE TABLE IF NOT EXISTS `favorites` (
  `user_id` INT,
  `menu_item_id` INT,
  PRIMARY KEY (`user_id`, `menu_item_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE,
  FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items`(`id`) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
-- ==================================================
-- SEED DATA (FOR DIRECT PHPMYADMIN IMPORTS)
-- ==================================================
-- 1. System Settings
INSERT INTO `system_settings` (`setting_key`, `setting_value`)
VALUES ('teacher_priority_pct', '70'),
  ('max_orders_per_slot', '5'),
  ('pickup_interval_mins', '15'),
  ('kitchen_capacity', '15'),
  ('max_queue_size', '30') ON DUPLICATE KEY
UPDATE `setting_value` =
VALUES(`setting_value`);
-- 2. Categories
INSERT INTO `categories` (`id`, `name`)
VALUES (1, 'Breakfast'),
  (2, 'Lunch'),
  (3, 'Snacks'),
  (4, 'Beverages'),
  (5, 'Dessert') ON DUPLICATE KEY
UPDATE `name` =
VALUES(`name`);
-- 3. Users (Bcrypt hashed password is 'admin123' for all profiles)
-- Admin: ADM001 / admin123
-- Teacher: FAC102 / admin123 (and teacher@college.edu)
-- Student: AIML24015 / admin123 (and student123@college.edu)
INSERT INTO `users` (
    `user_id`,
    `name`,
    `email`,
    `password_hash`,
    `role`,
    `phone`,
    `status`
  )
VALUES (
    1,
    'System Administrator',
    'admin@college.edu',
    '$2y$10$G.Fj9lE/jX0hPzUpxZ/vQucK763rO3/576VpeY1.uX6jYn8.Nf49K',
    'ADMIN',
    '9876543210',
    'active'
  ),
  (
    2,
    'Dr. Amit Sharma',
    'teacher@college.edu',
    '$2y$10$G.Fj9lE/jX0hPzUpxZ/vQucK763rO3/576VpeY1.uX6jYn8.Nf49K',
    'TEACHER',
    '9876543211',
    'active'
  ),
  (
    3,
    'Rahul Gupta',
    'student123@college.edu',
    '$2y$10$G.Fj9lE/jX0hPzUpxZ/vQucK763rO3/576VpeY1.uX6jYn8.Nf49K',
    'STUDENT',
    '9876543221',
    'active'
  ) ON DUPLICATE KEY
UPDATE `email` = VALUES(`email`);

-- Seed sub-tables for profile information
INSERT INTO `admins` (`user_id`, `department`)
VALUES (1, 'IT')
ON DUPLICATE KEY UPDATE `department` = VALUES(`department`);

INSERT INTO `teachers` (`user_id`, `college_id`, `department`, `wallet_balance`)
VALUES (2, 'FAC102', 'Computer Science', 500.00)
ON DUPLICATE KEY UPDATE `college_id` = VALUES(`college_id`);

INSERT INTO `students` (`user_id`, `college_id`, `department`, `wallet_balance`)
VALUES (3, 'AIML24015', 'Artificial Intelligence', 200.00)
ON DUPLICATE KEY UPDATE `college_id` = VALUES(`college_id`);

-- 4. Inventory Ingredients
INSERT INTO `inventory` (
    `id`,
    `item_name`,
    `current_stock`,
    `unit`,
    `low_stock_limit`
  )
VALUES (1, 'Bread', 100.00, 'pcs', 20.00),
  (2, 'Rice', 10000.00, 'g', 2000.00),
  (3, 'Vegetables', 5000.00, 'g', 1000.00),
  (4, 'Oil', 2000.00, 'ml', 500.00),
  (5, 'Cheese', 1500.00, 'g', 300.00),
  (6, 'Milk', 5000.00, 'ml', 1000.00),
  (7, 'Butter', 1000.00, 'g', 200.00) ON DUPLICATE KEY
UPDATE `current_stock` =
VALUES(`current_stock`);
-- 5. Menu Items
INSERT INTO `menu_items` (
    `id`,
    `name`,
    `category_id`,
    `description`,
    `price`,
    `prep_time`,
    `calories`,
    `ingredients`,
    `allergens`,
    `image_path`,
    `is_veg`,
    `is_available`,
    `daily_limit`,
    `remaining_quantity`,
    `is_high_protein`,
    `is_low_cal`,
    `rating`
  )
VALUES (
    1,
    'Paneer Butter Masala',
    2,
    'Rich & creamy paneer cooked in a tomato-butter based gravy.',
    120.00,
    15,
    450,
    'Paneer, Tomato, Butter, Spices',
    'Dairy',
    'paneer.jpg',
    1,
    1,
    40,
    40,
    1,
    0,
    4.80
  ),
  (
    2,
    'Veg Grilled Sandwich',
    3,
    'Crispy grilled sandwich with stuffed green veggies and cheese.',
    45.00,
    8,
    250,
    'Bread, Vegetables, Butter, Cheese',
    'Dairy, Gluten',
    'sandwich.jpg',
    1,
    1,
    50,
    50,
    0,
    1,
    4.50
  ),
  (
    3,
    'Idli Sambhar',
    1,
    'Steamed fluffy rice cakes served with hot lentil vegetable stew.',
    35.00,
    5,
    180,
    'Rice, Lentils, Spices, Vegetables',
    NULL,
    'idli.jpg',
    1,
    1,
    60,
    60,
    0,
    1,
    4.20
  ),
  (
    4,
    'Masala Tea',
    4,
    'Spiced milk tea brewed with cardamom, ginger, and cloves.',
    15.00,
    5,
    90,
    'Milk, Tea Leaves, Ginger, Cardamom',
    'Dairy',
    'tea.jpg',
    1,
    1,
    100,
    100,
    0,
    0,
    4.70
  ) ON DUPLICATE KEY
UPDATE `price` =
VALUES(`price`);
-- 6. Ingredient Recipe Mappings
INSERT INTO `menu_item_ingredients` (
    `menu_item_id`,
    `inventory_id`,
    `quantity_needed`
  )
VALUES (1, 5, 100.00),
  -- Paneer Butter Masala needs Cheese (100g)
  (1, 7, 20.00),
  -- Paneer Butter Masala needs Butter (20g)
  (2, 1, 2.00),
  -- Veg Grilled Sandwich needs Bread (2 slices)
  (2, 3, 50.00),
  -- Veg Grilled Sandwich needs Vegetables (50g)
  (2, 7, 10.00),
  -- Veg Grilled Sandwich needs Butter (10g)
  (2, 5, 15.00),
  -- Veg Grilled Sandwich needs Cheese (15g)
  (3, 2, 50.00),
  -- Idli Sambhar needs Rice (50g)
  (3, 3, 30.00),
  -- Idli Sambhar needs Vegetables (30g)
  (4, 6, 150.00) -- Masala Tea needs Milk (150ml)
  ON DUPLICATE KEY
UPDATE `quantity_needed` =
VALUES(`quantity_needed`);
-- 7. System Broadcasts
INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`)
VALUES (
    1,
    NULL,
    'Welcome to the Canteen!',
    'Students and Teachers can pre-order online, schedule pickup, and track counter queue in real time.',
    'broadcast'
  ),
  (
    2,
    NULL,
    'Special Launch Promo!',
    'Use promo code WELCOME10 at checkout to receive an instant 10% discount on any order.',
    'broadcast'
  );
-- 8. Promo Coupons
INSERT INTO `coupons` (
    `id`,
    `code`,
    `discount_percent`,
    `expiry_date`,
    `is_active`
  )
VALUES (1, 'WELCOME10', 10, '2027-12-31', 1) ON DUPLICATE KEY
UPDATE `discount_percent` =
VALUES(`discount_percent`);