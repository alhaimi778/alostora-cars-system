<?php
/**
 * دوال مساعدة للنظام - مع دوال الإعدادات
 */

// بدء الجلسة إذا لم تكن قد بدأت
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ===== دوال الجلسة والمصادقة =====
if (!function_exists('isLoggedIn')) {
    function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
}

if (!function_exists('redirect')) {
    function redirect($url) {
        header("Location: $url");
        exit();
    }
}

if (!function_exists('displayAlert')) {
    function displayAlert($message, $type = 'success') {
        $_SESSION['alert'] = ['message' => $message, 'type' => $type];
    }
}

if (!function_exists('getAlert')) {
    function getAlert() {
        if (isset($_SESSION['alert'])) {
            $alert = $_SESSION['alert'];
            unset($_SESSION['alert']);
            $class = $alert['type'] == 'error' ? 'error' : ($alert['type'] == 'warning' ? 'warning' : 'success');
            return "<div class='alert $class show'>{$alert['message']}</div>";
        }
        return '';
    }
}

// ===== دوال التنسيق =====
if (!function_exists('formatCurrency')) {
    function formatCurrency($amount) {
        $currency = get_setting('currency', 'SAR');
        $symbol = get_currency_symbol($currency);
        return number_format($amount, 2) . ' ' . $symbol;
    }
}


if (!function_exists('get_currency_symbol')) {
    function get_currency_symbol($currency = null) {
        if (!$currency) $currency = get_setting('currency', 'SAR');
        $symbols = [
            'SAR' => 'ر.س',
            'USD' => '$',
            'AED' => 'د.إ',
            'EUR' => '€',
            'GBP' => '£'
        ];
        return $symbols[$currency] ?? $currency;
    }
}

if (!function_exists('formatDate')) {
    function formatDate($date, $format = null) {
        if (!$format) $format = get_setting('date_format', 'Y-m-d');
        return date($format, strtotime($date));
    }
}

if (!function_exists('getInitials')) {
    function getInitials($name) {
        $parts = explode(' ', $name);
        $initials = '';
        foreach ($parts as $p) {
            if (!empty($p)) $initials .= mb_substr($p, 0, 1, 'UTF-8');
        }
        return strtoupper($initials);
    }
}

if (!function_exists('sanitize')) {
    function sanitize($data) {
        return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
    }
}

// ===== دوال قاعدة البيانات =====
if (!function_exists('prepared_query')) {
    function prepared_query($conn, $sql, $types = null, $params = []) {
        if (empty($sql)) {
            error_log("prepared_query: SQL statement is empty");
            return false;
        }
        
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            error_log("Prepare failed: " . mysqli_error($conn) . " SQL: " . $sql);
            return false;
        }
        
        if ($types && $params) {
            if (strlen($types) != count($params)) {
                error_log("prepared_query: عدد المعاملات لا يتطابق مع أنواع البيانات");
                mysqli_stmt_close($stmt);
                return false;
            }
            $bind_params = array_merge([$stmt, $types], $params);
            if (!call_user_func_array('mysqli_stmt_bind_param', $bind_params)) {
                error_log("Binding parameters failed");
                mysqli_stmt_close($stmt);
                return false;
            }
        }
        
        if (!mysqli_stmt_execute($stmt)) {
            error_log("Execute failed: " . mysqli_stmt_error($stmt));
            mysqli_stmt_close($stmt);
            return false;
        }
        
        return $stmt;
    }
}

// ===== دوال الصلاحيات =====
if (!function_exists('has_permission')) {
    function has_permission($perm_key) {
        global $conn;
        
        if (!isLoggedIn()) return false;
        
        $role = $_SESSION['role'];
        
        $sql = "SELECT COUNT(*) as count 
                FROM role_permissions rp
                JOIN permissions p ON rp.perm_id = p.perm_id
                WHERE rp.role = ? AND p.perm_key = ?";
        $stmt = prepared_query($conn, $sql, 'ss', [$role, $perm_key]);
        if ($stmt) {
            $result = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($result);
            return $row['count'] > 0;
        }
        return false;
    }
}

if (!function_exists('require_permission')) {
    function require_permission($perm_key) {
        if (!has_permission($perm_key)) {
            displayAlert('⚠️ لا تملك صلاحية الوصول إلى هذه الوظيفة', 'error');
            redirect($_SERVER['HTTP_REFERER'] ?? 'home.php');
            exit();
        }
    }
}

// ===== دوال الإعدادات =====
if (!function_exists('get_setting')) {
    function get_setting($key, $default = '') {
        global $conn;
        static $settings_cache = null;
        
        if ($settings_cache === null) {
            $settings_cache = [];
            $result = mysqli_query($conn, "SELECT * FROM settings");
            while ($row = mysqli_fetch_assoc($result)) {
                $settings_cache[$row['setting_key']] = $row['setting_value'];
            }
        }
        
        return $settings_cache[$key] ?? $default;
    }
}

if (!function_exists('get_site_name')) {
    function get_site_name() {
        return get_setting('site_name', 'معرض السيارات');
    }
}

if (!function_exists('get_theme')) {
    function get_theme() {
        return get_setting('theme', 'light');
    }
}

if (!function_exists('get_items_per_page')) {
    function get_items_per_page() {
        return intval(get_setting('items_per_page', 20));
    }
}

if (!function_exists('get_default_tax')) {
    function get_default_tax() {
        return floatval(get_setting('default_tax', 0));
    }
}

if (!function_exists('get_date_format')) {
    function get_date_format() {
        return get_setting('date_format', 'Y-m-d');
    }
}

if (!function_exists('get_monthName')) {
    function getMonthName($month) {
        $months = [
            1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
            5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
            9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر'
        ];
        return $months[$month] ?? '';
    }
}

// ===== دالة تسجيل النشاطات =====
if (!function_exists('logActivity')) {
    function logActivity($conn, $user_id, $action, $description = '') {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $sql = "INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?)";
        prepared_query($conn, $sql, 'issss', [$user_id, $action, $description, $ip, $ua]);
    }
}

if (!function_exists('generate_csrf_token')) {
    function generate_csrf_token() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('verify_csrf_token')) {
    function verify_csrf_token($token) {
        return !empty($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
    }
}

?>