<?php
session_start();

// تضمين ملفات التكوين والوظائف
include 'Includes/db_config.php';
include 'Includes/functions.php';

// إنشاء رمز CSRF للحماية من هجمات تزوير الطلبات
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// جلب اسم الموقع مع قيمة افتراضية
$site_name = get_setting('site_name', 'مجمع ومعرض الأسطورة');

// جلب الفئات المتاحة للفلترة من جدول categories أو من جدول cars
$categories_query = "SELECT DISTINCT category FROM cars WHERE category IS NOT NULL AND category != ''";
$categories_result = mysqli_query($conn, $categories_query);

// جلب الشركات المصنعة (Brands) للفلترة
$brands_query = "SELECT DISTINCT brand FROM cars WHERE brand IS NOT NULL AND brand != ''";
$brands_result = mysqli_query($conn, $brands_query);

// معالجة البحث والفلترة
$search_keyword = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_category = isset($_GET['category']) ? trim($_GET['category']) : '';
$filter_brand = isset($_GET['brand']) ? trim($_GET['brand']) : '';

// بناء الاستعلام الديناميكي لجلب السيارات المتوفرة باستخدام Prepared Statements
$sql = "SELECT c.*, 
        (SELECT image_path FROM car_images WHERE car_id = c.car_id AND is_main = 1 LIMIT 1) as main_image 
        FROM cars c
        WHERE c.status='Available'";

$types = '';
$params = [];

if (!empty($search_keyword)) {
    $sql .= " AND (c.brand LIKE ? OR c.model LIKE ? OR c.vin_number LIKE ? OR c.color LIKE ?)";
    $like_keyword = '%' . $search_keyword . '%';
    $types .= 'ssss';
    array_push($params, $like_keyword, $like_keyword, $like_keyword, $like_keyword);
}

if (!empty($filter_category)) {
    $sql .= " AND c.category = ?";
    $types .= 's';
    $params[] = $filter_category;
}

if (!empty($filter_brand)) {
    $sql .= " AND c.brand = ?";
    $types .= 's';
    $params[] = $filter_brand;
}

$sql .= " ORDER BY c.car_id DESC LIMIT 8";

$stmt_cars = prepared_query($conn, $sql, $types ?: null, $params);
$featured_cars = mysqli_stmt_get_result($stmt_cars);

