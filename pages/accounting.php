<?php
// pages/accounting.php - نظام المحاسبة المتكامل (توريد، مصروف، صرفيات)
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

if (!isLoggedIn()) {
    redirect('../index.php');
}

// ===== إنشاء جدول المعاملات المحاسبية إذا لم يكن موجوداً =====
$create_table = "CREATE TABLE IF NOT EXISTS accounting_transactions (
    trans_id INT AUTO_INCREMENT PRIMARY KEY,
    trans_date DATE NOT NULL,
    trans_type ENUM('توريد', 'مصروف', 'صرفيات', 'تحويل', 'إيراد') NOT NULL,
    category VARCHAR(50) NOT NULL,
    description TEXT,
    amount DECIMAL(12,2) NOT NULL,
    payment_method ENUM('نقدي', 'شيك', 'تحويل بنكي', 'بطاقة') DEFAULT 'نقدي',
    reference_number VARCHAR(50) DEFAULT NULL,
    user_id INT NOT NULL,
    status ENUM('معلق', 'معتمد', 'مرفوض') DEFAULT 'معلق',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

mysqli_query($conn, $create_table);

// ===== إضافة معاملة جديدة =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_transaction'])) {
    $trans_date = $_POST['trans_date'];
    $trans_type = sanitize($_POST['trans_type']);
    $category = sanitize($_POST['category']);
    $description = sanitize($_POST['description']);
    $amount = floatval($_POST['amount']);
    $payment_method = sanitize($_POST['payment_method']);
    $reference_number = sanitize($_POST['reference_number']);
    $status = sanitize($_POST['status']);
    $user_id = $_SESSION['user_id'];

    if (empty($trans_date) || empty($trans_type) || empty($category) || $amount <= 0) {
        displayAlert('يرجى ملء جميع الحقول المطلوبة', 'error');
        redirect('accounting.php');
    }

    $sql = "INSERT INTO accounting_transactions (trans_date, trans_type, category, description, amount, payment_method, reference_number, user_id, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = prepared_query($conn, $sql, 'ssssdssis', [$trans_date, $trans_type, $category, $description, $amount, $payment_method, $reference_number, $user_id, $status]);

    if ($stmt) {
        logActivity($conn, $user_id, 'إضافة معاملة', "تم إضافة معاملة $trans_type بمبلغ $amount");
        displayAlert('تم إضافة المعاملة', 'success');
    } else {
        displayAlert('حدث خطأ', 'error');
    }
    redirect('accounting.php');
}

// ===== تعديل معاملة =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_transaction'])) {
    $trans_id = intval($_POST['trans_id']);
    $trans_date = $_POST['trans_date'];
    $trans_type = sanitize($_POST['trans_type']);
    $category = sanitize($_POST['category']);
    $description = sanitize($_POST['description']);
    $amount = floatval($_POST['amount']);
    $payment_method = sanitize($_POST['payment_method']);
    $reference_number = sanitize($_POST['reference_number']);
    $status = sanitize($_POST['status']);

    $sql = "UPDATE accounting_transactions SET trans_date=?, trans_type=?, category=?, description=?, amount=?, payment_method=?, reference_number=?, status=? WHERE trans_id=?";
    $stmt = prepared_query($conn, $sql, 'ssssdsssi', [$trans_date, $trans_type, $category, $description, $amount, $payment_method, $reference_number, $status, $trans_id]);

    if ($stmt) {
        logActivity($conn, $_SESSION['user_id'], 'تعديل معاملة', "تم تعديل المعاملة رقم $trans_id");
        displayAlert('تم تعديل المعاملة', 'success');
    } else {
        displayAlert('حدث خطأ', 'error');
    }
    redirect('accounting.php');
}

// ===== حذف معاملة =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_transaction'])) {
    $trans_id = intval($_POST['trans_id']);
    $sql = "DELETE FROM accounting_transactions WHERE trans_id = ?";
    $stmt = prepared_query($conn, $sql, 'i', [$trans_id]);
    if ($stmt) {
        logActivity($conn, $_SESSION['user_id'], 'حذف معاملة', "تم حذف المعاملة رقم $trans_id");
        displayAlert('تم الحذف', 'success');
    } else {
        displayAlert('حدث خطأ', 'error');
    }
    redirect('accounting.php');
}

// ===== جلب المعاملات مع الفلترة =====
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$type_filter = isset($_GET['type']) ? sanitize($_GET['type']) : '';
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-01');
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');

$where = "1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $where .= " AND (category LIKE ? OR description LIKE ? OR reference_number LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "sss";
}

if (!empty($type_filter)) {
    $where .= " AND trans_type = ?";
    $params[] = $type_filter;
    $types .= "s";
}

