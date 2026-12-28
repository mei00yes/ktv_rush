-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 26, 2026 at 05:36 AM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ktv_rush`
--

-- --------------------------------------------------------

--
-- Table structure for table `amenities`
--

CREATE TABLE `amenities` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(80) NOT NULL,
  `icon` varchar(10) DEFAULT '★'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `amenities`
--

INSERT INTO `amenities` (`id`, `name`, `icon`) VALUES
(1, '4K Smart TV', 'TV'),
(2, 'Wireless Mics', 'MIC'),
(3, 'Surround Sound', 'SND'),
(4, 'Air Conditioning', 'AC'),
(5, 'Songbook Tablet', 'TAB'),
(6, 'LED Floor', 'LED'),
(7, 'Free Wi-Fi', 'WIFI'),
(8, 'Private Restroom', 'WC');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `actor_name` varchar(120) DEFAULT NULL,
  `actor_role` varchar(30) DEFAULT NULL,
  `action` varchar(80) NOT NULL,
  `entity` varchar(60) NOT NULL DEFAULT 'system',
  `entity_id` varchar(60) DEFAULT NULL,
  `detail` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `actor_name`, `actor_role`, `action`, `entity`, `entity_id`, `detail`, `created_at`) VALUES
(1, 1, 'Rico Dela Cruz', 'admin', 'SYSTEM_BOOTSTRAP', 'system', NULL, 'Imported KTV RUSH database schema and demo data.', '2026-12-17 12:16:59'),
(2, 2, 'Mika Santos', 'staff', 'SESSION_STARTED', 'booking', 'KTV-1003', 'Started room session for VIP-1.', '2026-12-23 11:46:59'),
(3, 1, 'Rico Dela Cruz', 'admin', 'ROOM_MAINTENANCE_OPENED', 'room', 'STD-3', 'Faulty microphone receiver.', '2026-12-23 07:16:59'),
(4, 2, 'Mika Santos', 'staff', 'PAYMENT_RECORDED', 'invoice', 'INV-2002', '1760.00 via gcash — receipt OR-3002.', '2026-12-22 14:16:59'),
(5, 4, 'Ana Reyes', 'client', 'USER_LOGIN', 'user', 'client@ktvrush.ph', 'Signed in as Client.', '2026-12-23 12:40:39'),
(6, 4, 'Ana Reyes', 'client', 'USER_LOGOUT', 'user', 'client@ktvrush.ph', NULL, '2026-12-23 12:41:32'),
(7, 1, 'Rico Dela Cruz', 'admin', 'USER_LOGIN', 'user', 'admin@ktvrush.ph', 'Signed in as System Administrator.', '2026-12-23 12:41:40'),
(8, 1, 'Rico Dela Cruz', 'admin', 'USER_LOGOUT', 'user', 'admin@ktvrush.ph', NULL, '2026-12-23 12:50:12'),
(9, 2, 'Mika Santos', 'staff', 'USER_LOGIN', 'user', 'staff@ktvrush.ph', 'Signed in as Staff.', '2026-12-23 12:50:16'),
(10, 2, 'Mika Santos', 'staff', 'USER_LOGOUT', 'user', 'staff@ktvrush.ph', NULL, '2026-12-23 13:08:19');

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(10) UNSIGNED NOT NULL,
  `reference` varchar(30) NOT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `room_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `guests` int(11) NOT NULL DEFAULT 2,
  `scheduled_start` datetime NOT NULL,
  `scheduled_end` datetime NOT NULL,
  `status` enum('pending','confirmed','checked_in','in_session','completed','cancelled') NOT NULL DEFAULT 'pending',
  `deposit_required` decimal(10,2) NOT NULL DEFAULT 0.00,
  `room_charge_estimate` decimal(10,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `confirmed_by` int(10) UNSIGNED DEFAULT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `checked_in_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `cancel_reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `reference`, `customer_id`, `room_id`, `category_id`, `guests`, `scheduled_start`, `scheduled_end`, `status`, `deposit_required`, `room_charge_estimate`, `notes`, `created_by`, `confirmed_by`, `confirmed_at`, `checked_in_at`, `completed_at`, `cancelled_at`, `cancel_reason`, `created_at`, `updated_at`) VALUES
(1, 'KTV-1001', 1, 1, 1, 4, '2026-12-20 20:16:59', '2026-12-20 23:16:59', 'completed', 450.00, 1500.00, NULL, 2, 2, '2026-12-19 20:16:59', '2026-12-20 20:16:59', '2026-12-20 23:16:59', NULL, NULL, '2026-12-23 12:16:59', '2026-12-23 12:16:59'),
(2, 'KTV-1002', 3, 5, 2, 8, '2026-12-22 20:16:59', '2026-12-22 22:16:59', 'completed', 480.00, 1600.00, NULL, 2, 2, '2026-12-21 20:16:59', '2026-12-22 20:16:59', '2026-12-22 22:46:59', NULL, NULL, '2026-12-23 12:16:59', '2026-12-23 12:16:59'),
(3, 'KTV-1003', 4, 8, 3, 12, '2026-12-23 19:46:59', '2026-12-23 23:16:59', 'in_session', 1080.00, 3600.00, 'Birthday celebration. Extra mics requested.', 2, 2, '2026-12-22 20:16:59', '2026-12-23 19:46:59', NULL, NULL, NULL, '2026-12-23 12:16:59', '2026-12-23 12:16:59'),
(4, 'KTV-1004', 1, 2, 1, 6, '2026-12-24 20:16:59', '2026-12-24 23:16:59', 'pending', 450.00, 1500.00, 'Requested microphone extension cable.', 4, NULL, NULL, NULL, NULL, NULL, NULL, '2026-12-23 12:16:59', '2026-12-23 12:16:59'),
(5, 'KTV-1005', 5, 6, 2, 9, '2026-12-24 01:16:59', '2026-12-24 04:16:59', 'confirmed', 720.00, 2400.00, NULL, 2, 2, '2026-12-22 20:16:59', NULL, NULL, NULL, NULL, '2026-12-23 12:16:59', '2026-12-23 12:16:59'),
(6, 'KTV-1006', 2, 7, 2, 6, '2026-12-24 03:16:59', '2026-12-24 05:16:59', 'pending', 480.00, 1600.00, NULL, 5, NULL, NULL, NULL, NULL, NULL, NULL, '2026-12-23 12:16:59', '2026-12-23 12:16:59'),
(7, 'KTV-1007', 1, 3, 1, 5, '2026-12-21 20:16:59', '2026-12-21 22:16:59', 'cancelled', 300.00, 1000.00, NULL, 4, NULL, NULL, NULL, NULL, '2026-12-21 08:16:59', 'Cancelled by customer more than 6 hours before the session. Deposit refunded in full.', '2026-12-23 12:16:59', '2026-12-23 12:16:59'),
(8, 'KTV-1008', 3, 10, 4, 26, '2026-12-18 20:16:59', '2026-12-19 00:16:59', 'completed', 2400.00, 8000.00, NULL, 1, 2, '2026-12-17 20:16:59', '2026-12-18 20:16:59', '2026-12-19 00:16:59', NULL, NULL, '2026-12-23 12:16:59', '2026-12-23 12:16:59'),
(9, 'KTV-1009', 2, 4, 1, 4, '2026-12-22 13:36:59', '2026-12-22 15:36:59', 'completed', 300.00, 1000.00, NULL, 2, 2, '2026-12-21 20:16:59', '2026-12-22 13:36:59', '2026-12-22 15:36:59', NULL, NULL, '2026-12-23 12:16:59', '2026-12-23 12:16:59'),
(10, 'KTV-1010', 4, 9, 3, 14, '2026-12-17 20:16:59', '2026-12-17 22:16:59', 'completed', 720.00, 2400.00, NULL, 2, 2, '2026-12-16 20:16:59', '2026-12-17 20:16:59', '2026-12-17 22:16:59', NULL, NULL, '2026-12-23 12:16:59', '2026-12-23 12:16:59');

