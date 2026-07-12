-- migrations/05_warehouse_receiving_and_dispatch_lock.sql
-- Description: Adds operator tracking column for Warehouse Receiving and ensures timestamp columns exist on packets table.
-- Instructions for phpMyAdmin:
-- 1. Open phpMyAdmin and select your database (`tarp_dispatch_db`).
-- 2. Click on the "SQL" tab at the top.
-- 3. Copy and paste the entire contents of this file into the SQL query box.
-- 4. Click "Go" to execute.

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;

-- Add warehouse_operator column to packets if it does not exist
ALTER TABLE `packets` 
ADD COLUMN IF NOT EXISTS `warehouse_operator` varchar(100) DEFAULT NULL AFTER `warehouse_received_at`;

-- Ensure all timestamp tracking columns exist and have proper defaults
ALTER TABLE `packets`
MODIFY COLUMN `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
MODIFY COLUMN `printed_at` datetime DEFAULT NULL COMMENT 'When the QR sticker was batch-printed',
MODIFY COLUMN `warehouse_received_at` datetime DEFAULT NULL COMMENT 'When the packet was physically scanned into the warehouse',
MODIFY COLUMN `dispatched_at` datetime DEFAULT NULL COMMENT 'When the packet was dispatched to the customer';

COMMIT;