// معالجة نموذج الاتصال (محاكاة لإضافة عمق برمجي)
$message_status = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_contact'])) {
    $posted_token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $posted_token)) {
        $message_status = '<div class="alert error">طلب غير صالح، يرجى تحديث الصفحة والمحاولة مجدداً.</div>';
    } else {
        $name = htmlspecialchars(trim($_POST['name']));
        $phone = htmlspecialchars(trim($_POST['phone']));
        $message = htmlspecialchars(trim($_POST['message']));
        
        if (!empty($name) && !empty($phone) && !empty($message)) {
            // إدراج البيانات في جدول الإشعارات أو جدول خاص بالتواصل إذا توفر، أو المحاكاة الآمنة
            $stmt = $conn->prepare("INSERT INTO notifications (recipient_type, recipient_phone, message, channel, status) VALUES ('user', ?, ?, 'whatsapp', 'pending')");
            if ($stmt) {
                $full_msg = "رسالة جديدة من: $name - الجوال: $phone - النص: $message";
                $stmt->bind_param("ss", $phone, $full_msg);
                $stmt->execute();
                $stmt->close();
            }
            $message_status = '<div class="alert success">تم إرسال رسالتك بنجاح. سنتواصل معك قريباً!</div>';
        } else {
            $message_status = '<div class="alert error">يرجى تعبئة جميع الحقول المطلوبة.</div>';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="معرض الأسطورة للسيارات - وجهتك الأولى لشراء أحدث وأفضل السيارات بأسعار منافسة في اليمن.">
    <meta name="keywords" content="سيارات, معرض سيارات, الأسطورة, بيع سيارات, سيارات مستعملة, سيارات جديدة, صنعاء, اليمن">
    
    <title><?php echo htmlspecialchars($site_name); ?> | الرئيسية</title>

    <!-- الخطوط والأيقونات -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <!-- AOS Library للتأثيرات الحركية -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

    <style>
        /* ================= المتغيرات (تم التعديل ليتطابق مع الألوان الداكنة والذهبية) ================= */
        :root {
            --primary-color: #d4af37; /* اللون الذهبي الأسطوري */
            --primary-hover: #b89730;
            --bg-main: #0a0e17;
            --bg-secondary: #101827;
            --bg-accent: #1a233a;
            --text-light: #f8fafc;
            --text-muted: #94a3b8;
            --success-color: #22c55e;
            --border-color: #28324b;
            --transition: all 0.3s ease-in-out;
            --shadow-sm: 0 4px 6px rgba(0, 0, 0, 0.3);
            --shadow-md: 0 10px 25px rgba(0, 0, 0, 0.4);
            --shadow-lg: 0 20px 40px rgba(0, 0, 0, 0.6);
            --border-radius: 12px;
        }

        /* ================= الإعدادات الأساسية ================= */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Cairo', sans-serif;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            background-color: var(--bg-main);
            color: var(--text-light);
            overflow-x: hidden;
            line-height: 1.6;
        }

        /* شريط التقدم */
        .progress-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: transparent;
            z-index: 9999;
        }
        .progress-bar {
            height: 4px;
            background: var(--primary-color);
            width: 0%;
        }

        /* التحميل المسبق */
      /*  #preloader {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--bg-main);
            z-index: 10000;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .loader {
            width: 60px;
            height: 60px;
            border: 6px solid var(--border-color);
            border-top-color: var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }*/
        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        ::-webkit-scrollbar { width: 10px; }
        ::-webkit-scrollbar-track { background: var(--bg-main); }
        ::-webkit-scrollbar-thumb { background: var(--bg-accent); border-radius: 5px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--primary-color); }

        /* ================= HEADER & NAV (معدلة للثيم الذهبي) ================= */
        header {
            position: fixed;
            top: 0;
            right: 0;
            left: 0;
            height: 80px;
            background: rgba(10, 14, 23, 0.9);
            backdrop-filter: blur(12px);
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 5%;
            z-index: 1000;
            transition: var(--transition);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        header.scrolled {
            box-shadow: var(--shadow-md);
            height: 70px;
        }

        .logo {
            font-size: 28px;
            font-weight: 800;
            color: var(--text-light);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo i {
            color: var(--primary-color);
            font-size: 32px;
        }

        .logo span {
            color: var(--primary-color);
        }

        nav {
            display: flex;
            gap: 35px;
            align-items: center;
        }

        nav a {
            color: var(--text-light);
            text-decoration: none;
            font-size: 16px;
            font-weight: 600;
            transition: var(--transition);
            position: relative;
        }

        nav a:not(.login-btn)::after {
            content: '';
            position: absolute;
            bottom: -5px;
            right: 0;
            width: 0;
            height: 2px;
            background: var(--primary-color);
            transition: var(--transition);
        }

        nav a:not(.login-btn):hover::after {
            width: 100%;
        }

        nav a:hover {
            color: var(--primary-color);
        }

        .login-btn {
            background: var(--bg-accent);
            color: white !important;
            padding: 10px 28px;
            border-radius: 30px;
            display: flex;
            align-items: center;
            gap: 8px;
            border: 1px solid var(--border-color);
        }

        .login-btn:hover {
            background: var(--primary-color);
            border-color: var(--primary-color);
            color: var(--bg-main) !important;
        }

        .menu-toggle {
            display: none;
            font-size: 28px;
            color: var(--text-light);
            cursor: pointer;
        }

        /* ================= HERO SECTION ================= */
        .hero {
            position: relative;
            margin-top: 0;
            height: 100vh;
            min-height: 650px;
            display: flex;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 30px 5%;
            background: linear-gradient(
                to bottom,
                rgba(10, 14, 23, 0.7),
                rgba(10, 14, 23, 0.9)
            ),
            url('https://images.unsplash.com/photo-1617469767053-d3b523a0b982?q=80&w=1920') no-repeat center center/cover;
            background-attachment: fixed;
        }

        .hero::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 150px;
            background: linear-gradient(to top, var(--bg-main), transparent);
        }

        .hero-content {
            position: relative;
            z-index: 2;
            max-width: 900px;
            animation: fadeInDown 1s ease-out;
        }

        .hero h1 {
            font-size: clamp(36px, 5vw, 64px);
            font-weight: 900;
            margin-bottom: 25px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
            line-height: 1.2;
        }

        .hero h1 span {
            color: var(--primary-color);
        }

        .hero p {
            font-size: clamp(18px, 2vw, 22px);
            line-height: 1.8;
            color: var(--text-muted);
            margin-bottom: 40px;
            max-width: 700px;
            margin-inline: auto;
        }

        .offer-timer {
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(5px);
            padding: 15px 25px;
            border-radius: 50px;
            display: inline-flex;
            gap: 15px;
            margin-bottom: 30px;
            font-size: 18px;
            font-weight: 600;
            border: 1px solid rgba(212, 175, 55, 0.3);
        }
        .offer-timer span {
            background: var(--primary-color);
            padding: 5px 12px;
            border-radius: 30px;
            color: var(--bg-main);
        }

        .hero-buttons {
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 15px 40px;
            border-radius: 50px;
            font-size: 18px;
            font-weight: 700;
            text-decoration: none;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            border: none;
        }

        .btn-primary {
            background: var(--primary-color);
            color: var(--bg-main);
            box-shadow: 0 4px 15px rgba(212, 175, 55, 0.4);
        }

        .btn-primary:hover {
            background: var(--primary-hover);
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(212, 175, 55, 0.5);
        }

        .btn-outline {
            border: 2px solid var(--primary-color);
            color: var(--primary-color);
            background: transparent;
        }

        .btn-outline:hover {
            background: var(--primary-color);
            color: var(--bg-main);
            transform: translateY(-5px);
        }

        /* ================= GENERAL SECTIONS ================= */
        .section {
            padding: 100px 5%;
            position: relative;
        }

        .section-header {
            text-align: center;
            margin-bottom: 60px;
        }

        .title {
            font-size: clamp(32px, 4vw, 42px);
            font-weight: 800;
            color: var(--text-light);
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
        }

        .title::after {
            content: '';
            position: absolute;
            width: 50%;
            height: 4px;
            background: var(--primary-color);
            bottom: -10px;
            left: 25%;
            border-radius: 2px;
        }

        .subtitle {
            color: var(--text-muted);
            font-size: 18px;
            margin-top: 20px;
        }

        /* ================= SEARCH & FILTER ================= */
        .search-filter {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            justify-content: center;
            margin-bottom: 40px;
            background: var(--bg-secondary);
            padding: 20px 30px;
            border-radius: var(--border-radius);
            border: 1px solid var(--border-color);
        }
        .search-filter input,
        .search-filter select {
            padding: 12px 20px;
            border-radius: 30px;
            background: var(--bg-main);
            border: 1px solid var(--border-color);
            color: var(--text-light);
            font-size: 16px;
            outline: none;
            transition: var(--transition);
        }
        .search-filter input:focus,
        .search-filter select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(212,175,55,0.2);
        }
        .search-filter input {
            width: 250px;
        }

        /* ================= CARS GRID ================= */
        .cars-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }

        .car-card {
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow-md);
            transition: var(--transition);
            border: 1px solid var(--border-color);
            position: relative;
            display: flex;
            flex-direction: column;
            cursor: pointer;
        }

        .car-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary-color);
        }

        .car-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            background: var(--success-color);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: bold;
            z-index: 2;
            box-shadow: var(--shadow-sm);
        }

        .car-img-wrapper {
            position: relative;
            overflow: hidden;
            height: 220px;
        }

        .car-img-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .car-card:hover .car-img-wrapper img {
            transform: scale(1.1);
        }

        .car-body {
            padding: 25px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .car-title {
            font-size: 22px;
            font-weight: 800;
            color: var(--text-light);
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .car-title i {
            color: var(--text-muted);
            transition: var(--transition);
        }
        .car-title i:hover {
            color: var(--primary-color);
            transform: scale(1.2);
        }

        .car-features {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border-color);
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--text-muted);
            font-size: 14px;
            font-weight: 600;
        }

        .feature-item i {
            color: var(--primary-color);
            width: 20px;
            text-align: center;
        }

        .car-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: auto;
        }

        .car-price {
            font-size: 26px;
            font-weight: 900;
            color: var(--primary-color);
            display: flex;
            flex-direction: column;
        }

        .car-price span {
            font-size: 14px;
            color: var(--text-muted);
            font-weight: normal;
        }

        .details-btn {
            background: var(--bg-accent);
            color: white;
            width: 45px;
            height: 45px;
            display: flex;
            justify-content: center;
            align-items: center;
            border-radius: 12px;
            text-decoration: none;
            transition: var(--transition);
            font-size: 20px;
            border: none;
            cursor: pointer;
        }

        .details-btn:hover {
            background: var(--primary-color);
            transform: rotate(-15deg) scale(1.1);
            color: var(--bg-main);
        }

        .empty-state {
            grid-column: 1 / -1;
            text-align: center;
            padding: 60px 20px;
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            border: 1px dashed var(--border-color);
        }

        .empty-state i {
            font-size: 60px;
            color: var(--text-muted);
            margin-bottom: 20px;
        }

        /* ================= MODAL (تم توسيعه ليشمل جميع التفاصيل) ================= */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(10, 14, 23, 0.9);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }
        .modal.active {
            display: flex;
        }
        .modal-content {
            background: var(--bg-secondary);
            max-width: 850px;
            width: 90%;
            border-radius: var(--border-radius);
            padding: 30px;
            position: relative;
            max-height: 90vh;
            overflow-y: auto;
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-lg);
        }
        .modal-close {
            position: absolute;
            top: 15px;
            left: 15px;
            background: var(--primary-color);
            border: none;
            color: var(--bg-main);
            width: 35px;
            height: 35px;
            border-radius: 50%;
            font-size: 18px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .modal-close:hover {
            transform: scale(1.1);
        }
        .modal-car-image {
            width: 100%;
            height: 280px;
            object-fit: cover;
            border-radius: 12px;
            margin-bottom: 15px;
            border: 1px solid var(--border-color);
        }
        /* تم توسيع شبكة التفاصيل لإظهار كافة الخانات */
        .modal-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin: 20px 0;
        }
        .modal-detail-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 15px;
            color: var(--text-muted);
        }
        .modal-detail-item i {
            color: var(--primary-color);
            width: 20px;
            text-align: center;
        }
        .modal-detail-item span {
            color: white;
            font-weight: bold;
        }
        .modal-actions {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }
        .modal-actions .btn {
            flex: 1;
            justify-content: center;
        }

        /* ================= STATS SECTION ================= */
        .stats-section {
            background: var(--bg-secondary);
            padding: 80px 5%;
            border-top: 1px solid var(--border-color);
            border-bottom: 1px solid var(--border-color);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            text-align: center;
        }

        .stat-item {
            padding: 30px 20px;
            background: var(--bg-main);
            border-radius: var(--border-radius);
            border: 1px solid var(--border-color);
            transition: var(--transition);
        }

        .stat-item:hover {
            transform: translateY(-10px);
            border-color: var(--primary-color);
            background: rgba(212, 175, 55, 0.05);
        }

        .stat-icon {
            font-size: 35px;
            color: var(--primary-color);
            margin-bottom: 15px;
        }

        .stat-number {
            font-size: 35px;
            font-weight: 900;
            margin-bottom: 5px;
        }

        .stat-text {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-muted);
        }

        /* ================= SERVICES ================= */
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 30px;
        }

        .service-card {
            background: var(--bg-secondary);
            padding: 40px 30px;
            border-radius: var(--border-radius);
            text-align: center;
            transition: var(--transition);
            border: 1px solid var(--border-color);
            position: relative;
            overflow: hidden;
            z-index: 1;
        }

        .service-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 0;
            background: var(--primary-color);
            z-index: -1;
            transition: var(--transition);
            opacity: 0.05;
        }

        .service-card:hover::before {
            height: 100%;
        }

        .service-card:hover {
            transform: translateY(-10px);
            border-color: var(--primary-color);
        }

        .service-icon {
            width: 70px;
            height: 70px;
            background: rgba(212, 175, 55, 0.1);
            color: var(--primary-color);
            font-size: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            margin: 0 auto 25px;
            transition: var(--transition);
        }

        .service-card:hover .service-icon {
            background: var(--primary-color);
            color: var(--bg-main);
            transform: scale(1.1) rotateY(180deg);
        }

        .service-card h3 {
            font-size: 22px;
            margin-bottom: 15px;
            color: var(--text-light);
        }

        .service-card p {
            color: var(--text-muted);
            line-height: 1.7;
        }

        /* ================= CONTACT ================= */
        .contact-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 50px;
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            overflow: hidden;
            border: 1px solid var(--border-color);
        }

        .contact-info {
            padding: 50px;
            background: linear-gradient(135deg, var(--bg-accent), var(--bg-main));
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .contact-info h3 {
            font-size: 28px;
            margin-bottom: 20px;
            color: var(--primary-color);
        }

        .contact-info p {
            color: var(--text-muted);
            margin-bottom: 40px;
            line-height: 1.8;
        }

        .contact-list {
            list-style: none;
        }

        .contact-list li {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            font-size: 18px;
            color: var(--text-light);
        }

        .contact-list i {
            width: 45px;
            height: 45px;
            background: rgba(212, 175, 55, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            color: var(--primary-color);
            font-size: 20px;
        }

        .contact-form-wrapper {
            padding: 50px;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        .alert.success { background: rgba(34, 197, 94, 0.1); color: var(--success-color); border: 1px solid var(--success-color); }
        .alert.error { background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid #ef4444; }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-control {
            width: 100%;
            padding: 16px 20px;
            background: var(--bg-main);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            color: var(--text-light);
            font-size: 16px;
            transition: var(--transition);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(212, 175, 55, 0.1);
        }

        textarea.form-control {
            height: 160px;
            resize: vertical;
        }

        .submit-btn {
            width: 100%;
            padding: 18px;
            background: var(--primary-color);
            color: var(--bg-main);
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
        }

        .submit-btn:hover {
            background: var(--primary-hover);
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
        }

        /* ================= FOOTER ================= */
        footer {
            background: #05080f;
            padding: 80px 5% 30px;
            border-top: 1px solid var(--border-color);
            position: relative;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 50px;
            margin-bottom: 60px;
        }

        .footer-about p {
            color: var(--text-muted);
            margin-top: 20px;
            line-height: 1.8;
            max-width: 400px;
        }

        .footer-title {
            font-size: 20px;
            color: white;
            margin-bottom: 25px;
            position: relative;
            padding-bottom: 10px;
        }

        .footer-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            right: 0;
            width: 40px;
            height: 3px;
            background: var(--primary-color);
            border-radius: 2px;
        }

        .footer-links {
            list-style: none;
        }

        .footer-links li {
            margin-bottom: 15px;
        }

        .footer-links a {
            color: var(--text-muted);
            text-decoration: none;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .footer-links a::before {
            content: '\f104';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            font-size: 12px;
            color: var(--primary-color);
            transition: var(--transition);
        }

        .footer-links a:hover {
            color: var(--primary-color);
            transform: translateX(-5px);
        }

        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }

        .social-links a {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--bg-secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-light);
            text-decoration: none;
            transition: var(--transition);
            border: 1px solid var(--border-color);
        }

        .social-links a:hover {
            background: var(--primary-color);
            border-color: var(--primary-color);
            transform: translateY(-5px);
            color: var(--bg-main);
        }

        .footer-bottom {
            text-align: center;
            padding-top: 30px;
            border-top: 1px solid var(--border-color);
            color: var(--text-muted);
            font-size: 15px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .footer-bottom .dev {
            color: #475569;
            font-size: 13px;
            letter-spacing: 1px;
        }

        /* ================= FLOATING BUTTONS ================= */
        .floating-whatsapp {
            position: fixed;
            bottom: 30px;
            left: 30px;
            width: 60px;
            height: 60px;
            background: #25D366;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 35px;
            color: white;
            text-decoration: none;
            box-shadow: 0 4px 15px rgba(37, 211, 102, 0.4);
            z-index: 999;
            transition: var(--transition);
            animation: pulse 2s infinite;
        }

        .floating-whatsapp:hover {
            transform: scale(1.1);
            background: #1ebc59;
        }

        .scroll-top {
            position: fixed;
            bottom: 100px;
            left: 35px;
            width: 50px;
            height: 50px;
            background: var(--bg-accent);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            cursor: pointer;
            z-index: 998;
            opacity: 0;
            visibility: hidden;
            transition: var(--transition);
            border: none;
            box-shadow: var(--shadow-md);
        }

        .scroll-top.show {
            opacity: 1;
            visibility: visible;
        }

        .scroll-top:hover {
            background: var(--primary-color);
            transform: translateY(-5px);
        }

        /* ================= ANIMATIONS ================= */
        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(37, 211, 102, 0.7); }
            70% { box-shadow: 0 0 0 15px rgba(37, 211, 102, 0); }
            100% { box-shadow: 0 0 0 0 rgba(37, 211, 102, 0); }
        }

        /* ================= RESPONSIVE ================= */
        @media (max-width: 992px) {
            .contact-container {
                grid-template-columns: 1fr;
            }
            .footer-grid {
                grid-template-columns: 1fr 1fr;
            }
            .hero h1 { font-size: 48px; }
        }

        @media (max-width: 768px) {
            header { padding: 15px 5%; }
            .menu-toggle { display: block; }
            nav {
                position: fixed;
                top: 80px;
                right: -100%;
                width: 100%;
                height: calc(100vh - 80px);
                background: var(--bg-secondary);
                flex-direction: column;
                justify-content: flex-start;
                padding-top: 40px;
                transition: var(--transition);
                box-shadow: -5px 0 15px rgba(0,0,0,0.5);
            }
            nav.active { right: 0; }
            nav a { font-size: 20px; width: 100%; text-align: center; padding: 15px 0; }
            .login-btn { margin-top: 20px; width: auto; }
            .hero { padding-top: 120px; }
            .hero-buttons { flex-direction: column; gap: 15px; }
            .btn { width: 100%; justify-content: center; }
            .footer-grid { grid-template-columns: 1fr; text-align: center; gap: 40px; }
            .footer-title::after { left: 50%; transform: translateX(-50%); }
            .social-links { justify-content: center; }
        }
    </style>
