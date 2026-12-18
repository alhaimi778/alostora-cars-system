<?php
// includes/header.php - رأس الصفحة مع تطبيق الإعدادات
$site_name = get_site_name();
$theme = get_theme();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? $site_name; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../pages/style.css">

    <style>
        /* تطبيق الثيم من الإعدادات */
        body.theme-<?php echo $theme; ?> {
            --bg-primary: <?php echo $theme == 'dark' ? '#1f2937' : '#ffffff'; ?>;
            --bg-secondary: <?php echo $theme == 'dark' ? '#111827' : '#f8fafc'; ?>;
            --text-primary: <?php echo $theme == 'dark' ? '#f9fafb' : '#1f2937'; ?>;
            --text-secondary: <?php echo $theme == 'dark' ? '#d1d5db' : '#4b5563'; ?>;
            --border-color: <?php echo $theme == 'dark' ? '#374151' : '#d1d5db'; ?>;
        }
    </style>
        <!-- <script src="../assets/js/main.js"></script> -->

</head>
<body class="theme-<?php echo $theme; ?>">
<div class="app-container">
    <!-- <script src="../assets/js/main.js"></script> -->
