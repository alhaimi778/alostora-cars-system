<?php
// pages/reports.php - تقارير النظام الشاملة والمتقدمة
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

// ===== التحقق من تسجيل الدخول والصلاحية =====
if (!isLoggedIn()) {
    redirect('../index.php');
}

// التحقق من صلاحية عرض التقارير (باستخدام نظام الصلاحيات المتقدم)
if (!has_permission('reports_view')) {
    displayAlert('لا تملك صلاحية الوصول إلى هذه الصفحة', 'error');
    redirect('home.php');
}
// ===== التحقق من تسجيل الدخول والصلاحية =====

$items_per_page = get_setting('items_per_page', 20);
$date_format = get_setting('date_format', 'Y-m-d');

// ============================================================
// 1. معالجة الفلترة
// ============================================================
$month = isset($_GET['month']) ? intval($_GET['month']) : date('m');
$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$report_type = isset($_GET['report_type']) ? sanitize($_GET['report_type']) : 'all';

// ============================================================
// 2. إحصائيات المبيعات (معالجة آمنة)
// ============================================================
$q_sales = mysqli_query($conn, "
    SELECT COUNT(*) as count, 
           COALESCE(SUM(total_amount), 0) as total,
           COALESCE(AVG(total_amount), 0) as average
    FROM invoices 
    WHERE MONTH(invoice_date) = $month 
      AND YEAR(invoice_date) = $year 
      AND status = 'مدفوعة'
");
$sales_month = $q_sales ? mysqli_fetch_assoc($q_sales) : ['count' => 0, 'total' => 0, 'average' => 0];

// ============================================================
// 3. المبيعات حسب الماركة (أفضل 5) - إصلاح GROUP BY
// ============================================================
$top_cars = mysqli_query($conn, "
    SELECT c.brand, c.model, 
           COUNT(*) as sold_count, 
           COALESCE(SUM(c.price), 0) as total_revenue
    FROM cars c
    WHERE c.status = 'Sold'
    GROUP BY c.brand, c.model
    ORDER BY sold_count DESC
    LIMIT 5
");

// ============================================================
// 4. حالة السيارات
// ============================================================
$car_status_stats = mysqli_query($conn, "
    SELECT status, COUNT(*) as count 
    FROM cars 
    GROUP BY status
");

// ============================================================
// 5. إحصائيات الموظفين
// ============================================================
$q_emp = mysqli_query($conn, "
    SELECT COUNT(*) as total, 
           COALESCE(SUM(salary), 0) as total_salaries,
           COALESCE(AVG(salary), 0) as avg_salary
    FROM employees 
    WHERE status = 'نشط'
");
$employees_stats = $q_emp ? mysqli_fetch_assoc($q_emp) : ['total' => 0, 'total_salaries' => 0, 'avg_salary' => 0];

// ============================================================
// 6. إحصائيات الحضور للشهر المحدد
// ============================================================
$q_att = mysqli_query($conn, "
    SELECT 
        COUNT(CASE WHEN status = 'حاضر' THEN 1 END) as present,
        COUNT(CASE WHEN status = 'متأخر' THEN 1 END) as late,
        COUNT(CASE WHEN status = 'غائب' THEN 1 END) as absent,
        COUNT(CASE WHEN status = 'إجازة' THEN 1 END) as vacation,
        COUNT(*) as total
    FROM attendance 
    WHERE MONTH(att_date) = $month AND YEAR(att_date) = $year
");
$attendance_stats = $q_att ? mysqli_fetch_assoc($q_att) : ['present' => 0, 'late' => 0, 'absent' => 0, 'vacation' => 0, 'total' => 0];

// ============================================================
// 7. آخر النشاطات (20 سجل)
// ============================================================
$recent_activities = mysqli_query($conn, "
    SELECT l.*, u.full_name 
    FROM activity_logs l 
    LEFT JOIN users u ON l.user_id = u.user_id 
    ORDER BY l.created_at DESC 
    LIMIT 20
");

// ============================================================
// 8. إحصائيات العملاء
// ============================================================
$q_cust = mysqli_query($conn, "
    SELECT COUNT(*) as total,
           SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_count
    FROM customers
");
$customers_stats = $q_cust ? mysqli_fetch_assoc($q_cust) : ['total' => 0, 'active_count' => 0];

// ============================================================
// 9. إحصائيات الإكسسوارات
// ============================================================
$q_acc = mysqli_query($conn, "
    SELECT COUNT(*) as total_items, 
           COALESCE(SUM(qty), 0) as total_qty, 
           COALESCE(SUM(price * qty), 0) as total_value,
           COALESCE(AVG(price), 0) as avg_price
    FROM accessories
");
$accessories_stats = $q_acc ? mysqli_fetch_assoc($q_acc) : ['total_items' => 0, 'total_qty' => 0, 'total_value' => 0, 'avg_price' => 0];

// ============================================================
// 10. المبيعات الشهرية (آخر 12 شهر) للرسم البياني
// ============================================================
$monthly_sales_data = [];
$monthly_labels = [];
for ($i = 11; $i >= 0; $i--) {
    $m = date('m', strtotime("-$i months"));
    $y = date('Y', strtotime("-$i months"));
    $monthly_labels[] = getMonthName($m) . ' ' . $y;
    $res = mysqli_query($conn, "
        SELECT COALESCE(SUM(total_amount), 0) as total 
        FROM invoices 
        WHERE MONTH(invoice_date) = $m 
          AND YEAR(invoice_date) = $y 
          AND status = 'مدفوعة'
    ");
    $row = $res ? mysqli_fetch_assoc($res) : null;
    $monthly_sales_data[] = $row ? $row['total'] : 0;
}

// ============================================================
// 11. المبيعات الشهرية حسب السنة (مقارنة السنوات)
// ============================================================
$yearly_comparison = [];
for ($i = 0; $i < 12; $i++) {
    $month_num = $i + 1;
    
    $res_current = mysqli_query($conn, "SELECT COALESCE(SUM(total_amount), 0) as total FROM invoices WHERE MONTH(invoice_date) = $month_num AND YEAR(invoice_date) = $year AND status = 'مدفوعة'");
    $current_year = ($res_current && $row = mysqli_fetch_assoc($res_current)) ? $row['total'] : 0;
    
    $res_prev = mysqli_query($conn, "SELECT COALESCE(SUM(total_amount), 0) as total FROM invoices WHERE MONTH(invoice_date) = $month_num AND YEAR(invoice_date) = ($year - 1) AND status = 'مدفوعة'");
    $prev_year = ($res_prev && $row = mysqli_fetch_assoc($res_prev)) ? $row['total'] : 0;
    
    $yearly_comparison[] = ['current' => $current_year, 'previous' => $prev_year];
}

// ============================================================
// 12. إحصائيات سريعة
// ============================================================
$q_tc = mysqli_query($conn, "SELECT COUNT(*) as total FROM cars");
$total_cars = ($q_tc && $row = mysqli_fetch_assoc($q_tc)) ? $row['total'] : 0;

$q_ti = mysqli_query($conn, "SELECT COUNT(*) as total FROM invoices");
$total_invoices = ($q_ti && $row = mysqli_fetch_assoc($q_ti)) ? $row['total'] : 0;

$q_tr = mysqli_query($conn, "SELECT COALESCE(SUM(total_amount), 0) as total FROM invoices WHERE status='مدفوعة'");
$total_revenue_all = ($q_tr && $row = mysqli_fetch_assoc($q_tr)) ? $row['total'] : 0;

$pageTitle = 'التقارير المتقدمة';
include '../Includes/header.php';
include '../Includes/sidebar.php';
?>

<!-- مكتبات JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
window.addEventListener('load', function() {
    setTimeout(() => {
        const script1 = document.createElement('script');
        script1.src = 'https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js';
        document.body.appendChild(script1);
        const script2 = document.createElement('script');
        script2.src = 'https://cdn.sheetjs.com/xlsx-0.19.2/package/dist/xlsx.full.min.js';
        document.body.appendChild(script2);
    }, 1000);
});
</script>

<style>
/* ===== تنسيقات محسنة ===== */
.report-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
    gap: 20px;
    margin-bottom: 25px;
}
@media (max-width: 576px) {
    .report-grid {
        grid-template-columns: 1fr;
    }
}
.report-grid .card {
    margin-bottom: 0;
}
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-bottom: 25px;
}
.stat-card {
    background: #fff;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    text-align: center;
}
.stat-card .stat-number {
    font-size: 32px;
    font-weight: 700;
    color: #1e3a8a;
}
.stat-card .stat-label {
    font-size: 14px;
    color: #6b7280;
}
.stat-card .stat-icon {
    font-size: 28px;
    margin-bottom: 8px;
}
.filter-form {
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;
}
.filter-form .form-group {
    margin-bottom: 0;
}
.chart-container {
    position: relative;
    height: 280px;
    width: 100%;
}
.flex-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}
.action-buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}
</style>

<div class="content">
    <button class="mobile-menu-btn" onclick="toggleSidebar()">☰ القائمة</button>

    <div class="flex-header content-header">
        <h1>📊 التقارير المتقدمة</h1>
        <div class="user-info" style="display:flex; align-items:center; gap:10px;">
            <div class="user-avatar"><?php echo getInitials($_SESSION['full_name'] ?? 'مستخدم'); ?></div>
            <div><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'مستخدم'); ?></div>
        </div>
    </div>

    <?php if(function_exists('getAlert')) echo getAlert(); ?>

    <!-- ===== شريط الفلترة ===== -->
    <div class="card">
        <div class="card-header flex-header">
            <h2 style="margin:0;">🔍 تصفية التقارير</h2>
            <div class="action-buttons">
                <button class="btn btn-info" onclick="printReport()">🖨️ طباعة</button>
                <button class="btn btn-success" id="pdfBtn">📄 تصدير PDF</button>
                <button class="btn btn-warning" id="excelBtn">📊 تصدير Excel</button>
                <?php if (has_permission('reports_export')): ?>
                    <button class="btn btn-primary" onclick="exportAdvanced()">📈 تقرير متقدم</button>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <form method="get" class="filter-form">
                <div class="form-group">
                    <label>الشهر</label>
                    <select name="month" class="form-control">
                        <?php for ($m=1; $m<=12; $m++): ?>
                            <option value="<?php echo $m; ?>" <?php echo $m==$month ? 'selected' : ''; ?>><?php echo function_exists('getMonthName') ? getMonthName($m) : $m; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>السنة</label>
                    <select name="year" class="form-control">
                        <?php for ($y=date('Y')-3; $y<=date('Y'); $y++): ?>
                            <option value="<?php echo $y; ?>" <?php echo $y==$year ? 'selected' : ''; ?>><?php echo $y; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>نوع التقرير</label>
                    <select name="report_type" class="form-control">
                        <option value="all" <?php echo $report_type=='all'?'selected':''; ?>>الكل</option>
                        <option value="sales" <?php echo $report_type=='sales'?'selected':''; ?>>مبيعات</option>
                        <option value="inventory" <?php echo $report_type=='inventory'?'selected':''; ?>>المخزون</option>
                        <option value="employees" <?php echo $report_type=='employees'?'selected':''; ?>>موظفين</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">عرض</button>
                <a href="reports.php" class="btn btn-secondary">إعادة تعيين</a>
            </form>
        </div>
    </div>

    <!-- ===== بطاقات الإحصائيات الرئيسية ===== -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">💰</div>
            <div class="stat-number"><?php echo function_exists('formatCurrency') ? formatCurrency($sales_month['total']) : $sales_month['total']; ?></div>
            <div class="stat-label">مبيعات الشهر</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">📅</div>
            <div class="stat-number"><?php echo $sales_month['count']; ?></div>
            <div class="stat-label">فواتير الشهر</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">💵</div>
            <div class="stat-number"><?php echo function_exists('formatCurrency') ? formatCurrency($sales_month['average']) : $sales_month['average']; ?></div>
            <div class="stat-label">متوسط الفاتورة</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">🚗</div>
            <div class="stat-number"><?php echo $total_cars; ?></div>
            <div class="stat-label">إجمالي السيارات</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">🧾</div>
            <div class="stat-number"><?php echo $total_invoices; ?></div>
            <div class="stat-label">إجمالي الفواتير</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">📈</div>
            <div class="stat-number"><?php echo function_exists('formatCurrency') ? formatCurrency($total_revenue_all) : $total_revenue_all; ?></div>
            <div class="stat-label">إجمالي الإيرادات</div>
        </div>
    </div>

    <!-- ===== الرسوم البيانية ===== -->
    <div class="report-grid">
        <!-- 1. المبيعات الشهرية -->
        <div class="card">
            <div class="card-header"><h2>📈 المبيعات الشهرية</h2></div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="monthlySalesChart"></canvas>
                </div>
            </div>
        </div>

        <!-- 2. مقارنة السنوات -->
        <div class="card">
            <div class="card-header"><h2>📊 مقارنة مع السنة الماضية</h2></div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="yearComparisonChart"></canvas>
                </div>
            </div>
        </div>

        <!-- 3. حالة السيارات -->
        <div class="card">
            <div class="card-header"><h2>🚦 حالة السيارات</h2></div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="carStatusChart"></canvas>
                </div>
            </div>
        </div>

        <!-- 4. إحصائيات الحضور -->
        <div class="card">
            <div class="card-header"><h2>⏱️ الحضور والانصراف</h2></div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="attendanceChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- ===== جداول التقارير ===== -->
    <div class="report-grid">

        <!-- أفضل السيارات مبيعاً -->
        <div class="card">
            <div class="card-header"><h2>🏆 أفضل السيارات مبيعاً</h2></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table" id="topCarsTable">
                        <thead>
                            <tr>
                                <th>الماركة</th>
                                <th>الموديل</th>
                                <th>العدد</th>
                                <th>الإيرادات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($top_cars && mysqli_num_rows($top_cars) > 0): ?>
                                <?php while ($car = mysqli_fetch_assoc($top_cars)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($car['brand']); ?></td>
                                    <td><?php echo htmlspecialchars($car['model']); ?></td>
                                    <td><?php echo $car['sold_count']; ?></td>
                                    <td><?php echo function_exists('formatCurrency') ? formatCurrency($car['total_revenue']) : $car['total_revenue']; ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center">لا توجد مبيعات مسجلة</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- الموظفين والإحصائيات -->
        <div class="card">
            <div class="card-header"><h2>👥 إحصائيات الموظفين</h2></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <tr><td><strong>إجمالي الموظفين</strong></td><td><?php echo $employees_stats['total']; ?></td></tr>
                        <tr><td><strong>إجمالي الرواتب</strong></td><td><?php echo function_exists('formatCurrency') ? formatCurrency($employees_stats['total_salaries']) : $employees_stats['total_salaries']; ?></td></tr>
                        <tr><td><strong>متوسط الراتب</strong></td><td><?php echo function_exists('formatCurrency') ? formatCurrency($employees_stats['avg_salary']) : $employees_stats['avg_salary']; ?></td></tr>
                        <tr><td><strong>العملاء المسجلين</strong></td><td><?php echo $customers_stats['total']; ?> (<?php echo $customers_stats['active_count']; ?> نشط)</td></tr>
                        <tr><td><strong>الإكسسوارات</strong></td><td><?php echo $accessories_stats['total_items']; ?> قطعة</td></tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- إحصائيات الإكسسوارات -->
        <div class="card">
            <div class="card-header"><h2>📦 إحصائيات الإكسسوارات</h2></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <tr><td><strong>عدد الإكسسوارات</strong></td><td><?php echo $accessories_stats['total_items']; ?></td></tr>
                        <tr><td><strong>إجمالي الكميات</strong></td><td><?php echo $accessories_stats['total_qty']; ?></td></tr>
                        <tr><td><strong>القيمة الإجمالية</strong></td><td><?php echo function_exists('formatCurrency') ? formatCurrency($accessories_stats['total_value']) : $accessories_stats['total_value']; ?></td></tr>
                        <tr><td><strong>متوسط السعر</strong></td><td><?php echo function_exists('formatCurrency') ? formatCurrency($accessories_stats['avg_price']) : $accessories_stats['avg_price']; ?></td></tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- آخر النشاطات -->
        <div class="card">
            <div class="card-header"><h2>📋 آخر النشاطات</h2></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table" id="activitiesTable">
                        <thead>
                            <tr>
                                <th>التاريخ</th>
                                <th>المستخدم</th>
                                <th>الإجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($recent_activities && mysqli_num_rows($recent_activities) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($recent_activities)): ?>
                                <tr>
                                    <td><?php echo function_exists('formatDate') ? formatDate($row['created_at']) : $row['created_at']; ?></td>
                                    <td><?php echo htmlspecialchars($row['full_name'] ?: 'غير معروف'); ?></td>
                                    <td><?php echo htmlspecialchars($row['action']); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="3" class="text-center">لا توجد نشاطات مسجلة</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
// ============================================================
// بيانات PHP للرسوم البيانية
// ============================================================
const monthlyLabels = <?php echo json_encode($monthly_labels); ?>;
const monthlyData = <?php echo json_encode($monthly_sales_data); ?>;
const yearlyComparison = <?php echo json_encode($yearly_comparison); ?>;

// ============================================================
// 1. المبيعات الشهرية (خطي)
// ============================================================
new Chart(document.getElementById('monthlySalesChart'), {
    type: 'line',
    data: {
        labels: monthlyLabels,
        datasets: [{
            label: 'المبيعات',
            data: monthlyData,
            borderColor: '#3b82f6',
            backgroundColor: 'rgba(59,130,246,0.1)',
            tension: 0.3,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } }
    }
});

// ============================================================
// 2. مقارنة السنوات (أعمدة)
// ============================================================
const months = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 
                'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
const currentData = yearlyComparison.map(item => item.current);
const previousData = yearlyComparison.map(item => item.previous);

new Chart(document.getElementById('yearComparisonChart'), {
    type: 'bar',
    data: {
        labels: months,
        datasets: [
            {
                label: '<?php echo $year; ?>',
                data: currentData,
                backgroundColor: '#3b82f6'
            },
            {
                label: '<?php echo $year - 1; ?>',
                data: previousData,
                backgroundColor: '#93c5fd'
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'top' } }
    }
});

// ============================================================
// 3. حالة السيارات (دائري)
// ============================================================
const carStatusData = <?php 
$data = [];
if($car_status_stats) {
    while ($row = mysqli_fetch_assoc($car_status_stats)) {
        $data[] = ['status' => $row['status'], 'count' => $row['count']];
    }
}
echo json_encode($data);
?>;
const statusLabels = carStatusData.map(d => d.status === 'Available' ? 'متوفر' : (d.status === 'Sold' ? 'مباع' : 'محجوز'));
const statusCounts = carStatusData.map(d => d.count);

new Chart(document.getElementById('carStatusChart'), {
    type: 'doughnut',
    data: {
        labels: statusLabels,
        datasets: [{
            data: statusCounts,
            backgroundColor: ['#4cd137', '#e84118', '#f1c40f'],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } }
    }
});

// ============================================================
// 4. إحصائيات الحضور (دائري)
// ============================================================
const attendanceData = {
    present: <?php echo $attendance_stats['present']; ?>,
    late: <?php echo $attendance_stats['late']; ?>,
    absent: <?php echo $attendance_stats['absent']; ?>,
    vacation: <?php echo $attendance_stats['vacation']; ?>
};

new Chart(document.getElementById('attendanceChart'), {
    type: 'doughnut',
    data: {
        labels: ['حاضر', 'متأخر', 'غائب', 'إجازة'],
        datasets: [{
            data: [attendanceData.present, attendanceData.late, attendanceData.absent, attendanceData.vacation],
            backgroundColor: ['#4cd137', '#f1c40f', '#e84118', '#6b7280'],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } }
    }
});

// ============================================================
// وظائف التصدير والطباعة
// ============================================================

function printReport() {
    const printContent = `
        <html dir="rtl">
        <head>
            <title>تقرير النظام</title>
            <style>
                body { font-family: Arial, sans-serif; padding: 20px; direction: rtl; }
                table { width: 100%; border-collapse: collapse; margin: 15px 0; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: center; }
                th { background: #1e272e; color: white; }
                h1, h2 { text-align: center; }
                .stats { display: grid; grid-template-columns: repeat(3,1fr); gap: 10px; margin: 20px 0; }
                .stat-box { border: 1px solid #ddd; padding: 15px; text-align: center; }
            </style>
        </head>
        <body>
            <h1>تقرير النظام الشامل</h1>
            <p style="text-align:center;">تاريخ التقرير: ${new Date().toLocaleDateString('ar-SA')}</p>
            <div class="stats">
                <div class="stat-box"><h3>مبيعات الشهر</h3><p>${document.querySelector('.stat-card .stat-number')?.innerText || '0'}</p></div>
                <div class="stat-box"><h3>إجمالي السيارات</h3><p>${document.querySelectorAll('.stat-card')[3]?.querySelector('.stat-number')?.innerText || '0'}</p></div>
                <div class="stat-box"><h3>الموظفين</h3><p>${document.querySelectorAll('.stat-card')[4]?.querySelector('.stat-number')?.innerText || '0'}</p></div>
            </div>
            <h2>🏆 أفضل السيارات مبيعاً</h2>
            ${document.getElementById('topCarsTable')?.outerHTML || ''}
            <h2>📋 آخر النشاطات</h2>
            ${document.getElementById('activitiesTable')?.outerHTML || ''}
        </body>
        </html>
    `;
    const win = window.open('', '_blank');
    win.document.write(printContent);
    win.document.close();
    win.focus();
    win.print();
}

document.getElementById('pdfBtn').addEventListener('click', function() {
    const btn = this;
    if (typeof html2pdf === 'undefined') {
        btn.disabled = true;
        btn.innerHTML = '⏳ جاري التحميل...';
        setTimeout(() => {
            btn.disabled = false;
            btn.innerHTML = '📄 تصدير PDF';
            exportPDF();
        }, 3000);
        return;
    }
    exportPDF();
});

function exportPDF() {
    const element = document.querySelector('.content');
    html2pdf().set({
        margin: 0.5,
        filename: 'تقرير_النظام.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2 },
        jsPDF: { unit: 'in', format: 'a4', orientation: 'portrait' }
    }).from(element).save();
}

document.getElementById('excelBtn').addEventListener('click', function() {
    if (typeof XLSX === 'undefined') {
        alert('جاري تحميل مكتبة Excel، يرجى الانتظار...');
        return;
    }
    exportExcel();
});

function exportExcel() {
    const wb = XLSX.utils.book_new();
    document.querySelectorAll('.card table').forEach((table, i) => {
        const ws = XLSX.utils.table_to_sheet(table);
        XLSX.utils.book_append_sheet(wb, ws, `تقرير ${i+1}`);
    });
    XLSX.writeFile(wb, 'تقرير_النظام.xlsx');
}

function exportAdvanced() {
    alert('جاري إنشاء تقرير متقدم... (سيتم إضافته قريباً)');
}
</script>

<?php include '../Includes/footer.php'; ?>