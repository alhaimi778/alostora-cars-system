<?php
// pages/accessories.php - إدارة الإكسسوارات مع مودال إضافة وتعديل
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

if (!isLoggedIn()) {
    redirect('../index.php');
}

// ===== معالجة إضافة إكسسوار =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_accessory'])) {
    $car_id = intval($_POST['car_id']);
    $name = sanitize($_POST['name']);
    $price = floatval($_POST['price']);
    $qty = intval($_POST['qty']);
    $category = sanitize($_POST['category']);
    $description = sanitize($_POST['description']);

    if (empty($name) || $price <= 0 || $car_id <= 0) {
        displayAlert('يرجى ملء جميع الحقول المطلوبة', 'error');
        redirect('accessories.php');
    }

    $sql = "INSERT INTO accessories (car_id, name, price, qty, category, description) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = prepared_query($conn, $sql, 'isdiss', [$car_id, $name, $price, $qty, $category, $description]);
    if ($stmt) {
        logActivity($conn, $_SESSION['user_id'], 'إضافة إكسسوار', "تم إضافة إكسسوار $name");
        displayAlert('تم إضافة الإكسسوار', 'success');
    } else {
        displayAlert('حدث خطأ', 'error');
    }
    redirect('accessories.php');
}

// ===== معالجة تعديل إكسسوار =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_accessory'])) {
    $acc_id = intval($_POST['acc_id']);
    $car_id = intval($_POST['car_id']);
    $name = sanitize($_POST['name']);
    $price = floatval($_POST['price']);
    $qty = intval($_POST['qty']);
    $category = sanitize($_POST['category']);
    $description = sanitize($_POST['description']);

    $sql = "UPDATE accessories SET car_id=?, name=?, price=?, qty=?, category=?, description=? WHERE acc_id=?";
    $stmt = prepared_query($conn, $sql, 'isdissi', [$car_id, $name, $price, $qty, $category, $description, $acc_id]);
    if ($stmt) {
        logActivity($conn, $_SESSION['user_id'], 'تعديل إكسسوار', "تم تعديل إكسسوار $name");
        displayAlert('تم تعديل الإكسسوار', 'success');
    } else {
        displayAlert('حدث خطأ', 'error');
    }
    redirect('accessories.php');
}

// ===== معالجة حذف إكسسوار =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_accessory'])) {
    $acc_id = intval($_POST['acc_id']);
    $sql = "DELETE FROM accessories WHERE acc_id=?";
    $stmt = prepared_query($conn, $sql, 'i', [$acc_id]);
    if ($stmt) {
        logActivity($conn, $_SESSION['user_id'], 'حذف إكسسوار', "تم حذف إكسسوار رقم $acc_id");
        displayAlert('تم الحذف', 'success');
    } else {
        displayAlert('حدث خطأ', 'error');
    }
    redirect('accessories.php');
}

// ===== جلب جميع الإكسسوارات مع اسم السيارة =====
$sql = "SELECT a.*, c.brand, c.model 
        FROM accessories a 
        JOIN cars c ON a.car_id = c.car_id 
        ORDER BY a.acc_id DESC";
$result = mysqli_query($conn, $sql);

// ===== جلب السيارات للقائمة المنسدلة =====
$cars = mysqli_query($conn, "SELECT car_id, brand, model FROM cars ORDER BY brand, model");

$pageTitle = 'الإكسسوارات';
include '../Includes/header.php';
include '../Includes/sidebar.php';
?>

<style>
.modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    display: none;
    justify-content: center;
    align-items: center;
    z-index: 9999;
    backdrop-filter: blur(3px);
}
.modal-content {
    background: #ffffff;
    border-radius: 12px;
    padding: 25px 30px;
    width: 90%;
    max-width: 650px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    animation: modalSlide 0.3s ease;
}
@keyframes modalSlide {
    from { transform: translateY(-30px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}
.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #e5e7eb;
    padding-bottom: 15px;
    margin-bottom: 15px;
}
.modal-header h3 { margin: 0; font-size: 22px; color: white; }
.modal-close { background: none; border: none; font-size: 28px; cursor: pointer; color: #6b7280; }
.modal-close:hover { color: #dc2626; }
.modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding-top: 15px;
    border-top: 1px solid #e5e7eb;
    margin-top: 15px;
}
</style>

<div class="content">
    <button class="mobile-menu-btn" onclick="toggleSidebar()">☰ القائمة</button>

    <div class="content-header">
        <h1>🛠️ إدارة الإكسسوارات</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo getInitials($_SESSION['full_name']); ?></div>
            <div><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
        </div>
    </div>

    <?php echo getAlert(); ?>

    <div class="card">
        <div class="card-header">
            <h2>📋 قائمة الإكسسوارات</h2>
            <button class="btn btn-success" onclick="openAddModal()">➕ إضافة إكسسوار</button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>م</th>
                            <th>السيارة</th>
                            <th>الاسم</th>
                            <th>السعر</th>
                            <th>الكمية</th>
                            <th>التصنيف</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result) == 0): ?>
                            <tr><td colspan="7" class="empty-state">لا توجد إكسسوارات</td></tr>
                        <?php else: $i=1; while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?php echo $i++; ?></td>
                                <td><?php echo $row['brand'] . ' ' . $row['model']; ?></td>
                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                <td><?php echo formatCurrency($row['price']); ?></td>
                                <td><?php echo $row['qty']; ?></td>
                                <td><?php echo $row['category'] ?? '---'; ?></td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick="openEditModal(<?php echo $row['acc_id']; ?>)">✏️</button>
                                    <form method="post" style="display:inline;">
                                        <input type="hidden" name="delete_accessory" value="1">
                                        <input type="hidden" name="acc_id" value="<?php echo $row['acc_id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('حذف الإكسسوار؟')">🗑️</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ===== مودال الإضافة ===== -->
