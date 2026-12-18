<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// pages/invoices.php - إدارة الفواتير مع تصميم المودال الجديد + نوع الفاتورة
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

if (!isLoggedIn()) {
    redirect('../index.php');
}

// ===== التحقق من صلاحية عرض الفواتير =====
if (!has_permission('invoices_view')) {
    displayAlert('⚠️ لا تملك صلاحية الوصول إلى هذه الصفحة', 'error');
    redirect('home.php');
    exit();
}

// ============================================================
// ميزة الدفع السريع
// ============================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['process_quick_payment'])) {
    if (!has_permission('invoices_edit')) {
        displayAlert('⚠️ لا تملك صلاحية تعديل الفواتير', 'error');
        redirect('invoices.php');
        exit();
    }
    $invoice_id = intval($_POST['invoice_id']);
    $payment_method = sanitize($_POST['payment_method']);
    $sql = "UPDATE invoices SET status = 'مدفوعة' WHERE invoice_id = ?";
    $stmt = prepared_query($conn, $sql, 'i', [$invoice_id]);
    if ($stmt) {
        logActivity($conn, $_SESSION['user_id'], 'تسديد فاتورة', "تم تسديد الفاتورة رقم $invoice_id طريقة الدفع: $payment_method");
        displayAlert('تم سداد الفاتورة بنجاح وتحويل حالتها إلى مدفوعة', 'success');
    } else {
        displayAlert('حدث خطأ أثناء معالجة عملية السداد', 'error');
    }
    redirect('invoices.php');
}

// ============================================================
// حذف فاتورة
// ============================================================
if (isset($_GET['delete'])) {
    if (!has_permission('invoices_delete')) {
        displayAlert('⚠️ لا تملك صلاحية حذف الفواتير', 'error');
        redirect('invoices.php');
        exit();
    }
    $invoice_id = intval($_GET['delete']);
    $sql = "DELETE FROM invoices WHERE invoice_id = ?";
    $stmt = prepared_query($conn, $sql, 'i', [$invoice_id]);
    if ($stmt) {
        logActivity($conn, $_SESSION['user_id'], 'حذف فاتورة', "تم حذف الفاتورة رقم $invoice_id");
        displayAlert('تم حذف الفاتورة', 'success');
    } else {
        displayAlert('حدث خطأ', 'error');
    }
    redirect('invoices.php');
}

// ============================================================
// إضافة فاتورة (مع الحقول الجديدة ونوع الفاتورة)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_invoice'])) {
    if (!has_permission('invoices_add')) {
        displayAlert('⚠️ لا تملك صلاحية إضافة فواتير', 'error');
        redirect('invoices.php');
        exit();
    }
    $invoice_no = 'INV-' . time();
    $invoice_type = sanitize($_POST['invoice_type']);
    $customer_name = sanitize($_POST['customer_name']);
    $customer_phone = sanitize($_POST['customer_phone']);
    $total_amount = floatval($_POST['total_amount']);
    $tax_amount = floatval($_POST['tax_amount']);
    $status = sanitize($_POST['status']);
    $user_id = $_SESSION['user_id'];

    $payment_method = sanitize($_POST['payment_method']);
    $paid_amount = floatval($_POST['paid_amount']);
    $notes = sanitize($_POST['notes']);

    $sql = "INSERT INTO invoices (invoice_no, invoice_type, customer_name, customer_phone, total_amount, tax_amount, status, user_id, payment_method, paid_amount, notes) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = prepared_query($conn, $sql, 'ssssddsssds', [$invoice_no, $invoice_type, $customer_name, $customer_phone, $total_amount, $tax_amount, $status, $user_id, $payment_method, $paid_amount, $notes]);

    if ($stmt) {
        $invoice_id = mysqli_insert_id($conn);
        $descriptions = $_POST['description'];
        $quantities = $_POST['quantity'];
        $unit_prices = $_POST['unit_price'];
        $product_ids = $_POST['product_id'];

        for ($i = 0; $i < count($descriptions); $i++) {
            if (!empty($descriptions[$i])) {
                $desc = sanitize($descriptions[$i]);
                $qty = intval($quantities[$i]);
                $price = floatval($unit_prices[$i]);
                $total = $qty * $price;
                $product_id = !empty($product_ids[$i]) ? intval($product_ids[$i]) : null;
                $sql_item = "INSERT INTO invoice_items (invoice_id, product_id, description, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?, ?)";
                prepared_query($conn, $sql_item, 'iisidd', [$invoice_id, $product_id, $desc, $qty, $price, $total]);
            }
        }
        logActivity($conn, $user_id, 'إضافة فاتورة', "تم إضافة فاتورة $invoice_no");
        displayAlert('تم إضافة الفاتورة بنجاح', 'success');
    } else {
        displayAlert('حدث خطأ أثناء الإضافة', 'error');
    }
    redirect('invoices.php');
}

