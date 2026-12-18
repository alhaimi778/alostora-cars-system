<?php
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = sanitize($_POST['full_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $address = sanitize($_POST['address']);

    // التحقق من عدم تكرار البريد
    $check = mysqli_query($conn, "SELECT email FROM customers WHERE email = '$email'");
    if (mysqli_num_rows($check) > 0) {
        $error = 'البريد الإلكتروني مستخدم بالفعل';
    } else {
        $sql = "INSERT INTO customers (full_name, email, phone, password, address) VALUES (?, ?, ?, ?, ?)";
        $stmt = prepared_query($conn, $sql, 'sssss', [$full_name, $email, $phone, $password, $address]);
        if ($stmt) {
            displayAlert('تم التسجيل بنجاح، يمكنك الدخول الآن', 'success');
            header("Location: customer_portal.php");
            exit();
        } else {
            $error = 'حدث خطأ في التسجيل';
        }
    }
}

$pageTitle = 'تسجيل عميل';
include '../Includes/header.php';
?>
<style>.portal-container { max-width: 500px; margin: 50px auto; }</style>
<div class="portal-container">
    <div class="card">
        <div class="card-header">
            <h2>📝 تسجيل عميل جديد</h2>
        </div>
        <div class="card-body">
            <?php if (isset($error)) echo "<div class='alert error show'>$error</div>"; ?>
            <form method="post">
                <div class="form-group">
                    <label>الاسم الكامل</label>
                    <input type="text" name="full_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>البريد الإلكتروني</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>رقم الهاتف</label>
                    <input type="text" name="phone" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>كلمة المرور</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>العنوان</label>
                    <textarea name="address" class="form-control" rows="3"></textarea>
                </div>
                <button type="submit" class="btn btn-success btn-block">تسجيل</button>
            </form>
            <hr>
            <p style="text-align:center;">لديك حساب؟ <a href="customer_portal.php">دخول</a></p>
        </div>
    </div>
</div>

<?php include '../Includes/footer.php'; ?>