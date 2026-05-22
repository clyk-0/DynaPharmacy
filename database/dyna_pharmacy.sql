-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: May 12, 2026 at 06:13 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.16

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `dyna_pharmacy`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_consume_fifo` (IN `p_product_id` INT, IN `p_quantity` INT)   BEGIN
    DECLARE done INT DEFAULT 0;
    DECLARE v_batch_id INT;
    DECLARE v_qty INT;
    DECLARE v_needed INT DEFAULT p_quantity;

    DECLARE cur CURSOR FOR
        SELECT b.id, b.qty_on_hand
        FROM inventory_batches b
        JOIN (SELECT p_product_id AS product_id) p ON b.product_id = p.product_id
        JOIN (SELECT 1 AS positive) q ON b.qty_on_hand > 0
        ORDER BY b.received_at ASC, b.expiry_date ASC;

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;

    OPEN cur;
    read_loop: LOOP
        FETCH cur INTO v_batch_id, v_qty;
        IF done = 1 THEN
            LEAVE read_loop;
        END IF;
        IF v_needed <= 0 THEN
            LEAVE read_loop;
        END IF;
        IF v_qty >= v_needed THEN
            UPDATE inventory_batches b
            JOIN (SELECT v_batch_id AS id) x ON b.id = x.id
            SET b.qty_on_hand = b.qty_on_hand - v_needed, b.updated_at = NOW();
            SET v_needed = 0;
        ELSE
            UPDATE inventory_batches b
            JOIN (SELECT v_batch_id AS id) x ON b.id = x.id
            SET b.qty_on_hand = b.qty_on_hand - v_qty, b.updated_at = NOW();
            SET v_needed = v_needed - v_qty;
        END IF;
    END LOOP;
    CLOSE cur;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_generate_low_stock_report` (IN `p_branch_id` INT)   BEGIN
    INSERT INTO reports (report_type, generated_by, meta_json, generated_at)
    SELECT 'low_stock', NULL,
        JSON_OBJECT('branch_id', p_branch_id, 'generated_at', NOW(), 'total', COUNT(b.id)),
        NOW()
    FROM inventory_batches b
    JOIN products p ON p.id = b.product_id
    JOIN (SELECT p_branch_id AS branch_id) fb ON (fb.branch_id = 0 OR p.branch_id = fb.branch_id)
    JOIN (SELECT 1 AS low) f ON b.qty_on_hand <= p.reorder_level;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_record_audit` (IN `p_user_id` INT, IN `p_action` VARCHAR(40), IN `p_entity` VARCHAR(80), IN `p_entity_id` INT, IN `p_meta` JSON)   BEGIN
    INSERT INTO audit_logs (user_id, action, entity, entity_id, meta_json, created_at)
    VALUES (p_user_id, p_action, p_entity, p_entity_id, p_meta, NOW());
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `action` varchar(40) NOT NULL,
  `entity` varchar(80) NOT NULL,
  `entity_id` int NOT NULL,
  `meta_json` json DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `entity`, `entity_id`, `meta_json`, `created_at`) VALUES
(1, 1, 'create', 'user', 2, '[]', '2026-05-09 21:36:05'),
(2, 1, 'update', 'branch', 1, '[]', '2026-05-09 21:36:55'),
(3, 1, 'update', 'user', 1, '[]', '2026-05-09 21:38:49'),
(4, 2, 'sale', 'sales', 1, '{\"receipt\": \"R20260510195910593\"}', '2026-05-10 18:59:10'),
(5, 2, 'sale', 'sales', 3, '{\"receipt\": \"R20260510200650147\"}', '2026-05-10 19:06:50'),
(6, 1, 'update', 'site_settings', 0, '{\"group\": \"landing\"}', '2026-05-11 19:01:25'),
(7, 1, 'update', 'site_settings', 0, '{\"group\": \"landing\"}', '2026-05-11 19:01:30'),
(8, 1, 'update', 'site_settings', 0, '{\"group\": \"landing\"}', '2026-05-11 19:01:30'),
(9, 1, 'update', 'site_settings', 0, '{\"group\": \"landing\"}', '2026-05-11 19:11:00'),
(10, 1, 'update', 'site_settings', 0, '{\"group\": \"landing\"}', '2026-05-11 19:11:54'),
(11, 1, 'update', 'site_settings', 0, '{\"group\": \"landing\"}', '2026-05-11 19:14:07'),
(12, 1, 'update', 'site_settings', 0, '{\"group\": \"landing\"}', '2026-05-11 19:18:57'),
(13, 1, 'update', 'content', 1, '[]', '2026-05-11 19:21:13'),
(14, NULL, 'update', 'product', 241, '{\"new_status\": \"archived\", \"old_status\": \"active\"}', '2026-05-11 19:48:45'),
(15, 1, 'archive', 'product', 241, '[]', '2026-05-11 19:48:45'),
(16, NULL, 'update', 'product', 241, '{\"new_status\": \"active\", \"old_status\": \"archived\"}', '2026-05-11 19:49:01'),
(17, 1, 'restore', 'product', 241, '[]', '2026-05-11 19:49:01'),
(18, NULL, 'update', 'product', 241, '{\"new_status\": \"archived\", \"old_status\": \"active\"}', '2026-05-11 19:49:09'),
(19, 1, 'archive', 'product', 241, '[]', '2026-05-11 19:49:09'),
(20, NULL, 'update', 'product', 241, '{\"new_status\": \"active\", \"old_status\": \"archived\"}', '2026-05-11 19:51:55'),
(21, 1, 'restore', 'product', 241, '[]', '2026-05-11 19:51:55'),
(22, NULL, 'update', 'product', 241, '{\"new_status\": \"active\", \"old_status\": \"active\"}', '2026-05-11 19:56:33'),
(23, 1, 'archive', 'inventory_batch', 127, '[]', '2026-05-11 19:56:33'),
(24, NULL, 'update', 'product', 241, '{\"new_status\": \"active\", \"old_status\": \"active\"}', '2026-05-11 19:56:55'),
(25, 1, 'restore', 'inventory_batch', 127, '[]', '2026-05-11 19:56:55'),
(26, NULL, 'update', 'product', 241, '{\"new_status\": \"active\", \"old_status\": \"active\"}', '2026-05-11 20:06:14'),
(27, 1, 'archive', 'inventory_batch', 127, '[]', '2026-05-11 20:06:14'),
(28, 1, 'update', 'site_settings', 0, '{\"group\": \"theme\"}', '2026-05-11 20:10:11'),
(29, 1, 'update', 'site_settings', 0, '{\"group\": \"theme\"}', '2026-05-11 20:10:32'),
(30, NULL, 'update', 'product', 241, '{\"new_status\": \"active\", \"old_status\": \"active\"}', '2026-05-11 20:16:47'),
(31, 1, 'update', 'product', 241, '{\"batch_id\": 128}', '2026-05-11 20:16:47'),
(32, 2, 'sale', 'sales', 4, '{\"receipt\": \"R20260511211738380\"}', '2026-05-11 20:17:38'),
(33, 2, 'sale', 'sales', 5, '{\"receipt\": \"R20260511213954935\"}', '2026-05-11 20:39:54'),
(34, 1, 'update', 'site_settings', 0, '{\"group\": \"landing\"}', '2026-05-11 21:06:54'),
(35, 1, 'update', 'branch', 1, '[]', '2026-05-11 21:08:00');

-- --------------------------------------------------------

--
-- Table structure for table `branches`
--

CREATE TABLE `branches` (
  `id` int NOT NULL,
  `name` varchar(120) NOT NULL,
  `location` varchar(200) NOT NULL,
  `contact` varchar(120) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `archived_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `branches`
--

