<?php
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

// تأكد من إرسال JSON
header('Content-Type: application/json');

// التحقق من تسجيل الدخول
if (!isLoggedIn()) {
    echo json_encode(['error' => 'غير مصرح']);
    exit;
}

// التحقق من وجود معرف السيارة
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['error' => 'معرف السيارة غير صحيح']);
    exit;
}

$car_id = intval($_GET['id']);

// جلب بيانات السيارة
$sql = "SELECT * FROM cars WHERE car_id = ?";
$stmt = prepared_query($conn, $sql, 'i', [$car_id]);
if (!$stmt) {
    echo json_encode(['error' => 'فشل الاستعلام: ' . mysqli_error($conn)]);
    exit;
}
$result = mysqli_stmt_get_result($stmt);
$car = mysqli_fetch_assoc($result);

if (!$car) {
    echo json_encode(['error' => 'السيارة غير موجودة']);
    exit;
}

// جلب التقنيات المرتبطة بهذه السيارة (من جدول car_technologies)
$tech_ids = [];
$sql_tech = "SELECT tech_id FROM car_technologies WHERE car_id = ?";
$stmt_tech = prepared_query($conn, $sql_tech, 'i', [$car_id]);
if ($stmt_tech) {
    $result_tech = mysqli_stmt_get_result($stmt_tech);
    while ($row = mysqli_fetch_assoc($result_tech)) {
        $tech_ids[] = $row['tech_id'];
    }
}
$car['tech_ids'] = $tech_ids;

// إرسال البيانات كـ JSON
echo json_encode($car);
?>