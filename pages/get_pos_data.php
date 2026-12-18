<?php
// pages/get_pos_products.php - جلب المنتجات حسب النوع (AJAX)
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode([]);
    exit;
}

$type = $_GET['type'] ?? 'car';
$products = [];

if ($type == 'car') {
    $result = mysqli_query($conn, "SELECT car_id as id, CONCAT(brand, ' ', model) as name, price FROM cars WHERE status='Available'");
    while ($row = mysqli_fetch_assoc($result)) {
        $products[] = $row;
    }
} elseif ($type == 'accessory') {
    $result = mysqli_query($conn, "SELECT acc_id as id, name, price FROM accessories WHERE qty > 0");
    while ($row = mysqli_fetch_assoc($result)) {
        $products[] = $row;
    }
} elseif ($type == 'service') {
    $result = mysqli_query($conn, "SELECT service_id as id, name, price FROM services WHERE status='active'");
    while ($row = mysqli_fetch_assoc($result)) {
        $products[] = $row;
    }
}

echo json_encode($products);
?>