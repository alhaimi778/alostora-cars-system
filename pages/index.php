<?php
// // تفعيل عرض الأخطاء للتطوير (يمكن إزالته لاحقاً)
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();

if (isset($_SESSION['expire']) && time() > $_SESSION['expire']) {
    session_unset();
    session_destroy();
    redirect('index.php');
}

include '../Includes/db_config.php';
include '../Includes/functions.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE username = ? AND status = 'نشط'";
    $stmt = prepared_query($conn, $sql, 's', [$username]);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        header("Location:home.php");
        exit();
    } else {
        $error = "اسم المستخدم أو كلمة المرور غير صحيحة";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - نظام معرض السيارات</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* تنسيقات إضافية لصفحة الدخول */
        body.login-page-body {
            background: linear-gradient(135deg, #1e272e 0%, #2c3e50 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .login-container {
            background: #ffffff;
            width: 100%;
            max-width: 450px;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
            overflow: hidden;
            border: 1px solid #ffb142;
        }
        .login-header {
            background: linear-gradient(135deg, #1e272e, #2c3e50);
            padding: 40px 30px;
            text-align: center;
            border-bottom: 4px solid #ffb142;
        }
        .login-header .logo {
            font-size: 60px;
            color: #ffb142;
            margin-bottom: 15px;
            display: inline-block;
            background: rgba(255,255,255,0.1);
            width: 100px;
            height: 100px;
            line-height: 100px;
            border-radius: 50%;
        }
        .login-header h2 {
            color: #ffffff;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        .login-header p {
            color: #ffd57e;
            font-size: 14px;
        }
        .login-body {
            padding: 40px 30px;
        }
        .login-form .form-group {
            margin-bottom: 25px;
        }
        .login-form label {
            display: block;
            margin-bottom: 8px;
            color: #495057;
            font-weight: 600;
        }
        .input-group {
            position: relative;
        }
        .input-group i {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #adb5bd;
            font-size: 18px;
        }
        .input-group input {
            width: 100%;
            padding: 14px 45px 14px 15px;
            border: 1px solid #ced4da;
            border-radius: 10px;
            font-size: 15px;
            transition: 0.3s;
        }
        .input-group input:focus {
            border-color: #ffb142;
            box-shadow: 0 0 0 3px rgba(255,177,66,0.25);
            outline: none;
        }
        .login-btn {
            width: 100%;
            padding: 15px;
            background: #1e272e;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .login-btn:hover {
            background: #ffb142;
            color: #1e272e;
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(255,177,66,0.4);
        }
        .login-error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-right: 4px solid #e74c3c;
        }
    </style>
</head>
<body class="login-page-body">
    <div class="login-container">
        <div class="login-header">
            <div class="logo">🚗</div>
            <h2>معرض السيارات</h2>
            <p>نظام الإدارة المتكامل</p>
        </div>
        <div class="login-body">
            <?php if ($error): ?>
                <div class="login-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="post" class="login-form">
                <div class="form-group">
                    <label>اسم المستخدم</label>
                    <div class="input-group">
                        <input type="text" name="username" required placeholder="أدخل اسم المستخدم">
                        <i>👤</i>
                    </div>
                </div>
                <div class="form-group">
                    <label>كلمة المرور</label>
                    <div class="input-group">
                        <input type="password" name="password" required placeholder="أدخل كلمة المرور">
                        <i>🔒</i>
                    </div>
                </div>
                <button type="submit" class="login-btn">
                    <span>تسجيل الدخول</span>
                    <i>→</i>
                </button>
            </form>
        </div>
    </div>
</body>
</html>