<?php
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

if (!isLoggedIn()) {
    redirect('../index.php');
}

$pageTitle = 'سجل نقاط البيع';
include '../Includes/header.php';
include '../Includes/sidebar.php';
?>

<div class="content">
    <button class="mobile-menu-btn" onclick="toggleSidebar()">☰ القائمة</button>

    <div class="content-header">
        <h1>📜 سجل جلسات نقاط البيع</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo getInitials($_SESSION['full_name']); ?></div>
            <div><?php echo $_SESSION['full_name']; ?></div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>الجلسات المحولة إلى فواتير</h2>
        </div>
        <div class="card-body">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>المستخدم</th>
                        <th>العميل</th>
                        <th>الإجمالي</th>
                        <th>تاريخ التحويل</th>
                        <th>رقم الفاتورة</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT c.*, u.full_name as user_name, i.invoice_no 
                            FROM pos_carts c 
                            JOIN users u ON c.user_id = u.user_id 
                            LEFT JOIN invoices i ON i.invoice_no LIKE CONCAT('%', c.cart_id, '%') 
                            WHERE c.status = 'converted' 
                            ORDER BY c.updated_at DESC";
                    $result = mysqli_query($conn, $sql);
                    while ($row = mysqli_fetch_assoc($result)):
                    ?>
                    <tr>
                        <td><?php echo $row['cart_id']; ?></td>
                        <td><?php echo $row['user_name']; ?></td>
                        <td><?php echo $row['customer_name'] ?: '---'; ?></td>
                        <td><?php echo formatCurrency($row['total_amount'] + $row['tax_amount']); ?></td>
                        <td><?php echo $row['updated_at']; ?></td>
                        <td><?php echo $row['invoice_no'] ?? '---'; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../Includes/footer.php'; ?>