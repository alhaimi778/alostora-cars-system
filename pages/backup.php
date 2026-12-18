<?php
// pages/backup.php - إنشاء نسخة احتياطية وتنزيلها
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

if (!isLoggedIn() || $_SESSION['role'] != 'مدير') {
    redirect('../index.php');
}

// تصدير قاعدة البيانات
$tables = array();
$result = mysqli_query($conn, "SHOW TABLES");
while ($row = mysqli_fetch_row($result)) {
    $tables[] = $row[0];
}

$sql_content = "-- نسخة احتياطية من قاعدة بيانات carshowroomdb\n";
$sql_content .= "-- تاريخ: " . date('Y-m-d H:i:s') . "\n\n";

foreach ($tables as $table) {
    // هيكل الجدول
    $create = mysqli_fetch_row(mysqli_query($conn, "SHOW CREATE TABLE $table"));
    $sql_content .= "\n\n" . $create[1] . ";\n\n";

    // بيانات الجدول
    $rows = mysqli_query($conn, "SELECT * FROM $table");
    $num_fields = mysqli_num_fields($rows);
    while ($row = mysqli_fetch_row($rows)) {
        $sql_content .= "INSERT INTO $table VALUES (";
        for ($j = 0; $j < $num_fields; $j++) {
            $row[$j] = addslashes($row[$j]);
            $row[$j] = str_replace("\n", "\\n", $row[$j]);
            $sql_content .= '"' . $row[$j] . '"';
            if ($j < ($num_fields - 1)) $sql_content .= ',';
        }
        $sql_content .= ");\n";
    }
    $sql_content .= "\n";
}

// تسجيل النشاط
logActivity($conn, $_SESSION['user_id'], 'نسخ احتياطي', 'تم إنشاء نسخة احتياطية لقاعدة البيانات');

// إرسال الملف للمتصفح
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="backup_' . date('Y-m-d_H-i-s') . '.sql"');
echo $sql_content;
exit;