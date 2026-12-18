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
    $result = mysqli_query($conn, "SELECT car_id as id, CONCAT(brand, ' ', model) as name, price FROM cars WHERE status='Available' ORDER BY brand");
    while ($row = mysqli_fetch_assoc($result)) {
        $products[] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'price' => $row['price']
        ];
    }
} elseif ($type == 'accessory') {
    $result = mysqli_query($conn, "SELECT acc_id as id, name, price FROM accessories WHERE qty > 0 ORDER BY name");
    while ($row = mysqli_fetch_assoc($result)) {
        $products[] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'price' => $row['price']
        ];
    }
} elseif ($type == 'service') {
    $result = mysqli_query($conn, "SELECT service_id as id, name, price FROM services WHERE status='active' ORDER BY name");
    while ($row = mysqli_fetch_assoc($result)) {
        $products[] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'price' => $row['price']
        ];
    }
}

echo json_encode($products);
?>