</head>
<body>

   
    <!-- شاشة التحميل -->
    <div id="preloader">
        <div class="loader"></div>
    </div>

    <!-- رأس الصفحة التنفيذي -->
    <header id="header">
        <a href="#" class="logo">
            <i class="fa-solid fa-crown"></i>
            <?php echo htmlspecialchars($site_name); ?> <span>الأسطورة</span>
        </a>
        <div class="menu-toggle" id="mobile-menu">
            <i class="fa-solid fa-bars"></i>
        </div>
        <nav id="nav-menu">
            <a href="#hero">الرئيسية</a>
            <a href="#cars">السيارات المتاحة</a>
            <a href="#stats">إحصائياتنا</a>
            <a href="#services">خدماتنا</a>
            <a href="#contact">اتصل بنا</a>
            <a href="pages/index.php" class="login-btn"><i class="fa-solid fa-user-lock"></i> دخول النظام</a>
        </nav>
    </header>

    <!-- قسم الهيرو الرئيسي -->
    <section class="hero" id="hero">
        <div class="hero-content" data-aos="fade-up">
            <div class="offer-timer">
                <i class="fa-solid fa-fire" style="color: var(--primary-color);"></i> عرض خاص لفترة محدودة <span>خصومات تصل إلى 10%</span>
            </div>
            <h1>اختر سيارة أحلامك من معرض <span><?php echo htmlspecialchars($site_name); ?></span></h1>
            <p>نقدم لك أرقى وأفضل السيارات الحديثة والمستعملة مع ضمان الجودة، الفحص الشامل، وتسهيلات الدفع المتاحة لجميع عملائنا.</p>
            <div class="hero-buttons">
                <a href="#cars" class="btn btn-primary"><i class="fa-solid fa-car"></i> استعرض السيارات</a>
                <a href="#contact" class="btn btn-outline"><i class="fa-solid fa-headset"></i> تواصل معنا</a>
            </div>
        </div>
    </section>

    <!-- قسم السيارات المعروضة -->
    <section class="section" id="cars">
        <div class="section-header" data-aos="fade-up">
            <h2 class="title">أحدث السيارات المتاحة</h2>
            <p class="subtitle">تصفح أحدث موديلات السيارات المتوفرة لدينا وجاهزة للتسليم الفوري</p>
        </div>

        <!-- شريط البحث والفلترة -->
        <form method="GET" action="#cars" class="search-filter" data-aos="fade-up">
            <input type="text" name="search" placeholder="ابحث برقم الهيكل، الماركة..." value="<?php echo htmlspecialchars($search_keyword); ?>">
            <select name="brand">
                <option value="">كل الماركات</option>
                <?php while($b = mysqli_fetch_assoc($brands_result)): ?>
                    <option value="<?php echo htmlspecialchars($b['brand']); ?>" <?php if($filter_brand == $b['brand']) echo 'selected'; ?>><?php echo htmlspecialchars($b['brand']); ?></option>
                <?php endwhile; ?>
            </select>
            <select name="category">
                <option value="">كل الفئات</option>
                <?php while($cat = mysqli_fetch_assoc($categories_result)): ?>
                    <option value="<?php echo htmlspecialchars($cat['category']); ?>" <?php if($filter_category == $cat['category']) echo 'selected'; ?>><?php echo htmlspecialchars($cat['category']); ?></option>
                <?php endwhile; ?>
            </select>
            <button type="submit" class="btn btn-primary" style="padding: 10px 25px; border-radius: 30px;"><i class="fa-solid fa-search"></i> بحث</button>
        </form>

        <div class="cars-grid">
            <?php if ($featured_cars && mysqli_num_rows($featured_cars) > 0): ?>
                <?php while($car = mysqli_fetch_assoc($featured_cars)): 
                    // جلب جميع صور السيارة لإضافتها للمودال
                    $gallery_sql = "SELECT image_path FROM car_images WHERE car_id = {$car['car_id']} ORDER BY is_main DESC LIMIT 5";
                    $gallery_res = mysqli_query($conn, $gallery_sql);
                    $gallery_paths = [];
                    while($g_img = mysqli_fetch_assoc($gallery_res)){
                        $gallery_paths[] = 'uploads/cars/' . $g_img['image_path'];
                    }
                    $gallery_json = json_encode($gallery_paths);
                ?>
                    <div class="car-card" data-aos="fade-up">
                        <span class="car-badge"><?php echo htmlspecialchars($car['condition_type']); ?></span>
                        <div class="car-img-wrapper">
                            <?php 
                                $car_img = !empty($car['main_image']) ? 'uploads/cars/' . $car['main_image'] : (!empty($car['image']) ? 'uploads/cars/' . $car['image'] : 'https://images.unsplash.com/photo-1552519507-da3b142c6e3d?q=80&w=800');
                            ?>
                            <img src="<?php echo htmlspecialchars($car_img); ?>" alt="<?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?>">
                        </div>
                        <div class="car-body">
                            <div class="car-title">
                                <span><?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?></span>
                                <div>
                                    <span style="font-size: 16px; color: var(--text-muted); margin-left: 10px;"><?php echo htmlspecialchars($car['year']); ?></span>
                                    <i class="fa-regular fa-heart"></i>
                                </div>
                            </div>
                            <div class="car-features">
                                <div class="feature-item"><i class="fa-solid fa-palette"></i> <?php echo htmlspecialchars($car['color'] ?? 'غير محدد'); ?></div>
                                <div class="feature-item"><i class="fa-solid fa-gear"></i> <?php echo htmlspecialchars($car['transmission'] ?? 'أوتوماتيك'); ?></div>
                                <div class="feature-item"><i class="fa-solid fa-barcode"></i> <?php echo htmlspecialchars($car['vin_number']); ?></div>
                                <div class="feature-item"><i class="fa-solid fa-car-side"></i> <?php echo htmlspecialchars($car['category']); ?></div>
                            </div>
                            <div class="car-footer">
                                <div class="car-price">
                                    <?php echo number_format($car['price'], 2); ?> ر.س
                                    <span>السعر شامل العرض</span>
                                </div>
                                <!-- تم إضافة سمات البيانات الجديدة ومعرض الصور -->
                                <button type="button" class="details-btn open-modal-btn" 
                                        data-brand="<?php echo htmlspecialchars($car['brand']); ?>"
                                        data-model="<?php echo htmlspecialchars($car['model']); ?>"
                                        data-year="<?php echo htmlspecialchars($car['year']); ?>"
                                        data-price="<?php echo number_format($car['price'], 2); ?>"
                                        data-color="<?php echo htmlspecialchars($car['color'] ?? 'غير محدد'); ?>"
                                        data-vin="<?php echo htmlspecialchars($car['vin_number']); ?>"
                                        data-img="<?php echo htmlspecialchars($car_img); ?>"
                                        data-desc="<?php echo htmlspecialchars($car['description'] ?? 'لا توجد تفاصيل إضافية متاحة حالياً.'); ?>"
                                        data-engine="<?php echo htmlspecialchars($car['engine_capacity'] ?? 'غير محدد'); ?>"
                                        data-transmission="<?php echo htmlspecialchars($car['transmission'] ?? 'غير محدد'); ?>"
                                        data-fuel="<?php echo htmlspecialchars($car['fuel_type'] ?? 'غير محدد'); ?>"
                                        data-mileage="<?php echo $car['mileage'] ?? '0'; ?>"
                                        data-doors="<?php echo $car['doors'] ?? '4'; ?>"
                                        data-seats="<?php echo $car['seats'] ?? '5'; ?>"
                                        data-country="<?php echo htmlspecialchars($car['country'] ?? 'غير محدد'); ?>"
                                        data-condition="<?php echo htmlspecialchars($car['condition_type'] ?? 'جديدة'); ?>"
                                        data-category="<?php echo htmlspecialchars($car['category'] ?? 'سيدان'); ?>"
                                        data-images='<?php echo htmlspecialchars($gallery_json); ?>'>
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state" data-aos="fade-up">
                    <i class="fa-solid fa-car-slash"></i>
                    <h3>عذراً، لا توجد سيارات مطابقة لبحثك حالياً</h3>
                    <p>يرجى تغيير خيارات البحث أو العودة لاحقاً للمزيد من التحديثات.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- نافذة تفاصيل السيارة المنبثقة Modal (موسعة مع جميع التفاصيل) -->
    <div class="modal" id="carModal">
        <div class="modal-content">
            <button class="modal-close" id="closeModalBtn"><i class="fa-solid fa-xmark"></i></button>
            <h2 id="modalCarTitle" style="margin-bottom: 20px; font-size: 26px; color: var(--primary-color);">تفاصيل السيارة</h2>
            
            <!-- الصورة الرئيسية -->
            <img src="" alt="" class="modal-car-image" id="modalCarImg">
            
            <!-- معرض الصور المصغر -->
            <div id="modalCarGallery" style="display:flex; flex-wrap:wrap; gap:10px; margin:10px 0;"></div>
            
            <p id="modalCarDesc" style="color: var(--text-muted); line-height: 1.8; margin-bottom: 15px;"></p>
            
            <div class="modal-details">
                <!-- الحقول الأساسية -->
                <div class="modal-detail-item"><i class="fa-solid fa-calendar"></i> سنة الصنع: <span id="modalCarYear" style="color:white; font-weight:bold;"></span></div>
                <div class="modal-detail-item"><i class="fa-solid fa-palette"></i> اللون: <span id="modalCarColor" style="color:white; font-weight:bold;"></span></div>
                <div class="modal-detail-item"><i class="fa-solid fa-barcode"></i> رقم الهيكل: <span id="modalCarVin" style="color:white; font-weight:bold;"></span></div>
                <div class="modal-detail-item"><i class="fa-solid fa-tag"></i> السعر: <span id="modalCarPrice" style="color:var(--primary-color); font-weight:bold;"></span></div>
                
                <!-- الحقول الجديدة (باقي المواصفات) -->
                <div class="modal-detail-item"><i class="fa-solid fa-car"></i> الماركة: <span id="modalCarBrand"></span></div>
                <div class="modal-detail-item"><i class="fa-solid fa-car-side"></i> الموديل: <span id="modalCarModel"></span></div>
                <div class="modal-detail-item"><i class="fa-solid fa-gears"></i> نوع القير: <span id="modalCarTransmission"></span></div>
                <div class="modal-detail-item"><i class="fa-solid fa-check-circle"></i> حالة السيارة: <span id="modalCarCondition"></span></div>
                <div class="modal-detail-item"><i class="fa-solid fa-engine"></i> سعة المحرك: <span id="modalCarEngine"></span></div>
                <div class="modal-detail-item"><i class="fa-solid fa-gas-pump"></i> نوع الوقود: <span id="modalCarFuel"></span></div>
                <div class="modal-detail-item"><i class="fa-solid fa-road"></i> عدد الكيلومترات: <span id="modalCarMileage"></span></div>
                <div class="modal-detail-item"><i class="fa-solid fa-door-open"></i> عدد الأبواب: <span id="modalCarDoors"></span></div>
                <div class="modal-detail-item"><i class="fa-solid fa-chair"></i> عدد المقاعد: <span id="modalCarSeats"></span></div>
                <div class="modal-detail-item"><i class="fa-solid fa-globe"></i> بلد الصنع: <span id="modalCarCountry"></span></div>
                <div class="modal-detail-item"><i class="fa-solid fa-tags"></i> الفئة: <span id="modalCarCategory"></span></div>
            </div>

            <div class="modal-actions">
                <!-- زر واتساب الموجود مع الرسالة التلقائية -->
                <a id="modalWhatsappBtn" href="#" class="btn btn-primary" style="flex:1; justify-content:center;" target="_blank"><i class="fa-brands fa-whatsapp"></i> تواصل للشراء</a>
            </div>
        </div>
    </div>

    <!-- قسم الإحصائيات -->
    <section class="stats-section" id="stats">
        <div class="stats-grid">
            <div class="stat-item" data-aos="zoom-in">
                <div class="stat-icon"><i class="fa-solid fa-shield-halved"></i></div>
                <div class="stat-number">100%</div>
                <div class="stat-text">ضمان الجودة</div>
            </div>
            <div class="stat-item" data-aos="zoom-in" data-aos-delay="100">
                <div class="stat-icon"><i class="fa-solid fa-users"></i></div>
                <div class="stat-number">1200+</div>
                <div class="stat-text">عميل سعيد</div>
            </div>
            <div class="stat-item" data-aos="zoom-in" data-aos-delay="200">
                <div class="stat-icon"><i class="fa-solid fa-award"></i></div>
                <div class="stat-number">10+</div>
                <div class="stat-text">سنوات من الخبرة</div>
            </div>
            <div class="stat-item" data-aos="zoom-in" data-aos-delay="300">
                <div class="stat-icon"><i class="fa-solid fa-handshake"></i></div>
                <div class="stat-number">500+</div>
                <div class="stat-text">سيارة تم بيعها</div>
            </div>
        </div>
    </section>

    <!-- قسم الخدمات -->
    <section class="section" id="services">
        <div class="section-header" data-aos="fade-up">
            <h2 class="title">خدماتنا المتميزة</h2>
            <p class="subtitle">نقدم باقة متكاملة من الخدمات لحل كافة احتياجاتك المرتبطة بالسيارات</p>
        </div>
        <div class="services-grid">
            <div class="service-card" data-aos="fade-up">
                <div class="service-icon"><i class="fa-solid fa-hand-holding-dollar"></i></div>
                <h3>بيع وشراء السيارات</h3>
                <p>نوفر أحدث الموديلات العالمية مع خيارات تقسيط ميسرة وتثمين عادل لسيارتك المستعملة.</p>
            </div>
            <div class="service-card" data-aos="fade-up" data-aos-delay="100">
                <div class="service-icon"><i class="fa-solid fa-file-invoice-dollar"></i></div>
                <h3>تمويل وتسهيلات</h3>
                <p>تعاون وثيق مع كبرى الجهات التمويلية لتسهيل إجراءات السداد والعروض المتاحة.</p>
            </div>
            <div class="service-card" data-aos="fade-up" data-aos-delay="200">
                <div class="service-icon"><i class="fa-solid fa-screwdriver-wrench"></i></div>
                <h3>صيانة وفحص شامل</h3>
                <p>مراكز متخصصة لفحص السيارات بدقة عالية وتقديم خدمات الصيانة السريعة بقطع غيار أصلية.</p>
            </div>
        </div>
    </section>

    <!-- قسم اتصل بنا -->
    <section class="section" id="contact" style="background: rgba(30, 41, 59, 0.5);">
        <div class="section-header" data-aos="fade-up">
            <h2 class="title">تواصل معنا</h2>
            <p class="subtitle">يسعدنا تواصلكم معنا والإجابة على كافة استفساراتكم على مدار الساعة</p>
        </div>
        <div class="contact-container" data-aos="fade-up">
            <div class="contact-info">
                <h3>معلومات الاتصال</h3>
                <p>نحن هنا لمساعدتك في اختيار السيارة المثالية وتوفير كافة الاستشارات التي تحتاجها.</p>
                <ul class="contact-list">
                    <li><i class="fa-solid fa-location-dot"></i> اليمن - صنعاء، شارع الزبيري</li>
                    <li><i class="fa-solid fa-phone"></i> +967 778 576 672</li>
                    <li><i class="fa-solid fa-envelope"></i> alialhaimi630@gmail.com</li>
                </ul>
            </div>
            <div class="contact-form-wrapper">
                <?php echo $message_status; ?>
                <form method="POST" action="">
                    <div class="form-group">
                        <input type="text" name="name" class="form-control" placeholder="الاسم الكامل" required>
                    </div>
                    <div class="form-group">
                        <input type="text" name="phone" class="form-control" placeholder="رقم الهاتف / الجوال" required>
                    </div>
                    <div class="form-group">
                        <textarea name="message" class="form-control" placeholder="اكتب رسالتك أو استفسارك هنا..." required></textarea>
                    </div>
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <button type="submit" name="submit_contact" class="submit-btn">
                        <i class="fa-solid fa-paper-plane"></i> إرسال الرسالة
                    </button>
                </form>
            </div>
        </div>
    </section>

    <!-- التذييل Footer -->
    <footer>
        <div class="footer-grid">
            <div class="footer-about">
                <a href="#" class="logo" style="font-size: 24px;">
                    <i class="fa-solid fa-car-burst"></i>
                    <?php echo htmlspecialchars($site_name); ?>
                </a>
                <p>الوجهة الأولى والموثوقة في اليمن لعشاق السيارات الفاخرة والجديدة، نوفر تجربة شراء متكاملة بكل شفافية واحترافية.</p>
                <div class="social-links">
                    <a href="#"><i class="fa-brands fa-facebook-f"></i></a>
                    <a href="#"><i class="fa-brands fa-whatsapp"></i></a>
                    <a href="#"><i class="fa-brands fa-telegram"></i></a>
                    <a href="#"><i class="fa-brands fa-instagram"></i></a>
                </div>
            </div>
            <div>
                <h3 class="footer-title">روابط سريعة</h3>
                <ul class="footer-links">
                    <li><a href="#hero">الرئيسية</a></li>
                    <li><a href="#cars">السيارات المتاحة</a></li>
                    <li><a href="#stats">إحصائياتنا</a></li>
                    <li><a href="#services">خدماتنا</a></li>
                </ul>
            </div>
            <div>
                <h3 class="footer-title">خدمات العملاء</h3>
                <ul class="footer-links">
                    <li><a href="#contact">الدعم الفني</a></li>
                    <li><a href="#contact">حجز سيارة</a></li>
                    <li><a href="login.php">تسجيل الدخول</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>جميع الحقوق محفوظة &copy; 2026 - <?php echo htmlspecialchars($site_name); ?></p>
            <span class="dev">  🐉PROGRAMMING BY DRAGON SOFTWARE  </span>
        </div>
    </footer>

    <!-- أزرار عائمة -->
    <a href="https://wa.me/967778576672" class="floating-whatsapp" target="_blank" title="تواصل عبر واتساب"><i class="fa-brands fa-whatsapp"></i></a>
    <button class="scroll-top" id="scrollTopBtn" title="العودة للأعلى"><i class="fa-solid fa-arrow-up"></i></button>

    <!-- مكتبة AOS والتفاعل البرمجي -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
      //  تفعيل AOS
        AOS.init({
            duration: 800,
            once: true
        });

        // شاشة التحميل
        window.addEventListener('load', function() {
            const preloader = document.getElementById('preloader');
            preloader.style.opacity = '0';
            setTimeout(() => {
                preloader.style.display = 'none';
            }, 500);
        });

        // شريط التقدم والتمرير للرأس
        window.onscroll = function() {
            let winScroll = document.body.scrollTop || document.documentElement.scrollTop;
            let height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
            let scrolled = (winScroll / height) * 100;
            document.getElementById("myBar").style.width = scrolled + "%";

            const header = document.getElementById('header');
            const scrollTopBtn = document.getElementById('scrollTopBtn');
            
            if (winScroll > 50) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }

            if (winScroll > 300) {
                scrollTopBtn.classList.add('show');
            } else {
                scrollTopBtn.classList.remove('show');
            }
        };

        document.getElementById('scrollTopBtn').addEventListener('click', function() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });

        // القائمة المتجاوبة للموبايل
        const mobileMenu = document.getElementById('mobile-menu');
        const navMenu = document.getElementById('nav-menu');

        mobileMenu.addEventListener('click', () => {
            navMenu.classList.toggle('active');
        });

        document.querySelectorAll('nav a').forEach(link => {
            link.addEventListener('click', () => {
                navMenu.classList.remove('active');
            });
        });

        // التعامل مع النافذة المنبثقة Modal للتفاصيل (تم تحديثه للتعامل مع الحقول الجديدة)
        const carModal = document.getElementById('carModal');
        const closeModalBtn = document.getElementById('closeModalBtn');
        const modalWhatsappBtn = document.getElementById('modalWhatsappBtn');

        document.querySelectorAll('.open-modal-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                // تعبئة البيانات الأساسية
                document.getElementById('modalCarTitle').innerText = this.getAttribute('data-brand') + ' ' + this.getAttribute('data-model');
                document.getElementById('modalCarImg').src = this.getAttribute('data-img');
                document.getElementById('modalCarDesc').innerText = this.getAttribute('data-desc');
                
                // تعبئة المواصفات الكاملة (الحقول الجديدة)
                document.getElementById('modalCarBrand').innerText = this.getAttribute('data-brand');
                document.getElementById('modalCarModel').innerText = this.getAttribute('data-model');
                document.getElementById('modalCarYear').innerText = this.getAttribute('data-year');
                document.getElementById('modalCarColor').innerText = this.getAttribute('data-color');
                document.getElementById('modalCarVin').innerText = this.getAttribute('data-vin');
                document.getElementById('modalCarPrice').innerText = this.getAttribute('data-price') + ' ر.س';
                document.getElementById('modalCarTransmission').innerText = this.getAttribute('data-transmission');
                document.getElementById('modalCarCondition').innerText = this.getAttribute('data-condition');
                document.getElementById('modalCarEngine').innerText = this.getAttribute('data-engine');
                document.getElementById('modalCarFuel').innerText = this.getAttribute('data-fuel');
                document.getElementById('modalCarMileage').innerText = this.getAttribute('data-mileage') + ' كم';
                document.getElementById('modalCarDoors').innerText = this.getAttribute('data-doors');
                document.getElementById('modalCarSeats').innerText = this.getAttribute('data-seats');
                document.getElementById('modalCarCountry').innerText = this.getAttribute('data-country');
                document.getElementById('modalCarCategory').innerText = this.getAttribute('data-category');

                // ----- بناء معرض الصور -----
                const galleryContainer = document.getElementById('modalCarGallery');
                galleryContainer.innerHTML = ''; // تنظيف المعرض القديم
                
                let galleryImages = [];
                try {
                    const raw = this.getAttribute('data-images');
                    if (raw) {
                        galleryImages = JSON.parse(raw);
                    }
                } catch (e) {
                    galleryImages = [];
                }

                if (galleryImages.length > 0) {
                    galleryImages.forEach((imgSrc, index) => {
                        const thumb = document.createElement('img');
                        thumb.src = imgSrc;
                        thumb.style.cssText = 'width: 70px; height: 50px; object-fit: cover; border-radius: 6px; cursor: pointer; border: 2px solid var(--border-color); transition: var(--transition);';
                        if (index === 0) {
                            thumb.style.borderColor = 'var(--primary-color)';
                        }
                        thumb.onclick = function() {
                            document.getElementById('modalCarImg').src = this.src;
                            document.querySelectorAll('#modalCarGallery img').forEach(img => img.style.borderColor = 'var(--border-color)');
                            this.style.borderColor = 'var(--primary-color)';
                        };
                        galleryContainer.appendChild(thumb);
                    });
                }

                // ----- ملء رسالة واتساب التلقائية -----
                const brand = this.getAttribute('data-brand');
                const model = this.getAttribute('data-model');
                const year = this.getAttribute('data-year');
                const msg = `أرغب في شراء سيارة ${brand} ${model} موديل ${year}.`;
                modalWhatsappBtn.href = `https://wa.me/967778576672?text=${encodeURIComponent(msg)}`;
                
                carModal.classList.add('active');
            });
        });

        function closeModalFunc() {
            carModal.classList.remove('active');
        }

        closeModalBtn.addEventListener('click', closeModalFunc);

        window.addEventListener('click', function(e) {
            if (e.target === carModal) {
                closeModalFunc();
            }
        });
    </script>
</body>
</html>