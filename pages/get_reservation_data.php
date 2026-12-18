<?php
// pages/get_reservation_data.php - جلب بيانات الحجز للتعديل والعرض
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'غير مصرح']);
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['error' => 'معرف الحجز غير صحيح']);
    exit;
}

$res_id = intval($_GET['id']);

$sql = "SELECT r.*, c.brand, c.model 
        FROM reservations r 
        JOIN cars c ON r.car_id = c.car_id 
        WHERE r.res_id = ?";
$stmt = prepared_query($conn, $sql, 'i', [$res_id]);
$result = mysqli_stmt_get_result($stmt);
$reservation = mysqli_fetch_assoc($result);

if (!$reservation) {
    echo json_encode(['error' => 'الحجز غير موجود']);
    exit;
}

$reservation['car_name'] = $reservation['brand'] . ' ' . $reservation['model'];

echo json_encode($reservation);
?>