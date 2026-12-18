<?php
// pages/get_recipients.php - جلب المستلمين للقائمة المنسدلة
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode([]);
    exit;
}

$type = $_GET['type'] ?? '';
$data = [];

if ($type == 'customer') {
    $res = mysqli_query($conn, "SELECT customer_id as id, full_name as name, phone, telegram_id FROM customers WHERE status='active'");
    while ($row = mysqli_fetch_assoc($res)) {
        $data[] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'phone' => $row['phone'],
            'telegram_id' => $row['telegram_id']
        ];
    }
} elseif ($type == 'user') {
    $res = mysqli_query($conn, "SELECT user_id as id, full_name as name, phone, telegram_id FROM users WHERE status='نشط'");
    while ($row = mysqli_fetch_assoc($res)) {
        $data[] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'phone' => $row['phone'],
            'telegram_id' => $row['telegram_id']
        ];
    }
}

echo json_encode($data);
?>