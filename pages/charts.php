<?php
// pages/charts.php - لوحة التحكم البيانية المتطورة (مستخدمة جميع جداول النظام)
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

if (!isLoggedIn()) {
    redirect('../index.php');
}

// ===== فلترة السنة والشهر =====
$year_filter = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$month_filter = isset($_GET['month']) ? intval($_GET['month']) : date('m');
$available_years = range(date('Y') - 3, date('Y'));

// ============================================================
// 1. بيانات السيارات (cars)
// ============================================================

// 1.1 حالة السيارات
$car_status = [];
$status_result = mysqli_query($conn, "SELECT status, COUNT(*) as count FROM cars GROUP BY status");
while ($row = mysqli_fetch_assoc($status_result)) {
    $car_status[$row['status']] = $row['count'];
}
$status_labels = ['متوفرة', 'محجوزة', 'مباعة'];
$status_data = [
    $car_status['Available'] ?? 0,
    $car_status['Reserved'] ?? 0,
    $car_status['Sold'] ?? 0
];

// 1.2 السيارات حسب الماركة
$brand_data = [];
$brand_result = mysqli_query($conn, "SELECT brand, COUNT(*) as count FROM cars GROUP BY brand ORDER BY count DESC LIMIT 6");
while ($row = mysqli_fetch_assoc($brand_result)) {
    $brand_data[$row['brand']] = $row['count'];
}

// ============================================================
// 2. بيانات المبيعات والفواتير (invoices + invoice_items)
// ============================================================

// 2.1 المبيعات الشهرية
$monthly_sales = [];
for ($i = 0; $i < 12; $i++) {
    $month_num = $i + 1;
    $result = mysqli_query($conn, "SELECT SUM(total_amount) as total FROM invoices 
                                   WHERE YEAR(invoice_date) = $year_filter 
                                   AND MONTH(invoice_date) = $month_num 
                                   AND status='مدفوعة'");
    $row = mysqli_fetch_assoc($result);
    $monthly_sales[] = $row['total'] ?? 0;
}

// 2.2 حالة الفواتير
$invoice_status = [];
$inv_result = mysqli_query($conn, "SELECT status, COUNT(*) as count FROM invoices GROUP BY status");
while ($row = mysqli_fetch_assoc($inv_result)) {
    $invoice_status[$row['status']] = $row['count'];
}

// 2.3 إجمالي الإيرادات والتكاليف
$total_revenue = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_amount) as total FROM invoices WHERE status='مدفوعة'"))['total'] ?? 0;
$total_cost = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(purchase_price) as total FROM cars WHERE status='Sold'"))['total'] ?? 0;

// ============================================================
// 3. بيانات الحجوزات (reservations)
// ============================================================