// ============================================================
// تعديل فاتورة
// ============================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_invoice'])) {
    if (!has_permission('invoices_edit')) {
        displayAlert('⚠️ لا تملك صلاحية تعديل الفواتير', 'error');
        redirect('invoices.php');
        exit();
    }
    $invoice_id = intval($_POST['invoice_id']);
    $invoice_type = sanitize($_POST['invoice_type']);
    $customer_name = sanitize($_POST['customer_name']);
    $customer_phone = sanitize($_POST['customer_phone']);
    $total_amount = floatval($_POST['total_amount']);
    $tax_amount = floatval($_POST['tax_amount']);
    $status = sanitize($_POST['status']);
    $payment_method = sanitize($_POST['payment_method']);
    $paid_amount = floatval($_POST['paid_amount']);
    $notes = sanitize($_POST['notes']);

    $sql = "UPDATE invoices SET customer_name=?, customer_phone=?, total_amount=?, tax_amount=?, status=?, invoice_type=?, payment_method=?, paid_amount=?, notes=? WHERE invoice_id=?";
    $stmt = prepared_query($conn, $sql, 'ssddsissdsi', [$customer_name, $customer_phone, $total_amount, $tax_amount, $status, $invoice_type, $payment_method, $paid_amount, $notes, $invoice_id]);

    if ($stmt) {
        mysqli_query($conn, "DELETE FROM invoice_items WHERE invoice_id = $invoice_id");
        $descriptions = $_POST['description'];
        $quantities = $_POST['quantity'];
        $unit_prices = $_POST['unit_price'];
        $product_ids = $_POST['product_id'];

        for ($i = 0; $i < count($descriptions); $i++) {
            if (!empty($descriptions[$i])) {
                $desc = sanitize($descriptions[$i]);
                $qty = intval($quantities[$i]);
                $price = floatval($unit_prices[$i]);
                $total = $qty * $price;
                $product_id = !empty($product_ids[$i]) ? intval($product_ids[$i]) : null;
                $sql_item = "INSERT INTO invoice_items (invoice_id, product_id, description, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?, ?)";
                prepared_query($conn, $sql_item, 'iisidd', [$invoice_id, $product_id, $desc, $qty, $price, $total]);
            }
        }
        logActivity($conn, $_SESSION['user_id'], 'تعديل فاتورة', "تم تعديل الفاتورة رقم $invoice_id");
        displayAlert('تم تعديل الفاتورة', 'success');
    } else {
        displayAlert('حدث خطأ', 'error');
    }
    redirect('invoices.php');
}

// ============================================================
// جلب الفواتير
// ============================================================
$sql = "SELECT * FROM invoices ORDER BY invoice_id DESC";
$result = mysqli_query($conn, $sql);

$pageTitle = 'الفواتير';
include '../Includes/header.php';
include '../Includes/sidebar.php';
?>

