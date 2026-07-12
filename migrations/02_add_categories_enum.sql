-- migrations/02_add_categories_enum.sql
-- Phase 2 Migration: Add new product categories ('Punch', 'Bike Cover') to packets and dispatch_orders tables
-- Also make size column default to 'N/A' for categories without dimensions (Punch, Bike Cover)

ALTER TABLE `packets` 
MODIFY COLUMN `category` ENUM('Tarpaulin', 'Tarpaulin Roll', 'Punch', 'Bike Cover', 'Puncho / Bike Cover') NULL DEFAULT NULL,
MODIFY COLUMN `size` VARCHAR(50) NOT NULL DEFAULT 'N/A';

ALTER TABLE `dispatch_orders` 
MODIFY COLUMN `category` ENUM('Tarpaulin', 'Tarpaulin Roll', 'Punch', 'Bike Cover', 'Puncho / Bike Cover') NULL DEFAULT NULL;