if (!empty($status_filter)) {
    $where .= " AND status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if (!empty($date_from) && !empty($date_to)) {
    $where .= " AND trans_date BETWEEN ? AND ?";
    $params[] = $date_from;
    $params[] = $date_to;
    $types .= "ss";
}

$sql = "SELECT t.*, u.full_name 
        FROM accounting_transactions t 
        LEFT JOIN users u ON t.user_id = u.user_id 
        WHERE $where 
        ORDER BY t.trans_date DESC, t.created_at DESC";
$stmt = prepared_query($conn, $sql, $types, $params);
$result = mysqli_stmt_get_result($stmt);

// ===== حساب الإحصائيات =====
$total_income = 0;
$total_expense = 0;
$total_transfers = 0;
$total_pending = 0;
$total_approved = 0;

$stats_sql = "SELECT trans_type, status, SUM(amount) as total FROM accounting_transactions WHERE $where GROUP BY trans_type, status";
$stats_stmt = prepared_query($conn, $stats_sql, $types, $params);
$stats_result = mysqli_stmt_get_result($stats_stmt);
while ($row = mysqli_fetch_assoc($stats_result)) {
    if ($row['trans_type'] == 'توريد' || $row['trans_type'] == 'إيراد') {
        $total_income += $row['total'];
    } elseif ($row['trans_type'] == 'مصروف' || $row['trans_type'] == 'صرفيات') {
        $total_expense += $row['total'];
    } elseif ($row['trans_type'] == 'تحويل') {
        $total_transfers += $row['total'];
    }
    if ($row['status'] == 'معلق') $total_pending += $row['total'];
    if ($row['status'] == 'معتمد') $total_approved += $row['total'];
}

$net_profit = $total_income - $total_expense;

// ===== جلب التصنيفات للقائمة المنسدلة =====
$categories = ['توريد' => ['مبيعات', 'إيرادات أخرى', 'عمولات', 'تأجير'],
                'مصروف' => ['رواتب', 'إيجار', 'كهرباء', 'ماء', 'هواتف', 'صيانة', 'مواد', 'تسويق'],
                'صرفيات' => ['مشتريات', 'نقل', 'تخليص', 'رسوم', 'تأمين'],
                'تحويل' => ['تحويلات داخلية', 'تحويلات خارجية'],
                'إيراد' => ['فوائد', 'أرباح', 'استثمارات']];

