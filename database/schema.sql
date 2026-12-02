-- =====================================================================
-- Esprutingkle Beach Cafe - MySQL / MariaDB Database Schema
-- Location: Villavert - Jimenez, Hamtic, Antique
-- Compatible with XAMPP / Laragon (MySQL 5.7+, MySQL 8+, MariaDB 10.3+)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `esprutingkle_cafe`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `esprutingkle_cafe`;

-- 1. Users Table (Customers + Admin)
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `full_name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(190) NOT NULL UNIQUE,
    `phone` VARCHAR(30) DEFAULT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
    `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
    `verification_code` VARCHAR(10) DEFAULT NULL,
    `verification_expires_at` DATETIME DEFAULT NULL,
    `reset_code` VARCHAR(10) DEFAULT NULL,
    `reset_expires_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_users_role` (`role`),
    INDEX `idx_users_verified` (`is_verified`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Menu Categories (Mapped to ESPRUTINGKLE_MENU photos)
CREATE TABLE IF NOT EXISTS `menu_categories` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `slug` VARCHAR(80) NOT NULL UNIQUE,
    `name` VARCHAR(100) NOT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `group_type` ENUM('food', 'drinks', 'desserts') NOT NULL DEFAULT 'food',
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Menu Items
CREATE TABLE IF NOT EXISTS `menu_items` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `category_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `description` VARCHAR(300) DEFAULT NULL,
    `price` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `serving_size` VARCHAR(60) DEFAULT 'Solo',
    `image_path` VARCHAR(255) DEFAULT NULL,
    `is_bestseller` TINYINT(1) NOT NULL DEFAULT 0,
    `is_available` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_menu_items_category`
        FOREIGN KEY (`category_id`) REFERENCES `menu_categories`(`id`)
        ON DELETE CASCADE,
    INDEX `idx_menu_category` (`category_id`),
    INDEX `idx_menu_available` (`is_available`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Cafe Zones / Bookable Spaces (Used for Reservations & Virtual Walkthrough)
CREATE TABLE IF NOT EXISTS `cafe_zones` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(40) NOT NULL UNIQUE,
    `name` VARCHAR(120) NOT NULL,
    `tagline` VARCHAR(180) DEFAULT NULL,
    `description` TEXT NOT NULL,
    `capacity_min` INT NOT NULL DEFAULT 1,
    `capacity_max` INT NOT NULL DEFAULT 6,
    `total_units` INT NOT NULL DEFAULT 4,
    `consumable_fee` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `amenities` VARCHAR(255) DEFAULT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Virtual Walkthrough Stops
CREATE TABLE IF NOT EXISTS `walkthrough_stops` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `step_number` INT NOT NULL,
    `title` VARCHAR(140) NOT NULL,
    `subtitle` VARCHAR(200) DEFAULT NULL,
    `story` TEXT NOT NULL,
    `vibe_tag` VARCHAR(60) DEFAULT NULL,
    `best_time` VARCHAR(80) DEFAULT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `secondary_image` VARCHAR(255) DEFAULT NULL,
    `zone_id` INT UNSIGNED DEFAULT NULL,
    `hotspots_json` TEXT DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT `fk_walkthrough_zone`
        FOREIGN KEY (`zone_id`) REFERENCES `cafe_zones`(`id`)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Reservations Table
CREATE TABLE IF NOT EXISTS `reservations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `reference_code` VARCHAR(30) NOT NULL UNIQUE,
    `user_id` INT UNSIGNED NOT NULL,
    `zone_id` INT UNSIGNED NOT NULL,
    `reservation_date` DATE NOT NULL,
    `time_slot` VARCHAR(40) NOT NULL,
    `guests_count` INT NOT NULL DEFAULT 2,
    `occasion` VARCHAR(80) DEFAULT 'Casual Dining',
    `contact_phone` VARCHAR(30) NOT NULL,
    `special_requests` TEXT DEFAULT NULL,
    `preorder_total` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `status` ENUM('pending', 'confirmed', 'checked_in', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    `admin_notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_reservations_user`
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
        ON DELETE CASCADE,
    CONSTRAINT `fk_reservations_zone`
        FOREIGN KEY (`zone_id`) REFERENCES `cafe_zones`(`id`)
        ON DELETE RESTRICT,
    INDEX `idx_res_date_slot` (`reservation_date`, `time_slot`),
    INDEX `idx_res_status` (`status`),
    INDEX `idx_res_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Reservation Pre-ordered Menu Items
CREATE TABLE IF NOT EXISTS `reservation_items` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `reservation_id` INT UNSIGNED NOT NULL,
    `menu_item_id` INT UNSIGNED NOT NULL,
    `item_name` VARCHAR(150) NOT NULL,
    `unit_price` DECIMAL(10, 2) NOT NULL,
    `quantity` INT NOT NULL DEFAULT 1,
    `subtotal` DECIMAL(10, 2) NOT NULL,
    CONSTRAINT `fk_res_items_reservation`
        FOREIGN KEY (`reservation_id`) REFERENCES `reservations`(`id`)
        ON DELETE CASCADE,
    CONSTRAINT `fk_res_items_menu`
        FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items`(`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Email Logs (Stores sent Gmail OTPs & notifications + enables instant local testing)
CREATE TABLE IF NOT EXISTS `email_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `recipient_email` VARCHAR(190) NOT NULL,
    `subject` VARCHAR(200) NOT NULL,
    `body_text` TEXT NOT NULL,
    `otp_code` VARCHAR(10) DEFAULT NULL,
    `delivery_mode` ENUM('smtp', 'local_preview') NOT NULL DEFAULT 'local_preview',
    `status` ENUM('sent', 'failed', 'logged') NOT NULL DEFAULT 'logged',
    `error_message` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_email_recipient` (`recipient_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. In-App Notifications (Admin & Customer Bell Alerts)
CREATE TABLE IF NOT EXISTS `notifications` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED DEFAULT NULL,
    `target_role` ENUM('admin', 'customer') NOT NULL DEFAULT 'customer',
    `title` VARCHAR(160) NOT NULL,
    `message` VARCHAR(360) NOT NULL,
    `type` ENUM('booking', 'status', 'cancel', 'system') NOT NULL DEFAULT 'booking',
    `reference_code` VARCHAR(40) DEFAULT NULL,
    `link_url` VARCHAR(160) DEFAULT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_notif_role_read` (`target_role`, `is_read`),
    INDEX `idx_notif_user_read` (`user_id`, `is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
