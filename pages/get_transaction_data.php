<?php
// pages/get_transaction_data.php - جلب بيانات المعاملة للتعديل
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'غير مصرح']);
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['error' => 'معرف غير صحيح']);
    exit;
}

$trans_id = intval($_GET['id']);

$sql = "SELECT * FROM accounting_transactions WHERE trans_id = ?";
$stmt = prepared_query($conn, $sql, 'i', [$trans_id]);
$result = mysqli_stmt_get_result($stmt);
$transaction = mysqli_fetch_assoc($result);

if (!$transaction) {
    echo json_encode(['error' => 'المعاملة غير موجودة']);
    exit;
}

echo json_encode($transaction);
?>