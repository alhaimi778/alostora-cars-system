<?php
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'غير مصرح']);
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['error' => 'معرف الفاتورة غير صحيح']);
    exit;
}

$invoice_id = intval($_GET['id']);

$sql = "SELECT * FROM invoices WHERE invoice_id = ?";
$stmt = prepared_query($conn, $sql, 'i', [$invoice_id]);
$result = mysqli_stmt_get_result($stmt);
$invoice = mysqli_fetch_assoc($result);

if (!$invoice) {
    echo json_encode(['error' => 'الفاتورة غير موجودة']);
    exit;
}

$items = [];
$sql_items = "SELECT * FROM invoice_items WHERE invoice_id = ?";
$stmt_items = prepared_query($conn, $sql_items, 'i', [$invoice_id]);
$result_items = mysqli_stmt_get_result($stmt_items);
while ($row = mysqli_fetch_assoc($result_items)) {
    $items[] = $row;
}

$invoice['items'] = $items;

echo json_encode($invoice);
?>