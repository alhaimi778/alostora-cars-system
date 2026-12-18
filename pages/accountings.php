<?php
// pages/accounting.php - لوحة المحاسبة المتكاملة
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

if (!isLoggedIn()) {
    redirect('../index.php');
}

// إحصائيات مالية
// إجمالي الإيرادات (الفواتير المدفوعة)
$total_revenue = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_amount) as total FROM invoices WHERE status='مدفوعة'"))['total'] ?? 0;

// إجمالي تكلفة السيارات المباعة (مجموع سعر الشراء للسيارات التي بيعت)
$total_cost = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(purchase_price) as total FROM cars WHERE status='Sold'"))['total'] ?? 0;

// صافي الربح
$net_profit = $total_revenue - $total_cost;

// عدد الفواتير المدفوعة
$paid_invoices = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM invoices WHERE status='مدفوعة'"))['count'];

// عدد السيارات المباعة
$sold_cars = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM cars WHERE status='Sold'"))['count'];

// إجمالي رواتب الموظفين النشطين
$total_salaries = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(salary) as total FROM employees WHERE status='نشط'"))['total'] ?? 0;

// عدد الموظفين
$total_employees = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM employees WHERE status='نشط'"))['count'];

// متوسط قيمة الفاتورة
$avg_invoice = $paid_invoices > 0 ? $total_revenue / $paid_invoices : 0;

$pageTitle = 'المحاسبة';
include '../Includes/header.php';
include '../Includes/sidebar.php';
?>

<div class="content">
    <button class="mobile-menu-btn" onclick="toggleSidebar()">☰ القائمة</button>

    <div class="content-header">
        <h1>لوحة المحاسبة</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo getInitials($_SESSION['full_name']); ?></div>
            <div><?php echo $_SESSION['full_name']; ?></div>
        </div>
    </div>

    <?php echo getAlert(); ?>

    <!-- بطاقات المؤشرات المالية -->
    <div class="stats-grid">
        <div class="stat-card success">
            <div class="stat-icon">💰</div>
            <div class="stat-number"><?php echo formatCurrency($total_revenue); ?></div>
            <div class="stat-label">إجمالي الإيرادات</div>
        </div>
        <div class="stat-card warning">
            <div class="stat-icon">📉</div>
            <div class="stat-number"><?php echo formatCurrency($total_cost); ?></div>
            <div class="stat-label">تكلفة المبيعات</div>
        </div>
        <div class="stat-card <?php echo $net_profit >= 0 ? 'success' : 'danger'; ?>">
            <div class="stat-icon">📊</div>
            <div class="stat-number"><?php echo formatCurrency($net_profit); ?></div>
            <div class="stat-label">صافي الربح</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">🧾</div>
            <div class="stat-number"><?php echo $paid_invoices; ?></div>
            <div class="stat-label">فواتير مدفوعة</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">🚗</div>
            <div class="stat-number"><?php echo $sold_cars; ?></div>
            <div class="stat-label">سيارات مباعة</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <div class="stat-number"><?php echo $total_employees; ?></div>
            <div class="stat-label">الموظفين النشطين</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">💵</div>
            <div class="stat-number"><?php echo formatCurrency($total_salaries); ?></div>
            <div class="stat-label">إجمالي الرواتب</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">📈</div>
            <div class="stat-number"><?php echo formatCurrency($avg_invoice); ?></div>
            <div class="stat-label">متوسط الفاتورة</div>
        </div>
    </div>

    <!-- جدول آخر الفواتير -->
    <div class="card">
        <div class="card-header">
            <h2>آخر 10 فواتير</h2>
            <a href="sales.php" class="btn btn-primary">عرض الكل</a>
        </div>
        <div class="card-body">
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
                    $invoices = mysqli_query($conn, "SELECT invoice_no, customer_name, invoice_date, total_amount, status FROM invoices ORDER BY invoice_id DESC LIMIT 10");
                    while ($inv = mysqli_fetch_assoc($invoices)):
                    ?>
                    <tr>
                        <td><?php echo $inv['invoice_no']; ?></td>
                        <td><?php echo htmlspecialchars($inv['customer_name']); ?></td>
                        <td><?php echo $inv['invoice_date']; ?></td>
                        <td><?php echo formatCurrency($inv['total_amount']); ?></td>
                        <td><span class="status status-<?php echo strtolower($inv['status']); ?>"><?php echo $inv['status']; ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- جدول السيارات المباعة مؤخراً -->
    <div class="card">
        <div class="card-header">
            <h2>آخر السيارات المباعة</h2>
        </div>
        <div class="card-body">
            <table class="table">
                <thead>
                    <tr>
                        <th>الماركة</th>
                        <th>الموديل</th>
                        <th>سعر البيع</th>
                        <th>سعر الشراء</th>
                        <th>الربح</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sold = mysqli_query($conn, "SELECT brand, model, price, purchase_price FROM cars WHERE status='Sold' ORDER BY car_id DESC LIMIT 10");
                    while ($car = mysqli_fetch_assoc($sold)):
                        $profit = $car['price'] - $car['purchase_price'];
                    ?>
                    <tr>
                        <td><?php echo $car['brand']; ?></td>
                        <td><?php echo $car['model']; ?></td>
                        <td><?php echo formatCurrency($car['price']); ?></td>
                        <td><?php echo formatCurrency($car['purchase_price']); ?></td>
                        <td class="<?php echo $profit >= 0 ? 'text-success' : 'text-danger'; ?>">
                            <?php echo formatCurrency($profit); ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../Includes/footer.php'; ?>