$pageTitle = 'المحاسبة';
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
    max-width: 700px;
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
        <h1>📊 نظام المحاسبة المتكامل</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo getInitials($_SESSION['full_name']); ?></div>
            <div><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
        </div>
    </div>

    <?php echo getAlert(); ?>

    <!-- ===== بطاقات الإحصائيات ===== -->
    <div class="stats-grid">
        <div class="stat-card success">
            <div class="stat-icon">💰</div>
            <div class="stat-number"><?php echo formatCurrency($total_income); ?></div>
            <div class="stat-label">إجمالي التوريدات والإيرادات</div>
        </div>
        <div class="stat-card danger">
            <div class="stat-icon">📉</div>
            <div class="stat-number"><?php echo formatCurrency($total_expense); ?></div>
            <div class="stat-label">إجمالي المصروفات والصرفيات</div>
        </div>
        <div class="stat-card <?php echo $net_profit >= 0 ? 'success' : 'danger'; ?>">
            <div class="stat-icon">📊</div>
            <div class="stat-number"><?php echo formatCurrency($net_profit); ?></div>
            <div class="stat-label">صافي الربح / الخسارة</div>
        </div>
        <div class="stat-card warning">
            <div class="stat-icon">⏳</div>
            <div class="stat-number"><?php echo formatCurrency($total_pending); ?></div>
            <div class="stat-label">معاملات معلقة</div>
        </div>
        <div class="stat-card info">
            <div class="stat-icon">✅</div>
            <div class="stat-number"><?php echo formatCurrency($total_approved); ?></div>
            <div class="stat-label">معاملات معتمدة</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">🔄</div>
            <div class="stat-number"><?php echo formatCurrency($total_transfers); ?></div>
            <div class="stat-label">تحويلات</div>
        </div>
    </div>

    <!-- ===== شريط البحث والفلترة ===== -->
    <div class="card">
        <div class="card-header">
            <h2>🔍 بحث وتصفية</h2>
            <button class="btn btn-success" onclick="openAddModal()">➕ إضافة معاملة</button>
        </div>
        <div class="card-body">
            <form method="get" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end;">
                <div class="form-group" style="flex: 1; min-width: 150px;">
                    <label>البحث</label>
                    <input type="text" name="search" class="form-control" placeholder="بحث..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="form-group" style="min-width: 120px;">
                    <label>النوع</label>
                    <select name="type" class="form-control">
                        <option value="">الكل</option>
                        <option value="توريد" <?php echo $type_filter == 'توريد' ? 'selected' : ''; ?>>توريد</option>
                        <option value="مصروف" <?php echo $type_filter == 'مصروف' ? 'selected' : ''; ?>>مصروف</option>
                        <option value="صرفيات" <?php echo $type_filter == 'صرفيات' ? 'selected' : ''; ?>>صرفيات</option>
                        <option value="تحويل" <?php echo $type_filter == 'تحويل' ? 'selected' : ''; ?>>تحويل</option>
                        <option value="إيراد" <?php echo $type_filter == 'إيراد' ? 'selected' : ''; ?>>إيراد</option>
                    </select>
                </div>
                <div class="form-group" style="min-width: 120px;">
                    <label>الحالة</label>
                    <select name="status" class="form-control">
                        <option value="">الكل</option>
                        <option value="معلق" <?php echo $status_filter == 'معلق' ? 'selected' : ''; ?>>معلق</option>
                        <option value="معتمد" <?php echo $status_filter == 'معتمد' ? 'selected' : ''; ?>>معتمد</option>
                        <option value="مرفوض" <?php echo $status_filter == 'مرفوض' ? 'selected' : ''; ?>>مرفوض</option>
                    </select>
                </div>
                <div class="form-group" style="min-width: 130px;">
                    <label>من تاريخ</label>
                    <input type="date" name="date_from" class="form-control" value="<?php echo $date_from; ?>">
                </div>
                <div class="form-group" style="min-width: 130px;">
                    <label>إلى تاريخ</label>
                    <input type="date" name="date_to" class="form-control" value="<?php echo $date_to; ?>">
                </div>
                <button type="submit" class="btn btn-primary">🔍 بحث</button>
                <a href="accounting.php" class="btn btn-secondary">🔄 إعادة تعيين</a>
            </form>
        </div>
    </div>

    <!-- ===== جدول المعاملات ===== -->
    <div class="card">
        <div class="card-header">
            <h2>📋 المعاملات المحاسبية</h2>
            <span style="font-size:14px; color:#6b7280;">عرض <?php echo mysqli_num_rows($result); ?> معاملة</span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>التاريخ</th>
                            <th>النوع</th>
                            <th>التصنيف</th>
                            <th>الوصف</th>
                            <th>المبلغ</th>
                            <th>طريقة الدفع</th>
                            <th>رقم المرجع</th>
                            <th>الحالة</th>
                            <th>المستخدم</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result) == 0): ?>
                            <tr><td colspan="11" class="empty-state">لا توجد معاملات</td></tr>
                        <?php else: $i=1; while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?php echo $i++; ?></td>
                                <td><?php echo $row['trans_date']; ?></td>
                                <td>
                                    <span class="badge <?php echo in_array($row['trans_type'], ['توريد', 'إيراد']) ? 'badge-success' : (in_array($row['trans_type'], ['مصروف', 'صرفيات']) ? 'badge-danger' : 'badge-info'); ?>">
                                        <?php echo $row['trans_type']; ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($row['category']); ?></td>
                                <td><?php echo htmlspecialchars($row['description']); ?></td>
                                <td><?php echo formatCurrency($row['amount']); ?></td>
                                <td><?php echo $row['payment_method']; ?></td>
                                <td><?php echo $row['reference_number'] ?? '---'; ?></td>
                                <td>
                                    <span class="status status-<?php echo $row['status'] == 'معتمد' ? 'approved' : ($row['status'] == 'مرفوض' ? 'rejected' : 'pending'); ?>">
                                        <?php echo $row['status']; ?>
                                    </span>
                                </td>
                                <td><?php echo $row['full_name'] ?? 'غير معروف'; ?></td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick="openEditModal(<?php echo $row['trans_id']; ?>)">✏️</button>
                                    <form method="post" style="display:inline;">
                                        <input type="hidden" name="delete_transaction" value="1">
                                        <input type="hidden" name="trans_id" value="<?php echo $row['trans_id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('حذف المعاملة؟')">🗑️</button>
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
            <h3>➕ إضافة معاملة جديدة</h3>
            <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form method="post" id="addForm">
                <input type="hidden" name="add_transaction" value="1">
                <div class="form-grid">
                    <div class="form-group">
                        <label>التاريخ </label>
                        <input type="date" name="trans_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>النوع </label>
                        <select name="trans_type" id="add_type" class="form-control" required onchange="updateCategories('add')">
                            <option value="توريد">توريد</option>
                            <option value="مصروف">مصروف</option>
                            <option value="صرفيات">صرفيات</option>
                            <option value="تحويل">تحويل</option>
                            <option value="إيراد">إيراد</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>التصنيف </label>
                        <select name="category" id="add_category" class="form-control" required>
                            <option value="">اختر التصنيف</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>المبلغ </label>
                        <input type="number" step="0.01" name="amount" class="form-control" required>
                    </div>
                    <div class="form-group full-width">
                        <label>الوصف</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="form-group">
                        <label>طريقة الدفع</label>
                        <select name="payment_method" class="form-control">
                            <option value="نقدي">نقدي</option>
                            <option value="شيك">شيك</option>
                            <option value="تحويل بنكي">تحويل بنكي</option>
                            <option value="بطاقة">بطاقة</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>رقم المرجع</label>
                        <input type="text" name="reference_number" class="form-control" placeholder="رقم المرجع (اختياري)">
                    </div>
                    <div class="form-group">
                        <label>الحالة</label>
                        <select name="status" class="form-control">
                            <option value="معلق">معلق</option>
                            <option value="معتمد">معتمد</option>
                            <option value="مرفوض">مرفوض</option>
                        </select>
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
            <h3>✏️ تعديل معاملة</h3>
            <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form method="post" id="editForm">
                <input type="hidden" name="edit_transaction" value="1">
                <input type="hidden" name="trans_id" id="edit_trans_id">
                <div class="form-grid">
                    <div class="form-group">
                        <label>التاريخ </label>
                        <input type="date" name="trans_date" id="edit_date" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>النوع </label>
                        <select name="trans_type" id="edit_type" class="form-control" required onchange="updateCategories('edit')">
                            <option value="توريد">توريد</option>
                            <option value="مصروف">مصروف</option>
                            <option value="صرفيات">صرفيات</option>
                            <option value="تحويل">تحويل</option>
                            <option value="إيراد">إيراد</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>التصنيف </label>
                        <select name="category" id="edit_category" class="form-control" required>
                            <option value="">اختر التصنيف</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>المبلغ </label>
                        <input type="number" step="0.01" name="amount" id="edit_amount" class="form-control" required>
                    </div>
                    <div class="form-group full-width">
                        <label>الوصف</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="form-group">
                        <label>طريقة الدفع</label>
                        <select name="payment_method" id="edit_payment" class="form-control">
                            <option value="نقدي">نقدي</option>
                            <option value="شيك">شيك</option>
                            <option value="تحويل بنكي">تحويل بنكي</option>
                            <option value="بطاقة">بطاقة</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>رقم المرجع</label>
                        <input type="text" name="reference_number" id="edit_reference" class="form-control" placeholder="رقم المرجع (اختياري)">
                    </div>
                    <div class="form-group">
                        <label>الحالة</label>
                        <select name="status" id="edit_status" class="form-control">
                            <option value="معلق">معلق</option>
                            <option value="معتمد">معتمد</option>
                            <option value="مرفوض">مرفوض</option>
                        </select>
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
// ===== تحديث التصنيفات حسب النوع =====
const categories = <?php echo json_encode($categories); ?>;

