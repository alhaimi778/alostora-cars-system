<?php
// search_products.php - البحث عن المنتجات حسب النوع
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

if (!isLoggedIn()) {
    exit(json_encode(['error' => 'غير مصرح']));
}

$term = isset($_GET['term']) ? sanitize($_GET['term']) : '';
$type = isset($_GET['type']) ? sanitize($_GET['type']) : 'sales';

if (strlen($term) < 1) {
    echo json_encode([]);
    exit;
}

$results = [];

if ($type === 'sales') {
    // البحث في جدول المنتجات (للمبيعات)
    $sql = "SELECT id, name, price FROM products WHERE name LIKE ? LIMIT 10";
    $stmt = prepared_query($conn, $sql, 's', ["%$term%"]);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $results[] = [
            'id' => $row['id'],
            'label' => $row['name'] . ' (' . formatCurrency($row['price']) . ')',
            'value' => $row['name'],
            'price' => $row['price']
        ];
    }
} else {
    // البحث في جدول منتجات المشتريات
    $sql = "SELECT id, name, price FROM supplier_products WHERE name LIKE ? LIMIT 10";
    $stmt = prepared_query($conn, $sql, 's', ["%$term%"]);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $results[] = [
            'id' => $row['id'],
            'label' => $row['name'] . ' (' . formatCurrency($row['price']) . ')',
            'value' => $row['name'],
            'price' => $row['price']
        ];
    }
}

echo json_encode($results);
?>