INSERT INTO `branches` (`id`, `name`, `location`, `contact`, `status`, `archived_at`, `created_at`, `updated_at`) VALUES
(1, 'Farmacia Gloria (Bongabong)', 'Bongabong, Oriental Mindoro', '0956-693-5275', 'active', NULL, '2026-05-09 21:31:17', '2026-05-11 21:08:00');

-- --------------------------------------------------------

--
-- Table structure for table `content`
--

CREATE TABLE `content` (
  `id` int NOT NULL,
  `type` varchar(20) NOT NULL,
  `title` varchar(160) NOT NULL,
  `body` text NOT NULL,
  `publish_date` date NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `archived_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL
) ;

--
-- Dumping data for table `content`
--

INSERT INTO `content` (`id`, `type`, `title`, `body`, `publish_date`, `status`, `archived_at`, `created_at`, `updated_at`) VALUES
(1, 'announcement', 'Branch Launch', 'The inventory availability system is now live for all branches.', '2026-05-09', 'published', NULL, '2026-05-09 21:31:17', '2026-05-11 19:21:13'),
(2, 'promo', 'Vitamin Week', 'Get 10 percent off vitamin supplements this week.', '2026-05-09', 'published', NULL, '2026-05-09 21:31:17', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `inventory_batches`
--

CREATE TABLE `inventory_batches` (
  `id` int NOT NULL,
  `product_id` int NOT NULL,
  `batch_number` varchar(60) NOT NULL,
  `expiry_date` date NOT NULL,
  `qty_on_hand` int NOT NULL,
  `qty_reserved` int NOT NULL DEFAULT '0',
  `received_at` date NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `archived_at` datetime DEFAULT NULL
) ;

--
-- Dumping data for table `inventory_batches`
--

INSERT INTO `inventory_batches` (`id`, `product_id`, `batch_number`, `expiry_date`, `qty_on_hand`, `qty_reserved`, `received_at`, `created_at`, `updated_at`, `archived_at`) VALUES
(127, 241, 'PCM-2401', '2027-01-15', 300, 0, '2026-01-10', '2026-05-10 18:20:59', '2026-05-11 20:06:14', '2026-05-11 20:06:14'),
(128, 241, 'PCM-2406', '2027-06-10', 190, 0, '2026-06-05', '2026-05-10 18:20:59', '2026-05-11 20:17:38', NULL),
(129, 242, 'IBU-2402', '2027-02-20', 180, 0, '2026-02-12', '2026-05-10 18:20:59', NULL, NULL),
(130, 242, 'IBU-2407', '2027-07-15', 140, 0, '2026-07-09', '2026-05-10 18:20:59', NULL, NULL),
(131, 243, 'AMX-2403', '2026-12-05', 120, 0, '2026-03-18', '2026-05-10 18:20:59', NULL, NULL),
(132, 244, 'CTR-2401', '2027-03-25', 150, 0, '2026-01-20', '2026-05-10 18:20:59', '2026-05-11 20:39:54', NULL),
(133, 245, 'LPR-2402', '2027-04-10', 90, 0, '2026-02-22', '2026-05-10 18:20:59', NULL, NULL),
(134, 246, 'OMP-2403', '2027-05-05', 110, 0, '2026-03-10', '2026-05-10 18:20:59', NULL, NULL),
(135, 247, 'VITC-2401', '2028-01-12', 202, 0, '2026-01-05', '2026-05-10 18:20:59', '2026-05-11 20:39:54', NULL),
(136, 248, 'MVT-2401', '2027-11-01', 60, 0, '2026-02-01', '2026-05-10 18:20:59', NULL, NULL),
(137, 249, 'ZNC-2401', '2028-02-14', 180, 0, '2026-02-14', '2026-05-10 18:20:59', NULL, NULL),
(138, 250, 'ORS-2401', '2026-10-20', 300, 0, '2026-02-28', '2026-05-10 18:20:59', NULL, NULL),
(139, 251, 'SLB-2401', '2027-08-30', 45, 0, '2026-04-05', '2026-05-10 18:20:59', NULL, NULL),
(140, 252, 'CSY-2401', '2026-12-18', 80, 0, '2026-05-10', '2026-05-10 18:20:59', NULL, NULL),
(141, 253, 'COLD-2401', '2027-03-01', 150, 0, '2026-03-15', '2026-05-10 18:20:59', NULL, NULL),
(142, 254, 'ALC-2401', '2027-12-30', 199, 0, '2026-01-25', '2026-05-10 18:20:59', '2026-05-11 20:39:54', NULL),
(143, 255, 'PVI-2401', '2027-09-15', 120, 0, '2026-02-05', '2026-05-10 18:20:59', NULL, NULL),
(144, 256, 'BND-2401', '2029-01-01', 498, 0, '2026-01-05', '2026-05-10 18:20:59', '2026-05-11 20:39:54', NULL),
(145, 257, 'PTK-2401', '2026-11-30', 90, 0, '2026-03-20', '2026-05-10 18:20:59', NULL, NULL),
(146, 257, 'PTK-2406', '2027-06-30', 70, 0, '2026-06-20', '2026-05-10 18:20:59', NULL, NULL),
(147, 258, 'CON-2401', '2029-01-01', 200, 0, '2026-02-15', '2026-05-10 18:20:59', NULL, NULL),
(148, 259, 'LUB-2401', '2027-10-10', 40, 0, '2026-04-10', '2026-05-10 18:20:59', NULL, NULL),
(149, 260, 'THM-2401', '2030-01-01', 30, 0, '2026-01-30', '2026-05-10 18:20:59', NULL, NULL),
(150, 261, 'GLU-2401', '2027-07-07', 25, 0, '2026-03-01', '2026-05-10 18:20:59', NULL, NULL),
(151, 262, 'SYR-2401', '2030-01-01', 400, 0, '2026-01-05', '2026-05-10 18:20:59', NULL, NULL),
(152, 263, 'HDC-2401', '2027-02-28', 70, 0, '2026-02-28', '2026-05-10 18:20:59', NULL, NULL),
(153, 264, 'MNC-2401', '2027-03-31', 65, 0, '2026-03-05', '2026-05-10 18:20:59', NULL, NULL),
(154, 265, 'OCP-2401', '2027-12-31', 40, 0, '2026-03-22', '2026-05-10 18:20:59', NULL, NULL),
(155, 266, 'EC-2401', '2028-01-15', 35, 0, '2026-04-12', '2026-05-10 18:20:59', NULL, NULL),
(156, 267, 'ANT-2401', '2027-09-10', 180, 0, '2026-02-18', '2026-05-10 18:20:59', NULL, NULL),
(157, 268, 'DPR-2401', '2029-01-01', 55, 0, '2026-02-08', '2026-05-10 18:20:59', NULL, NULL),
(158, 269, 'PAD-2401', '2029-01-01', 129, 0, '2026-01-12', '2026-05-10 18:20:59', '2026-05-11 20:39:54', NULL),
(159, 270, 'MSK-2401', '2029-01-01', 75, 0, '2026-01-18', '2026-05-10 18:20:59', NULL, NULL),
(160, 271, 'BBM-2401', '2027-12-01', 200, 0, '2026-02-12', '2026-05-10 18:20:59', NULL, NULL),
(161, 272, 'BBA-2401', '2027-08-15', 90, 0, '2026-03-05', '2026-05-10 18:20:59', NULL, NULL),
(162, 273, 'BNK-2401', '2027-09-30', 80, 0, '2026-03-12', '2026-05-10 18:20:59', NULL, NULL),
(163, 274, 'NID-2401', '2027-11-20', 75, 0, '2026-03-18', '2026-05-10 18:20:59', NULL, NULL),
(164, 275, 'LAC-2401', '2027-10-10', 70, 0, '2026-03-25', '2026-05-10 18:20:59', NULL, NULL),
(165, 276, 'EVM-2401', '2026-12-30', 120, 0, '2026-02-10', '2026-05-10 18:20:59', NULL, NULL),
(166, 277, 'VCZ-2401', '2028-02-05', 200, 0, '2026-04-01', '2026-05-10 18:20:59', NULL, NULL),
(167, 278, 'CAL-2401', '2028-03-15', 150, 0, '2026-04-05', '2026-05-10 18:20:59', NULL, NULL),
(168, 279, 'FER-2401', '2027-06-22', 180, 0, '2026-04-10', '2026-05-10 18:20:59', NULL, NULL),
(169, 280, 'MEF-2401', '2027-07-30', 140, 0, '2026-04-12', '2026-05-10 18:20:59', NULL, NULL),
(170, 281, 'NAP-2401', '2027-08-18', 90, 0, '2026-04-15', '2026-05-10 18:20:59', NULL, NULL),
(171, 282, 'LAG-2401', '2026-12-01', 60, 0, '2026-04-20', '2026-05-10 18:20:59', NULL, NULL),
(172, 283, 'AFP-2401', '2027-11-11', 55, 0, '2026-04-22', '2026-05-10 18:20:59', NULL, NULL),
(173, 284, 'MW-2401', '2027-10-05', 50, 0, '2026-04-25', '2026-05-10 18:20:59', NULL, NULL),
(174, 285, 'TP-2401', '2028-01-10', 130, 0, '2026-04-28', '2026-05-10 18:20:59', NULL, NULL),
(175, 286, 'TB-2401', '2030-01-01', 140, 0, '2026-04-30', '2026-05-10 18:20:59', NULL, NULL),
(176, 287, 'CTB-2401', '2030-01-01', 160, 0, '2026-05-02', '2026-05-10 18:20:59', NULL, NULL),
(177, 288, 'CSW-2401', '2030-01-01', 180, 0, '2026-05-03', '2026-05-10 18:20:59', NULL, NULL),
(178, 289, 'GLV-2401', '2029-01-01', 60, 0, '2026-05-05', '2026-05-10 18:20:59', NULL, NULL),
(179, 290, 'HS-2401', '2028-06-15', 200, 0, '2026-05-06', '2026-05-10 18:20:59', NULL, NULL),
(180, 291, 'BW-2401', '2028-03-10', 85, 0, '2026-05-08', '2026-05-10 18:20:59', NULL, NULL),
(181, 292, 'BFB-2401', '2030-01-01', 40, 0, '2026-05-10', '2026-05-10 18:20:59', NULL, NULL),
(182, 293, 'NBM-2401', '2029-01-01', 45, 0, '2026-05-12', '2026-05-10 18:20:59', NULL, NULL),
(183, 294, 'BPM-2401', '2030-01-01', 12, 0, '2026-05-15', '2026-05-10 18:20:59', NULL, NULL),
(184, 295, 'GZP-2401', '2030-01-01', 120, 0, '2026-05-18', '2026-05-10 18:20:59', NULL, NULL),
(185, 296, 'ZNO-2401', '2027-12-12', 80, 0, '2026-05-20', '2026-05-10 18:20:59', NULL, NULL),
(186, 297, 'ATS-2401', '2028-02-20', 75, 0, '2026-05-22', '2026-05-10 18:20:59', NULL, NULL),
(187, 298, 'LTS-2401', '2027-09-09', 35, 0, '2026-05-24', '2026-05-10 18:20:59', NULL, NULL),
(188, 299, 'EYE-2401', '2027-05-05', 40, 0, '2026-05-25', '2026-05-10 18:20:59', NULL, NULL),
(189, 300, 'NAS-2401', '2027-06-06', 50, 0, '2026-05-26', '2026-05-10 18:20:59', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int NOT NULL,
  `username` varchar(60) NOT NULL,
  `success` tinyint(1) NOT NULL,
  `ip_address` varchar(50) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` (`id`, `username`, `success`, `ip_address`, `created_at`) VALUES
(1, 'admin', 1, '::1', '2026-05-09 21:32:48'),
(2, 'Jessa', 1, '::1', '2026-05-09 21:37:30'),
(3, 'admin', 1, '::1', '2026-05-09 21:38:31'),
(4, 'admin', 1, '::1', '2026-05-09 21:38:58'),
(5, 'admin', 1, '::1', '2026-05-09 21:39:24'),
(6, 'admin', 1, '::1', '2026-05-09 21:41:41'),
(7, 'Jessa', 1, '::1', '2026-05-09 21:45:10'),
(8, 'Jessa', 0, '::1', '2026-05-09 21:46:28'),
(9, 'Jessa', 1, '::1', '2026-05-09 21:46:34'),
(10, 'admin', 0, '::1', '2026-05-10 17:30:27'),
(11, 'admin', 1, '::1', '2026-05-10 17:31:07'),
(12, 'Jessa', 0, '::1', '2026-05-10 17:33:09'),
(13, 'Jessa', 1, '::1', '2026-05-10 17:33:17'),
(14, 'admin', 1, '::1', '2026-05-10 17:48:44'),
(15, 'admin', 1, '::1', '2026-05-10 18:11:36'),
(16, 'Jessa', 1, '::1', '2026-05-10 18:14:23'),
(17, 'admin', 1, '::1', '2026-05-10 18:17:09'),
(18, 'admin', 1, '::1', '2026-05-10 18:27:23'),
(19, 'Jessa', 1, '::1', '2026-05-10 18:31:27'),
(20, 'admin', 1, '::1', '2026-05-10 18:34:01'),
(21, 'Jessa', 1, '::1', '2026-05-10 18:35:03'),
(22, 'admin', 1, '::1', '2026-05-10 18:36:13'),
(23, 'Jessa', 1, '::1', '2026-05-10 18:37:15'),
(24, 'admin', 1, '::1', '2026-05-10 19:07:37'),
(25, 'admin', 0, '::1', '2026-05-11 19:00:31'),
(26, 'admin', 1, '::1', '2026-05-11 19:00:38'),
(27, 'admin', 1, '::1', '2026-05-11 19:01:05'),
(28, 'admin', 1, '::1', '2026-05-11 19:09:56'),
(29, 'admin', 1, '::1', '2026-05-11 19:15:07'),
(30, 'admin', 1, '::1', '2026-05-11 19:22:23'),
(31, 'Jessa', 1, '::1', '2026-05-11 19:25:02'),
(32, 'Jessa', 1, '::1', '2026-05-11 19:28:16'),
(33, 'admin', 1, '::1', '2026-05-11 19:29:53'),
(34, 'Jessa', 1, '::1', '2026-05-11 19:32:12'),
(35, 'admin', 1, '::1', '2026-05-11 19:37:03'),
(36, 'Jessa', 1, '::1', '2026-05-11 19:37:39'),
(37, 'admin', 1, '::1', '2026-05-11 19:38:17'),
(38, 'Jessa', 1, '::1', '2026-05-11 20:05:32'),
(39, 'admin', 0, '::1', '2026-05-11 20:05:53'),
(40, 'admin', 1, '::1', '2026-05-11 20:05:59'),
(41, 'Jessa', 1, '::1', '2026-05-11 20:10:48'),
(42, 'admin', 1, '::1', '2026-05-11 20:16:33'),
(43, 'Jessa', 1, '::1', '2026-05-11 20:17:04'),
(44, 'admin', 1, '::1', '2026-05-11 20:25:11'),
(45, 'Jessa', 1, '::1', '2026-05-11 20:38:16'),
(46, 'admin', 1, '::1', '2026-05-11 20:53:45'),
(47, 'admin', 1, '::1', '2026-05-11 21:06:31'),
(48, 'admin', 1, '::1', '2026-05-11 21:07:24'),
(49, 'admin', 1, '::1', '2026-05-11 21:29:33'),
(50, 'Jessa', 1, '::1', '2026-05-11 21:30:08'),
(51, 'admin', 1, '::1', '2026-05-11 21:30:25'),
(52, 'admin', 1, '::1', '2026-05-12 09:13:29'),
(53, 'Jeesa', 0, '::1', '2026-05-12 09:13:49'),
(54, 'Jeesa', 0, '::1', '2026-05-12 09:13:54'),
(55, 'Jessa', 1, '::1', '2026-05-12 09:14:00'),
(56, 'admin', 1, '::1', '2026-05-12 09:14:13'),
(57, 'admin', 1, '::1', '2026-05-12 09:15:23');

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` int NOT NULL,
  `perm_key` varchar(80) NOT NULL,
  `description` varchar(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `perm_key`, `description`) VALUES
(1, 'dashboard:view', 'View dashboard'),
(2, 'inventory:read', 'Read inventory'),
(3, 'inventory:write', 'Manage inventory'),
(4, 'content:manage', 'Manage landing content'),
(5, 'reports:view', 'View reports'),
(6, 'users:manage', 'Manage users'),
(7, 'branches:manage', 'Manage branches'),
(8, 'pos:use', 'Use POS terminal'),
(9, 'transactions:view', 'View transactions');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int NOT NULL,
  `branch_id` int NOT NULL,
  `sku` varchar(60) NOT NULL,
  `name` varchar(150) NOT NULL,
  `generic_name` varchar(150) NOT NULL,
  `category` varchar(80) NOT NULL,
  `unit` varchar(40) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `reorder_level` int NOT NULL DEFAULT '10',
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `archived_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL
) ;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `branch_id`, `sku`, `name`, `generic_name`, `category`, `unit`, `unit_price`, `reorder_level`, `status`, `archived_at`, `created_at`, `updated_at`) VALUES
(241, 1, 'MED-001', 'Paracetamol 500mg', 'Paracetamol', 'Analgesic', 'tablet', 10.50, 10, 'active', NULL, '2026-05-10 18:10:29', '2026-05-11 20:16:47'),
(242, 1, 'MED-002', 'Ibuprofen 200mg', 'Ibuprofen', 'Analgesic', 'tablet', 3.00, 20, 'active', NULL, '2026-05-10 18:10:29', NULL),
(243, 1, 'MED-003', 'Amoxicillin 500mg', 'Amoxicillin', 'Antibiotic', 'capsule', 8.00, 15, 'active', NULL, '2026-05-10 18:10:29', NULL),
(244, 1, 'MED-004', 'Cetirizine 10mg', 'Cetirizine', 'Antihistamine', 'tablet', 5.00, 20, 'active', NULL, '2026-05-10 18:10:29', NULL),
(245, 1, 'MED-005', 'Loperamide 2mg', 'Loperamide', 'Gastrointestinal', 'capsule', 4.50, 15, 'active', NULL, '2026-05-10 18:10:29', NULL),
(246, 1, 'MED-006', 'Omeprazole 20mg', 'Omeprazole', 'Gastrointestinal', 'capsule', 7.50, 15, 'active', NULL, '2026-05-10 18:10:29', NULL),
(247, 1, 'MED-007', 'Vitamin C 500mg', 'Ascorbic Acid', 'Supplement', 'tablet', 6.00, 25, 'active', NULL, '2026-05-10 18:10:29', NULL),
(248, 1, 'MED-008', 'Multivitamins 30s', 'Multivitamin', 'Supplement', 'bottle', 120.00, 10, 'active', NULL, '2026-05-10 18:10:29', NULL),
(249, 1, 'MED-009', 'Zinc 20mg', 'Zinc', 'Supplement', 'tablet', 5.00, 20, 'active', NULL, '2026-05-10 18:10:29', NULL),
(250, 1, 'MED-010', 'Oral Rehydration Salts', 'ORS', 'Electrolyte', 'sachet', 12.00, 30, 'active', NULL, '2026-05-10 18:10:29', NULL),
(251, 1, 'MED-011', 'Salbutamol Inhaler', 'Salbutamol', 'Respiratory', 'piece', 180.00, 8, 'active', NULL, '2026-05-10 18:10:29', NULL),
(252, 1, 'MED-012', 'Cough Syrup 120ml', 'Dextromethorphan', 'Cough & Cold', 'bottle', 90.00, 12, 'active', NULL, '2026-05-10 18:10:29', NULL),
(253, 1, 'MED-013', 'Colds Relief Tablet', 'Paracetamol + Phenylephrine', 'Cough & Cold', 'tablet', 6.00, 20, 'active', NULL, '2026-05-10 18:10:29', NULL),
(254, 1, 'MED-014', 'Alcohol 70% 500ml', 'Ethyl Alcohol', 'Antiseptic', 'bottle', 65.00, 20, 'active', NULL, '2026-05-10 18:10:29', NULL),
(255, 1, 'MED-015', 'Povidone Iodine 60ml', 'Povidone Iodine', 'Antiseptic', 'bottle', 55.00, 15, 'active', NULL, '2026-05-10 18:10:29', NULL),
(256, 1, 'MED-016', 'Bandage Roll 5cm', 'Bandage', 'First Aid', 'roll', 20.00, 30, 'active', NULL, '2026-05-10 18:10:29', NULL),
(257, 1, 'MED-017', 'Pregnancy Test Kit', 'hCG Test', 'Diagnostic', 'piece', 45.00, 25, 'active', NULL, '2026-05-10 18:10:29', NULL),
(258, 1, 'MED-018', 'Condom 3-Pack', 'Latex Condom', 'Contraceptive', 'pack', 60.00, 30, 'active', NULL, '2026-05-10 18:10:29', NULL),
(259, 1, 'MED-019', 'Personal Lubricant 50ml', 'Lubricant', 'Personal Care', 'tube', 120.00, 10, 'active', NULL, '2026-05-10 18:10:29', NULL),
(260, 1, 'MED-020', 'Digital Thermometer', 'Thermometer', 'Medical Device', 'piece', 150.00, 8, 'active', NULL, '2026-05-10 18:10:29', NULL),
(261, 1, 'MED-021', 'Glucose Strips 50s', 'Glucose Test Strips', 'Diabetes', 'box', 450.00, 6, 'active', NULL, '2026-05-10 18:10:29', NULL),
(262, 1, 'MED-022', 'Insulin Syringe 1ml', 'Syringe', 'Diabetes', 'piece', 15.00, 50, 'active', NULL, '2026-05-10 18:10:29', NULL),
(263, 1, 'MED-023', 'Hydrocortisone Cream 10g', 'Hydrocortisone', 'Dermatology', 'tube', 50.00, 12, 'active', NULL, '2026-05-10 18:10:29', NULL),
(264, 1, 'MED-024', 'Miconazole Cream 10g', 'Miconazole', 'Dermatology', 'tube', 65.00, 12, 'active', NULL, '2026-05-10 18:10:29', NULL),
(265, 1, 'MED-025', 'Oral Contraceptive 21s', 'Ethinylestradiol + Levonorgestrel', 'Contraceptive', 'box', 210.00, 6, 'active', NULL, '2026-05-10 18:10:29', NULL),
(266, 1, 'MED-026', 'Emergency Contraceptive', 'Levonorgestrel', 'Contraceptive', 'box', 250.00, 6, 'active', NULL, '2026-05-10 18:10:29', NULL),
(267, 1, 'MED-027', 'Antacid Chewable', 'Aluminum Hydroxide', 'Gastrointestinal', 'tablet', 3.50, 25, 'active', NULL, '2026-05-10 18:10:29', NULL),
(268, 1, 'MED-028', 'Baby Diapers Small 24s', 'Diapers', 'Baby Care', 'pack', 220.00, 8, 'active', NULL, '2026-05-10 18:10:29', NULL),
(269, 1, 'MED-029', 'Sanitary Pads 10s', 'Sanitary Pads', 'Women Health', 'pack', 55.00, 20, 'active', NULL, '2026-05-10 18:10:29', NULL),
(270, 1, 'MED-030', 'Face Mask 50s', 'Surgical Mask', 'PPE', 'box', 200.00, 10, 'active', NULL, '2026-05-10 18:10:29', NULL),
(271, 1, 'MED-031', 'Bear Brand Fortified Milk 33g', 'Milk Powder', 'Nutrition', 'sachet', 12.00, 40, 'active', NULL, '2026-05-10 18:10:29', NULL),
(272, 1, 'MED-032', 'Bear Brand Adult Plus 150g', 'Milk Powder', 'Nutrition', 'pouch', 85.00, 20, 'active', NULL, '2026-05-10 18:10:29', NULL),
(273, 1, 'MED-033', 'Bonakid Pre-School 150g', 'Milk Powder', 'Nutrition', 'pouch', 120.00, 15, 'active', NULL, '2026-05-10 18:10:29', NULL),
(274, 1, 'MED-034', 'Nido 3+ 150g', 'Milk Powder', 'Nutrition', 'pouch', 125.00, 15, 'active', NULL, '2026-05-10 18:10:29', NULL),
(275, 1, 'MED-035', 'Lactum 3 150g', 'Milk Powder', 'Nutrition', 'pouch', 135.00, 15, 'active', NULL, '2026-05-10 18:10:29', NULL),
(276, 1, 'MED-036', 'Evaporated Milk 370ml', 'Evaporated Milk', 'Nutrition', 'can', 45.00, 20, 'active', NULL, '2026-05-10 18:10:29', NULL),
(277, 1, 'MED-037', 'Ascorbic Acid + Zinc 500mg', 'Vitamin C + Zinc', 'Supplement', 'tablet', 7.00, 30, 'active', NULL, '2026-05-10 18:10:29', NULL),
(278, 1, 'MED-038', 'Calcium + Vitamin D 600mg', 'Calcium Carbonate', 'Supplement', 'tablet', 9.00, 20, 'active', NULL, '2026-05-10 18:10:29', NULL),
(279, 1, 'MED-039', 'Ferrous Sulfate 325mg', 'Ferrous Sulfate', 'Supplement', 'tablet', 5.50, 25, 'active', NULL, '2026-05-10 18:10:29', NULL),
(280, 1, 'MED-040', 'Mefenamic Acid 500mg', 'Mefenamic Acid', 'Analgesic', 'capsule', 6.50, 20, 'active', NULL, '2026-05-10 18:10:29', NULL),
(281, 1, 'MED-041', 'Naproxen Sodium 275mg', 'Naproxen', 'Analgesic', 'tablet', 12.00, 15, 'active', NULL, '2026-05-10 18:10:29', NULL),
(282, 1, 'MED-042', 'Lagundi Syrup 120ml', 'Lagundi', 'Herbal', 'bottle', 95.00, 12, 'active', NULL, '2026-05-10 18:10:29', NULL),
(283, 1, 'MED-043', 'Antifungal Powder 50g', 'Miconazole', 'Dermatology', 'bottle', 85.00, 10, 'active', NULL, '2026-05-10 18:10:29', NULL),
(284, 1, 'MED-044', 'Antiseptic Mouthwash 250ml', 'Mouthwash', 'Oral Care', 'bottle', 110.00, 12, 'active', NULL, '2026-05-10 18:10:29', NULL),
(285, 1, 'MED-045', 'Toothpaste 100g', 'Toothpaste', 'Oral Care', 'tube', 65.00, 20, 'active', NULL, '2026-05-10 18:10:29', NULL),
(286, 1, 'MED-046', 'Toothbrush Soft', 'Toothbrush', 'Oral Care', 'piece', 35.00, 25, 'active', NULL, '2026-05-10 18:10:29', NULL),
(287, 1, 'MED-047', 'Cotton Balls 50g', 'Cotton', 'First Aid', 'pack', 30.00, 30, 'active', NULL, '2026-05-10 18:10:29', NULL),
(288, 1, 'MED-048', 'Cotton Swabs 200s', 'Cotton Swabs', 'Personal Care', 'pack', 28.00, 30, 'active', NULL, '2026-05-10 18:10:29', NULL),
(289, 1, 'MED-049', 'Surgical Gloves Medium 100s', 'Gloves', 'PPE', 'box', 280.00, 10, 'active', NULL, '2026-05-10 18:10:29', NULL),
(290, 1, 'MED-050', 'Hand Sanitizer 60ml', 'Alcohol Gel', 'Antiseptic', 'bottle', 40.00, 30, 'active', NULL, '2026-05-10 18:10:29', NULL),
(291, 1, 'MED-051', 'Baby Wipes 80s', 'Baby Wipes', 'Baby Care', 'pack', 95.00, 15, 'active', NULL, '2026-05-10 18:10:29', NULL),
(292, 1, 'MED-052', 'Infant Feeding Bottle 8oz', 'Feeding Bottle', 'Baby Care', 'piece', 120.00, 10, 'active', NULL, '2026-05-10 18:10:29', NULL),
(293, 1, 'MED-053', 'Nebulizer Mask Adult', 'Nebulizer Mask', 'Respiratory', 'piece', 85.00, 10, 'active', NULL, '2026-05-10 18:10:29', NULL),
(294, 1, 'MED-054', 'Blood Pressure Monitor Digital', 'BP Monitor', 'Medical Device', 'piece', 950.00, 4, 'active', NULL, '2026-05-10 18:10:29', NULL),
(295, 1, 'MED-055', 'Gauze Pads 4x4 10s', 'Gauze', 'First Aid', 'pack', 35.00, 25, 'active', NULL, '2026-05-10 18:10:29', NULL),
(296, 1, 'MED-056', 'Zinc Oxide Ointment 10g', 'Zinc Oxide', 'Dermatology', 'tube', 55.00, 15, 'active', NULL, '2026-05-10 18:10:29', NULL),
(297, 1, 'MED-057', 'Antiseptic Spray 50ml', 'Antiseptic Spray', 'First Aid', 'bottle', 75.00, 15, 'active', NULL, '2026-05-10 18:10:29', NULL),
(298, 1, 'MED-058', 'Lice Treatment Shampoo 100ml', 'Permethrin', 'Personal Care', 'bottle', 160.00, 8, 'active', NULL, '2026-05-10 18:10:29', NULL),
(299, 1, 'MED-059', 'Eye Drops Lubricant 10ml', 'Carboxymethylcellulose', 'Eye Care', 'bottle', 120.00, 12, 'active', NULL, '2026-05-10 18:10:29', NULL),
(300, 1, 'MED-060', 'Nasal Saline Spray 30ml', 'Sodium Chloride', 'Respiratory', 'bottle', 95.00, 12, 'active', NULL, '2026-05-10 18:10:29', NULL);

