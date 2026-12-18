<?php
// pages/system.php - لوحة إدارة النظام المتطورة
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

if (!isLoggedIn() || $_SESSION['role'] != 'مدير') {
    redirect('../index.php');
}

// ============================================================
// معالجة الإجراءات
// ============================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. تحسين قاعدة البيانات
    if ($action == 'optimize') {
        $tables = mysqli_query($conn, "SHOW TABLES");
        $optimized = 0;
        while ($table = mysqli_fetch_row($tables)) {
            mysqli_query($conn, "OPTIMIZE TABLE $table[0]");
            $optimized++;
        }
        displayAlert("تم تحسين $optimized جدول", 'success');
        logActivity($conn, $_SESSION['user_id'], 'تحسين قاعدة البيانات', "تم تحسين $optimized جدول");
        redirect('system.php');
    }

    // 2. مسح الكاش
    if ($action == 'clear_cache') {
        $cache_dir = __DIR__ . '/../cache/';
        $count = 0;
        if (is_dir($cache_dir)) {
            $files = glob($cache_dir . '*');
            foreach ($files as $file) {
                if (is_file($file)) { unlink($file); $count++; }
            }
        }
        displayAlert("تم مسح $count ملف مؤقت", 'success');
        logActivity($conn, $_SESSION['user_id'], 'مسح الكاش', "تم مسح $count ملف");
        redirect('system.php');
    }

    // 3. إنشاء نسخة احتياطية
    if ($action == 'backup') {
        $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
        $tables = [];
        $result = mysqli_query($conn, "SHOW TABLES");
        while ($row = mysqli_fetch_row($result)) $tables[] = $row[0];
        
        $sql = "-- Backup " . date('Y-m-d H:i:s') . "\n\n";
        foreach ($tables as $table) {
            $create = mysqli_fetch_row(mysqli_query($conn, "SHOW CREATE TABLE $table"));
            $sql .= $create[1] . ";\n\n";
            $rows = mysqli_query($conn, "SELECT * FROM $table");
            while ($row = mysqli_fetch_row($rows)) {
                $sql .= "INSERT INTO $table VALUES (";
                for ($j=0; $j<count($row); $j++) {
                    $row[$j] = addslashes($row[$j]);
                    $sql .= '"' . $row[$j] . '"';
                    if ($j < count($row)-1) $sql .= ',';
                }
                $sql .= ");\n";
            }
            $sql .= "\n";
        }
        
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="'.$filename.'"');
        echo $sql;
        logActivity($conn, $_SESSION['user_id'], 'إنشاء نسخة احتياطية', "تم إنشاء نسخة $filename");
        exit;
    }

    // 4. استعادة نسخة احتياطية (رفع ملف SQL)
    if ($action == 'restore_backup' && isset($_FILES['backup_file'])) {
        $file = $_FILES['backup_file'];
        if ($file['error'] == 0 && pathinfo($file['name'], PATHINFO_EXTENSION) == 'sql') {
            $sql_content = file_get_contents($file['tmp_name']);
            $queries = explode(";\n", $sql_content);
            $success = 0;
            foreach ($queries as $q) {
                if (trim($q) != '') {
                    if (mysqli_query($conn, $q)) $success++;
                }
            }
            displayAlert("تم استعادة $success استعلام بنجاح", 'success');
            logActivity($conn, $_SESSION['user_id'], 'استعادة نسخة احتياطية', "تم استعادة من ملف {$file['name']}");
        } else {
            displayAlert('خطأ في رفع الملف', 'error');
        }
        redirect('system.php');
    }

    // 5. تنظيف قاعدة البيانات (حذف السجلات القديمة)
    if ($action == 'clean_database') {
        $days = intval($_POST['days'] ?? 365);
        $tables_to_clean = ['activity_logs', 'notifications', 'login_attempts'];
        $deleted = 0;
        foreach ($tables_to_clean as $table) {
            $sql = "DELETE FROM $table WHERE created_at < DATE_SUB(NOW(), INTERVAL $days DAY)";
            if (mysqli_query($conn, $sql)) {
                $deleted += mysqli_affected_rows($conn);
            }
        }
        displayAlert("تم حذف $deleted سجل قديم", 'success');
        logActivity($conn, $_SESSION['user_id'], 'تنظيف قاعدة البيانات', "تم حذف $deleted سجل أقدم من $days يوم");
        redirect('system.php');
    }

    // 6. اختبار البريد الإلكتروني
    if ($action == 'test_email') {
        $to = $_POST['test_email'] ?? get_setting('notification_email', 'admin@localhost');
        $subject = 'اختبار البريد من نظام إدارة المعرض';
        $message = 'هذه رسالة اختبارية من نظام إدارة معرض السيارات. تم إرسالها في ' . date('Y-m-d H:i:s');
        $headers = "From: noreply@carshowroom.com\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        if (mail($to, $subject, $message, $headers)) {
            displayAlert("تم إرسال البريد إلى $to بنجاح", 'success');
        } else {
            displayAlert('فشل إرسال البريد', 'error');
        }
        logActivity($conn, $_SESSION['user_id'], 'اختبار البريد', "تم إرسال بريد إلى $to");
        redirect('system.php');
    }

    // 7. اختبار اتصال قاعدة البيانات
    if ($action == 'test_db') {
        $start = microtime(true);
        $result = mysqli_query($conn, "SELECT 1");
        $time = round((microtime(true) - $start) * 1000, 2);
        if ($result) {
            displayAlert("اتصال قاعدة البيانات يعمل بشكل جيد (زمن الاستجابة: $time ms)", 'success');
        } else {
            displayAlert('فشل الاتصال بقاعدة البيانات', 'error');
        }
        redirect('system.php');
    }

    // 8. إعادة تعيين النظام
    if ($action == 'reset_system' && isset($_POST['confirm']) && $_POST['confirm'] == 'yes') {
        // حذف جميع السجلات من الجداول المهمة (مع الاحتفاظ بالهيكل)
        $tables = ['invoices', 'invoice_items', 'reservations', 'attendance', 'pos_carts', 'pos_cart_items', 'activity_logs', 'notifications', 'login_attempts'];
        foreach ($tables as $table) {
            mysqli_query($conn, "TRUNCATE TABLE $table");
        }
        // إعادة تعيين حالة السيارات إلى Available
        mysqli_query($conn, "UPDATE cars SET status='Available' WHERE status!='Sold'");
        displayAlert('تم إعادة تعيين النظام بنجاح', 'warning');
        logActivity($conn, $_SESSION['user_id'], 'إعادة تعيين النظام', 'تم إعادة تعيين النظام بالكامل');
        redirect('system.php');
    }

    // 9. مسح جميع السجلات
    if ($action == 'clear_logs' && isset($_POST['confirm']) && $_POST['confirm'] == 'yes') {
        mysqli_query($conn, "DELETE FROM activity_logs");
        mysqli_query($conn, "DELETE FROM notifications");
        displayAlert('تم مسح جميع السجلات والإشعارات', 'success');
        logActivity($conn, $_SESSION['user_id'], 'مسح السجلات', 'تم مسح جميع السجلات والإشعارات');
        redirect('system.php');
    }

    // 10. تفعيل وضع الصيانة
    if ($action == 'maintenance') {
        $status = isset($_POST['maintenance_status']) ? 1 : 0;
        // تخزين في جدول settings
        $sql = "INSERT INTO settings (setting_key, setting_value) VALUES ('maintenance_mode', '$status') ON DUPLICATE KEY UPDATE setting_value='$status'";
        mysqli_query($conn, $sql);
        displayAlert($status ? 'تم تفعيل وضع الصيانة' : 'تم إلغاء وضع الصيانة', 'info');
        logActivity($conn, $_SESSION['user_id'], 'وضع الصيانة', $status ? 'تفعيل' : 'إلغاء');
        redirect('system.php');
    }
}

