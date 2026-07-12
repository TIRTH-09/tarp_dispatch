-- Migration 03: Brand and Category Support for Packets and Dispatch Orders
-- Execute this file in phpMyAdmin or via MySQL command line on database `tarp_dispatch_db`

-- 1. Ensure brand column exists and supports Esslene / Essguard on packets
ALTER TABLE `packets` 
MODIFY COLUMN `brand` enum('Esslene','Essguard') DEFAULT NULL;

-- 2. Ensure category column exists and supports all product categories on packets
ALTER TABLE `packets` 
MODIFY COLUMN `category` enum('Tarpaulin','Tarpaulin Roll','Punch','Bike Cover','Puncho / Bike Cover') DEFAULT 'Tarpaulin';

-- 3. Ensure brand column exists on dispatch_orders
ALTER TABLE `dispatch_orders` 
MODIFY COLUMN `brand` enum('Esslene','Essguard') DEFAULT NULL;

-- 4. Ensure category column exists on dispatch_orders
ALTER TABLE `dispatch_orders` 
MODIFY COLUMN `category` enum('Tarpaulin','Tarpaulin Roll','Punch','Bike Cover','Puncho / Bike Cover') DEFAULT 'Tarpaulin';
