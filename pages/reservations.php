<?php
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

if (!isLoggedIn()) {
    redirect('../index.php');
}

// ==========================================
// 1. معالجة العمليات (إضافة، تعديل، حذف، إنهاء)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // إضافة حجز
    if (isset($_POST['add_reservation'])) {
        prepared_query($conn, "INSERT INTO reservations (customer_name, car_id, deposit, res_date, end_date, status) VALUES (?, ?, ?, ?, ?, ?)", 
                'sidsss', [$_POST['customer_name'], $_POST['car_id'], $_POST['deposit'], $_POST['res_date'], $_POST['end_date'], $_POST['status']]);
        mysqli_query($conn, "UPDATE cars SET status='Reserved' WHERE car_id = " . intval($_POST['car_id']));
        displayAlert('تم الإضافة بنجاح', 'success');
    }
    // تعديل حجز
    if (isset($_POST['edit_reservation'])) {
        prepared_query($conn, "UPDATE reservations SET customer_name=?, car_id=?, deposit=?, res_date=?, end_date=?, status=? WHERE res_id=?", 
                'sidsssi', [$_POST['customer_name'], $_POST['car_id'], $_POST['deposit'], $_POST['res_date'], $_POST['end_date'], $_POST['status'], $_POST['res_id']]);
        displayAlert('تم التعديل بنجاح', 'success');
    }
    redirect('reservations.php');
}

// حذف حجز
if (isset($_GET['delete'])) {
    prepared_query($conn, "DELETE FROM reservations WHERE res_id = ?", 'i', [intval($_GET['delete'])]);
    redirect('reservations.php');
}

// إنهاء حجز (تغيير الحالة وإتاحة السيارة)
if (isset($_GET['complete'])) {
    $res_id = intval($_GET['complete']);
    $res = mysqli_fetch_assoc(mysqli_query($conn, "SELECT car_id FROM reservations WHERE res_id = $res_id"));
    mysqli_query($conn, "UPDATE reservations SET status='مكتمل' WHERE res_id = $res_id");
    if ($res) mysqli_query($conn, "UPDATE cars SET status='Available' WHERE car_id = " . $res['car_id']);
    redirect('reservations.php');
}

// جلب البيانات للعرض
$result = mysqli_query($conn, "SELECT r.*, c.brand, c.model FROM reservations r LEFT JOIN cars c ON r.car_id = c.car_id ORDER BY r.res_id DESC");
$cars_query = mysqli_query($conn, "SELECT car_id, brand, model FROM cars WHERE status IN ('Available', 'Reserved')");

$pageTitle = 'إدارة الحجوزات';
include '../Includes/header.php';
include '../Includes/sidebar.php';
?>

<div class="content">
    <!-- زر القائمة الجانبية (نفس تصميم الرئيسية) -->
    <button class="mobile-menu-btn" onclick="toggleSidebar()">☰ القائمة</button>

    <!-- ترويسة الصفحة ومعلومات المستخدم -->
    <div class="content-header">
        <h1>📅 إدارة الحجوزات</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo getInitials($_SESSION['full_name'] ?? 'مستخدم'); ?></div>
            <div>
                <div style="font-weight:600;"><?php echo $_SESSION['full_name'] ?? 'مستخدم غير معروف'; ?></div>
                <div style="font-size:12px; color:#6b7280;"><?php echo $_SESSION['role'] ?? 'موظف'; ?></div>
            </div>
        </div>
    </div>

    <!-- جدول الحجوزات -->
    <div class="card mt-3">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
            <h2>قائمة الحجوزات الحالية</h2>
            <button class="btn btn-success" onclick="document.getElementById('addModal').style.display='flex'">➕ إضافة حجز جديد</button>
        </div>
        
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>رقم الحجز</th>
                            <th>العميل</th>
                            <th>السيارة</th>
                            <th>المدة</th>
                            <th>العربون</th>
                            <th>الحالة</th>
                            <th>إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result && mysqli_num_rows($result) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($result)): 
                                $duration = (!empty($row['end_date']) && !empty($row['res_date'])) ? (strtotime($row['end_date']) - strtotime($row['res_date'])) / 86400 : 0;
                            ?>
                            <tr>
                                <td><strong>#<?php echo $row['res_id']; ?></strong></td>
                                <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
                                <td><?php echo htmlspecialchars(($row['brand'] ?? '---') . ' ' . ($row['model'] ?? '')); ?></td>
                                <td><?php echo $duration > 0 ? $duration . ' يوم' : '---'; ?></td>
                                <td><?php echo formatCurrency($row['deposit'] ?? 0); ?></td>
                                <td><span class="status status-<?php echo ($row['status'] == 'مؤكد') ? 'success' : (($row['status'] == 'معلق') ? 'warning' : 'info'); ?>"><?php echo htmlspecialchars($row['status'] ?? 'معلق'); ?></span></td>
                                <td>
                                    <div style="display:flex; gap:5px;">
                                        <?php if (($row['status'] ?? '') == 'مؤكد'): ?>
                                            <a href="?complete=<?php echo $row['res_id']; ?>" class="btn btn-sm btn-info" title="إنهاء الحجز">✅</a>
                                        <?php endif; ?>
                                        <button class="btn btn-sm btn-warning" title="تعديل" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($row)); ?>)">✏️</button>
                                        <a href="?delete=<?php echo $row['res_id']; ?>" class="btn btn-sm btn-danger" title="حذف" onclick="return confirm('هل أنت متأكد من الحذف؟')">🗑️</a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="7" style="text-align: center; padding: 20px;">لا توجد حجوزات مسجلة حتى الآن</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- مودالات الإضافة والتعديل -->
