<?php
// pages/Employees.php - إدارة الموظفين مع بحث وفلترة وترقيم صفحات
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

if (!isLoggedIn()) {
    redirect('../index.php');
}

// ===== معالجة الإضافة والتعديل والحذف =====
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action == 'add') {
        $name = sanitize($_POST['name']);
        $position = sanitize($_POST['position']);
        $salary = floatval($_POST['salary']);
        $hire_date = $_POST['hire_date'];
        $phone = sanitize($_POST['phone']);
        $status = sanitize($_POST['status']);

        $sql = "INSERT INTO employees (name, position, salary, hire_date, phone, status) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = prepared_query($conn, $sql, 'ssdsss', [$name, $position, $salary, $hire_date, $phone, $status]);
        if ($stmt) {
            logActivity($conn, $_SESSION['user_id'], 'إضافة موظف', "تم إضافة الموظف $name");
            displayAlert('تم إضافة الموظف', 'success');
        } else {
            displayAlert('حدث خطأ', 'error');
        }
        redirect('Employees.php');
    }
    elseif ($action == 'edit') {
        $emp_id = intval($_POST['emp_id']);
        $name = sanitize($_POST['name']);
        $position = sanitize($_POST['position']);
        $salary = floatval($_POST['salary']);
        $hire_date = $_POST['hire_date'];
        $phone = sanitize($_POST['phone']);
        $status = sanitize($_POST['status']);

        $sql = "UPDATE employees SET name=?, position=?, salary=?, hire_date=?, phone=?, status=? WHERE emp_id=?";
        $stmt = prepared_query($conn, $sql, 'ssdsssi', [$name, $position, $salary, $hire_date, $phone, $status, $emp_id]);
        if ($stmt) {
            logActivity($conn, $_SESSION['user_id'], 'تعديل موظف', "تم تعديل بيانات الموظف $name");
            displayAlert('تم تحديث الموظف', 'success');
        } else {
            displayAlert('حدث خطأ', 'error');
        }
        redirect('Employees.php');
    }
    elseif ($action == 'delete') {
        $emp_id = intval($_POST['emp_id']);
        $sql = "DELETE FROM employees WHERE emp_id=?";
        $stmt = prepared_query($conn, $sql, 'i', [$emp_id]);
        if ($stmt) {
            logActivity($conn, $_SESSION['user_id'], 'حذف موظف', "تم حذف الموظف رقم $emp_id");
            displayAlert('تم حذف الموظف', 'success');
        } else {
            displayAlert('حدث خطأ', 'error');
        }
        redirect('Employees.php');
    }
}

// ===== معالجة البحث والفلترة والترقيم =====
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$where = "1=1";
$search_params = [];
$search_types = "";

if (!empty($search)) {
    $where .= " AND (name LIKE ? OR position LIKE ? OR phone LIKE ?)";
    $search_param = "%$search%";
    $search_params[] = $search_param;
    $search_params[] = $search_param;
    $search_params[] = $search_param;
    $search_types .= "sss";
}

if (!empty($status_filter)) {
    $where .= " AND status = ?";
    $search_params[] = $status_filter;
    $search_types .= "s";
}

// ===== استعلام العد (بدون LIMIT و OFFSET) =====
$count_sql = "SELECT COUNT(*) as total FROM employees WHERE $where";
$count_stmt = prepared_query($conn, $count_sql, $search_types, $search_params);
$count_result = mysqli_stmt_get_result($count_stmt);
$total_rows = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_rows / $limit);

// ===== استعلام جلب البيانات (مع LIMIT و OFFSET) =====
$sql = "SELECT * FROM employees WHERE $where ORDER BY emp_id DESC LIMIT ? OFFSET ?";

// نسخ المعاملات وإضافة LIMIT و OFFSET
$data_params = $search_params;
$data_types = $search_types . "ii";
$data_params[] = $limit;
$data_params[] = $offset;

$stmt = prepared_query($conn, $sql, $data_types, $data_params);
$result = mysqli_stmt_get_result($stmt);

// ===== إحصائيات سريعة =====
$stats_sql = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status='نشط' THEN 1 ELSE 0 END) as active_count,
    SUM(salary) as total_salaries
    FROM employees WHERE $where";
$stats_stmt = prepared_query($conn, $stats_sql, $search_types, $search_params);
$stats_result = mysqli_stmt_get_result($stats_stmt);
$stats = mysqli_fetch_assoc($stats_result);