function updateCategories(type) {
    const typeSelect = document.getElementById(type + '_type');
    const categorySelect = document.getElementById(type + '_category');
    const selectedType = typeSelect.value;

    categorySelect.innerHTML = '<option value="">اختر التصنيف</option>';
    if (categories[selectedType]) {
        categories[selectedType].forEach(cat => {
            categorySelect.innerHTML += `<option value="${cat}">${cat}</option>`;
        });
    }
}

// ===== فتح مودال الإضافة =====
function openAddModal() {
    document.getElementById('addModal').style.display = 'flex';
    document.getElementById('addForm').reset();
    updateCategories('add');
}

// ===== فتح مودال التعديل =====
function openEditModal(trans_id) {
    fetch('get_transaction_data.php?id=' + trans_id)
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                alert('خطأ: ' + data.error);
                return;
            }
            document.getElementById('edit_trans_id').value = data.trans_id;
            document.getElementById('edit_date').value = data.trans_date;
            document.getElementById('edit_type').value = data.trans_type;
            updateCategories('edit');
            document.getElementById('edit_category').value = data.category;
            document.getElementById('edit_amount').value = data.amount;
            document.getElementById('edit_description').value = data.description || '';
            document.getElementById('edit_payment').value = data.payment_method || 'نقدي';
            document.getElementById('edit_reference').value = data.reference_number || '';
            document.getElementById('edit_status').value = data.status || 'معلق';
            document.getElementById('editModal').style.display = 'flex';
        })
        .catch(error => {
            console.error(error);
            alert('خطأ في جلب بيانات المعاملة.');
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