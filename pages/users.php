<?php
// pages/users.php - إدارة المستخدمين مع صلاحيات متقدمة
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

if (!isLoggedIn()) {
    redirect('../index.php');
}

// التحقق من صلاحية عرض المستخدمين
require_permission('users_view');

// ===== معالجة إضافة مستخدم =====
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';

    // ===== إضافة =====
    if ($action == 'add') {
        require_permission('users_add');
        
        $full_name = sanitize($_POST['full_name']);
        $username = sanitize($_POST['username']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = sanitize($_POST['role']);
        $status = sanitize($_POST['status']);
        $phone = sanitize($_POST['phone'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $telegram_id = sanitize($_POST['telegram_id'] ?? '');
        $whatsapp_number = sanitize($_POST['whatsapp_number'] ?? '');

        // التحقق من عدم تكرار اسم المستخدم
        $check = prepared_query($conn, "SELECT username FROM users WHERE username = ?", 's', [$username]);
        $result = mysqli_stmt_get_result($check);
        if (mysqli_num_rows($result) > 0) {
            displayAlert('اسم المستخدم موجود بالفعل', 'error');
            redirect('users.php');
        }

        $sql = "INSERT INTO users (full_name, username, password, role, status, phone, email, telegram_id, whatsapp_number) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = prepared_query($conn, $sql, 'sssssssss', [
            $full_name, $username, $password, $role, $status, $phone, $email, $telegram_id, $whatsapp_number
        ]);
        
        if ($stmt) {
            logActivity($conn, $_SESSION['user_id'], 'إضافة مستخدم', "تم إضافة المستخدم $username");
            displayAlert('تم إضافة المستخدم بنجاح', 'success');
        } else {
            displayAlert('حدث خطأ أثناء الإضافة', 'error');
        }
        redirect('users.php');
    }

    // ===== تعديل =====
    elseif ($action == 'edit') {
        require_permission('users_edit');
        
        $user_id = intval($_POST['user_id']);
        $full_name = sanitize($_POST['full_name']);
        $username = sanitize($_POST['username']);
        $role = sanitize($_POST['role']);
        $status = sanitize($_POST['status']);
        $phone = sanitize($_POST['phone'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $telegram_id = sanitize($_POST['telegram_id'] ?? '');
        $whatsapp_number = sanitize($_POST['whatsapp_number'] ?? '');

        // التحقق من عدم تكرار اسم المستخدم (باستثناء نفسه)
        $check = prepared_query($conn, "SELECT username FROM users WHERE username = ? AND user_id != ?", 'si', [$username, $user_id]);
        $result = mysqli_stmt_get_result($check);
        if (mysqli_num_rows($result) > 0) {
            displayAlert('اسم المستخدم موجود بالفعل لمستخدم آخر', 'error');
            redirect('users.php');
        }

        if (!empty($_POST['password'])) {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $sql = "UPDATE users SET full_name=?, username=?, password=?, role=?, status=?, phone=?, email=?, telegram_id=?, whatsapp_number=? WHERE user_id=?";
            $stmt = prepared_query($conn, $sql, 'sssssssssi', [
                $full_name, $username, $password, $role, $status, $phone, $email, $telegram_id, $whatsapp_number, $user_id
            ]);
        } else {
            $sql = "UPDATE users SET full_name=?, username=?, role=?, status=?, phone=?, email=?, telegram_id=?, whatsapp_number=? WHERE user_id=?";
            $stmt = prepared_query($conn, $sql, 'ssssssssi', [
                $full_name, $username, $role, $status, $phone, $email, $telegram_id, $whatsapp_number, $user_id
            ]);
        }

        if ($stmt) {
            logActivity($conn, $_SESSION['user_id'], 'تعديل مستخدم', "تم تعديل المستخدم $username");
            displayAlert('تم تحديث المستخدم بنجاح', 'success');
        } else {
            displayAlert('حدث خطأ أثناء التحديث', 'error');
        }
        redirect('users.php');
    }

    // ===== حذف =====
    elseif ($action == 'delete') {
        require_permission('users_delete');
        
        $user_id = intval($_POST['user_id']);
        if ($user_id == $_SESSION['user_id']) {
            displayAlert('لا يمكن حذف حسابك الحالي', 'error');
            redirect('users.php');
        }
        $sql = "DELETE FROM users WHERE user_id=?";
        $stmt = prepared_query($conn, $sql, 'i', [$user_id]);
        if ($stmt) {
            logActivity($conn, $_SESSION['user_id'], 'حذف مستخدم', "تم حذف المستخدم رقم $user_id");
            displayAlert('تم حذف المستخدم', 'success');
        } else {
            displayAlert('حدث خطأ أثناء الحذف', 'error');
        }
        redirect('users.php');
    }
}

// ===== جلب المستخدمين مع البحث =====
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$role_filter = isset($_GET['role']) ? sanitize($_GET['role']) : '';
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

$where = "1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $where .= " AND (full_name LIKE ? OR username LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "ss";
}

if (!empty($role_filter)) {
    $where .= " AND role = ?";
    $params[] = $role_filter;
    $types .= "s";
}

if (!empty($status_filter)) {
    $where .= " AND status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

// جلب العدد الإجمالي
$count_sql = "SELECT COUNT(*) as total FROM users WHERE $where";
$count_stmt = prepared_query($conn, $count_sql, $types, $params);
$count_result = mysqli_stmt_get_result($count_stmt);
$total_rows = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_rows / $limit);

// جلب البيانات
$sql = "SELECT * FROM users WHERE $where ORDER BY user_id DESC LIMIT ? OFFSET ?";
$data_params = $params;
$data_types = $types . "ii";
$data_params[] = $limit;
$data_params[] = $offset;

$stmt = prepared_query($conn, $sql, $data_types, $data_params);
$result = mysqli_stmt_get_result($stmt);

// ===== إحصائيات =====
$total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users"))['total'];
$active = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE status='نشط'"))['total'];
$admins = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role='مدير'"))['total'];

$pageTitle = 'المستخدمين';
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
    max-width: 700px;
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
</style>

<div class="content">
    <button class="mobile-menu-btn" onclick="toggleSidebar()">☰ القائمة</button>

    <div class="content-header">
        <h1>👥 إدارة المستخدمين</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo getInitials($_SESSION['full_name']); ?></div>
            <div><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
        </div>
    </div>

    <?php echo getAlert(); ?>

    <!-- إحصائيات -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <div class="stat-number"><?php echo $total; ?></div>
            <div class="stat-label">إجمالي المستخدمين</div>
        </div>
        <div class="stat-card success">
            <div class="stat-icon">✅</div>
            <div class="stat-number"><?php echo $active; ?></div>
            <div class="stat-label">مستخدمين نشطين</div>
        </div>
        <div class="stat-card warning">
            <div class="stat-icon">👑</div>
            <div class="stat-number"><?php echo $admins; ?></div>
            <div class="stat-label">مديرين</div>
        </div>
    </div>

    <!-- أزرار الإجراءات -->
    <div style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:20px;">
        <?php if (has_permission('users_add')): ?>
            <button class="btn btn-success" onclick="openAddModal()">➕ إضافة مستخدم جديد</button>
        <?php endif; ?>
        <a href="permissions.php" class="btn btn-info">🔐 إدارة الصلاحيات</a>
    </div>

    <!-- شريط البحث والفلترة -->
    <div class="card" style="margin-bottom:20px;">
        <div class="card-body">
            <form method="get" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap;">
                <div class="form-group" style="flex:1; min-width:150px;">
                    <label>🔍 بحث</label>
                    <input type="text" name="search" class="form-control" placeholder="الاسم أو اسم المستخدم" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="form-group" style="min-width:120px;">
                    <label>الدور</label>
                    <select name="role" class="form-control">
                        <option value="">الكل</option>
                        <option value="مدير" <?php echo $role_filter == 'مدير' ? 'selected' : ''; ?>>مدير</option>
                        <option value="موظف" <?php echo $role_filter == 'موظف' ? 'selected' : ''; ?>>موظف</option>
                        <option value="محاسب" <?php echo $role_filter == 'محاسب' ? 'selected' : ''; ?>>محاسب</option>
                    </select>
                </div>
                <div class="form-group" style="min-width:120px;">
                    <label>الحالة</label>
                    <select name="status" class="form-control">
                        <option value="">الكل</option>
                        <option value="نشط" <?php echo $status_filter == 'نشط' ? 'selected' : ''; ?>>نشط</option>
                        <option value="غير نشط" <?php echo $status_filter == 'غير نشط' ? 'selected' : ''; ?>>غير نشط</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">بحث</button>
                <a href="users.php" class="btn btn-secondary">إعادة تعيين</a>
            </form>
        </div>
    </div>

    <!-- جدول المستخدمين -->
    <div class="card">
        <div class="card-header">
            <h2>📋 قائمة المستخدمين</h2>
            <span style="font-size:14px; color:#6b7280;">عرض <?php echo mysqli_num_rows($result); ?> من <?php echo $total_rows; ?></span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>الاسم الكامل</th>
                            <th>اسم المستخدم</th>
                            <th>الدور</th>
                            <th>الحالة</th>
                            <th>الهاتف</th>
                            <th>البريد</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result) == 0): ?>
                            <tr><td colspan="8" class="empty-state">لا يوجد مستخدمين</td></tr>
                        <?php else: $i = $offset + 1; while($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?php echo $i++; ?></td>
                                <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['username']); ?></td>
                                <td><span class="role role-<?php echo $row['role'] == 'مدير' ? 'admin' : ($row['role'] == 'محاسب' ? 'manager' : 'user'); ?>"><?php echo $row['role']; ?></span></td>
                                <td><span class="status status-<?php echo $row['status'] == 'نشط' ? 'active' : 'inactive'; ?>"><?php echo $row['status']; ?></span></td>
                                <td><?php echo $row['phone'] ?? '---'; ?></td>
                                <td><?php echo $row['email'] ?? '---'; ?></td>
                                <td>
                                    <?php if (has_permission('users_edit')): ?>
                                        <button class="btn btn-sm btn-warning" onclick='openEditModal(<?php echo json_encode($row, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'>✏️</button>
                                    <?php endif; ?>
                                    <?php if (has_permission('users_delete') && $row['user_id'] != $_SESSION['user_id']): ?>
                                        <form method="post" style="display:inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذا المستخدم؟');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="user_id" value="<?php echo $row['user_id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">🗑️</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if (has_permission('users_edit') && $row['user_id'] != $_SESSION['user_id']): ?>
                                        <a href="user_permissions.php?id=<?php echo $row['user_id']; ?>" class="btn btn-sm btn-info">🔑</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($total_pages > 1): ?>
            <div style="margin-top:20px; text-align:center;">
                <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                    <a href="?search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role_filter); ?>&status=<?php echo urlencode($status_filter); ?>&page=<?php echo $p; ?>" 
                       class="btn btn-sm <?php echo $p == $page ? 'btn-primary' : 'btn-outline'; ?>"><?php echo $p; ?></a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ===== مودال الإضافة ===== -->
<div class="modal" id="userModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle">إضافة مستخدم جديد</h3>
            <button class="modal-close" onclick="closeModal()">×</button>
        </div>
        <div class="modal-body">
            <form method="post" id="userForm" onsubmit="return validateForm();">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="user_id" id="userId">
                <div class="form-grid">
                    <div class="form-group">
                        <label>الاسم الكامل </label>
                        <input type="text" name="full_name" id="fullName" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>اسم المستخدم </label>
                        <input type="text" name="username" id="username" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>كلمة المرور <small>(اترك فارغاً للتعديل)</small></label>
                        <input type="password" name="password" id="password" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>الدور </label>
                        <select name="role" id="role" class="form-control" required>
                            <option value="موظف">موظف</option>
                            <option value="مدير">مدير</option>
                            <option value="محاسب">محاسب</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>الحالة </label>
                        <select name="status" id="status" class="form-control" required>
                            <option value="نشط">نشط</option>
                            <option value="غير نشط">غير نشط</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>رقم الهاتف</label>
                        <input type="text" name="phone" id="phone" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>البريد الإلكتروني</label>
                        <input type="email" name="email" id="email" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>معرف تيليجرام (chat_id)</label>
                        <input type="text" name="telegram_id" id="telegram_id" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>رقم واتساب</label>
                        <input type="text" name="whatsapp_number" id="whatsapp_number" class="form-control">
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
    document.getElementById('modalTitle').innerText = 'إضافة مستخدم جديد';
    document.getElementById('formAction').value = 'add';
    document.getElementById('userId').value = '';
    document.getElementById('fullName').value = '';
    document.getElementById('username').value = '';
    document.getElementById('password').value = '';
    document.getElementById('password').required = true;
    document.getElementById('role').value = 'موظف';
    document.getElementById('status').value = 'نشط';
    document.getElementById('phone').value = '';
    document.getElementById('email').value = '';
    document.getElementById('telegram_id').value = '';
    document.getElementById('whatsapp_number').value = '';
    document.getElementById('userModal').style.display = 'flex';
}

function openEditModal(user) {
    document.getElementById('modalTitle').innerText = 'تعديل المستخدم';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('userId').value = user.user_id;
    document.getElementById('fullName').value = user.full_name;
    document.getElementById('username').value = user.username;
    document.getElementById('password').value = '';
    document.getElementById('password').required = false;
    document.getElementById('role').value = user.role;
    document.getElementById('status').value = user.status;
    document.getElementById('phone').value = user.phone || '';
    document.getElementById('email').value = user.email || '';
    document.getElementById('telegram_id').value = user.telegram_id || '';
    document.getElementById('whatsapp_number').value = user.whatsapp_number || '';
    document.getElementById('userModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('userModal').style.display = 'none';
}

function validateForm() {
    if (document.getElementById('formAction').value == 'add' && document.getElementById('password').value.trim() == '') {
        alert('كلمة المرور مطلوبة للإضافة');
        return false;
    }
    return true;
}

window.onclick = function(event) {
    if (event.target == document.getElementById('userModal')) closeModal();
}
</script>

<?php include '../Includes/footer.php'; ?>

