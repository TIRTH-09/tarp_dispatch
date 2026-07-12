-- ============================================================
--  Migration 08: Performance Indexes for Reporting Features
--  Run this once in phpMyAdmin → tarp_dispatch_db → SQL tab
--  Safe to run multiple times (uses IF NOT EXISTS style)
-- ============================================================

-- ── 1. packets table – composite indexes ────────────────────

-- Fast "Produced Today" (created_at filter)
ALTER TABLE `packets`
  ADD INDEX IF NOT EXISTS `idx_pkt_created_date` (`created_at`);

-- Fast "Received in Warehouse Today"
ALTER TABLE `packets`
  ADD INDEX IF NOT EXISTS `idx_pkt_wh_received` (`warehouse_received_at`);

-- Fast "Dispatched Today"
ALTER TABLE `packets`
  ADD INDEX IF NOT EXISTS `idx_pkt_dispatched` (`dispatched_at`);

-- Fast GROUP BY for inventory breakdown (category, brand, gsm, size, color)
ALTER TABLE `packets`
  ADD INDEX IF NOT EXISTS `idx_pkt_product_group` (`category`, `brand`, `gsm`, `size`, `color`);

-- Fast warehouse status + received filter (Warehouse Inventory page)
ALTER TABLE `packets`
  ADD INDEX IF NOT EXISTS `idx_pkt_status_wh` (`status`, `warehouse_received_at`);

-- Fast dispatched filter join with order
ALTER TABLE `packets`
  ADD INDEX IF NOT EXISTS `idx_pkt_status_disp` (`status`, `dispatched_at`);

-- ── 2. dispatch_orders table ─────────────────────────────────

-- Fast party-wise history lookup
ALTER TABLE `dispatch_orders`
  ADD INDEX IF NOT EXISTS `idx_do_customer_created` (`customer_name`, `created_at`);

-- ── 3. dispatch_items – add missing columns if needed ────────
-- (Prior migrations may have already added brand/category)

ALTER TABLE `dispatch_items`
  ADD COLUMN IF NOT EXISTS `category` VARCHAR(50) DEFAULT NULL AFTER `scanned_qty`,
  ADD COLUMN IF NOT EXISTS `brand`    VARCHAR(30) DEFAULT NULL AFTER `category`;

ALTER TABLE `dispatch_items`
  ADD INDEX IF NOT EXISTS `idx_di_order_product` (`order_id`, `gsm`, `size`, `color`);

-- ── END OF MIGRATION ─────────────────────────────────────────
