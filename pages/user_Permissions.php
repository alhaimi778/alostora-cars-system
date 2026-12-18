<?php
// pages/user_permissions.php - صلاحيات مستخدم إضافية
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

if (!isLoggedIn() || $_SESSION['role'] != 'مدير') {
    redirect('index.php');
}

$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$user_id) redirect('users.php');

$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE user_id = $user_id"));

// ===== تحديث صلاحيات المستخدم =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_user_perms'])) {
    $perms = $_POST['perms'] ?? [];
    
    // حذف الصلاحيات القديمة
    mysqli_query($conn, "DELETE FROM user_permissions WHERE user_id = $user_id");
    
    foreach ($perms as $perm_id) {
        $perm_id = intval($perm_id);
        $sql = "INSERT INTO user_permissions (user_id, perm_id) VALUES (?, ?)";
        prepared_query($conn, $sql, 'ii', [$user_id, $perm_id]);
    }
    
    logActivity($conn, $_SESSION['user_id'], 'تحديث صلاحيات مستخدم', "تم تحديث صلاحيات المستخدم {$user['full_name']}");
    displayAlert('تم تحديث الصلاحيات', 'success');
    redirect('users.php');
}

// جلب جميع الصلاحيات
$permissions = mysqli_query($conn, "SELECT * FROM permissions ORDER BY module, perm_name");

// جلب صلاحيات المستخدم الحالية
$user_perms = [];
$res = mysqli_query($conn, "SELECT perm_id FROM user_permissions WHERE user_id = $user_id");
while ($row = mysqli_fetch_assoc($res)) {
    $user_perms[] = $row['perm_id'];
}

$pageTitle = 'صلاحيات المستخدم';
include '../Includes/header.php';
include '../Includes/sidebar.php';
?>

<div class="content">
    <div class="content-header">
        <h1>🔐 صلاحيات المستخدم: <?php echo htmlspecialchars($user['full_name']); ?></h1>
    </div>
    
    <?php echo getAlert(); ?>
    
    <div class="card">
        <div class="card-header">
            <h2>📋 صلاحيات إضافية</h2>
            <span style="font-size:13px; color:#6b7280;">الدور الأساسي: <?php echo $user['role']; ?></span>
        </div>
        <div class="card-body">
            <form method="post">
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
                                <?php echo in_array($p['perm_id'], $user_perms) ? 'checked' : ''; ?>>
                            <?php echo $p['perm_name']; ?>
                        </label>
                    <?php endwhile; ?>
                </div>
                <div style="margin-top:20px;">
                    <button type="submit" name="update_user_perms" class="btn btn-primary">💾 حفظ</button>
                    <a href="users.php" class="btn btn-secondary">↩ رجوع</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../Includes/footer.php'; ?>
