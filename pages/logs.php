<?php
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

if (!isLoggedIn() || $_SESSION['role'] != 'مدير') {
    redirect('../index.php');
}

// تصفية حسب المستخدم أو الإجراء
$user_filter = isset($_GET['user']) ? intval($_GET['user']) : 0;
$action_filter = isset($_GET['action']) ? sanitize($_GET['action']) : '';

$sql = "SELECT l.*, u.full_name FROM activity_logs l LEFT JOIN users u ON l.user_id = u.user_id WHERE 1=1";
if ($user_filter) $sql .= " AND l.user_id = $user_filter";
if ($action_filter) $sql .= " AND l.action LIKE '%$action_filter%'";
$sql .= " ORDER BY l.created_at DESC LIMIT 500";

$result = mysqli_query($conn, $sql);

$pageTitle = 'سجل النشاطات';
include '../Includes/header.php';
include '../Includes/sidebar.php';
?>
<link rel="stylesheet" href="style.css">
<div class="content">
    <button class="mobile-menu-btn" onclick="toggleSidebar()">☰ القائمة</button>

    <div class="content-header">
        <h1>📋 سجل نشاطات النظام</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo getInitials($_SESSION['full_name']); ?></div>
            <div><?php echo $_SESSION['full_name']; ?></div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>فلترة</h2>
        </div>
        <div class="card-body">
            <form method="get" style="display: flex; gap: 10px; flex-wrap: wrap;">
                <select name="user" class="form-control" style="width:200px;">
                    <option value="">جميع المستخدمين</option>
                    <?php
                    $users = mysqli_query($conn, "SELECT user_id, full_name FROM users WHERE status='نشط'");
                    while ($u = mysqli_fetch_assoc($users)) {
                        $selected = ($user_filter == $u['user_id']) ? 'selected' : '';
                        echo "<option value='{$u['user_id']}' $selected>{$u['full_name']}</option>";
                    }
                    ?>
                </select>
                <input type="text" name="action" class="form-control" placeholder="الإجراء" value="<?php echo $action_filter; ?>" style="flex:1;">
                <button type="submit" class="btn btn-primary">🔍 بحث</button>
                <a href="logs.php" class="btn btn-secondary">🔄 إعادة تعيين</a>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>السجلات</h2>
        </div>
        <div class="card-body">
            <table class="table">
                <thead>
                    <tr>
                        <th>التاريخ</th>
                        <th>المستخدم</th>
                        <th>الإجراء</th>
                        <th>الوصف</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?php echo $row['created_at']; ?></td>
                        <td><?php echo $row['full_name'] ?: 'غير معروف'; ?></td>
                        <td><?php echo $row['action']; ?></td>
                        <td><?php echo $row['description']; ?></td>
                        <td><?php echo $row['ip_address']; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../Includes/footer.php'; ?>