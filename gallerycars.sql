-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: 11 يوليو 2026 الساعة 15:13
-- إصدار الخادم: 10.4.25-MariaDB
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `gallerycars`
--

-- --------------------------------------------------------

--
-- بنية الجدول `accessories`
--

CREATE TABLE `accessories` (
  `acc_id` int(11) NOT NULL,
  `car_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `qty` int(11) NOT NULL DEFAULT 1,
  `category` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- إرجاع أو استيراد بيانات الجدول `accessories`
--

INSERT INTO `accessories` (`acc_id`, `car_id`, `name`, `price`, `qty`, `category`, `description`, `image`, `created_at`) VALUES
(9, 20, 'مفك مقاس 14', '70.00', 2, 'أمان', '', NULL, '2026-06-30 20:38:36'),
(10, 7, 'رافعة سيارات', '20000.00', 1, 'أمان', '', NULL, '2026-07-01 21:20:49'),
(11, 26, 'مفك رقم16', '70.00', 1, '', '', NULL, '2026-07-10 15:03:50');

-- --------------------------------------------------------

--
-- بنية الجدول `accounting_transactions`
--

CREATE TABLE `accounting_transactions` (
  `trans_id` int(11) NOT NULL,
  `trans_date` date NOT NULL,
  `trans_type` enum('توريد','مصروف','صرفيات','تحويل','إيراد') NOT NULL,
  `category` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_method` enum('نقدي','شيك','تحويل بنكي','بطاقة') DEFAULT 'نقدي',
  `reference_number` varchar(50) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `status` enum('معلق','معتمد','مرفوض') DEFAULT 'معلق',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- إرجاع أو استيراد بيانات الجدول `accounting_transactions`
--

INSERT INTO `accounting_transactions` (`trans_id`, `trans_date`, `trans_type`, `category`, `description`, `amount`, `payment_method`, `reference_number`, `user_id`, `status`, `created_at`, `updated_at`) VALUES
(1, '2026-06-30', 'توريد', 'إيرادات أخرى', '', '1000000.00', 'تحويل بنكي', '', 1, 'معتمد', '2026-06-30 20:49:00', '2026-06-30 20:49:00'),
(2, '2026-06-30', 'مصروف', 'تسويق', '', '10000.00', 'نقدي', '', 1, 'معتمد', '2026-06-30 20:49:40', '2026-06-30 20:49:40'),
(3, '2026-07-01', 'توريد', 'مبيعات', '', '100000.00', 'شيك', '', 7, 'معتمد', '2026-07-01 21:21:18', '2026-07-01 21:21:30'),
(4, '2026-07-10', 'مصروف', 'رواتب', '', '150000.00', 'تحويل بنكي', '784874857496', 1, 'معتمد', '2026-07-10 21:28:05', '2026-07-10 21:28:05'),
(5, '2026-07-10', 'توريد', 'تأجير', '', '2000000.00', 'بطاقة', '', 1, 'مرفوض', '2026-07-10 21:29:23', '2026-07-10 21:29:23');

-- --------------------------------------------------------

--
-- بنية الجدول `activity_logs`
--

CREATE TABLE `activity_logs` (
  `log_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- إرجاع أو استيراد بيانات الجدول `activity_logs`
--

INSERT INTO `activity_logs` (`log_id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 1, 'تسجيل دخول', 'تسجيل دخول ناجح من admin', '127.0.0.1', 'Mozilla/5.0', '2026-03-08 22:02:14'),
(2, 1, 'إضافة سيارة', 'تم إضافة سيارة تويوتا كامري', '127.0.0.1', 'Mozilla/5.0', '2026-03-08 22:02:14'),
(3, 1, 'إنشاء فاتورة', 'تم إنشاء فاتورة INV-2024-001', '127.0.0.1', 'Mozilla/5.0', '2026-03-08 22:02:14'),
(4, 1, 'تحديث الإعدادات', 'تم تحديث الإعدادات العامة', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-07-01 22:05:18'),
(5, 1, 'إضافة فاتورة', 'تم إضافة فاتورة INV-1783032524', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-07-02 22:48:44'),
(6, 1, 'تعديل فاتورة', 'تم تعديل الفاتورة رقم 27', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-07-02 22:49:41'),
(7, 1, 'POS Checkout', 'تم إنشاء فاتورة INV-POS-1783032650 بمبلغ 20150', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-07-02 22:50:50'),
(8, 1, 'تعديل فاتورة', 'تم تعديل الفاتورة رقم 28', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', '2026-07-10 14:52:28'),
(9, 1, 'POS Checkout', 'تم إنشاء فاتورة INV-POS-1783695279 بمبلغ 45000', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', '2026-07-10 14:54:39'),
(10, 1, 'حذف فاتورة', 'تم حذف الفاتورة رقم 29', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', '2026-07-10 14:54:57'),
(11, 1, 'إضافة إكسسوار', 'تم إضافة إكسسوار مفك رقم16', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', '2026-07-10 15:03:50'),
(12, 1, 'إضافة موظف', 'تم إضافة الموظف ali', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', '2026-07-10 15:12:21'),
(13, 1, 'تسجيل حضور', 'تم تسجيل حضور للموظف رقم 5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', '2026-07-10 15:12:44'),
(14, 1, 'تحديث صلاحيات', 'تم تحديث صلاحيات دور مدير', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', '2026-07-10 15:13:34'),
(15, 1, 'تحديث الإعدادات', 'تم تحديث الإعدادات العامة', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', '2026-07-10 15:16:45'),
(16, 1, 'إضافة معاملة', 'تم إضافة معاملة مصروف بمبلغ 150000', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', '2026-07-10 21:28:05'),
(17, 1, 'إضافة معاملة', 'تم إضافة معاملة توريد بمبلغ 2000000', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', '2026-07-10 21:29:23');

-- --------------------------------------------------------

--
-- بنية الجدول `attendance`
--

CREATE TABLE `attendance` (
  `att_id` int(11) NOT NULL,
  `emp_id` int(11) NOT NULL,
  `att_date` date NOT NULL,
  `check_in` time DEFAULT NULL,
  `check_out` time DEFAULT NULL,
  `status` varchar(20) DEFAULT 'حاضر'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- إرجاع أو استيراد بيانات الجدول `attendance`
--

INSERT INTO `attendance` (`att_id`, `emp_id`, `att_date`, `check_in`, `check_out`, `status`) VALUES
(1, 1, '2026-03-09', '08:15:00', '17:30:00', 'متأخر'),
(2, 2, '2026-03-09', '08:30:00', '17:15:00', 'إجازة'),
(5, 5, '2026-03-16', '20:40:26', NULL, 'حاضر'),
(6, 6, '2026-03-30', '15:25:53', '15:26:13', 'متأخر'),
(7, 2, '2026-04-09', '19:47:25', NULL, 'حاضر'),
(8, 5, '2026-05-18', '01:19:52', '01:33:28', 'حاضر'),
(9, 6, '2026-05-18', '17:10:35', NULL, 'غائب'),
(10, 1, '2026-05-18', '17:10:58', NULL, 'حاضر'),
(11, 5, '2026-07-01', '01:25:25', NULL, 'حاضر'),
(12, 5, '2026-07-10', '17:12:44', NULL, 'حاضر');

-- --------------------------------------------------------

--
-- بنية الجدول `cars`
--

CREATE TABLE `cars` (
  `car_id` int(11) NOT NULL,
  `brand` varchar(50) NOT NULL,
  `model` varchar(50) NOT NULL,
  `year` int(11) DEFAULT NULL,
  `vin_number` varchar(50) NOT NULL,
  `color` varchar(30) DEFAULT NULL,
  `price` decimal(12,2) NOT NULL,
  `purchase_price` decimal(10,0) DEFAULT 0,
  `engine_type` varchar(50) DEFAULT NULL,
  `transmission` varchar(50) DEFAULT NULL,
  `status` enum('Available','Sold','Reserved') DEFAULT 'Available',
  `category` varchar(50) DEFAULT 'سيدان',
  `image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- إرجاع أو استيراد بيانات الجدول `cars`
--

INSERT INTO `cars` (`car_id`, `brand`, `model`, `year`, `vin_number`, `color`, `price`, `purchase_price`, `engine_type`, `transmission`, `status`, `category`, `image`) VALUES
(7, 'تويوتا', 'كامري', 2024, 'JTDK1234567890123', 'أبيض', '95000.00', '85000', '2.5L 4 سلندر', 'أوتوماتيك', 'Sold', 'سيدان', NULL),
(20, 'تويوتا', 'رانجروفر', 2026, '74120', 'اسود', '58512.00', '24555', 'سلندر', 'أوتوماتيك', 'Reserved', 'سيدان', NULL),
(21, 'تويوتا', 'رانجروفر', 2026, '7863232948', 'رصاصي', '29000.00', '25000', 'سلندر', 'أوتوماتيك', 'Sold', 'سيدان', NULL),
(23, 'تويوتا', 'corolla', 2026, '78563210.', 'رصاصي', '21000.00', '19000', 'سلندر', 'يدوي', 'Available', 'سيدان', NULL),
(25, 'تويوتا', 'corolla', 2026, '7854320', 'اسود', '20000.00', '15000', 'سلندر', 'أوتوماتيك', 'Available', 'سيدان', NULL),
(26, 'TOYOTA', 'SHASS', 2026, '87421564', 'BROWN', '45000.00', '40000', 'سلندر', 'يدوي', 'Available', 'سيدان', NULL),
(28, 'TOYOTA', 'SHASS', 2026, '554546', 'BROWN', '45000.00', '40000', 'سلندر', 'أوتوماتيك', 'Available', 'سيدان', NULL);

-- --------------------------------------------------------

--
-- بنية الجدول `car_technologies`
--

CREATE TABLE `car_technologies` (
  `tech_id` int(11) NOT NULL,
  `car_id` int(11) NOT NULL,
  `tech_name` varchar(100) NOT NULL,
  `tech_value` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- إرجاع أو استيراد بيانات الجدول `car_technologies`
--

INSERT INTO `car_technologies` (`tech_id`, `car_id`, `tech_name`, `tech_value`) VALUES
(2, 21, '', NULL),
(3, 21, '', NULL),
(6, 26, '', NULL),
(23, 7, 'بلوتوث لاسلكي', ''),
(29, 20, 'هايبرد', '4');

-- --------------------------------------------------------

--
-- بنية الجدول `customers`
--

CREATE TABLE `customers` (
  `customer_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','inactive') DEFAULT 'active',
  `telegram_id` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- إرجاع أو استيراد بيانات الجدول `customers`
--

INSERT INTO `customers` (`customer_id`, `full_name`, `email`, `phone`, `password`, `address`, `created_at`, `status`, `telegram_id`) VALUES
(1, 'شركة الأمل للتجارة', 'info@alamal.com', '0555000111', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'الرياض - شارع الملك فهد', '2026-03-08 22:02:13', 'active', NULL),
(2, 'مؤسسة النقل الحديث', 'modern@transport.com', '0556000222', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'جدة - شارع فلسطين', '2026-03-08 22:02:13', 'active', NULL);

-- --------------------------------------------------------

--
-- بنية الجدول `employees`
--

CREATE TABLE `employees` (
  `emp_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `position` varchar(50) DEFAULT NULL,
  `salary` decimal(10,2) DEFAULT NULL,
  `hire_date` date DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `status` enum('نشط','مستقيل') DEFAULT 'نشط'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- إرجاع أو استيراد بيانات الجدول `employees`
--

INSERT INTO `employees` (`emp_id`, `name`, `position`, `salary`, `hire_date`, `phone`, `status`) VALUES
(1, 'أحمد محمد', 'مدير مبيعات', '12000.00', '2023-01-15', '0551234567', 'نشط'),
(2, 'سارة عبدالله', 'محاسب', '9000.00', '2023-03-01', '0557654321', 'نشط'),
(5, 'علي محمد الحيمي', 'مندوب مبيعات', '150000.00', '2026-03-09', '773384916', 'نشط'),
(6, 'وائل القاز', 'مندوب مبيعات', '250000.00', '2026-03-04', '897654231', 'نشط'),
(7, 'ali', 'admin', '70000.00', '2019-02-07', '75478542', 'مستقيل');

-- --------------------------------------------------------

--
-- بنية الجدول `invoices`
--

CREATE TABLE `invoices` (
  `invoice_id` int(11) NOT NULL,
  `invoice_no` varchar(20) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_phone` varchar(20) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `total_amount` decimal(12,2) NOT NULL,
  `tax_amount` decimal(12,2) DEFAULT 0.00,
  `invoice_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` varchar(20) DEFAULT 'معلقة',
  `user_id` int(11) DEFAULT NULL,
  `invoice_type` varchar(20) DEFAULT 'بيع'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- إرجاع أو استيراد بيانات الجدول `invoices`
--

INSERT INTO `invoices` (`invoice_id`, `invoice_no`, `customer_name`, `customer_phone`, `customer_id`, `total_amount`, `tax_amount`, `invoice_date`, `status`, `user_id`, `invoice_type`) VALUES
(1, 'INV-2024-001', 'شركة الأمل للتجارة', '0555000111', 1, '235000.00', '0.00', '2026-03-08 22:02:14', 'مدفوعة', 1, 'بيع'),
(2, 'INV-1773011928', 'علي الحيمي', '7778576672', NULL, '95142.50', '142.50', '2026-03-08 23:18:48', 'مدفوعة', 1, 'بيع'),
(3, 'INV-1773012939', 'علي الحيمي', '7778576672', NULL, '0.00', '0.00', '2026-03-08 23:35:39', 'مدفوعة', 1, 'بيع'),
(4, 'INV-1773012941', 'علي الحيمي', '7778576672', NULL, '0.00', '0.00', '2026-03-08 23:35:41', 'مدفوعة', 1, 'بيع'),
(5, 'INV-1773013207', 'ابراج دبي للسيارات', '7778576672', NULL, '3200.00', '0.00', '2026-03-08 23:40:07', 'مدفوعة', 1, 'بيع'),
(6, 'INV-1773013220', '', '', NULL, '235000.00', '0.00', '2026-03-08 23:40:20', 'مدفوعة', 1, 'بيع'),
(7, 'INV-1773014974', '', '', NULL, '95000.00', '0.00', '2026-03-09 00:09:34', 'مدفوعة', 1, 'بيع'),
(8, 'INV-1773015004', '', '', NULL, '0.00', '0.00', '2026-03-09 00:10:04', 'مدفوعة', 1, 'بيع'),
(13, 'INV-1773088429', 'alhaimi cars', '778576672', NULL, '95000.00', '0.00', '2026-03-09 20:33:49', 'مدفوعة', 1, 'بيع'),
(23, 'INV-1782847685', 'ابراج دبي للسيارات', '45112', NULL, '4000.00', '0.00', '2026-06-30 19:28:05', 'مدفوعة', 1, 'بيع'),
(25, 'INV-POS-1782940754', 'عميل نقدي', '', NULL, '58000.00', '0.00', '2026-07-01 21:19:14', 'مدفوعة', 1, 'بيع'),
(26, 'INV-POS-1782940790', 'عميل نقدي', '', NULL, '70.00', '0.00', '2026-07-01 21:19:50', 'مدفوعة', 7, 'بيع'),
(28, 'INV-POS-1783032650', 'عميل نقدي', '', NULL, '20150.00', '0.00', '2026-07-02 22:50:50', 'مدفوعة', 1, 'بيع');

-- --------------------------------------------------------

--
-- بنية الجدول `invoice_items`
--

CREATE TABLE `invoice_items` (
  `item_id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `description` varchar(255) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `total_price` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- إرجاع أو استيراد بيانات الجدول `invoice_items`
--

INSERT INTO `invoice_items` (`item_id`, `invoice_id`, `description`, `quantity`, `unit_price`, `total_price`) VALUES
(1, 1, 'نيسان باترول 2024 (أسود)', 1, '235000.00', '235000.00'),
(2, 2, 'سيارة تويوتا كامري', 1, '95000.00', '95000.00'),
(3, 5, 'إكسسوار: جنوط رياضية', 1, '3200.00', '3200.00'),
(4, 6, 'سيارة نيسان باترول', 1, '235000.00', '235000.00'),
(5, 7, 'سيارة تويوتا كامري', 1, '95000.00', '95000.00'),
(9, 13, 'سيارة تويوتا كامري', 1, '95000.00', '95000.00'),
(29, 23, 'شراء  سيارة', 2, '2000.00', '4000.00'),
(30, 25, 'سيارة تويوتا رانجروفر', 2, '29000.00', '58000.00'),
(31, 26, 'إكسسوار: مفك مقاس 14', 1, '70.00', '70.00'),
(36, 28, 'إكسسوار: رافعة سيارات', 1, '20000.00', '20000.00'),
(37, 28, 'خدمة: تغيير زيت', 1, '150.00', '150.00');

-- --------------------------------------------------------

--
-- بنية الجدول `login_attempts`
--

CREATE TABLE `login_attempts` (
  `attempt_id` int(11) NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempt_time` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `notifications`
--

CREATE TABLE `notifications` (
  `notif_id` int(11) NOT NULL,
  `recipient_type` enum('customer','employee','user') NOT NULL,
  `recipient_id` int(11) DEFAULT NULL,
  `recipient_phone` varchar(20) DEFAULT NULL,
  `recipient_email` varchar(100) DEFAULT NULL,
  `message` text NOT NULL,
  `channel` enum('sms','whatsapp','email') NOT NULL,
  `status` enum('pending','sent','failed') DEFAULT 'pending',
  `response` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `sent_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- إرجاع أو استيراد بيانات الجدول `notifications`
--

INSERT INTO `notifications` (`notif_id`, `recipient_type`, `recipient_id`, `recipient_phone`, `recipient_email`, `message`, `channel`, `status`, `response`, `created_at`, `sent_at`) VALUES
(1, 'customer', 1, '0555000111', 'info@alamal.com', 'تم تأكيد حجزكم على سيارة نيسان باترول', 'sms', 'sent', NULL, '2026-03-08 22:02:15', '2026-03-08 22:02:15'),
(2, 'user', 1, '0555000111', 'admin@carshowroom.com', 'e4wqrae', 'sms', 'sent', NULL, '2026-03-08 23:08:58', NULL),
(3, 'user', 1, '0555000111', 'admin@carshowroom.com', 'qwsAZZ', 'sms', 'sent', NULL, '2026-03-08 23:50:37', NULL),
(4, '', NULL, '778576672', 'alialhaimi360@gmail.com', 'welcom to my project', 'whatsapp', 'sent', NULL, '2026-03-09 20:36:26', NULL),
(5, 'user', 0, '', '', 'wedfgvbn', 'email', 'failed', NULL, '2026-03-30 13:24:02', NULL),
(6, '', 0, '5448541352', 'alialhaimi360@gmail.com', 'uytggyhg', 'email', 'failed', NULL, '2026-03-30 13:24:29', NULL),
(7, '', 0, '5448541352', 'alialhaimi360@gmail.com', 'uytggyhg', 'email', 'failed', NULL, '2026-03-30 13:24:31', NULL),
(8, 'user', 5, '', '', 'علفابقهثخق4ة89فؤغ589فه', 'sms', 'failed', NULL, '2026-05-17 23:19:00', NULL),
(9, 'customer', NULL, '', '', 'aswdfr', 'sms', 'failed', NULL, '2026-05-17 23:32:41', NULL),
(10, '', NULL, '778576672', '', 'asdftgyhujiop[-t6e54675uij1em8ue', 'whatsapp', 'sent', NULL, '2026-05-17 23:32:59', NULL),
(11, '', 0, '778576672', 'alialhaimi630@gmail.com', 'hello', '', 'failed', 'فشل الإرسال', '2026-06-30 21:33:27', NULL),
(12, '', NULL, '778576672', '', 'wqwe', '', 'failed', 'فشل الإرسال', '2026-06-30 21:38:12', NULL),
(13, '', NULL, '778576672', 'alialhaimi630@gmail.com', 'awf', '', 'sent', '', '2026-06-30 21:42:31', NULL),
(14, '', NULL, '778576672', '', 'fcdvfdsbv', 'whatsapp', 'sent', '', '2026-06-30 21:44:55', NULL),
(15, '', NULL, '', '', 'dxsax', '', 'failed', 'فشل الإرسال', '2026-06-30 21:46:11', NULL);

-- --------------------------------------------------------

--
-- بنية الجدول `permissions`
--

CREATE TABLE `permissions` (
  `perm_id` int(11) NOT NULL,
  `perm_key` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `perm_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `module` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `permissions`
--

INSERT INTO `permissions` (`perm_id`, `perm_key`, `perm_name`, `module`, `description`) VALUES
(73, 'users_view', 'عرض المستخدمين', 'users', 'إمكانية عرض صفحة المستخدمين'),
(74, 'users_add', 'إضافة مستخدم', 'users', 'إمكانية إضافة مستخدم جديد'),
(75, 'users_edit', 'تعديل مستخدم', 'users', 'إمكانية تعديل بيانات مستخدم'),
(76, 'users_delete', 'حذف مستخدم', 'users', 'إمكانية حذف مستخدم'),
(77, 'cars_view', 'عرض السيارات', 'cars', 'إمكانية عرض مخزون السيارات'),
(78, 'cars_add', 'إضافة سيارة', 'cars', 'إمكانية إضافة سيارة جديدة'),
(79, 'cars_edit', 'تعديل سيارة', 'cars', 'إمكانية تعديل بيانات سيارة'),
(80, 'cars_delete', 'حذف سيارة', 'cars', 'إمكانية حذف سيارة'),
(81, 'employees_view', 'عرض الموظفين', 'employees', 'إمكانية عرض صفحة الموظفين'),
(82, 'employees_add', 'إضافة موظف', 'employees', 'إمكانية إضافة موظف جديد'),
(83, 'employees_edit', 'تعديل موظف', 'employees', 'إمكانية تعديل بيانات موظف'),
(84, 'employees_delete', 'حذف موظف', 'employees', 'إمكانية حذف موظف'),
(85, 'invoices_view', 'عرض الفواتير', 'invoices', 'إمكانية عرض الفواتير'),
(86, 'invoices_add', 'إضافة فاتورة', 'invoices', 'إمكانية إنشاء فاتورة جديدة'),
(87, 'invoices_edit', 'تعديل فاتورة', 'invoices', 'إمكانية تعديل فاتورة'),
(88, 'invoices_delete', 'حذف فاتورة', 'invoices', 'إمكانية حذف فاتورة'),
(89, 'attendance_view', 'عرض الحضور', 'attendance', 'إمكانية عرض سجلات الحضور'),
(90, 'attendance_add', 'تسجيل حضور', 'attendance', 'إمكانية تسجيل حضور وانصراف'),
(91, 'attendance_edit', 'تعديل حالة الحضور', 'attendance', 'إمكانية تعديل حالة الحضور'),
(92, 'settings_view', 'عرض الإعدادات', 'settings', 'إمكانية عرض الإعدادات'),
(93, 'settings_edit', 'تعديل الإعدادات', 'settings', 'إمكانية تعديل الإعدادات'),
(94, 'reports_view', 'عرض التقارير', 'reports', 'إمكانية عرض التقارير'),
(95, 'pos_view', 'الوصول إلى نقاط البيع', 'pos', 'إمكانية استخدام نقاط البيع');

-- --------------------------------------------------------

--
-- بنية الجدول `pos_carts`
--

CREATE TABLE `pos_carts` (
  `cart_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `customer_name` varchar(100) DEFAULT NULL,
  `customer_phone` varchar(20) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `total_amount` decimal(12,2) DEFAULT 0.00,
  `tax_amount` decimal(12,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` enum('active','converted','abandoned') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- إرجاع أو استيراد بيانات الجدول `pos_carts`
--

INSERT INTO `pos_carts` (`cart_id`, `user_id`, `customer_name`, `customer_phone`, `customer_id`, `total_amount`, `tax_amount`, `created_at`, `updated_at`, `status`) VALUES
(16, 3, NULL, NULL, NULL, '0.00', '0.00', '2026-03-16 19:56:23', '2026-03-16 19:56:23', 'active'),
(21, 4, NULL, NULL, NULL, '0.00', '0.00', '2026-06-29 16:05:38', '2026-06-29 16:05:38', 'active'),
(25, 1, NULL, NULL, NULL, '0.00', '0.00', '2026-07-10 14:55:07', '2026-07-10 14:55:07', 'active');

-- --------------------------------------------------------

--
-- بنية الجدول `pos_cart_items`
--

CREATE TABLE `pos_cart_items` (
  `item_id` int(11) NOT NULL,
  `cart_id` int(11) NOT NULL,
  `product_type` enum('car','accessory','service') NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_price` decimal(12,2) NOT NULL,
  `total_price` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- بنية الجدول `reservations`
--

CREATE TABLE `reservations` (
  `res_id` int(11) NOT NULL,
  `car_id` int(11) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `customer_name` varchar(100) NOT NULL,
  `res_date` date DEFAULT NULL,
  `deposit` decimal(10,2) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'مؤكد'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- إرجاع أو استيراد بيانات الجدول `reservations`
--

INSERT INTO `reservations` (`res_id`, `car_id`, `customer_id`, `customer_name`, `res_date`, `deposit`, `status`) VALUES
(10, 20, NULL, 'علي الحيمي', '2026-06-30', '10000.00', 'مؤكد');

-- --------------------------------------------------------

--
-- بنية الجدول `role_permissions`
--

CREATE TABLE `role_permissions` (
  `id` int(11) NOT NULL,
  `role` enum('مدير','موظف','محاسب') COLLATE utf8mb4_unicode_ci NOT NULL,
  `perm_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `role_permissions`
--

INSERT INTO `role_permissions` (`id`, `role`, `perm_id`) VALUES
(183, 'مدير', 73),
(180, 'مدير', 74),
(182, 'مدير', 75),
(181, 'مدير', 76),
(160, 'مدير', 77),
(165, 'مدير', 78),
(167, 'مدير', 79),
(166, 'مدير', 80),
(171, 'مدير', 81),
(168, 'مدير', 82),
(170, 'مدير', 83),
(169, 'مدير', 84),
(175, 'مدير', 85),
(172, 'مدير', 86),
(174, 'مدير', 87),
(173, 'مدير', 88),
(164, 'مدير', 89),
(162, 'مدير', 90),
(163, 'مدير', 91),
(179, 'مدير', 92),
(178, 'مدير', 93),
(177, 'مدير', 94),
(176, 'مدير', 95);

-- --------------------------------------------------------

--
-- بنية الجدول `services`
--

CREATE TABLE `services` (
  `service_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `duration_minutes` int(11) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- إرجاع أو استيراد بيانات الجدول `services`
--

INSERT INTO `services` (`service_id`, `name`, `description`, `price`, `duration_minutes`, `status`) VALUES
(1, 'تغيير زيت', 'تغيير زيت المحرك مع الفلتر', '150.00', 30, 'active'),
(2, 'فحص شامل', 'فحص كامل للسيارة', '300.00', 60, 'active'),
(3, 'غسيل وتلميع', 'غسيل خارجي وداخلي وتلميع', '200.00', 120, 'active');

-- --------------------------------------------------------

--
-- بنية الجدول `settings`
--

CREATE TABLE `settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_type` enum('text','number','boolean','select') DEFAULT 'text',
  `setting_description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- إرجاع أو استيراد بيانات الجدول `settings`
--

INSERT INTO `settings` (`setting_key`, `setting_value`, `setting_type`, `setting_description`) VALUES
('company_address', 'اليمن-صنعاء', 'text', NULL),
('company_email', 'alialhaimi630@gmail.com', 'text', NULL),
('company_name', 'معرض الاسطورة', 'text', NULL),
('company_phone', '778576672', 'text', NULL),
('currency', 'SAR', 'select', 'العملة المستخدمة'),
('date_format', 'Y-m-d', 'select', 'تنسيق التاريخ'),
('default_discount', '0', 'text', NULL),
('default_payment_method', 'بطاقة', 'text', NULL),
('default_tax', '0', 'text', NULL),
('email_notifications', '1', 'boolean', 'تفعيل الإشعارات البريدية'),
('items_per_page', '20', 'number', 'عدد العناصر في الصفحة الواحدة'),
('language', 'en', 'select', 'اللغة الافتراضية'),
('maintenance_mode', '1', 'text', NULL),
('max_login_attempts', '3', 'number', 'عدد محاولات تسجيل الدخول المسموحة'),
('notification_email', 'alialhami630@gmail.com', 'text', 'البريد الإلكتروني للإشعارات'),
('session_lifetime', '30', 'number', 'مدة الجلسة بالدقائق'),
('site_name', 'الأسطورة', 'text', 'اسم المعرض'),
('system_notifications', '1', 'boolean', 'تفعيل إشعارات النظام'),
('tax_number', '852', 'text', NULL),
('telegram_bot_token', '', 'text', NULL),
('telegram_chat_id', '', 'text', NULL),
('theme', 'dark', 'select', 'السمة (فاتح/غامق/تلقائي)'),
('timezone', 'Asia/Riyadh', 'text', NULL),
('two_factor_auth', '1', 'boolean', 'تفعيل المصادقة الثنائية (1=نعم، 0=لا)');

-- --------------------------------------------------------

--
-- بنية الجدول `suppliers`
--

CREATE TABLE `suppliers` (
  `supplier_id` int(11) NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `technologies`
--

CREATE TABLE `technologies` (
  `tech_id` int(11) NOT NULL,
  `tech_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tech_description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `technologies`
--

INSERT INTO `technologies` (`tech_id`, `tech_name`, `tech_description`, `created_at`) VALUES
(3, 'هايبرد', 'تقنية', '2026-06-29 15:46:01'),
(4, 'جهاز تحكم عن بعد', 'تقنية', '2026-07-01 21:27:18'),
(5, 'wiwfig', 'تقنية', '2026-07-02 22:40:39'),
(6, 'MP3', 'ELCTRONIC', '2026-07-10 14:47:04');

-- --------------------------------------------------------

--
-- بنية الجدول `two_factor_codes`
--

CREATE TABLE `two_factor_codes` (
  `code_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `code` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `used` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('مدير','موظف','محاسب') DEFAULT 'موظف',
  `status` enum('نشط','غير نشط') DEFAULT 'نشط',
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `telegram_id` varchar(50) DEFAULT NULL,
  `whatsapp_number` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- إرجاع أو استيراد بيانات الجدول `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `username`, `password`, `role`, `status`, `phone`, `email`, `telegram_id`, `whatsapp_number`) VALUES
(1, 'مدير النظام', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'مدير', 'نشط', '0555000111', 'admin@carshowroom.com', NULL, NULL),
(3, 'علي محمد الحيمي', 'ALI', '$2y$10$Bh/0o/2ZsRDWtwuoZkmxaeVrn7ISkbo0URVtlFFziGx.w.eU7jgvS', 'محاسب', 'نشط', NULL, NULL, NULL, NULL),
(4, 'ali', 'alhaimi', '$2y$10$E1lJFz.NAqWX2womg6uNeetKz8jL8.G7XDO.zikVz7o1tQYm987Ua', 'موظف', 'نشط', NULL, NULL, NULL, NULL),
(5, 'وائل القاز', 'وائل', '$2y$10$pqFgVPm1.qsriQgFgKwCZeFl.3qT3p.h2BurXXcS5LuyUCAp7kZBK', 'موظف', 'نشط', NULL, NULL, NULL, NULL),
(6, 'mohamd', 'moh', '$2y$10$Ke4f9wckHctG7psiqqcgveZz3Z8cD5FymuiwzqkVTDiLwviDyvSSO', 'محاسب', 'نشط', '778576672', 'alialhaimi630@gmail.com', '1730283585', ''),
(7, 'Ali Mmohammed', 'AM', '$2y$10$HtzU22OYorsJXMqby/t.J.dx4gM6tdcE4Cjan.QvK7HFpQFB8e8va', 'محاسب', 'نشط', '777777', 'alialhaimi630@gmail.com', '1730283585', '778576672');

-- --------------------------------------------------------

--
-- بنية الجدول `user_permissions`
--

CREATE TABLE `user_permissions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `perm_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `accessories`
--
ALTER TABLE `accessories`
  ADD PRIMARY KEY (`acc_id`),
  ADD KEY `car_id` (`car_id`);

--
-- Indexes for table `accounting_transactions`
--
ALTER TABLE `accounting_transactions`
  ADD PRIMARY KEY (`trans_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `created_at` (`created_at`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`att_id`),
  ADD UNIQUE KEY `unique_attendance` (`emp_id`,`att_date`),
  ADD KEY `emp_id` (`emp_id`);

--
-- Indexes for table `cars`
--
ALTER TABLE `cars`
  ADD PRIMARY KEY (`car_id`),
  ADD UNIQUE KEY `vin_number` (`vin_number`);
ALTER TABLE `cars` ADD FULLTEXT KEY `ft_search` (`brand`,`model`,`vin_number`,`color`);

--
-- Indexes for table `car_technologies`
--
ALTER TABLE `car_technologies`
  ADD PRIMARY KEY (`tech_id`),
  ADD KEY `car_id` (`car_id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`customer_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `phone` (`phone`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`emp_id`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`invoice_id`),
  ADD UNIQUE KEY `invoice_no` (`invoice_no`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD PRIMARY KEY (`item_id`),
  ADD KEY `invoice_id` (`invoice_id`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`attempt_id`),
  ADD KEY `username` (`username`,`ip_address`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notif_id`),
  ADD KEY `recipient` (`recipient_type`,`recipient_id`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`perm_id`),
  ADD UNIQUE KEY `perm_key` (`perm_key`);

--
-- Indexes for table `pos_carts`
--
ALTER TABLE `pos_carts`
  ADD PRIMARY KEY (`cart_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `pos_cart_items`
--
ALTER TABLE `pos_cart_items`
  ADD PRIMARY KEY (`item_id`),
  ADD KEY `cart_id` (`cart_id`);

--
-- Indexes for table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`res_id`),
  ADD KEY `car_id` (`car_id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `role` (`role`,`perm_id`),
  ADD KEY `perm_id` (`perm_id`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`service_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`supplier_id`);

--
-- Indexes for table `technologies`
--
ALTER TABLE `technologies`
  ADD PRIMARY KEY (`tech_id`);

--
-- Indexes for table `two_factor_codes`
--
ALTER TABLE `two_factor_codes`
  ADD PRIMARY KEY (`code_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `user_permissions`
--
ALTER TABLE `user_permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`,`perm_id`),
  ADD KEY `perm_id` (`perm_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `accessories`
--
ALTER TABLE `accessories`
  MODIFY `acc_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `accounting_transactions`
--
ALTER TABLE `accounting_transactions`
  MODIFY `trans_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `att_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `cars`
--
ALTER TABLE `cars`
  MODIFY `car_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `car_technologies`
--
ALTER TABLE `car_technologies`
  MODIFY `tech_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `customer_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `emp_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `invoice_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `invoice_items`
--
ALTER TABLE `invoice_items`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `attempt_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notif_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `perm_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=97;

--
-- AUTO_INCREMENT for table `pos_carts`
--
ALTER TABLE `pos_carts`
  MODIFY `cart_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `pos_cart_items`
--
ALTER TABLE `pos_cart_items`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `res_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `role_permissions`
--
ALTER TABLE `role_permissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=184;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `service_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `supplier_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `technologies`
--
ALTER TABLE `technologies`
  MODIFY `tech_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `two_factor_codes`
--
ALTER TABLE `two_factor_codes`
  MODIFY `code_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `user_permissions`
--
ALTER TABLE `user_permissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- قيود الجداول المحفوظة
--

--
-- القيود للجدول `accessories`
--
ALTER TABLE `accessories`
  ADD CONSTRAINT `accessories_ibfk_1` FOREIGN KEY (`car_id`) REFERENCES `cars` (`car_id`) ON DELETE CASCADE;

--
-- القيود للجدول `accounting_transactions`
--
ALTER TABLE `accounting_transactions`
  ADD CONSTRAINT `accounting_transactions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- القيود للجدول `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- القيود للجدول `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`emp_id`) REFERENCES `employees` (`emp_id`) ON DELETE CASCADE;

--
-- القيود للجدول `car_technologies`
--
ALTER TABLE `car_technologies`
  ADD CONSTRAINT `car_technologies_ibfk_1` FOREIGN KEY (`car_id`) REFERENCES `cars` (`car_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_car_tech` FOREIGN KEY (`car_id`) REFERENCES `cars` (`car_id`) ON DELETE CASCADE;

--
-- القيود للجدول `invoices`
--
ALTER TABLE `invoices`
  ADD CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `invoices_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE SET NULL;

--
-- القيود للجدول `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD CONSTRAINT `invoice_items_ibfk_1` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`invoice_id`) ON DELETE CASCADE;

--
-- القيود للجدول `pos_carts`
--
ALTER TABLE `pos_carts`
  ADD CONSTRAINT `pos_carts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `pos_carts_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE SET NULL;

--
-- القيود للجدول `pos_cart_items`
--
ALTER TABLE `pos_cart_items`
  ADD CONSTRAINT `pos_cart_items_ibfk_1` FOREIGN KEY (`cart_id`) REFERENCES `pos_carts` (`cart_id`) ON DELETE CASCADE;

--
-- القيود للجدول `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `reservations_ibfk_1` FOREIGN KEY (`car_id`) REFERENCES `cars` (`car_id`),
  ADD CONSTRAINT `reservations_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE SET NULL;

--
-- القيود للجدول `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`perm_id`) REFERENCES `permissions` (`perm_id`) ON DELETE CASCADE;

--
-- القيود للجدول `two_factor_codes`
--
ALTER TABLE `two_factor_codes`
  ADD CONSTRAINT `two_factor_codes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- القيود للجدول `user_permissions`
--
ALTER TABLE `user_permissions`
  ADD CONSTRAINT `user_permissions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_permissions_ibfk_2` FOREIGN KEY (`perm_id`) REFERENCES `permissions` (`perm_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
