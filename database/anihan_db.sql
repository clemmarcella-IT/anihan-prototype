-- ============================================================================
-- A.N.I.H.A.N. Database Schema (Normalized to Third Normal Form - 3NF)
-- Agricultural Network for Innovative Harvest Allocation & Navigation
-- Target RDBMS: MySQL 8.0+ / MariaDB 10.4+ (XAMPP)
--
-- Normalization Summary:
--   1NF: Atomic columns, no repeating groups or comma-separated multi-values.
--   2NF: All non-key columns depend on the entire primary key.
--   3NF: Zero transitive dependencies:
--        - Geographic hierarchy split into provinces -> municipalities -> barangays
--        - Roles separated into roles lookup table
--        - Role-specific user attributes split into farmer_profiles,
--          supplier_profiles, and worker_profiles
--        - Product taxonomy separated into product_categories
--        - Barangay-level commodity pricing managed in barangay_product_prices
--        - Order financial values snapshot unit price/weight at order time
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `anihan_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `anihan_db`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `lgu_interventions`;
DROP TABLE IF EXISTS `order_ratings`;
DROP TABLE IF EXISTS `order_messages`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `product_listings`;
DROP TABLE IF EXISTS `barangay_product_prices`;
DROP TABLE IF EXISTS `product_categories`;
DROP TABLE IF EXISTS `worker_profiles`;
DROP TABLE IF EXISTS `supplier_profiles`;
DROP TABLE IF EXISTS `farmer_profiles`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `roles`;
DROP TABLE IF EXISTS `barangays`;
DROP TABLE IF EXISTS `municipalities`;
DROP TABLE IF EXISTS `provinces`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Geographic Hierarchy (3NF)
-- ----------------------------------------------------------------------------
CREATE TABLE `provinces` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_provinces_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `municipalities` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `province_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_municipality_prov` (`province_id`, `name`),
  CONSTRAINT `fk_municipalities_province`
    FOREIGN KEY (`province_id`) REFERENCES `provinces` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `barangays` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `municipality_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_barangay_muni` (`municipality_id`, `name`),
  CONSTRAINT `fk_barangays_municipality`
    FOREIGN KEY (`municipality_id`) REFERENCES `municipalities` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Roles & Users (3NF)
-- ----------------------------------------------------------------------------
CREATE TABLE `roles` (
  `id` TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(30) NOT NULL,
  `display_name` VARCHAR(60) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_code` VARCHAR(20) NOT NULL,
  `role_id` TINYINT UNSIGNED NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `mobile_number` VARCHAR(30) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `pass_code` VARCHAR(12) NULL,
  `avatar_url` TEXT NULL,
  `barangay_id` INT UNSIGNED NOT NULL,
  `purok_street` VARCHAR(180) NULL,
  `status` ENUM('active', 'pending_approval', 'suspended', 'disapproved') NOT NULL DEFAULT 'active',
  `deleted_at` DATETIME NULL DEFAULT NULL,
  `is_low_tech` TINYINT(1) NOT NULL DEFAULT 0,
  `registered_by_user_id` INT UNSIGNED NULL,
  `notes` VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_code` (`user_code`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role_status` (`role_id`, `status`),
  KEY `idx_users_deleted_at` (`deleted_at`),
  KEY `idx_users_barangay` (`barangay_id`),
  CONSTRAINT `fk_users_role`
    FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_users_barangay`
    FOREIGN KEY (`barangay_id`) REFERENCES `barangays` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_users_registered_by`
    FOREIGN KEY (`registered_by_user_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Role-specific subtype tables (3NF - avoids nullable role columns on users)
CREATE TABLE `farmer_profiles` (
  `user_id` INT UNSIGNED NOT NULL,
  `farm_name` VARCHAR(150) NOT NULL,
  `rsbsa_number` VARCHAR(60) NULL,
  `pickup_landmarks` VARCHAR(255) NULL,
  `rating_avg` DECIMAL(3,2) NOT NULL DEFAULT 0.00,
  `rating_count` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`user_id`),
  CONSTRAINT `fk_farmer_profile_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `supplier_profiles` (
  `user_id` INT UNSIGNED NOT NULL,
  `business_name` VARCHAR(150) NOT NULL,
  `stall_address` VARCHAR(255) NULL,
  PRIMARY KEY (`user_id`),
  CONSTRAINT `fk_supplier_profile_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `worker_profiles` (
  `user_id` INT UNSIGNED NOT NULL,
  `office_name` VARCHAR(180) NOT NULL,
  `assigned_municipality_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`user_id`),
  CONSTRAINT `fk_worker_profile_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_worker_profile_muni`
    FOREIGN KEY (`assigned_municipality_id`) REFERENCES `municipalities` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Product Categories & Agri-Worker Barangay Pricing (3NF)
-- ----------------------------------------------------------------------------
CREATE TABLE `product_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_type` ENUM('crop', 'livestock', 'eggs') NOT NULL,
  `name` VARCHAR(80) NOT NULL,
  `default_pricing_method` ENUM('per_kg', 'per_sack', 'per_kg_liveweight', 'per_egg') NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_category_type_name` (`product_type`, `name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `barangay_product_prices` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `barangay_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `product_name` VARCHAR(150) NOT NULL,
  `english_name` VARCHAR(150) NULL,
  `pricing_method` ENUM('per_kg', 'per_sack', 'per_kg_liveweight', 'per_egg') NOT NULL,
  `unit_label` VARCHAR(40) NOT NULL,
  `unit_price` DECIMAL(12,2) NOT NULL,
  `default_weight_kg` DECIMAL(10,2) NULL COMMENT 'Required for livestock reference weight in kg; NULL for crops/eggs',
  `set_by_worker_id` INT UNSIGNED NOT NULL,
  `effective_date` DATE NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_brgy_product_method` (`barangay_id`, `product_name`, `pricing_method`),
  KEY `idx_bpp_barangay` (`barangay_id`, `is_active`),
  CONSTRAINT `fk_bpp_barangay`
    FOREIGN KEY (`barangay_id`) REFERENCES `barangays` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_bpp_category`
    FOREIGN KEY (`category_id`) REFERENCES `product_categories` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_bpp_worker`
    FOREIGN KEY (`set_by_worker_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Product Listings (With Selling Period & Min/Max Order Limits)
-- ----------------------------------------------------------------------------
CREATE TABLE `product_listings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `farmer_id` INT UNSIGNED NOT NULL,
  `barangay_price_id` INT UNSIGNED NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `barangay_id` INT UNSIGNED NOT NULL,
  `product_name` VARCHAR(150) NOT NULL,
  `english_name` VARCHAR(150) NULL,
  `pricing_method` ENUM('per_kg', 'per_sack', 'per_kg_liveweight', 'per_egg') NOT NULL,
  `unit_label` VARCHAR(40) NOT NULL,
  `unit_price` DECIMAL(12,2) NOT NULL COMMENT 'Listing price per kg/sack/tray, or per kg liveweight for livestock',
  `livestock_weight_kg` DECIMAL(10,2) NULL COMMENT 'Livestock weight in kg entered by Agri-Worker; NULL for crops & eggs',
  `total_qty` INT UNSIGNED NOT NULL,
  `available_qty` INT UNSIGNED NOT NULL,
  `min_order_qty` INT UNSIGNED NOT NULL DEFAULT 1,
  `max_order_qty` INT UNSIGNED NOT NULL,
  `selling_start_date` DATE NOT NULL,
  `selling_end_date` DATE NOT NULL,
  `pickup_address` VARCHAR(255) NOT NULL,
  `photo_url` VARCHAR(500) NULL,
  `tag_label` VARCHAR(60) NULL,
  `details` TEXT NULL,
  `rating_avg` DECIMAL(3,2) NOT NULL DEFAULT 0.00,
  `rating_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('active', 'closed', 'inactive') NOT NULL DEFAULT 'active',
  `closed_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_listings_active_period` (`status`, `selling_start_date`, `selling_end_date`),
  KEY `idx_listings_farmer` (`farmer_id`),
  KEY `idx_listings_barangay` (`barangay_id`),
  CONSTRAINT `fk_listings_farmer`
    FOREIGN KEY (`farmer_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_listings_brgy_price`
    FOREIGN KEY (`barangay_price_id`) REFERENCES `barangay_product_prices` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_listings_category`
    FOREIGN KEY (`category_id`) REFERENCES `product_categories` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_listings_barangay`
    FOREIGN KEY (`barangay_id`) REFERENCES `barangays` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_listings_qty_bounds` CHECK (`min_order_qty` >= 1 AND `max_order_qty` >= `min_order_qty`),
  CONSTRAINT `chk_listings_dates` CHECK (`selling_end_date` >= `selling_start_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Orders (Supplier Pickup Only + Preferred Pickup Date + Farmer Accept/Reject)
-- ----------------------------------------------------------------------------
CREATE TABLE `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_code` VARCHAR(24) NOT NULL,
  `listing_id` INT UNSIGNED NOT NULL,
  `supplier_id` INT UNSIGNED NOT NULL,
  `quantity_ordered` INT UNSIGNED NOT NULL,
  `unit_price_snapshot` DECIMAL(12,2) NOT NULL,
  `weight_kg_snapshot` DECIMAL(10,2) NULL,
  `total_amount` DECIMAL(12,2) NOT NULL,
  `preferred_pickup_date` DATE NOT NULL,
  `pickup_notes` VARCHAR(255) NULL,
  `fulfillment_method` ENUM('Supplier Pickup') NOT NULL DEFAULT 'Supplier Pickup',
  `order_status` ENUM('pending', 'accepted', 'rejected', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
  `current_step` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '1=Order Placed, 2=Farmer Accepted, 3=Harvested/Prepped, 4=Ready for Pickup, 5=Collected & Completed',
  `farmer_decision_note` VARCHAR(255) NULL,
  `decided_at` DATETIME NULL,
  `completed_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orders_code` (`order_code`),
  KEY `idx_orders_supplier` (`supplier_id`, `order_status`),
  KEY `idx_orders_listing` (`listing_id`),
  KEY `idx_orders_pickup_date` (`preferred_pickup_date`),
  CONSTRAINT `fk_orders_listing`
    FOREIGN KEY (`listing_id`) REFERENCES `product_listings` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_orders_supplier`
    FOREIGN KEY (`supplier_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Order Messages (Supplier <-> Farmer Coordination)
-- ----------------------------------------------------------------------------
CREATE TABLE `order_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `sender_id` INT UNSIGNED NOT NULL,
  `message` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_messages_order` (`order_id`, `created_at`),
  CONSTRAINT `fk_messages_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_messages_sender`
    FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Order Ratings & Reviews
-- ----------------------------------------------------------------------------
CREATE TABLE `order_ratings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `supplier_id` INT UNSIGNED NOT NULL,
  `farmer_id` INT UNSIGNED NOT NULL,
  `listing_id` INT UNSIGNED NOT NULL,
  `product_rating` TINYINT UNSIGNED NOT NULL,
  `farmer_rating` TINYINT UNSIGNED NOT NULL,
  `product_comment` TEXT NULL,
  `farmer_comment` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ratings_order` (`order_id`),
  CONSTRAINT `fk_ratings_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ratings_supplier`
    FOREIGN KEY (`supplier_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ratings_farmer`
    FOREIGN KEY (`farmer_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ratings_listing`
    FOREIGN KEY (`listing_id`) REFERENCES `product_listings` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. LGU Interventions Log
-- ----------------------------------------------------------------------------
CREATE TABLE `lgu_interventions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` INT UNSIGNED NOT NULL,
  `barangay_id` INT UNSIGNED NULL,
  `commodity_name` VARCHAR(120) NOT NULL,
  `alert_type` ENUM('oversupply', 'low_supply', 'general') NOT NULL DEFAULT 'general',
  `action_type` VARCHAR(120) NOT NULL,
  `notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_interventions_admin`
    FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_interventions_barangay`
    FOREIGN KEY (`barangay_id`) REFERENCES `barangays` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA
-- ============================================================================

INSERT INTO `provinces` (`id`, `name`) VALUES
(1, 'Sultan Kudarat');

INSERT INTO `municipalities` (`id`, `province_id`, `name`) VALUES
(1, 1, 'Isulan');

INSERT INTO `barangays` (`id`, `municipality_id`, `name`) VALUES
(1,  1, 'Bambad'),
(2,  1, 'Bual'),
(3,  1, 'D''Lotilla'),
(4,  1, 'Dansuli'),
(5,  1, 'Impao'),
(6,  1, 'Kalawag I'),
(7,  1, 'Kalawag II'),
(8,  1, 'Kalawag III (Poblacion)'),
(9,  1, 'Kenram'),
(10, 1, 'Kolambog'),
(11, 1, 'Kudanding'),
(12, 1, 'Lagandang'),
(13, 1, 'Laguilayan'),
(14, 1, 'Mapantig'),
(15, 1, 'New Pangasinan'),
(16, 1, 'Sampao'),
(17, 1, 'Tayugo');

INSERT INTO `roles` (`id`, `code`, `display_name`) VALUES
(1, 'farmer', 'Farmer'),
(2, 'supplier', 'Customer'),
(3, 'ag_worker', 'Agri-Worker'),
(4, 'lgu_admin', 'LGU Admin');

-- Demo passwords:
--   Farmer / Supplier / Agri-Worker: password123 (and juan@anihan.ph also works with password123)
--   LGU Admin: admin123
INSERT INTO `users` (`id`, `user_code`, `role_id`, `full_name`, `email`, `mobile_number`, `password_hash`, `pass_code`, `avatar_url`, `barangay_id`, `purok_street`, `status`, `is_low_tech`, `registered_by_user_id`, `notes`) VALUES
(1, 'ADM01', 4, 'Engr. Arnold Mendoza', 'admin@anihan.ph', '0917-555-0199', '$2y$10$SLEcdeROVsXAxvk4ag2rkepwqHNP6Oy.Jt8FsCLrjcojnO.1KO33q', NULL, 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=200&q=80', 8,  'Isulan Municipal Hall', 'active', 0, NULL, 'Municipal Agriculturist — Isulan'),
(2, 'U003',  3, 'Enrique Dizon',        'enrique@anihan.ph', '0919-332-8819', '$2y$10$WZgSHQbY5GUbzaanrjIyDuRyYx3S3RKKdZwZjvOLkBeo6PRH/lJxW', NULL, 'https://images.unsplash.com/photo-1607748862156-7c548e7e98f4?w=200&q=80', 8,  'Municipal Agri Office, Kalawag III', 'active', 0, 1, 'Barangay Extension Worker'),
(3, 'U001',  1, 'Juan Dela Cruz',       'juan@anihan.ph', '0917-889-2101', '$2y$10$WZgSHQbY5GUbzaanrjIyDuRyYx3S3RKKdZwZjvOLkBeo6PRH/lJxW', '492011', 'https://images.unsplash.com/photo-1595211877493-41a4e5f236b3?w=200&q=80', 1,  'Purok 4', 'active', 1, 2, 'Low-tech grower, RSBSA #12-65-04-004'),
(4, 'U002',  2, 'Maria Reyes',          'maria@anihan.ph', '0922-451-9034', '$2y$10$WZgSHQbY5GUbzaanrjIyDuRyYx3S3RKKdZwZjvOLkBeo6PRH/lJxW', '882104', 'https://images.unsplash.com/photo-1542838132-92c53300491e?w=200&q=80', 7,  'Stall #14, Isulan Public Market', 'active', 0, NULL, 'Wholesale public market supplier'),
(5, 'F010',  1, 'Danilo Ramos',         'danilo@anihan.ph', '0918-771-3344', '$2y$10$WZgSHQbY5GUbzaanrjIyDuRyYx3S3RKKdZwZjvOLkBeo6PRH/lJxW', '718290', 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=200&q=80', 1,  'Purok 2', 'active', 1, 2, 'Non-literate smallholder, RSBSA #12-65-04-089'),
(6, 'F011',  1, 'Teresita Bautista',    'teresita@anihan.ph', '0929-440-1122', '$2y$10$WZgSHQbY5GUbzaanrjIyDuRyYx3S3RKKdZwZjvOLkBeo6PRH/lJxW', '552194', 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=200&q=80', 2,  'Purok 1', 'pending_approval', 1, 2, 'New assisted registration, RSBSA #12-65-04-112'),
(7, 'F012',  1, 'Eduardo Santos',       'eduardo@anihan.ph', '0930-882-9900', '$2y$10$WZgSHQbY5GUbzaanrjIyDuRyYx3S3RKKdZwZjvOLkBeo6PRH/lJxW', '934112', 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=200&q=80', 4,  'Purok 3', 'active', 1, 2, 'Assisted cattle & goat raiser'),
(8, 'F002',  1, 'Rosa Santos',          'rosa@anihan.ph', '0918-204-1188', '$2y$10$WZgSHQbY5GUbzaanrjIyDuRyYx3S3RKKdZwZjvOLkBeo6PRH/lJxW', '314205', 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=200&q=80', 6,  'Purok 5', 'active', 0, NULL, 'Independent crop & vegetable grower'),
(9, 'F003',  1, 'Pedro Manalo',         'pedro@anihan.ph', '0935-776-9021', '$2y$10$WZgSHQbY5GUbzaanrjIyDuRyYx3S3RKKdZwZjvOLkBeo6PRH/lJxW', '662019', 'https://images.unsplash.com/photo-1595211877493-41a4e5f236b3?w=200&q=80', 9,  'Purok 2', 'active', 0, NULL, 'Native poultry & egg producer'),
(10,'F004',  1, 'Lito Bautista',        'lito@anihan.ph', '0928-112-4433', '$2y$10$WZgSHQbY5GUbzaanrjIyDuRyYx3S3RKKdZwZjvOLkBeo6PRH/lJxW', '448102', 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=200&q=80', 12, 'Purok 1', 'active', 0, NULL, 'Squash & gourd producer'),
(11,'F007',  1, 'Bert Flores',          'bert@anihan.ph', '0916-443-7722', '$2y$10$WZgSHQbY5GUbzaanrjIyDuRyYx3S3RKKdZwZjvOLkBeo6PRH/lJxW', '228901', 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=200&q=80', 15, 'Purok 6', 'active', 0, NULL, 'Red onion cooperative member'),
(12,'S002',  2, 'Jose Ramos',           'jose@anihan.ph', '0920-667-3311', '$2y$10$WZgSHQbY5GUbzaanrjIyDuRyYx3S3RKKdZwZjvOLkBeo6PRH/lJxW', '601928', 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=200&q=80', 8,  'Public Market Wing B, Kalawag III', 'active', 0, NULL, 'Institutional hotel & restaurant supplier'),
(13,'S003',  2, 'Cynthia Lim',          'cynthia@anihan.ph', '0917-991-0022', '$2y$10$WZgSHQbY5GUbzaanrjIyDuRyYx3S3RKKdZwZjvOLkBeo6PRH/lJxW', '512803', 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=200&q=80', 13, 'Laguilayan Trading Post', 'active', 0, NULL, 'Supermarket consolidator');

INSERT INTO `farmer_profiles` (`user_id`, `farm_name`, `rsbsa_number`, `pickup_landmarks`, `rating_avg`, `rating_count`) VALUES
(3,  'Rancho Dela Cruz Farmstead', '12-65-04-004', 'Purok 4, Bambad, Isulan (Near Barangay Chapel)', 4.85, 24),
(5,  'Ramos Smallholder Farm',     '12-65-04-089', 'Purok 2, Bambad, Isulan', 4.70, 8),
(6,  'Bautista Family Plot',       '12-65-04-112', 'Purok 1, Bual, Isulan', 0.00, 0),
(7,  'Santos Livestock Pen',       '12-65-04-145', 'Purok 3, Dansuli, Isulan', 4.60, 5),
(8,  'Santos Veggie Fields',       '12-65-04-019', 'Purok 5, Kalawag I, Isulan', 4.50, 14),
(9,  'Manalo Native Poultry',      '12-65-04-033', 'Purok 2, Kenram, Isulan', 4.80, 19),
(10, 'Bautista Squash Farm',       '12-65-04-044', 'Purok 1, Lagandang, Isulan', 4.40, 11),
(11, 'Flores Onion Cooperative',   '12-65-04-071', 'Purok 6, New Pangasinan, Isulan', 4.90, 32);

INSERT INTO `supplier_profiles` (`user_id`, `business_name`, `stall_address`) VALUES
(4,  'Reyes Fresh Produce & Meats', 'Stall #14, Isulan Public Market, Kalawag II'),
(12, 'Ramos Institutional Supply',  'Kalawag III (Poblacion), Isulan, Sultan Kudarat'),
(13, 'Lim Agro Consolidators',      'Laguilayan Trading Post, Isulan, Sultan Kudarat');

INSERT INTO `worker_profiles` (`user_id`, `office_name`, `assigned_municipality_id`) VALUES
(1, 'Office of the Municipal Agriculturist — LGU Isulan', 1),
(2, 'LGU Municipal Agriculture Office — Isulan Extension', 1);

INSERT INTO `product_categories` (`id`, `product_type`, `name`, `default_pricing_method`) VALUES
(1, 'crop',      'Vegetables', 'per_kg'),
(2, 'crop',      'Grains & Rice', 'per_sack'),
(3, 'crop',      'Fruits',     'per_kg'),
(4, 'livestock', 'Cattle',     'per_kg_liveweight'),
(5, 'livestock', 'Swine',      'per_kg_liveweight'),
(6, 'livestock', 'Goat',       'per_kg_liveweight'),
(7, 'livestock', 'Poultry',    'per_kg_liveweight'),
(8, 'eggs',      'Eggs',       'per_egg'),
(9, 'livestock', 'Livestock',  'per_kg_liveweight'),
(10,'crop',      'Crop',       'per_kg');

-- Agri-Worker Barangay-Based Product Pricing (Isulan Barangays 1..17)
INSERT INTO `barangay_product_prices` (`id`, `barangay_id`, `category_id`, `product_name`, `english_name`, `pricing_method`, `unit_label`, `unit_price`, `default_weight_kg`, `set_by_worker_id`, `effective_date`, `is_active`) VALUES
(1,  1,  1, 'Kamatis (Diamante Max)',    'Tomatoes',             'per_kg',            'kg',   42.00,   NULL,  2, '2026-12-01', 1),
(2,  1,  2, 'Palay (NSIC Rc222)',        'Paddy Rice',           'per_sack',          'sack', 1150.00, NULL,  2, '2026-12-01', 1),
(3,  1,  4, 'Batangas Brahman Cattle',   'Fattened Cattle',      'per_kg_liveweight', 'head', 115.00,  NULL,  2, '2026-12-01', 1),
(4,  1,  5, 'Native Pig (Live)',         'Swine / Baboy',        'per_kg_liveweight', 'head', 110.00,  NULL,  2, '2026-12-01', 1),
(5,  1,  8, 'Itlog ng Manok (Native)',   'Native Chicken Eggs',  'per_egg',           'egg',  8.00,    NULL,  2, '2026-12-01', 1),
(6,  4,  6, 'Kambing (Native Goat)',     'Live Goat',            'per_kg_liveweight', 'head', 185.00,  NULL,  2, '2026-12-01', 1),
(7,  9,  8, 'Itlog ng Manok (Free Range)','Free-Range Chicken Eggs','per_egg',        'egg',  7.50,    NULL,  2, '2026-12-01', 1),
(8,  12, 1, 'Kalabasa (Squash)',         'Pumpkin / Squash',     'per_kg',            'kg',   28.00,   NULL,  2, '2026-12-01', 1),
(9,  15, 1, 'Sibuyas Tagalog',           'Native Red Onions',    'per_sack',          'sack', 2800.00, NULL,  2, '2026-12-01', 1),
(10, 6,  1, 'Talong (Long Purple)',      'Eggplant',             'per_kg',            'kg',   38.00,   NULL,  2, '2026-12-01', 1),
(11, 2,  1, 'Sitaw (String Beans)',      'Yardlong Beans',       'per_kg',            'kg',   45.00,   NULL,  2, '2026-12-01', 1),
(12, 8,  8, 'Itlog ng Pato (Duck Eggs)', 'Fresh Duck Eggs',      'per_egg',           'egg',  11.00,   NULL,  2, '2026-12-01', 1);

-- Product Listings (Isulan, Sultan Kudarat — Supplier Pickup Only, Selling Start/End Dates, Min/Max Order Qty)
INSERT INTO `product_listings` (`id`, `farmer_id`, `barangay_price_id`, `category_id`, `barangay_id`, `product_name`, `english_name`, `pricing_method`, `unit_label`, `unit_price`, `livestock_weight_kg`, `total_qty`, `available_qty`, `min_order_qty`, `max_order_qty`, `selling_start_date`, `selling_end_date`, `pickup_address`, `photo_url`, `tag_label`, `details`, `rating_avg`, `rating_count`, `status`, `closed_at`) VALUES
(1, 3,  1,  1, 1,  'Kamatis (Diamante Max)',     'Tomatoes',            'per_kg',            'kg',   42.00,   NULL,   1200, 740,  20,  300, '2026-11-28', '2026-12-20', 'Purok 4, Bambad, Isulan, Sultan Kudarat', 'https://images.unsplash.com/photo-1546094096-0df4bcaaa337?w=600&q=80', 'Harvesting Now',         'Firm, naturally ripened tomatoes ideal for wet markets and wholesale suppliers.', 4.80, 12, 'active', NULL),
(2, 3,  3,  4, 1,  'Batangas Brahman Cattle',    'Fattened Cattle',     'per_kg_liveweight', 'head', 115.00,  380.00, 3,    2,    1,   2,   '2026-11-25', '2026-12-25', 'Rancho Dela Cruz, Purok 4, Bambad, Isulan, Sultan Kudarat', 'https://images.unsplash.com/photo-1516467508483-a7212febe31a?w=600&q=80', 'Vaccinated & Certified', 'Liveweight 380kg (P115/kg set by Agri-Worker). Vet certified and dewormed. Supplier brings hauler truck.', 4.90, 6,  'active', NULL),
(3, 3,  4,  5, 1,  'Native Pig (Live)',          'Swine / Baboy',       'per_kg_liveweight', 'head', 110.00,  80.00,  5,    3,    1,   3,   '2026-12-01', '2026-12-22', 'Purok 4, Bambad, Isulan, Sultan Kudarat', 'https://images.unsplash.com/photo-1548681528-6a5c45dbe38f?w=600&q=80', 'Healthy Stock',          'Healthy native pig, 80kg liveweight at P110/kg barangay rate. Good for lechon and meat supply.', 4.50, 4,  'active', NULL),
(4, 3,  5,  8, 1,  'Itlog ng Manok (Native)',    'Native Chicken Eggs', 'per_egg',           'tray', 240.00,  NULL,   20,   15,   1,   10,  '2026-12-01', '2026-12-30', 'Purok 4, Bambad, Isulan, Sultan Kudarat', 'https://images.unsplash.com/photo-1582722872445-44dc5f7e3c8f?w=600&q=80', 'Daily Fresh',            'Fresh native chicken eggs sold by the 30-egg tray. The barangay per-egg rate is applied to each tray.', 4.70, 9,  'active', NULL),
(5, 5,  2,  2, 1,  'Palay (NSIC Rc222)',         'Paddy Rice (Sack)',   'per_sack',          'sack', 1150.00, NULL,   80,   65,   5,   40,  '2026-11-30', '2026-12-28', 'Purok 2, Bambad, Isulan, Sultan Kudarat', 'https://images.unsplash.com/photo-1586201375761-83865001e31c?w=600&q=80', 'Dry & Clean',            'Clean, sun-dried palay packed in 50kg sacks. Price per sack set by Agri-Worker.', 4.75, 5,  'active', NULL),
(6, 7,  6,  6, 4,  'Kambing (Native Goat)',      'Live Goat',           'per_kg_liveweight', 'head', 185.00,  35.00,  8,    1,    1,   4,   '2026-11-28', '2026-12-24', 'Purok 3, Dansuli, Isulan, Sultan Kudarat', 'https://images.unsplash.com/photo-1524024974431-2be8f2d56562?w=600&q=80', 'Healthy Stock',          'Native goat, 35kg liveweight at P185/kg barangay rate. Farm gate pickup only.', 4.60, 3,  'active', NULL),
(7, 9,  7,  8, 9,  'Itlog ng Manok (Free Range)','Free-Range Eggs',     'per_egg',           'tray', 225.00,  NULL,   50,   40,   2,   20,  '2026-12-01', '2026-12-31', 'Purok 2, Kenram, Isulan, Sultan Kudarat', 'https://images.unsplash.com/photo-1489726933853-01f5f6b53b77?w=600&q=80', 'Free Range',             'Naturally fed free-range chicken eggs sold by the 30-egg tray. The barangay per-egg rate is applied to each tray.', 4.85, 18, 'active', NULL),
(8, 10, 8,  1, 12, 'Kalabasa (Squash)',          'Pumpkin / Squash',    'per_kg',            'kg',   28.00,   NULL,   2000, 1650, 25,  500, '2026-11-25', '2026-12-19', 'Purok 1, Lagandang, Isulan, Sultan Kudarat', 'https://images.unsplash.com/photo-1570586437263-ab629fccc818?w=600&q=80', 'Surplus Available',      'Sweet, dense orange flesh. Ideal for market wholesale suppliers.', 4.40, 7,  'active', NULL),
(9, 11, 9,  2, 15, 'Sibuyas Tagalog (Sack)',     'Native Red Onions',   'per_sack',          'sack', 2800.00, NULL,   120,  95,   2,   30,  '2026-12-01', '2026-12-27', 'Purok 6, New Pangasinan, Isulan, Sultan Kudarat', 'https://images.unsplash.com/photo-1618512496248-a07fe83aa8cb?w=600&q=80', 'Premium Grade',          'Cured Tagalog native red onions packed per sack. Aromatic and long-keeping.', 4.90, 15, 'active', NULL),
(10, 8, 10, 1, 6,  'Talong (Long Purple)',       'Eggplant',            'per_kg',            'kg',   38.00,   NULL,   850,  120,  15,  200, '2026-11-29', '2026-12-18', 'Purok 5, Kalawag I, Isulan, Sultan Kudarat', 'https://images.unsplash.com/photo-1592841200221-a6898f307baa?w=600&q=80', 'Fresh Pick',             'Glossy Long Purple eggplants harvested every morning for supplier pickup.', 4.55, 8,  'active', NULL),
(11, 3, 1,  1, 1,  'Kamatis (Early Batch)',      'Tomatoes (Nov Batch)','per_kg',            'kg',   40.00,   NULL,   400,  0,    10,  200, '2026-11-01', '2026-11-20', 'Purok 4, Bambad, Isulan, Sultan Kudarat', 'https://images.unsplash.com/photo-1546094096-0df4bcaaa337?w=600&q=80', 'Ended',                  'Previous November harvest batch whose selling period has ended.', 4.80, 5,  'closed', '2026-11-21 00:00:00'),
(12, 5, 1,  1, 1,  'Kamatis (Diamante Max)',     'Tomatoes',            'per_kg',            'kg',   42.00,   NULL,   800,  750,  20,  300, '2026-12-01', '2026-12-18', 'Purok 2, Bambad, Isulan, Sultan Kudarat', 'https://images.unsplash.com/photo-1546094096-0df4bcaaa337?w=600&q=80', 'Peak Harvest',           'Concurrent December tomato harvest from Ramos Smallholder Farm.', 4.70, 4,  'active', NULL),
(13, 8, NULL,1,6,  'Kamatis (Diamante Max)',     'Tomatoes',            'per_kg',            'kg',   40.00,   NULL,   700,  650,  20,  250, '2026-11-30', '2026-12-19', 'Purok 5, Kalawag I, Isulan, Sultan Kudarat', 'https://images.unsplash.com/photo-1546094096-0df4bcaaa337?w=600&q=80', 'Harvesting Now',         'Concurrent tomato harvest overlapping early December dates.', 4.60, 6,  'active', NULL),
(14, 5, NULL,1,1,  'Kalabasa (Squash)',          'Pumpkin / Squash',    'per_kg',            'kg',   28.00,   NULL,   900,  850,  25,  400, '2026-11-28', '2026-12-21', 'Purok 2, Bambad, Isulan, Sultan Kudarat', 'https://images.unsplash.com/photo-1570586437263-ab629fccc818?w=600&q=80', 'Harvesting Now',         'Second farm harvesting squash in overlapping late-Nov to Dec dates.', 4.65, 3,  'active', NULL);

-- Sample Orders (Supplier Pickup Only)
INSERT INTO `orders` (`id`, `order_code`, `listing_id`, `supplier_id`, `quantity_ordered`, `unit_price_snapshot`, `weight_kg_snapshot`, `total_amount`, `preferred_pickup_date`, `pickup_notes`, `fulfillment_method`, `order_status`, `current_step`, `farmer_decision_note`, `decided_at`, `completed_at`, `created_at`) VALUES
(1, 'ANH-8921', 1, 4,  120, 42.00,   NULL,   5040.00,  '2026-12-03', 'Pickup via L300 van plate NAI-4410 at 7:00 AM', 'Supplier Pickup', 'accepted',  4, 'Accepted — tomatoes sorted and crated for morning pickup.', '2026-12-01 10:15:00', NULL, '2026-12-01 09:00:00'),
(2, 'ANH-8922', 2, 4,  1,   115.00,  380.00, 43700.00, '2026-12-02', 'Bringing cattle hauler truck at 8:00 AM today', 'Supplier Pickup', 'pending',   1, NULL, NULL, NULL, '2026-12-01 14:20:00'),
(3, 'ANH-8923', 7, 4,  10,  225.00,  NULL,   2250.00,  '2026-11-29', 'Collected by Stall #14 staff', 'Supplier Pickup', 'completed', 5, 'Accepted and handed over cleanly.', '2026-11-27 08:30:00', '2026-11-29 09:45:00', '2026-11-27 07:10:00'),
(4, 'ANH-8924', 3, 12, 2,   110.00,  80.00,  17600.00, '2026-12-04', 'Kalawag III pickup van arriving 6:30 AM', 'Supplier Pickup', 'pending',   1, NULL, NULL, NULL, '2026-12-02 08:15:00'),
(5, 'ANH-8925', 8, 13, 250, 28.00,   NULL,   7000.00,  '2026-12-03', 'Laguilayan Consolidator 6-wheeler truck', 'Supplier Pickup', 'accepted',  3, 'Accepted — harvesting squash today.', '2026-12-01 16:00:00', NULL, '2026-12-01 11:00:00'),
(6, 'ANH-8926', 9, 4,  10,  2800.00, NULL,   28000.00, '2026-12-05', 'Pickup at New Pangasinan coop bodega', 'Supplier Pickup', 'accepted',  2, 'Accepted — 10 sacks reserved.', '2026-12-02 09:00:00', NULL, '2026-12-01 17:45:00'),
(7, 'ANH-8927', 5, 12, 15,  1150.00, NULL,   17250.00, '2026-12-06', 'Rice mill truck pickup in Bambad', 'Supplier Pickup', 'accepted',  2, 'Accepted — 15 sacks packed for pickup.', '2026-12-02 10:00:00', NULL, '2026-12-02 09:10:00'),
(8, 'ANH-8928', 6, 12, 4,   185.00,  35.00,  25900.00, '2026-12-04', 'Isulan Poblacion livestock hauler', 'Supplier Pickup', 'completed', 5, 'Accepted and collected.', '2026-11-30 09:00:00', '2026-12-01 11:00:00', '2026-11-29 14:00:00'),
(9, 'ANH-8929', 6, 13, 3,   185.00,  35.00,  19425.00, '2026-12-05', 'Laguilayan meat supplier pickup', 'Supplier Pickup', 'accepted',  3, 'Accepted — preparing remaining goats.', '2026-12-01 15:00:00', NULL, '2026-12-01 12:00:00'),
(10,'ANH-8930', 10,4,  400, 38.00,   NULL,   15200.00, '2026-12-03', 'Isulan Public Market stall wholesale pickup', 'Supplier Pickup', 'completed', 5, 'Harvested & handed over.', '2026-11-30 08:00:00', '2026-12-01 07:30:00', '2026-11-29 16:00:00'),
(11,'ANH-8931', 10,12, 330, 38.00,   NULL,   12540.00, '2026-12-04', 'Kalawag I morning market pickup', 'Supplier Pickup', 'accepted',  4, 'Accepted — crates ready at Kalawag I gate.', '2026-12-01 13:00:00', NULL, '2026-12-01 10:30:00');

INSERT INTO `order_messages` (`order_id`, `sender_id`, `message`, `created_at`) VALUES
(1, 4, 'Kamusta po! Confirming supplier pickup for 120 kg Kamatis tomorrow morning at 7:00 AM.', '2026-12-01 09:05:00'),
(1, 3, 'Opo Mam Maria, naka-ready na sa Purok 4, Bambad, Isulan. See you at 7:00 AM!', '2026-12-01 10:20:00'),
(2, 4, 'Mang Juan, pupunta po ang hauler truck today (Dec 2) para sa Batangas Brahman steer.', '2026-12-01 14:25:00'),
(3, 4, 'Collected 10 trays (300 native eggs) in great condition. Salamat po!', '2026-11-29 09:50:00');

INSERT INTO `order_ratings` (`order_id`, `supplier_id`, `farmer_id`, `listing_id`, `product_rating`, `farmer_rating`, `product_comment`, `farmer_comment`, `created_at`) VALUES
(3, 4, 9, 7, 5, 5, 'Very fresh free-range eggs, zero breakage during farm pickup.', 'Mang Pedro had everything packed and ready when our pickup van arrived.', '2026-11-29 10:00:00');

INSERT INTO `lgu_interventions` (`admin_id`, `barangay_id`, `commodity_name`, `alert_type`, `action_type`, `notes`, `created_at`) VALUES
(1, 1, 'Kamatis (Diamante Max)', 'oversupply', 'Kadiwa Mobile Hub', 'Dispatched rolling store truck to absorb surplus tomatoes in Bambad, Isulan.', '2026-12-01 11:00:00');
