<?php
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

// إذا كان العميل مسجلاً بالفعل
if (isset($_SESSION['customer_id'])) {
    header("Location: customer_dashboard.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];

    $sql = "SELECT * FROM customers WHERE email = ? AND status = 'active'";
    $stmt = prepared_query($conn, $sql, 's', [$email]);
    $result = mysqli_stmt_get_result($stmt);
    $customer = mysqli_fetch_assoc($result);

    if ($customer && password_verify($password, $customer['password'])) {
        $_SESSION['customer_id'] = $customer['customer_id'];
        $_SESSION['customer_name'] = $customer['full_name'];
        header("Location: customer_dashboard.php");
        exit();
    } else {
        $error = 'البريد الإلكتروني أو كلمة المرور غير صحيحة';
    }
}

$pageTitle = 'بوابة العملاء';
include '../Includes/header.php';
// نستخدم header خاص بدون sidebar
?>
<style>
    .portal-container { max-width: 400px; margin: 50px auto; }
</style>
<div class="portal-container">
    <div class="card">
        <div class="card-header">
            <h2>🔐 بوابة العملاء</h2>
        </div>
        <div class="card-body">
            <?php if ($error): ?>
                <div class="alert error show"><?php echo $error; ?></div>
            <?php endif; ?>
            <form method="post">
                <div class="form-group">
                    <label>البريد الإلكتروني</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>كلمة المرور</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">دخول</button>
            </form>
            <hr>
            <p style="text-align:center;">ليس لديك حساب؟ <a href="customer_register.php">سجل الآن</a></p>
        </div>
    </div>
</div>

<?php include '../Includes/footer.php'; ?>