<div id="addModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>➕ إضافة إكسسوار جديد</h3>
            <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form method="post" id="addForm">
                <input type="hidden" name="add_accessory" value="1">
                <div class="form-grid">
                    <div class="form-group">
                        <label>السيارة </label>
                        <select name="car_id" class="form-control" required>
                            <option value="">اختر سيارة</option>
                            <?php mysqli_data_seek($cars, 0); while ($c = mysqli_fetch_assoc($cars)): ?>
                                <option value="<?php echo $c['car_id']; ?>"><?php echo $c['brand'] . ' ' . $c['model']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>اسم الإكسسوار </label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>السعر </label>
                        <input type="number" step="0.01" name="price" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>الكمية</label>
                        <input type="number" name="qty" class="form-control" value="1" min="1">
                    </div>
                    <div class="form-group">
                        <label>التصنيف</label>
                        <select name="category" class="form-control">
                            <option value="">اختر</option>
                            <option value="ديكور">ديكور</option>
                            <option value="أمان">أمان</option>
                            <option value="راحة">راحة</option>
                            <option value="أداء">أداء</option>
                        </select>
                    </div>
                    <div class="form-group full-width">
                        <label>الوصف</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')">إلغاء</button>
                    <button type="submit" class="btn btn-success">💾 حفظ</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ===== مودال التعديل ===== -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>✏️ تعديل إكسسوار</h3>
            <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form method="post" id="editForm">
                <input type="hidden" name="edit_accessory" value="1">
                <input type="hidden" name="acc_id" id="edit_acc_id">
                <div class="form-grid">
                    <div class="form-group">
                        <label>السيارة </label>
                        <select name="car_id" id="edit_car_id" class="form-control" required>
                            <option value="">اختر سيارة</option>
                            <?php mysqli_data_seek($cars, 0); while ($c = mysqli_fetch_assoc($cars)): ?>
                                <option value="<?php echo $c['car_id']; ?>"><?php echo $c['brand'] . ' ' . $c['model']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>اسم الإكسسوار </label>
                        <input type="text" name="name" id="edit_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>السعر </label>
                        <input type="number" step="0.01" name="price" id="edit_price" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>الكمية</label>
                        <input type="number" name="qty" id="edit_qty" class="form-control" min="1">
                    </div>
                    <div class="form-group">
                        <label>التصنيف</label>
                        <select name="category" id="edit_category" class="form-control">
                            <option value="">اختر</option>
                            <option value="ديكور">ديكور</option>
                            <option value="أمان">أمان</option>
                            <option value="راحة">راحة</option>
                            <option value="أداء">أداء</option>
                        </select>
                    </div>
                    <div class="form-group full-width">
                        <label>الوصف</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">إلغاء</button>
                    <button type="submit" class="btn btn-primary">💾 تحديث</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// ===== فتح مودال الإضافة =====
function openAddModal() {
    document.getElementById('addModal').style.display = 'flex';
    document.getElementById('addForm').reset();
}

// ===== فتح مودال التعديل =====
function openEditModal(acc_id) {
    fetch('get_accessory_data.php?id=' + acc_id)
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                alert('خطأ: ' + data.error);
                return;
            }
            document.getElementById('edit_acc_id').value = data.acc_id;
            document.getElementById('edit_car_id').value = data.car_id;
            document.getElementById('edit_name').value = data.name;
            document.getElementById('edit_price').value = data.price;
            document.getElementById('edit_qty').value = data.qty;
            document.getElementById('edit_category').value = data.category || '';
            document.getElementById('edit_description').value = data.description || '';
            document.getElementById('editModal').style.display = 'flex';
        })
        .catch(error => {
            console.error(error);
            alert('خطأ في جلب بيانات الإكسسوار.');
        });
}

// ===== إغلاق المودال =====
function closeModal(id) {
    document.getElementById(id).style.display = 'none';
}

// ===== إغلاق المودال عند النقر خارج المحتوى =====
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}
</script>

<?php include '../Includes/footer.php'; ?>