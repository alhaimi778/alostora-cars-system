<?php
// ajax/save_car.php
session_start();
include '../includes/db_config.php';
include '../includes/functions.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}

// استلام البيانات
$car_id = intval($_POST['car_id']);
$brand = sanitize($_POST['brand']);
$model = sanitize($_POST['model']);
$year = intval($_POST['year']);
$color = sanitize($_POST['color']);
$purchase_price = floatval($_POST['purchase_price']);
$selling_price = floatval($_POST['selling_price']);
$status = sanitize($_POST['status']);
$category = sanitize($_POST['category']);
$vin_number = sanitize($_POST['vin_number']);

// تحقق من سعر البيع
if ($selling_price < $purchase_price) {
    echo json_encode(['success' => false, 'message' => 'سعر البيع لا يمكن أن يكون أقل من سعر الشراء']);
    exit;
}

if ($car_id == 0) {
    // إضافة جديدة
    $sql = "INSERT INTO cars (brand, model, year, color, price, purchase_price, status, category, vin_number) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $types = "ssisddsss";
    $params = [$brand, $model, $year, $color, $selling_price, $purchase_price, $status, $category, $vin_number];
} else {
    // تعديل
    $sql = "UPDATE cars SET brand=?, model=?, year=?, color=?, price=?, purchase_price=?, status=?, category=?, vin_number=? 
            WHERE car_id=?";
    $types = "ssisddsssi";
    $params = [$brand, $model, $year, $color, $selling_price, $purchase_price, $status, $category, $vin_number, $car_id];
}

$stmt = prepared_query($conn, $sql, $types, $params);
if ($stmt) {
    // تسجيل النشاط
    $action = ($car_id == 0) ? 'إضافة سيارة' : 'تعديل سيارة';
    logActivity($conn, $_SESSION['user_id'], $action, "السيارة: $brand $model");
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'فشل الحفظ في قاعدة البيانات']);
}
?>