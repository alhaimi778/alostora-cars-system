<?php
session_start();
include 'Includes/db_config.php';
include 'Includes/functions.php';

if (!isset($_SESSION['temp_user_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $code = $_POST['code'];
    $user_id = $_SESSION['temp_user_id'];
    if (verify_2fa_code($user_id, $code)) {
        // جلب بيانات المستخدم
        $sql = "SELECT * FROM users WHERE user_id = ?";
        $stmt = prepared_query($conn, $sql, 'i', [$user_id]);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        unset($_SESSION['temp_user_id']);
        header("Location: pages/home.php");
        exit();
    } else {
        $error = "رمز التحقق غير صحيح أو منتهي الصلاحية.";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>التحقق الثنائي</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page-body">
    <div class="login-container">
        <div class="login-header">
            <h2>🔐 التحقق الثنائي</h2>
        </div>
        <div class="login-body">
            <?php if ($error): ?>
                <div class="login-error"><?php echo $error; ?></div>
            <?php endif; ?>
            <p>تم إرسال رمز التحقق إلى بريدك الإلكتروني. أدخله أدناه:</p>
            <form method="post">
                <div class="form-group">
                    <label>رمز التحقق</label>
                    <input type="text" name="code" class="form-control" required pattern="[0-9]{6}" maxlength="6">
                </div>
                <button type="submit" class="login-btn">تحقق</button>
            </form>
        </div>
    </div>
</body>
</html>