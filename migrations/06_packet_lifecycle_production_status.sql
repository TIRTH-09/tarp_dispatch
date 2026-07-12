-- migrations/06_packet_lifecycle_production_status.sql
-- Description: Adds 'production' status to packets table and updates default status.
-- Corrects existing packets that were generated in 'warehouse' or 'printed' state without being scanned into warehouse.
--
-- Instructions for phpMyAdmin:
-- 1. Open phpMyAdmin and select your database (`tarp_dispatch_db`).
-- 2. Click on the "SQL" tab at the top.
-- 3. Copy and paste the entire contents of this file into the SQL query box.
-- 4. Click "Go" to execute.

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;

-- 1. Add 'production' to status ENUM and set as default
ALTER TABLE `packets` 
MODIFY COLUMN `status` enum('production','warehouse','printed','dispatched') NOT NULL DEFAULT 'production';

-- 2. Clean up existing data: Packets created in 'warehouse' or 'printed' status that have not yet been physically received
-- into warehouse (`warehouse_received_at` IS NULL) or dispatched (`dispatched_at` IS NULL) should be set to 'production'.
UPDATE `packets` 
SET `status` = 'production' 
WHERE `status` IN ('warehouse', 'printed') 
  AND `warehouse_received_at` IS NULL 
  AND `dispatched_at` IS NULL;

COMMIT;