<style>
/* تنسيقات المودال الجديد */
.modal {
    position: fixed; top: 0; left: 0; width: 100%; height: 100%;
    background: rgba(0,0,0,0.6); display: none; justify-content: center; align-items: center;
    z-index: 9999; backdrop-filter: blur(3px);
}
.modal-content {
    background: #ffffff; border-radius: 12px; padding: 25px 30px;
    width: 95%; max-width: 950px; max-height: 95vh; overflow-y: auto;
    box-shadow: 0 10px 30px rgba(0,0,0,0.3); animation: modalSlide 0.3s ease;
    direction: rtl;
}
@keyframes modalSlide { from { transform: translateY(-30px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
.modal-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e5e7eb; padding-bottom: 15px; margin-bottom: 15px; }
.modal-header h3 { margin: 0; font-size: 22px; color: #1e3a8a; }
.modal-close { background: none; border: none; font-size: 28px; cursor: pointer; color: #6b7280; }
.modal-close:hover { color: #dc2626; }

/* تنسيق الحقول بالصفوف الأفقية */
.row-flex { display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 15px; align-items: flex-end; }
.col-full { flex: 1 1 100%; }
.col-1 { flex: 1 1 100%; }
@media (min-width: 640px) {
    .col-md-3 { flex: 1 1 calc(25% - 15px); }
    .col-md-4 { flex: 1 1 calc(33.33% - 15px); }
    .col-md-6 { flex: 1 1 calc(50% - 15px); }
    .col-md-8 { flex: 1 1 calc(66.66% - 15px); }
}

.form-label { display: block; font-size: 14px; font-weight: 600; color: #374151; margin-bottom: 5px; }
.form-control { width: 100%; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; transition: 0.2s; }
.form-control:focus { border-color: #2563eb; outline: none; box-shadow: 0 0 0 2px rgba(37,99,235,0.2); }

/* تنسيق قسم البنود */
.items-container { background: #f9fafb; padding: 15px; border-radius: 8px; margin-bottom: 15px; border: 1px solid #e5e7eb; }
.items-header { display: flex; align-items: center; gap: 8px; font-weight: bold; color: #374151; margin-bottom: 15px; }
.item-row { display: flex; gap: 10px; margin-bottom: 10px; align-items: center; }
.item-row .col-desc { flex: 3; }
.item-row .col-qty { flex: 1; max-width: 80px; }
.item-row .col-price { flex: 1.5; max-width: 120px; }
.item-row .col-total { flex: 1.5; max-width: 120px; text-align: center; font-weight: bold; color: #1e3a8a; }
.item-row .col-action { flex: 0 0 40px; }
.btn-remove-item { background: #ef4444; color: white; border: none; width: 40px; height: 40px; border-radius: 6px; cursor: pointer; transition: 0.2s; font-weight: bold; }
.btn-remove-item:hover { background: #dc2626; }
.btn-add-item { background: #0ea5e9; color: white; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-weight: bold; transition: 0.2s; }
.btn-add-item:hover { background: #0284c7; }

/* الملاحظات */
.notes-area { width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; min-height: 60px; resize: vertical; font-family: inherit; }

/* الأزرار السفلية */
.modal-footer { display: flex; justify-content: flex-end; gap: 10px; padding-top: 20px; border-top: 1px solid #e5e7eb; margin-top: 20px; flex-wrap: wrap; }
.btn-save { background: #22c55e; color: white; padding: 12px 30px; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; transition: 0.2s; }
.btn-save:hover { background: #16a34a; }
.btn-cancel { background: #f3f4f6; color: #374151; padding: 12px 30px; border: 1px solid #d1d5db; border-radius: 6px; font-weight: bold; cursor: pointer; transition: 0.2s; }
.btn-cancel:hover { background: #e5e7eb; }

/* حالة الفاتورة */
.status { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
.status-مدفوعة { background: #d1fae5; color: #065f46; }
.status-معلقة { background: #fef3c7; color: #92400e; }
.status-ملغاة { background: #fee2e2; color: #991b1b; }

/* البحث في الجدول */
.filter-row { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 15px; align-items: center; }
.filter-row input, .filter-row select { padding: 8px; border: 1px solid #d1d5db; border-radius: 6px; background: white; font-size: 14px; }
</style>

<!-- jQuery UI -->
<link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>

<div class="content">
    <div class="content-header">
        <h1>🧾 إدارة الفواتير</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo getInitials($_SESSION['full_name']); ?></div>
            <div><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
        </div>
    </div>

    <?php echo getAlert(); ?>

    <div class="card">
        <div class="card-header">
            <h2>قائمة الفواتير</h2>
            <?php if (has_permission('invoices_add')): ?>
                <button class="btn btn-success" onclick="openAddModal()">➕ إضافة فاتورة</button>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <!-- محرك البحث للجدول -->
            <div class="filter-row">
                <input type="text" id="search_invoice_no" placeholder="رقم الفاتورة" style="width:150px;">
                <input type="text" id="search_customer" placeholder="العميل/المورد" style="width:150px;">
                <input type="date" id="search_date" style="width:150px;">
                <select id="search_status" style="width:150px;">
                    <option value="">الحالة (الكل)</option>
                    <option value="مدفوعة">مدفوعة</option>
                    <option value="معلقة">معلقة</option>
                    <option value="ملغاة">ملغاة</option>
                </select>
                <select id="search_type" style="width:150px;">
                    <option value="">النوع (الكل)</option>
                    <option value="sales">مبيعات</option>
                    <option value="purchase">مشتريات</option>
                </select>
                <button class="btn btn-sm btn-secondary" onclick="resetFilters()">إعادة تعيين</button>
            </div>

            <table class="table">
                <thead><tr><th>رقم الفاتورة</th><th>النوع</th><th>العميل/المورد</th><th>التاريخ</th><th>المبلغ</th><th>الحالة</th><th>الإجراءات</th></tr></thead>
                <tbody>
                    <?php if (mysqli_num_rows($result) == 0): ?>
                        <tr><td colspan="7" class="empty-state">لا توجد فواتير</td></tr>
                    <?php else: while($row = mysqli_fetch_assoc($result)): ?>
                    <tr data-type="<?php echo $row['invoice_type']; ?>">
                        <td><?php echo $row['invoice_no']; ?></td>
                        <td><?php echo ($row['invoice_type'] == 'sales') ? 'مبيعات' : 'مشتريات'; ?></td>
                        <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
                        <td><?php echo date('Y-m-d', strtotime($row['invoice_date'])); ?></td>
                        <td><?php echo formatCurrency($row['total_amount']); ?></td>
                        <td><span class="status status-<?php echo strtolower($row['status']); ?>"><?php echo $row['status']; ?></span></td>
                        <td>
                            <?php if (has_permission('invoices_view')): ?>
                                <button class="btn btn-sm btn-info" onclick="viewInvoice(<?php echo $row['invoice_id']; ?>)">👁️</button>
                            <?php endif; ?>
                            <?php if (has_permission('invoices_edit')): ?>
                                <button class="btn btn-sm btn-warning" onclick="openEditModal(<?php echo $row['invoice_id']; ?>)">✏️</button>
                                <?php if ($row['status'] != 'مدفوعة'): ?>
                                    <button class="btn btn-sm btn-success" onclick="openQuickPaymentModal(<?php echo $row['invoice_id']; ?>, '<?php echo $row['invoice_no']; ?>', <?php echo $row['total_amount']; ?>)" title="تسديد سريع">💳 سداد</button>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php if (has_permission('invoices_delete')): ?>
                                <a href="?delete=<?php echo $row['invoice_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('حذف الفاتورة؟')">🗑️</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ==================== مودال الإضافة ==================== -->
<div id="addModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>➕ إضافة فاتورة جديدة</h3>
            <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form method="post" id="addForm" onsubmit="return validateForm('add')">
                <input type="hidden" name="add_invoice" value="1">

                <!-- الصف الأول: نوع الفاتورة والبحث -->
                <div class="row-flex">
                    <div class="col-md-3 col-1">
                        <label class="form-label">* نوع الفاتورة</label>
                        <select name="invoice_type" id="add_invoice_type" class="form-control" required>
                            <option value="sales">مبيعات</option>
                            <option value="purchase">مشتريات</option>
                        </select>
                    </div>
                    <div class="col-md-9 col-1">
                        <label class="form-label">🔍 ابحث عن السيارة / الماركة / الموديل / المنتج</label>
                        <input type="text" id="add_search_product" class="form-control" placeholder="اكتب للبحث...">
                    </div>
                </div>

                <!-- الصف الثاني: الإجمالي، الضريبة، طريقة الدفع، المدفوع -->
                <div class="row-flex">
                    <div class="col-md-3 col-1">
                        <label class="form-label">* الإجمالي النهائي</label>
                        <input type="number" step="0.01" name="total_amount" id="add_total" class="form-control" readonly>
                    </div>
                    <div class="col-md-3 col-1">
                        <label class="form-label">الضريبة (%)</label>
                        <input type="number" step="0.01" name="tax_amount" id="add_tax" value="0" class="form-control" oninput="calculateTotals('add')">
                    </div>
                    <div class="col-md-3 col-1">
                        <label class="form-label">طريقة الدفع</label>
                        <select name="payment_method" id="add_payment_method" class="form-control">
                            <option value="">---</option>
                            <option value="نقدي">نقدي</option>
                            <option value="شبكة">شبكة</option>
                            <option value="تحويل بنكي">تحويل بنكي</option>
                        </select>
                    </div>
                    <div class="col-md-3 col-1">
                        <label class="form-label">المدفوع الآن</label>
                        <input type="number" step="0.01" name="paid_amount" id="add_paid_amount" value="0" class="form-control">
                    </div>
                </div>

                <!-- الصف الثالث: العميل والهاتف -->
                <div class="row-flex">
                    <div class="col-md-6 col-1">
                        <label class="form-label">اسم العميل / المورد *</label>
                        <input type="text" name="customer_name" id="add_customer_name" class="form-control" required>
                    </div>
                    <div class="col-md-6 col-1">
                        <label class="form-label">رقم الهاتف</label>
                        <input type="text" name="customer_phone" id="add_customer_phone" class="form-control">
                    </div>
                </div>

                <!-- الصف الرابع: البنود -->
                <div class="items-container">
                    <div class="items-header"><span>📋 خدمات / شروط إضافية</span></div>
                    <div id="addItemsContainer">
                        <div class="item-row">
                            <div class="col-desc">
                                <input type="text" name="description[]" class="form-control" placeholder="وصف" required>
                                <input type="hidden" name="product_id[]" class="product-id" value="">
                            </div>
                            <div class="col-qty"><input type="number" name="quantity[]" class="form-control qty" value="1" min="1" required></div>
                            <div class="col-price"><input type="number" step="0.01" name="unit_price[]" class="form-control unit-price" required></div>
                            <div class="col-total"><input type="text" class="form-control item-total" readonly style="border:none; background:transparent; font-weight:bold;"></div>
                            <div class="col-action"><button type="button" class="btn-remove-item" onclick="removeItem(this)">✕</button></div>
                        </div>
                    </div>
                    <button type="button" class="btn-add-item" onclick="addItemRow('add')">➕ إضافة بند</button>
                </div>

                <!-- الصف الخامس: الملاحظات -->
                <div class="row-flex">
                    <div class="col-full">
                        <label class="form-label">📝 ملاحظات</label>
                        <textarea name="notes" id="add_notes" class="notes-area" placeholder="أي ملاحظات إضافية..."></textarea>
                    </div>
                </div>

                <!-- الصف السادس: الأزرار -->
                <div class="modal-footer">
                    <button type="submit" class="btn-save">🔒 حفظ الفاتورة</button>
                    <button type="button" class="btn-cancel" onclick="closeModal('addModal')">إلغاء</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== مودال التعديل ==================== -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>✏️ تعديل فاتورة</h3>
            <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form method="post" id="editForm" onsubmit="return validateForm('edit')">
                <input type="hidden" name="edit_invoice" value="1">
                <input type="hidden" name="invoice_id" id="edit_invoice_id">

                <!-- الصف الأول: نوع الفاتورة والبحث -->
                <div class="row-flex">
                    <div class="col-md-3 col-1">
                        <label class="form-label">* نوع الفاتورة</label>
                        <select name="invoice_type" id="edit_invoice_type" class="form-control" required>
                            <option value="sales">مبيعات</option>
                            <option value="purchase">مشتريات</option>
                        </select>
                    </div>
                    <div class="col-md-9 col-1">
                        <label class="form-label">🔍 ابحث عن السيارة / الماركة / الموديل</label>
                        <input type="text" id="edit_search_product" class="form-control" placeholder="اكتب للبحث...">
                    </div>
                </div>

                <!-- الصف الثاني: الإجمالي، الضريبة، الدفع -->
                <div class="row-flex">
                    <div class="col-md-3 col-1">
                        <label class="form-label">* الإجمالي النهائي</label>
                        <input type="number" step="0.01" name="total_amount" id="edit_total" class="form-control" readonly>
                    </div>
                    <div class="col-md-3 col-1">
                        <label class="form-label">الضريبة (%)</label>
                        <input type="number" step="0.01" name="tax_amount" id="edit_tax" value="0" class="form-control" oninput="calculateTotals('edit')">
                    </div>
                    <div class="col-md-3 col-1">
                        <label class="form-label">طريقة الدفع</label>
                        <select name="payment_method" id="edit_payment_method" class="form-control">
                            <option value="">---</option>
                            <option value="نقدي">نقدي</option>
                            <option value="شبكة">شبكة</option>
                            <option value="تحويل بنكي">تحويل بنكي</option>
                        </select>
                    </div>
                    <div class="col-md-3 col-1">
                        <label class="form-label">المدفوع الآن</label>
                        <input type="number" step="0.01" name="paid_amount" id="edit_paid_amount" value="0" class="form-control">
                    </div>
                </div>

                <!-- الصف الثالث: العميل والهاتف -->
                <div class="row-flex">
                    <div class="col-md-6 col-1">
                        <label class="form-label">اسم العميل / المورد *</label>
                        <input type="text" name="customer_name" id="edit_customer_name" class="form-control" required>
                    </div>
                    <div class="col-md-6 col-1">
                        <label class="form-label">رقم الهاتف</label>
                        <input type="text" name="customer_phone" id="edit_customer_phone" class="form-control">
                    </div>
                </div>

                <!-- الصف الرابع: البنود -->
                <div class="items-container">
                    <div class="items-header"><span>📋 خدمات / شروط إضافية</span></div>
                    <div id="editItemsContainer"></div>
                    <button type="button" class="btn-add-item" onclick="addItemRow('edit')">➕ إضافة بند</button>
                </div>

                <!-- الصف الخامس: الملاحظات -->
                <div class="row-flex">
                    <div class="col-full">
                        <label class="form-label">📝 ملاحظات</label>
                        <textarea name="notes" id="edit_notes" class="notes-area" placeholder="أي ملاحظات إضافية..."></textarea>
                    </div>
                </div>

                <!-- الصف السادس: الأزرار -->
                <div class="modal-footer">
                    <button type="submit" class="btn-save">🔒 تحديث الفاتورة</button>
                    <button type="button" class="btn-cancel" onclick="closeModal('editModal')">إلغاء</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== مودال الدفع السريع ==================== -->
<div id="quickPaymentModal" class="modal">
    <div class="modal-content" style="max-width: 480px;">
        <div class="modal-header"><h3>💳 إتمام عملية السداد</h3><button class="modal-close" onclick="closeModal('quickPaymentModal')">&times;</button></div>
        <div class="modal-body">
            <form method="post" action="">
                <input type="hidden" name="process_quick_payment" value="1">
                <input type="hidden" name="invoice_id" id="quick_pay_invoice_id">
                <div style="background:#f0f9ff; border:1px solid #bae6fd; padding:15px; border-radius:8px; margin-bottom:20px; text-align:center;">
                    <span style="color:#0369a1; font-size:14px; display:block;">رقم الفاتورة</span>
                    <strong style="color:#0369a1; font-size:18px; display:block;" id="quick_pay_invoice_no">---</strong>
                    <hr style="border:0; border-top:1px solid #e0f2fe; margin:10px 0;">
                    <span style="color:#1e293b; font-size:14px; display:block;">المبلغ المستحق للدفع</span>
                    <strong style="color:#16a34a; font-size:24px; display:block;" id="quick_pay_total_amount">0.00 ريال</strong>
                </div>
                <div class="form-group" style="margin-bottom:15px;">
                    <label style="font-weight:600; display:block; margin-bottom:8px;">اختر طريقة الدفع *</label>
                    <select name="payment_method" class="form-control" required style="width:100%; padding:10px; border-radius:6px; border:1px solid #cbd5e1;">
                        <option value="نقدي">💵 نقدي</option>
                        <option value="شبكة">💳 مدى / شبكة</option>
                        <option value="تحويل بنكي">🏦 تحويل بنكي</option>
                    </select>
                </div>
                <div class="modal-footer" style="margin-top:20px; padding-top:15px;">
                    <button type="button" class="btn-cancel" onclick="closeModal('quickPaymentModal')">إلغاء</button>
                    <button type="submit" class="btn-save">✅ تأكيد استلام المبلغ</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== جافا سكريبت ==================== -->
<script>
// ============================================================
// دوال البحث والتصفية للجدول
// ============================================================
function filterTable() {
    const inputs = {
        no: document.getElementById('search_invoice_no').value.toLowerCase(),
        customer: document.getElementById('search_customer').value.toLowerCase(),
        date: document.getElementById('search_date').value,
        status: document.getElementById('search_status').value,
        type: document.getElementById('search_type').value
    };
    document.querySelectorAll('.table tbody tr').forEach(row => {
        if (row.querySelector('.empty-state')) return;
        const cells = row.querySelectorAll('td'); if (cells.length < 7) return;
        const no = cells[0].textContent.toLowerCase();
        const type = row.getAttribute('data-type') || '';
        const customer = cells[2].textContent.toLowerCase();
        const date = cells[3].textContent.trim();
        const status = cells[5].textContent.trim();
        let match = true;
        if (inputs.no && !no.includes(inputs.no)) match = false;
        if (inputs.customer && !customer.includes(inputs.customer)) match = false;
        if (inputs.date && date !== inputs.date) match = false;
        if (inputs.status && status !== inputs.status) match = false;
        if (inputs.type && type !== inputs.type) match = false;
        row.style.display = match ? '' : 'none';
    });
}
function resetFilters() {
    document.querySelectorAll('.filter-row input, .filter-row select').forEach(el => { if(el.value) el.value=''; if(el.selectedIndex) el.selectedIndex=0; });
    filterTable();
}
document.querySelectorAll('.filter-row input, .filter-row select').forEach(el => {
    el.addEventListener('input', filterTable);
    el.addEventListener('change', filterTable);
});

// ============================================================
// دوال البحث الذكي (Autocomplete)
// ============================================================
function attachAutocomplete(inputElement, type) {
    $(inputElement).autocomplete({
        source: function(request, response) {
            $.ajax({
                url: 'search_products.php',
                data: { term: request.term, type: type },
                dataType: 'json',
                success: function(data) { response(data); }
            });
        },
        minLength: 2,
        select: function(event, ui) {
            const row = $(this).closest('.item-row');
            const priceInput = row.find('.unit-price');
            const productIdInput = row.find('.product-id');
            priceInput.val(ui.item.price);
            if (productIdInput) productIdInput.val(ui.item.id);
            updateRowTotal(row[0]);
            return true;
        }
    });
}
function attachCustomerAutocomplete(inputElement, type) {
    $(inputElement).autocomplete({
        source: function(request, response) {
            $.ajax({
                url: 'search_customers.php',
                data: { term: request.term, type: type, field: 'name' },
                dataType: 'json',
                success: function(data) { response(data); }
            });
        },
        minLength: 2,
        select: function(event, ui) {
            const phoneInput = document.getElementById('add_customer_phone') || document.getElementById('edit_customer_phone');
            if (phoneInput && ui.item.phone) phoneInput.value = ui.item.phone;
            return true;
        }
    });
}
function attachPhoneAutocomplete(inputElement, type) {
    $(inputElement).autocomplete({
        source: function(request, response) {
            $.ajax({
                url: 'search_customers.php',
                data: { term: request.term, type: type, field: 'phone' },
                dataType: 'json',
                success: function(data) { response(data); }
            });
        },
        minLength: 2,
        select: function(event, ui) {
            const nameInput = document.getElementById('add_customer_name') || document.getElementById('edit_customer_name');
            const phoneInput = document.getElementById('add_customer_phone') || document.getElementById('edit_customer_phone');
            if (nameInput) nameInput.value = ui.item.name;
            if (phoneInput) phoneInput.value = ui.item.phone;
            return true;
        }
    });
}

// ============================================================
// دوال حساب المجاميع وإدارة الصفوف
// ============================================================
function updateRowTotal(row) {
    const qty = row.querySelector('.qty');
    const price = row.querySelector('.unit-price');
    const totalField = row.querySelector('.item-total');
    const q = parseFloat(qty.value) || 0;
    const p = parseFloat(price.value) || 0;
    totalField.value = (q * p).toFixed(2);
    const container = row.closest('#addItemsContainer') ? 'add' : 'edit';
    calculateTotals(container);
}
function attachEventsToRow(row, type) {
    const qty = row.querySelector('.qty');
    const price = row.querySelector('.unit-price');
    const descInput = row.querySelector('input[name="description[]"]');
    qty.addEventListener('input', () => updateRowTotal(row));
    price.addEventListener('input', () => updateRowTotal(row));
    if (descInput) attachAutocomplete(descInput, type);
}
function addItemRow(type) {
    const container = document.getElementById(type + 'ItemsContainer');
    const row = document.createElement('div');
    row.className = 'item-row';
    row.innerHTML = `
        <div class="col-desc">
            <input type="text" name="description[]" class="form-control" placeholder="وصف" required>
            <input type="hidden" name="product_id[]" class="product-id" value="">
        </div>
        <div class="col-qty"><input type="number" name="quantity[]" class="form-control qty" value="1" min="1" required></div>
        <div class="col-price"><input type="number" step="0.01" name="unit_price[]" class="form-control unit-price" required></div>
        <div class="col-total"><input type="text" class="form-control item-total" readonly style="border:none; background:transparent; font-weight:bold;"></div>
        <div class="col-action"><button type="button" class="btn-remove-item" onclick="removeItem(this)">✕</button></div>
    `;
    container.appendChild(row);
    const currentType = document.getElementById(type + '_invoice_type').value;
    attachEventsToRow(row, currentType);
}
function removeItem(btn) {
    const container = btn.closest('.item-row').parentElement;
    if (container.children.length > 1) {
        btn.closest('.item-row').remove();
        const type = container.id.includes('add') ? 'add' : 'edit';
        calculateTotals(type);
    } else alert('يجب وجود بند واحد على الأقل.');
}
function calculateTotals(type) {
    const container = document.getElementById(type + 'ItemsContainer');
    let subtotal = 0;
    container.querySelectorAll('.item-total').forEach(f => { subtotal += parseFloat(f.value) || 0; });
    const tax = parseFloat(document.getElementById(type + '_tax').value) || 0;
    const taxAmount = subtotal * (tax / 100);
    const grandTotal = subtotal + taxAmount;
    document.getElementById(type + '_total').value = grandTotal.toFixed(2);
}
function validateForm(type) {
    const rows = document.querySelectorAll('#' + type + 'ItemsContainer .item-row');
    for (let row of rows) {
        const desc = row.querySelector('input[name="description[]"]');
        const qty = row.querySelector('.qty');
        const price = row.querySelector('.unit-price');
        if (!desc.value.trim() || !qty.value || !price.value) { alert('يرجى ملء جميع بنود الفاتورة بشكل صحيح.'); return false; }
    }
    return true;
}

// ============================================================
// دوال فتح وإغلاق المودالات
// ============================================================
function closeModal(id) { document.getElementById(id).style.display = 'none'; }

function openAddModal() {
    document.getElementById('addModal').style.display = 'flex';
    document.getElementById('addForm').reset();
    document.getElementById('add_total').value = '0.00';

    const type = document.getElementById('add_invoice_type').value;
    const nameInput = document.getElementById('add_customer_name');
    const phoneInput = document.getElementById('add_customer_phone');
    attachCustomerAutocomplete(nameInput, type);
    attachPhoneAutocomplete(phoneInput, type);

    const container = document.getElementById('addItemsContainer');
    container.innerHTML = `
        <div class="item-row">
            <div class="col-desc">
                <input type="text" name="description[]" class="form-control" placeholder="وصف" required>
                <input type="hidden" name="product_id[]" class="product-id" value="">
            </div>
            <div class="col-qty"><input type="number" name="quantity[]" class="form-control qty" value="1" min="1" required></div>
            <div class="col-price"><input type="number" step="0.01" name="unit_price[]" class="form-control unit-price" required></div>
            <div class="col-total"><input type="text" class="form-control item-total" readonly style="border:none; background:transparent; font-weight:bold;"></div>
            <div class="col-action"><button type="button" class="btn-remove-item" onclick="removeItem(this)">✕</button></div>
        </div>
    `;
    attachEventsToRow(container.querySelector('.item-row'), type);
    calculateTotals('add');
}

function openEditModal(invoice_id) {
    fetch('get_invoice_data.php?id=' + invoice_id)
        .then(res => res.json())
        .then(data => {
            if (data.error) { alert('خطأ: ' + data.error); return; }
            document.getElementById('edit_invoice_id').value = data.invoice_id;
            document.getElementById('edit_invoice_type').value = data.invoice_type;
            document.getElementById('edit_customer_name').value = data.customer_name;
            document.getElementById('edit_customer_phone').value = data.customer_phone || '';
            document.getElementById('edit_tax').value = data.tax_amount;
            document.getElementById('edit_total').value = data.total_amount;
            document.getElementById('edit_payment_method').value = data.payment_method || '';
            document.getElementById('edit_paid_amount').value = data.paid_amount || 0;
            document.getElementById('edit_notes').value = data.notes || '';
            document.getElementById('edit_status').value = data.status;

            const type = data.invoice_type;
            const nameInput = document.getElementById('edit_customer_name');
            const phoneInput = document.getElementById('edit_customer_phone');
            attachCustomerAutocomplete(nameInput, type);
            attachPhoneAutocomplete(phoneInput, type);

            const container = document.getElementById('editItemsContainer');
            container.innerHTML = '';
            data.items.forEach((item) => {
                const row = document.createElement('div');
                row.className = 'item-row';
                row.innerHTML = `
                    <div class="col-desc">
                        <input type="text" name="description[]" class="form-control" value="${item.description}" required>
                        <input type="hidden" name="product_id[]" class="product-id" value="${item.product_id || ''}">
                    </div>
                    <div class="col-qty"><input type="number" name="quantity[]" class="form-control qty" value="${item.quantity}" min="1" required></div>
                    <div class="col-price"><input type="number" step="0.01" name="unit_price[]" class="form-control unit-price" value="${item.unit_price}" required></div>
                    <div class="col-total"><input type="text" class="form-control item-total" value="${item.total_price}" readonly style="border:none; background:transparent; font-weight:bold;"></div>
                    <div class="col-action"><button type="button" class="btn-remove-item" onclick="removeItem(this)">✕</button></div>
                `;
                container.appendChild(row);
                attachEventsToRow(row, type);
            });
            document.getElementById('editModal').style.display = 'flex';
            calculateTotals('edit');
        })
        .catch(error => { console.error(error); alert('خطأ في جلب بيانات الفاتورة.'); });
}

function openQuickPaymentModal(invoice_id, invoice_no, total_amount) {
    document.getElementById('quick_pay_invoice_id').value = invoice_id;
    document.getElementById('quick_pay_invoice_no').innerText = invoice_no;
    document.getElementById('quick_pay_total_amount').innerText = parseFloat(total_amount).toLocaleString('ar-YE', { minimumFractionDigits: 2 }) + ' ريال';
    document.getElementById('quickPaymentModal').style.display = 'flex';
}

// ============================================================
// تحديث البحث عند تغيير نوع الفاتورة
// ============================================================
document.addEventListener('DOMContentLoaded', function() {
    // مودال الإضافة
    document.getElementById('add_invoice_type').addEventListener('change', function() {
        const type = this.value;
        const nameInput = document.getElementById('add_customer_name');
        const phoneInput = document.getElementById('add_customer_phone');
        $(nameInput).autocomplete('option', 'source', function(request, response) {
            $.ajax({ url: 'search_customers.php', data: { term: request.term, type: type, field: 'name' }, dataType: 'json', success: function(data) { response(data); } });
        });
        $(phoneInput).autocomplete('option', 'source', function(request, response) {
            $.ajax({ url: 'search_customers.php', data: { term: request.term, type: type, field: 'phone' }, dataType: 'json', success: function(data) { response(data); } });
        });
        document.querySelectorAll('#addItemsContainer .item-row').forEach(row => {
            const descInput = row.querySelector('input[name="description[]"]');
            if (descInput) {
                $(descInput).autocomplete('option', 'source', function(request, response) {
                    $.ajax({ url: 'search_products.php', data: { term: request.term, type: type }, dataType: 'json', success: function(data) { response(data); } });
                });
            }
        });
    });

    // مودال التعديل
    document.getElementById('edit_invoice_type').addEventListener('change', function() {
        const type = this.value;
        const nameInput = document.getElementById('edit_customer_name');
        const phoneInput = document.getElementById('edit_customer_phone');
        $(nameInput).autocomplete('option', 'source', function(request, response) {
            $.ajax({ url: 'search_customers.php', data: { term: request.term, type: type, field: 'name' }, dataType: 'json', success: function(data) { response(data); } });
        });
        $(phoneInput).autocomplete('option', 'source', function(request, response) {
            $.ajax({ url: 'search_customers.php', data: { term: request.term, type: type, field: 'phone' }, dataType: 'json', success: function(data) { response(data); } });
        });
        document.querySelectorAll('#editItemsContainer .item-row').forEach(row => {
            const descInput = row.querySelector('input[name="description[]"]');
            if (descInput) {
                $(descInput).autocomplete('option', 'source', function(request, response) {
                    $.ajax({ url: 'search_products.php', data: { term: request.term, type: type }, dataType: 'json', success: function(data) { response(data); } });
                });
            }
        });
    });
});

window.onclick = function(event) {
    if (event.target.classList.contains('modal')) event.target.style.display = 'none';
}
</script>

<?php include '../Includes/footer.php'; ?>