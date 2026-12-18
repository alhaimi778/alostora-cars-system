<?php
// ajax/get_car.php
session_start();
include '../includes/db_config.php';
include '../includes/functions.php';

if (!isset($_GET['id']) || !isLoggedIn()) {
    echo json_encode(['success' => false]);
    exit;
}

$id = intval($_GET['id']);
$sql = "SELECT * FROM cars WHERE car_id = ?";
$stmt = prepared_query($conn, $sql, 'i', [$id]);
$result = mysqli_stmt_get_result($stmt);
if ($row = mysqli_fetch_assoc($result)) {
    echo json_encode(['success' => true, 'data' => $row]);
} else {
    echo json_encode(['success' => false]);
}
?>