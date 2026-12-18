<?php
// db_config.php - اتصال آمن بقاعدة البيانات مع دعم متغيرات البيئة
$host = getenv('DB_HOST') ?: 'localhost';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$dbname = getenv('DB_NAME') ?: 'gallerycars';

$conn = mysqli_connect($host, $user, $pass, $dbname);

if (!$conn) {
    die("فشل الاتصال بقاعدة البيانات: " . mysqli_connect_error());
}

// تعيين الترميز
mysqli_set_charset($conn, "utf8mb4");

// دالة لتنفيذ استعلامات آمنة (prepared statements)
function prepared_query($conn, $sql, $types = null, $params = []) {
  $stmt = mysqli_prepare($conn, $sql);
   if ($types && $params) {
         mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    return $stmt;
}

?>
