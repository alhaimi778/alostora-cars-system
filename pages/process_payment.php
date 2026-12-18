<?php
include '../Includes/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $invoice_id = $_POST['invoice_id'];
    $paid_amount = $_POST['paid_amount'];
    
    // تحديث جدول الفواتير (إضافة المبلغ المدفوع للرصيد السابق)
    $stmt = $conn->prepare("UPDATE invoices SET paid_amount = paid_amount + ? WHERE id = ?");
    $stmt->bind_param("di", $paid_amount, $invoice_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
}
?>