<!-- ========================================== -->

<!-- مودال الإضافة -->
<div id="addModal" class="modal"><div class="modal-content">
    <h3>➕ إضافة حجز جديد</h3>
    <form method="post"><input type="hidden" name="add_reservation" value="1">
        <label class="mt-2">اسم العميل:</label>
        <input type="text" name="customer_name" placeholder="اسم العميل" class="form-control" required>
        
        <label class="mt-2">السيارة:</label>
        <select name="car_id" class="form-control" required>
            <?php mysqli_data_seek($cars_query, 0); while($car = mysqli_fetch_assoc($cars_query)): ?>
                <option value="<?php echo $car['car_id']; ?>"><?php echo $car['brand'] . ' ' . $car['model']; ?></option>
            <?php endwhile; ?>
        </select>
        
        <label class="mt-2">العربون:</label>
        <input type="number" name="deposit" placeholder="العربون" class="form-control" required>
        
        <label class="mt-2">من تاريخ:</label>
        <input type="date" name="res_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
        
        <label class="mt-2">إلى تاريخ:</label>
        <input type="date" name="end_date" class="form-control" required>
        
        <label class="mt-2">حالة الحجز:</label>
        <select name="status" class="form-control"><option value="معلق">معلق</option><option value="مؤكد">مؤكد</option></select>
        
        <div style="display:flex; gap:10px; margin-top:20px;">
            <button type="submit" class="btn btn-success" style="flex:1;">حفظ</button>
            <button type="button" class="btn btn-danger" style="flex:1;" onclick="this.closest('.modal').style.display='none'">إلغاء</button>
        </div>
    </form>
</div></div>

<!-- مودال التعديل -->
<div id="editModal" class="modal"><div class="modal-content">
    <h3>✏️ تعديل بيانات الحجز</h3>
    <form method="post"><input type="hidden" name="edit_reservation" value="1"><input type="hidden" name="res_id" id="edit_res_id">
        <label class="mt-2">السيارة:</label>
        <select name="car_id" id="edit_car_id" class="form-control" required>
            <?php mysqli_data_seek($cars_query, 0); while($car = mysqli_fetch_assoc($cars_query)): ?>
                <option value="<?php echo $car['car_id']; ?>"><?php echo $car['brand'] . ' ' . $car['model']; ?></option>
            <?php endwhile; ?>
        </select>
        
        <label class="mt-2">اسم العميل:</label>
        <input type="text" name="customer_name" id="edit_customer_name" class="form-control" required>
        
        <label class="mt-2">العربون:</label>
        <input type="number" name="deposit" id="edit_deposit" class="form-control" required>
        
        <label class="mt-2">من تاريخ:</label>
        <input type="date" name="res_date" id="edit_res_date" class="form-control" required>
        
        <label class="mt-2">إلى تاريخ:</label>
        <input type="date" name="end_date" id="edit_end_date" class="form-control" required>
        
        <label class="mt-2">الحالة:</label>
        <select name="status" id="edit_status" class="form-control"><option value="معلق">معلق</option><option value="مؤكد">مؤكد</option><option value="مكتمل">مكتمل</option></select>
        
        <div style="display:flex; gap:10px; margin-top:20px;">
            <button type="submit" class="btn btn-primary" style="flex:1;">حفظ التعديلات</button>
            <button type="button" class="btn btn-danger" style="flex:1;" onclick="this.closest('.modal').style.display='none'">إلغاء</button>
        </div>
    </form>
</div></div>

<!-- تنسيقات المودال فقط (باقي التنسيقات مأخوذة من style.css) -->
<style>
    .modal { position: fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); display:none; justify-content:center; align-items:center; z-index:9999; padding: 15px; }
    .modal-content { background:#fff; padding:25px; border-radius:12px; width:100%; max-width:500px; max-height:90vh; overflow-y:auto; box-shadow: 0 10px 25px rgba(0,0,0,0.2); }
</style>

<script>
function openEditModal(data) {
    document.getElementById('edit_res_id').value = data.res_id;
    document.getElementById('edit_car_id').value = data.car_id;
    document.getElementById('edit_customer_name').value = data.customer_name;
    document.getElementById('edit_deposit').value = data.deposit;
    document.getElementById('edit_res_date').value = data.res_date;
    document.getElementById('edit_end_date').value = data.end_date;
    document.getElementById('edit_status').value = data.status;
    document.getElementById('editModal').style.display = 'flex';
}
</script>

<?php include '../Includes/footer.php'; ?>