-- --------------------------------------------------------

--
-- Table structure for table `booking_history`
--

CREATE TABLE `booking_history` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `status` varchar(30) NOT NULL,
  `note` text DEFAULT NULL,
  `changed_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `booking_history`
--

INSERT INTO `booking_history` (`id`, `booking_id`, `status`, `note`, `changed_by`, `created_at`) VALUES
(1, 1, 'pending', 'Booking created.', 2, '2026-12-19 12:16:59'),
(2, 1, 'confirmed', 'Deposit verified. Reservation confirmed.', 2, '2026-12-19 13:16:59'),
(3, 1, 'completed', 'Checked out. INV-2001 issued and fully paid.', 2, '2026-12-20 15:16:59'),
(4, 2, 'pending', 'Booking created.', 2, '2026-12-21 12:16:59'),
(5, 2, 'completed', 'Checked out. INV-2002 issued and fully paid.', 2, '2026-12-22 14:51:59'),
(6, 3, 'pending', 'Booking created.', 2, '2026-12-22 12:16:59'),
(7, 3, 'in_session', 'Room session started.', 2, '2026-12-23 11:46:59'),
(8, 4, 'pending', 'Booking created by client Ana Reyes.', 4, '2026-12-23 11:16:59'),
(9, 5, 'confirmed', 'Deposit verified. Reservation confirmed.', 2, '2026-12-22 12:16:59'),
(10, 7, 'cancelled', 'Cancelled by customer. Deposit refunded in full.', 2, '2026-12-21 00:16:59');

-- --------------------------------------------------------

--
-- Table structure for table `booking_payments`
--

CREATE TABLE `booking_payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `method` enum('cash','gcash','card','bank') NOT NULL DEFAULT 'cash',
  `type` enum('deposit','refund','settlement') NOT NULL DEFAULT 'deposit',
  `reference` varchar(60) DEFAULT NULL,
  `received_by` int(10) UNSIGNED DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `booking_payments`
--

INSERT INTO `booking_payments` (`id`, `booking_id`, `amount`, `method`, `type`, `reference`, `received_by`, `notes`, `created_at`) VALUES
(1, 1, 450.00, 'cash', 'deposit', 'DEP-KTV-1001', 2, NULL, '2026-12-19 12:16:59'),
(2, 2, 480.00, 'cash', 'deposit', 'DEP-KTV-1002', 2, NULL, '2026-12-21 12:16:59'),
(3, 3, 1080.00, 'cash', 'deposit', 'DEP-KTV-1003', 2, NULL, '2026-12-22 12:16:59'),
(4, 5, 720.00, 'cash', 'deposit', 'DEP-KTV-1005', 2, NULL, '2026-12-22 12:16:59'),
(5, 7, 300.00, 'cash', 'deposit', 'DEP-KTV-1007', 2, NULL, '2026-12-20 12:16:59'),
(6, 7, 300.00, 'cash', 'refund', 'REF-KTV-1007', 2, NULL, '2026-12-21 00:16:59'),
(7, 8, 2400.00, 'bank', 'deposit', 'DEP-KTV-1008', 2, NULL, '2026-12-17 12:16:59'),
(8, 9, 300.00, 'cash', 'deposit', 'DEP-KTV-1009', 2, NULL, '2026-12-21 12:16:59'),
(9, 10, 720.00, 'card', 'deposit', 'DEP-KTV-1010', 2, NULL, '2026-12-16 12:16:59');

-- --------------------------------------------------------

--
-- Table structure for table `booking_statuses`
--

CREATE TABLE `booking_statuses` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL,
  `name` varchar(60) NOT NULL,
  `tone` varchar(20) NOT NULL DEFAULT 'info',
  `sort_order` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `booking_statuses`
--

INSERT INTO `booking_statuses` (`id`, `code`, `name`, `tone`, `sort_order`) VALUES
(1, 'pending', 'Pending', 'warn', 1),
(2, 'confirmed', 'Confirmed', 'info', 2),
(3, 'checked_in', 'Checked In', 'info', 3),
(4, 'in_session', 'In Session', 'active', 4),
(5, 'completed', 'Completed', 'ok', 5),
(6, 'cancelled', 'Cancelled', 'bad', 6);

-- --------------------------------------------------------

--
-- Table structure for table `customer_profiles`
--

CREATE TABLE `customer_profiles` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `full_name` varchar(120) NOT NULL,
  `email` varchar(190) DEFAULT NULL,
  `phone` varchar(30) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customer_profiles`
--

INSERT INTO `customer_profiles` (`id`, `user_id`, `full_name`, `email`, `phone`, `address`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 4, 'Ana Reyes', 'client@ktvrush.ph', '0917-555-0104', '12 Mabini St., Makati', NULL, 1, '2026-12-23 12:16:59', '2026-12-23 12:16:59'),
(2, 5, 'Ben Cruz', 'ben@ktvrush.ph', '0917-555-0105', '48 Katipunan Ave., QC', NULL, 1, '2026-12-23 12:16:59', '2026-12-23 12:16:59'),
(3, NULL, 'Jessa Lim', 'jessa.lim@example.com', '0918-222-3344', NULL, 'Prefers Deluxe rooms.', 2, '2026-12-23 12:16:59', '2026-12-23 12:16:59'),
(4, NULL, 'Marco Tan', NULL, '0918-333-4455', NULL, 'Walk-in regular, Friday nights.', 2, '2026-12-23 12:16:59', '2026-12-23 12:16:59'),
(5, NULL, 'Kara Diaz', 'kara.diaz@example.com', '0918-444-5566', NULL, NULL, 2, '2026-12-23 12:16:59', '2026-12-23 12:16:59');

-- --------------------------------------------------------

--
-- Table structure for table `game_scores`
--

CREATE TABLE `game_scores` (
  `id` int(10) UNSIGNED NOT NULL,
  `player_name` varchar(20) NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `score` int(11) NOT NULL DEFAULT 0,
  `level` int(11) NOT NULL DEFAULT 1,
  `best_combo` int(11) NOT NULL DEFAULT 0,
  `accuracy` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `game_scores`
--

INSERT INTO `game_scores` (`id`, `player_name`, `user_id`, `score`, `level`, `best_combo`, `accuracy`, `created_at`) VALUES
(1, 'DJ MIKA', 2, 18450, 7, 23, 94, '2026-12-23 12:16:59'),
(2, 'RICO', 1, 12980, 5, 17, 88, '2026-12-23 12:16:59'),
(3, 'ANA', 4, 7420, 4, 11, 81, '2026-12-23 12:16:59'),
(4, 'JOMAR', 3, 5310, 3, 8, 76, '2026-12-23 12:16:59');

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

CREATE TABLE `invoices` (
  `id` int(10) UNSIGNED NOT NULL,
  `invoice_no` varchar(30) NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `room_charge` decimal(10,2) NOT NULL DEFAULT 0.00,
  `extension_charge` decimal(10,2) NOT NULL DEFAULT 0.00,
  `overtime_charge` decimal(10,2) NOT NULL DEFAULT 0.00,
  `fee_charge` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `tax` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `deposit_applied` decimal(10,2) NOT NULL DEFAULT 0.00,
  `balance_due` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('unpaid','partial','paid','void') NOT NULL DEFAULT 'unpaid',
  `notes` text DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `issued_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `invoices`