// ============================================================
// جمع معلومات النظام المتقدمة
// ============================================================

// 1. معلومات الخادم
$server_load = function_exists('sys_getloadavg') ? sys_getloadavg() : [0,0,0];
$cpu_usage = isset($server_load[0]) ? round($server_load[0] * 100, 2) : 0;
$memory_used = memory_get_usage();
$memory_peak = memory_get_peak_usage();
$memory_limit = ini_get('memory_limit');
$disk_total = disk_total_space(__DIR__);
$disk_free = disk_free_space(__DIR__);
$disk_used = $disk_total - $disk_free;
$disk_usage_percent = $disk_total > 0 ? round(($disk_used / $disk_total) * 100, 2) : 0;
$uptime = @file_get_contents('/proc/uptime');
$uptime_seconds = $uptime ? explode(' ', $uptime)[0] : 0;
$uptime_days = floor($uptime_seconds / 86400);
$uptime_hours = floor(($uptime_seconds % 86400) / 3600);
$uptime_minutes = floor(($uptime_seconds % 3600) / 60);

// 2. معلومات PHP
$php_extensions = get_loaded_extensions();
$php_version = phpversion();
$max_execution = ini_get('max_execution_time');
$upload_max = ini_get('upload_max_filesize');
$post_max = ini_get('post_max_size');
$server_software = $_SERVER['SERVER_SOFTWARE'] ?? 'غير معروف';
$server_time = date('Y-m-d H:i:s');
$server_timezone = date_default_timezone_get();

