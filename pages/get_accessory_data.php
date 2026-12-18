<?php
// pages/get_accessory_data.php - جلب بيانات الإكسسوار للتعديل
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'غير مصرح']);
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['error' => 'معرف الإكسسوار غير صحيح']);
    exit;
}

$acc_id = intval($_GET['id']);

$sql = "SELECT * FROM accessories WHERE acc_id = ?";
$stmt = prepared_query($conn, $sql, 'i', [$acc_id]);
$result = mysqli_stmt_get_result($stmt);
$accessory = mysqli_fetch_assoc($result);

if (!$accessory) {
    echo json_encode(['error' => 'الإكسسوار غير موجود']);
    exit;
}

echo json_encode($accessory);
?>