--

INSERT INTO `invoices` (`id`, `invoice_no`, `booking_id`, `room_charge`, `extension_charge`, `overtime_charge`, `fee_charge`, `discount`, `tax`, `total`, `deposit_applied`, `balance_due`, `status`, `notes`, `created_by`, `issued_at`, `updated_at`) VALUES
(1, 'INV-2001', 1, 1500.00, 0.00, 0.00, 0.00, 0.00, 180.00, 1680.00, 450.00, 0.00, 'paid', NULL, 2, '2026-12-20 15:16:59', '2026-12-23 12:16:59'),
(2, 'INV-2002', 2, 1600.00, 400.00, 0.00, 0.00, 0.00, 240.00, 2240.00, 480.00, 0.00, 'paid', NULL, 2, '2026-12-22 14:46:59', '2026-12-23 12:16:59'),
(3, 'INV-2003', 8, 8000.00, 0.00, 0.00, 0.00, 0.00, 960.00, 8960.00, 2400.00, 0.00, 'paid', NULL, 2, '2026-12-18 16:16:59', '2026-12-23 12:16:59'),
(4, 'INV-2004', 9, 1000.00, 0.00, 0.00, 0.00, 0.00, 120.00, 1120.00, 300.00, 620.00, 'partial', NULL, 2, '2026-12-22 07:36:59', '2026-12-23 12:16:59'),
(5, 'INV-2005', 10, 2400.00, 0.00, 0.00, 0.00, 100.00, 276.00, 2576.00, 720.00, 0.00, 'paid', NULL, 2, '2026-12-17 14:16:59', '2026-12-23 12:16:59');

-- --------------------------------------------------------

--
-- Table structure for table `invoice_items`
--

CREATE TABLE `invoice_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `invoice_id` int(10) UNSIGNED NOT NULL,
  `kind` enum('room','extension','overtime','fee','discount','tax') NOT NULL DEFAULT 'room',
  `description` varchar(255) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `invoice_items`
--

INSERT INTO `invoice_items` (`id`, `invoice_id`, `kind`, `description`, `quantity`, `unit_price`, `amount`) VALUES
(1, 1, 'room', 'Standard Room — room charge for STD-1', 1, 1500.00, 1500.00),
(2, 1, 'tax', 'Tax / VAT (12%)', 1, 180.00, 180.00),
(3, 2, 'room', 'Deluxe Room — room charge for DLX-1', 1, 1600.00, 1600.00),
(4, 2, 'extension', 'Session extension (30 min)', 1, 400.00, 400.00),
(5, 2, 'tax', 'Tax / VAT (12%)', 1, 240.00, 240.00),
(6, 3, 'room', 'Party Hall — room charge for PARTY-1', 1, 8000.00, 8000.00),
(7, 3, 'tax', 'Tax / VAT (12%)', 1, 960.00, 960.00),
(8, 4, 'room', 'Standard Room — room charge for STD-4', 1, 1000.00, 1000.00),
(9, 4, 'tax', 'Tax / VAT (12%)', 1, 120.00, 120.00),
(10, 5, 'room', 'VIP Suite — room charge for VIP-2', 1, 2400.00, 2400.00),
(11, 5, 'discount', 'Promotional discount', 1, -100.00, -100.00),
(12, 5, 'tax', 'Tax / VAT (12%)', 1, 276.00, 276.00);

-- --------------------------------------------------------

--
-- Table structure for table `operating_hours`
--

CREATE TABLE `operating_hours` (
  `id` int(10) UNSIGNED NOT NULL,
  `day_of_week` tinyint(4) NOT NULL COMMENT '0=Sunday .. 6=Saturday',
  `open_time` time NOT NULL DEFAULT '10:00:00',
  `close_time` time NOT NULL DEFAULT '02:00:00',
  `is_closed` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `operating_hours`
--

INSERT INTO `operating_hours` (`id`, `day_of_week`, `open_time`, `close_time`, `is_closed`) VALUES
(1, 0, '10:00:00', '02:00:00', 0),
(2, 1, '10:00:00', '02:00:00', 0),
(3, 2, '10:00:00', '02:00:00', 0),
(4, 3, '10:00:00', '02:00:00', 0),
(5, 4, '10:00:00', '02:00:00', 0),
(6, 5, '10:00:00', '04:00:00', 0),
(7, 6, '10:00:00', '04:00:00', 0);

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `receipt_no` varchar(30) NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `invoice_id` int(10) UNSIGNED DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `method` enum('cash','gcash','card','bank') NOT NULL DEFAULT 'cash',
  `tendered` decimal(10,2) NOT NULL DEFAULT 0.00,
  `change_due` decimal(10,2) NOT NULL DEFAULT 0.00,
  `received_by` int(10) UNSIGNED DEFAULT NULL,
  `is_void` tinyint(1) NOT NULL DEFAULT 0,
  `void_reason` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `receipt_no`, `booking_id`, `invoice_id`, `amount`, `method`, `tendered`, `change_due`, `received_by`, `is_void`, `void_reason`, `notes`, `paid_at`) VALUES
(1, 'OR-3001', 1, 1, 1230.00, 'cash', 1230.00, 0.00, 2, 0, NULL, NULL, '2026-12-20 15:19:59'),
(2, 'OR-3002', 2, 2, 1760.00, 'gcash', 1760.00, 0.00, 2, 0, NULL, NULL, '2026-12-22 14:49:59'),
(3, 'OR-3003', 8, 3, 6560.00, 'bank', 6560.00, 0.00, 2, 0, NULL, NULL, '2026-12-18 16:19:59'),
(4, 'OR-3004', 9, 4, 200.00, 'cash', 200.00, 0.00, 2, 0, NULL, NULL, '2026-12-22 07:39:59'),
(5, 'OR-3005', 10, 5, 1856.00, 'card', 1856.00, 0.00, 2, 0, NULL, NULL, '2026-12-17 14:19:59');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(20) NOT NULL,
  `name` varchar(60) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `code`, `name`, `description`, `created_at`) VALUES
(1, 'client', 'Client', 'Books rooms, views own invoices and manages own profile.', '2026-12-23 12:16:59'),
(2, 'staff', 'Staff', 'Front desk operations: bookings, check-in, sessions, billing.', '2026-12-23 12:16:59'),
(3, 'admin', 'System Administrator', 'Full system access including configuration and audit.', '2026-12-23 12:16:59');

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(20) NOT NULL,
  `name` varchar(80) NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `floor` varchar(10) DEFAULT '2F',
  `status` enum('available','occupied','cleaning','maintenance') NOT NULL DEFAULT 'available',
  `notes` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`id`, `code`, `name`, `category_id`, `floor`, `status`, `notes`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'STD-1', 'Standard 1', 1, '2F', 'available', NULL, 1, '2026-12-23 12:16:59', '2026-12-23 12:16:59'),
(2, 'STD-2', 'Standard 2', 1, '2F', 'available', NULL, 1, '2026-12-23 12:16:59', '2026-12-23 12:16:59'),
(3, 'STD-3', 'Standard 3', 1, '2F', 'maintenance', NULL, 1, '2026-12-23 12:16:59', '2026-12-23 12:16:59'),
(4, 'STD-4', 'Standard 4', 1, '2F', 'cleaning', NULL, 1, '2026-12-23 12:16:59', '2026-12-23 12:16:59'),
(5, 'DLX-1', 'Deluxe 1', 2, '3F', 'available', NULL, 1, '2026-12-23 12:16:59', '2026-12-23 12:16:59'),
(6, 'DLX-2', 'Deluxe 2', 2, '3F', 'available', NULL, 1, '2026-12-23 12:16:59', '2026-12-23 12:16:59'),
(7, 'DLX-3', 'Deluxe 3', 2, '3F', 'available', NULL, 1, '2026-12-23 12:16:59', '2026-12-23 12:16:59'),
(8, 'VIP-1', 'VIP Suite 1', 3, '4F', 'occupied', NULL, 1, '2026-12-23 12:16:59', '2026-12-23 12:16:59'),
(9, 'VIP-2', 'VIP Suite 2', 3, '4F', 'available', NULL, 1, '2026-12-23 12:16:59', '2026-12-23 12:16:59'),
(10, 'PARTY-1', 'Party Hall', 4, '5F', 'available', NULL, 1, '2026-12-23 12:16:59', '2026-12-23 12:16:59');

-- --------------------------------------------------------

--
-- Table structure for table `room_amenities`
--

CREATE TABLE `room_amenities` (
  `room_id` int(10) UNSIGNED NOT NULL,
  `amenity_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `room_amenities`
