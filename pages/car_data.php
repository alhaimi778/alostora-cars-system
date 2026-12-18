<?php
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

if (!isLoggedIn()) {
    redirect('../index.php');
}

$car_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$car = null;

if ($car_id > 0) {
    $stmt = prepared_query($conn, "SELECT * FROM cars WHERE car_id = ?", 'i', [$car_id]);
    $result = mysqli_stmt_get_result($stmt);
    $car = mysqli_fetch_assoc($result);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $brand = sanitize($_POST['brand']);
    $model = sanitize($_POST['model']);
    $year = intval($_POST['year']);
    $vin = sanitize($_POST['vin']);
    $color = sanitize($_POST['color']);
    $price = floatval($_POST['price']);
    $purchase_price = floatval($_POST['purchase_price']);
    $engine = sanitize($_POST['engine_type']);
    $transmission = sanitize($_POST['transmission']);
    $status = sanitize($_POST['status']);

    if ($car_id) {
        // تحديث
        $sql = "UPDATE cars SET brand=?, model=?, year=?, vin_number=?, color=?, price=?, purchase_price=?, engine_type=?, transmission=?, status=? WHERE car_id=?";
        $stmt = prepared_query($conn, $sql, 'ssisssdsssi', [$brand, $model, $year, $vin, $color, $price, $purchase_price, $engine, $transmission, $status, $car_id]);
        $msg = 'تم تحديث السيارة بنجاح';
    } else {
        // إضافة
        $sql = "INSERT INTO cars (brand, model, year, vin_number, color, price, purchase_price, engine_type, transmission, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = prepared_query($conn, $sql, 'ssissdssss', [$brand, $model, $year, $vin, $color, $price, $purchase_price, $engine, $transmission, $status]);
        $msg = 'تم إضافة السيارة بنجاح';
    }

    if ($stmt) {
        displayAlert($msg, 'success');
        redirect('cars.php');
    } else {
        displayAlert('حدث خطأ أثناء الحفظ', 'error');
    }
}

$pageTitle = $car ? 'تعديل سيارة' : 'إضافة سيارة';
include '../Includes/header.php';
include '../Includes/sidebar.php';
?>

<div class="content">
    <button class="mobile-menu-btn" onclick="toggleSidebar()">☰ القائمة</button>

    <div class="content-header">
        <h1><?php echo $pageTitle; ?></h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo getInitials($_SESSION['full_name']); ?></div>
            <div><?php echo $_SESSION['full_name']; ?></div>
        </div>
    </div>

    <?php echo getAlert(); ?>

    <div class="card">
        <div class="card-body">
            <form method="post">
                <div class="form-grid">
                    <div class="form-group">
                        <label>الماركة</label>
                        <input type="text" name="brand" class="form-control" required value="<?php echo $car['brand'] ?? ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>الموديل</label>
                        <input type="text" name="model" class="form-control" required value="<?php echo $car['model'] ?? ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>السنة</label>
                        <input type="number" name="year" class="form-control" required value="<?php echo $car['year'] ?? ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>رقم الهيكل (VIN)</label>
                        <input type="text" name="vin" class="form-control" required value="<?php echo $car['vin_number'] ?? ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>اللون</label>
                        <input type="text" name="color" class="form-control" value="<?php echo $car['color'] ?? ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>سعر البيع</label>
                        <input type="number" step="0.01" name="price" class="form-control" required value="<?php echo $car['price'] ?? ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>سعر الشراء</label>
                        <input type="number" step="0.01" name="purchase_price" class="form-control" required value="<?php echo $car['purchase_price'] ?? ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>نوع المحرك</label>
                        <input type="text" name="engine_type" class="form-control" value="<?php echo $car['engine_type'] ?? ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>ناقل الحركة</label>
                        <select name="transmission" class="form-control">
                            <option value="أوتوماتيك" <?php echo ($car['transmission']??'')=='أوتوماتيك'?'selected':''; ?>>أوتوماتيك</option>
                            <option value="يدوي" <?php echo ($car['transmission']??'')=='يدوي'?'selected':''; ?>>يدوي</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>الحالة</label>
                        <select name="status" class="form-control">
                            <option value="Available" <?php echo ($car['status']??'')=='Available'?'selected':''; ?>>متوفر</option>
                            <option value="Reserved" <?php echo ($car['status']??'')=='Reserved'?'selected':''; ?>>محجوز</option>
                            <option value="Sold" <?php echo ($car['status']??'')=='Sold'?'selected':''; ?>>مباع</option>
                        </select>
                    </div>
                </div>
                <div class="save-container">
                    <button type="submit" class="save-btn">💾 حفظ</button>
                    <a href="cars.php" class="back-btn">↩ رجوع</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../Includes/footer.php'; ?>