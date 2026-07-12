-- migrations/04_party_wise_smart_dispatch.sql
-- Description: Creates parties table and upgrades dispatch_items for Party-Wise Smart Dispatch.
-- Instructions for phpMyAdmin:
-- 1. Open phpMyAdmin and select your database (`tarp_dispatch_db`).
-- 2. Click on the "SQL" tab at the top.
-- 3. Copy and paste the entire contents of this file into the SQL query box.
-- 4. Click "Go" to execute.

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;

-- 1. Create parties table for selecting or creating customers (parties)
CREATE TABLE IF NOT EXISTS `parties` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `party_name` varchar(150) NOT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `party_name` (`party_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 2. Populate parties table with existing customer names from dispatch_orders
INSERT IGNORE INTO `parties` (`party_name`)
SELECT DISTINCT TRIM(`customer_name`) 
FROM `dispatch_orders` 
WHERE TRIM(`customer_name`) != '';

-- 3. Ensure dispatch_items exists or upgrade its structure
-- First, modify size and color columns to allow up to 50 chars if not already larger
ALTER TABLE `dispatch_items` 
MODIFY COLUMN `size` varchar(50) NOT NULL,
MODIFY COLUMN `color` varchar(50) NOT NULL;

-- Add category and brand columns if they do not exist
ALTER TABLE `dispatch_items` 
ADD COLUMN IF NOT EXISTS `category` enum('Tarpaulin','Tarpaulin Roll','Punch','Bike Cover','Puncho / Bike Cover') NOT NULL DEFAULT 'Tarpaulin' AFTER `order_id`,
ADD COLUMN IF NOT EXISTS `brand` enum('Esslene','Essguard') NOT NULL DEFAULT 'Esslene' AFTER `category`;

COMMIT;