--
-- Triggers `products`
--
DELIMITER $$
CREATE TRIGGER `trg_products_update` AFTER UPDATE ON `products` FOR EACH ROW BEGIN
    INSERT INTO audit_logs (user_id, action, entity, entity_id, meta_json, created_at)
    VALUES (NULL, 'update', 'product', NEW.id,
        JSON_OBJECT('old_status', OLD.status, 'new_status', NEW.status),
        NOW());
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `id` int NOT NULL,
  `report_type` varchar(60) NOT NULL,
  `generated_by` int DEFAULT NULL,
  `meta_json` json DEFAULT NULL,
  `generated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int NOT NULL,
  `role_key` varchar(50) NOT NULL,
  `label` varchar(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `role_key`, `label`) VALUES
(1, 'admin', 'Administrator'),
(2, 'cashier', 'Cashier');

-- --------------------------------------------------------

--
-- Table structure for table `role_permissions`
--

CREATE TABLE `role_permissions` (
  `role_id` int NOT NULL,
  `permission_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `role_permissions`
--

INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(1, 1),
(1, 2),
(1, 3),
(1, 4),
(1, 5),
(1, 6),
(1, 7),
(2, 8),
(2, 9);

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id` int NOT NULL,
  `receipt_code` varchar(40) NOT NULL,
  `user_id` int NOT NULL,
  `branch_id` int NOT NULL,
  `customer_name` varchar(120) DEFAULT NULL,
  `discount_type` varchar(20) NOT NULL DEFAULT 'none',
  `discount_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `amount_paid` decimal(12,2) NOT NULL DEFAULT '0.00',
  `change_due` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `sold_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`id`, `receipt_code`, `user_id`, `branch_id`, `customer_name`, `discount_type`, `discount_amount`, `amount_paid`, `change_due`, `total_amount`, `sold_at`) VALUES
(1, 'R20260510195910593', 2, 1, '', 'pwd', 6.00, 100.00, 76.00, 24.00, '2026-05-10 18:59:10'),
(3, 'R20260510200650147', 2, 1, 'Lorna', 'none', 0.00, 50.00, 20.00, 30.00, '2026-05-10 19:06:50'),
(4, 'R20260511211738380', 2, 1, 'Tanding', 'senior', 21.00, 100.00, 16.00, 84.00, '2026-05-11 20:17:38'),
(5, 'R20260511213954935', 2, 1, 'Lester', 'none', 0.00, 500.00, 242.00, 258.00, '2026-05-11 21:39:54');

-- --------------------------------------------------------

--
-- Table structure for table `sales_items`
--

CREATE TABLE `sales_items` (
  `id` int NOT NULL,
  `sale_id` int NOT NULL,
  `product_id` int NOT NULL,
  `batch_id` int NOT NULL,
  `quantity` int NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `line_total` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `sales_items`
--

INSERT INTO `sales_items` (`id`, `sale_id`, `product_id`, `batch_id`, `quantity`, `unit_price`, `line_total`) VALUES
(1, 1, 247, 135, 5, 6.00, 30.00),
(3, 3, 247, 135, 5, 6.00, 30.00),
(4, 4, 241, 128, 10, 10.50, 105.00),
(5, 5, 247, 135, 8, 6.00, 48.00),
(6, 5, 256, 144, 2, 20.00, 40.00),
(7, 5, 269, 158, 1, 55.00, 55.00),
(8, 5, 244, 132, 10, 5.00, 50.00),
(9, 5, 254, 142, 1, 65.00, 65.00);

--
-- Triggers `sales_items`
--
DELIMITER $$
CREATE TRIGGER `trg_sales_items_insert` AFTER INSERT ON `sales_items` FOR EACH ROW BEGIN
    UPDATE sales s
    JOIN (SELECT NEW.sale_id AS id) x ON s.id = x.id
    SET s.total_amount = s.total_amount + NEW.line_total;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `security_logs`
--

CREATE TABLE `security_logs` (
  `id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `event` varchar(60) NOT NULL,
  `ip_address` varchar(50) NOT NULL,
  `meta_json` json DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `security_logs`
