-- migrations/01_fix_schema_and_data_mismatches.sql
-- Description: Fixes empty status values in packets table and adds foreign key constraints and indexes for data integrity.
-- Instructions for phpMyAdmin:
-- 1. Open phpMyAdmin and select your database (`tarp_dispatch_db`).
-- 2. Click on the "SQL" tab at the top.
-- 3. Copy and paste the entire contents of this file into the SQL query box.
-- 4. Click "Go" to execute.

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;

-- 1. Fix rows where status was inserted as empty string ('') due to non-strict inserts (e.g. IDs 52 to 61)
UPDATE `packets` 
SET `status` = 'warehouse', `warehouse_received_at` = COALESCE(`warehouse_received_at`, `created_at`) 
WHERE `status` = '' OR `status` IS NULL;

-- 2. Ensure warehouse_received_at is populated for existing warehouse items if NULL
UPDATE `packets`
SET `warehouse_received_at` = `created_at`
WHERE `status` = 'warehouse' AND `warehouse_received_at` IS NULL;

-- 3. Add foreign key constraint from packets.dispatch_order_id -> dispatch_orders.id
-- First, ensure any invalid dispatch_order_id values are set to NULL
UPDATE `packets` p
LEFT JOIN `dispatch_orders` o ON p.dispatch_order_id = o.id
SET p.dispatch_order_id = NULL
WHERE p.dispatch_order_id IS NOT NULL AND o.id IS NULL;

-- Add the FK constraint if not already added (idempotent syntax check or direct addition)
-- Note: In phpMyAdmin/MySQL, if constraint already exists, you can run only the UPDATE above or ignore constraint error if already applied.
ALTER TABLE `packets` 
ADD CONSTRAINT `fk_packets_dispatch_order` 
FOREIGN KEY (`dispatch_order_id`) REFERENCES `dispatch_orders` (`id`) ON DELETE SET NULL;

COMMIT;
