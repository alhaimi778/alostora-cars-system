<?php
// sidebar.php - القائمة الجانبية
$current_page = basename($_SERVER['PHP_SELF']);
$user_role = $_SESSION['role'] ?? 'موظف';
$site_name = get_site_name();
?>
<link rel="stylesheet" href="../pages/style.css">

<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h2>🚗 <?php echo $site_name; ?></h2>
        <p>نظام الإدارة المتكامل</p>
    </div>
    
    <ul class="sidebar-menu">
        <!-- الرئيسية - للجميع -->
        <li><a href="home.php" <?php echo $current_page == 'home.php' ? 'class="active"' : ''; ?>>🏡 الرئيسية</a></li>
        
        <!-- إدارة السيارات - للجميع -->
        <li>
            <button class="toggle-btn <?php echo in_array($current_page, ['cars.php', 'car_data.php', 'car_tech.php']) ? 'active' : ''; ?>">
                🚗 إدارة السيارات
                <span class="arrow">▶</span>
            </button>
            <ul class="submenu <?php echo in_array($current_page, ['cars.php', 'car_data.php', 'car_tech.php']) ? 'active' : ''; ?>">
                <li><a href="cars.php" <?php echo $current_page == 'cars.php' ? 'class="active"' : ''; ?>>مخزون السيارات</a></li>
                <li><a href="car_tech.php" <?php echo $current_page == 'car_tech.php' ? 'class="active"' : ''; ?>>تقنيات السيارات</a></li>
            </ul>
        </li>
        
        <!-- المبيعات - للجميع -->
        <li>
            <button class="toggle-btn <?php echo in_array($current_page, ['sales.php', 'invoices.php', 'reservations.php']) ? 'active' : ''; ?>">
                💰 المبيعات
                <span class="arrow">▶</span>
            </button>
            <ul class="submenu <?php echo in_array($current_page, ['sales.php', 'invoices.php', 'reservations.php']) ? 'active' : ''; ?>">
                <li><a href="sales.php" <?php echo $current_page == 'sales.php' ? 'class="active"' : ''; ?>>مبيعات السيارات</a></li>
                <li><a href="invoices.php" <?php echo $current_page == 'invoices.php' ? 'class="active"' : ''; ?>>الفواتير</a></li>
                <li><a href="reservations.php" <?php echo $current_page == 'reservations.php' ? 'class="active"' : ''; ?>>الحجوزات</a></li>
                <li><a href="pos.php" <?php echo $current_page == 'pos.php' ? 'class="active"' : ''; ?>>🛒نقاط البيع </a></li>
            </ul>
        </li>
        
        <!-- الإكسسوارات - للجميع -->
        <li><a href="accessories.php" <?php echo $current_page == 'accessories.php' ? 'class="active"' : ''; ?>>🛠 الإكسسوارات</a></li>
        
        <!-- المحاسبة - للجميع -->
        <li><a href="accounting.php" <?php echo $current_page == 'accounting.php' ? 'class="active"' : ''; ?>>💸 المحاسبة</a></li>
        <li><a href="charts.php" <?php echo $current_page == 'charts.php' ? 'class="active"' : ''; ?>>📊 تقارير بيانية</a></li>

        <?php if($user_role == 'مدير'): ?>
        <li><a href="send_notification.php" <?php echo $current_page == 'send_notification.php' ? 'class="active"' : ''; ?>>✉ إرسال إشعار </a></li>
        <?php endif; ?>
        
        <!-- قسم الإدارة - يظهر فقط للمدير -->
        <?php if ($user_role == 'مدير'): ?>
        <li>
            <button class="toggle-btn <?php echo in_array($current_page, ['employees.php', 'attendance.php']) ? 'active' : ''; ?>">
                👥 الموارد البشرية
                <span class="arrow">▶</span>
            </button>
            <ul class="submenu <?php echo in_array($current_page, ['employees.php', 'attendance.php']) ? 'active' : ''; ?>">
                <li><a href="employees.php" <?php echo $current_page == 'employees.php' ? 'class="active"' : ''; ?>>شؤون الموظفين</a></li>
                <li><a href="attendance.php" <?php echo $current_page == 'attendance.php' ? 'class="active"' : ''; ?>>الحضور والانصراف</a></li>
            </ul>
        </li>
        
        <li>
            <button class="toggle-btn <?php echo in_array($current_page, ['users.php', 'system.php', 'reports.php', 'settings.php']) ? 'active' : ''; ?>">
                ⚙️ الإدارة
                <span class="arrow">▶</span>
            </button>
            <ul class="submenu <?php echo in_array($current_page, ['users.php', 'system.php', 'reports.php', 'settings.php']) ? 'active' : ''; ?>">
                <li><a href="users.php" <?php echo $current_page == 'users.php' ? 'class="active"' : ''; ?>>المستخدمين</a></li>
                <li><a href="system.php" <?php echo $current_page == 'system.php' ? 'class="active"' : ''; ?>>إدارة النظام</a></li>
                <li><a href="reports.php" <?php echo $current_page == 'reports.php' ? 'class="active"' : ''; ?>>التقارير</a></li>
                <li><a href="settings.php" <?php echo $current_page == 'settings.php' ? 'class="active"' : ''; ?>>الإعدادات</a></li>
            </ul>
        </li>
        <?php endif; ?>

        <!-- زر تسجيل الخروج -->
        <li style="margin-top:20px; border-top:1px solid rgba(255,255,255,0.2); padding-top:10px;">
            <a href="logout.php" style="color:#ffb142;">
                <i>🚪</i>تسجيل الخروج
            </a>
        </li>
    </ul>
</div>
<style>
/* إخفاء القائمة في الموبايل */
@media (max-width: 768px) {
    .sidebar { position: fixed; left: -250px; top: 0; height: 100%; width: 250px; z-index: 1000; transition: 0.3s; }
    .sidebar.active { left: 0; } /* تظهر عند إضافة كلاس active */
    .content { margin-left: 0 !important; width: 100%; }
    .menu-toggle { display: block !important; }
}
.menu-toggle { display: none; background: none; border: none; font-size: 24px; cursor: pointer; margin-right: 15px; }
</style>

<script>
function toggleSidebar() {
    document.querySelector('.sidebar').classList.toggle('active');
}
</script>
<!-- كود JavaScript مدمج ومباشر لتفعيل الفتح والإغلاق -->
<script>
document.addEventListener("DOMContentLoaded", function () {
    const toggleButtons = document.querySelectorAll('.toggle-btn');
    
    toggleButtons.forEach(button => {
        button.addEventListener('click', function (e) {
            e.preventDefault();
            
            // 1. تفعيل/إلغاء تفعيل الزر نفسه (لتدوير السهم)
            this.classList.toggle('active');
            
            // 2. إظهار/إخفاء القائمة الفرعية المرافقة له مباشرة
            const submenu = this.nextElementSibling;
            if (submenu && submenu.classList.contains('submenu')) {
                submenu.classList.toggle('active');
            }
        });
    });
});
</script>