$pageTitle = 'الموظفين';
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
    background: rgba(0,0,0,0.6);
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
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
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
.stats-mini {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}
.stat-mini-card {
    background: var(--bg-secondary, #f8fafc);
    padding: 15px;
    border-radius: 10px;
    text-align: center;
    border: 1px solid var(--border-color, #e5e7eb);
}
.stat-mini-card .number {
    font-size: 24px;
    font-weight: bold;
    color: var(--primary-color, #1e3a8a);
}
.stat-mini-card .label {
    font-size: 13px;
    color: var(--text-secondary, #6b7280);
}
</style>

<div class="content">
    <button class="mobile-menu-btn" onclick="toggleSidebar()">☰ القائمة</button>

    <div class="content-header">
        <h1>👥 شؤون الموظفين</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo getInitials($_SESSION['full_name']); ?></div>
            <div><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
        </div>
    </div>

    <?php echo getAlert(); ?>

    <!-- ===== إحصائيات سريعة ===== -->
    <div class="stats-mini">
        <div class="stat-mini-card">
            <div class="number"><?php echo $stats['total'] ?? 0; ?></div>
            <div class="label">إجمالي الموظفين</div>
        </div>
        <div class="stat-mini-card">
            <div class="number"><?php echo $stats['active_count'] ?? 0; ?></div>
            <div class="label">موظفين نشطين</div>
        </div>
        <div class="stat-mini-card">
            <div class="number"><?php echo formatCurrency($stats['total_salaries'] ?? 0); ?></div>
            <div class="label">إجمالي الرواتب</div>
        </div>
        <div class="stat-mini-card">
            <div class="number"><?php echo ($stats['total'] ?? 0) - ($stats['active_count'] ?? 0); ?></div>
            <div class="label">موظفين غير نشطين</div>
        </div>
    </div>

    <!-- ===== أزرار الإجراءات ===== -->
    <div style="display:flex; gap:10px; margin-bottom:20px; flex-wrap:wrap;">
        <button class="btn btn-success" onclick="openAddModal()">➕ إضافة موظف</button>
    </div>

    <!-- ===== شريط البحث والفلترة ===== -->
    <div class="card" style="margin-bottom:20px;">
        <div class="card-body">
            <form method="get" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap;">
                <div class="form-group" style="flex:1; min-width:150px;">
                    <label>🔍 بحث</label>
                    <input type="text" name="search" class="form-control" placeholder="اسم، وظيفة، هاتف" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="form-group" style="min-width:120px;">
                    <label>الحالة</label>
                    <select name="status" class="form-control">
                        <option value="">الكل</option>
                        <option value="نشط" <?php echo $status_filter == 'نشط' ? 'selected' : ''; ?>>نشط</option>
                        <option value="مستقيل" <?php echo $status_filter == 'مستقيل' ? 'selected' : ''; ?>>مستقيل</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">بحث</button>
                <a href="Employees.php" class="btn btn-secondary">إعادة تعيين</a>
            </form>
        </div>
    </div>

    <!-- ===== جدول الموظفين ===== -->
    <div class="card">
        <div class="card-header">
            <h2>📋 قائمة الموظفين</h2>
            <span style="font-size:14px; color:#6b7280;">عرض <?php echo mysqli_num_rows($result); ?> من <?php echo $total_rows; ?></span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>الاسم</th>
                            <th>الوظيفة</th>
                            <th>الراتب</th>
                            <th>تاريخ التعيين</th>
                            <th>الهاتف</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result) == 0): ?>
                            <tr><td colspan="8" class="empty-state">لا يوجد موظفين مطابقين للبحث</td></tr>
                        <?php else: $i = $offset + 1; while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?php echo $i++; ?></td>
                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                <td><?php echo htmlspecialchars($row['position']); ?></td>
                                <td><?php echo formatCurrency($row['salary']); ?></td>
                                <td><?php echo $row['hire_date']; ?></td>
                                <td><?php echo $row['phone']; ?></td>
                                <td><span class="status status-<?php echo $row['status'] == 'نشط' ? 'active' : 'inactive'; ?>"><?php echo $row['status']; ?></span></td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick='openEditModal(<?php echo json_encode($row, JSON_HEX_TAG); ?>)'>✏️</button>
                                    <form method="post" style="display:inline;">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="emp_id" value="<?php echo $row['emp_id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('حذف الموظف؟')">🗑️</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- ===== ترقيم الصفحات ===== -->
            <?php if ($total_pages > 1): ?>
            <div style="margin-top:20px; text-align:center;">
                <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                    <a href="?search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>&page=<?php echo $p; ?>" 
                       class="btn btn-sm <?php echo $p == $page ? 'btn-primary' : 'btn-outline'; ?>"><?php echo $p; ?></a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ===== مودال إضافة/تعديل ===== -->
<div class="modal" id="employeeModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle">إضافة موظف</h3>
            <button class="modal-close" onclick="closeModal()">×</button>
        </div>
        <div class="modal-body">
            <form method="post" id="employeeForm">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="emp_id" id="empId">
                <div class="form-grid">
                    <div class="form-group">
                        <label>الاسم </label>
                        <input type="text" name="name" id="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>الوظيفة </label>
                        <input type="text" name="position" id="position" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>الراتب </label>
                        <input type="number" step="0.01" name="salary" id="salary" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>تاريخ التعيين </label>
                        <input type="date" name="hire_date" id="hire_date" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>رقم الهاتف</label>
                        <input type="text" name="phone" id="phone" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>الحالة</label>
                        <select name="status" id="status" class="form-control">
                            <option value="نشط">نشط</option>
                            <option value="مستقيل">مستقيل</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">إلغاء</button>
                    <button type="submit" class="btn btn-primary">💾 حفظ</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openAddModal() {
    document.getElementById('modalTitle').innerText = 'إضافة موظف جديد';
    document.getElementById('formAction').value = 'add';
    document.getElementById('empId').value = '';
    document.getElementById('name').value = '';
    document.getElementById('position').value = '';
    document.getElementById('salary').value = '';
    document.getElementById('hire_date').value = '';
    document.getElementById('phone').value = '';
    document.getElementById('status').value = 'نشط';
    document.getElementById('employeeModal').style.display = 'flex';
}

function openEditModal(emp) {
    document.getElementById('modalTitle').innerText = 'تعديل الموظف';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('empId').value = emp.emp_id;
    document.getElementById('name').value = emp.name;
    document.getElementById('position').value = emp.position;
    document.getElementById('salary').value = emp.salary;
    document.getElementById('hire_date').value = emp.hire_date;
    document.getElementById('phone').value = emp.phone;
    document.getElementById('status').value = emp.status;
    document.getElementById('employeeModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('employeeModal').style.display = 'none';
}

window.onclick = function(event) {
    if (event.target == document.getElementById('employeeModal')) {
        closeModal();
    }
}
</script>

<?php include '../Includes/footer.php'; ?><