<?php
// pages/attendance.php - نظام الحضور والانصراف المتطور مع بحث وفلترة وتقارير
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

if (!isLoggedIn()) {
    redirect('../index.php');
}

$is_admin = ($_SESSION['role'] == 'مدير');

// ===== معالجة تسجيل حضور =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['check_in'])) {
    $emp_id = intval($_POST['emp_id']);
    $date = date('Y-m-d');
    $check_in = date('H:i:s');
    
    $check = mysqli_query($conn, "SELECT * FROM attendance WHERE emp_id=$emp_id AND att_date='$date'");
    if (mysqli_num_rows($check) == 0) {
        $sql = "INSERT INTO attendance (emp_id, att_date, check_in, status) VALUES (?, ?, ?, 'حاضر')";
        $stmt = prepared_query($conn, $sql, 'iss', [$emp_id, $date, $check_in]);
        if ($stmt) {
            logActivity($conn, $_SESSION['user_id'], 'تسجيل حضور', "تم تسجيل حضور للموظف رقم $emp_id");
            displayAlert('تم تسجيل الحضور', 'success');
        } else {
            displayAlert('حدث خطأ', 'error');
        }
    } else {
        displayAlert('تم التسجيل مسبقاً', 'error');
    }
    redirect('attendance.php');
}

// ===== معالجة تسجيل انصراف =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['check_out'])) {
    $emp_id = intval($_POST['emp_id']);
    $date = date('Y-m-d');
    $check_out = date('H:i:s');
    
    $sql = "UPDATE attendance SET check_out=? WHERE emp_id=? AND att_date=?";
    $stmt = prepared_query($conn, $sql, 'sis', [$check_out, $emp_id, $date]);
    if ($stmt) {
        logActivity($conn, $_SESSION['user_id'], 'تسجيل انصراف', "تم تسجيل انصراف للموظف رقم $emp_id");
        displayAlert('تم تسجيل الانصراف', 'success');
    } else {
        displayAlert('حدث خطأ', 'error');
    }
    redirect('attendance.php');
}

// ===== تغيير الحالة يدوياً (للمدير) =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status']) && $is_admin) {
    $att_id = intval($_POST['att_id']);
    $status = sanitize($_POST['status']);
    $sql = "UPDATE attendance SET status=? WHERE att_id=?";
    $stmt = prepared_query($conn, $sql, 'si', [$status, $att_id]);
    if ($stmt) {
        logActivity($conn, $_SESSION['user_id'], 'تعديل حالة حضور', "تم تعديل حالة الحضور رقم $att_id إلى $status");
        displayAlert('تم تحديث الحالة', 'success');
    } else {
        displayAlert('حدث خطأ', 'error');
    }
    redirect('attendance.php');
}

// ===== معالجة البحث والفلترة والترقيم =====
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$date_filter = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$emp_filter = isset($_GET['employee']) ? intval($_GET['employee']) : 0;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$where = "1=1";
$params = [];
$types = "";

if (!empty($date_filter)) {
    $where .= " AND a.att_date = ?";
    $params[] = $date_filter;
    $types .= "s";
}

if (!empty($search)) {
    $where .= " AND e.name LIKE ?";
    $params[] = "%$search%";
    $types .= "s";
}

if (!empty($status_filter)) {
    $where .= " AND a.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if ($emp_filter > 0) {
    $where .= " AND a.emp_id = ?";
    $params[] = $emp_filter;
    $types .= "i";
}

// ===== جلب العدد الإجمالي =====
$count_sql = "SELECT COUNT(*) as total FROM attendance a JOIN employees e ON a.emp_id = e.emp_id WHERE $where";
$count_stmt = prepared_query($conn, $count_sql, $types, $params);
$count_result = mysqli_stmt_get_result($count_stmt);
$total_rows = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_rows / $limit);

