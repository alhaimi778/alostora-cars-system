<?php
// pages/cars.php - إدارة السيارات مع محرك بحث ذكي في حقول الإدخال (كل حقل مستقل)
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

if (!isLoggedIn()) {
    redirect('../index.php');
}

// ===== معالج AJAX للاقتراحات الذكية =====
if (isset($_GET['ajax']) && $_GET['ajax'] == 'search_cars') {
    header('Content-Type: application/json; charset=utf-8');
    $keyword = trim($_GET['q'] ?? '');
    $field   = $_GET['field'] ?? '';

    $allowed = ['brand','model','color','vin_number','engine_capacity','transmission','fuel_type','category','country'];
    if (!in_array($field, $allowed) || mb_strlen($keyword) < 1) {
        echo json_encode([]);
        exit;
    }

    $like  = '%' . $keyword . '%';
    $stmt  = prepared_query($conn, "SELECT DISTINCT $field AS value FROM cars WHERE $field LIKE ? ORDER BY $field LIMIT 10", 's', [$like]);
    $response = [];
    if ($stmt) {
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $response[] = ['value' => $row['value']];
        }
        $stmt->close();
    }
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

// 1. معالجة الحفظ (بدون تغيير)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_car'])) {
    $car_id = isset($_POST['car_id']) ? intval($_POST['car_id']) : 0;
    
    $brand = sanitize($_POST['brand']);
    $model = sanitize($_POST['model']);
    $year = intval($_POST['year']);
    $color = sanitize($_POST['color']);
    $price = floatval($_POST['price']);
    $status = sanitize($_POST['status']);
    $vin_number = sanitize($_POST['vin_number']);
    
    $engine_capacity = sanitize($_POST['engine_capacity']);
    $transmission = sanitize($_POST['transmission']);
    $fuel_type = sanitize($_POST['fuel_type']);
    $mileage = intval($_POST['mileage']);
    $condition_type = sanitize($_POST['condition_type']);
    $description = sanitize($_POST['description']);
    $category = sanitize($_POST['category']);
    $doors = intval($_POST['doors']);
    $seats = intval($_POST['seats']);
    $country = sanitize($_POST['country']);

    $deleted_images = isset($_POST['deleted_images']) ? explode(',', $_POST['deleted_images']) : [];
    if (!empty($deleted_images)) {
        foreach ($deleted_images as $img_name) {
            if (!empty($img_name)) {
                $conn->query("DELETE FROM car_images WHERE image_path = '$img_name' AND car_id = $car_id");
                if (file_exists('../uploads/cars/' . $img_name)) unlink('../uploads/cars/' . $img_name);
            }
        }
    }

    $image_name_main = null;
    $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $upload_dir = '../uploads/cars/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

    if ($car_id > 0) {
        $stmt_img = prepared_query($conn, "SELECT image_path FROM car_images WHERE car_id = ? AND is_main = 1 LIMIT 1", 'i', [$car_id]);
        $old_main_img = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_img))['image_path'] ?? null;
        
        if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
            $i = 0;
            foreach ($_FILES['images']['name'] as $key => $name) {
                if ($_FILES['images']['error'][$key] == 0) {
                    $file_ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                    if (in_array($file_ext, $allowed_ext)) {
                        $new_img_name = time() . '_' . rand(1000, 9999) . '_' . $i . '.' . $file_ext;
                        if (move_uploaded_file($_FILES['images']['tmp_name'][$key], $upload_dir . $new_img_name)) {
                            $is_main = ($i == 0) ? 1 : 0;
                            prepared_query($conn, "INSERT INTO car_images (car_id, image_path, is_main) VALUES (?, ?, ?)", 'isi', [$car_id, $new_img_name, $is_main]);
                            if ($is_main == 1) {
                                $conn->query("UPDATE car_images SET is_main = 0 WHERE car_id = $car_id AND image_path != '$new_img_name'");
                                $conn->query("UPDATE cars SET image = '$new_img_name' WHERE car_id = $car_id");
                                $image_name_main = $new_img_name;
                            }
                            $i++;
                        }
                    }
                }
            }
        }
        $image_name_main = $image_name_main ?? $old_main_img;
    } else {
        if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
            $i = 0;
            foreach ($_FILES['images']['name'] as $key => $name) {
                if ($_FILES['images']['error'][$key] == 0) {
                    $file_ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                    if (in_array($file_ext, $allowed_ext)) {
                        $new_img_name = time() . '_' . rand(1000, 9999) . '_' . $i . '.' . $file_ext;
                        if (move_uploaded_file($_FILES['images']['tmp_name'][$key], $upload_dir . $new_img_name)) {
                            if ($i == 0) $image_name_main = $new_img_name;
                            $i++;
                        }
                    }
                }
            }
        }
    }

    if ($car_id > 0) {
        $update_sql = "UPDATE cars SET brand=?, model=?, year=?, color=?, price=?, status=?, vin_number=?, 
                       engine_capacity=?, transmission=?, fuel_type=?, mileage=?, condition_type=?, description=?, 
                       category=?, doors=?, seats=?, country=?, image=? 
                       WHERE car_id=?";
        $params = [$brand, $model, $year, $color, (string)$price, $status, $vin_number, $engine_capacity, $transmission, $fuel_type, $mileage, $condition_type, $description, $category, $doors, $seats, $country, $image_name_main, $car_id];
        $types  = "ssisssssssisssiissi"; 
        $stmt   = prepared_query($conn, $update_sql, $types, $params);
        $new_id = $car_id;
    } else {
        $insert_sql = "INSERT INTO cars (brand, model, year, color, price, status, vin_number, engine_capacity, transmission, fuel_type, mileage, condition_type, description, category, doors, seats, country, image) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $params = [$brand, $model, $year, $color, (string)$price, $status, $vin_number, $engine_capacity, $transmission, $fuel_type, $mileage, $condition_type, $description, $category, $doors, $seats, $country, $image_name_main];
        $types  = "ssisssssssisssiiss"; 
        $stmt   = prepared_query($conn, $insert_sql, $types, $params);
        $new_id = mysqli_insert_id($conn);
    }

    if ($car_id == 0 && $new_id > 0 && isset($_FILES['images'])) {
        $i = 0;
        foreach ($_FILES['images']['name'] as $key => $name) {
            if ($_FILES['images']['error'][$key] == 0) {
                $file_ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                if (in_array($file_ext, $allowed_ext)) {
                    $new_img_name = time() . '_' . rand(1000, 9999) . '_' . $i . '.' . $file_ext;
                    if (move_uploaded_file($_FILES['images']['tmp_name'][$key], $upload_dir . $new_img_name)) {
                        $is_main = ($i == 0) ? 1 : 0;
                        prepared_query($conn, "INSERT INTO car_images (car_id, image_path, is_main) VALUES (?, ?, ?)", 'isi', [$new_id, $new_img_name, $is_main]);
                        $i++;
                    }
                }
            }
        }
    }

    if ($stmt || $car_id > 0) {
        logActivity($conn, $_SESSION['user_id'], ($car_id > 0 ? 'تعديل سيارة' : 'إضافة سيارة'), "معرف السيارة: " . $new_id);
        displayAlert('تم حفظ بيانات السيارة والصور بنجاح', 'success');
    } else {
        displayAlert('حدث خطأ أثناء الحفظ', 'error');
    }
    redirect('cars.php');
    exit();
}

