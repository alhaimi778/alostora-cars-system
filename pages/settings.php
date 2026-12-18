<?php
// pages/settings.php - إعدادات النظام المتكاملة (تؤثر على جميع أجزاء النظام)
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

if (!isLoggedIn()) {
    redirect('../index.php');
}

// التحقق من صلاحية تعديل الإعدادات
if (!has_permission('settings_edit')) {
    displayAlert('لا تملك صلاحية الوصول إلى هذه الصفحة', 'error');
    redirect('home.php');
}

// ============================================================
// جلب جميع الإعدادات من قاعدة البيانات
// ============================================================
$settings = [];
$result = mysqli_query($conn, "SELECT * FROM settings");
while ($row = mysqli_fetch_assoc($result)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// ============================================================
// معالجة حفظ الإعدادات
// ============================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // حفظ الإعدادات العامة
    if (isset($_POST['save_settings'])) {
        $setting_keys = [
            'site_name', 'currency', 'language', 'theme', 
            'items_per_page', 'date_format', 'timezone',
            'default_tax', 'default_payment_method', 'maintenance_mode'
        ];
        
        foreach ($setting_keys as $key) {
            $value = sanitize($_POST[$key] ?? '');
            $sql = "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                    ON DUPLICATE KEY UPDATE setting_value = ?";
            prepared_query($conn, $sql, 'sss', [$key, $value, $value]);
        }
        
        logActivity($conn, $_SESSION['user_id'], 'تحديث الإعدادات', 'تم تحديث الإعدادات العامة');
        displayAlert('تم حفظ الإعدادات العامة بنجاح', 'success');
        redirect('settings.php');
    }
    
    // حفظ إعدادات الإشعارات
    if (isset($_POST['save_notifications'])) {
        $notification_keys = [
            'email_notifications', 'system_notifications', 
            'notification_email', 'telegram_bot_token', 'telegram_chat_id'
        ];
        
        foreach ($notification_keys as $key) {
            $value = sanitize($_POST[$key] ?? '');
            $sql = "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                    ON DUPLICATE KEY UPDATE setting_value = ?";
            prepared_query($conn, $sql, 'sss', [$key, $value, $value]);
        }
        
        logActivity($conn, $_SESSION['user_id'], 'تحديث إعدادات الإشعارات', 'تم تحديث إعدادات الإشعارات');
        displayAlert('تم حفظ إعدادات الإشعارات', 'success');
        redirect('settings.php');
    }
    
    // حفظ إعدادات الأمان
    if (isset($_POST['save_security'])) {
        $security_keys = [
            'session_lifetime', 'max_login_attempts', 
            'two_factor_auth', 'password_min_length'
        ];
        
        foreach ($security_keys as $key) {
            $value = sanitize($_POST[$key] ?? '');
            $sql = "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                    ON DUPLICATE KEY UPDATE setting_value = ?";
            prepared_query($conn, $sql, 'sss', [$key, $value, $value]);
        }
        
        logActivity($conn, $_SESSION['user_id'], 'تحديث إعدادات الأمان', 'تم تحديث إعدادات الأمان');
        displayAlert('تم حفظ إعدادات الأمان', 'success');
        redirect('settings.php');
    }
    
    // حفظ إعدادات الأعمال
    if (isset($_POST['save_business'])) {
        $business_keys = [
            'company_name', 'company_phone', 'company_email', 
            'company_address', 'tax_number', 'default_discount'
        ];
        
        foreach ($business_keys as $key) {
            $value = sanitize($_POST[$key] ?? '');
            $sql = "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                    ON DUPLICATE KEY UPDATE setting_value = ?";
            prepared_query($conn, $sql, 'sss', [$key, $value, $value]);
        }
        
        logActivity($conn, $_SESSION['user_id'], 'تحديث بيانات الشركة', 'تم تحديث بيانات الشركة');
        displayAlert('تم حفظ بيانات الشركة', 'success');
        redirect('settings.php');
    }
    
    // تغيير كلمة المرور
    if (isset($_POST['change_password'])) {
        $user_id = $_SESSION['user_id'];
        $old_password = $_POST['old_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $error = '';

        $stmt = prepared_query($conn, "SELECT * FROM users WHERE user_id = ?", 'i', [$user_id]);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        if (empty($old_password) || empty($new_password) || empty($confirm_password)) {
            $error = 'جميع الحقول مطلوبة';
        } elseif ($new_password !== $confirm_password) {
            $error = 'كلمة المرور الجديدة غير متطابقة مع التأكيد';
        } elseif (strlen($new_password) < intval($settings['password_min_length'] ?? 6)) {
            $error = 'كلمة المرور يجب أن تكون ' . ($settings['password_min_length'] ?? 6) . ' أحرف على الأقل';
        } else {
            if (password_verify($old_password, $user['password'])) {
                $new_hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $sql = "UPDATE users SET password = ? WHERE user_id = ?";
                $stmt = prepared_query($conn, $sql, 'si', [$new_hashed, $user_id]);
                if ($stmt) {
                    logActivity($conn, $user_id, 'تغيير كلمة المرور', 'تم تغيير كلمة المرور');
                    displayAlert('تم تغيير كلمة المرور بنجاح', 'success');
                    redirect('settings.php');
                } else {
                    $error = 'حدث خطأ أثناء التحديث';
                }
            } else {
                $error = 'كلمة المرور القديمة غير صحيحة';
            }
        }
        if ($error) {
            displayAlert($error, 'error');
        }
        redirect('settings.php');
    }
}

// جلب الإعدادات مرة أخرى بعد أي تحديث
$settings = [];
$result = mysqli_query($conn, "SELECT * FROM settings");
while ($row = mysqli_fetch_assoc($result)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$pageTitle = 'إعدادات النظام';
include '../Includes/header.php';
include '../Includes/sidebar.php';
?>

<style>
/* ===== تنسيقات الإعدادات ===== */
.settings-tabs {
    display: flex;
    gap: 5px;
    margin-bottom: 20px;
    flex-wrap: wrap;
    background: var(--bg-secondary, #f8fafc);
    padding: 10px;
    border-radius: 10px;
    border: 1px solid var(--border-color, #e5e7eb);
}
.settings-tabs .tab {
    padding: 10px 20px;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s;
    border: none;
    font-weight: 600;
    background: transparent;
    color: var(--text-secondary, #6b7280);
}
.settings-tabs .tab:hover {
    background: var(--bg-primary, #ffffff);
    color: var(--text-primary, #1f2937);
}
.settings-tabs .tab.active {
    background: var(--primary-color, #1e3a8a);
    color: white;
}

.settings-panel {
    display: none;
    animation: fadeIn 0.3s ease;
}
.settings-panel.active {
    display: block;
}

.setting-description {
    font-size: 12px;
    color: var(--text-secondary, #6b7280);
    margin-top: 4px;
}

.form-grid-3 {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

@media (max-width: 768px) {
    .settings-tabs {
        flex-direction: column;
    }
    .settings-tabs .tab {
        width: 100%;
        text-align: center;
    }
    .form-grid-3 {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="content">
    <button class="mobile-menu-btn" onclick="toggleSidebar()">☰ القائمة</button>

    <div class="content-header">
        <h1>⚙️ إعدادات النظام المتكاملة</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo getInitials($_SESSION['full_name']); ?></div>
            <div><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
        </div>
    </div>

    <?php echo getAlert(); ?>

    <!-- ===== أزرار التبويبات ===== -->
    <div class="settings-tabs">
        <button class="tab active" onclick="showTab('general')">🌐 عام</button>
        <button class="tab" onclick="showTab('notifications')">🔔 إشعارات</button>
        <button class="tab" onclick="showTab('security')">🔐 أمان</button>
        <button class="tab" onclick="showTab('business')">🏢 بيانات الشركة</button>
        <button class="tab" onclick="showTab('password')">🔑 كلمة المرور</button>
        <button class="tab" onclick="showTab('advanced')">⚡ متقدم</button>
    </div>

    <!-- ============================================================ -->
    <!-- 1. الإعدادات العامة -->
    <!-- ============================================================ -->
    <div id="tab-general" class="settings-panel active">
        <div class="card">
            <div class="card-header"><h2>🌐 الإعدادات العامة</h2></div>
            <div class="card-body">
                <form method="post">
                    <div class="form-grid-3">
                        <div class="form-group">
                            <label>اسم المعرض</label>
                            <input type="text" name="site_name" class="form-control" value="<?php echo $settings['site_name'] ?? 'معرض السيارات'; ?>">
                            <div class="setting-description">يظهر في عنوان الصفحة والشعار</div>
                        </div>
                        <div class="form-group">
                            <label>العملة</label>
                            <select name="currency" class="form-control">
                                <option value="SAR" <?php echo ($settings['currency'] ?? 'SAR') == 'SAR' ? 'selected' : ''; ?>>ريال سعودي (SAR)</option>
                                <option value="USD" <?php echo ($settings['currency'] ?? '') == 'USD' ? 'selected' : ''; ?>>دولار أمريكي (USD)</option>
                                <option value="AED" <?php echo ($settings['currency'] ?? '') == 'AED' ? 'selected' : ''; ?>>درهم إماراتي (AED)</option>
                            </select>
                            <div class="setting-description">تؤثر على عرض الأسعار</div>
                        </div>
                        <div class="form-group">
                            <label>السمة (الثيم)</label>
                            <select name="theme" class="form-control">
                                <option value="light" <?php echo ($settings['theme'] ?? 'light') == 'light' ? 'selected' : ''; ?>>فاتح</option>
                                <option value="dark" <?php echo ($settings['theme'] ?? '') == 'dark' ? 'selected' : ''; ?>>غامق</option>
                                <option value="auto" <?php echo ($settings['theme'] ?? '') == 'auto' ? 'selected' : ''; ?>>تلقائي</option>
                            </select>
                            <div class="setting-description">تغيير مظهر النظام</div>
                        </div>
                        <div class="form-group">
                            <label>اللغة</label>
                            <select name="language" class="form-control">
                                <option value="ar" <?php echo ($settings['language'] ?? 'ar') == 'ar' ? 'selected' : ''; ?>>العربية</option>
                                <option value="en" <?php echo ($settings['language'] ?? '') == 'en' ? 'selected' : ''; ?>>English</option>
                            </select>
                            <div class="setting-description">لغة واجهة المستخدم</div>
                        </div>
                        <div class="form-group">
                            <label>عدد العناصر في الصفحة</label>
                            <input type="number" name="items_per_page" class="form-control" value="<?php echo $settings['items_per_page'] ?? 20; ?>" min="5" max="100">
                            <div class="setting-description">للجداول وقوائم البيانات</div>
                        </div>
                        <div class="form-group">
                            <label>تنسيق التاريخ</label>
                            <select name="date_format" class="form-control">
                                <option value="Y-m-d" <?php echo ($settings['date_format'] ?? 'Y-m-d') == 'Y-m-d' ? 'selected' : ''; ?>>2025-03-08</option>
                                <option value="d/m/Y" <?php echo ($settings['date_format'] ?? '') == 'd/m/Y' ? 'selected' : ''; ?>>08/03/2025</option>
                                <option value="m/d/Y" <?php echo ($settings['date_format'] ?? '') == 'm/d/Y' ? 'selected' : ''; ?>>03/08/2025</option>
                            </select>
                            <div class="setting-description">طريقة عرض التواريخ</div>
                        </div>
                        <div class="form-group">
                            <label>المنطقة الزمنية</label>
                            <select name="timezone" class="form-control">
                                <option value="Asia/Riyadh" <?php echo ($settings['timezone'] ?? 'Asia/Riyadh') == 'Asia/Riyadh' ? 'selected' : ''; ?>>الرياض (UTC+3)</option>
                                <option value="Asia/Dubai" <?php echo ($settings['timezone'] ?? '') == 'Asia/Dubai' ? 'selected' : ''; ?>>دبي (UTC+4)</option>
                                <option value="Africa/Cairo" <?php echo ($settings['timezone'] ?? '') == 'Africa/Cairo' ? 'selected' : ''; ?>>القاهرة (UTC+2)</option>
                            </select>
                            <div class="setting-description">ضبط وقت النظام</div>
                        </div>
                        <div class="form-group">
                            <label>نسبة الضريبة الافتراضية (%)</label>
                            <input type="number" step="0.01" name="default_tax" class="form-control" value="<?php echo $settings['default_tax'] ?? 0; ?>" min="0" max="100">
                            <div class="setting-description">تستخدم تلقائياً في الفواتير</div>
                        </div>
                        <div class="form-group">
                            <label>طريقة الدفع الافتراضية</label>
                            <select name="default_payment_method" class="form-control">
                                <option value="نقدي" <?php echo ($settings['default_payment_method'] ?? 'نقدي') == 'نقدي' ? 'selected' : ''; ?>>نقدي</option>
                                <option value="شيك" <?php echo ($settings['default_payment_method'] ?? '') == 'شيك' ? 'selected' : ''; ?>>شيك</option>
                                <option value="تحويل بنكي" <?php echo ($settings['default_payment_method'] ?? '') == 'تحويل بنكي' ? 'selected' : ''; ?>>تحويل بنكي</option>
                                <option value="بطاقة" <?php echo ($settings['default_payment_method'] ?? '') == 'بطاقة' ? 'selected' : ''; ?>>بطاقة</option>
                            </select>
                            <div class="setting-description">تستخدم في الفواتير ونقاط البيع</div>
                        </div>
                        <div class="form-group">
                            <label>وضع الصيانة</label>
                            <select name="maintenance_mode" class="form-control">
                                <option value="0" <?php echo ($settings['maintenance_mode'] ?? '0') == '0' ? 'selected' : ''; ?>>🟢 تشغيل</option>
                                <option value="1" <?php echo ($settings['maintenance_mode'] ?? '') == '1' ? 'selected' : ''; ?>>🔴 صيانة</option>
                            </select>
                            <div class="setting-description">تعطيل الوصول للنظام مؤقتاً</div>
                        </div>
                    </div>
                    <div class="save-container">
                        <button type="submit" name="save_settings" class="save-btn">💾 حفظ الإعدادات العامة</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- 2. إعدادات الإشعارات -->
    <!-- ============================================================ -->
    <div id="tab-notifications" class="settings-panel">
        <div class="card">
            <div class="card-header"><h2>🔔 إعدادات الإشعارات</h2></div>
            <div class="card-body">
                <form method="post">
                    <div class="form-grid-3">
                        <div class="form-group">
                            <label>تفعيل الإشعارات البريدية</label>
                            <select name="email_notifications" class="form-control">
                                <option value="1" <?php echo ($settings['email_notifications'] ?? '1') == '1' ? 'selected' : ''; ?>>نعم</option>
                                <option value="0" <?php echo ($settings['email_notifications'] ?? '') == '0' ? 'selected' : ''; ?>>لا</option>
                            </select>
                            <div class="setting-description">إرسال إشعارات عبر البريد الإلكتروني</div>
                        </div>
                        <div class="form-group">
                            <label>تفعيل إشعارات النظام</label>
                            <select name="system_notifications" class="form-control">
                                <option value="1" <?php echo ($settings['system_notifications'] ?? '1') == '1' ? 'selected' : ''; ?>>نعم</option>
                                <option value="0" <?php echo ($settings['system_notifications'] ?? '') == '0' ? 'selected' : ''; ?>>لا</option>
                            </select>
                            <div class="setting-description">عرض الإشعارات داخل النظام</div>
                        </div>
                        <div class="form-group">
                            <label>البريد الإلكتروني للإشعارات</label>
                            <input type="email" name="notification_email" class="form-control" value="<?php echo $settings['notification_email'] ?? ''; ?>">
                            <div class="setting-description">البريد المستلم للإشعارات</div>
                        </div>
                        <div class="form-group">
                            <label>رمز بوت تيليجرام (Bot Token)</label>
                            <input type="text" name="telegram_bot_token" class="form-control" value="<?php echo $settings['telegram_bot_token'] ?? ''; ?>" placeholder="123456:ABC-DEF1234ghIkl">
                            <div class="setting-description">للإشعارات عبر تيليجرام</div>
                        </div>
                        <div class="form-group">
                            <label>معرف تيليجرام (Chat ID)</label>
                            <input type="text" name="telegram_chat_id" class="form-control" value="<?php echo $settings['telegram_chat_id'] ?? ''; ?>" placeholder="123456789">
                            <div class="setting-description">معرف المستلم للإشعارات</div>
                        </div>
                    </div>
                    <div class="save-container">
                        <button type="submit" name="save_notifications" class="save-btn">💾 حفظ إعدادات الإشعارات</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- 3. إعدادات الأمان -->
    <!-- ============================================================ -->
    <div id="tab-security" class="settings-panel">
        <div class="card">
            <div class="card-header"><h2>🔐 إعدادات الأمان</h2></div>
            <div class="card-body">
                <form method="post">
                    <div class="form-grid-3">
                        <div class="form-group">
                            <label>مدة الجلسة (بالدقائق)</label>
                            <input type="number" name="session_lifetime" class="form-control" value="<?php echo $settings['session_lifetime'] ?? 30; ?>" min="5" max="480">
                            <div class="setting-description">تسجيل الخروج تلقائياً بعد انتهاء المدة</div>
                        </div>
                        <div class="form-group">
                            <label>عدد محاولات تسجيل الدخول</label>
                            <input type="number" name="max_login_attempts" class="form-control" value="<?php echo $settings['max_login_attempts'] ?? 5; ?>" min="1" max="20">
                            <div class="setting-description">قفل الحساب بعد تجاوز المحاولات</div>
                        </div>
                        <div class="form-group">
                            <label>المصادقة الثنائية (2FA)</label>
                            <select name="two_factor_auth" class="form-control">
                                <option value="1" <?php echo ($settings['two_factor_auth'] ?? '0') == '1' ? 'selected' : ''; ?>>مفعلة</option>
                                <option value="0" <?php echo ($settings['two_factor_auth'] ?? '0') == '0' ? 'selected' : ''; ?>>معطلة</option>
                            </select>
                            <div class="setting-description">طلب رمز تحقق عند تسجيل الدخول</div>
                        </div>
                        <div class="form-group">
                            <label>الحد الأدنى لطول كلمة المرور</label>
                            <input type="number" name="password_min_length" class="form-control" value="<?php echo $settings['password_min_length'] ?? 6; ?>" min="4" max="20">
                            <div class="setting-description">عدد الأحرف الأدنى لكلمة المرور</div>
                        </div>
                    </div>
                    <div class="save-container">
                        <button type="submit" name="save_security" class="save-btn">💾 حفظ إعدادات الأمان</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- 4. بيانات الشركة -->
    <!-- ============================================================ -->
    <div id="tab-business" class="settings-panel">
        <div class="card">
            <div class="card-header"><h2>🏢 بيانات الشركة</h2></div>
            <div class="card-body">
                <form method="post">
                    <div class="form-grid-3">
                        <div class="form-group">
                            <label>اسم الشركة</label>
                            <input type="text" name="company_name" class="form-control" value="<?php echo $settings['company_name'] ?? ''; ?>">
                            <div class="setting-description">يظهر في الفواتير والتقارير</div>
                        </div>
                        <div class="form-group">
                            <label>رقم الهاتف</label>
                            <input type="text" name="company_phone" class="form-control" value="<?php echo $settings['company_phone'] ?? ''; ?>">
                            <div class="setting-description">رقم التواصل</div>
                        </div>
                        <div class="form-group">
                            <label>البريد الإلكتروني</label>
                            <input type="email" name="company_email" class="form-control" value="<?php echo $settings['company_email'] ?? ''; ?>">
                            <div class="setting-description">البريد الرسمي للشركة</div>
                        </div>
                        <div class="form-group full-width">
                            <label>العنوان</label>
                            <input type="text" name="company_address" class="form-control" value="<?php echo $settings['company_address'] ?? ''; ?>">
                            <div class="setting-description">عنوان المعرض</div>
                        </div>
                        <div class="form-group">
                            <label>رقم السجل الضريبي</label>
                            <input type="text" name="tax_number" class="form-control" value="<?php echo $settings['tax_number'] ?? ''; ?>">
                            <div class="setting-description">رقم التسجيل الضريبي</div>
                        </div>
                        <div class="form-group">
                            <label>نسبة الخصم الافتراضية (%)</label>
                            <input type="number" step="0.01" name="default_discount" class="form-control" value="<?php echo $settings['default_discount'] ?? 0; ?>" min="0" max="100">
                            <div class="setting-description">تستخدم في الفواتير تلقائياً</div>
                        </div>
                    </div>
                    <div class="save-container">
                        <button type="submit" name="save_business" class="save-btn">💾 حفظ بيانات الشركة</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- 5. تغيير كلمة المرور -->
    <!-- ============================================================ -->
    <div id="tab-password" class="settings-panel">
        <div class="card">
            <div class="card-header"><h2>🔑 تغيير كلمة المرور</h2></div>
            <div class="card-body">
                <form method="post">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>كلمة المرور القديمة</label>
                            <input type="password" name="old_password" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>كلمة المرور الجديدة</label>
                            <input type="password" name="new_password" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>تأكيد كلمة المرور</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                    </div>
                    <div class="save-container">
                        <button type="submit" name="change_password" class="save-btn">🔐 تحديث كلمة المرور</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- 6. إعدادات متقدمة -->
    <!-- ============================================================ -->
    <div id="tab-advanced" class="settings-panel">
        <div class="card">
            <div class="card-header"><h2>⚡ إعدادات متقدمة</h2></div>
            <div class="card-body">
                <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap:20px;">
                    <div style="background:#f8fafc; padding:20px; border-radius:10px; border:1px solid #e5e7eb;">
                        <h4>🧹 تنظيف النظام</h4>
                        <p style="font-size:13px; color:#6b7280;">حذف الملفات المؤقتة والكاش</p>
                        <a href="system.php?action=clear_cache" class="btn btn-secondary btn-sm" onclick="return confirm('تنظيف الكاش؟')">تنظيف</a>
                    </div>
                    <div style="background:#f8fafc; padding:20px; border-radius:10px; border:1px solid #e5e7eb;">
                        <h4>📥 نسخ احتياطي</h4>
                        <p style="font-size:13px; color:#6b7280;">إنشاء نسخة احتياطية من قاعدة البيانات</p>
                        <a href="system.php?action=backup" class="btn btn-primary btn-sm">إنشاء نسخة</a>
                    </div>
                    <div style="background:#f8fafc; padding:20px; border-radius:10px; border:1px solid #e5e7eb;">
                        <h4>📋 سجلات النظام</h4>
                        <p style="font-size:13px; color:#6b7280;">عرض سجلات النشاطات</p>
                        <a href="logs.php" class="btn btn-info btn-sm">عرض</a>
                    </div>
                    <div style="background:#f8fafc; padding:20px; border-radius:10px; border:1px solid #e5e7eb;">
                        <h4>📊 إحصائيات النظام</h4>
                        <p style="font-size:13px; color:#6b7280;">عرض إحصائيات النظام</p>
                        <a href="charts.php" class="btn btn-warning btn-sm">عرض</a>
                    </div>
                </div>
                <div style="margin-top:20px; padding:15px; background:#fef2f2; border-radius:10px; border:1px solid #fecaca;">
                    <p style="color:#dc2626; font-weight:bold;">⚠️ منطقة الخطر</p>
                    <p style="font-size:13px; color:#6b7280;">إعادة تعيين النظام إلى الإعدادات الافتراضية. هذا الإجراء لا يمكن التراجع عنه.</p>
                    <button class="btn btn-danger btn-sm" onclick="if(confirm('هل أنت متأكد؟')){ window.location.href='system.php?action=reset_system&confirm=yes'; }">إعادة تعيين</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// ===== تبديل التبويبات =====
function showTab(tabName) {
    // إخفاء جميع اللوحات
    document.querySelectorAll('.settings-panel').forEach(panel => {
        panel.classList.remove('active');
    });
    // إظهار اللوحة المطلوبة
    document.getElementById('tab-' + tabName).classList.add('active');
    
    // تحديث الأزرار النشطة
    document.querySelectorAll('.settings-tabs .tab').forEach(tab => {
        tab.classList.remove('active');
    });
    // تفعيل الزر المناسب
    document.querySelector(`.settings-tabs .tab[onclick="showTab('${tabName}')"]`).classList.add('active');
}
</script>

<?php include '../Includes/footer.php'; ?>