--

INSERT INTO `security_logs` (`id`, `user_id`, `event`, `ip_address`, `meta_json`, `created_at`) VALUES
(1, 1, 'admin_created', '127.0.0.1', '{\"username\": \"admin\"}', '2026-05-09 21:31:27'),
(2, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-09 21:32:48'),
(3, 1, 'logout', '::1', '[]', '2026-05-09 21:37:21'),
(4, 2, 'login_success', '::1', '{\"username\": \"Jessa\"}', '2026-05-09 21:37:30'),
(5, 2, 'logout', '::1', '[]', '2026-05-09 21:37:40'),
(6, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-09 21:38:31'),
(7, 1, 'logout', '::1', '[]', '2026-05-09 21:38:52'),
(8, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-09 21:38:58'),
(9, 1, 'logout', '::1', '[]', '2026-05-09 21:39:00'),
(10, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-09 21:39:24'),
(11, 1, 'logout', '::1', '[]', '2026-05-09 21:39:59'),
(12, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-09 21:41:41'),
(13, 1, 'logout', '::1', '[]', '2026-05-09 21:45:05'),
(14, 2, 'login_success', '::1', '{\"username\": \"Jessa\"}', '2026-05-09 21:45:10'),
(15, 2, 'logout', '::1', '[]', '2026-05-09 21:45:17'),
(16, NULL, 'login_failed', '::1', '{\"username\": \"Jessa\"}', '2026-05-09 21:46:28'),
(17, 2, 'login_success', '::1', '{\"username\": \"Jessa\"}', '2026-05-09 21:46:34'),
(18, 2, 'logout', '::1', '[]', '2026-05-09 21:48:12'),
(19, NULL, 'login_failed', '::1', '{\"username\": \"admin\"}', '2026-05-10 17:30:27'),
(20, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-10 17:31:07'),
(21, 1, 'logout', '::1', '[]', '2026-05-10 17:32:57'),
(22, NULL, 'login_failed', '::1', '{\"username\": \"Jessa\"}', '2026-05-10 17:33:09'),
(23, 2, 'login_success', '::1', '{\"username\": \"Jessa\"}', '2026-05-10 17:33:17'),
(24, 2, 'logout', '::1', '[]', '2026-05-10 17:33:27'),
(25, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-10 17:48:44'),
(26, 1, 'logout', '::1', '[]', '2026-05-10 18:00:16'),
(27, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-10 18:11:36'),
(28, 1, 'logout', '::1', '[]', '2026-05-10 18:14:16'),
(29, 2, 'login_success', '::1', '{\"username\": \"Jessa\"}', '2026-05-10 18:14:23'),
(30, 2, 'logout', '::1', '[]', '2026-05-10 18:14:44'),
(31, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-10 18:17:09'),
(32, 1, 'logout', '::1', '[]', '2026-05-10 18:25:00'),
(33, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-10 18:27:23'),
(34, 1, 'logout', '::1', '[]', '2026-05-10 18:31:17'),
(35, 2, 'login_success', '::1', '{\"username\": \"Jessa\"}', '2026-05-10 18:31:27'),
(36, 2, 'logout', '::1', '[]', '2026-05-10 18:33:50'),
(37, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-10 18:34:01'),
(38, 1, 'logout', '::1', '[]', '2026-05-10 18:34:56'),
(39, 2, 'login_success', '::1', '{\"username\": \"Jessa\"}', '2026-05-10 18:35:03'),
(40, 2, 'logout', '::1', '[]', '2026-05-10 18:35:09'),
(41, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-10 18:36:13'),
(42, 1, 'logout', '::1', '[]', '2026-05-10 18:37:09'),
(43, 2, 'login_success', '::1', '{\"username\": \"Jessa\"}', '2026-05-10 18:37:15'),
(44, 2, 'logout', '::1', '[]', '2026-05-10 19:07:28'),
(45, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-10 19:07:37'),
(46, 1, 'logout', '::1', '[]', '2026-05-10 19:34:28'),
(47, NULL, 'login_failed', '::1', '{\"username\": \"admin\"}', '2026-05-11 19:00:31'),
(48, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-11 19:00:38'),
(49, 1, 'logout', '::1', '[]', '2026-05-11 19:00:56'),
(50, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-11 19:01:05'),
(51, 1, 'logout', '::1', '[]', '2026-05-11 19:02:10'),
(52, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-11 19:09:56'),
(53, 1, 'logout', '::1', '[]', '2026-05-11 19:14:10'),
(54, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-11 19:15:07'),
(55, 1, 'logout', '::1', '[]', '2026-05-11 19:21:47'),
(56, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-11 19:22:23'),
(57, 1, 'logout', '::1', '[]', '2026-05-11 19:24:51'),
(58, 2, 'login_success', '::1', '{\"username\": \"Jessa\"}', '2026-05-11 19:25:02'),
(59, 2, 'logout', '::1', '[]', '2026-05-11 19:28:11'),
(60, 2, 'login_success', '::1', '{\"username\": \"Jessa\"}', '2026-05-11 19:28:16'),
(61, 2, 'logout', '::1', '[]', '2026-05-11 19:29:49'),
(62, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-11 19:29:53'),
(63, 1, 'logout', '::1', '[]', '2026-05-11 19:32:06'),
(64, 2, 'login_success', '::1', '{\"username\": \"Jessa\"}', '2026-05-11 19:32:12'),
(65, 2, 'logout', '::1', '[]', '2026-05-11 19:36:53'),
(66, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-11 19:37:03'),
(67, 1, 'logout', '::1', '[]', '2026-05-11 19:37:32'),
(68, 2, 'login_success', '::1', '{\"username\": \"Jessa\"}', '2026-05-11 19:37:39'),
(69, 2, 'logout', '::1', '[]', '2026-05-11 19:38:09'),
(70, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-11 19:38:17'),
(71, 1, 'logout', '::1', '[]', '2026-05-11 20:05:25'),
(72, 2, 'login_success', '::1', '{\"username\": \"Jessa\"}', '2026-05-11 20:05:32'),
(73, 2, 'logout', '::1', '[]', '2026-05-11 20:05:45'),
(74, NULL, 'login_failed', '::1', '{\"username\": \"admin\"}', '2026-05-11 20:05:53'),
(75, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-11 20:05:59'),
(76, 1, 'logout', '::1', '[]', '2026-05-11 20:10:35'),
(77, 2, 'login_success', '::1', '{\"username\": \"Jessa\"}', '2026-05-11 20:10:48'),
(78, 2, 'logout', '::1', '[]', '2026-05-11 20:16:23'),
(79, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-11 20:16:33'),
(80, 1, 'logout', '::1', '[]', '2026-05-11 20:16:59'),
(81, 2, 'login_success', '::1', '{\"username\": \"Jessa\"}', '2026-05-11 20:17:04'),
(82, 2, 'logout', '::1', '[]', '2026-05-11 20:25:00'),
(83, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-11 20:25:11'),
(84, 1, 'logout', '::1', '[]', '2026-05-11 20:38:08'),
(85, 2, 'login_success', '::1', '{\"username\": \"Jessa\"}', '2026-05-11 20:38:16'),
(86, 2, 'logout', '::1', '[]', '2026-05-11 20:40:24'),
(87, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-11 20:53:45'),
(88, 1, 'logout', '::1', '[]', '2026-05-11 21:05:37'),
(89, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-11 21:06:31'),
(90, 1, 'logout', '::1', '[]', '2026-05-11 21:06:56'),
(91, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-11 21:07:24'),
(92, 1, 'logout', '::1', '[]', '2026-05-11 21:09:14'),
(93, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-11 21:29:33'),
(94, 1, 'logout', '::1', '[]', '2026-05-11 21:30:02'),
(95, 2, 'login_success', '::1', '{\"username\": \"Jessa\"}', '2026-05-11 21:30:08'),
(96, 2, 'logout', '::1', '[]', '2026-05-11 21:30:19'),
(97, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-11 21:30:25'),
(98, 1, 'logout', '::1', '[]', '2026-05-11 21:31:34'),
(99, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-12 09:13:29'),
(100, 1, 'logout', '::1', '[]', '2026-05-12 09:13:41'),
(101, NULL, 'login_failed', '::1', '{\"username\": \"Jeesa\"}', '2026-05-12 09:13:49'),
(102, NULL, 'login_failed', '::1', '{\"username\": \"Jeesa\"}', '2026-05-12 09:13:54'),
(103, 2, 'login_success', '::1', '{\"username\": \"Jessa\"}', '2026-05-12 09:14:00'),
(104, 2, 'logout', '::1', '[]', '2026-05-12 09:14:04'),
(105, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-12 09:14:13'),
(106, 1, 'logout', '::1', '[]', '2026-05-12 09:14:39'),
(107, 1, 'login_success', '::1', '{\"username\": \"admin\"}', '2026-05-12 09:15:23'),
(108, 1, 'logout', '::1', '[]', '2026-05-12 09:16:06');

-- --------------------------------------------------------

--
-- Table structure for table `site_settings`
--

CREATE TABLE `site_settings` (
  `id` int NOT NULL,
  `setting_group` varchar(40) NOT NULL,
  `setting_key` varchar(60) NOT NULL,
  `setting_value` text NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `site_settings`
--

INSERT INTO `site_settings` (`id`, `setting_group`, `setting_key`, `setting_value`, `updated_at`) VALUES
(1, 'landing', 'store_name', 'Farmacia Gloria', '2026-05-11 21:06:54'),
(2, 'landing', 'logo_url', '/DynaPharmacy/storage/uploads/logo_20260511200122_6e8af206.jpg', '2026-05-11 21:06:54'),
(3, 'landing', 'contact_phone', '0956-693-5275', '2026-05-11 21:06:54'),
(4, 'landing', 'contact_email', 'lornshimwell@gmail.com', '2026-05-11 21:06:54'),
(5, 'landing', 'contact_address', 'Bongabong, Oriental Mindoro', '2026-05-11 21:06:54'),
(6, 'landing', 'store_hours', 'Mon-Sun 8:00 AM - 7:00 PM', '2026-05-11 21:06:54'),
(7, 'landing', 'hero_title', 'Mabuhay!, Butika ng Bayan! May tanong kaba halika sa butika, ano tara?', '2026-05-11 21:06:54'),
(8, 'landing', 'hero_subtitle', 'Anong hanap mo? I-click ang Availability ng makita mo!', '2026-05-11 21:06:54'),
(9, 'landing', 'hero_tagline', 'Real-time inventory. Multi-branch readiness.', '2026-05-11 21:06:54'),
(10, 'landing', 'announcement_1_title', 'New Services', '2026-05-11 21:06:54'),
(11, 'landing', 'announcement_1_body', 'Free blood pressure screening every Friday, 9AM-4PM.', '2026-05-11 21:06:54'),
(12, 'landing', 'announcement_2_title', 'Holiday Hours', '2026-05-11 21:06:54'),
(13, 'landing', 'announcement_2_body', 'Open 8AM-6PM on weekdays. Closed Sundays.', '2026-05-11 21:06:54'),
(14, 'theme', 'accent', '#3b82f6', '2026-05-11 20:10:32'),
(15, 'theme', 'accent_warm', '#6366f1', '2026-05-11 20:10:32'),
(16, 'theme', 'accent_soft', '#e0f2fe', '2026-05-11 20:10:32'),
(17, 'theme', 'text_ink', '#e2e8f0', '2026-05-11 20:10:32'),
(18, 'theme', 'muted_text', '#94a3b8', '2026-05-11 20:10:32'),
(19, 'theme', 'card_surface', '#1e293b', '2026-05-11 20:10:32'),
(20, 'theme', 'background_paper', '#0f172a', '2026-05-11 20:10:32'),
(21, 'theme', 'sidebar_background', '#0f172a', '2026-05-11 20:10:32'),
(22, 'theme', 'sidebar_text', '#e2e8f0', '2026-05-11 20:10:32'),
(117, 'theme', 'button_text', '#ffffff', '2026-05-11 20:10:32'),
(122, 'theme', 'secondary_surface', '#273449', '2026-05-11 20:10:32'),
(123, 'theme', 'border_color', '#334155', '2026-05-11 20:10:32'),
(126, 'theme', 'success', '#22c55e', '2026-05-11 20:10:32'),
(127, 'theme', 'warning', '#f59e0b', '2026-05-11 20:10:32'),
(128, 'theme', 'danger', '#f43f5e', '2026-05-11 20:10:32'),
(145, 'landing', 'header_subtitle', 'Inventory and Availability System', '2026-05-11 21:06:54');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(60) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `branch_id` int DEFAULT NULL,
  `archived_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password_hash`, `full_name`, `status`, `branch_id`, `archived_at`, `created_at`, `updated_at`) VALUES
(1, 'admin', '$2y$10$CL3u6igZ3Bv2w9KegAsG2Od2zs/lBGevTrWC2CIMmFR6ptrHFCNYu', 'System Admin', 'active', 1, NULL, '2026-05-09 21:31:27', '2026-05-09 21:38:49'),
(2, 'Jessa', '$2y$10$HQoJUJoP7GB8ArpbmOEUR.ILZHqMqRf7T0Uci1QRsMvHA9RnaBkcm', 'Jessa May Casuga', 'active', 1, NULL, '2026-05-09 21:36:05', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_roles`
--

CREATE TABLE `user_roles` (
  `user_id` int NOT NULL,
  `role_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `user_roles`
--

INSERT INTO `user_roles` (`user_id`, `role_id`) VALUES
(1, 1),
(2, 2);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_inventory_status`
-- (See below for the actual view)
--
CREATE TABLE `v_inventory_status` (
`product_id` int
,`product_name` varchar(150)
,`branch_id` int
,`branch_name` varchar(120)
,`batch_id` int
,`batch_number` varchar(60)
,`expiry_date` date
,`qty_on_hand` int
,`stock_status` varchar(3)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_sales_daily`
-- (See below for the actual view)
--
CREATE TABLE `v_sales_daily` (
`sale_day` date
,`total_sales` decimal(34,2)
,`total_transactions` bigint
);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_audit_logs_user` (`user_id`);

--
-- Indexes for table `branches`
--
ALTER TABLE `branches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_branches_name` (`name`);

--
-- Indexes for table `content`
--
ALTER TABLE `content`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `inventory_batches`
--
ALTER TABLE `inventory_batches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_batches_product_batch` (`product_id`,`batch_number`),
  ADD KEY `idx_batches_product_received` (`product_id`,`received_at`,`expiry_date`);
ALTER TABLE `inventory_batches` ADD FULLTEXT KEY `ft_batches_number` (`batch_number`) WITH PARSER `ngram`;

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_permissions_key` (`perm_key`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_products_branch_sku` (`branch_id`,`sku`),
  ADD KEY `idx_products_branch` (`branch_id`,`status`);
ALTER TABLE `products` ADD FULLTEXT KEY `ft_products_name` (`name`,`generic_name`,`sku`,`category`) WITH PARSER `ngram`;

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_reports_user` (`generated_by`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_roles_key` (`role_key`);

--
-- Indexes for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`role_id`,`permission_id`),
  ADD KEY `fk_role_permissions_perm` (`permission_id`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_sales_receipt` (`receipt_code`),
  ADD KEY `fk_sales_user` (`user_id`),
  ADD KEY `fk_sales_branch` (`branch_id`),
  ADD KEY `idx_sales_dates` (`sold_at`,`branch_id`,`user_id`);

--
-- Indexes for table `sales_items`
--
ALTER TABLE `sales_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_sales_items_product` (`product_id`),
  ADD KEY `fk_sales_items_batch` (`batch_id`),
  ADD KEY `idx_sales_items_sale` (`sale_id`);

--
-- Indexes for table `security_logs`
--
ALTER TABLE `security_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_security_logs_user` (`user_id`);

--
-- Indexes for table `site_settings`
--
ALTER TABLE `site_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_site_settings_key` (`setting_group`,`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_username` (`username`),
  ADD KEY `fk_users_branch` (`branch_id`);

--
-- Indexes for table `user_roles`
--
ALTER TABLE `user_roles`
  ADD PRIMARY KEY (`user_id`,`role_id`),
  ADD KEY `fk_user_roles_role` (`role_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `branches`
--
ALTER TABLE `branches`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `content`
--
ALTER TABLE `content`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory_batches`
--
ALTER TABLE `inventory_batches`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=58;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `sales_items`
--
ALTER TABLE `sales_items`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `security_logs`
--
ALTER TABLE `security_logs`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=109;

--
-- AUTO_INCREMENT for table `site_settings`
--
ALTER TABLE `site_settings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=158;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

-- --------------------------------------------------------

--
-- Structure for view `v_inventory_status`
--
DROP TABLE IF EXISTS `v_inventory_status`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_inventory_status`  AS SELECT `p`.`id` AS `product_id`, `p`.`name` AS `product_name`, `p`.`branch_id` AS `branch_id`, `br`.`name` AS `branch_name`, `b`.`id` AS `batch_id`, `b`.`batch_number` AS `batch_number`, `b`.`expiry_date` AS `expiry_date`, `b`.`qty_on_hand` AS `qty_on_hand`, (case when (`b`.`qty_on_hand` <= `p`.`reorder_level`) then 'Low' else 'OK' end) AS `stock_status` FROM (((`inventory_batches` `b` join `products` `p` on((`p`.`id` = `b`.`product_id`))) join `branches` `br` on((`br`.`id` = `p`.`branch_id`))) join (select 0 AS `archived`) `a` on(((`a`.`archived` = 0) and (`p`.`archived_at` is null)))) ;

-- --------------------------------------------------------

--
-- Structure for view `v_sales_daily`
--
DROP TABLE IF EXISTS `v_sales_daily`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_sales_daily`  AS SELECT cast(`s`.`sold_at` as date) AS `sale_day`, sum(`s`.`total_amount`) AS `total_sales`, count(`s`.`id`) AS `total_transactions` FROM (`sales` `s` join (select 1 AS `ok`) `f` on((`f`.`ok` = 1))) GROUP BY cast(`s`.`sold_at` as date) ;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `fk_audit_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `inventory_batches`
--
ALTER TABLE `inventory_batches`
  ADD CONSTRAINT `fk_batches_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`);

--
-- Constraints for table `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `fk_reports_user` FOREIGN KEY (`generated_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD CONSTRAINT `fk_role_permissions_perm` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`),
  ADD CONSTRAINT `fk_role_permissions_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);

--
-- Constraints for table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `fk_sales_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `fk_sales_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `sales_items`
--
ALTER TABLE `sales_items`
  ADD CONSTRAINT `fk_sales_items_batch` FOREIGN KEY (`batch_id`) REFERENCES `inventory_batches` (`id`),
  ADD CONSTRAINT `fk_sales_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_sales_items_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`);

--
-- Constraints for table `security_logs`
--
ALTER TABLE `security_logs`
  ADD CONSTRAINT `fk_security_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`);

--
-- Constraints for table `user_roles`
--
ALTER TABLE `user_roles`
  ADD CONSTRAINT `fk_user_roles_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`),
  ADD CONSTRAINT `fk_user_roles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
