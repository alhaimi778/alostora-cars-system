-- ============================================
-- قاعدة بيانات: `carshowroomdb`
-- نظام إدارة معرض السيارات المتكامل
-- الإصدار النهائي بعد إضافة نقاط البيع والإشعارات والسجلات والبوابة الإلكترونية
-- ============================================

-- إنشاء قاعدة البيانات إذا لم تكن موجودة
CREATE DATABASE IF NOT EXISTS `Gallerycars` 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `Gallerycars`;

CREATE TABLE IF NOT EXISTS `activity_logs`(
  `log_id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11)  DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL ,
  `description` text,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent`text,
  `created_at`TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`),
      KEY `user_id` (`user_id`),
      KEY `created_at` (`created_at`),
      CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES  `users` (`user_id`)ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- جدول: `users` (المستخدمين)
-- ============================================
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` INT(11) NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('مدير','موظف','محاسب') DEFAULT 'موظف',
  `status` ENUM('نشط','غير نشط') DEFAULT 'نشط',
  `phone` VARCHAR(20) DEFAULT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- جدول: `employees` (الموظفين)
-- ============================================
CREATE TABLE IF NOT EXISTS `employees` (
  `emp_id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `position` VARCHAR(50) DEFAULT NULL,
  `salary` DECIMAL(10,2) DEFAULT NULL,
  `hire_date` DATE DEFAULT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `status` ENUM('نشط','مستقيل') DEFAULT 'نشط',
  PRIMARY KEY (`emp_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- جدول: `customers` (العملاء - للبوابة الإلكترونية)
-- ============================================
CREATE TABLE IF NOT EXISTS `customers` (
  `customer_id` INT(11) NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) DEFAULT NULL UNIQUE,
  `phone` VARCHAR(20) DEFAULT NULL UNIQUE,
  `password` VARCHAR(255) DEFAULT NULL,
  `address` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('active','inactive') DEFAULT 'active',
  PRIMARY KEY (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- جدول: `cars` (السيارات)
-- ============================================
CREATE TABLE IF NOT EXISTS `cars` (
  `car_id` INT(11) NOT NULL AUTO_INCREMENT,
  `brand` VARCHAR(50) NOT NULL,
  `model` VARCHAR(50) NOT NULL,
  `year` INT(11) DEFAULT NULL,
  `vin_number` VARCHAR(50) NOT NULL UNIQUE,
  `color` VARCHAR(30) DEFAULT NULL,
  `price` DECIMAL(12,2) NOT NULL,
  `purchase_price` DECIMAL(12,2) NOT NULL,
  `engine_type` VARCHAR(50) DEFAULT NULL,
  `transmission` VARCHAR(50) DEFAULT NULL,
  `status` ENUM('Available','Sold','Reserved') DEFAULT 'Available',
  PRIMARY KEY (`car_id`),
  FULLTEXT INDEX `ft_search` (`brand`, `model`, `vin_number`, `color`)  -- تحسين البحث
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- جدول: `accessories` (الإكسسوارات)
-- ============================================
CREATE TABLE IF NOT EXISTS `accessories` (
  `acc_id` INT(11) NOT NULL AUTO_INCREMENT,
  `car_id` INT(11) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `qty` INT NOT NULL DEFAULT 1,
  `category` VARCHAR(50) DEFAULT NULL,
  `description` TEXT,
  `image` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`acc_id`),
  KEY `car_id` (`car_id`),
  CONSTRAINT `accessories_ibfk_1` FOREIGN KEY (`car_id`) REFERENCES `cars` (`car_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- جدول: `car_technologies` (تقنيات السيارات)
-- ============================================
CREATE TABLE IF NOT EXISTS `car_technologies` (
  `tech_id` INT(11) NOT NULL AUTO_INCREMENT,
  `car_id` INT(11) NOT NULL,
  `tech_name` VARCHAR(100) NOT NULL,
  `tech_value` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`tech_id`),
  KEY `car_id` (`car_id`),
  CONSTRAINT `car_technologies_ibfk_1` FOREIGN KEY (`car_id`) REFERENCES `cars` (`car_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- جدول: `services` (الخدمات - للصيانة)
-- ============================================
CREATE TABLE IF NOT EXISTS `services` (
  `service_id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT,
  `price` DECIMAL(10,2) NOT NULL,
  `duration_minutes` INT DEFAULT NULL,
  `status` ENUM('active','inactive') DEFAULT 'active',
  PRIMARY KEY (`service_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- جدول: `invoices` (الفواتير الرئيسية)
-- ============================================
CREATE TABLE IF NOT EXISTS `invoices` (
  `invoice_id` INT(11) NOT NULL AUTO_INCREMENT,
  `invoice_no` VARCHAR(20) NOT NULL UNIQUE,
  `customer_name` VARCHAR(100) NOT NULL,
  `customer_phone` VARCHAR(20) DEFAULT NULL,
  `customer_id` INT(11) DEFAULT NULL, -- ربط اختياري بجدول العملاء
  `total_amount` DECIMAL(12,2) NOT NULL,
  `tax_amount` DECIMAL(12,2) DEFAULT 0.00,
  `invoice_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` VARCHAR(20) DEFAULT 'معلقة',
  `user_id` INT(11) DEFAULT NULL,
  PRIMARY KEY (`invoice_id`),
  KEY `user_id` (`user_id`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  CONSTRAINT `invoices_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- جدول: `invoice_items` (تفاصيل بنود الفاتورة)
-- ============================================
CREATE TABLE IF NOT EXISTS `invoice_items` (
  `item_id` INT(11) NOT NULL AUTO_INCREMENT,
  `invoice_id` INT(11) NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `quantity` INT NOT NULL,
  `unit_price` DECIMAL(12,2) NOT NULL,
  `total_price` DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (`item_id`),
  KEY `invoice_id` (`invoice_id`),
  CONSTRAINT `invoice_items_ibfk_1` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`invoice_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- جدول: `reservations` (الحجوزات) - تم تعديله بإضافة customer_id
-- ============================================
CREATE TABLE IF NOT EXISTS `reservations` (
  `res_id` INT(11) NOT NULL AUTO_INCREMENT,
  `car_id` INT(11) NOT NULL,
  `customer_id` INT(11) DEFAULT NULL,  -- ربط بجدول العملاء
  `customer_name` VARCHAR(100) NOT NULL,
  `res_date` DATE DEFAULT NULL,
  `deposit` DECIMAL(10,2) DEFAULT NULL,
  `status` VARCHAR(20) DEFAULT 'مؤكد',
  PRIMARY KEY (`res_id`),
  KEY `car_id` (`car_id`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `reservations_ibfk_1` FOREIGN KEY (`car_id`) REFERENCES `cars` (`car_id`),
  CONSTRAINT `reservations_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- جدول: `attendance` (الحضور والانصراف)
-- ============================================
CREATE TABLE IF NOT EXISTS `attendance` (
  `att_id` INT(11) NOT NULL AUTO_INCREMENT,
  `emp_id` INT(11) NOT NULL,
  `att_date` DATE NOT NULL,
  `check_in` TIME DEFAULT NULL,
  `check_out` TIME DEFAULT NULL,
  `status` VARCHAR(20) DEFAULT 'حاضر',
  PRIMARY KEY (`att_id`),
  UNIQUE KEY `unique_attendance` (`emp_id`, `att_date`),
  KEY `emp_id` (`emp_id`),
  CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`emp_id`) REFERENCES `employees` (`emp_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- جدول: `settings` (إعدادات النظام)
-- ============================================
CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT,
  `setting_type` ENUM('text','number','boolean','select') DEFAULT 'text',
  `setting_description` TEXT,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- جداول نظام نقاط البيع (POS)
-- ============================================

-- جدول سلة المشتريات المؤقتة
CREATE TABLE IF NOT EXISTS `pos_carts` (
  `cart_id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `customer_name` VARCHAR(100) DEFAULT NULL,
  `customer_phone` VARCHAR(20) DEFAULT NULL,
  `customer_id` INT(11) DEFAULT NULL,
  `total_amount` DECIMAL(12,2) DEFAULT 0.00,
  `tax_amount` DECIMAL(12,2) DEFAULT 0.00,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `status` ENUM('active','converted','abandoned') DEFAULT 'active',
  PRIMARY KEY (`cart_id`),
  KEY `user_id` (`user_id`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `pos_carts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `pos_carts_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- جدول عناصر سلة المشتريات
CREATE TABLE IF NOT EXISTS `pos_cart_items` (
  `item_id` INT(11) NOT NULL AUTO_INCREMENT,
  `cart_id` INT(11) NOT NULL,
  `product_type` ENUM('car','accessory','service') NOT NULL,
  `product_id` INT(11) NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `unit_price` DECIMAL(12,2) NOT NULL,
  `total_price` DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (`item_id`),
  KEY `cart_id` (`cart_id`),
  CONSTRAINT `pos_cart_items_ibfk_1` FOREIGN KEY (`cart_id`) REFERENCES `pos_carts` (`cart_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- جدول سجل النشاطات (Activity Logs)
-- ============================================
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `log_id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `description` TEXT,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`),
  KEY `user_id` (`user_id`),
  KEY `created_at` (`created_at`),
  CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- جدول الإشعارات (Notifications)
-- ============================================
CREATE TABLE IF NOT EXISTS `notifications` (
  `notif_id` INT(11) NOT NULL AUTO_INCREMENT,
  `recipient_type` ENUM('customer','employee','user') NOT NULL,
  `recipient_id` INT(11) DEFAULT NULL,
  `recipient_phone` VARCHAR(20) DEFAULT NULL,
  `recipient_email` VARCHAR(100) DEFAULT NULL,
  `message` TEXT NOT NULL,
  `channel` ENUM('sms','whatsapp','email') NOT NULL,
  `status` ENUM('pending','sent','failed') DEFAULT 'pending',
  `response` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `sent_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`notif_id`),
  KEY `recipient` (`recipient_type`,`recipient_id`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- إدراج البيانات الافتراضية
-- ============================================

-- 1. المستخدم الافتراضي (كلمة المرور: password)
INSERT INTO `users` (`full_name`, `username`, `password`, `role`, `status`, `phone`, `email`) VALUES
('مدير النظام', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'مدير', 'نشط', '0555000111', 'admin@carshowroom.com');

-- 2. موظفين افتراضيين
INSERT INTO `employees` (`name`, `position`, `salary`, `hire_date`, `phone`, `status`) VALUES
('أحمد محمد', 'مدير مبيعات', 12000.00, '2023-01-15', '0551234567', 'نشط'),
('سارة عبدالله', 'محاسب', 9000.00, '2023-03-01', '0557654321', 'نشط'),
('خالد سعيد', 'مندوب مبيعات', 7500.00, '2023-06-10', '0551122334', 'نشط'),
('نورة الرشيد', 'مسؤول خدمة عملاء', 8000.00, '2023-09-20', '0559988776', 'نشط');

-- 3. عملاء افتراضيين
INSERT INTO `customers` (`full_name`, `email`, `phone`, `password`, `address`) VALUES
('شركة الأمل للتجارة', 'info@alamal.com', '0555000111', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'الرياض - شارع الملك فهد'),
('مؤسسة النقل الحديث', 'modern@transport.com', '0556000222', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'جدة - شارع فلسطين');

-- 4. سيارات افتراضية
INSERT INTO `cars` (`brand`, `model`, `year`, `vin_number`, `color`, `price`, `purchase_price`, `engine_type`, `transmission`, `status`) VALUES
('تويوتا', 'كامري', 2024, 'JTDK1234567890123', 'أبيض', 95000.00, 85000.00, '2.5L 4 سلندر', 'أوتوماتيك', 'Available'),
('نيسان', 'باترول', 2024, 'JN8AR05Y4NW000002', 'أسود', 235000.00, 210000.00, '4.0L V6', 'أوتوماتيك', 'Available'),
('هيونداي', 'النترا', 2024, 'KMHD841L3MU123456', 'فضي', 75000.00, 68000.00, '1.6L', 'أوتوماتيك', 'Available'),
('فورد', 'إكسبلورر', 2023, '1FM5K8D82PGA12345', 'أحمر', 185000.00, 165000.00, '3.0L V6', 'أوتوماتيك', 'Reserved'),
('تويوتا', 'لاند كروزر', 2024, 'JTMHX01JX4D123456', 'أبيض لؤلؤي', 320000.00, 290000.00, '4.5L V8', 'أوتوماتيك', 'Available');

-- 5. إكسسوارات للسيارات
INSERT INTO `accessories` (`car_id`, `name`, `price`, `qty`, `category`, `description`) VALUES
(1, 'حماية كروم', 450.00, 1, 'ديكور', 'أكسسوارات خارجية كروم'),
(1, 'فرش داخلي فاخر', 1200.00, 1, 'راحة', 'فرش جلد فاخر'),
(2, 'نظام ترفيه خلفي', 2500.00, 1, 'راحة', 'شاشات ترفيه للمقاعد الخلفية'),
(2, 'شبك أمامي رياضي', 1800.00, 1, 'أداء', 'شبك أمامي رياضي أسود'),
(3, 'جنوط رياضية', 3200.00, 4, 'أداء', 'جنوط مقاس 18 بوصة');

-- 6. تقنيات للسيارات
INSERT INTO `car_technologies` (`car_id`, `tech_name`, `tech_value`) VALUES
(1, 'نظام الوسائد الهوائية', '7 وسائد'),
(1, 'نظام الفرامل المانعة للانغلاق ABS', 'نعم'),
(1, 'شاشة معلومات', '9 بوصة'),
(2, 'كاميرا 360 درجة', 'نعم'),
(2, 'نظام تحذير النقطة العمياء', 'نعم'),
(3, 'Apple CarPlay', 'يدعم'),
(3, 'مقاعد مهواة', 'أمامية فقط'),
(4, 'نظام الدفع الرباعي', 'نعم'),
(4, 'مثبت سرعة ذكي', 'نعم');

-- 7. خدمات افتراضية
INSERT INTO `services` (`name`, `description`, `price`, `duration_minutes`, `status`) VALUES
('تغيير زيت', 'تغيير زيت المحرك مع الفلتر', 150.00, 30, 'active'),
('فحص شامل', 'فحص كامل للسيارة', 300.00, 60, 'active'),
('غسيل وتلميع', 'غسيل خارجي وداخلي وتلميع', 200.00, 120, 'active');

-- 8. فاتورة تجريبية
INSERT INTO `invoices` (`invoice_no`, `customer_name`, `customer_phone`, `customer_id`, `total_amount`, `tax_amount`, `status`, `user_id`) VALUES
('INV-2024-001', 'شركة الأمل للتجارة', '0555000111', 1, 235000.00, 0.00, 'مدفوعة', 1);

INSERT INTO `invoice_items` (`invoice_id`, `description`, `quantity`, `unit_price`, `total_price`) VALUES
(1, 'نيسان باترول 2024 (أسود)', 1, 235000.00, 235000.00);

-- 9. حجز تجريبي
INSERT INTO `reservations` (`car_id`, `customer_id`, `customer_name`, `res_date`, `deposit`, `status`) VALUES
(4, 1, 'شركة الأمل للتجارة', '2026-03-15', 5000.00, 'مؤكد');

-- 10. حضور وانصراف لليوم الحالي
INSERT INTO `attendance` (`emp_id`, `att_date`, `check_in`, `check_out`, `status`) VALUES
(1, CURDATE(), '08:15:00', '17:30:00', 'حاضر'),
(2, CURDATE(), '08:30:00', '17:15:00', 'حاضر'),
(3, CURDATE(), '09:00:00', NULL, 'متأخر'),
(4, CURDATE(), NULL, NULL, 'إجازة');

-- 11. إعدادات النظام الافتراضية
INSERT INTO `settings` (`setting_key`, `setting_value`, `setting_type`, `setting_description`) VALUES
('site_name', 'معرض السيارات', 'text', 'اسم المعرض'),
('currency', 'SAR', 'select', 'العملة المستخدمة'),
('language', 'ar', 'select', 'اللغة الافتراضية'),
('theme', 'light', 'select', 'السمة (فاتح/غامق)'),
('items_per_page', '20', 'number', 'عدد العناصر في الصفحة الواحدة'),
('date_format', 'Y-m-d', 'select', 'تنسيق التاريخ'),
('email_notifications', '1', 'boolean', 'تفعيل الإشعارات البريدية'),
('system_notifications', '1', 'boolean', 'تفعيل إشعارات النظام'),
('notification_email', '', 'text', 'البريد الإلكتروني للإشعارات'),
('session_lifetime', '30', 'number', 'مدة الجلسة بالدقائق'),
('max_login_attempts', '5', 'number', 'عدد محاولات تسجيل الدخول المسموحة'),
('two_factor_auth', '0', 'boolean', 'تفعيل المصادقة الثنائية');

-- 12. سجل نشاطات تجريبي
INSERT INTO `activity_logs` (`user_id`, `action`, `description`, `ip_address`, `user_agent`) VALUES
(1, 'تسجيل دخول', 'تسجيل دخول ناجح من admin', '127.0.0.1', 'Mozilla/5.0'),
(1, 'إضافة سيارة', 'تم إضافة سيارة تويوتا كامري', '127.0.0.1', 'Mozilla/5.0'),
(1, 'إنشاء فاتورة', 'تم إنشاء فاتورة INV-2024-001', '127.0.0.1', 'Mozilla/5.0');

-- 13. إشعار تجريبي
INSERT INTO `notifications` (`recipient_type`, `recipient_id`, `recipient_phone`, `recipient_email`, `message`, `channel`, `status`, `sent_at`) VALUES
('customer', 1, '0555000111', 'info@alamal.com', 'تم تأكيد حجزكم على سيارة نيسان باترول', 'sms', 'sent', NOW());

-- ============================================
-- انتهى ملف إنشاء قاعدة البيانات
-- ============================================