// 2. حذف سيارة (بدون تغيير)
if (isset($_GET['delete'])) {
    $car_id = intval($_GET['delete']);
    if ($car_id > 0) {
        $check_res = prepared_query($conn, "SELECT COUNT(*) as count FROM reservations WHERE car_id = ?", 'i', [$car_id]);
        $row = mysqli_fetch_assoc($check_res);
        if ($row['count'] > 0) {
            displayAlert('❌ لا يمكن حذف السيارة لارتباطها بحجوزات.', 'error');
        } else {
            $img_q = $conn->query("SELECT image_path FROM car_images WHERE car_id = $car_id");
            while ($img = mysqli_fetch_assoc($img_q)) {
                if (file_exists('../uploads/cars/' . $img['image_path'])) unlink('../uploads/cars/' . $img['image_path']);
            }
            $conn->query("DELETE FROM car_images WHERE car_id = $car_id");
            $delete_sql = "DELETE FROM cars WHERE car_id = ?";
            $stmt = prepared_query($conn, $delete_sql, 'i', [$car_id]);
            if ($stmt) {
                logActivity($conn, $_SESSION['user_id'], 'حذف سيارة', "تم حذف السيارة رقم $car_id");
                displayAlert('✅ تم حذف السيارة وجميع صورها.', 'success');
            } else {
                displayAlert('حدث خطأ أثناء الحذف.', 'error');
            }
        }
    }
    redirect('cars.php');
    exit();
}