$reservations_monthly = [];
for ($i = 0; $i < 12; $i++) {
    $month_num = $i + 1;
    $res = mysqli_query($conn, "SELECT COUNT(*) as count FROM reservations 
                                WHERE YEAR(res_date) = $year_filter 
                                AND MONTH(res_date) = $month_num");
    $row = mysqli_fetch_assoc($res);
    $reservations_monthly[] = $row['count'] ?? 0;
}

// حالة الحجوزات
$res_status = [];
$res_status_result = mysqli_query($conn, "SELECT status, COUNT(*) as count FROM reservations GROUP BY status");
while ($row = mysqli_fetch_assoc($res_status_result)) {
    $res_status[$row['status']] = $row['count'];
}

// ============================================================
// 4. بيانات الموظفين والحضور (employees + attendance)
// ============================================================

// 4.1 الموظفين حسب الوظيفة
$emp_position = [];
$pos_result = mysqli_query($conn, "SELECT position, COUNT(*) as count FROM employees WHERE status='نشط' GROUP BY position");
while ($row = mysqli_fetch_assoc($pos_result)) {
    $emp_position[$row['position']] = $row['count'];
}

// 4.2 إحصائيات الحضور للشهر الحالي
$attendance_stats = mysqli_fetch_assoc(mysqli_query($conn, "SELECT 
    COUNT(CASE WHEN status='حاضر' THEN 1 END) as present,
    COUNT(CASE WHEN status='متأخر' THEN 1 END) as late,
    COUNT(CASE WHEN status='غائب' THEN 1 END) as absent,
    COUNT(CASE WHEN status='إجازة' THEN 1 END) as vacation
    FROM attendance WHERE MONTH(att_date) = $month_filter AND YEAR(att_date) = $year_filter"));

// ============================================================
// 5. بيانات العملاء (customers)
// ============================================================

$customers_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM customers WHERE status='active'"))['total'] ?? 0;
$customers_monthly = [];
for ($i = 0; $i < 6; $i++) {
    $month_num = $i + 1;
    $res = mysqli_query($conn, "SELECT COUNT(*) as count FROM customers 
                                WHERE MONTH(created_at) = $month_num 
                                AND YEAR(created_at) = $year_filter");
    $row = mysqli_fetch_assoc($res);
    $customers_monthly[] = $row['count'] ?? 0;
}

// ============================================================
// 6. بيانات الموردين (suppliers)
// ============================================================

$suppliers_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM suppliers WHERE status='active'"))['total'] ?? 0;

// ============================================================
// 7. بيانات المحاسبة (accounting_transactions)
// ============================================================

$has_accounting = false;
$check_table = mysqli_query($conn, "SHOW TABLES LIKE 'accounting_transactions'");
if (mysqli_num_rows($check_table) > 0) {
    $has_accounting = true;
    $accounting_income = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM accounting_transactions WHERE trans_type IN ('توريد', 'إيراد') AND status='معتمد'"))['total'] ?? 0;
    $accounting_expense = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM accounting_transactions WHERE trans_type IN ('مصروف', 'صرفيات') AND status='معتمد'"))['total'] ?? 0;
    $accounting_status = [];
    $acc_status_result = mysqli_query($conn, "SELECT status, COUNT(*) as count FROM accounting_transactions GROUP BY status");
    while ($row = mysqli_fetch_assoc($acc_status_result)) {
        $accounting_status[$row['status']] = $row['count'];
    }
}

// ============================================================
// 8. بيانات الإكسسوارات (accessories)
// ============================================================

$accessories_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM accessories"))['total'] ?? 0;
$accessories_categories = [];
$cat_result = mysqli_query($conn, "SELECT category, COUNT(*) as count FROM accessories GROUP BY category");
while ($row = mysqli_fetch_assoc($cat_result)) {
    $accessories_categories[$row['category']] = $row['count'];
}

// ============================================================
// 9. بيانات التقنيات (technologies + car_technologies)
// ============================================================

$tech_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM technologies"))['total'] ?? 0;
$tech_usage = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT car_id) as cars_with_tech FROM car_technologies"))['cars_with_tech'] ?? 0;

// ============================================================
// 10. نشاطات النظام (activity_logs)
// ============================================================

$activity_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM activity_logs WHERE DATE(created_at) = CURDATE()"))['total'] ?? 0;
$top_actions = [];
$action_result = mysqli_query($conn, "SELECT action, COUNT(*) as count FROM activity_logs GROUP BY action ORDER BY count DESC LIMIT 5");
while ($row = mysqli_fetch_assoc($action_result)) {
    $top_actions[$row['action']] = $row['count'];
}

// ============================================================
// 11. إحصائيات إضافية
// ============================================================

$total_cars = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM cars"))['total'] ?? 0;
$total_invoices = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM invoices WHERE status='مدفوعة'"))['total'] ?? 0;
$total_employees = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM employees WHERE status='نشط'"))['total'] ?? 0;
$total_reservations = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM reservations"))['total'] ?? 0;

$pageTitle = 'لوحة التقارير البيانية';
include '../Includes/header.php';
include '../Includes/sidebar.php';
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
.chart-container {
    position: relative;
    height: 260px;
    width: 100%;
}
.stats-mini {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
    gap: 12px;
    margin-bottom: 20px;
}
.stat-mini-card {
    background: var(--bg-secondary, #f8fafc);
    padding: 12px 15px;
    border-radius: 10px;
    text-align: center;
    border: 1px solid var(--border-color, #e5e7eb);
}
.stat-mini-card .number {
    font-size: 22px;
    font-weight: bold;
    color: var(--primary-color, #1e3a8a);
}
.stat-mini-card .label {
    font-size: 12px;
    color: var(--text-secondary, #6b7280);
}
.stat-mini-card .icon { font-size: 20px; }
</style>

<div class="content">
    <button class="mobile-menu-btn" onclick="toggleSidebar()">☰ القائمة</button>

    <div class="content-header">
        <h1>📊 لوحة التقارير البيانية المتكاملة</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo getInitials($_SESSION['full_name']); ?></div>
            <div><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
        </div>
    </div>

    <?php echo getAlert(); ?>

    <!-- ===== إحصائيات سريعة ===== -->
    <div class="stats-mini">
        <div class="stat-mini-card"><div class="icon">🚗</div><div class="number"><?php echo $total_cars; ?></div><div class="label">السيارات</div></div>
        <div class="stat-mini-card"><div class="icon">🧾</div><div class="number"><?php echo $total_invoices; ?></div><div class="label">فواتير مدفوعة</div></div>
        <div class="stat-mini-card"><div class="icon">👥</div><div class="number"><?php echo $total_employees; ?></div><div class="label">موظفين نشطين</div></div>
        <div class="stat-mini-card"><div class="icon">📅</div><div class="number"><?php echo $total_reservations; ?></div><div class="label">حجوزات</div></div>
        <div class="stat-mini-card"><div class="icon">💰</div><div class="number"><?php echo formatCurrency($total_revenue); ?></div><div class="label">الإيرادات</div></div>
        <div class="stat-mini-card"><div class="icon">🛠️</div><div class="number"><?php echo $accessories_count; ?></div><div class="label">إكسسوارات</div></div>
        <div class="stat-mini-card"><div class="icon">🔧</div><div class="number"><?php echo $tech_count; ?></div><div class="label">تقنيات</div></div>
        <div class="stat-mini-card"><div class="icon">📋</div><div class="number"><?php echo $activity_count; ?></div><div class="label">نشاطات اليوم</div></div>
    </div>

    <!-- ===== فلترة السنة والشهر ===== -->
    <div class="card" style="margin-bottom:20px;">
        <div class="card-body">
            <form method="get" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                <label style="font-weight:600;">السنة:</label>
                <select name="year" class="form-control" style="width:auto;" onchange="this.form.submit()">
                    <?php foreach ($available_years as $y): ?>
                        <option value="<?php echo $y; ?>" <?php echo $y == $year_filter ? 'selected' : ''; ?>><?php echo $y; ?></option>
                    <?php endforeach; ?>
                </select>
                <label style="font-weight:600;">الشهر:</label>
                <select name="month" class="form-control" style="width:auto;" onchange="this.form.submit()">
                    <?php for ($m=1; $m<=12; $m++): ?>
                        <option value="<?php echo $m; ?>" <?php echo $m == $month_filter ? 'selected' : ''; ?>><?php echo getMonthName($m); ?></option>
                    <?php endfor; ?>
                </select>
                <a href="charts.php" class="btn btn-secondary btn-sm">إعادة تعيين</a>
                <span style="color:#6b7280; font-size:13px;">عرض البيانات لـ <?php echo getMonthName($month_filter) . ' ' . $year_filter; ?></span>
            </form>
        </div>
    </div>

    <!-- ===== الرسوم البيانية ===== -->
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(420px, 1fr)); gap:20px;">

        <!-- 1. حالة السيارات (Doughnut) -->
        <div class="card">
            <div class="card-header"><h2>🚦 حالة السيارات</h2></div>
            <div class="card-body">
                <div class="chart-container"><canvas id="carStatusChart"></canvas></div>
            </div>
        </div>

        <!-- 2. السيارات حسب الماركة (Bar) -->
        <div class="card">
            <div class="card-header"><h2>🏷️ السيارات حسب الماركة</h2></div>
            <div class="card-body">
                <div class="chart-container"><canvas id="carBrandChart"></canvas></div>
            </div>
        </div>

        <!-- 3. المبيعات الشهرية (Line) -->
        <div class="card">
            <div class="card-header"><h2>📈 المبيعات الشهرية</h2><span style="font-size:12px;color:#6b7280;"><?php echo $year_filter; ?></span></div>
            <div class="card-body">
                <div class="chart-container"><canvas id="monthlySalesChart"></canvas></div>
            </div>
        </div>

        <!-- 4. حالة الفواتير (Doughnut) -->
        <div class="card">
            <div class="card-header"><h2>🧾 حالة الفواتير</h2></div>
            <div class="card-body">
                <div class="chart-container"><canvas id="invoiceStatusChart"></canvas></div>
            </div>
        </div>

        <!-- 5. الحجوزات الشهرية (Line) -->
        <div class="card">
            <div class="card-header"><h2>📅 الحجوزات الشهرية</h2><span style="font-size:12px;color:#6b7280;"><?php echo $year_filter; ?></span></div>
            <div class="card-body">
                <div class="chart-container"><canvas id="reservationsChart"></canvas></div>
            </div>
        </div>

        <!-- 6. حالة الحجوزات (Doughnut) -->
        <div class="card">
            <div class="card-header"><h2>📌 حالة الحجوزات</h2></div>
            <div class="card-body">
                <div class="chart-container"><canvas id="reservationStatusChart"></canvas></div>
            </div>
        </div>

        <!-- 7. الموظفين حسب الوظيفة (Bar) -->
        <div class="card">
            <div class="card-header"><h2>👥 الموظفين حسب الوظيفة</h2></div>
            <div class="card-body">
                <div class="chart-container"><canvas id="employeePositionChart"></canvas></div>
            </div>
        </div>

        <!-- 8. إحصائيات الحضور (Doughnut) -->
        <div class="card">
            <div class="card-header"><h2>⏱️ الحضور والانصراف</h2><span style="font-size:12px;color:#6b7280;"><?php echo getMonthName($month_filter) . ' ' . $year_filter; ?></span></div>
            <div class="card-body">
                <div class="chart-container"><canvas id="attendanceChart"></canvas></div>
            </div>
        </div>

        <!-- 9. الإيرادات vs التكاليف (Bar) -->
        <div class="card">
            <div class="card-header"><h2>💰 الإيرادات مقابل التكاليف</h2></div>
            <div class="card-body">
                <div class="chart-container"><canvas id="revenueCostChart"></canvas></div>
            </div>
        </div>

        <!-- 10. العملاء الجدد (Line) -->
        <div class="card">
            <div class="card-header"><h2>👤 العملاء الجدد</h2><span style="font-size:12px;color:#6b7280;">آخر 6 أشهر</span></div>
            <div class="card-body">
                <div class="chart-container"><canvas id="customersChart"></canvas></div>
            </div>
        </div>

        <!-- 11. تصنيفات الإكسسوارات (Doughnut) -->
        <div class="card">
            <div class="card-header"><h2>🛠️ تصنيفات الإكسسوارات</h2></div>
            <div class="card-body">
                <div class="chart-container"><canvas id="accessoriesCategoryChart"></canvas></div>
            </div>
        </div>

        <!-- 12. المحاسبة (إن وجدت) -->
        <?php if ($has_accounting): ?>
        <div class="card">
            <div class="card-header"><h2>📊 التوريدات vs المصروفات</h2></div>
            <div class="card-body">
                <div class="chart-container"><canvas id="accountingChart"></canvas></div>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h2>📋 حالة المعاملات المحاسبية</h2></div>
            <div class="card-body">
                <div class="chart-container"><canvas id="accountingStatusChart"></canvas></div>
            </div>
        </div>
        <?php endif; ?>

        <!-- 13. أنشطة النظام (Bar) -->
        <div class="card">
            <div class="card-header"><h2>📋 أكثر الأنشطة تنفيذاً</h2></div>
            <div class="card-body">
                <div class="chart-container"><canvas id="activityChart"></canvas></div>
            </div>
        </div>

    </div>
</div>

<script>
// ============================================================
// إعداد البيانات من PHP
// ============================================================
const carStatusLabels = <?php echo json_encode($status_labels); ?>;
const carStatusData = <?php echo json_encode($status_data); ?>;
const carBrandLabels = <?php echo json_encode(array_keys($brand_data)); ?>;
const carBrandData = <?php echo json_encode(array_values($brand_data)); ?>;
const monthlyLabels = <?php echo json_encode(array_map(function($i) { return getMonthName($i+1); }, range(0,11))); ?>;
const monthlyData = <?php echo json_encode($monthly_sales); ?>;
const invoiceStatusLabels = <?php echo json_encode(array_keys($invoice_status)); ?>;
const invoiceStatusData = <?php echo json_encode(array_values($invoice_status)); ?>;
const reservationsData = <?php echo json_encode($reservations_monthly); ?>;
const resStatusLabels = <?php echo json_encode(array_keys($res_status)); ?>;
const resStatusData = <?php echo json_encode(array_values($res_status)); ?>;
const empPositionLabels = <?php echo json_encode(array_keys($emp_position)); ?>;
const empPositionData = <?php echo json_encode(array_values($emp_position)); ?>;
const attendanceData = {
    present: <?php echo $attendance_stats['present'] ?? 0; ?>,
    late: <?php echo $attendance_stats['late'] ?? 0; ?>,
    absent: <?php echo $attendance_stats['absent'] ?? 0; ?>,
    vacation: <?php echo $attendance_stats['vacation'] ?? 0; ?>
};
const revenueCostData = [<?php echo $total_revenue; ?>, <?php echo $total_cost; ?>];
const customersData = <?php echo json_encode($customers_monthly); ?>;
const accessoriesCatLabels = <?php echo json_encode(array_keys($accessories_categories)); ?>;
const accessoriesCatData = <?php echo json_encode(array_values($accessories_categories)); ?>;
const activityLabels = <?php echo json_encode(array_keys($top_actions)); ?>;
const activityData = <?php echo json_encode(array_values($top_actions)); ?>;

<?php if ($has_accounting): ?>
const accountingData = [<?php echo $accounting_income; ?>, <?php echo $accounting_expense; ?>];
const accountingStatusLabels = <?php echo json_encode(array_keys($accounting_status)); ?>;
const accountingStatusData = <?php echo json_encode(array_values($accounting_status)); ?>;
<?php endif; ?>

// ============================================================
// 1. حالة السيارات (Doughnut)
// ============================================================
new Chart(document.getElementById('carStatusChart'), {
    type: 'doughnut',
    data: { labels: carStatusLabels, datasets: [{ data: carStatusData, backgroundColor: ['#4cd137', '#f1c40f', '#e84118'], borderWidth: 0 }] },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
});

// ============================================================
// 2. السيارات حسب الماركة (Bar)
// ============================================================
new Chart(document.getElementById('carBrandChart'), {
    type: 'bar',
    data: { labels: carBrandLabels, datasets: [{ label: 'عدد السيارات', data: carBrandData, backgroundColor: ['#1e3a8a','#3b82f6','#60a5fa','#93c5fd','#bfdbfe','#dbeafe'], borderRadius: 4 }] },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
});

// ============================================================
// 3. المبيعات الشهرية (Line)
// ============================================================
new Chart(document.getElementById('monthlySalesChart'), {
    type: 'line',
    data: { labels: monthlyLabels, datasets: [{ label: 'المبيعات (ريال)', data: monthlyData, borderColor: '#3b82f6', backgroundColor: 'rgba(59,130,246,0.1)', tension: 0.3, fill: true }] },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
});

// ============================================================
// 4. حالة الفواتير (Doughnut)
// ============================================================
new Chart(document.getElementById('invoiceStatusChart'), {
    type: 'doughnut',
    data: { labels: invoiceStatusLabels, datasets: [{ data: invoiceStatusData, backgroundColor: ['#4cd137','#f1c40f','#e84118','#6b7280'], borderWidth: 0 }] },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
});

// ============================================================
// 5. الحجوزات الشهرية (Line)
// ============================================================
new Chart(document.getElementById('reservationsChart'), {
    type: 'line',
    data: { labels: monthlyLabels, datasets: [{ label: 'عدد الحجوزات', data: reservationsData, borderColor: '#f59e0b', backgroundColor: 'rgba(245,158,11,0.1)', tension: 0.3, fill: true }] },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
});

// ============================================================
// 6. حالة الحجوزات (Doughnut)
// ============================================================
new Chart(document.getElementById('reservationStatusChart'), {
    type: 'doughnut',
    data: { labels: resStatusLabels, datasets: [{ data: resStatusData, backgroundColor: ['#4cd137','#f1c40f','#e84118'], borderWidth: 0 }] },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
});

// ============================================================
// 7. الموظفين حسب الوظيفة (Bar)
// ============================================================
new Chart(document.getElementById('employeePositionChart'), {
    type: 'bar',
    data: { labels: empPositionLabels, datasets: [{ label: 'عدد الموظفين', data: empPositionData, backgroundColor: '#8b5cf6', borderRadius: 4 }] },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
});

// ============================================================
// 8. إحصائيات الحضور (Doughnut)
// ============================================================
new Chart(document.getElementById('attendanceChart'), {
    type: 'doughnut',
    data: { labels: ['حاضر', 'متأخر', 'غائب', 'إجازة'], datasets: [{ data: [attendanceData.present, attendanceData.late, attendanceData.absent, attendanceData.vacation], backgroundColor: ['#4cd137','#f1c40f','#e84118','#6b7280'], borderWidth: 0 }] },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
});

// ============================================================
// 9. الإيرادات vs التكاليف (Bar)
// ============================================================
new Chart(document.getElementById('revenueCostChart'), {
    type: 'bar',
    data: { labels: ['الإيرادات', 'التكاليف'], datasets: [{ label: 'المبلغ (ريال)', data: revenueCostData, backgroundColor: ['#00a8ff', '#e84118'], borderRadius: 4 }] },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
});

// ============================================================
// 10. العملاء الجدد (Line)
// ============================================================
new Chart(document.getElementById('customersChart'), {
    type: 'line',
    data: { labels: ['شهر 1','شهر 2','شهر 3','شهر 4','شهر 5','شهر 6'], datasets: [{ label: 'عملاء جدد', data: customersData, borderColor: '#16a34a', backgroundColor: 'rgba(22,163,74,0.1)', tension: 0.3, fill: true }] },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
});

// ============================================================
// 11. تصنيفات الإكسسوارات (Doughnut)
// ============================================================
new Chart(document.getElementById('accessoriesCategoryChart'), {
    type: 'doughnut',
    data: { labels: accessoriesCatLabels.length ? accessoriesCatLabels : ['لا توجد بيانات'], datasets: [{ data: accessoriesCatLabels.length ? accessoriesCatData : [1], backgroundColor: ['#1e3a8a','#3b82f6','#60a5fa','#93c5fd','#bfdbfe'], borderWidth: 0 }] },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
});

// ============================================================
// 12. أنشطة النظام (Bar)
// ============================================================
new Chart(document.getElementById('activityChart'), {
    type: 'bar',
    data: { labels: activityLabels.length ? activityLabels : ['لا توجد نشاطات'], datasets: [{ label: 'عدد المرات', data: activityLabels.length ? activityData : [1], backgroundColor: '#f97316', borderRadius: 4 }] },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
});

<?php if ($has_accounting): ?>
// ============================================================
// 13. المحاسبة - توريدات vs مصروفات (Bar)
// ============================================================
new Chart(document.getElementById('accountingChart'), {
    type: 'bar',
    data: { labels: ['توريدات وإيرادات', 'مصروفات وصرفيات'], datasets: [{ label: 'المبلغ (ريال)', data: accountingData, backgroundColor: ['#16a34a', '#dc2626'], borderRadius: 4 }] },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
});

// ============================================================
// 14. حالة المعاملات المحاسبية (Doughnut)
// ============================================================
new Chart(document.getElementById('accountingStatusChart'), {
    type: 'doughnut',
    data: { labels: accountingStatusLabels.length ? accountingStatusLabels : ['لا توجد بيانات'], datasets: [{ data: accountingStatusLabels.length ? accountingStatusData : [1], backgroundColor: ['#4cd137','#f1c40f','#e84118'], borderWidth: 0 }] },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
});
<?php endif; ?>
</script>

<?php include '../Includes/footer.php'; ?>




