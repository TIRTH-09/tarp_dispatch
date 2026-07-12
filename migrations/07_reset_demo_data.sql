-- migrations/07_reset_demo_data.sql
-- Description: Removes all demo/dummy packet and dispatch transaction data.
--              Preserves database structure, settings, and master data.
--
-- Instructions for phpMyAdmin:
-- 1. Open phpMyAdmin and select your database (`tarp_dispatch_db`).
-- 2. Click on the "SQL" tab at the top.
-- 3. Copy and paste the entire contents of this file into the SQL query box.
-- 4. Click "Go" to execute.
-- 5. Confirm all counters on the Dashboard return to 0 and the queue is empty.

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET FOREIGN_KEY_CHECKS = 0;

-- Remove all dispatch items (order lines)
TRUNCATE TABLE `dispatch_items`;

-- Remove all dispatch orders
TRUNCATE TABLE `dispatch_orders`;

-- Remove all packet records (QR stickers)
TRUNCATE TABLE `packets`;

SET FOREIGN_KEY_CHECKS = 1;

-- Reset auto-increment counters so IDs start from 1
ALTER TABLE `packets` AUTO_INCREMENT = 1;
ALTER TABLE `dispatch_orders` AUTO_INCREMENT = 1;
ALTER TABLE `dispatch_items` AUTO_INCREMENT = 1;
