-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: db
-- Generation Time: Dec 28, 2026 at 10:31 PM
-- Server version: 8.0.46
-- PHP Version: 8.3.38

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `town_tech`
--

-- --------------------------------------------------------

--
-- Table structure for table `attributes`
--

CREATE TABLE `attributes` (
  `id` bigint UNSIGNED NOT NULL,
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label_ar` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label_en` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `data_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'text',
  `unit` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `options` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attributes`
--

INSERT INTO `attributes` (`id`, `key`, `label_ar`, `label_en`, `data_type`, `unit`, `options`, `created_at`, `updated_at`) VALUES
(1, 'socket', 'المقبس (السوكيت)', 'Socket', 'enum', NULL, '[\"AM5\", \"AM4\", \"LGA1700\", \"LGA1200\"]', '2026-12-28 21:10:46', '2026-12-28 21:10:46'),
(2, 'cores', 'عدد الأنوية', 'Cores', 'number', NULL, NULL, '2026-12-28 21:11:07', '2026-12-28 21:11:07'),
(3, 'threads', 'عدد الخيوط', 'Threads', 'number', NULL, NULL, '2026-12-28 21:11:07', '2026-12-28 21:11:07'),
(4, 'base_clock_ghz', 'التردد الأساسي', 'Base Clock', 'number', 'GHz', NULL, '2026-12-28 21:11:09', '2026-12-28 21:11:09'),
(5, 'boost_clock_ghz', 'أقصى تردد', 'Boost Clock', 'number', 'GHz', NULL, '2026-12-28 21:11:09', '2026-12-28 21:11:09'),
(6, 'tdp_watts', 'استهلاك الطاقة', 'TDP', 'number', 'W', NULL, '2026-12-28 21:11:10', '2026-12-28 21:11:10'),
(7, 'integrated_graphics', 'كرت شاشة مدمج', 'Integrated Graphics', 'text', NULL, NULL, '2026-12-28 21:11:11', '2026-12-28 21:11:11'),
(8, 'supported_ram_type', 'أنواع الرام المدعومة', 'Supported RAM', 'text', NULL, '[\"DDR5\", \"DDR4\", \"DDR4, DDR5\"]', '2026-12-28 21:11:11', '2026-12-28 21:11:11'),
(9, 'chipset', 'الشرائح', 'Chipset', 'text', NULL, NULL, '2026-12-28 21:11:12', '2026-12-28 21:11:12'),
(10, 'form_factor', 'حجم اللوحة', 'Form Factor', 'text', NULL, NULL, '2026-12-28 21:11:13', '2026-12-28 21:11:13'),
(11, 'ram_type', 'نوع الرام', 'RAM Type', 'enum', NULL, '[\"DDR4\", \"DDR5\"]', '2026-12-28 21:11:13', '2026-12-28 21:11:13'),
(12, 'ram_slots', 'عدد فتحات الرام', 'RAM Slots', 'number', NULL, NULL, '2026-12-28 21:11:14', '2026-12-28 21:11:14'),
(13, 'max_ram_gb', 'أقصى سعة رام', 'Max RAM', 'number', 'GB', NULL, '2026-12-28 21:11:15', '2026-12-28 21:11:15'),
(14, 'max_ram_speed_mhz', 'أقصى سرعة رام', 'Max RAM Speed', 'number', 'MHz', NULL, '2026-12-28 21:11:15', '2026-12-28 21:11:15'),
(15, 'm2_slots', 'منافذ M.2', 'M.2 Slots', 'number', NULL, NULL, '2026-12-28 21:11:16', '2026-12-28 21:11:16'),
(16, 'sata_ports', 'منافذ SATA', 'SATA Ports', 'number', NULL, NULL, '2026-12-28 21:11:17', '2026-12-28 21:11:17'),
(17, 'pcie_version', 'نسخة PCIe', 'PCIe Version', 'text', NULL, NULL, '2026-12-28 21:11:19', '2026-12-28 21:11:19'),
(18, 'capacity_gb', 'السعة', 'Capacity', 'number', 'GB', NULL, '2026-12-28 21:11:20', '2026-12-28 21:11:20'),
(19, 'speed_mhz', 'السرعة', 'Speed', 'number', 'MHz', NULL, '2026-12-28 21:11:21', '2026-12-28 21:11:21'),
(20, 'sticks', 'عدد الشرائح', 'Sticks', 'number', NULL, NULL, '2026-12-28 21:11:22', '2026-12-28 21:11:22'),
(21, 'cas_latency', 'زمن الاستجابة CAS', 'CAS Latency', 'number', NULL, NULL, '2026-12-28 21:11:23', '2026-12-28 21:11:23'),
(22, 'rgb', 'إضاءة RGB', 'RGB', 'bool', NULL, NULL, '2026-12-28 21:11:24', '2026-12-28 21:11:24'),
(23, 'gpu_length_mm', 'طول الكارت', 'Length', 'number', 'mm', NULL, '2026-12-28 21:11:24', '2026-12-28 21:11:24'),
(24, 'vram_gb', 'ذاكرة الكارت', 'VRAM', 'number', 'GB', NULL, '2026-12-28 21:11:24', '2026-12-28 21:11:24'),
(25, 'recommended_psu_watts', 'الباور الموصى به', 'Recommended PSU', 'number', 'W', NULL, '2026-12-28 21:11:25', '2026-12-28 21:11:25'),
(26, 'max_refresh_rate_hz', 'أقصى معدل تحديث', 'Max Refresh Rate', 'number', 'Hz', NULL, '2026-12-28 21:11:26', '2026-12-28 21:11:26'),
(27, 'max_resolution', 'أقصى دقة', 'Max Resolution', 'text', NULL, NULL, '2026-12-28 21:11:26', '2026-12-28 21:11:26'),
(28, 'storage_interface', 'واجهة التوصيل', 'Interface', 'enum', NULL, '[\"NVMe PCIe Gen4\", \"NVMe PCIe Gen3\", \"SATA III\"]', '2026-12-28 21:11:26', '2026-12-28 21:11:26'),
(29, 'read_speed_mbs', 'سرعة القراءة', 'Read Speed', 'number', 'MB/s', NULL, '2026-12-28 21:11:27', '2026-12-28 21:11:27'),
(30, 'wattage', 'القدرة', 'Wattage', 'number', 'W', NULL, '2026-12-28 21:11:28', '2026-12-28 21:11:28'),
(31, 'efficiency_rating', 'شهادة الكفاءة', 'Efficiency', 'text', NULL, NULL, '2026-12-28 21:11:28', '2026-12-28 21:11:28'),
(32, 'modular', 'نوع الكابلات', 'Modular', 'enum', NULL, '[\"Full\", \"Semi\", \"None\"]', '2026-12-28 21:11:28', '2026-12-28 21:11:28'),
(33, 'pcie_8pin_count', 'منافذ PCIe 8-pin', 'PCIe 8-pin', 'number', NULL, NULL, '2026-12-28 21:11:28', '2026-12-28 21:11:28'),
(34, 'case_size', 'حجم الكيس', 'Case Size', 'text', NULL, NULL, '2026-12-28 21:11:29', '2026-12-28 21:11:29'),
(35, 'supported_mb_form_factors', 'المذربوردات المدعومة', 'Supported Boards', 'text', NULL, NULL, '2026-12-28 21:11:29', '2026-12-28 21:11:29'),
(36, 'max_gpu_length_mm', 'أقصى طول كارت', 'Max GPU Length', 'number', 'mm', NULL, '2026-12-28 21:11:29', '2026-12-28 21:11:29'),
(37, 'max_cooler_height_mm', 'أقصى ارتفاع مبرد', 'Max Cooler Height', 'number', 'mm', NULL, '2026-12-28 21:11:30', '2026-12-28 21:11:30'),
(38, 'drive_bays', 'أماكن الهاردات', 'Drive Bays', 'text', NULL, NULL, '2026-12-28 21:11:30', '2026-12-28 21:11:30'),
(39, 'cooler_type', 'نوع المبرد', 'Cooler Type', 'enum', NULL, '[\"Air\", \"AIO Liquid\"]', '2026-12-28 21:11:31', '2026-12-28 21:11:31'),
(40, 'cooler_height_mm', 'ارتفاع المبرد', 'Height', 'number', 'mm', NULL, '2026-12-28 21:11:31', '2026-12-28 21:11:31'),
(41, 'radiator_size_mm', 'حجم الرادياتير', 'Radiator Size', 'number', 'mm', NULL, '2026-12-28 21:11:31', '2026-12-28 21:11:31'),
(42, 'socket_support', 'المقابس المدعومة', 'Socket Support', 'text', NULL, NULL, '2026-12-28 21:11:31', '2026-12-28 21:11:31'),
(43, 'screen_size_inch', 'حجم الشاشة', 'Screen Size', 'number', 'inch', NULL, '2026-12-28 21:11:32', '2026-12-28 21:11:32'),
(44, 'resolution', 'الدقة', 'Resolution', 'enum', NULL, '[\"1920x1080\", \"2560x1440\", \"3840x2160\"]', '2026-12-28 21:11:33', '2026-12-28 21:11:33'),
(45, 'refresh_rate_hz', 'معدل التحديث', 'Refresh Rate', 'number', 'Hz', NULL, '2026-12-28 21:11:33', '2026-12-28 21:11:33'),
(46, 'panel_type', 'نوع اللوحة', 'Panel Type', 'enum', NULL, '[\"IPS\", \"VA\", \"TN\", \"OLED\"]', '2026-12-28 21:11:33', '2026-12-28 21:11:33'),
(47, 'response_time_ms', 'زمن الاستجابة', 'Response Time', 'number', 'ms', NULL, '2026-12-28 21:11:33', '2026-12-28 21:11:33');

-- --------------------------------------------------------

--
-- Table structure for table `attribute_main_category`
--

CREATE TABLE `attribute_main_category` (
  `id` bigint UNSIGNED NOT NULL,
  `attribute_id` bigint UNSIGNED NOT NULL,
  `main_category_id` bigint UNSIGNED NOT NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT '0',
  `is_filterable` tinyint(1) NOT NULL DEFAULT '0',
  `sort_order` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attribute_main_category`
--

INSERT INTO `attribute_main_category` (`id`, `attribute_id`, `main_category_id`, `is_required`, `is_filterable`, `sort_order`, `created_at`, `updated_at`) VALUES
(2, 1, 1, 1, 1, 1, '2026-12-28 21:11:06', '2026-12-28 21:11:06'),
(3, 1, 2, 1, 1, 1, '2026-12-28 21:11:07', '2026-12-28 21:11:07'),
(4, 2, 1, 0, 1, 2, '2026-12-28 21:11:07', '2026-12-28 21:11:07'),
(5, 3, 1, 0, 0, 3, '2026-12-28 21:11:08', '2026-12-28 21:11:08'),
(6, 4, 1, 0, 0, 4, '2026-12-28 21:11:09', '2026-12-28 21:11:09'),
(7, 5, 1, 0, 0, 5, '2026-12-28 21:11:09', '2026-12-28 21:11:09'),
(8, 6, 1, 0, 0, 6, '2026-12-28 21:11:11', '2026-12-28 21:11:11'),
(9, 6, 4, 0, 0, 2, '2026-12-28 21:11:11', '2026-12-28 21:11:11'),
(10, 7, 1, 0, 0, 7, '2026-12-28 21:11:11', '2026-12-28 21:11:11'),
(11, 8, 1, 0, 0, 8, '2026-12-28 21:11:11', '2026-12-28 21:11:11'),
(12, 9, 2, 0, 0, 2, '2026-12-28 21:11:12', '2026-12-28 21:11:12'),
(13, 10, 2, 1, 1, 3, '2026-12-28 21:11:13', '2026-12-28 21:11:13'),
(14, 10, 5, 0, 1, 3, '2026-12-28 21:11:13', '2026-12-28 21:11:13'),
(15, 11, 2, 1, 1, 4, '2026-12-28 21:11:13', '2026-12-28 21:11:13'),
(16, 11, 3, 1, 1, 1, '2026-12-28 21:11:14', '2026-12-28 21:11:14'),
(17, 12, 2, 0, 0, 5, '2026-12-28 21:11:15', '2026-12-28 21:11:15'),
(18, 13, 2, 0, 0, 6, '2026-12-28 21:11:15', '2026-12-28 21:11:15'),
(19, 14, 2, 0, 0, 7, '2026-12-28 21:11:16', '2026-12-28 21:11:16'),
(20, 15, 2, 0, 0, 8, '2026-12-28 21:11:16', '2026-12-28 21:11:16'),
(21, 16, 2, 0, 0, 9, '2026-12-28 21:11:19', '2026-12-28 21:11:19'),
(22, 17, 2, 0, 0, 10, '2026-12-28 21:11:19', '2026-12-28 21:11:19'),
(23, 18, 3, 1, 1, 2, '2026-12-28 21:11:20', '2026-12-28 21:11:20'),
(24, 18, 5, 0, 1, 2, '2026-12-28 21:11:21', '2026-12-28 21:11:21'),
(25, 19, 3, 0, 1, 3, '2026-12-28 21:11:22', '2026-12-28 21:11:22'),
(26, 20, 3, 0, 0, 4, '2026-12-28 21:11:23', '2026-12-28 21:11:23'),
(27, 21, 3, 0, 0, 5, '2026-12-28 21:11:23', '2026-12-28 21:11:23'),
(28, 22, 3, 0, 0, 6, '2026-12-28 21:11:24', '2026-12-28 21:11:24'),
(29, 23, 4, 0, 0, 1, '2026-12-28 21:11:24', '2026-12-28 21:11:24'),
(30, 24, 4, 0, 1, 3, '2026-12-28 21:11:25', '2026-12-28 21:11:25'),
(31, 25, 4, 0, 0, 4, '2026-12-28 21:11:25', '2026-12-28 21:11:25'),
(32, 26, 4, 0, 0, 5, '2026-12-28 21:11:26', '2026-12-28 21:11:26'),
(33, 27, 4, 0, 0, 6, '2026-12-28 21:11:26', '2026-12-28 21:11:26'),
(34, 28, 5, 1, 1, 1, '2026-12-28 21:11:27', '2026-12-28 21:11:27'),
(35, 29, 5, 0, 0, 4, '2026-12-28 21:11:28', '2026-12-28 21:11:28'),
(36, 30, 6, 1, 1, 1, '2026-12-28 21:11:28', '2026-12-28 21:11:28'),
(37, 31, 6, 0, 0, 2, '2026-12-28 21:11:28', '2026-12-28 21:11:28'),
(38, 32, 6, 0, 0, 3, '2026-12-28 21:11:28', '2026-12-28 21:11:28'),
(39, 33, 6, 0, 0, 4, '2026-12-28 21:11:29', '2026-12-28 21:11:29'),
(40, 34, 7, 0, 0, 1, '2026-12-28 21:11:29', '2026-12-28 21:11:29'),
(41, 35, 7, 0, 0, 2, '2026-12-28 21:11:29', '2026-12-28 21:11:29'),
(42, 36, 7, 0, 0, 3, '2026-12-28 21:11:30', '2026-12-28 21:11:30'),
(43, 37, 7, 0, 0, 4, '2026-12-28 21:11:30', '2026-12-28 21:11:30'),
(44, 38, 7, 0, 0, 5, '2026-12-28 21:11:30', '2026-12-28 21:11:30'),
(45, 39, 8, 1, 1, 1, '2026-12-28 21:11:31', '2026-12-28 21:11:31'),
(46, 40, 8, 0, 0, 2, '2026-12-28 21:11:31', '2026-12-28 21:11:31'),
(47, 41, 8, 0, 0, 3, '2026-12-28 21:11:31', '2026-12-28 21:11:31'),
(48, 42, 8, 0, 0, 4, '2026-12-28 21:11:32', '2026-12-28 21:11:32'),
(49, 43, 9, 0, 0, 1, '2026-12-28 21:11:32', '2026-12-28 21:11:32'),
(50, 44, 9, 1, 1, 2, '2026-12-28 21:11:33', '2026-12-28 21:11:33'),
(51, 45, 9, 0, 1, 3, '2026-12-28 21:11:33', '2026-12-28 21:11:33'),
(52, 46, 9, 0, 1, 4, '2026-12-28 21:11:33', '2026-12-28 21:11:33'),
(53, 47, 9, 0, 0, 5, '2026-12-28 21:11:33', '2026-12-28 21:11:33');

-- --------------------------------------------------------

--
-- Table structure for table `brands`
--

CREATE TABLE `brands` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `logo_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `brands`
--

INSERT INTO `brands` (`id`, `name`, `slug`, `logo_url`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'AMD', 'amd', 'brands/amd.webp', 1, 1, '2026-12-28 21:10:44', '2026-12-28 21:10:44'),
(2, 'Intel', 'intel', 'brands/intel.webp', 1, 2, '2026-12-28 21:10:44', '2026-12-28 21:10:44'),
(3, 'MSI', 'msi', 'brands/msi.webp', 1, 3, '2026-12-28 21:10:44', '2026-12-28 21:10:44'),
(4, 'ASUS', 'asus', 'brands/asus.webp', 1, 4, '2026-12-28 21:10:45', '2026-12-28 21:10:45'),
(5, 'Gigabyte', 'gigabyte', 'brands/gigabyte.webp', 1, 5, '2026-12-28 21:10:45', '2026-12-28 21:10:45'),
(6, 'Corsair', 'corsair', 'brands/corsair.webp', 1, 6, '2026-12-28 21:10:46', '2026-12-28 21:10:46'),
(7, 'Kingston', 'kingston', 'brands/kingston.webp', 1, 7, '2026-12-28 21:10:46', '2026-12-28 21:10:46'),
(8, 'Samsung', 'samsung', 'brands/samsung.webp', 1, 8, '2026-12-28 21:10:46', '2026-12-28 21:10:46'),
(9, 'Cooler Master', 'cooler-master', 'brands/cooler-master.webp', 1, 9, '2026-12-28 21:10:46', '2026-12-28 21:10:46'),
(10, 'DeepCool', 'deepcool', 'brands/deepcool.webp', 1, 10, '2026-12-28 21:10:46', '2026-12-28 21:10:46'),
(11, 'Logitech', 'logitech', 'brands/logitech.webp', 1, 11, '2026-12-28 21:10:46', '2026-12-28 21:10:46'),
(12, 'TP-Link', 'tp-link', 'brands/tp-link.webp', 1, 12, '2026-12-28 21:10:46', '2026-12-28 21:10:46');

-- --------------------------------------------------------

--
-- Table structure for table `builds`
--

CREATE TABLE `builds` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `platform` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `use_case` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `assembly_fee_egp` decimal(10,2) NOT NULL DEFAULT '0.00',
  `discount_egp` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total_egp` decimal(10,2) NOT NULL DEFAULT '0.00',
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `sort_order` int NOT NULL DEFAULT '0',
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `customer_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `customer_phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `quote_requested` tinyint(1) NOT NULL DEFAULT '0',
  `request_status` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `converted_order_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `builds`
--

INSERT INTO `builds` (`id`, `name`, `slug`, `description`, `platform`, `image_path`, `use_case`, `status`, `assembly_fee_egp`, `discount_egp`, `total_egp`, `is_featured`, `sort_order`, `user_id`, `customer_name`, `customer_phone`, `notes`, `quote_requested`, `request_status`, `converted_order_id`, `created_at`, `updated_at`) VALUES
(1, 'تجميعة تاون تك جيمنج — RTX 4060', 'town-tech-gaming-rtx-4060', 'تجميعة جيمنج متكاملة جاهزة للتشغيل فورًا: معالج AMD Ryzen 5 7600 مع مذربورد MSI B650M DDR5 ورام Corsair Vengeance DDR5 16GB بسرعة 6000MHz، وكارت شاشة Gigabyte RTX 4060 EAGLE OC 8GB، وهارد Kingston NV2 1TB NVMe، وباور Cooler Master 650W Bronze، وكيس MSI MAG Forge M100A مع مبرد DeepCool AK400، بالإضافة إلى شاشة Samsung Odyssey G4 25 بوصة 240Hz.\n\nالتجميعة بتتبني وتتختبر بالكامل في معمل تاون تك قبل التسليم، والسعر شامل التجميع والاختبار وتنزيل تعريفات القطع. كل قطعة عليها ضمان الوكيل المعتمد.', NULL, 'builds/town-tech-gaming-rtx-4060.webp', 'gaming', 'published', 0.00, 1800.00, 51000.00, 1, 1, NULL, NULL, NULL, NULL, 0, NULL, NULL, '2026-12-28 21:12:21', '2026-12-28 21:12:23'),
(2, 'تجميعة تاون تك أوفيس — Core i5', 'town-tech-office-core-i5', 'تجميعة مكتبية سريعة وهادية للعمل والدراسة والاستخدام اليومي: معالج Intel Core i5-13400F بعشرة أنوية مع مذربورد ASUS Prime B760M-K D4 ورام Kingston FURY Beast DDR4 16GB وهارد Kingston NV2 1TB NVMe، مع باور Cooler Master MWE 650 Bronze وكيس MSI MAG Forge M100A ومبرد DeepCool AK400.\n\nمناسبة للبرامج المكتبية والمتصفح وتعدد المهام، وقابلة للتطوير بإضافة كارت شاشة منفصل في أي وقت. السعر شامل التجميع والاختبار وتنزيل الويندوز والتعريفات.', NULL, 'builds/town-tech-office-core-i5.webp', 'office', 'published', 0.00, 600.00, 23500.00, 1, 2, NULL, NULL, NULL, NULL, 0, NULL, NULL, '2026-12-28 21:12:23', '2026-12-28 21:12:25');

-- --------------------------------------------------------

--
-- Table structure for table `build_items`
--

CREATE TABLE `build_items` (
  `id` bigint UNSIGNED NOT NULL,
  `build_id` bigint UNSIGNED NOT NULL,
  `product_id` bigint UNSIGNED NOT NULL,
  `slot` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` int NOT NULL DEFAULT '1',
  `unit_price_egp` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `build_items`
--

INSERT INTO `build_items` (`id`, `build_id`, `product_id`, `slot`, `quantity`, `unit_price_egp`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'cpu', 1, 9000.00, '2026-12-28 21:12:21', '2026-12-28 21:12:21'),
(2, 1, 3, 'motherboard', 1, 6800.00, '2026-12-28 21:12:21', '2026-12-28 21:12:21'),
(3, 1, 5, 'ram', 1, 2800.00, '2026-12-28 21:12:21', '2026-12-28 21:12:21'),
(4, 1, 7, 'gpu', 1, 14500.00, '2026-12-28 21:12:21', '2026-12-28 21:12:21'),
(5, 1, 8, 'storage', 1, 2300.00, '2026-12-28 21:12:22', '2026-12-28 21:12:22'),
(6, 1, 9, 'psu', 1, 2900.00, '2026-12-28 21:12:22', '2026-12-28 21:12:22'),
(7, 1, 10, 'case', 1, 1800.00, '2026-12-28 21:12:22', '2026-12-28 21:12:22'),
(8, 1, 11, 'cooler', 1, 1200.00, '2026-12-28 21:12:23', '2026-12-28 21:12:23'),
(9, 1, 12, 'monitor', 1, 11500.00, '2026-12-28 21:12:23', '2026-12-28 21:12:23'),
(10, 2, 2, 'cpu', 1, 8700.00, '2026-12-28 21:12:23', '2026-12-28 21:12:23'),
(11, 2, 4, 'motherboard', 1, 5500.00, '2026-12-28 21:12:23', '2026-12-28 21:12:23'),
(12, 2, 6, 'ram', 1, 1700.00, '2026-12-28 21:12:23', '2026-12-28 21:12:23'),
(13, 2, 8, 'storage', 1, 2300.00, '2026-12-28 21:12:24', '2026-12-28 21:12:24'),
(14, 2, 9, 'psu', 1, 2900.00, '2026-12-28 21:12:24', '2026-12-28 21:12:24'),
(15, 2, 10, 'case', 1, 1800.00, '2026-12-28 21:12:24', '2026-12-28 21:12:24'),
(16, 2, 11, 'cooler', 1, 1200.00, '2026-12-28 21:12:24', '2026-12-28 21:12:24');

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `carts`
--

CREATE TABLE `carts` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `guest_token` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `carts`
--

INSERT INTO `carts` (`id`, `user_id`, `guest_token`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, '2026-12-28 21:18:36', '2026-12-28 21:18:36');

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

CREATE TABLE `cart_items` (
  `id` bigint UNSIGNED NOT NULL,
  `cart_id` bigint UNSIGNED NOT NULL,
  `item_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `item_id` bigint UNSIGNED NOT NULL,
  `variant_id` bigint UNSIGNED DEFAULT NULL,
  `quantity` int NOT NULL DEFAULT '1',
  `unit_price_egp` decimal(10,2) NOT NULL,
  `meta` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cart_items`
--

INSERT INTO `cart_items` (`id`, `cart_id`, `item_type`, `item_id`, `variant_id`, `quantity`, `unit_price_egp`, `meta`, `created_at`, `updated_at`) VALUES
(1, 1, 'product', 2, NULL, 1, 9500.00, '{\"name\": \"معالج Intel Core i5-13400F\", \"image\": \"products/intel-core-i5-13400f/main.webp\"}', '2026-12-28 21:52:18', '2026-12-28 22:14:37'),
(2, 1, 'build', 1, NULL, 1, 51000.00, '{\"name\": \"تجميعة تاون تك جيمنج — RTX 4060\", \"image\": \"builds/town-tech-gaming-rtx-4060.webp\", \"parts\": [{\"name\": \"معالج AMD Ryzen 5 7600\", \"slot\": \"cpu\", \"image\": \"products/amd-ryzen-5-7600/main.webp\", \"name_en\": \"AMD Ryzen 5 7600\", \"quantity\": 1, \"product_id\": 1, \"slot_label_ar\": \"المعالج\", \"slot_label_en\": \"Processor\", \"line_total_egp\": \"9000.00\", \"unit_price_egp\": \"9000.00\"}, {\"name\": \"مذربورد MSI PRO B650M-A WIFI\", \"slot\": \"motherboard\", \"image\": \"products/msi-pro-b650m-a-wifi/main.webp\", \"name_en\": \"MSI PRO B650M-A WIFI\", \"quantity\": 1, \"product_id\": 3, \"slot_label_ar\": \"المذربورد\", \"slot_label_en\": \"Motherboard\", \"line_total_egp\": \"6800.00\", \"unit_price_egp\": \"6800.00\"}, {\"name\": \"رام Corsair Vengeance RGB DDR5 16GB 6000\", \"slot\": \"ram\", \"image\": \"products/corsair-vengeance-rgb-ddr5-16gb-6000/main.webp\", \"name_en\": \"Corsair Vengeance RGB DDR5 16GB 6000\", \"quantity\": 1, \"product_id\": 5, \"slot_label_ar\": \"الرام\", \"slot_label_en\": \"Memory\", \"line_total_egp\": \"2800.00\", \"unit_price_egp\": \"2800.00\"}, {\"name\": \"كارت شاشة Gigabyte GeForce RTX 4060 EAGLE OC 8G\", \"slot\": \"gpu\", \"image\": \"products/gigabyte-geforce-rtx-4060-eagle-oc-8g/main.webp\", \"name_en\": \"Gigabyte GeForce RTX 4060 EAGLE OC 8G\", \"quantity\": 1, \"product_id\": 7, \"slot_label_ar\": \"كارت الشاشة\", \"slot_label_en\": \"Graphics card\", \"line_total_egp\": \"14500.00\", \"unit_price_egp\": \"14500.00\"}, {\"name\": \"هارد Kingston NV2 1TB NVMe SSD\", \"slot\": \"storage\", \"image\": \"products/kingston-nv2-1tb-nvme-ssd/main.webp\", \"name_en\": \"Kingston NV2 1TB NVMe SSD\", \"quantity\": 1, \"product_id\": 8, \"slot_label_ar\": \"التخزين\", \"slot_label_en\": \"Storage\", \"line_total_egp\": \"2300.00\", \"unit_price_egp\": \"2300.00\"}, {\"name\": \"باور سبلاي Cooler Master MWE 650 Bronze V2\", \"slot\": \"psu\", \"image\": \"products/cooler-master-mwe-650-bronze-v2/main.webp\", \"name_en\": \"Cooler Master MWE 650 Bronze V2\", \"quantity\": 1, \"product_id\": 9, \"slot_label_ar\": \"الباور سبلاي\", \"slot_label_en\": \"Power supply\", \"line_total_egp\": \"2900.00\", \"unit_price_egp\": \"2900.00\"}, {\"name\": \"كيس MSI MAG Forge M100A\", \"slot\": \"case\", \"image\": \"products/msi-mag-forge-m100a/main.webp\", \"name_en\": \"MSI MAG Forge M100A\", \"quantity\": 1, \"product_id\": 10, \"slot_label_ar\": \"الكيس\", \"slot_label_en\": \"Case\", \"line_total_egp\": \"1800.00\", \"unit_price_egp\": \"1800.00\"}, {\"name\": \"مبرد DeepCool AK400\", \"slot\": \"cooler\", \"image\": \"products/deepcool-ak400/main.webp\", \"name_en\": \"DeepCool AK400\", \"quantity\": 1, \"product_id\": 11, \"slot_label_ar\": \"التبريد\", \"slot_label_en\": \"Cooling\", \"line_total_egp\": \"1200.00\", \"unit_price_egp\": \"1200.00\"}, {\"name\": \"شاشة Samsung Odyssey G4 25 بوصة 240Hz\", \"slot\": \"monitor\", \"image\": \"products/samsung-odyssey-g4-25-240hz/main.webp\", \"name_en\": \"Samsung Odyssey G4 25\\\" 240Hz\", \"quantity\": 1, \"product_id\": 12, \"slot_label_ar\": \"الشاشة\", \"slot_label_en\": \"Monitor\", \"line_total_egp\": \"11500.00\", \"unit_price_egp\": \"11500.00\"}], \"build_id\": 1}', '2026-12-28 22:14:13', '2026-12-28 22:14:38');

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint UNSIGNED NOT NULL,
  `reserved_at` int UNSIGNED DEFAULT NULL,
  `available_at` int UNSIGNED NOT NULL,
  `created_at` int UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `main_categories`
--

CREATE TABLE `main_categories` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_en` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `image_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `main_categories`
--

INSERT INTO `main_categories` (`id`, `name`, `name_en`, `slug`, `description`, `image_url`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'المعالجات', 'Processors', 'processors', 'معالجات AMD و Intel بأحدث الأجيال لتجميعة قوية للألعاب والعمل والتصميم.', 'categories/processors.webp', 1, 1, '2026-12-28 21:10:35', '2026-12-28 21:10:35'),
(2, 'المذربوردات', 'Motherboards', 'motherboards', 'مذربوردات AM5 و LGA1700 من أفضل الماركات، بمنافذ M.2 وواي فاي و DDR4 أو DDR5.', 'categories/motherboards.webp', 1, 2, '2026-12-28 21:10:36', '2026-12-28 21:10:36'),
(3, 'الرامات', 'Memory', 'memory', 'رامات DDR4 و DDR5 بسرعات عالية وأحجام تناسب التصميم والألعاب والاستخدام اليومي.', 'categories/memory.webp', 1, 3, '2026-12-28 21:10:36', '2026-12-28 21:10:36'),
(4, 'كروت الشاشة', 'Graphics Cards', 'graphics-cards', 'كروت شاشة لأقوى الألعاب والرندر، بذاكرة VRAM كافية ودعم أحدث التقنيات.', 'categories/graphics-cards.webp', 1, 4, '2026-12-28 21:10:37', '2026-12-28 21:10:37'),
(5, 'وحدات التخزين', 'Storage', 'storage', 'هاردات SSD من نوع NVMe و SATA بسرعات قراءة عالية ومساحات تخزين كبيرة.', 'categories/storage.webp', 1, 5, '2026-12-28 21:10:39', '2026-12-28 21:10:39'),
(6, 'الباور سبلاي', 'Power Supplies', 'power-supplies', 'مزودات طاقة موثوقة بشهادات 80 PLUS وقدرات وات مناسبة لكل تجميعة.', 'categories/power-supplies.webp', 1, 6, '2026-12-28 21:10:39', '2026-12-28 21:10:39'),
(7, 'الكيسات', 'Cases', 'cases', 'كيسات بتصميمات عصرية وتهوية ممتازة تدعم مختلف مقاسات المذربوردات والكروت.', 'categories/cases.webp', 1, 7, '2026-12-28 21:10:40', '2026-12-28 21:10:40'),
(8, 'التبريد', 'Cooling', 'cooling', 'مبردات هوائية ومائية للحفاظ على درجات حرارة منخفضة وأداء ثابت.', 'categories/cooling.webp', 1, 8, '2026-12-28 21:10:40', '2026-12-28 21:10:40'),
(9, 'الشاشات', 'Monitors', 'monitors', 'شاشات جيمنج ومكتبية بدقات مختلفة ومعدلات تحديث عالية.', 'categories/monitors.webp', 1, 9, '2026-12-28 21:10:41', '2026-12-28 21:10:41'),
(10, 'الكيبوردات', 'Keyboards', 'keyboards', 'كيبوردات ميكانيكية ومكتبية للجيمنج والكتابة اليومية.', 'categories/keyboards.webp', 1, 10, '2026-12-28 21:10:42', '2026-12-28 21:10:42'),
(11, 'الماوسات', 'Mice', 'mice', 'ماوسات جيمنج بدقة استشعار عالية وتصميم مريح.', 'categories/mice.webp', 1, 11, '2026-12-28 21:10:42', '2026-12-28 21:10:42'),
(12, 'اللابتوبات', 'Laptops', 'laptops', 'لابتوبات للدراسة والعمل والألعاب من ماركات عالمية.', 'categories/laptops.webp', 1, 12, '2026-12-28 21:10:42', '2026-12-28 21:10:42'),
(13, 'أجهزة مكتبية', 'Desktop PCs', 'desktops', 'أجهزة كمبيوتر متكاملة جاهزة للاستخدام المكتبي والمنزلي.', 'categories/desktops.webp', 1, 13, '2026-12-28 21:10:42', '2026-12-28 21:10:42'),
(14, 'الشبكات', 'Networking', 'networking', 'راوترات ومقسمات شبكة ومحولات واي فاي لتغطية منزلك أو مكتبك.', 'categories/networking.webp', 1, 14, '2026-12-28 21:10:43', '2026-12-28 21:10:43'),
(15, 'الإكسسوارات', 'Accessories', 'accessories', 'إكسسوارات وملحقات متنوعة لتكملة تجهيزاتك.', 'categories/accessories.webp', 1, 15, '2026-12-28 21:10:44', '2026-12-28 21:10:44');

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int UNSIGNED NOT NULL,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '2026_01_01_000001_create_users_and_infra_tables', 1),
(2, '2026_01_01_000002_create_catalogue_tables', 1),
(3, '2026_01_01_000003_create_builds_tables', 1),
(4, '2026_01_01_000004_create_cart_tables', 1),
(5, '2026_01_01_000005_create_shipping_rates_table', 1),
(6, '2026_01_01_000006_create_orders_tables', 1),
(7, '2026_01_01_000007_create_settings_table', 1),
(8, '2026_12_28_232016_add_platform_to_products_and_builds_tables', 2),
(9, '2026_12_29_000001_create_platforms_table', 3);

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` bigint UNSIGNED NOT NULL,
  `order_number` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `customer_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `governorate` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `subtotal_egp` decimal(10,2) NOT NULL,
  `shipping_egp` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total_egp` decimal(10,2) NOT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `payment_method` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cash_on_delivery',
  `payment_status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `shipping_pending` tinyint(1) NOT NULL DEFAULT '0',
  `cancelled_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `access_token` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` bigint UNSIGNED NOT NULL,
  `order_id` bigint UNSIGNED NOT NULL,
  `item_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `item_id` bigint UNSIGNED DEFAULT NULL,
  `variant_id` bigint UNSIGNED DEFAULT NULL,
  `name_snapshot` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unit_price_egp` decimal(10,2) NOT NULL,
  `quantity` int NOT NULL DEFAULT '1',
  `parts_snapshot` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `personal_access_tokens`
--

CREATE TABLE `personal_access_tokens` (
  `id` bigint UNSIGNED NOT NULL,
  `tokenable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenable_id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` text COLLATE utf8mb4_unicode_ci,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `personal_access_tokens`
--

INSERT INTO `personal_access_tokens` (`id`, `tokenable_type`, `tokenable_id`, `name`, `token`, `abilities`, `last_used_at`, `expires_at`, `created_at`, `updated_at`) VALUES
(1, 'App\\Models\\User', 1, 'auth', 'a73492469d747782887f63eb6bf36154704caf6951e57c1e685896ab9bfc35d8', '[\"*\"]', NULL, NULL, '2026-12-28 21:18:35', '2026-12-28 21:18:35'),
(2, 'App\\Models\\User', 1, 'auth', '4b601b2e591dff5567a6314fba1f77f1270f7751df7d505bf3c8648e7c7aa613', '[\"*\"]', '2026-12-28 21:29:35', NULL, '2026-12-28 21:29:24', '2026-12-28 21:29:35'),
(3, 'App\\Models\\User', 1, 'auth', 'e06db9ea31603770802ce3438bc05e5d20f4613b960d6509254777cb8441b4ef', '[\"*\"]', NULL, NULL, '2026-12-28 21:39:47', '2026-12-28 21:39:47'),
(4, 'App\\Models\\User', 1, 'auth', 'dd330bd8651c7f517246d1ceeb75d5a506af58ded1bb40ce7292e0deb69a2489', '[\"*\"]', NULL, NULL, '2026-12-28 21:39:48', '2026-12-28 21:39:48'),
(10, 'App\\Models\\User', 1, 'auth', 'be95d3cd731f57068d95474171aa443e19629d22309d4295d4da776f9cb25bce', '[\"*\"]', '2026-12-29 00:29:10', NULL, '2026-12-29 00:12:10', '2026-12-29 00:29:10');

-- --------------------------------------------------------

--
-- Table structure for table `platforms`
--

CREATE TABLE `platforms` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_en` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sockets` json DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `platforms`
--

INSERT INTO `platforms` (`id`, `name`, `name_en`, `slug`, `sockets`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'AMD (Ryzen)', 'AMD (Ryzen)', 'amd', '[\"AM4\", \"AM5\"]', 1, 1, '2026-12-29 00:25:13', '2026-12-29 00:25:13'),
(2, 'Intel', 'Intel', 'intel', '[\"LGA1200\", \"LGA1700\", \"LGA1851\"]', 1, 2, '2026-12-29 00:25:13', '2026-12-29 00:25:13');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_en` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext COLLATE utf8mb4_unicode_ci,
  `description_en` longtext COLLATE utf8mb4_unicode_ci,
  `brand_id` bigint UNSIGNED DEFAULT NULL,
  `main_category_id` bigint UNSIGNED NOT NULL,
  `product_type_id` bigint UNSIGNED DEFAULT NULL,
  `platform` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'shared',
  `price_egp` decimal(10,2) NOT NULL,
  `build_price_egp` decimal(10,2) DEFAULT NULL,
  `price_usd` decimal(10,2) DEFAULT NULL,
  `compare_at_price_egp` decimal(10,2) DEFAULT NULL,
  `sku` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `stock_quantity` int NOT NULL DEFAULT '0',
  `low_stock_alert` int NOT NULL DEFAULT '3',
  `warranty_months` int DEFAULT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int NOT NULL DEFAULT '0',
  `search_normalized` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `name_en`, `slug`, `description`, `description_en`, `brand_id`, `main_category_id`, `product_type_id`, `platform`, `price_egp`, `build_price_egp`, `price_usd`, `compare_at_price_egp`, `sku`, `stock_quantity`, `low_stock_alert`, `warranty_months`, `status`, `is_active`, `sort_order`, `search_normalized`, `created_at`, `updated_at`) VALUES
(1, 'معالج AMD Ryzen 5 7600', 'AMD Ryzen 5 7600', 'amd-ryzen-5-7600', 'معالج AMD Ryzen 5 7600 بستة أنوية و12 خيط، مبني على معمارية Zen 4 ومقبس AM5. أداء ممتاز للألعاب والاستخدام اليومي مع كارت شاشة مدمج وكفاءة عالية في استهلاك الطاقة.', 'AMD Ryzen 5 7600 processor with 6 cores and 12 threads on the AM5 platform (Zen 4). Great gaming and everyday performance with integrated graphics and 65W TDP.', 1, 1, NULL, 'shared', 10000.00, 9000.00, 200.00, 10800.00, 'AMD-R5-7600', 12, 3, 36, 'published', 1, 1, 'معالج amd ryzen 5 7600 amd ryzen 5 7600 amd-r5-7600 amd', '2026-12-28 21:11:39', '2026-12-28 21:11:39'),
(2, 'معالج Intel Core i5-13400F', 'Intel Core i5-13400F', 'intel-core-i5-13400f', 'معالج Intel Core i5-13400F بعشرة أنوية و16 خيط (6 أداء + 4 كفاءة) ومقبس LGA1700. خيار ممتاز لتجميعات الألعاب والمكتبية مع كارت شاشة منفصل.', 'Intel Core i5-13400F with 10 cores (6P + 4E) and 16 threads, LGA1700 socket, up to 4.6 GHz. A great value gaming and office CPU paired with a dedicated graphics card.', 2, 1, NULL, 'shared', 9500.00, 8700.00, 190.00, 10200.00, 'INT-I5-13400F', 10, 3, 36, 'published', 1, 2, 'معالج intel core i5-13400f intel core i5-13400f int-i5-13400f intel', '2026-12-28 21:11:42', '2026-12-28 21:11:42'),
(3, 'مذربورد MSI PRO B650M-A WIFI', 'MSI PRO B650M-A WIFI', 'msi-pro-b650m-a-wifi', 'مذربورد MSI PRO B650M-A WIFI بمقاس Micro-ATX ومقبس AM5، تدعم رامات DDR5 بسرعة تصل إلى 6400 ميجاهرتز ومنفذين M.2 مع واي فاي 6E وشبكة 2.5G.', 'MSI PRO B650M-A WIFI Micro-ATX motherboard for AM5 processors with DDR5 support up to 6400 MHz, two M.2 slots, Wi-Fi 6E and 2.5G LAN.', 3, 2, NULL, 'shared', 7500.00, 6800.00, 150.00, 8000.00, 'MSI-B650M-A-WIFI', 8, 3, 36, 'published', 1, 3, 'مذربورد msi pro b650m-a wifi msi pro b650m-a wifi msi-b650m-a-wifi msi', '2026-12-28 21:11:46', '2026-12-28 21:11:46'),
(4, 'مذربورد ASUS Prime B760M-K D4', 'ASUS Prime B760M-K D4', 'asus-prime-b760m-k-d4', 'مذربورد ASUS Prime B760M-K D4 بمقاس Micro-ATX ومقبس LGA1700 مع دعم رامات DDR4 حتى 5333 ميجاهرتز ومنفذين M.2. أساس قوي واقتصادي لتجميعة Intel.', 'ASUS Prime B760M-K D4 Micro-ATX motherboard for LGA1700 with DDR4 memory support up to 5333 MHz and dual M.2 slots. A solid value foundation for Intel builds.', 4, 2, NULL, 'shared', 6000.00, 5500.00, 120.00, 6500.00, 'ASUS-B760M-K-D4', 9, 3, 36, 'published', 1, 4, 'مذربورد asus prime b760m-k d4 asus prime b760m-k d4 asus-b760m-k-d4 asus', '2026-12-28 21:11:52', '2026-12-28 21:11:52'),
(5, 'رام Corsair Vengeance RGB DDR5 16GB 6000', 'Corsair Vengeance RGB DDR5 16GB 6000', 'corsair-vengeance-rgb-ddr5-16gb-6000', 'طقم رام Corsair Vengeance RGB DDR5 بسعة 16 جيجابايت (شريحتان 8 جيجا) وسرعة 6000 ميجاهرتز وتوقيت CL36، مع إضاءة RGB قابلة للتخصيص وتصميم معدني أنيق.', 'Corsair Vengeance RGB DDR5 kit, 16GB (2x8GB) at 6000 MHz CL36 with customizable RGB lighting and a low-profile aluminium heat spreader.', 6, 3, 3, 'shared', 3200.00, 2800.00, 64.00, 3500.00, 'COR-VEN-RGB-D5-16-6000', 20, 4, 60, 'published', 1, 5, 'رام corsair vengeance rgb ddr5 16gb 6000 corsair vengeance rgb ddr5 16gb 6000 cor-ven-rgb-d5-16-6000 corsair', '2026-12-28 21:11:57', '2026-12-28 21:11:57'),
(6, 'رام Kingston FURY Beast DDR4 16GB 3200', 'Kingston FURY Beast DDR4 16GB 3200', 'kingston-fury-beast-ddr4-16gb-3200', 'طقم رام Kingston FURY Beast DDR4 بسعة 16 جيجابايت (شريحتان 8 جيجا) وسرعة 3200 ميجاهرتز وتوقيت CL16 مع دعم XMP للأداء العالي.', 'Kingston FURY Beast DDR4 kit, 16GB (2x8GB) at 3200 MHz CL16 with XMP profiles and a sleek low-profile heat spreader.', 7, 3, 4, 'shared', 2000.00, 1700.00, 40.00, 2200.00, 'KIN-FURY-BEAST-D4-16', 18, 4, 60, 'published', 1, 6, 'رام kingston fury beast ddr4 16gb 3200 kingston fury beast ddr4 16gb 3200 kin-fury-beast-d4-16 kingston', '2026-12-28 21:12:01', '2026-12-28 21:12:01'),
(7, 'كارت شاشة Gigabyte GeForce RTX 4060 EAGLE OC 8G', 'Gigabyte GeForce RTX 4060 EAGLE OC 8G', 'gigabyte-geforce-rtx-4060-eagle-oc-8g', 'كارت شاشة Gigabyte GeForce RTX 4060 EAGLE OC بذاكرة 8 جيجابايت GDDR6 وتبريد ثنائي المراوح بطول 272 مم. أداء ممتاز بدقة 1080p مع تقنية DLSS 3 وتتبع الأشعة وتصميم موفر للطاقة.', 'Gigabyte GeForce RTX 4060 EAGLE OC with 8GB GDDR6, a 272 mm dual-fan cooler, DLSS 3 and ray tracing. Excellent 1080p gaming performance at 115W TDP.', 5, 4, NULL, 'shared', 15500.00, 14500.00, 310.00, 16500.00, 'GIG-RTX4060-EAGLE-OC-8G', 10, 8, 36, 'published', 1, 7, 'كارت شاشه gigabyte geforce rtx 4060 eagle oc 8g gigabyte geforce rtx 4060 eagle oc 8g gig-rtx4060-eagle-oc-8g gigabyte', '2026-12-28 21:12:04', '2026-12-28 22:41:30'),
(8, 'هارد Kingston NV2 1TB NVMe SSD', 'Kingston NV2 1TB NVMe SSD', 'kingston-nv2-1tb-nvme-ssd', 'هارد SSD من Kingston موديل NV2 بسعة 1 تيرابايت ومقاس M.2 2280 وواجهة PCIe 4.0 NVMe بسرعة قراءة تصل إلى 3500 ميجابايت/ثانية. سرعة إقلاع وتحميل ممتازة للويندوز والألعاب.', 'Kingston NV2 1TB M.2 2280 NVMe SSD with PCIe 4.0 interface and up to 3500 MB/s read speeds. Fast boots and game loading in a compact form factor.', 7, 5, 7, 'shared', 2700.00, 2300.00, 54.00, 2900.00, 'KIN-SNV2S-1000G', 25, 5, 60, 'published', 1, 8, 'هارد kingston nv2 1tb nvme ssd kingston nv2 1tb nvme ssd kin-snv2s-1000g kingston', '2026-12-28 21:12:07', '2026-12-28 21:12:07'),
(9, 'باور سبلاي Cooler Master MWE 650 Bronze V2', 'Cooler Master MWE 650 Bronze V2', 'cooler-master-mwe-650-bronze-v2', 'مزود طاقة Cooler Master MWE 650 Bronze V2 بقدرة 650 وات وشهادة كفاءة 80 PLUS Bronze ومروحة 120 مم منخفضة الضوضاء. مثالي للتجميعات المتوسطة والكروت حتى RTX 4060.', 'Cooler Master MWE 650 Bronze V2 power supply with 650W output, 80 PLUS Bronze efficiency and a quiet 120mm fan. Ideal for mainstream gaming builds.', 9, 6, NULL, 'shared', 3400.00, 2900.00, 68.00, 3600.00, 'CM-MWE650-BZ-V2', 14, 3, 60, 'published', 1, 9, 'باور سبلاي cooler master mwe 650 bronze v2 cooler master mwe 650 bronze v2 cm-mwe650-bz-v2 cooler master', '2026-12-28 21:12:09', '2026-12-28 21:12:09'),
(10, 'كيس MSI MAG Forge M100A', 'MSI MAG Forge M100A', 'msi-mag-forge-m100a', 'كيس MSI MAG Forge M100A بتصميم Mid Tower أنيق، يدعم المذربوردات حتى ATX مع أربع مراوح ARGB وتهوية ممتازة وشباك جانبي شفاف لإظهار التجميعة.', 'MSI MAG Forge M100A Mid Tower case supporting ATX and Micro-ATX boards, bundled with four ARGB fans and a tempered-glass side panel.', 3, 7, NULL, 'shared', 2300.00, 1800.00, 46.00, 2500.00, 'MSI-MAG-FORGE-M100A', 11, 3, 12, 'published', 1, 10, 'كيس msi mag forge m100a msi mag forge m100a msi-mag-forge-m100a msi', '2026-12-28 21:12:11', '2026-12-28 21:12:11'),
(11, 'مبرد DeepCool AK400', 'DeepCool AK400', 'deepcool-ak400', 'مبرد هوائي DeepCool AK400 بأربع أنابيب حرارية ومروحة 120 مم وارتفاع 155 مم فقط، يزيل حتى 220 وات حرارة ويتوافق مع مقابس AM5 و AM4 و LGA1700 و LGA1200.', 'DeepCool AK400 air cooler with four heat pipes, a 120mm fan, 155mm height and up to 220W heat dissipation. Supports AM5, AM4, LGA1700 and LGA1200.', 10, 8, NULL, 'shared', 1500.00, 1200.00, 30.00, 1650.00, 'DP-AK400', 16, 4, 12, 'published', 1, 11, 'مبرد deepcool ak400 deepcool ak400 dp-ak400 deepcool', '2026-12-28 21:12:15', '2026-12-28 21:12:15'),
(12, 'شاشة Samsung Odyssey G4 25 بوصة 240Hz', 'Samsung Odyssey G4 25\" 240Hz', 'samsung-odyssey-g4-25-240hz', 'شاشة جيمنج Samsung Odyssey G4 بمقاس 25 بوصة ودقة 1920×1080 ومعدل تحديث 240 هرتز وزمن استجابة 1 مللي ثانية مع لوحة IPS ودعم G-Sync المتوافق.', 'Samsung Odyssey G4 25-inch gaming monitor with 1920x1080 resolution, 240Hz refresh rate, 1ms response time and IPS panel with G-Sync compatibility.', 8, 9, NULL, 'shared', 12500.00, 11500.00, 250.00, 13500.00, 'SAM-LS25BG400', 7, 8, 36, 'published', 1, 12, 'شاشه samsung odyssey g4 25 بوصه 240hz samsung odyssey g4 25\" 240hz sam-ls25bg400 samsung', '2026-12-28 21:12:18', '2026-12-28 21:12:18');

-- --------------------------------------------------------

--
-- Table structure for table `product_attribute_values`
--

CREATE TABLE `product_attribute_values` (
  `id` bigint UNSIGNED NOT NULL,
  `product_id` bigint UNSIGNED NOT NULL,
  `attribute_id` bigint UNSIGNED NOT NULL,
  `value_text` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `value_number` decimal(14,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_attribute_values`
--

INSERT INTO `product_attribute_values` (`id`, `product_id`, `attribute_id`, `value_text`, `value_number`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'AM5', NULL, '2026-12-28 21:11:39', '2026-12-28 21:11:39'),
(2, 1, 2, NULL, 6.00, '2026-12-28 21:11:39', '2026-12-28 21:11:39'),
(3, 1, 3, NULL, 12.00, '2026-12-28 21:11:39', '2026-12-28 21:11:39'),
(4, 1, 4, NULL, 3.80, '2026-12-28 21:11:39', '2026-12-28 21:11:39'),
(5, 1, 5, NULL, 5.10, '2026-12-28 21:11:40', '2026-12-28 21:11:40'),
(6, 1, 6, NULL, 65.00, '2026-12-28 21:11:40', '2026-12-28 21:11:40'),
(7, 1, 7, 'AMD Radeon Graphics', NULL, '2026-12-28 21:11:40', '2026-12-28 21:11:40'),
(8, 1, 8, 'DDR5', NULL, '2026-12-28 21:11:41', '2026-12-28 21:11:41'),
(9, 2, 1, 'LGA1700', NULL, '2026-12-28 21:11:43', '2026-12-28 21:11:43'),
(10, 2, 2, NULL, 10.00, '2026-12-28 21:11:43', '2026-12-28 21:11:43'),
(11, 2, 3, NULL, 16.00, '2026-12-28 21:11:43', '2026-12-28 21:11:43'),
(12, 2, 4, NULL, 2.50, '2026-12-28 21:11:43', '2026-12-28 21:11:43'),
(13, 2, 5, NULL, 4.60, '2026-12-28 21:11:43', '2026-12-28 21:11:43'),
(14, 2, 6, NULL, 65.00, '2026-12-28 21:11:44', '2026-12-28 21:11:44'),
(15, 2, 7, 'No', NULL, '2026-12-28 21:11:44', '2026-12-28 21:11:44'),
(16, 2, 8, 'DDR4, DDR5', NULL, '2026-12-28 21:11:45', '2026-12-28 21:11:45'),
(17, 3, 1, 'AM5', NULL, '2026-12-28 21:11:46', '2026-12-28 21:11:46'),
(18, 3, 9, 'AMD B650', NULL, '2026-12-28 21:11:47', '2026-12-28 21:11:47'),
(19, 3, 10, 'Micro-ATX', NULL, '2026-12-28 21:11:47', '2026-12-28 21:11:47'),
(20, 3, 11, 'DDR5', NULL, '2026-12-28 21:11:48', '2026-12-28 21:11:48'),
(21, 3, 12, NULL, 4.00, '2026-12-28 21:11:48', '2026-12-28 21:11:48'),
(22, 3, 13, NULL, 128.00, '2026-12-28 21:11:48', '2026-12-28 21:11:48'),
(23, 3, 14, NULL, 6400.00, '2026-12-28 21:11:48', '2026-12-28 21:11:48'),
(24, 3, 15, NULL, 2.00, '2026-12-28 21:11:49', '2026-12-28 21:11:49'),
(25, 3, 16, NULL, 4.00, '2026-12-28 21:11:49', '2026-12-28 21:11:49'),
(26, 3, 17, 'PCIe 4.0', NULL, '2026-12-28 21:11:50', '2026-12-28 21:11:50'),
(27, 4, 1, 'LGA1700', NULL, '2026-12-28 21:11:52', '2026-12-28 21:11:52'),
(28, 4, 9, 'Intel B760', NULL, '2026-12-28 21:11:52', '2026-12-28 21:11:52'),
(29, 4, 10, 'Micro-ATX', NULL, '2026-12-28 21:11:52', '2026-12-28 21:11:52'),
(30, 4, 11, 'DDR4', NULL, '2026-12-28 21:11:53', '2026-12-28 21:11:53'),
(31, 4, 12, NULL, 2.00, '2026-12-28 21:11:54', '2026-12-28 21:11:54'),
(32, 4, 13, NULL, 64.00, '2026-12-28 21:11:54', '2026-12-28 21:11:54'),
(33, 4, 14, NULL, 5333.00, '2026-12-28 21:11:54', '2026-12-28 21:11:54'),
(34, 4, 15, NULL, 2.00, '2026-12-28 21:11:54', '2026-12-28 21:11:54'),
(35, 4, 16, NULL, 4.00, '2026-12-28 21:11:55', '2026-12-28 21:11:55'),
(36, 4, 17, 'PCIe 4.0', NULL, '2026-12-28 21:11:55', '2026-12-28 21:11:55'),
(37, 5, 11, 'DDR5', NULL, '2026-12-28 21:11:58', '2026-12-28 21:11:58'),
(38, 5, 18, NULL, 16.00, '2026-12-28 21:11:58', '2026-12-28 21:11:58'),
(39, 5, 19, NULL, 6000.00, '2026-12-28 21:11:58', '2026-12-28 21:11:58'),
(40, 5, 20, NULL, 2.00, '2026-12-28 21:11:58', '2026-12-28 21:11:58'),
(41, 5, 21, NULL, 36.00, '2026-12-28 21:11:58', '2026-12-28 21:11:58'),
(42, 5, 22, '1', NULL, '2026-12-28 21:11:59', '2026-12-28 21:11:59'),
(43, 6, 11, 'DDR4', NULL, '2026-12-28 21:12:01', '2026-12-28 21:12:01'),
(44, 6, 18, NULL, 16.00, '2026-12-28 21:12:02', '2026-12-28 21:12:02'),
(45, 6, 19, NULL, 3200.00, '2026-12-28 21:12:02', '2026-12-28 21:12:02'),
(46, 6, 20, NULL, 2.00, '2026-12-28 21:12:02', '2026-12-28 21:12:02'),
(47, 6, 21, NULL, 16.00, '2026-12-28 21:12:02', '2026-12-28 21:12:02'),
(48, 6, 22, '0', NULL, '2026-12-28 21:12:03', '2026-12-28 21:12:03'),
(49, 7, 23, NULL, 272.00, '2026-12-28 21:12:04', '2026-12-28 21:12:04'),
(50, 7, 6, NULL, 115.00, '2026-12-28 21:12:05', '2026-12-28 21:12:05'),
(51, 7, 24, NULL, 8.00, '2026-12-28 21:12:05', '2026-12-28 21:12:05'),
(52, 7, 25, NULL, 450.00, '2026-12-28 21:12:05', '2026-12-28 21:12:05'),
(53, 7, 26, NULL, 240.00, '2026-12-28 21:12:05', '2026-12-28 21:12:05'),
(54, 7, 27, '7680x4320', NULL, '2026-12-28 21:12:05', '2026-12-28 21:12:05'),
(55, 8, 28, 'NVMe PCIe Gen4', NULL, '2026-12-28 21:12:07', '2026-12-28 21:12:07'),
(56, 8, 18, NULL, 1000.00, '2026-12-28 21:12:07', '2026-12-28 21:12:07'),
(57, 8, 10, 'M.2 2280', NULL, '2026-12-28 21:12:07', '2026-12-28 21:12:07'),
(58, 8, 29, NULL, 3500.00, '2026-12-28 21:12:07', '2026-12-28 21:12:07'),
(59, 9, 30, NULL, 650.00, '2026-12-28 21:12:09', '2026-12-28 21:12:09'),
(60, 9, 31, '80 PLUS Bronze', NULL, '2026-12-28 21:12:09', '2026-12-28 21:12:09'),
(61, 9, 32, 'None', NULL, '2026-12-28 21:12:09', '2026-12-28 21:12:09'),
(62, 9, 33, NULL, 2.00, '2026-12-28 21:12:10', '2026-12-28 21:12:10'),
(63, 10, 34, 'Mid Tower', NULL, '2026-12-28 21:12:12', '2026-12-28 21:12:12'),
(64, 10, 35, 'Micro-ATX, ATX', NULL, '2026-12-28 21:12:12', '2026-12-28 21:12:12'),
(65, 10, 36, NULL, 300.00, '2026-12-28 21:12:12', '2026-12-28 21:12:12'),
(66, 10, 37, NULL, 160.00, '2026-12-28 21:12:13', '2026-12-28 21:12:13'),
(67, 10, 38, '2x 2.5\" + 1x 3.5\"', NULL, '2026-12-28 21:12:13', '2026-12-28 21:12:13'),
(68, 11, 39, 'Air', NULL, '2026-12-28 21:12:16', '2026-12-28 21:12:16'),
(69, 11, 40, NULL, 155.00, '2026-12-28 21:12:16', '2026-12-28 21:12:16'),
(70, 11, 41, NULL, 0.00, '2026-12-28 21:12:16', '2026-12-28 21:12:16'),
(71, 11, 42, 'AM5, AM4, LGA1700, LGA1200', NULL, '2026-12-28 21:12:17', '2026-12-28 21:12:17'),
(72, 12, 43, NULL, 25.00, '2026-12-28 21:12:19', '2026-12-28 21:12:19'),
(73, 12, 44, '1920x1080', NULL, '2026-12-28 21:12:19', '2026-12-28 21:12:19'),
(74, 12, 45, NULL, 240.00, '2026-12-28 21:12:20', '2026-12-28 21:12:20'),
(75, 12, 46, 'IPS', NULL, '2026-12-28 21:12:20', '2026-12-28 21:12:20'),
(76, 12, 47, NULL, 1.00, '2026-12-28 21:12:20', '2026-12-28 21:12:20');

-- --------------------------------------------------------

--
-- Table structure for table `product_images`
--

CREATE TABLE `product_images` (
  `id` bigint UNSIGNED NOT NULL,
  `product_id` bigint UNSIGNED NOT NULL,
  `path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_images`
--

INSERT INTO `product_images` (`id`, `product_id`, `path`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 1, 'products/amd-ryzen-5-7600/main.webp', 1, '2026-12-28 21:11:41', '2026-12-28 21:11:41'),
(2, 1, 'products/amd-ryzen-5-7600/alt.webp', 2, '2026-12-28 21:11:41', '2026-12-28 21:11:41'),
(3, 2, 'products/intel-core-i5-13400f/main.webp', 1, '2026-12-28 21:11:46', '2026-12-28 21:11:46'),
(4, 2, 'products/intel-core-i5-13400f/alt.webp', 2, '2026-12-28 21:11:46', '2026-12-28 21:11:46'),
(5, 3, 'products/msi-pro-b650m-a-wifi/main.webp', 1, '2026-12-28 21:11:50', '2026-12-28 21:11:50'),
(6, 3, 'products/msi-pro-b650m-a-wifi/alt.webp', 2, '2026-12-28 21:11:51', '2026-12-28 21:11:51'),
(7, 4, 'products/asus-prime-b760m-k-d4/main.webp', 1, '2026-12-28 21:11:56', '2026-12-28 21:11:56'),
(8, 4, 'products/asus-prime-b760m-k-d4/alt.webp', 2, '2026-12-28 21:11:56', '2026-12-28 21:11:56'),
(9, 5, 'products/corsair-vengeance-rgb-ddr5-16gb-6000/main.webp', 1, '2026-12-28 21:12:00', '2026-12-28 21:12:00'),
(10, 5, 'products/corsair-vengeance-rgb-ddr5-16gb-6000/alt.webp', 2, '2026-12-28 21:12:00', '2026-12-28 21:12:00'),
(11, 6, 'products/kingston-fury-beast-ddr4-16gb-3200/main.webp', 1, '2026-12-28 21:12:03', '2026-12-28 21:12:03'),
(12, 6, 'products/kingston-fury-beast-ddr4-16gb-3200/alt.webp', 2, '2026-12-28 21:12:04', '2026-12-28 21:12:04'),
(13, 7, 'products/gigabyte-geforce-rtx-4060-eagle-oc-8g/main.webp', 1, '2026-12-28 21:12:06', '2026-12-28 21:12:06'),
(14, 7, 'products/gigabyte-geforce-rtx-4060-eagle-oc-8g/alt.webp', 2, '2026-12-28 21:12:06', '2026-12-28 21:12:06'),
(15, 8, 'products/kingston-nv2-1tb-nvme-ssd/main.webp', 1, '2026-12-28 21:12:08', '2026-12-28 21:12:08'),
(16, 8, 'products/kingston-nv2-1tb-nvme-ssd/alt.webp', 2, '2026-12-28 21:12:09', '2026-12-28 21:12:09'),
(17, 9, 'products/cooler-master-mwe-650-bronze-v2/main.webp', 1, '2026-12-28 21:12:11', '2026-12-28 21:12:11'),
(18, 9, 'products/cooler-master-mwe-650-bronze-v2/alt.webp', 2, '2026-12-28 21:12:11', '2026-12-28 21:12:11'),
(19, 10, 'products/msi-mag-forge-m100a/main.webp', 1, '2026-12-28 21:12:15', '2026-12-28 21:12:15'),
(20, 10, 'products/msi-mag-forge-m100a/alt.webp', 2, '2026-12-28 21:12:15', '2026-12-28 21:12:15'),
(21, 11, 'products/deepcool-ak400/main.webp', 1, '2026-12-28 21:12:18', '2026-12-28 21:12:18'),
(22, 11, 'products/deepcool-ak400/alt.webp', 2, '2026-12-28 21:12:18', '2026-12-28 21:12:18'),
(23, 12, 'products/samsung-odyssey-g4-25-240hz/main.webp', 1, '2026-12-28 21:12:21', '2026-12-28 23:32:17'),
(24, 12, 'products/samsung-odyssey-g4-25-240hz/alt.webp', 2, '2026-12-28 21:12:21', '2026-12-28 23:32:17');

-- --------------------------------------------------------

--
-- Table structure for table `product_types`
--

CREATE TABLE `product_types` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_en` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `main_category_id` bigint UNSIGNED NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_types`
--

INSERT INTO `product_types` (`id`, `name`, `name_en`, `slug`, `main_category_id`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'معالجات AMD', 'AMD Processors', 'amd-processors', 1, 1, 1, '2026-12-28 21:10:35', '2026-12-28 21:10:35'),
(2, 'معالجات Intel', 'Intel Processors', 'intel-processors', 1, 1, 2, '2026-12-28 21:10:35', '2026-12-28 21:10:35'),
(3, 'ذاكرة DDR5', 'DDR5 Memory', 'ddr5-memory', 3, 1, 1, '2026-12-28 21:10:37', '2026-12-28 21:10:37'),
(4, 'ذاكرة DDR4', 'DDR4 Memory', 'ddr4-memory', 3, 1, 2, '2026-12-28 21:10:37', '2026-12-28 21:10:37'),
(5, 'كروت NVIDIA', 'NVIDIA Graphics Cards', 'nvidia-graphics-cards', 4, 1, 1, '2026-12-28 21:10:37', '2026-12-28 21:10:37'),
(6, 'كروت AMD', 'AMD Graphics Cards', 'amd-graphics-cards', 4, 1, 2, '2026-12-28 21:10:38', '2026-12-28 21:10:38'),
(7, 'SSD NVMe', 'NVMe SSDs', 'nvme-ssds', 5, 1, 1, '2026-12-28 21:10:39', '2026-12-28 21:10:39'),
(8, 'SSD SATA', 'SATA SSDs', 'sata-ssds', 5, 1, 2, '2026-12-28 21:10:39', '2026-12-28 21:10:39');

-- --------------------------------------------------------

--
-- Table structure for table `product_variants`
--

CREATE TABLE `product_variants` (
  `id` bigint UNSIGNED NOT NULL,
  `product_id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sku` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `price_delta_egp` decimal(10,2) NOT NULL DEFAULT '0.00',
  `stock_quantity` int NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_variants`
--

INSERT INTO `product_variants` (`id`, `product_id`, `name`, `sku`, `price_delta_egp`, `stock_quantity`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 10, 'أسود', 'MSI-M100A-BLK', 0.00, 7, 1, '2026-12-28 21:12:13', '2026-12-28 21:12:13'),
(2, 10, 'أبيض', 'MSI-M100A-WHT', 150.00, 4, 1, '2026-12-28 21:12:14', '2026-12-28 21:12:14');

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` bigint UNSIGNED NOT NULL,
  `key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `key`, `value`, `created_at`, `updated_at`) VALUES
(1, 'store_name', 'تاون تك', '2026-12-28 21:10:28', '2026-12-28 21:10:28'),
(2, 'store_name_en', 'Town Tech', '2026-12-28 21:10:29', '2026-12-28 21:10:29'),
(3, 'logo_url', 'settings/TbqCkd82RuitpXsCXNKSQSOm1IAvue90iL7CHs25.webp', '2026-12-28 21:10:29', '2026-12-28 22:42:00'),
(4, 'phone', '01001234567', '2026-12-28 21:10:30', '2026-12-28 21:10:30'),
(5, 'whatsapp', '201001234567', '2026-12-28 21:10:30', '2026-12-28 21:10:30'),
(6, 'address', '12 شارع أحمد عرابي، العتبة، القاهرة', '2026-12-28 21:10:30', '2026-12-28 21:10:30'),
(7, 'currency', 'EGP', '2026-12-28 21:10:31', '2026-12-28 21:10:31'),
(8, 'free_shipping_threshold', '0', '2026-12-28 21:10:31', '2026-12-28 21:10:31'),
(9, 'minimum_order_value', '0', '2026-12-28 21:10:32', '2026-12-28 21:10:32'),
(10, 'assembly_fee_default', '300', '2026-12-28 21:10:32', '2026-12-28 21:10:32'),
(11, 'facebook_url', 'https://facebook.com/towntech', '2026-12-28 21:10:33', '2026-12-28 21:10:33'),
(12, 'instagram_url', 'https://instagram.com/towntech', '2026-12-28 21:10:33', '2026-12-28 21:10:33'),
(13, 'tiktok_url', '', '2026-12-28 21:10:34', '2026-12-28 21:10:34'),
(14, 'delivery_note', 'التوصيل خلال 2-4 أيام عمل. يتم تأكيد الطلب هاتفيًا قبل الشحن.', '2026-12-28 21:10:34', '2026-12-28 21:10:34'),
(15, 'hero_image', 'settings/SaN6vDEFYgYRgLfbNdbgds5ItdjtcIaofaA6WqVW.webp', '2026-12-28 21:10:34', '2026-12-28 22:42:03'),
(16, 'hero_mobile_image', 'settings/4qA5j50TZNjIh6wDZtmFu0A4IDvxzXBRbODNTGUe.webp', '2026-12-28 21:10:34', '2026-12-28 22:42:08'),
(17, 'paymob_enabled', '0', '2026-12-28 21:10:34', '2026-12-28 21:10:34');

-- --------------------------------------------------------

--
-- Table structure for table `shipping_rates`
--

CREATE TABLE `shipping_rates` (
  `id` bigint UNSIGNED NOT NULL,
  `governorate` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `region` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cost_egp` decimal(10,2) NOT NULL DEFAULT '0.00',
  `free_over_egp` decimal(10,2) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `shipping_rates`
--

INSERT INTO `shipping_rates` (`id`, `governorate`, `region`, `cost_egp`, `free_over_egp`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'القاهرة', 'القاهرة الكبرى', 0.00, NULL, 0, '2026-12-28 21:11:34', '2026-12-28 21:11:34'),
(2, 'الجيزة', 'القاهرة الكبرى', 0.00, NULL, 0, '2026-12-28 21:11:34', '2026-12-28 21:11:34'),
(3, 'القليوبية', 'القاهرة الكبرى', 0.00, NULL, 0, '2026-12-28 21:11:34', '2026-12-28 21:11:34'),
(4, 'الإسكندرية', 'الإسكندرية', 0.00, NULL, 0, '2026-12-28 21:11:34', '2026-12-28 21:11:34'),
(5, 'البحيرة', 'الدلتا', 0.00, NULL, 0, '2026-12-28 21:11:34', '2026-12-28 21:11:34'),
(6, 'كفر الشيخ', 'الدلتا', 0.00, NULL, 0, '2026-12-28 21:11:34', '2026-12-28 21:11:34'),
(7, 'الدقهلية', 'الدلتا', 0.00, NULL, 0, '2026-12-28 21:11:34', '2026-12-28 21:11:34'),
(8, 'دمياط', 'الدلتا', 0.00, NULL, 0, '2026-12-28 21:11:34', '2026-12-28 21:11:34'),
(9, 'الغربية', 'الدلتا', 0.00, NULL, 0, '2026-12-28 21:11:34', '2026-12-28 21:11:34'),
(10, 'المنوفية', 'الدلتا', 0.00, NULL, 0, '2026-12-28 21:11:35', '2026-12-28 21:11:35'),
(11, 'الشرقية', 'الدلتا', 0.00, NULL, 0, '2026-12-28 21:11:36', '2026-12-28 21:11:36'),
(12, 'بورسعيد', 'القناة', 0.00, NULL, 0, '2026-12-28 21:11:36', '2026-12-28 21:11:36'),
(13, 'الإسماعيلية', 'القناة', 0.00, NULL, 0, '2026-12-28 21:11:36', '2026-12-28 21:11:36'),
(14, 'السويس', 'القناة', 0.00, NULL, 0, '2026-12-28 21:11:36', '2026-12-28 21:11:36'),
(15, 'الفيوم', 'الصعيد', 0.00, NULL, 0, '2026-12-28 21:11:36', '2026-12-28 21:11:36'),
(16, 'بني سويف', 'الصعيد', 0.00, NULL, 0, '2026-12-28 21:11:36', '2026-12-28 21:11:36'),
(17, 'المنيا', 'الصعيد', 0.00, NULL, 0, '2026-12-28 21:11:36', '2026-12-28 21:11:36'),
(18, 'أسيوط', 'الصعيد', 0.00, NULL, 0, '2026-12-28 21:11:36', '2026-12-28 21:11:36'),
(19, 'سوهاج', 'الصعيد', 0.00, NULL, 0, '2026-12-28 21:11:37', '2026-12-28 21:11:37'),
(20, 'قنا', 'الصعيد', 0.00, NULL, 0, '2026-12-28 21:11:37', '2026-12-28 21:11:37'),
(21, 'الأقصر', 'الصعيد', 0.00, NULL, 0, '2026-12-28 21:11:37', '2026-12-28 21:11:37'),
(22, 'أسوان', 'الصعيد', 0.00, NULL, 0, '2026-12-28 21:11:37', '2026-12-28 21:11:37'),
(23, 'شمال سيناء', 'سيناء', 0.00, NULL, 0, '2026-12-28 21:11:38', '2026-12-28 21:11:38'),
(24, 'جنوب سيناء', 'سيناء', 0.00, NULL, 0, '2026-12-28 21:11:38', '2026-12-28 21:11:38'),
(25, 'مطروح', 'مطروح والبحر', 0.00, NULL, 0, '2026-12-28 21:11:38', '2026-12-28 21:11:38'),
(26, 'البحر الأحمر', 'مطروح والبحر', 0.00, NULL, 0, '2026-12-28 21:11:38', '2026-12-28 21:11:38'),
(27, 'الوادي الجديد', 'مطروح والبحر', 0.00, NULL, 0, '2026-12-28 21:11:38', '2026-12-28 21:11:38');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'customer',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `phone`, `email`, `password`, `role`, `is_active`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'مدير تاون تك', '01000000000', 'admin@towntech.test', '$2y$12$2MF6aqxKS14ZB1NesqQixe3.CqPs.isUcblMTchkdHAoqT.VO4uma', 'admin', 1, NULL, '2026-12-28 21:12:25', '2026-12-28 21:12:25'),
(2, 'أحمد محمد', '01012345678', 'customer@towntech.test', '$2y$12$/7DPXJbcG/SFlv4bbknIzezXJRE5Mg6.xhCIKu.wyglAXKqWKwiF6', 'customer', 1, NULL, '2026-12-28 21:12:26', '2026-12-28 21:12:26');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attributes`
--
ALTER TABLE `attributes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `attributes_key_unique` (`key`);

--
-- Indexes for table `attribute_main_category`
--
ALTER TABLE `attribute_main_category`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `attribute_main_category_attribute_id_main_category_id_unique` (`attribute_id`,`main_category_id`),
  ADD KEY `attribute_main_category_main_category_id_foreign` (`main_category_id`);

--
-- Indexes for table `brands`
--
ALTER TABLE `brands`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `brands_slug_unique` (`slug`);

--
-- Indexes for table `builds`
--
ALTER TABLE `builds`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `builds_slug_unique` (`slug`),
  ADD KEY `builds_user_id_foreign` (`user_id`),
  ADD KEY `builds_status_is_featured_index` (`status`,`is_featured`),
  ADD KEY `builds_status_index` (`status`),
  ADD KEY `builds_platform_index` (`platform`);

--
-- Indexes for table `build_items`
--
ALTER TABLE `build_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `build_items_build_id_slot_unique` (`build_id`,`slot`),
  ADD KEY `build_items_product_id_foreign` (`product_id`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`);

--
-- Indexes for table `carts`
--
ALTER TABLE `carts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `carts_user_id_unique` (`user_id`),
  ADD KEY `carts_guest_token_index` (`guest_token`);

--
-- Indexes for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cart_items_cart_id_foreign` (`cart_id`),
  ADD KEY `cart_items_item_type_item_id_index` (`item_type`,`item_id`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `main_categories`
--
ALTER TABLE `main_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `main_categories_slug_unique` (`slug`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `orders_order_number_unique` (`order_number`),
  ADD KEY `orders_user_id_foreign` (`user_id`),
  ADD KEY `orders_status_created_at_index` (`status`,`created_at`),
  ADD KEY `orders_governorate_index` (`governorate`),
  ADD KEY `orders_access_token_index` (`access_token`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_items_order_id_foreign` (`order_id`);

--
-- Indexes for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  ADD KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`);

--
-- Indexes for table `platforms`
--
ALTER TABLE `platforms`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `platforms_slug_unique` (`slug`),
  ADD KEY `platforms_is_active_index` (`is_active`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `products_slug_unique` (`slug`),
  ADD KEY `products_brand_id_foreign` (`brand_id`),
  ADD KEY `products_product_type_id_foreign` (`product_type_id`),
  ADD KEY `products_status_is_active_index` (`status`,`is_active`),
  ADD KEY `products_price_egp_index` (`price_egp`),
  ADD KEY `products_main_category_id_index` (`main_category_id`),
  ADD KEY `products_sku_index` (`sku`),
  ADD KEY `products_platform_index` (`platform`);

--
-- Indexes for table `product_attribute_values`
--
ALTER TABLE `product_attribute_values`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_attribute_values_product_id_attribute_id_unique` (`product_id`,`attribute_id`),
  ADD KEY `pav_attr_text_idx` (`attribute_id`,`value_text`),
  ADD KEY `pav_attr_number_idx` (`attribute_id`,`value_number`);

--
-- Indexes for table `product_images`
--
ALTER TABLE `product_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_images_product_id_foreign` (`product_id`);

--
-- Indexes for table `product_types`
--
ALTER TABLE `product_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_types_slug_unique` (`slug`),
  ADD KEY `product_types_main_category_id_foreign` (`main_category_id`);

--
-- Indexes for table `product_variants`
--
ALTER TABLE `product_variants`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_variants_product_id_foreign` (`product_id`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `settings_key_unique` (`key`);

--
-- Indexes for table `shipping_rates`
--
ALTER TABLE `shipping_rates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `shipping_rates_governorate_unique` (`governorate`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_phone_unique` (`phone`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `attributes`
--
ALTER TABLE `attributes`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `attribute_main_category`
--
ALTER TABLE `attribute_main_category`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT for table `brands`
--
ALTER TABLE `brands`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `builds`
--
ALTER TABLE `builds`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `build_items`
--
ALTER TABLE `build_items`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `carts`
--
ALTER TABLE `carts`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `main_categories`
--
ALTER TABLE `main_categories`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `platforms`
--
ALTER TABLE `platforms`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `product_attribute_values`
--
ALTER TABLE `product_attribute_values`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=77;

--
-- AUTO_INCREMENT for table `product_images`
--
ALTER TABLE `product_images`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `product_types`
--
ALTER TABLE `product_types`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `product_variants`
--
ALTER TABLE `product_variants`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `shipping_rates`
--
ALTER TABLE `shipping_rates`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attribute_main_category`
--
ALTER TABLE `attribute_main_category`
  ADD CONSTRAINT `attribute_main_category_attribute_id_foreign` FOREIGN KEY (`attribute_id`) REFERENCES `attributes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attribute_main_category_main_category_id_foreign` FOREIGN KEY (`main_category_id`) REFERENCES `main_categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `builds`
--
ALTER TABLE `builds`
  ADD CONSTRAINT `builds_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `build_items`
--
ALTER TABLE `build_items`
  ADD CONSTRAINT `build_items_build_id_foreign` FOREIGN KEY (`build_id`) REFERENCES `builds` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `build_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `carts`
--
ALTER TABLE `carts`
  ADD CONSTRAINT `carts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `cart_items_cart_id_foreign` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_brand_id_foreign` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `products_main_category_id_foreign` FOREIGN KEY (`main_category_id`) REFERENCES `main_categories` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `products_product_type_id_foreign` FOREIGN KEY (`product_type_id`) REFERENCES `product_types` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `product_attribute_values`
--
ALTER TABLE `product_attribute_values`
  ADD CONSTRAINT `product_attribute_values_attribute_id_foreign` FOREIGN KEY (`attribute_id`) REFERENCES `attributes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `product_attribute_values_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `product_images`
--
ALTER TABLE `product_images`
  ADD CONSTRAINT `product_images_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `product_types`
--
ALTER TABLE `product_types`
  ADD CONSTRAINT `product_types_main_category_id_foreign` FOREIGN KEY (`main_category_id`) REFERENCES `main_categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `product_variants`
--
ALTER TABLE `product_variants`
  ADD CONSTRAINT `product_variants_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
