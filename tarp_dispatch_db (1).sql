-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 12, 2026 at 04:36 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `tarp_dispatch_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `dispatch_items`
--

CREATE TABLE `dispatch_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `gsm` int(11) NOT NULL,
  `size` varchar(20) NOT NULL,
  `color` varchar(30) NOT NULL,
  `required_qty` int(11) NOT NULL,
  `scanned_qty` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dispatch_orders`
--

CREATE TABLE `dispatch_orders` (
  `id` int(11) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `gsm` int(11) NOT NULL,
  `size` varchar(50) NOT NULL,
  `color` varchar(50) NOT NULL,
  `target_qty` int(11) NOT NULL,
  `scanned_qty` int(11) NOT NULL DEFAULT 0,
  `status` enum('pending','in_progress','completed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `brand` enum('Esslene','Essguard') DEFAULT NULL,
  `weight` decimal(8,2) DEFAULT NULL,
  `category` enum('Tarpaulin','Tarpaulin Roll','Puncho / Bike Cover') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dispatch_orders`
--

INSERT INTO `dispatch_orders` (`id`, `customer_name`, `gsm`, `size`, `color`, `target_qty`, `scanned_qty`, `status`, `created_at`, `brand`, `weight`, `category`) VALUES
(1, 'acme', 120, '12x15', 'blue', 4, 4, 'completed', '2026-06-17 10:30:17', NULL, NULL, NULL),
(2, 'Xyz', 120, '15x15', 'Pink', 10, 10, 'completed', '2026-06-17 16:17:57', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `packets`
--

CREATE TABLE `packets` (
  `id` int(11) NOT NULL,
  `qr_id` varchar(50) NOT NULL,
  `gsm` int(11) NOT NULL,
  `size` varchar(20) NOT NULL,
  `color` varchar(30) NOT NULL,
  `status` enum('warehouse','printed','dispatched') NOT NULL DEFAULT 'warehouse',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `dispatch_order_id` int(11) DEFAULT NULL,
  `brand` enum('Esslene','Essguard') DEFAULT NULL,
  `weight` decimal(8,2) DEFAULT NULL,
  `category` enum('Tarpaulin','Tarpaulin Roll','Puncho / Bike Cover') DEFAULT NULL,
  `printed_at` datetime DEFAULT NULL COMMENT 'When the QR sticker was batch-printed (Mark as Printed)',
  `warehouse_received_at` datetime DEFAULT NULL COMMENT 'When the packet was physically scanned into the warehouse',
  `dispatched_at` datetime DEFAULT NULL COMMENT 'When the packet was dispatched to the customer'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `packets`
--

INSERT INTO `packets` (`id`, `qr_id`, `gsm`, `size`, `color`, `status`, `created_at`, `dispatch_order_id`, `brand`, `weight`, `category`, `printed_at`, `warehouse_received_at`, `dispatched_at`) VALUES
(1, 'PKT-1781537954-221', 120, '12*9', 'red', 'warehouse', '2026-06-15 15:39:14', NULL, NULL, NULL, NULL, NULL, '2026-06-15 21:09:14', NULL),
(2, 'PKT-1781677715-280', 120, '12*15', 'blue', 'warehouse', '2026-06-17 06:28:35', NULL, NULL, NULL, NULL, NULL, '2026-06-17 11:58:35', NULL),
(3, 'PKT-1781681950-1-939', 120, '12x16', 'blue', 'warehouse', '2026-06-17 07:39:10', NULL, NULL, NULL, NULL, NULL, '2026-06-17 13:09:10', NULL),
(4, 'PKT-1781681951-2-236', 120, '12x16', 'blue', 'warehouse', '2026-06-17 07:39:11', NULL, NULL, NULL, NULL, NULL, '2026-06-17 13:09:11', NULL),
(5, 'PKT-1781681951-3-941', 120, '12x16', 'blue', 'warehouse', '2026-06-17 07:39:11', NULL, NULL, NULL, NULL, NULL, '2026-06-17 13:09:11', NULL),
(6, 'PKT-1781681952-4-659', 120, '12x16', 'blue', 'warehouse', '2026-06-17 07:39:12', NULL, NULL, NULL, NULL, NULL, '2026-06-17 13:09:12', NULL),
(7, 'PKT-1781681954-5-373', 120, '12x16', 'blue', 'warehouse', '2026-06-17 07:39:14', NULL, NULL, NULL, NULL, NULL, '2026-06-17 13:09:14', NULL),
(8, 'PKT-1781682038-1-198', 150, '12x9', 'red', 'warehouse', '2026-06-17 07:40:38', NULL, NULL, NULL, NULL, NULL, '2026-06-17 13:10:38', NULL),
(9, 'PKT-1781682038-2-701', 150, '12x9', 'red', 'warehouse', '2026-06-17 07:40:38', NULL, NULL, NULL, NULL, NULL, '2026-06-17 13:10:38', NULL),
(10, 'PKT-1781682038-3-707', 150, '12x9', 'red', 'warehouse', '2026-06-17 07:40:39', NULL, NULL, NULL, NULL, NULL, '2026-06-17 13:10:39', NULL),
(11, 'PKT-1781692261-1-437', 120, '12x15', 'blue', 'dispatched', '2026-06-17 10:31:01', 1, NULL, NULL, NULL, NULL, NULL, NULL),
(12, 'PKT-1781692367-1-794', 120, '12x15', 'blue', 'dispatched', '2026-06-17 10:32:47', 1, NULL, NULL, NULL, NULL, NULL, NULL),
(13, 'PKT-1781692367-2-920', 120, '12x15', 'blue', 'dispatched', '2026-06-17 10:32:47', 1, NULL, NULL, NULL, NULL, NULL, NULL),
(14, 'PKT-1781692367-3-590', 120, '12x15', 'blue', 'dispatched', '2026-06-17 10:32:47', 1, NULL, NULL, NULL, NULL, NULL, NULL),
(15, 'PKT-1781692430-1-902', 120, '15x15', 'blue', 'warehouse', '2026-06-17 10:33:50', NULL, NULL, NULL, NULL, NULL, '2026-06-17 16:03:50', NULL),
(17, 'PKT-1781713036-1-743', 120, '15x15', 'pink', 'dispatched', '2026-06-17 16:17:16', 2, NULL, NULL, NULL, NULL, NULL, NULL),
(18, 'PKT-1781713036-2-621', 120, '15x15', 'pink', 'dispatched', '2026-06-17 16:17:16', 2, NULL, NULL, NULL, NULL, NULL, NULL),
(19, 'PKT-1781713036-3-968', 120, '15x15', 'pink', 'dispatched', '2026-06-17 16:17:16', 2, NULL, NULL, NULL, NULL, NULL, NULL),
(20, 'PKT-1781713036-4-723', 120, '15x15', 'pink', 'dispatched', '2026-06-17 16:17:16', 2, NULL, NULL, NULL, NULL, NULL, NULL),
(21, 'PKT-1781713036-5-775', 120, '15x15', 'pink', 'dispatched', '2026-06-17 16:17:16', 2, NULL, NULL, NULL, NULL, NULL, NULL),
(22, 'PKT-1781713036-6-334', 120, '15x15', 'pink', 'dispatched', '2026-06-17 16:17:16', 2, NULL, NULL, NULL, NULL, NULL, NULL),
(23, 'PKT-1781713036-7-445', 120, '15x15', 'pink', 'dispatched', '2026-06-17 16:17:16', 2, NULL, NULL, NULL, NULL, NULL, NULL),
(24, 'PKT-1781713036-8-230', 120, '15x15', 'pink', 'dispatched', '2026-06-17 16:17:16', 2, NULL, NULL, NULL, NULL, NULL, NULL),
(25, 'PKT-1781713036-9-565', 120, '15x15', 'pink', 'dispatched', '2026-06-17 16:17:16', 2, NULL, NULL, NULL, NULL, NULL, NULL),
(26, 'PKT-1781713036-10-321', 120, '15x15', 'pink', 'dispatched', '2026-06-17 16:17:16', 2, NULL, NULL, NULL, NULL, NULL, NULL),
(27, 'PKT-1781922571-1-639', 120, '12x12', 'res', 'warehouse', '2026-06-20 02:29:31', NULL, 'Essguard', 23.00, 'Tarpaulin', NULL, '2026-06-20 07:59:31', NULL),
(28, 'PKT-1781922571-2-834', 120, '12x12', 'res', 'warehouse', '2026-06-20 02:29:31', NULL, 'Essguard', 23.00, 'Tarpaulin', NULL, '2026-06-20 07:59:31', NULL),
(29, 'PKT-1781922571-3-518', 120, '12x12', 'res', 'warehouse', '2026-06-20 02:29:32', NULL, 'Essguard', 23.00, 'Tarpaulin', NULL, '2026-06-20 07:59:32', NULL),
(30, 'PKT-1781922571-4-313', 120, '12x12', 'res', 'warehouse', '2026-06-20 02:29:32', NULL, 'Essguard', 23.00, 'Tarpaulin', NULL, '2026-06-20 07:59:32', NULL),
(31, 'PKT-1781922571-5-397', 120, '12x12', 'res', 'warehouse', '2026-06-20 02:29:32', NULL, 'Essguard', 23.00, 'Tarpaulin', NULL, '2026-06-20 07:59:32', NULL),
(32, 'PKT-1783779040-1-255', 120, '12x12', 'blue', 'warehouse', '2026-07-11 14:10:40', NULL, 'Esslene', 22.00, 'Tarpaulin', NULL, NULL, NULL),
(33, 'PKT-1783779040-2-783', 120, '12x12', 'blue', 'warehouse', '2026-07-11 14:10:40', NULL, 'Esslene', 22.00, 'Tarpaulin', NULL, NULL, NULL),
(34, 'PKT-1783779040-3-616', 120, '12x12', 'blue', 'warehouse', '2026-07-11 14:10:40', NULL, 'Esslene', 22.00, 'Tarpaulin', NULL, NULL, NULL),
(35, 'PKT-1783779040-4-422', 120, '12x12', 'blue', 'warehouse', '2026-07-11 14:10:40', NULL, 'Esslene', 22.00, 'Tarpaulin', NULL, NULL, NULL),
(36, 'PKT-1783779040-5-309', 120, '12x12', 'blue', 'warehouse', '2026-07-11 14:10:40', NULL, 'Esslene', 22.00, 'Tarpaulin', NULL, NULL, NULL),
(37, 'PKT-1783779040-6-859', 120, '12x12', 'blue', 'warehouse', '2026-07-11 14:10:40', NULL, 'Esslene', 22.00, 'Tarpaulin', NULL, NULL, NULL),
(38, 'PKT-1783779040-7-667', 120, '12x12', 'blue', 'warehouse', '2026-07-11 14:10:40', NULL, 'Esslene', 22.00, 'Tarpaulin', NULL, NULL, NULL),
(39, 'PKT-1783779040-8-929', 120, '12x12', 'blue', 'warehouse', '2026-07-11 14:10:40', NULL, 'Esslene', 22.00, 'Tarpaulin', NULL, NULL, NULL),
(40, 'PKT-1783779040-9-397', 120, '12x12', 'blue', 'warehouse', '2026-07-11 14:10:40', NULL, 'Esslene', 22.00, 'Tarpaulin', NULL, NULL, NULL),
(41, 'PKT-1783779040-10-660', 120, '12x12', 'blue', 'warehouse', '2026-07-11 14:10:40', NULL, 'Esslene', 22.00, 'Tarpaulin', NULL, NULL, NULL),
(42, 'PKT-1783781737-1-347', 120, '15x9', 'purple', 'warehouse', '2026-07-11 14:55:37', NULL, 'Esslene', 22.00, 'Tarpaulin', '2026-07-11 21:28:36', '2026-07-11 21:28:36', NULL),
(43, 'PKT-1783781737-2-934', 120, '15x9', 'purple', 'warehouse', '2026-07-11 14:55:37', NULL, 'Esslene', 22.00, 'Tarpaulin', '2026-07-11 21:28:36', '2026-07-11 21:28:36', NULL),
(44, 'PKT-1783781737-3-672', 120, '15x9', 'purple', 'warehouse', '2026-07-11 14:55:37', NULL, 'Esslene', 22.00, 'Tarpaulin', '2026-07-11 21:28:36', '2026-07-11 21:28:36', NULL),
(45, 'PKT-1783781737-4-486', 120, '15x9', 'purple', 'warehouse', '2026-07-11 14:55:37', NULL, 'Esslene', 22.00, 'Tarpaulin', '2026-07-11 21:28:36', '2026-07-11 21:28:36', NULL),
(46, 'PKT-1783781737-5-694', 120, '15x9', 'purple', 'warehouse', '2026-07-11 14:55:37', NULL, 'Esslene', 22.00, 'Tarpaulin', '2026-07-11 21:28:36', '2026-07-11 21:28:36', NULL),
(47, 'PKT-1783781737-6-554', 120, '15x9', 'purple', 'warehouse', '2026-07-11 14:55:37', NULL, 'Esslene', 22.00, 'Tarpaulin', '2026-07-11 21:28:36', '2026-07-11 21:28:36', NULL),
(48, 'PKT-1783781737-7-278', 120, '15x9', 'purple', 'warehouse', '2026-07-11 14:55:37', NULL, 'Esslene', 22.00, 'Tarpaulin', '2026-07-11 21:28:36', '2026-07-11 21:28:36', NULL),
(49, 'PKT-1783781737-8-319', 120, '15x9', 'purple', 'warehouse', '2026-07-11 14:55:37', NULL, 'Esslene', 22.00, 'Tarpaulin', '2026-07-11 21:28:36', '2026-07-11 21:28:36', NULL),
(50, 'PKT-1783781737-9-885', 120, '15x9', 'purple', 'warehouse', '2026-07-11 14:55:37', NULL, 'Esslene', 22.00, 'Tarpaulin', '2026-07-11 21:28:36', '2026-07-11 21:28:36', NULL),
(51, 'PKT-1783781791-1-419', 120, '12x9', 'red', 'warehouse', '2026-07-11 14:56:31', NULL, 'Esslene', 22.00, 'Tarpaulin', '2026-07-11 21:28:36', '2026-07-11 21:28:36', NULL),
(52, 'PKT-1783785533-1-310', 150, '0x9', 'bl', '', '2026-07-11 15:58:53', NULL, 'Esslene', 33.00, 'Tarpaulin Roll', NULL, NULL, NULL),
(53, 'PKT-1783785533-2-489', 150, '0x9', 'bl', '', '2026-07-11 15:58:53', NULL, 'Esslene', 33.00, 'Tarpaulin Roll', NULL, NULL, NULL),
(54, 'PKT-1783785533-3-232', 150, '0x9', 'bl', '', '2026-07-11 15:58:53', NULL, 'Esslene', 33.00, 'Tarpaulin Roll', NULL, NULL, NULL),
(55, 'PKT-1783785533-4-431', 150, '0x9', 'bl', '', '2026-07-11 15:58:53', NULL, 'Esslene', 33.00, 'Tarpaulin Roll', NULL, NULL, NULL),
(56, 'PKT-1783785533-5-765', 150, '0x9', 'bl', '', '2026-07-11 15:58:54', NULL, 'Esslene', 33.00, 'Tarpaulin Roll', NULL, NULL, NULL),
(57, 'PKT-1783785533-6-127', 150, '0x9', 'bl', '', '2026-07-11 15:58:54', NULL, 'Esslene', 33.00, 'Tarpaulin Roll', NULL, NULL, NULL),
(58, 'PKT-1783785533-7-772', 150, '0x9', 'bl', '', '2026-07-11 15:58:54', NULL, 'Esslene', 33.00, 'Tarpaulin Roll', NULL, NULL, NULL),
(59, 'PKT-1783785533-8-811', 150, '0x9', 'bl', '', '2026-07-11 15:58:54', NULL, 'Esslene', 33.00, 'Tarpaulin Roll', NULL, NULL, NULL),
(60, 'PKT-1783785533-9-184', 150, '0x9', 'bl', '', '2026-07-11 15:58:54', NULL, 'Esslene', 33.00, 'Tarpaulin Roll', NULL, NULL, NULL),
(61, 'PKT-1783785533-10-806', 150, '0x9', 'bl', '', '2026-07-11 15:58:54', NULL, 'Esslene', 33.00, 'Tarpaulin Roll', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('manager','worker') NOT NULL DEFAULT 'worker'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `dispatch_items`
--
ALTER TABLE `dispatch_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_di_order` (`order_id`);

--
-- Indexes for table `dispatch_orders`
--
ALTER TABLE `dispatch_orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_dsp_status` (`status`),
  ADD KEY `idx_dsp_customer` (`customer_name`);

--
-- Indexes for table `packets`
--
ALTER TABLE `packets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `qr_id` (`qr_id`),
  ADD KEY `idx_pkt_status` (`status`),
  ADD KEY `idx_pkt_created` (`created_at`),
  ADD KEY `idx_pkt_qrid` (`qr_id`),
  ADD KEY `idx_pkt_dispatch_order` (`dispatch_order_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `dispatch_items`
--
ALTER TABLE `dispatch_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dispatch_orders`
--
ALTER TABLE `dispatch_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `packets`
--
ALTER TABLE `packets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=62;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `dispatch_items`
--
ALTER TABLE `dispatch_items`
  ADD CONSTRAINT `dispatch_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `dispatch_orders` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
