<?php
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

if (!isset($_SESSION['customer_id'])) {
    header("Location: customer_portal.php");
    exit();
}

$customer_id = $_SESSION['customer_id'];
$customer = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM customers WHERE customer_id = $customer_id"));

// جلب حجوزات العميل
$reservations = mysqli_query($conn, "SELECT r.*, c.brand, c.model FROM reservations r JOIN cars c ON r.car_id = c.car_id WHERE r.customer_id = $customer_id ORDER BY r.res_date DESC");

// جلب فواتير العميل (إن وجدت)
$invoices = mysqli_query($conn, "SELECT * FROM invoices WHERE customer_phone = '{$customer['phone']}' OR customer_name LIKE '%{$customer['full_name']}%' ORDER BY invoice_id DESC");

$pageTitle = 'لوحة تحكم العميل';
include '../Includes/header.php';
?>
<style>.portal-container { max-width: 1000px; margin: 50px auto; }</style>
<div class="portal-container">
    <div class="card">
        <div class="card-header" style="display: flex; justify-content: space-between;">
            <h2>مرحباً <?php echo $customer['full_name']; ?></h2>
            <a href="logout_customer.php" class="btn btn-danger">تسجيل خروج</a>
        </div>
        <div class="card-body">
            <h3>حجوزاتي</h3>
            <?php if (mysqli_num_rows($reservations) == 0): ?>
                <p class="empty-state">لا توجد حجوزات</p>
            <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>السيارة</th>
                            <th>تاريخ الحجز</th>
                            <th>العربون</th>
                            <th>الحالة</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($reservations)): ?>
                        <tr>
                            <td><?php echo $row['brand'] . ' ' . $row['model']; ?></td>
                            <td><?php echo $row['res_date']; ?></td>
                            <td><?php echo formatCurrency($row['deposit']); ?></td>
                            <td><span class="status status-<?php echo strtolower($row['status']); ?>"><?php echo $row['status']; ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <h3 style="margin-top:30px;">فواتيري</h3>
            <?php if (mysqli_num_rows($invoices) == 0): ?>
                <p class="empty-state">لا توجد فواتير</p>
            <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>رقم الفاتورة</th>
                            <th>التاريخ</th>
                            <th>المبلغ</th>
                            <th>الحالة</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($invoices)): ?>
                        <tr>
                            <td><?php echo $row['invoice_no']; ?></td>
                            <td><?php echo $row['invoice_date']; ?></td>
                            <td><?php echo formatCurrency($row['total_amount']); ?></td>
                            <td><span class="status status-<?php echo strtolower($row['status']); ?>"><?php echo $row['status']; ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../Includes/footer.php'; ?>