// 3. معلومات قاعدة البيانات
$mysql_version = mysqli_get_server_info($conn);
$db_size = 0;
$res = mysqli_query($conn, "SELECT SUM(data_length + index_length) as size FROM information_schema.tables WHERE table_schema = DATABASE()");
if ($row = mysqli_fetch_assoc($res)) $db_size = $row['size'];
$table_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM information_schema.tables WHERE table_schema = DATABASE()"))['c'];

// 4. عدد المستخدمين المتصلين (جلسات نشطة)
$active_sessions = 0;
$session_dir = ini_get('session.save_path');
if ($session_dir && is_dir($session_dir)) {
    $active_sessions = count(glob($session_dir . '/sess_*'));
}

// 5. إحصائيات سريعة من قاعدة البيانات
$stats = [
    'total_cars' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM cars"))['c'],
    'total_invoices' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM invoices"))['c'],
    'total_users' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM users"))['c'],
    'total_employees' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM employees WHERE status='نشط'"))['c'],
];

// 6. حالة وضع الصيانة
$maintenance_mode = get_setting('maintenance_mode', '0');

// 7. أحدث 5 سجلات نشاط
$recent_logs = mysqli_query($conn, "SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 5");

$pageTitle = 'إدارة النظام المتقدمة';
include '../Includes/header.php';
include '../Includes/sidebar.php';
?>