// 3. البحث المتقدم (بدون تغيير)
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$where = "1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $search_terms = explode(' ', trim($search));
    $search_clean = [];
    foreach($search_terms as $term) {
        if(!empty($term)) $search_clean[] = '+' . $term . '*'; 
    }
    if(!empty($search_clean)) {
        $search_final = implode(' ', $search_clean);
        $where .= " AND MATCH(brand, model, vin_number, color, engine_capacity, transmission, fuel_type, category, country, description) AGAINST (? IN BOOLEAN MODE)";
        $params[] = $search_final;
        $types .= "s";
    }
}
if (!empty($status_filter)) {
    $where .= " AND status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

$count_sql = "SELECT COUNT(*) as total FROM cars WHERE $where";
$count_stmt = prepared_query($conn, $count_sql, $types, $params);
$total_rows = mysqli_fetch_assoc(mysqli_stmt_get_result($count_stmt))['total'];

$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = isset($_SESSION['items_per_page']) ? $_SESSION['items_per_page'] : 10;
$offset = ($page - 1) * $limit;

$sql = "SELECT * FROM cars WHERE $where ORDER BY car_id DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = prepared_query($conn, $sql, $types, $params);
$result = mysqli_stmt_get_result($stmt);

// AJAX للصور (بدون تغيير)
if (isset($_GET['ajax_get_images']) && isset($_GET['car_id'])) {
    $car_id = intval($_GET['car_id']);
    $images = [];
    $res = $conn->query("SELECT image_path as path, is_main FROM car_images WHERE car_id = $car_id ORDER BY is_main DESC");
    while ($row = mysqli_fetch_assoc($res)) {
        $images[] = $row;
    }
    echo json_encode($images);
    exit;
}

$pageTitle = 'مخزون السيارات';
include '../Includes/header.php';
include '../Includes/sidebar.php';
?>

<style>
/* ========== تنسيقات المودال والجدول كما هي ========== */
.custom-modal-backdrop { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5); z-index: 9999; align-items: center; justify-content: center; opacity: 0; transition: opacity 0.3s ease; }
.custom-modal-backdrop.show { display: flex; opacity: 1; }
.custom-modal-box { background: #ffffff; width: 95%; max-width: 900px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.2); transform: scale(0.95); transition: transform 0.3s ease; direction: rtl; overflow: hidden; max-height: 90vh; display: flex; flex-direction: column; }
.custom-modal-backdrop.show .custom-modal-box { transform: scale(1); }
.modal-header-custom { padding: 15px 20px; background: #f8f9fa; border-bottom: 1px solid #dee2e6; display: flex; justify-content: space-between; align-items: center; }
.modal-header-custom h2 { margin: 0; font-size: 1.2rem; font-weight: 700; color: #212529; }
.modal-close-btn { background: none; border: none; font-size: 24px; color: #6c757d; cursor: pointer; transition: 0.2s; }
.modal-close-btn:hover { color: #dc3545; transform: scale(1.1); }
.modal-body-custom { padding: 20px; flex: 1; overflow-y: auto; overflow-x: auto; max-height: calc(90vh - 140px); }
.modal-body-custom::-webkit-scrollbar { width: 8px; height: 8px; }
.modal-body-custom::-webkit-scrollbar-track { background: #f8f9fa; border-radius: 6px; }
.modal-body-custom::-webkit-scrollbar-thumb { background-color: #adb5bd; border-radius: 6px; border: 2px solid #f8f9fa; }
.modal-body-custom::-webkit-scrollbar-thumb:hover { background-color: #6c757d; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px; }
.form-row.four-col { grid-template-columns: 1fr 1fr 1fr 1fr; }
.form-row.full-width { grid-template-columns: 1fr; }
.form-group label { display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 0.9rem; }
.form-group input, .form-group select, .form-group textarea { width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 6px; font-size: 0.95rem; color: #212529; background-color: #fff; box-sizing: border-box; transition: 0.2s; }
.form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: #0d6efd; box-shadow: 0 0 0 0.2rem rgba(13,110,253,0.25); }
.form-group textarea { resize: vertical; min-height: 80px; }
.image-upload-wrapper { border: 2px dashed #ced4da; padding: 15px; border-radius: 8px; background: #f8f9fa; text-align: center; transition: 0.3s; }
.image-upload-wrapper:hover { border-color: #0d6efd; background: #e9ecef; }
.image-upload-wrapper input[type="file"] { width: 100%; cursor: pointer; }
.gallery-preview { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 15px; padding: 10px; background: #fff; border-radius: 6px; border: 1px solid #e9ecef; min-height: 60px; }
.thumbnail-item { position: relative; width: 80px; height: 60px; border-radius: 6px; overflow: hidden; border: 1px solid #dee2e6; }
.thumbnail-item img { width: 100%; height: 100%; object-fit: cover; }
.thumbnail-item .close-thumb { position: absolute; top: -3px; left: -3px; background: #dc3545; color: white; width: 18px; height: 18px; border-radius: 50%; text-align: center; line-height: 16px; font-size: 12px; cursor: pointer; border: 1px solid white; transition: 0.2s; }
.thumbnail-item .close-thumb:hover { background: #bb2d3b; }
.thumbnail-item .main-badge { position: absolute; bottom: 0; right: 0; background: #0d6efd; color: white; font-size: 10px; padding: 2px 6px; border-radius: 4px 0 0 0; }
.modal-footer-custom { padding: 15px 20px; background: #f8f9fa; border-top: 1px solid #dee2e6; display: flex; justify-content: flex-end; gap: 10px; }
.btn-modal-save { background: #198754; color: white; padding: 8px 25px; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; transition: 0.2s; }
.btn-modal-save:hover { background: #157347; }
.btn-modal-cancel { background: #6c757d; color: white; padding: 8px 25px; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; transition: 0.2s; }
.btn-modal-cancel:hover { background: #5a6268; }

/* ========== تنسيقات الاقتراحات الذكية الجديدة ========== */
.smart-suggestions {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: #fff;
    border: 1px solid #e0e0e0;
    border-top: none;
    border-radius: 0 0 12px 12px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.12);
    z-index: 1000;
    max-height: 200px;
    overflow-y: auto;
    display: none;
}
.smart-suggestions.active { display: block; }
.suggestion-item {
    padding: 10px 16px;
    cursor: pointer;
    border-bottom: 1px solid #f5f5f5;
    transition: 0.15s;
}
.suggestion-item:hover, .suggestion-item.active { background: #f0f7ff; }
.suggestion-item mark { background: #fff176; padding: 1px 3px; border-radius: 3px; }
.position-relative { position: relative; }
</style>

<div class="content">
    <div class="content-header">
        <h1>مخزون السيارات</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo getInitials($_SESSION['full_name']); ?></div>
            <div><?php echo $_SESSION['full_name']; ?></div>
        </div>
    </div>

    <?php echo getAlert(); ?>

    <div class="card shadow-sm">
        <div class="card-header bg-white border-bottom">
            <h5 class="mb-0 fw-bold">قائمة السيارات</h5>
            <button class="btn btn-success" onclick="openCarModal()">➕ إضافة سيارة</button>
        </div>
        <div class="card-body p-0">
            <!-- نموذج البحث (بدون تغيير) -->
            <form method="get" class="p-3 border-bottom bg-light d-flex flex-wrap gap-3 align-items-center">
                <div class="flex-grow-1" style="min-width: 250px;">
                    <input type="text" name="search" class="form-control" placeholder="🔍 بحث متقدم" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <select name="status" class="form-select" style="width: 150px;">
                        <option value="">جميع الحالات</option>
                        <option value="Available" <?php echo $status_filter == 'Available' ? 'selected' : ''; ?>>متوفر</option>
                        <option value="Reserved" <?php echo $status_filter == 'Reserved' ? 'selected' : ''; ?>>محجوز</option>
                        <option value="Sold" <?php echo $status_filter == 'Sold' ? 'selected' : ''; ?>>مباع</option>
                    </select>
                    <button type="submit" class="btn btn-primary">بحث</button>
                    <a href="cars.php" class="btn btn-outline-secondary">إعادة تعيين</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th style="width: 100px;">الصورة</th>
                            <th>الماركة / الموديل</th>
                            <th>السنة</th>
                            <th>المحرك / القير</th>
                            <th>السعر</th>
                            <th>الحالة</th>
                            <th style="width: 120px;">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($total_rows == 0): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted">لا توجد سيارات تطابق بحثك</td></tr>
                        <?php else: $i = $offset + 1; while ($car = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td><?php echo $i++; ?></td>
                            <td>
                                <?php if (!empty($car['image'])): ?>
                                    <img src="../uploads/cars/<?php echo htmlspecialchars($car['image']); ?>" alt="Car" style="width: 60px; height: 40px; object-fit: cover; border-radius: 4px; border: 1px solid #dee2e6;">
                                <?php else: ?>
                                    <div style="width: 60px; height: 40px; background: #f8f9fa; text-align: center; line-height: 40px; border-radius: 4px; border: 1px solid #dee2e6;">🚗</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?></strong>
                                <div class="text-muted small">رقم الهيكل: <?php echo htmlspecialchars($car['vin_number']); ?></div>
                            </td>
                            <td><?php echo $car['year']; ?></td>
                            <td>
                                <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($car['engine_capacity']); ?></span>
                                <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($car['transmission']); ?></span>
                                <div class="text-muted small"><?php echo number_format($car['mileage']); ?> كم</div>
                            </td>
                            <td class="fw-bold"><?php echo formatCurrency($car['price']); ?></td>
                            <td>
                                <span class="badge bg-<?php echo ($car['status'] == 'Available' ? 'success' : ($car['status'] == 'Reserved' ? 'warning text-dark' : 'secondary')); ?>">
                                    <?php echo ($car['status'] == 'Available' ? 'متوفر' : ($car['status'] == 'Reserved' ? 'محجوز' : 'مباع')); ?>
                                </span>
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-warning" onclick="editCar(this)"
                                        data-id="<?php echo $car['car_id']; ?>"
                                        data-brand="<?php echo htmlspecialchars($car['brand']); ?>"
                                        data-model="<?php echo htmlspecialchars($car['model']); ?>"
                                        data-year="<?php echo $car['year']; ?>"
                                        data-color="<?php echo htmlspecialchars($car['color']); ?>"
                                        data-price="<?php echo $car['price']; ?>"
                                        data-vin="<?php echo htmlspecialchars($car['vin_number']); ?>"
                                        data-engine="<?php echo htmlspecialchars($car['engine_capacity']); ?>"
                                        data-transmission="<?php echo htmlspecialchars($car['transmission']); ?>"
                                        data-fuel="<?php echo htmlspecialchars($car['fuel_type']); ?>"
                                        data-mileage="<?php echo $car['mileage']; ?>"
                                        data-condition="<?php echo htmlspecialchars($car['condition_type']); ?>"
                                        data-desc="<?php echo htmlspecialchars($car['description']); ?>"
                                        data-category="<?php echo htmlspecialchars($car['category']); ?>"
                                        data-doors="<?php echo $car['doors']; ?>"
                                        data-seats="<?php echo $car['seats']; ?>"
                                        data-country="<?php echo htmlspecialchars($car['country']); ?>"
                                        data-status="<?php echo $car['status']; ?>">✏️</button>
                                <a href="?delete=<?php echo $car['car_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('هل أنت متأكد من حذف هذه السيارة؟')">🗑️</a>
                            </td>
                        </tr>
                        <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($total_rows > $limit): ?>
            <div class="p-3 border-top text-center">
                <nav aria-label="Page navigation">
                    <ul class="pagination justify-content-center mb-0">
                        <?php
                        $total_pages = ceil($total_rows / $limit);
                        for ($p = 1; $p <= $total_pages; $p++):
                        ?>
                        <li class="page-item <?php echo $p == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $p; ?>"><?php echo $p; ?></a>
                        </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ========== المودال (مع حاويات الاقتراحات) ========== -->
<div id="carModal" class="custom-modal-backdrop">
    <div class="custom-modal-box">
        <div class="modal-header-custom">
            <h2 id="modalTitle">➕ إضافة سيارة جديدة</h2>
            <button type="button" class="modal-close-btn" onclick="closeCarModal()">&times;</button>
        </div>
        <form method="post" action="cars.php" enctype="multipart/form-data">
            <div class="modal-body-custom">
                <input type="hidden" name="car_id" id="modal_car_id" value="0">
                <input type="hidden" name="deleted_images" id="deleted_images" value="">

                <!-- صف الماركة والموديل والسنة واللون -->
                <div class="form-row four-col">
                    <div class="form-group position-relative">
                        <label>الماركة *</label>
                        <input type="text" name="brand" id="modal_brand" class="form-control smart-input" required placeholder="مثال: Toyota" autocomplete="off" data-field="brand">
                        <div class="smart-suggestions" id="brandSuggestions"></div>
                    </div>
                    <div class="form-group position-relative">
                        <label>الموديل *</label>
                        <input type="text" name="model" id="modal_model" class="form-control smart-input" required placeholder="مثال: Camry" autocomplete="off" data-field="model">
                        <div class="smart-suggestions" id="modelSuggestions"></div>
                    </div>
                    <div class="form-group">
                        <label>السنة *</label>
                        <input type="number" name="year" id="modal_year" required min="1900" max="2030">
                    </div>
                    <div class="form-group position-relative">
                        <label>اللون</label>
                        <input type="text" name="color" id="modal_color" class="form-control smart-input" placeholder="مثال: أبيض" autocomplete="off" data-field="color">
                        <div class="smart-suggestions" id="colorSuggestions"></div>
                    </div>
                </div>

                <!-- صف رقم الهيكل والسعر والحالة والفئة -->
                <div class="form-row four-col">
                    <div class="form-group position-relative">
                        <label>رقم الهيكل (VIN)</label>
                        <input type="text" name="vin_number" id="modal_vin" class="form-control smart-input" placeholder="أدخل رقم الهيكل" autocomplete="off" data-field="vin_number">
                        <div class="smart-suggestions" id="vinSuggestions"></div>
                    </div>
                    <div class="form-group">
                        <label>السعر *</label>
                        <input type="number" step="0.01" name="price" id="modal_price" required placeholder="0.00">
                    </div>
                    <div class="form-group">
                        <label>الحالة *</label>
                        <select name="status" id="modal_status" required>
                            <option value="Available">متوفر</option>
                            <option value="Reserved">محجوز</option>
                            <option value="Sold">مباع</option>
                        </select>
                    </div>
                    <div class="form-group position-relative">
                        <label>الفئة</label>
                        <input type="text" name="category" id="modal_category" class="form-control smart-input" placeholder="مثال: سيدان، SUV" autocomplete="off" data-field="category">
                        <div class="smart-suggestions" id="categorySuggestions"></div>
                    </div>
                </div>

                <!-- صف المحرك والقير والوقود والبلد -->
                <div class="form-row four-col">
                    <div class="form-group position-relative">
                        <label>سعة المحرك</label>
                        <input type="text" name="engine_capacity" id="modal_engine" class="form-control smart-input" placeholder="مثال: 2.0L" autocomplete="off" data-field="engine_capacity">
                        <div class="smart-suggestions" id="engineSuggestions"></div>
                    </div>
                    <div class="form-group">
                        <label>ناقل الحركة</label>
                        <select name="transmission" id="modal_transmission">
                            <option value="">اختر</option>
                            <option value="أوتوماتيك">أوتوماتيك</option>
                            <option value="يدوي">يدوي</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>نوع الوقود</label>
                        <select name="fuel_type" id="modal_fuel">
                            <option value="">اختر</option>
                            <option value="بنزين">بنزين</option>
                            <option value="ديزل">ديزل</option>
                            <option value="كهربائي">كهربائي</option>
                            <option value="هجين">هجين</option>
                        </select>
                    </div>
                    <div class="form-group position-relative">
                        <label>بلد الصنع</label>
                        <input type="text" name="country" id="modal_country" class="form-control smart-input" placeholder="مثال: اليابان، ألمانيا" autocomplete="off" data-field="country">
                        <div class="smart-suggestions" id="countrySuggestions"></div>
                    </div>
                </div>

                <!-- باقي الحقول (بدون تغيير) -->
                <div class="form-row four-col">
                    <div class="form-group"><label>عدد الكيلومترات</label><input type="number" name="mileage" id="modal_mileage" placeholder="0"></div>
                    <div class="form-group"><label>حالة السيارة المادية</label><select name="condition_type" id="modal_condition"><option value="">اختر</option><option value="جديدة">جديدة</option><option value="مستعملة">مستعملة</option></select></div>
                    <div class="form-group"><label>عدد الأبواب</label><input type="number" name="doors" id="modal_doors" placeholder="4" min="2" max="6"></div>
                    <div class="form-group"><label>عدد المقاعد</label><input type="number" name="seats" id="modal_seats" placeholder="5" min="2" max="10"></div>
                </div>

                <!-- تحميل الصور والوصف (بدون تغيير) -->
                <div class="form-row full-width">
                    <div class="form-group">
                        <label>معرض الصور (اختياري)</label>
                        <div class="image-upload-wrapper">
                            <input type="file" name="images[]" multiple accept="image/*" onchange="previewFiles(this)">
                            <small class="text-muted mt-2 d-block">أول صورة يتم رفعها ستكون الصورة الرئيسية.</small>
                        </div>
                        <div class="gallery-preview" id="galleryPreview"></div>
                    </div>
                </div>
                <div class="form-row full-width">
                    <div class="form-group">
                        <label>وصف تفصيلي للسيارة</label>
                        <textarea name="description" id="modal_desc" class="form-control" placeholder="أضف وصفاً تفصيلياً..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer-custom">
                <button type="submit" name="save_car" class="btn-modal-save">💾 حفظ السيارة</button>
                <button type="button" class="btn-modal-cancel" onclick="closeCarModal()">إلغاء</button>
            </div>
        </form>
    </div>
</div>

<script>
// ========== دوال المودال والصور (بدون تغيير) ==========
function openCarModal() {
    document.getElementById('modalTitle').innerText = '➕ إضافة سيارة جديدة';
    document.getElementById('modal_car_id').value = '0';
    document.getElementById('modal_brand').value = '';
    document.getElementById('modal_model').value = '';
    document.getElementById('modal_year').value = new Date().getFullYear();
    document.getElementById('modal_color').value = '';
    document.getElementById('modal_vin').value = '';
    document.getElementById('modal_price').value = '';
    document.getElementById('modal_status').value = 'Available';
    document.getElementById('modal_category').value = '';
    document.getElementById('modal_engine').value = '';
    document.getElementById('modal_transmission').value = '';
    document.getElementById('modal_fuel').value = '';
    document.getElementById('modal_country').value = '';
    document.getElementById('modal_mileage').value = '';
    document.getElementById('modal_condition').value = '';
    document.getElementById('modal_doors').value = '';
    document.getElementById('modal_seats').value = '';
    document.getElementById('modal_desc').value = '';
    document.getElementById('deleted_images').value = '';
    document.getElementById('galleryPreview').innerHTML = '';
    document.querySelector('input[name="images[]"]').value = '';
    // إخفاء جميع الاقتراحات
    document.querySelectorAll('.smart-suggestions').forEach(el => el.classList.remove('active'));
    backdropShow();
}

function editCar(button) {
    document.getElementById('modalTitle').innerText = '✏️ تعديل بيانات السيارة';
    document.getElementById('modal_car_id').value = button.getAttribute('data-id');
    document.getElementById('modal_brand').value = button.getAttribute('data-brand');
    document.getElementById('modal_model').value = button.getAttribute('data-model');
    document.getElementById('modal_year').value = button.getAttribute('data-year');
    document.getElementById('modal_color').value = button.getAttribute('data-color');
    document.getElementById('modal_vin').value = button.getAttribute('data-vin');
    document.getElementById('modal_price').value = button.getAttribute('data-price');
    document.getElementById('modal_status').value = button.getAttribute('data-status');
    document.getElementById('modal_category').value = button.getAttribute('data-category');
    document.getElementById('modal_engine').value = button.getAttribute('data-engine');
    document.getElementById('modal_transmission').value = button.getAttribute('data-transmission');
    document.getElementById('modal_fuel').value = button.getAttribute('data-fuel');
    document.getElementById('modal_country').value = button.getAttribute('data-country');
    document.getElementById('modal_mileage').value = button.getAttribute('data-mileage');
    document.getElementById('modal_condition').value = button.getAttribute('data-condition');
    document.getElementById('modal_doors').value = button.getAttribute('data-doors');
    document.getElementById('modal_seats').value = button.getAttribute('data-seats');
    document.getElementById('modal_desc').value = button.getAttribute('data-desc');
    document.getElementById('deleted_images').value = '';
    document.querySelector('input[name="images[]"]').value = '';

    const carId = button.getAttribute('data-id');
    const galleryPreview = document.getElementById('galleryPreview');
    galleryPreview.innerHTML = '<div class="text-center text-muted py-3"><i class="fas fa-spinner fa-spin"></i> جاري تحميل الصور...</div>';
    fetch(`?ajax_get_images=1&car_id=${carId}`).then(response => response.json()).then(images => {
        galleryPreview.innerHTML = '';
        if (images.length > 0) {
            images.forEach((img) => {
                const thumb = document.createElement('div');
                thumb.className = 'thumbnail-item';
                thumb.innerHTML = `<img src="../uploads/cars/${img.path}" alt="Car Image"> ${img.is_main == 1 ? '<span class="main-badge">رئيسية</span>' : ''} <span class="close-thumb" onclick="removeExistingImage(this, '${img.path}')">×</span>`;
                galleryPreview.appendChild(thumb);
            });
        } else {
            galleryPreview.innerHTML = '<div class="text-muted text-center w-100 py-3">لا توجد صور لهذه السيارة</div>';
        }
    }).catch(error => {
        galleryPreview.innerHTML = '<div class="text-danger text-center w-100 py-3">حدث خطأ في تحميل الصور</div>';
    });

    document.querySelectorAll('.smart-suggestions').forEach(el => el.classList.remove('active'));
    backdropShow();
}

function backdropShow() { const backdrop = document.getElementById('carModal'); backdrop.style.display = 'flex'; setTimeout(() => backdrop.classList.add('show'), 10); }
function closeCarModal() { const backdrop = document.getElementById('carModal'); backdrop.classList.remove('show'); setTimeout(() => backdrop.style.display = 'none', 300); }
window.onclick = function(event) { const backdrop = document.getElementById('carModal'); if (event.target === backdrop) { closeCarModal(); } }

function previewFiles(input) {
    const galleryPreview = document.getElementById('galleryPreview');
    if (galleryPreview.innerText.includes('لا توجد') || galleryPreview.innerHTML.includes('جاري تحميل')) galleryPreview.innerHTML = '';
    if (input.files) {
        Array.from(input.files).forEach(file => {
            const reader = new FileReader();
            reader.onload = function(e) {
                const thumb = document.createElement('div');
                thumb.className = 'thumbnail-item';
                thumb.innerHTML = `<img src="${e.target.result}" alt="Preview"> <span class="close-thumb" onclick="removeNewImage(this)">×</span>`;
                galleryPreview.appendChild(thumb);
            };
            reader.readAsDataURL(file);
        });
    }
}
function removeNewImage(element) { element.parentElement.remove(); const preview = document.getElementById('galleryPreview'); if (preview.children.length === 0) preview.innerHTML = '<div class="text-muted text-center w-100 py-3">لا توجد صور</div>'; }
function removeExistingImage(element, imagePath) { const parent = element.parentElement; const deletedInput = document.getElementById('deleted_images'); let currentVal = deletedInput.value; deletedInput.value = currentVal === '' ? imagePath : currentVal + ',' + imagePath; parent.remove(); }

// ========== محرك البحث الذكي (جديد) ==========
let activeSuggestionContext = null;
let activeSuggestionIndex = -1;
const searchTimers = {};

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.smart-input').forEach(input => {
        const field = input.getAttribute('data-field');
        const suggestionsDiv = document.getElementById(field + 'Suggestions');
        if (!suggestionsDiv) return;

        input.addEventListener('input', function() {
            const query = this.value.trim();
            clearTimeout(searchTimers[field]);
            if (!query) { suggestionsDiv.classList.remove('active'); return; }
            searchTimers[field] = setTimeout(() => fetchSuggestions(query, field, suggestionsDiv, input), 300);
        });

        input.addEventListener('keydown', handleSuggestionKeyboard);

        input.addEventListener('blur', () => setTimeout(() => {
            if (!suggestionsDiv.contains(document.activeElement)) suggestionsDiv.classList.remove('active');
        }, 150));

        suggestionsDiv.addEventListener('mousedown', e => e.preventDefault());
    });
});

function fetchSuggestions(query, field, suggestionsDiv, input) {
    fetch(`cars.php?ajax=search_cars&field=${field}&q=${encodeURIComponent(query)}`)
        .then(r => r.json())
        .then(data => {
            if (!data.length) { suggestionsDiv.classList.remove('active'); suggestionsDiv.innerHTML = ''; return; }
            activeSuggestionContext = { input, suggestionsDiv, field };
            activeSuggestionIndex = -1;
            suggestionsDiv.innerHTML = data.map((item, i) => 
                `<div class="suggestion-item" data-index="${i}" data-value="${escapeHtml(item.value)}"
                     onmousedown="selectSuggestion(this)" onmouseenter="setActiveSuggestion(${i})">
                     ${highlightMatch(item.value, query)}
                </div>`
            ).join('');
            suggestionsDiv.classList.add('active');
        });
}

function selectSuggestion(el) {
    if (!activeSuggestionContext) return;
    activeSuggestionContext.input.value = el.getAttribute('data-value');
    activeSuggestionContext.suggestionsDiv.classList.remove('active');
    activeSuggestionContext = null;
}

function setActiveSuggestion(idx) {
    if (!activeSuggestionContext) return;
    const items = activeSuggestionContext.suggestionsDiv.querySelectorAll('.suggestion-item');
    items.forEach(i => i.classList.remove('active'));
    if (idx >= 0 && idx < items.length) items[idx].classList.add('active');
    activeSuggestionIndex = idx;
}

function handleSuggestionKeyboard(e) {
    if (!activeSuggestionContext || !activeSuggestionContext.suggestionsDiv.classList.contains('active')) return;
    const items = activeSuggestionContext.suggestionsDiv.querySelectorAll('.suggestion-item');
    if (!items.length) return;
    if (e.key === 'ArrowDown') {
        e.preventDefault();
        activeSuggestionIndex = Math.min(activeSuggestionIndex + 1, items.length - 1);
        setActiveSuggestion(activeSuggestionIndex);
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        activeSuggestionIndex = Math.max(activeSuggestionIndex - 1, 0);
        setActiveSuggestion(activeSuggestionIndex);
    } else if (e.key === 'Enter' && activeSuggestionIndex >= 0) {
        e.preventDefault();
        selectSuggestion(items[activeSuggestionIndex]);
    } else if (e.key === 'Escape') {
        activeSuggestionContext.suggestionsDiv.classList.remove('active');
        activeSuggestionContext = null;
    }
}

function highlightMatch(text, query) {
    if (!query) return escapeHtml(text);
    const escaped = query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    return escapeHtml(text).replace(new RegExp(`(${escaped})`, 'gi'), '<mark>$1</mark>');
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>

<?php include '../Includes/footer.php'; ?>