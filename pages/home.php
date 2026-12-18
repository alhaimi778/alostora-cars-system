<?php
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

if (!isLoggedIn()) {
    redirect('../index.php');
}

$pageTitle = 'الرئيسية';
include '../Includes/header.php';
include '../Includes/sidebar.php';
?>
<!-- <link rel="stylesheet" href="style.css"> -->

<!-- إضافة تنسيقات CSS خاصة لهذه الصفحة لتطابق الصورة المرفقة -->
<style>
    .content {
        padding: 20px;
        background-color: #f8f9fa;
        min-height: 100vh;
    }

    .content-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px 0 25px 0;
        border-bottom: 1px solid #e9ecef;
        margin-bottom: 25px;
    }
    .content-header h1 { font-size: 24px; font-weight: 700; color: #2c3e50; margin: 0; }
    .user-info { display: flex; align-items: center; gap: 15px; }
    .user-avatar {
        width: 45px; height: 45px; border-radius: 50%;
        background: #d4af37; color: white; display: flex; align-items: center; justify-content: center;
        font-weight: 700; font-size: 18px;
    }

    /* تخطيط الشبكة للوحة التحكم */
    .dashboard-grid { display: flex; flex-direction: column; gap: 25px; }
    .dashboard-row { display: flex; flex-wrap: wrap; gap: 20px; }
    .dashboard-row .col-half { flex: 1; min-width: 350px; }
    .dashboard-row .col-full { flex: 1 1 100%; }

    /* بطاقات الإحصائيات (معدلة لتكون بجانب بعضها البعض) */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr); /* أربعة أعمدة متساوية بجانب بعضها */
        gap: 20px;
    }
    .stat-card {
        background: #ffffff;
        border-radius: 12px;
        padding: 25px 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.03);
        border: 1px solid #f1f3f5;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        transition: 0.3s ease;
    }
    .stat-card:hover { transform: translateY(-3px); box-shadow: 0 6px 15px rgba(0,0,0,0.05); }
    .stat-card .stat-icon {
        font-size: 28px; color: #d4af37; background: #fdf8e8;
        width: 55px; height: 55px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        margin-bottom: 12px;
    }
    .stat-card .stat-number { font-size: 24px; font-weight: 800; color: #1e293b; }
    .stat-card .stat-label { color: #64748b; font-size: 14px; margin-top: 6px; font-weight: 500; }

    /* بطاقات الأزرار السريعة */
    .quick-actions-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        gap: 20px;
    }
    .quick-action-card {
        background: #ffffff;
        border-radius: 12px;
        padding: 25px 20px;
        text-align: center;
        text-decoration: none;
        color: #334155;
        border: 1px solid #f1f3f5;
        box-shadow: 0 2px 8px rgba(0,0,0,0.03);
        transition: 0.3s ease;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 12px;
    }
    .quick-action-card:hover { transform: translateY(-5px); box-shadow: 0 6px 15px rgba(0,0,0,0.08); border-color: #d4af37; }
    .quick-action-card i { font-size: 32px; color: #d4af37; }
    .quick-action-card span { font-weight: 600; font-size: 14px; }

    /* تصميم الرسم البياني الوهمي */
    .chart-container {
        background: #ffffff;
        border-radius: 12px;
        padding: 25px 20px;
        border: 1px solid #f1f3f5;
        box-shadow: 0 2px 8px rgba(0,0,0,0.03);
        height: 100%;
    }
    .chart-container h4 { font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; }
    .chart-bars {
        display: flex; justify-content: space-between; align-items: flex-end; height: 200px; padding-top: 10px; gap: 8px;
    }
    .bar-wrapper { display: flex; flex-direction: column; align-items: center; flex: 1; gap: 10px; }
    .bar {
        width: 22px; background: #f8c46e; border-radius: 4px 4px 0 0; transition: 0.3s; min-height: 20px;
    }
    .bar-wrapper span { font-size: 11px; color: #94a3b8; font-weight: 600; }
    .bar-wrapper:nth-child(1) .bar { height: 35%; background: #fdf8e8; border: 1px solid #f8c46e; }
    .bar-wrapper:nth-child(2) .bar { height: 45%; }
    .bar-wrapper:nth-child(3) .bar { height: 60%; }
    .bar-wrapper:nth-child(4) .bar { height: 50%; }
    .bar-wrapper:nth-child(5) .bar { height: 75%; }
    .bar-wrapper:nth-child(6) .bar { height: 65%; }
    .bar-wrapper:nth-child(7) .bar { height: 90%; }

    /* بطاقة الجدول */
    .dashboard-card {
        background: #ffffff;
        border-radius: 12px;
        padding: 20px;
        border: 1px solid #f1f3f5;
        box-shadow: 0 2px 8px rgba(0,0,0,0.03);
        height: 100%;
    }
    .dashboard-card .card-header {
        display: flex; justify-content: space-between; align-items: center;
        padding-bottom: 15px; border-bottom: 1px solid #e9ecef; margin-bottom: 15px;
    }
    .dashboard-card .card-header h2 { font-size: 16px; font-weight: 700; color: #1e293b; margin: 0; }
    .dashboard-card .card-header .btn { padding: 5px 15px; font-size: 12px; border-radius: 20px; }

    .table-responsive table { width: 100%; border-collapse: collapse; }
    .table-responsive table thead th {
        font-size: 12px; font-weight: 600; color: #64748b;
        border-bottom: 1px solid #e9ecef; padding: 10px 5px 15px 5px; text-align: right;
    }
    .table-responsive table tbody td {
        font-size: 14px; color: #1e293b; padding: 12px 5px; border-bottom: 1px solid #f1f3f5; vertical-align: middle;
    }
    .table-responsive table tbody tr:last-child td { border-bottom: none; }
    .status { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; background: #e9ecef; color: #6c757d; display: inline-block; }
    .status-paid { background: #d1e7dd; color: #0f5132; }
    .status-pending { background: #fff3cd; color: #664d03; }
    .status-cancelled { background: #f8d7da; color: #842029; }

    /* إشعارات المدير */
    .alert-cards { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    .alert-card { background: #fff; padding: 25px; border-radius: 12px; border: 1px solid #f1f3f5; box-shadow: 0 2px 8px rgba(0,0,0,0.03); }
    .alert-card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
    .alert-card h3 { font-size: 18px; margin: 0; color: #2c3e50; }
    .alert-badge { background: #d4af37; color: white; padding: 2px 10px; border-radius: 12px; font-size: 11px; font-weight: bold; }
    .alert-card p { color: #6c757d; font-size: 14px; margin-bottom: 15px; }
    .alert-card-actions .btn { padding: 5px 20px; border-radius: 20px; font-size: 13px; }

    @media (max-width: 992px) {
        .stats-grid { grid-template-columns: repeat(2, 1fr); } /* تقلص إلى عمودين */
        .alert-cards { grid-template-columns: 1fr; }
    }
    @media (max-width: 768px) {
        .dashboard-row .col-half { flex: 1 1 100%; }
    }
    @media (max-width: 480px) {
        .stats-grid { grid-template-columns: 1fr; } /* تقلص إلى عمود واحد */
        .quick-actions-grid { grid-template-columns: 1fr 1fr; }
    }
</style>

<div class="content">
    <button class="mobile-menu-btn" onclick="toggleSidebar()">☰ القائمة</button>

    <div class="content-header">
        <h1>لوحة التحكم الرئيسية</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo getInitials($_SESSION['full_name']); ?></div>
            <div>
                <div style="font-weight:600; color: #1e293b; font-size: 15px;"><?php echo $_SESSION['full_name']; ?></div>
                <div style="font-size: 12px; color:#64748b;"><?php echo $_SESSION['role']; ?></div>
            </div>
        </div>
    </div>

    <?php
    // تم الحفاظ على استعلاماتك الأصلية، وتم إضافة استعلام العملاء
    $cars_available = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM cars WHERE status='Available'"))['total'];
    $paid_invoices = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM invoices WHERE status='مدفوعة'"))['total'];
    $total_revenue = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_amount) as total FROM invoices WHERE status='مدفوعة'"))['total'] ?? 0;
    $active_employees = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM employees WHERE status='نشط'"))['total'];
    $total_customers = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM customers"))['total'];
    ?>

    <!-- بداية تخطيط لوحة التحكم -->
    <div class="dashboard-grid">
        
        <!-- الصف الأول: الإحصائيات -->
        <div class="dashboard-row col-full">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">👥</div>
                    <div class="stat-number"><?php echo $total_customers; ?></div>
                    <div class="stat-label">إجمالي العملاء</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">🛒</div>
                    <div class="stat-number"><?php echo $paid_invoices; ?></div>
                    <div class="stat-label">إجمالي المبيعات</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">🚗</div>
                    <div class="stat-number"><?php echo $cars_available; ?></div>
                    <div class="stat-label">السيارات المتوفرة</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">💰</div>
                    <div class="stat-number"><?php echo formatCurrency($total_revenue); ?></div>
                    <div class="stat-label">إجمالي الإيرادات</div>
                </div>
            </div>
        </div>

        <!-- الصف الثاني: الرسم البياني + أحدث المبيعات -->
        <div class="dashboard-row">
            <!-- القسم الأيسر: الرسم البياني -->
            <div class="col-half">
                <div class="chart-container">
                    <h4>المبيعات خلال الأشهر الأخيرة <span style="font-weight:400; font-size:12px; color:#94a3b8;"></span></h4>
                    <div class="chart-bars">
                        <div class="bar-wrapper"><div class="bar"></div><span>يناير</span></div>
                        <div class="bar-wrapper"><div class="bar"></div><span>فبراير</span></div>
                        <div class="bar-wrapper"><div class="bar"></div><span>مارس</span></div>
                        <div class="bar-wrapper"><div class="bar"></div><span>أبريل</span></div>
                        <div class="bar-wrapper"><div class="bar"></div><span>مايو</span></div>
                        <div class="bar-wrapper"><div class="bar"></div><span>يونيو</span></div>
                        <div class="bar-wrapper"><div class="bar"></div><span>يوليو</span></div>
                    </div>
                </div>
            </div>

            <!-- القسم الأيمن: جدول أحدث المبيعات -->
            <div class="col-half">
                <div class="dashboard-card">
                    <div class="card-header">
                        <h2>أحدث المبيعات</h2>
                        <a href="invoices.php" class="btn btn-primary">عرض الكل</a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>رقم الفاتورة</th>
                                        <th>العميل</th>
                                        <th>التاريخ</th>
                                        <th>المبلغ</th>
                                        <th>الحالة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $sql = "SELECT invoice_no, customer_name, invoice_date, total_amount, status FROM invoices ORDER BY invoice_id DESC LIMIT 5";
                                    $result = mysqli_query($conn, $sql);
                                    while ($row = mysqli_fetch_assoc($result)):
                                    ?>
                                    <tr>
                                        <td><?php echo $row['invoice_no']; ?></td>
                                        <td><?php echo $row['customer_name']; ?></td>
                                        <td><?php echo $row['invoice_date']; ?></td>
                                        <td><?php echo formatCurrency($row['total_amount']); ?></td>
                                        <td><span class="status status-<?php echo strtolower($row['status']); ?>"><?php echo $row['status']; ?></span></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- الصف الثالث: أزرار الوصول السريع -->
        <div class="dashboard-row col-full">
            <div class="quick-actions-grid">
                <a href="cars.php" class="quick-action-card">
                    <i class="fa-solid fa-car"></i>
                    <span>إضافة سيارة</span>
                </a>
                <a href="employees.php" class="quick-action-card">
                    <i class="fa-solid fa-user-plus"></i>
                    <span>إضافة موظف</span>
                </a>
                <a href="invoices.php" class="quick-action-card">
                    <i class="fa-solid fa-file-invoice"></i>
                    <span>فواتير</span>
                </a>
                <a href="reports.php" class="quick-action-card">
                    <i class="fa-solid fa-chart-line"></i>
                    <span>تقارير المبيعات</span>
                </a>
            </div>
        </div>

        <!-- الصف الرابع: إشعارات المدير -->
        <?php if ($_SESSION['role'] == 'مدير'): ?>
        <div class="dashboard-row col-full">
            <div class="alert-cards">
                <div class="alert-card info">
                    <div class="alert-card-header">
                        <h3>إدارة المستخدمين</h3>
                        <span class="alert-badge">مدير فقط</span>
                    </div>
                    <p>إضافة وتعديل وحذف المستخدمين وصلاحياتهم.</p>
                    <div class="alert-card-actions">
                        <a href="users.php" class="btn btn-primary">الدخول</a>
                    </div>
                </div>
                <div class="alert-card warning">
                    <div class="alert-card-header">
                        <h3>إعدادات النظام</h3>
                        <span class="alert-badge">مدير فقط</span>
                    </div>
                    <p>تغيير الإعدادات العامة للنظام.</p>
                    <div class="alert-card-actions">
                        <a href="settings.php" class="btn btn-warning">الدخول</a>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
    </div>
</div>

<?php include '../Includes/footer.php'; ?>