--

INSERT INTO `room_amenities` (`room_id`, `amenity_id`) VALUES
(1, 1),
(1, 2),
(1, 4),
(1, 7),
(2, 1),
(2, 2),
(2, 4),
(2, 7),
(3, 1),
(3, 2),
(3, 4),
(3, 7),
(4, 1),
(4, 2),
(4, 4),
(4, 7),
(5, 1),
(5, 2),
(5, 3),
(5, 4),
(5, 5),
(5, 7),
(6, 1),
(6, 2),
(6, 3),
(6, 4),
(6, 5),
(6, 7),
(7, 1),
(7, 2),
(7, 3),
(7, 4),
(7, 5),
(7, 7),
(8, 1),
(8, 2),
(8, 3),
(8, 4),
(8, 5),
(8, 7),
(8, 8),
(9, 1),
(9, 2),
(9, 3),
(9, 4),
(9, 5),
(9, 7),
(9, 8),
(10, 1),
(10, 2),
(10, 3),
(10, 4),
(10, 6),
(10, 7),
(10, 8);

-- --------------------------------------------------------

--
-- Table structure for table `room_categories`
--

CREATE TABLE `room_categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(20) NOT NULL,
  `name` varchar(80) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `capacity` int(11) NOT NULL DEFAULT 4,
  `hourly_rate` decimal(10,2) NOT NULL DEFAULT 0.00,
  `extension_rate` decimal(10,2) NOT NULL DEFAULT 0.00,
  `min_hours` int(11) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `room_categories`
--

INSERT INTO `room_categories` (`id`, `code`, `name`, `description`, `capacity`, `hourly_rate`, `extension_rate`, `min_hours`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'STD', 'Standard Room', 'Cozy room for small groups.', 6, 500.00, 250.00, 1, 1, '2026-12-23 12:16:59', '2026-12-23 12:16:59'),
(2, 'DLX', 'Deluxe Room', 'Bigger screen and premium audio.', 10, 800.00, 400.00, 1, 1, '2026-12-23 12:16:59', '2026-12-23 12:16:59'),
(3, 'VIP', 'VIP Suite', 'Private suite with lounge seating.', 16, 1200.00, 600.00, 2, 1, '2026-12-23 12:16:59', '2026-12-23 12:16:59'),
(4, 'PARTY', 'Party Hall', 'Large hall for parties and events.', 30, 2000.00, 1000.00, 2, 1, '2026-12-23 12:16:59', '2026-12-23 12:16:59');

-- --------------------------------------------------------

--
-- Table structure for table `room_maintenance`
--

CREATE TABLE `room_maintenance` (
  `id` int(10) UNSIGNED NOT NULL,
  `room_id` int(10) UNSIGNED NOT NULL,
  `reason` varchar(255) NOT NULL,
  `status` enum('open','resolved') NOT NULL DEFAULT 'open',
  `reported_by` int(10) UNSIGNED DEFAULT NULL,
  `resolved_by` int(10) UNSIGNED DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT current_timestamp(),
  `resolved_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `room_maintenance`
--

