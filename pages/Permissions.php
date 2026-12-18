<?php
// pages/permissions.php - إدارة صلاحيات الأدوار
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

if (!isLoggedIn() || $_SESSION['role'] != 'مدير') {
    redirect('index.php');
}

// ===== تحديث صلاحيات الدور =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_permissions'])) {
    $role = sanitize($_POST['role']);
    $perms = $_POST['perms'] ?? [];
    
    // حذف الصلاحيات القديمة
    mysqli_query($conn, "DELETE FROM role_permissions WHERE role = '$role'");
    
    // إضافة الصلاحيات الجديدة
    foreach ($perms as $perm_id) {
        $perm_id = intval($perm_id);
        $sql = "INSERT INTO role_permissions (role, perm_id) VALUES (?, ?)";
        prepared_query($conn, $sql, 'si', [$role, $perm_id]);
    }
    
    logActivity($conn, $_SESSION['user_id'], 'تحديث صلاحيات', "تم تحديث صلاحيات دور $role");
    displayAlert('تم تحديث الصلاحيات', 'success');
    redirect('permissions.php');
}

// جلب الأدوار
$roles = ['مدير', 'موظف', 'محاسب'];

// جلب الصلاحيات
$permissions = mysqli_query($conn, "SELECT * FROM permissions ORDER BY module, perm_name");

// جلب الصلاحيات لكل دور
$role_perms = [];
foreach ($roles as $role) {
    $res = mysqli_query($conn, "SELECT perm_id FROM role_permissions WHERE role = '$role'");
    $role_perms[$role] = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $role_perms[$role][] = $row['perm_id'];
    }
}

$pageTitle = 'إدارة الصلاحيات';
include '../Includes/header.php';
include '../Includes/sidebar.php';
?>

<div class="content">
    <button class="mobile-menu-btn" onclick="toggleSidebar()">☰ القائمة</button>
    
    <div class="content-header">
        <h1>🔐 إدارة الصلاحيات</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo getInitials($_SESSION['full_name']); ?></div>
            <div><?php echo $_SESSION['full_name']; ?></div>
        </div>
    </div>
    
    <?php echo getAlert(); ?>
    
    <?php foreach ($roles as $role): ?>
    <div class="card" style="margin-bottom:20px;">
        <div class="card-header">
            <h2>👤 دور: <?php echo $role; ?></h2>
        </div>
        <div class="card-body">
            <form method="post">
                <input type="hidden" name="role" value="<?php echo $role; ?>">
                <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(200px, 1fr)); gap:10px;">
                    <?php 
                    $current_module = '';
                    mysqli_data_seek($permissions, 0);
                    while ($p = mysqli_fetch_assoc($permissions)):
                        if ($p['module'] != $current_module):
                            $current_module = $p['module'];
                    ?>
                        <div style="grid-column:1/-1; font-weight:bold; color:#1e3a8a; margin-top:10px; border-bottom:1px solid #e5e7eb; padding-bottom:5px;">
                            📂 <?php echo $p['module']; ?>
                        </div>
                    <?php endif; ?>
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                            <input type="checkbox" name="perms[]" value="<?php echo $p['perm_id']; ?>"
                                <?php echo in_array($p['perm_id'], $role_perms[$role]) ? 'checked' : ''; ?>>
                            <?php echo $p['perm_name']; ?>
                        </label>
                    <?php endwhile; ?>
                </div>
                <div style="margin-top:20px;">
                    <button type="submit" name="update_permissions" class="btn btn-primary">💾 حفظ صلاحيات <?php echo $role; ?></button>
                </div>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php include '../Includes/footer.php'; ?>