<style>
/* تنسيقات الصفحة */
.system-card { transition: all 0.3s; }
.system-card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.1); }
.system-card .icon { font-size: 32px; }
.system-card .value { font-size: 28px; font-weight: bold; color: #1e3a8a; }
.system-card .label { font-size: 13px; color: #6b7280; }
.progress-bar-custom { height: 8px; border-radius: 4px; background: #e5e7eb; overflow: hidden; }
.progress-bar-custom .fill { height: 100%; border-radius: 4px; transition: width 0.5s; }
</style>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="css/style.css">
    <script src="../assets/js/main.js"></script>


<div class="content">
    <button class="mobile-menu-btn" onclick="toggleSidebar()">☰ القائمة</button>

    <div class="content-header">
        <h1>⚙️ إدارة النظام المتقدمة</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo getInitials($_SESSION['full_name']); ?></div>
            <div><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
        </div>
    </div>

    <?php echo getAlert(); ?>

    <!-- ============================================================ -->
    <!-- 1. لوحة التحكم السريعة (CPU، RAM، القرص، الوقت) -->
    <!-- ============================================================ -->
    <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));">
        <div class="stat-card system-card">
            <div class="icon">🖥️</div>
            <div class="value"><?php echo $cpu_usage; ?>%</div>
            <div class="label">استخدام المعالج (CPU)</div>
            <div class="progress-bar-custom"><div class="fill" style="width:<?php echo min($cpu_usage, 100); ?>%; background:<?php echo $cpu_usage > 80 ? '#e84118' : ($cpu_usage > 50 ? '#f1c40f' : '#4cd137'); ?>;"></div></div>
        </div>
        <div class="stat-card system-card">
            <div class="icon">🧠</div>
            <div class="value"><?php echo round($memory_used / 1024 / 1024, 1); ?> MB</div>
            <div class="label">الذاكرة المستخدمة (من <?php echo $memory_limit; ?>)</div>
            <div class="progress-bar-custom"><div class="fill" style="width:<?php echo min(round(($memory_used / (1024*1024)) / (intval($memory_limit) * 0.9) * 100, 2), 100); ?>%; background:#3b82f6;"></div></div>
        </div>
        <div class="stat-card system-card">
            <div class="icon">💾</div>
            <div class="value"><?php echo round($disk_usage_percent, 1); ?>%</div>
            <div class="label">استخدام القرص (<?php echo round($disk_free / 1024 / 1024 / 1024, 2); ?> GB متبقي)</div>
            <div class="progress-bar-custom"><div class="fill" style="width:<?php echo min($disk_usage_percent, 100); ?>%; background:<?php echo $disk_usage_percent > 80 ? '#e84118' : '#4cd137'; ?>;"></div></div>
        </div>
        <div class="stat-card system-card">
            <div class="icon">⏱️</div>
            <div class="value"><?php echo "$uptime_days يوم $uptime_hours ساعة $uptime_minutes دقيقة"; ?></div>
            <div class="label">وقت تشغيل الخادم</div>
        </div>
        <div class="stat-card system-card">
            <div class="icon">👤</div>
            <div class="value"><?php echo $active_sessions; ?></div>
            <div class="label">جلسات نشطة</div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- 2. إحصائيات سريعة -->
    <!-- ============================================================ -->
    <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); margin-top:10px;">
        <div class="stat-card system-card"><div class="value"><?php echo $stats['total_cars']; ?></div><div class="label">🚗 السيارات</div></div>
        <div class="stat-card system-card"><div class="value"><?php echo $stats['total_invoices']; ?></div><div class="label">🧾 الفواتير</div></div>
        <div class="stat-card system-card"><div class="value"><?php echo $stats['total_users']; ?></div><div class="label">👥 المستخدمين</div></div>
        <div class="stat-card system-card"><div class="value"><?php echo $stats['total_employees']; ?></div><div class="label">👤 الموظفين</div></div>
    </div>

    <!-- ============================================================ -->
    <!-- 3. معلومات النظام -->
    <!-- ============================================================ -->
    <div class="card">
        <div class="card-header"><h2>ℹ️ معلومات الخادم وقاعدة البيانات</h2></div>
        <div class="card-body">
            <table class="table">
                <tr><th>PHP</th><td>الإصدار <?php echo $php_version; ?></td></tr>
                <tr><th>MySQL</th><td>الإصدار <?php echo $mysql_version; ?></td></tr>
                <tr><th>خادم الويب</th><td><?php echo $server_software; ?></td></tr>
                <tr><th>حجم قاعدة البيانات</th><td><?php echo round($db_size / 1024 / 1024, 2); ?> MB (<?php echo $table_count; ?> جدول)</td></tr>
                <tr><th>الحد الأقصى للرفع</th><td><?php echo $upload_max; ?></td></tr>
                <tr><th>الحد الأقصى لـ POST</th><td><?php echo $post_max; ?></td></tr>
                <tr><th>أقصى وقت تنفيذ</th><td><?php echo $max_execution; ?> ثانية</td></tr>
                <tr><th>المنطقة الزمنية</th><td><?php echo $server_timezone; ?></td></tr>
                <tr><th>وقت الخادم</th><td><?php echo $server_time; ?></td></tr>
                <tr><th>إضافات PHP المحملة</th><td><?php echo implode(', ', array_slice($php_extensions, 0, 10)); ?><?php echo count($php_extensions) > 10 ? ' ...' : ''; ?></td></tr>
            </table>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- 4. إجراءات الصيانة -->
    <!-- ============================================================ -->
    <div class="card">
        <div class="card-header"><h2>🛠️ صيانة النظام</h2></div>
        <div class="card-body">
            <div style="display:flex; gap:15px; flex-wrap:wrap;">
                <form method="post"><input type="hidden" name="action" value="optimize"><button type="submit" class="btn btn-warning" onclick="return confirm('تحسين جميع الجداول؟')">⚡ تحسين قاعدة البيانات</button></form>
                <form method="post"><input type="hidden" name="action" value="clear_cache"><button type="submit" class="btn btn-secondary" onclick="return confirm('مسح الكاش؟')">🧹 مسح الملفات المؤقتة</button></form>
                <form method="post"><input type="hidden" name="action" value="backup"><button type="submit" class="btn btn-primary">📥 تنزيل نسخة احتياطية</button></form>
                <button class="btn btn-info" onclick="document.getElementById('restoreForm').style.display='block'">📤 استعادة نسخة احتياطية</button>
                <button class="btn btn-warning" onclick="document.getElementById('cleanForm').style.display='block'">🧹 تنظيف قاعدة البيانات</button>
                <button class="btn btn-info" onclick="document.getElementById('emailTestForm').style.display='block'">📧 اختبار البريد</button>
                <button class="btn btn-info" onclick="document.getElementById('dbTestBtn').click()">🗄️ اختبار قاعدة البيانات</button>
                <form method="post" style="display:inline;"><input type="hidden" name="action" value="test_db"><button type="submit" id="dbTestBtn" style="display:none;"></button></form>
            </div>
            <!-- استعادة النسخة الاحتياطية -->
            <div id="restoreForm" style="display:none; margin-top:15px; padding:15px; background:#f8fafc; border-radius:8px;">
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="restore_backup">
                    <input type="file" name="backup_file" accept=".sql" required>
                    <button type="submit" class="btn btn-success" onclick="return confirm('استعادة النسخة الاحتياطية؟ سيتم استبدال البيانات الحالية.')">📤 استعادة</button>
                    <button type="button" class="btn btn-secondary" onclick="this.closest('div').style.display='none'">إلغاء</button>
                </form>
            </div>
            <!-- تنظيف قاعدة البيانات -->
            <div id="cleanForm" style="display:none; margin-top:15px; padding:15px; background:#f8fafc; border-radius:8px;">
                <form method="post">
                    <input type="hidden" name="action" value="clean_database">
                    <label>حذف السجلات الأقدم من (أيام): <input type="number" name="days" value="365" min="30" class="form-control" style="width:100px;display:inline-block;"></label>
                    <button type="submit" class="btn btn-warning" onclick="return confirm('تنظيف قاعدة البيانات؟')">🧹 تنظيف</button>
                    <button type="button" class="btn btn-secondary" onclick="this.closest('div').style.display='none'">إلغاء</button>
                </form>
            </div>
            <!-- اختبار البريد -->
            <div id="emailTestForm" style="display:none; margin-top:15px; padding:15px; background:#f8fafc; border-radius:8px;">
                <form method="post">
                    <input type="hidden" name="action" value="test_email">
                    <label>البريد المستلم: <input type="email" name="test_email" class="form-control" value="<?php echo get_setting('notification_email', 'admin@localhost'); ?>" style="width:250px;display:inline-block;"></label>
                    <button type="submit" class="btn btn-info">📧 إرسال</button>
                    <button type="button" class="btn btn-secondary" onclick="this.closest('div').style.display='none'">إلغاء</button>
                </form>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- 5. سجلات النظام الأخيرة -->
    <!-- ============================================================ -->
    <div class="card">
        <div class="card-header"><h2>📋 آخر النشاطات</h2><a href="logs.php" class="btn btn-primary btn-sm">عرض الكل</a></div>
        <div class="card-body">
            <table class="table">
                <thead><tr><th>الوقت</th><th>المستخدم</th><th>الإجراء</th><th>الوصف</th></tr></thead>
                <tbody>
                    <?php if (mysqli_num_rows($recent_logs) == 0): ?>
                        <tr><td colspan="4">لا توجد نشاطات</td></tr>
                    <?php else: while($row = mysqli_fetch_assoc($recent_logs)): ?>
                        <tr><td><?php echo $row['created_at']; ?></td><td><?php echo $row['user_id'] ? get_user_name($row['user_id']) : '---'; ?></td><td><?php echo $row['action']; ?></td><td><?php echo htmlspecialchars($row['description']); ?></td></tr>
                    <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- 6. وضع الصيانة -->
    <!-- ============================================================ -->
    <div class="card">
        <div class="card-header"><h2>🔧 وضع الصيانة</h2></div>
        <div class="card-body">
            <form method="post">
                <input type="hidden" name="action" value="maintenance">
                <label style="display:flex; align-items:center; gap:10px;">
                    <input type="checkbox" name="maintenance_status" value="1" <?php echo $maintenance_mode == '1' ? 'checked' : ''; ?>>
                    تفعيل وضع الصيانة (سيتم عرض رسالة للزوار)
                </label>
                <button type="submit" class="btn btn-primary">تحديث</button>
            </form>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- 7. منطقة الخطر -->
    <!-- ============================================================ -->
    <div class="card" style="border:2px solid #dc2626;">
        <div class="card-header" style="background:#fef2f2;"><h2 style="color:#dc2626;">⚠️ منطقة الخطر</h2></div>
        <div class="card-body">
            <p>هذه الإجراءات لا يمكن التراجع عنها. يرجى الحذر.</p>
            <div style="display:flex; gap:15px; flex-wrap:wrap;">
                <form method="post" onsubmit="return confirm('هل أنت متأكد؟ سيتم إعادة تعيين النظام بالكامل. اكتب YES للتأكيد')">
                    <input type="hidden" name="action" value="reset_system">
                    <input type="hidden" name="confirm" value="yes">
                    <button type="submit" class="btn btn-danger">🔄 إعادة تعيين النظام</button>
                </form>
                <form method="post" onsubmit="return confirm('مسح جميع السجلات والإشعارات؟ اكتب YES للتأكيد')">
                    <input type="hidden" name="action" value="clear_logs">
                    <input type="hidden" name="confirm" value="yes">
                    <button type="submit" class="btn btn-danger">🗑️ مسح السجلات والإشعارات</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../Includes/footer.php'; ?>