// ===== جلب بيانات الحضور =====
$sql = "SELECT a.*, e.name 
        FROM attendance a 
        JOIN employees e ON a.emp_id = e.emp_id 
        WHERE $where 
        ORDER BY a.att_date DESC, a.check_in DESC 
        LIMIT ? OFFSET ?";
$data_params = $params;
$data_types = $types . "ii";
$data_params[] = $limit;
$data_params[] = $offset;

$stmt = prepared_query($conn, $sql, $data_types, $data_params);
$result = mysqli_stmt_get_result($stmt);

// ===== إحصائيات اليوم =====
$today = date('Y-m-d');
$stats = mysqli_fetch_assoc(mysqli_query($conn, "SELECT 
    COUNT(CASE WHEN status='حاضر' THEN 1 END) as present,
    COUNT(CASE WHEN status='متأخر' THEN 1 END) as late,
    COUNT(CASE WHEN status='غائب' THEN 1 END) as absent,
    COUNT(CASE WHEN status='إجازة' THEN 1 END) as vacation,
    COUNT(*) as total
    FROM attendance WHERE att_date='$today'"));

$total_employees = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM employees WHERE status='نشط'"))['total'] ?? 0;
$not_registered = $total_employees - ($stats['total'] ?? 0);

// ===== جلب قائمة الموظفين للفلترة =====
$employees_list = mysqli_query($conn, "SELECT emp_id, name FROM employees WHERE status='نشط' ORDER BY name");

$pageTitle = 'الحضور والانصراف';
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
    max-width: 500px;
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
.modal-header h3 { margin: 0; font-size: 22px; color: #1e3a8a; }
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
    grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
    gap: 12px;
    margin-bottom: 20px;
}
.stat-mini-card {
    background: var(--bg-secondary, #f8fafc);
    padding: 12px 15px;
    border-radius: 10px;
    text-align: center;
    border: 1px solid var(--border-color, #e5e7eb);
}
.stat-mini-card .number {
    font-size: 22px;
    font-weight: bold;
    color: var(--primary-color, #1e3a8a);
}
.stat-mini-card .label {
    font-size: 12px;
    color: var(--text-secondary, #6b7280);
}
</style>

<div class="content">
    <button class="mobile-menu-btn" onclick="toggleSidebar()">☰ القائمة</button>

    <div class="content-header">
        <h1>⏱️ الحضور والانصراف</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo getInitials($_SESSION['full_name']); ?></div>
            <div><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
        </div>
    </div>

    <?php echo getAlert(); ?>

    <!-- ===== إحصائيات اليوم ===== -->
    <div class="stats-mini">
        <div class="stat-mini-card" style="border-top:3px solid #4cd137;">
            <div class="number"><?php echo $stats['present'] ?? 0; ?></div>
            <div class="label">✅ حاضر</div>
        </div>
        <div class="stat-mini-card" style="border-top:3px solid #f1c40f;">
            <div class="number"><?php echo $stats['late'] ?? 0; ?></div>
            <div class="label">⏰ متأخر</div>
        </div>
        <div class="stat-mini-card" style="border-top:3px solid #e84118;">
            <div class="number"><?php echo $stats['absent'] ?? 0; ?></div>
            <div class="label">❌ غائب</div>
        </div>
        <div class="stat-mini-card" style="border-top:3px solid #3498db;">
            <div class="number"><?php echo $stats['vacation'] ?? 0; ?></div>
            <div class="label">🏖️ إجازة</div>
        </div>
        <div class="stat-mini-card" style="border-top:3px solid #6c757d;">
            <div class="number"><?php echo $not_registered; ?></div>
            <div class="label">📋 لم يسجل</div>
        </div>
        <div class="stat-mini-card" style="border-top:3px solid #1e3a8a;">
            <div class="number"><?php echo $total_employees; ?></div>
            <div class="label">👥 إجمالي الموظفين</div>
        </div>
    </div>

    <!-- ===== تسجيل الحضور ===== -->
    <div class="card">
        <div class="card-header">
            <h2>📝 تسجيل الحضور والانصراف</h2>
        </div>
        <div class="card-body">
            <form method="post" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                <select name="emp_id" class="form-control" required style="flex:1; min-width:200px;">
                    <option value="">اختر الموظف</option>
                    <?php
                    $emps = mysqli_query($conn, "SELECT emp_id, name FROM employees WHERE status='نشط' ORDER BY name");
                    while ($e = mysqli_fetch_assoc($emps)):
                    ?>
                        <option value="<?php echo $e['emp_id']; ?>"><?php echo $e['name']; ?></option>
                    <?php endwhile; ?>
                </select>
                <button type="submit" name="check_in" class="btn btn-success">✅ حضور</button>
                <button type="submit" name="check_out" class="btn btn-warning">⏰ انصراف</button>
            </form>
        </div>
    </div>

    <!-- ===== شريط البحث والفلترة ===== -->
    <div class="card" style="margin-bottom:20px;">
        <div class="card-body">
            <form method="get" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap;">
                <div class="form-group" style="flex:1; min-width:120px;">
                    <label>🔍 بحث</label>
                    <input type="text" name="search" class="form-control" placeholder="اسم الموظف" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="form-group" style="min-width:120px;">
                    <label>التاريخ</label>
                    <input type="date" name="date" class="form-control" value="<?php echo $date_filter; ?>">
                </div>
                <div class="form-group" style="min-width:120px;">
                    <label>الحالة</label>
                    <select name="status" class="form-control">
                        <option value="">الكل</option>
                        <option value="حاضر" <?php echo $status_filter == 'حاضر' ? 'selected' : ''; ?>>حاضر</option>
                        <option value="متأخر" <?php echo $status_filter == 'متأخر' ? 'selected' : ''; ?>>متأخر</option>
                        <option value="غائب" <?php echo $status_filter == 'غائب' ? 'selected' : ''; ?>>غائب</option>
                        <option value="إجازة" <?php echo $status_filter == 'إجازة' ? 'selected' : ''; ?>>إجازة</option>
                    </select>
                </div>
                <div class="form-group" style="min-width:150px;">
                    <label>الموظف</label>
                    <select name="employee" class="form-control">
                        <option value="">الكل</option>
                        <?php mysqli_data_seek($employees_list, 0); while ($e = mysqli_fetch_assoc($employees_list)): ?>
                            <option value="<?php echo $e['emp_id']; ?>" <?php echo $emp_filter == $e['emp_id'] ? 'selected' : ''; ?>><?php echo $e['name']; ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">بحث</button>
                <a href="attendance.php" class="btn btn-secondary">إعادة تعيين</a>
            </form>
        </div>
    </div>

    <!-- ===== جدول سجلات الحضور ===== -->
    <div class="card">
        <div class="card-header">
            <h2>📋 سجلات الحضور</h2>
            <span style="font-size:14px; color:#6b7280;">عرض <?php echo mysqli_num_rows($result); ?> من <?php echo $total_rows; ?></span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>الموظف</th>
                            <th>التاريخ</th>
                            <th>وقت الحضور</th>
                            <th>وقت الانصراف</th>
                            <th>الحالة</th>
                            <?php if ($is_admin): ?>
                            <th>تعديل الحالة</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result) == 0): ?>
                            <tr><td colspan="<?php echo $is_admin ? 7 : 6; ?>" class="empty-state">لا توجد سجلات</td></tr>
                        <?php else: $i = $offset + 1; while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?php echo $i++; ?></td>
                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                <td><?php echo $row['att_date']; ?></td>
                                <td><?php echo $row['check_in'] ?? '--:--'; ?></td>
                                <td><?php echo $row['check_out'] ?? '--:--'; ?></td>
                                <td><span class="status status-<?php echo strtolower($row['status']); ?>"><?php echo $row['status']; ?></span></td>
                                <?php if ($is_admin): ?>
                                <td>
                                    <form method="post" style="display:inline;">
                                        <input type="hidden" name="att_id" value="<?php echo $row['att_id']; ?>">
                                        <select name="status" onchange="this.form.submit()" class="form-control" style="width:auto; display:inline-block; padding:4px 8px;">
                                            <option value="حاضر" <?php echo $row['status']=='حاضر'?'selected':''; ?>>حاضر</option>
                                            <option value="غائب" <?php echo $row['status']=='غائب'?'selected':''; ?>>غائب</option>
                                            <option value="متأخر" <?php echo $row['status']=='متأخر'?'selected':''; ?>>متأخر</option>
                                            <option value="إجازة" <?php echo $row['status']=='إجازة'?'selected':''; ?>>إجازة</option>
                                        </select>
                                        <input type="hidden" name="update_status" value="1">
                                    </form>
                                </td>
                                <?php endif; ?>
                            </tr>
                        <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- ===== ترقيم الصفحات ===== -->
            <?php if ($total_pages > 1): ?>
            <div style="margin-top:20px; text-align:center;">
                <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                    <a href="?search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>&date=<?php echo urlencode($date_filter); ?>&employee=<?php echo $emp_filter; ?>&page=<?php echo $p; ?>" 
                       class="btn btn-sm <?php echo $p == $page ? 'btn-primary' : 'btn-outline'; ?>"><?php echo $p; ?></a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ===== تقرير سريع (للمدير فقط) ===== -->
    <?php if ($is_admin): ?>
    <div class="card" style="margin-top:20px;">
        <div class="card-header">
            <h2>📊 تقرير الحضور الشهري</h2>
            <button class="btn btn-info btn-sm" onclick="location.href='attendance_report.php'">عرض التقرير الكامل</button>
        </div>
        <div class="card-body">
            <table class="table">
                <thead>
                    <tr>
                        <th>الموظف</th>
                        <th>حاضر</th>
                        <th>متأخر</th>
                        <th>غائب</th>
                        <th>إجازة</th>
                        <th>نسبة الحضور</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $month = date('Y-m');
                    $report_sql = "SELECT 
                        e.name,
                        COUNT(CASE WHEN a.status='حاضر' THEN 1 END) as present,
                        COUNT(CASE WHEN a.status='متأخر' THEN 1 END) as late,
                        COUNT(CASE WHEN a.status='غائب' THEN 1 END) as absent,
                        COUNT(CASE WHEN a.status='إجازة' THEN 1 END) as vacation,
                        COUNT(*) as total
                        FROM employees e
                        LEFT JOIN attendance a ON e.emp_id = a.emp_id AND DATE_FORMAT(a.att_date, '%Y-%m') = '$month'
                        WHERE e.status='نشط'
                        GROUP BY e.emp_id
                        ORDER BY e.name";
                    $report_result = mysqli_query($conn, $report_sql);
                    while ($row = mysqli_fetch_assoc($report_result)):
                        $total = $row['total'] ?: 1;
                        $attendance_rate = round(($row['present'] / $total) * 100);
                    ?>
                    <tr>
                        <td><?php echo $row['name']; ?></td>
                        <td><span class="badge-success"><?php echo $row['present']; ?></span></td>
                        <td><span class="badge-warning"><?php echo $row['late']; ?></span></td>
                        <td><span class="badge-danger"><?php echo $row['absent']; ?></span></td>
                        <td><span class="badge-info"><?php echo $row['vacation']; ?></span></td>
                        <td>
                            <div style="display:flex; align-items:center; gap:10px;">
                                <div style="width:100px; height:8px; background:#e5e7eb; border-radius:4px; overflow:hidden;">
                                    <div style="width:<?php echo $attendance_rate; ?>%; height:100%; background:<?php echo $attendance_rate >= 90 ? '#4cd137' : ($attendance_rate >= 70 ? '#f1c40f' : '#e84118'); ?>;"></div>
                                </div>
                                <span><?php echo $attendance_rate; ?>%</span>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include '../Includes/footer.php'; ?>