INSERT INTO `room_maintenance` (`id`, `room_id`, `reason`, `status`, `reported_by`, `resolved_by`, `started_at`, `resolved_at`, `notes`) VALUES
(1, 3, 'Faulty microphone receiver — replacement ordered.', 'open', 3, NULL, '2026-12-23 07:16:59', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `room_sessions`
--

CREATE TABLE `room_sessions` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `room_id` int(10) UNSIGNED NOT NULL,
  `started_at` datetime NOT NULL,
  `scheduled_end_at` datetime NOT NULL,
  `ended_at` datetime DEFAULT NULL,
  `status` enum('active','ended') NOT NULL DEFAULT 'active',
  `opened_by` int(10) UNSIGNED DEFAULT NULL,
  `closed_by` int(10) UNSIGNED DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `room_sessions`
--

INSERT INTO `room_sessions` (`id`, `booking_id`, `room_id`, `started_at`, `scheduled_end_at`, `ended_at`, `status`, `opened_by`, `closed_by`, `notes`, `created_at`) VALUES
(1, 1, 1, '2026-12-20 20:16:59', '2026-12-20 23:16:59', '2026-12-20 23:16:59', 'ended', 2, 2, NULL, '2026-12-23 12:16:59'),
(2, 2, 5, '2026-12-22 20:16:59', '2026-12-22 22:46:59', '2026-12-22 22:46:59', 'ended', 2, 2, NULL, '2026-12-23 12:16:59'),
(3, 3, 8, '2026-12-23 19:46:59', '2026-12-23 23:16:59', NULL, 'active', 2, NULL, NULL, '2026-12-23 12:16:59'),
(4, 8, 10, '2026-12-18 20:16:59', '2026-12-19 00:16:59', '2026-12-19 00:16:59', 'ended', 2, 2, NULL, '2026-12-23 12:16:59'),
(5, 9, 4, '2026-12-22 13:36:59', '2026-12-22 15:36:59', '2026-12-22 15:36:59', 'ended', 2, 2, NULL, '2026-12-23 12:16:59'),
(6, 10, 9, '2026-12-17 20:16:59', '2026-12-17 22:16:59', '2026-12-17 22:16:59', 'ended', 2, 2, NULL, '2026-12-23 12:16:59');

-- --------------------------------------------------------

--
-- Table structure for table `session_extensions`
--

CREATE TABLE `session_extensions` (
  `id` int(10) UNSIGNED NOT NULL,
  `session_id` int(10) UNSIGNED NOT NULL,
  `minutes` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `approved_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `session_extensions`
--

INSERT INTO `session_extensions` (`id`, `session_id`, `minutes`, `amount`, `note`, `approved_by`, `created_at`) VALUES
(1, 2, 30, 400.00, 'Extension approved at front desk.', 2, '2026-12-22 14:16:59');

-- --------------------------------------------------------

--
-- Table structure for table `session_rates`
--

CREATE TABLE `session_rates` (
  `id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `label` varchar(80) NOT NULL,
  `minutes` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `session_rates`
--

INSERT INTO `session_rates` (`id`, `category_id`, `label`, `minutes`, `price`, `is_active`) VALUES
(1, 1, '30 min extension', 30, 250.00, 1),
(2, 1, '60 min extension', 60, 475.00, 1),
(3, 2, '30 min extension', 30, 400.00, 1),
(4, 2, '60 min extension', 60, 760.00, 1),
(5, 3, '30 min extension', 30, 600.00, 1),
(6, 3, '60 min extension', 60, 1140.00, 1),
(7, 4, '30 min extension', 30, 1000.00, 1),
(8, 4, '60 min extension', 60, 1900.00, 1);

-- --------------------------------------------------------

--
-- Table structure for table `staff_profiles`
--

CREATE TABLE `staff_profiles` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `employee_no` varchar(30) DEFAULT NULL,
  `position` varchar(80) DEFAULT NULL,
  `shift` varchar(80) DEFAULT NULL,
  `hired_at` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `staff_profiles`
--

INSERT INTO `staff_profiles` (`id`, `user_id`, `employee_no`, `position`, `shift`, `hired_at`, `notes`, `created_at`) VALUES
(1, 1, 'EMP-0001', 'System Administrator', 'Business hours', '2023-02-01', NULL, '2026-12-23 12:16:59'),
(2, 2, 'EMP-0002', 'Front Desk Supervisor', 'Opening (10:00-18:00)', '2023-06-15', NULL, '2026-12-23 12:16:59'),
(3, 3, 'EMP-0003', 'Front Desk Associate', 'Closing (18:00-02:00)', '2024-01-08', NULL, '2026-12-23 12:16:59');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `key` varchar(60) NOT NULL,
  `value` text NOT NULL,
  `label` varchar(120) NOT NULL,
  `group_name` varchar(40) NOT NULL DEFAULT 'general',
  `description` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`key`, `value`, `label`, `group_name`, `description`, `updated_at`) VALUES
('booking_hold_minutes', '120', 'Pending booking hold (minutes)', 'booking', 'Unconfirmed bookings auto-expire after this window.', '2026-12-23 12:16:59'),
('business_address', 'Unit 2, Melody Arcade, Makati City', 'Business address', 'business', '', '2026-12-23 12:16:59'),
('business_name', 'KTV RUSH', 'Business name', 'business', 'Shown on invoices and receipts.', '2026-12-23 12:16:59'),
('cancellation_fee_percent', '50', 'Late cancellation fee (%)', 'policy', 'Percent of deposit retained for late cancellations.', '2026-12-23 12:16:59'),
('cancellation_window_hours', '6', 'Free cancellation window (hours)', 'policy', 'Cancellations at least this many hours before start are fully refundable.', '2026-12-23 12:16:59'),
('currency_symbol', '₱', 'Currency symbol', 'business', '', '2026-12-23 12:16:59'),
('default_closing_time', '02:00', 'Default closing time', 'operations', '', '2026-12-23 12:16:59'),
('default_opening_time', '10:00', 'Default opening time', 'operations', '', '2026-12-23 12:16:59'),
('deposit_percent', '30', 'Required deposit (%)', 'booking', 'Percent of estimated room charge collected as deposit.', '2026-12-23 12:16:59'),
('grace_minutes', '5', 'Overtime grace period (minutes)', 'billing', '', '2026-12-23 12:16:59'),
('max_booking_hours', '12', 'Maximum booking duration (hours)', 'booking', '', '2026-12-23 12:16:59'),
('min_advance_minutes', '30', 'Minimum lead time (minutes)', 'booking', 'Clients only; staff walk-ins may book for now.', '2026-12-23 12:16:59'),
('min_booking_hours', '1', 'Minimum booking duration (hours)', 'booking', '', '2026-12-23 12:16:59'),
('min_deposit', '300.00', 'Minimum deposit', 'booking', 'Deposit floor in pesos.', '2026-12-23 12:16:59'),
('overtime_increment_minutes', '30', 'Overtime billing increment (minutes)', 'billing', '', '2026-12-23 12:16:59'),
('require_deposit_before_confirm', '1', 'Require deposit before confirm', 'booking', '1 = deposit must be recorded before staff can confirm.', '2026-12-23 12:16:59'),
('service_charge_percent', '0', 'Service charge (%)', 'billing', '', '2026-12-23 12:16:59'),
('tax_percent', '12', 'Tax / VAT (%)', 'billing', 'Applied on room, extension and overtime charges.', '2026-12-23 12:16:59');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `role_id` int(10) UNSIGNED NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `password_hash`, `full_name`, `phone`, `role_id`, `is_active`, `last_login_at`, `created_at`, `updated_at`) VALUES
(1, 'admin@ktvrush.ph', '$2y$12$71pIp5MohVrgPgEUAKEz/.Rig66tTI2R25VzGj6meRpvRs2GKZ2C2', 'Rico Dela Cruz', '0917-555-0101', 3, 1, '2026-12-23 20:41:40', '2026-12-23 12:16:59', '2026-12-23 12:41:40'),
(2, 'staff@ktvrush.ph', '$2y$12$bz8ftXIBWoEx0H608HN9DO3t23uwFzyfpCR2ACPazytIpXAJ4Uh7q', 'Mika Santos', '0917-555-0102', 2, 1, '2026-12-23 20:50:16', '2026-12-23 12:16:59', '2026-12-23 12:50:16'),
(3, 'staff2@ktvrush.ph', '$2y$12$0G6XSMViFRauzTTzGG4PpeJN8iYo8WcUfaUNHUsh/t.5mWZkBQ3dS', 'Jomar Villanueva', '0917-555-0103', 2, 1, NULL, '2026-12-23 12:16:59', '2026-12-23 12:17:44'),
(4, 'client@ktvrush.ph', '$2y$12$1NEGVtmhIz8S1KJdUxU.3.0N02ixXwN6Ke.ifAoC.qXmNL4osH62u', 'Ana Reyes', '0917-555-0104', 1, 1, '2026-12-23 20:40:39', '2026-12-23 12:16:59', '2026-12-23 12:40:39'),
(5, 'ben@ktvrush.ph', '$2y$12$1shCfw9LNmopbVWv4KnSbO9eQiBrxa0hmG6sTYUe86JCTFDikcxzW', 'Ben Cruz', '0917-555-0105', 1, 1, NULL, '2026-12-23 12:16:59', '2026-12-23 12:17:45');

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_booking_report`
-- (See below for the actual view)
--
CREATE TABLE `vw_booking_report` (
`booking_id` int(10) unsigned
,`reference` varchar(30)
,`customer_name` varchar(120)
,`customer_phone` varchar(30)
,`category_name` varchar(80)
,`room_code` varchar(20)
,`room_name` varchar(80)
,`guests` int(11)
,`scheduled_start` datetime
,`scheduled_end` datetime
,`booked_hours` decimal(23,2)
,`status` enum('pending','confirmed','checked_in','in_session','completed','cancelled')
,`deposit_required` decimal(10,2)
,`deposit_paid` decimal(32,2)
,`invoice_total` decimal(10,2)
,`balance_due` decimal(10,2)
,`invoice_status` varchar(10)
,`created_by` varchar(120)
,`booking_date` date
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_booking_status_summary`
-- (See below for the actual view)
--
CREATE TABLE `vw_booking_status_summary` (
`status` enum('pending','confirmed','checked_in','in_session','completed','cancelled')
,`status_name` varchar(60)
,`booking_count` bigint(21)
,`estimated_room_charge` decimal(32,2)
,`invoiced_total` decimal(32,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_customer_booking_history`
-- (See below for the actual view)
--
CREATE TABLE `vw_customer_booking_history` (
`customer_id` int(10) unsigned
,`customer_name` varchar(120)
,`customer_phone` varchar(30)
,`customer_email` varchar(190)
,`registered_account` int(1)
,`total_bookings` bigint(21)
,`completed_bookings` decimal(23,0)
,`cancelled_bookings` decimal(23,0)
,`total_spend` decimal(32,2)
,`last_booking_start` datetime
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_payment_report`
-- (See below for the actual view)
--
CREATE TABLE `vw_payment_report` (
`payment_id` int(10) unsigned
,`receipt_no` varchar(60)
,`booking_reference` varchar(30)
,`customer_name` varchar(120)
,`amount` decimal(10,2)
,`method` varchar(5)
,`paid_at` timestamp /* mariadb-5.3 */
,`received_by` varchar(120)
,`payment_state` varchar(6)
,`payment_source` varchar(18)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_revenue_report`
-- (See below for the actual view)
--
CREATE TABLE `vw_revenue_report` (
`report_date` date
,`invoice_count` bigint(21)
,`room_charge` decimal(32,2)
,`extension_charge` decimal(32,2)
,`overtime_charge` decimal(32,2)
,`service_charge` decimal(32,2)
,`discount` decimal(32,2)
,`tax` decimal(32,2)
,`invoiced_total` decimal(32,2)
,`collected_payments` decimal(32,2)
,`deposits_collected` decimal(32,2)
,`outstanding_balance` decimal(32,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_room_utilization`
-- (See below for the actual view)
--
CREATE TABLE `vw_room_utilization` (
`room_id` int(10) unsigned
,`room_code` varchar(20)
,`room_name` varchar(80)
,`category_name` varchar(80)
,`current_status` enum('available','occupied','cleaning','maintenance')
,`session_count` bigint(21)
,`session_minutes` decimal(42,0)
,`session_hours` decimal(45,2)
,`open_maintenance` bigint(21)
,`invoiced_total` decimal(32,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_staff_operations`
-- (See below for the actual view)
--
CREATE TABLE `vw_staff_operations` (
`user_id` int(10) unsigned
,`staff_name` varchar(120)
,`role_name` varchar(60)
,`bookings_created` bigint(21)
,`bookings_confirmed` bigint(21)
,`invoices_issued` bigint(21)
,`payments_received` bigint(21)
,`collected_total` decimal(32,2)
,`deposits_recorded` decimal(32,2)
,`sessions_opened` bigint(21)
,`last_login_at` datetime
);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `amenities`
--
ALTER TABLE `amenities`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_audit_created` (`created_at`),
  ADD KEY `idx_audit_action` (`action`),
  ADD KEY `fk_audit_user` (`user_id`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reference` (`reference`),
  ADD KEY `idx_bookings_room_window` (`room_id`,`scheduled_start`,`scheduled_end`),
  ADD KEY `idx_bookings_customer` (`customer_id`),
  ADD KEY `idx_bookings_status` (`status`),
  ADD KEY `idx_bookings_start` (`scheduled_start`),
  ADD KEY `fk_bookings_category` (`category_id`),
  ADD KEY `fk_bookings_creator` (`created_by`),
  ADD KEY `fk_bookings_confirmer` (`confirmed_by`);

--
-- Indexes for table `booking_history`
--
ALTER TABLE `booking_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_history_booking` (`booking_id`),
  ADD KEY `fk_history_user` (`changed_by`);

--
-- Indexes for table `booking_payments`
--
ALTER TABLE `booking_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_bp_booking` (`booking_id`),
  ADD KEY `fk_bp_user` (`received_by`);

--
-- Indexes for table `booking_statuses`
--
ALTER TABLE `booking_statuses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `customer_profiles`
--
ALTER TABLE `customer_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD KEY `idx_customers_phone` (`phone`),
  ADD KEY `idx_customers_name` (`full_name`),
  ADD KEY `fk_customer_creator` (`created_by`);

--
-- Indexes for table `game_scores`
--
ALTER TABLE `game_scores`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_game_scores` (`score`),
  ADD KEY `fk_game_user` (`user_id`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_no` (`invoice_no`),
  ADD KEY `idx_invoices_booking` (`booking_id`),
  ADD KEY `idx_invoices_status` (`status`),
  ADD KEY `fk_invoices_creator` (`created_by`);

--
-- Indexes for table `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_items_invoice` (`invoice_id`);

--
-- Indexes for table `operating_hours`
--
ALTER TABLE `operating_hours`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `day_of_week` (`day_of_week`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `receipt_no` (`receipt_no`),
  ADD KEY `idx_payments_booking` (`booking_id`),
  ADD KEY `idx_payments_invoice` (`invoice_id`),
  ADD KEY `fk_payments_user` (`received_by`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `idx_rooms_category` (`category_id`),
  ADD KEY `idx_rooms_status` (`status`);

--
-- Indexes for table `room_amenities`
--
ALTER TABLE `room_amenities`
  ADD PRIMARY KEY (`room_id`,`amenity_id`),
  ADD KEY `fk_ra_amenity` (`amenity_id`);

--
-- Indexes for table `room_categories`
--
ALTER TABLE `room_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `room_maintenance`
--
ALTER TABLE `room_maintenance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_maintenance_room` (`room_id`),
  ADD KEY `fk_maint_reporter` (`reported_by`),
  ADD KEY `fk_maint_resolver` (`resolved_by`);

--
-- Indexes for table `room_sessions`
--
ALTER TABLE `room_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sessions_booking` (`booking_id`),
  ADD KEY `idx_sessions_status` (`status`),
  ADD KEY `fk_sessions_room` (`room_id`),
  ADD KEY `fk_sessions_opener` (`opened_by`),
  ADD KEY `fk_sessions_closer` (`closed_by`);

--
-- Indexes for table `session_extensions`
--
ALTER TABLE `session_extensions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_extensions_session` (`session_id`),
  ADD KEY `fk_ext_user` (`approved_by`);

--
-- Indexes for table `session_rates`
--
ALTER TABLE `session_rates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_rates_category` (`category_id`);

--
-- Indexes for table `staff_profiles`
--
ALTER TABLE `staff_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `employee_no` (`employee_no`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_users_role` (`role_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `amenities`
--
ALTER TABLE `amenities`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `booking_history`
--
ALTER TABLE `booking_history`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `booking_payments`
--
ALTER TABLE `booking_payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `booking_statuses`
--
ALTER TABLE `booking_statuses`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `customer_profiles`
--
ALTER TABLE `customer_profiles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `game_scores`
--
ALTER TABLE `game_scores`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `invoice_items`
--
ALTER TABLE `invoice_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `operating_hours`
--
ALTER TABLE `operating_hours`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `room_categories`
--
ALTER TABLE `room_categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `room_maintenance`
--
ALTER TABLE `room_maintenance`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `room_sessions`
--
ALTER TABLE `room_sessions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `session_extensions`
--
ALTER TABLE `session_extensions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `session_rates`
--
ALTER TABLE `session_rates`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `staff_profiles`
--
ALTER TABLE `staff_profiles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

-- --------------------------------------------------------

--
-- Structure for view `vw_booking_report`
--
DROP TABLE IF EXISTS `vw_booking_report`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_booking_report`  AS SELECT `b`.`id` AS `booking_id`, `b`.`reference` AS `reference`, `cp`.`full_name` AS `customer_name`, `cp`.`phone` AS `customer_phone`, `rc`.`name` AS `category_name`, `r`.`code` AS `room_code`, `r`.`name` AS `room_name`, `b`.`guests` AS `guests`, `b`.`scheduled_start` AS `scheduled_start`, `b`.`scheduled_end` AS `scheduled_end`, round(timestampdiff(MINUTE,`b`.`scheduled_start`,`b`.`scheduled_end`) / 60,2) AS `booked_hours`, `b`.`status` AS `status`, `b`.`deposit_required` AS `deposit_required`, coalesce((select sum(case when `bp`.`type` = 'refund' then -`bp`.`amount` else `bp`.`amount` end) from `booking_payments` `bp` where `bp`.`booking_id` = `b`.`id`),0) AS `deposit_paid`, coalesce((select `i`.`total` from `invoices` `i` where `i`.`booking_id` = `b`.`id` order by `i`.`id` desc limit 1),0) AS `invoice_total`, coalesce((select `i`.`balance_due` from `invoices` `i` where `i`.`booking_id` = `b`.`id` order by `i`.`id` desc limit 1),0) AS `balance_due`, coalesce((select `i`.`status` from `invoices` `i` where `i`.`booking_id` = `b`.`id` order by `i`.`id` desc limit 1),'no invoice') AS `invoice_status`, `u`.`full_name` AS `created_by`, cast(`b`.`created_at` as date) AS `booking_date` FROM ((((`bookings` `b` join `customer_profiles` `cp` on(`cp`.`id` = `b`.`customer_id`)) join `rooms` `r` on(`r`.`id` = `b`.`room_id`)) join `room_categories` `rc` on(`rc`.`id` = `b`.`category_id`)) left join `users` `u` on(`u`.`id` = `b`.`created_by`)) ;

-- --------------------------------------------------------

--
-- Structure for view `vw_booking_status_summary`
--
DROP TABLE IF EXISTS `vw_booking_status_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_booking_status_summary`  AS SELECT `b`.`status` AS `status`, coalesce(`bs`.`name`,`b`.`status`) AS `status_name`, count(0) AS `booking_count`, coalesce(sum(`b`.`room_charge_estimate`),0) AS `estimated_room_charge`, coalesce(sum((select `i`.`total` from `invoices` `i` where `i`.`booking_id` = `b`.`id` order by `i`.`id` desc limit 1)),0) AS `invoiced_total` FROM (`bookings` `b` left join `booking_statuses` `bs` on(`bs`.`code` = `b`.`status`)) GROUP BY `b`.`status`, `bs`.`name` ;

-- --------------------------------------------------------

--
-- Structure for view `vw_customer_booking_history`
--
DROP TABLE IF EXISTS `vw_customer_booking_history`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_customer_booking_history`  AS SELECT `cp`.`id` AS `customer_id`, `cp`.`full_name` AS `customer_name`, `cp`.`phone` AS `customer_phone`, coalesce(`cp`.`email`,'—') AS `customer_email`, `cp`.`user_id` is not null AS `registered_account`, count(`b`.`id`) AS `total_bookings`, sum(case when `b`.`status` = 'completed' then 1 else 0 end) AS `completed_bookings`, sum(case when `b`.`status` = 'cancelled' then 1 else 0 end) AS `cancelled_bookings`, coalesce(sum((select `i`.`total` from `invoices` `i` where `i`.`booking_id` = `b`.`id` and `i`.`status` <> 'void' order by `i`.`id` desc limit 1)),0) AS `total_spend`, max(`b`.`scheduled_start`) AS `last_booking_start` FROM (`customer_profiles` `cp` left join `bookings` `b` on(`b`.`customer_id` = `cp`.`id`)) GROUP BY `cp`.`id`, `cp`.`full_name`, `cp`.`phone`, `cp`.`email`, `cp`.`user_id` ;

-- --------------------------------------------------------

--
-- Structure for view `vw_payment_report`
--
DROP TABLE IF EXISTS `vw_payment_report`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_payment_report`  AS SELECT `p`.`id` AS `payment_id`, `p`.`receipt_no` AS `receipt_no`, `b`.`reference` AS `booking_reference`, `cp`.`full_name` AS `customer_name`, `p`.`amount` AS `amount`, `p`.`method` AS `method`, `p`.`paid_at` AS `paid_at`, `u`.`full_name` AS `received_by`, CASE WHEN `p`.`is_void` = 1 THEN 'void' ELSE 'posted' END AS `payment_state`, 'invoice payment' AS `payment_source` FROM (((`payments` `p` join `bookings` `b` on(`b`.`id` = `p`.`booking_id`)) join `customer_profiles` `cp` on(`cp`.`id` = `b`.`customer_id`)) left join `users` `u` on(`u`.`id` = `p`.`received_by`))union all select `bp`.`id` AS `id`,coalesce(`bp`.`reference`,'DEPOSIT') AS `COALESCE(bp.reference,'DEPOSIT')`,`b`.`reference` AS `reference`,`cp`.`full_name` AS `full_name`,case when `bp`.`type` = 'refund' then -`bp`.`amount` else `bp`.`amount` end AS `CASE WHEN bp.type='refund' THEN -bp.amount ELSE bp.amount END`,`bp`.`method` AS `method`,`bp`.`created_at` AS `created_at`,`u`.`full_name` AS `full_name`,'posted' AS `posted`,concat('booking ',`bp`.`type`) AS `CONCAT('booking ', bp.type)` from (((`booking_payments` `bp` join `bookings` `b` on(`b`.`id` = `bp`.`booking_id`)) join `customer_profiles` `cp` on(`cp`.`id` = `b`.`customer_id`)) left join `users` `u` on(`u`.`id` = `bp`.`received_by`))  ;

-- --------------------------------------------------------

--
-- Structure for view `vw_revenue_report`
--
DROP TABLE IF EXISTS `vw_revenue_report`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_revenue_report`  AS SELECT `d`.`report_date` AS `report_date`, coalesce(`i`.`invoice_count`,0) AS `invoice_count`, coalesce(`i`.`room_charge`,0) AS `room_charge`, coalesce(`i`.`extension_charge`,0) AS `extension_charge`, coalesce(`i`.`overtime_charge`,0) AS `overtime_charge`, coalesce(`i`.`fee_charge`,0) AS `service_charge`, coalesce(`i`.`discount`,0) AS `discount`, coalesce(`i`.`tax`,0) AS `tax`, coalesce(`i`.`total`,0) AS `invoiced_total`, coalesce(`p`.`collected`,0) AS `collected_payments`, coalesce(`dep`.`deposits`,0) AS `deposits_collected`, coalesce(`i`.`balance_due`,0) AS `outstanding_balance` FROM ((((select cast(`invoices`.`issued_at` as date) AS `report_date` from `invoices` where `invoices`.`status` <> 'void' union select cast(`payments`.`paid_at` as date) AS `DATE(paid_at)` from `payments` where `payments`.`is_void` = 0 union select cast(`booking_payments`.`created_at` as date) AS `DATE(created_at)` from `booking_payments`) `d` left join (select cast(`invoices`.`issued_at` as date) AS `report_date`,count(0) AS `invoice_count`,sum(`invoices`.`room_charge`) AS `room_charge`,sum(`invoices`.`extension_charge`) AS `extension_charge`,sum(`invoices`.`overtime_charge`) AS `overtime_charge`,sum(`invoices`.`fee_charge`) AS `fee_charge`,sum(`invoices`.`discount`) AS `discount`,sum(`invoices`.`tax`) AS `tax`,sum(`invoices`.`total`) AS `total`,sum(`invoices`.`balance_due`) AS `balance_due` from `invoices` where `invoices`.`status` <> 'void' group by cast(`invoices`.`issued_at` as date)) `i` on(`i`.`report_date` = `d`.`report_date`)) left join (select cast(`payments`.`paid_at` as date) AS `report_date`,sum(`payments`.`amount`) AS `collected` from `payments` where `payments`.`is_void` = 0 group by cast(`payments`.`paid_at` as date)) `p` on(`p`.`report_date` = `d`.`report_date`)) left join (select cast(`booking_payments`.`created_at` as date) AS `report_date`,sum(case when `booking_payments`.`type` = 'refund' then -`booking_payments`.`amount` else `booking_payments`.`amount` end) AS `deposits` from `booking_payments` group by cast(`booking_payments`.`created_at` as date)) `dep` on(`dep`.`report_date` = `d`.`report_date`)) ;

-- --------------------------------------------------------

--
-- Structure for view `vw_room_utilization`
--
DROP TABLE IF EXISTS `vw_room_utilization`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_room_utilization`  AS SELECT `r`.`id` AS `room_id`, `r`.`code` AS `room_code`, `r`.`name` AS `room_name`, `rc`.`name` AS `category_name`, `r`.`status` AS `current_status`, count(distinct `rs`.`id`) AS `session_count`, coalesce(sum(timestampdiff(MINUTE,`rs`.`started_at`,coalesce(`rs`.`ended_at`,current_timestamp()))),0) AS `session_minutes`, round(coalesce(sum(timestampdiff(MINUTE,`rs`.`started_at`,coalesce(`rs`.`ended_at`,current_timestamp()))) / 60,0),2) AS `session_hours`, (select count(0) from `room_maintenance` `m` where `m`.`room_id` = `r`.`id` and `m`.`status` = 'open') AS `open_maintenance`, coalesce((select sum(`i`.`total`) from (`invoices` `i` join `bookings` `b2` on(`b2`.`id` = `i`.`booking_id`)) where `b2`.`room_id` = `r`.`id` and `i`.`status` <> 'void'),0) AS `invoiced_total` FROM ((`rooms` `r` join `room_categories` `rc` on(`rc`.`id` = `r`.`category_id`)) left join `room_sessions` `rs` on(`rs`.`room_id` = `r`.`id`)) GROUP BY `r`.`id`, `r`.`code`, `r`.`name`, `rc`.`name`, `r`.`status` ;

-- --------------------------------------------------------

--
-- Structure for view `vw_staff_operations`
--
DROP TABLE IF EXISTS `vw_staff_operations`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_staff_operations`  AS SELECT `u`.`id` AS `user_id`, `u`.`full_name` AS `staff_name`, `r`.`name` AS `role_name`, (select count(0) from `bookings` `b` where `b`.`created_by` = `u`.`id`) AS `bookings_created`, (select count(0) from `bookings` `b` where `b`.`confirmed_by` = `u`.`id`) AS `bookings_confirmed`, (select count(0) from `invoices` `i` where `i`.`created_by` = `u`.`id` and `i`.`status` <> 'void') AS `invoices_issued`, (select count(0) from `payments` `p` where `p`.`received_by` = `u`.`id` and `p`.`is_void` = 0) AS `payments_received`, coalesce((select sum(`p`.`amount`) from `payments` `p` where `p`.`received_by` = `u`.`id` and `p`.`is_void` = 0),0) AS `collected_total`, coalesce((select sum(`bp`.`amount`) from `booking_payments` `bp` where `bp`.`received_by` = `u`.`id` and `bp`.`type` = 'deposit'),0) AS `deposits_recorded`, (select count(0) from `room_sessions` `rs` where `rs`.`opened_by` = `u`.`id`) AS `sessions_opened`, `u`.`last_login_at` AS `last_login_at` FROM (`users` `u` join `roles` `r` on(`r`.`id` = `u`.`role_id`)) ;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_bookings_category` FOREIGN KEY (`category_id`) REFERENCES `room_categories` (`id`),
  ADD CONSTRAINT `fk_bookings_confirmer` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_bookings_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_bookings_customer` FOREIGN KEY (`customer_id`) REFERENCES `customer_profiles` (`id`),
  ADD CONSTRAINT `fk_bookings_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`);

--
-- Constraints for table `booking_history`
--
ALTER TABLE `booking_history`
  ADD CONSTRAINT `fk_history_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_history_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `booking_payments`
--
ALTER TABLE `booking_payments`
  ADD CONSTRAINT `fk_bp_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_bp_user` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `customer_profiles`
--
ALTER TABLE `customer_profiles`
  ADD CONSTRAINT `fk_customer_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_customer_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `game_scores`
--
ALTER TABLE `game_scores`
  ADD CONSTRAINT `fk_game_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `invoices`
--
ALTER TABLE `invoices`
  ADD CONSTRAINT `fk_invoices_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_invoices_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD CONSTRAINT `fk_items_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_payments_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_payments_user` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `rooms`
--
ALTER TABLE `rooms`
  ADD CONSTRAINT `fk_rooms_category` FOREIGN KEY (`category_id`) REFERENCES `room_categories` (`id`);

--
-- Constraints for table `room_amenities`
--
ALTER TABLE `room_amenities`
  ADD CONSTRAINT `fk_ra_amenity` FOREIGN KEY (`amenity_id`) REFERENCES `amenities` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ra_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `room_maintenance`
--
ALTER TABLE `room_maintenance`
  ADD CONSTRAINT `fk_maint_reporter` FOREIGN KEY (`reported_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_maint_resolver` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_maint_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `room_sessions`
--
ALTER TABLE `room_sessions`
  ADD CONSTRAINT `fk_sessions_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_sessions_closer` FOREIGN KEY (`closed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sessions_opener` FOREIGN KEY (`opened_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sessions_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`);

--
-- Constraints for table `session_extensions`
--
ALTER TABLE `session_extensions`
  ADD CONSTRAINT `fk_ext_session` FOREIGN KEY (`session_id`) REFERENCES `room_sessions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ext_user` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `session_rates`
--
ALTER TABLE `session_rates`
  ADD CONSTRAINT `fk_rates_category` FOREIGN KEY (`category_id`) REFERENCES `room_categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `staff_profiles`
--
ALTER TABLE `staff_profiles`
  ADD CONSTRAINT `fk_staff_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
