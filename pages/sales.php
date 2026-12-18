<?php
// pages/sales.php - مبيعات السيارات (مرتبط بالمخزون، بحث ذكي، دفع جزئي، تصميم فاتورة رسمي)
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

if (!isLoggedIn()) { redirect('../index.php'); }

// ===== معالج AJAX للبحث الذكي =====
if (isset($_GET['ajax']) && $_GET['ajax'] == 'search_sales') {
    header('Content-Type: application/json; charset=utf-8');
    $keyword = trim($_GET['q'] ?? '');
    $field   = $_GET['field'] ?? '';

    if ($field == 'customer_name' || $field == 'customer_phone') {
        $stmt = prepared_query($conn, "SELECT DISTINCT $field AS value FROM invoices WHERE $field LIKE ? ORDER BY $field LIMIT 10", 's', ['%'.$keyword.'%']);
        $response = [];
        if ($stmt) {
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) $response[] = ['value' => $row['value']];
        }
        echo json_encode($response, JSON_UNESCAPED_UNICODE); exit;
    } elseif ($field == 'car_search') {
        $stmt = prepared_query($conn, "SELECT car_id, brand, model, year, vin_number, price, status FROM cars WHERE (brand LIKE ? OR model LIKE ? OR vin_number LIKE ?) AND status != 'Sold' ORDER BY brand LIMIT 10", 'sss', ['%'.$keyword.'%','%'.$keyword.'%','%'.$keyword.'%']);
        $cars = [];
        if ($stmt) {
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $cars[] = [
                    'car_id' => $row['car_id'],
                    'label'  => $row['brand'].' '.$row['model'].' ('.($row['vin_number'] ?: 'لا يوجد').') - '.$row['year'],
                    'price'  => $row['price'],
                    'status' => $row['status']
                ];
            }
        }
        echo json_encode($cars, JSON_UNESCAPED_UNICODE); exit;
    }
    echo json_encode([]); exit;
}

// ===== سداد دفعة جديدة =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_payment'])) {
    $invoice_id     = intval($_POST['invoice_id']);
    $pay_amount     = floatval($_POST['pay_amount']);
    $payment_method = sanitize($_POST['payment_method'] ?? '');
    $reference      = sanitize($_POST['reference_number'] ?? '');

    $stmt = prepared_query($conn, "SELECT total_amount, paid_amount FROM invoices WHERE invoice_id = ?", 'i', [$invoice_id]);
    $inv = mysqli_fetch_assoc($stmt->get_result());
    if (!$inv) { displayAlert('الفاتورة غير موجودة', 'error'); redirect('sales.php'); }

    $new_paid = $inv['paid_amount'] + $pay_amount;
    $status   = ($new_paid >= $inv['total_amount']) ? 'مدفوعة' : (($new_paid > 0) ? 'مدفوع جزئياً' : 'معلقة');

    prepared_query($conn, "UPDATE invoices SET paid_amount = ?, payment_method = ?, reference_number = ?, status = ? WHERE invoice_id = ?", 'dsssi', [$new_paid, $payment_method, $reference, $status, $invoice_id]);
    displayAlert("تمت إضافة الدفعة ($pay_amount ريال)", 'success');
    redirect('sales.php');
}

// ===== حذف فاتورة =====
if (isset($_GET['delete'])) {
    $invoice_id = intval($_GET['delete']);
    $inv_stmt = prepared_query($conn, "SELECT car_id FROM invoices WHERE invoice_id = ?", 'i', [$invoice_id]);
    if ($inv = mysqli_fetch_assoc($inv_stmt->get_result())) {
        prepared_query($conn, "UPDATE cars SET status = 'Available' WHERE car_id = ?", 'i', [$inv['car_id']]);
    }
    prepared_query($conn, "DELETE FROM invoice_items WHERE invoice_id = ?", 'i', [$invoice_id]);
    prepared_query($conn, "DELETE FROM invoices WHERE invoice_id = ?", 'i', [$invoice_id]);
    displayAlert('تم حذف الفاتورة وإعادة السيارة للمخزون', 'success');
    redirect('sales.php');
}

// ===== إضافة فاتورة =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_invoice'])) {
    $car_id = intval($_POST['car_id'] ?? 0);
    if ($car_id <= 0) { displayAlert('يجب اختيار سيارة من المخزون', 'error'); redirect('sales.php'); }

    $car = mysqli_fetch_assoc(prepared_query($conn, "SELECT * FROM cars WHERE car_id = ?", 'i', [$car_id])->get_result());
    if (!$car) { displayAlert('السيارة غير موجودة', 'error'); redirect('sales.php'); }

    // حساب الإجمالي
    $base_price  = floatval($car['price']);
    $extra_total = 0;
    $descriptions = $_POST['description'] ?? [];
    $quantities   = $_POST['quantity'] ?? [];
    $unit_prices  = $_POST['unit_price'] ?? [];
    for ($i = 0; $i < count($descriptions); $i++) {
        if (!empty(trim($descriptions[$i]))) {
            $qty   = max(1, intval($quantities[$i]));
            $price = floatval($unit_prices[$i]);
            $extra_total += $qty * $price;
        }
    }
    $subtotal     = $base_price + $extra_total;
    $tax_rate     = floatval($_POST['tax_amount'] ?? 0);
    $tax_amount   = $subtotal * ($tax_rate / 100);
    $total_amount = $subtotal + $tax_amount;

    $paid_amount    = floatval($_POST['paid_amount'] ?? 0);
    $customer_name  = trim(sanitize($_POST['customer_name'] ?? ''));
    $customer_phone = trim(sanitize($_POST['customer_phone'] ?? ''));

    // شرط الدفع الجزئي
    if ($paid_amount < $total_amount) {
        if (empty($customer_name)) {
            displayAlert('عند الدفع الجزئي، اسم العميل مطلوب.', 'error');
            redirect('sales.php');
        }
        if (empty($customer_phone)) {
            displayAlert('عند الدفع الجزئي، رقم الهاتف مطلوب.', 'error');
            redirect('sales.php');
        }
    } else {
        if (empty($customer_name)) $customer_name = 'عميل نقدي';
    }

    $status         = ($paid_amount >= $total_amount) ? 'مدفوعة' : (($paid_amount > 0) ? 'مدفوع جزئياً' : 'معلقة');
    $payment_method = sanitize($_POST['payment_method'] ?? '');
    $reference      = sanitize($_POST['reference_number'] ?? '');
    $notes          = sanitize($_POST['notes'] ?? '');
    $invoice_no     = 'INV-' . time();

    $sql = "INSERT INTO invoices (invoice_no, customer_name, customer_phone, car_id, total_amount, tax_amount, status, payment_method, paid_amount, reference_number, notes, user_id) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = prepared_query($conn, $sql, 'sssiddssdsss', [
        $invoice_no, $customer_name, $customer_phone, $car_id,
        $total_amount, $tax_rate, $status, $payment_method, $paid_amount,
        $reference, $notes, $_SESSION['user_id']
    ]);

    if ($stmt) {
        $new_id = mysqli_insert_id($conn);
        for ($i = 0; $i < count($descriptions); $i++) {
            if (!empty(trim($descriptions[$i]))) {
                $desc  = sanitize($descriptions[$i]);
                $qty   = max(1, intval($quantities[$i]));
                $price = floatval($unit_prices[$i]);
                prepared_query($conn, "INSERT INTO invoice_items (invoice_id, description, quantity, unit_price, total_price) VALUES (?,?,?,?,?)", 'isidd', [$new_id, $desc, $qty, $price, $qty*$price]);
            }
        }
        // تحديث حالة السيارة إلى Sold
        prepared_query($conn, "UPDATE cars SET status = 'Sold' WHERE car_id = ?", 'i', [$car_id]);
        displayAlert('تم إضافة الفاتورة بنجاح', 'success');
    } else {
        displayAlert('خطأ أثناء الحفظ', 'error');
    }
    redirect('sales.php');
}

// ===== تعديل فاتورة =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_invoice'])) {
    $invoice_id     = intval($_POST['invoice_id']);
    $car_id         = intval($_POST['car_id'] ?? 0);
    $customer_name  = trim(sanitize($_POST['customer_name'] ?? ''));
    $customer_phone = trim(sanitize($_POST['customer_phone'] ?? ''));
    $tax_rate       = floatval($_POST['tax_amount'] ?? 0);
    $paid_amount    = floatval($_POST['paid_amount'] ?? 0); // المدفوع الحالي (غير قابل للتعديل)

    // حساب الإجمالي
    $car_price   = floatval(mysqli_fetch_assoc(prepared_query($conn, "SELECT price FROM cars WHERE car_id = ?", 'i', [$car_id])->get_result())['price'] ?? 0);
    $extra_total = 0;
    $descriptions = $_POST['description'] ?? [];
    $quantities   = $_POST['quantity'] ?? [];
    $unit_prices  = $_POST['unit_price'] ?? [];
    for ($i = 0; $i < count($descriptions); $i++) {
        if (!empty(trim($descriptions[$i]))) {
            $qty   = max(1, intval($quantities[$i]));
            $price = floatval($unit_prices[$i]);
            $extra_total += $qty * $price;
        }
    }
    $subtotal     = $car_price + $extra_total;
    $tax_amount   = $subtotal * ($tax_rate / 100);
    $total_amount = $subtotal + $tax_amount;

    // شرط الدفع الجزئي
    if ($paid_amount < $total_amount) {
        if (empty($customer_name)) {
            displayAlert('عند الدفع الجزئي، اسم العميل مطلوب.', 'error');
            redirect('sales.php');
        }
        if (empty($customer_phone)) {
            displayAlert('عند الدفع الجزئي، رقم الهاتف مطلوب.', 'error');
            redirect('sales.php');
        }
    } else {
        if (empty($customer_name)) $customer_name = 'عميل نقدي';
    }

    $status         = ($paid_amount >= $total_amount) ? 'مدفوعة' : (($paid_amount > 0) ? 'مدفوع جزئياً' : 'معلقة');
    $payment_method = sanitize($_POST['payment_method'] ?? '');
    $reference      = sanitize($_POST['reference_number'] ?? '');
    $notes          = sanitize($_POST['notes'] ?? '');

    $sql = "UPDATE invoices SET customer_name=?, customer_phone=?, car_id=?, total_amount=?, tax_amount=?, status=?, payment_method=?, reference_number=?, notes=? WHERE invoice_id=?";
    $stmt = prepared_query($conn, $sql, 'ssiddssssi', [$customer_name, $customer_phone, $car_id, $total_amount, $tax_rate, $status, $payment_method, $reference, $notes, $invoice_id]);

    if ($stmt) {
        prepared_query($conn, "DELETE FROM invoice_items WHERE invoice_id = ?", 'i', [$invoice_id]);
        for ($i = 0; $i < count($descriptions); $i++) {
            if (!empty(trim($descriptions[$i]))) {
                $desc  = sanitize($descriptions[$i]);
                $qty   = max(1, intval($quantities[$i]));
                $price = floatval($unit_prices[$i]);
                prepared_query($conn, "INSERT INTO invoice_items (invoice_id, description, quantity, unit_price, total_price) VALUES (?,?,?,?,?)", 'isidd', [$invoice_id, $desc, $qty, $price, $qty*$price]);
            }
        }
        displayAlert('تم تحديث الفاتورة', 'success');
    } else {
        displayAlert('خطأ أثناء التحديث', 'error');
    }
    redirect('sales.php');
}

// جلب الفواتير
$sql = "SELECT i.*, c.brand, c.model, c.vin_number 
        FROM invoices i 
        LEFT JOIN cars c ON i.car_id = c.car_id 
        ORDER BY i.invoice_id DESC";
$result = mysqli_query($conn, $sql);

$pageTitle = 'المبيعات';
include '../Includes/header.php';
include '../Includes/sidebar.php';
?>

<style>
    .modal { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); justify-content:center; align-items:center; z-index:9999; }
    .modal-content { background:#fff; border-radius:12px; padding:20px; width:90%; max-width:800px; max-height:90vh; overflow-y:auto; }
    .smart-suggestions { position:absolute; top:100%; left:0; right:0; background:#fff; border:1px solid #ccc; border-top:none; border-radius:0 0 8px 8px; box-shadow:0 4px 12px rgba(0,0,0,0.1); z-index:1000; max-height:200px; overflow-y:auto; display:none; }
    .smart-suggestions.active { display:block; }
    .suggestion-item { padding:10px 15px; cursor:pointer; transition:background 0.2s; }
    .suggestion-item:hover { background:#f0f7ff; }
    .status-badge { padding:4px 12px; border-radius:20px; font-size:13px; }
    .status-مدفوعة { background:#d1fae5; color:#065f46; }
    .status-مدفوعجزئياً { background:#dbeafe; color:#1e40af; }
    .status-معلقة { background:#fef3c7; color:#92400e; }
    .position-relative { position:relative; }
    .item-row { display:flex; gap:10px; margin-bottom:10px; align-items:center; }
    .item-row input { flex:1; }

    /* ========== تصميم الفاتورة الرسمي ========== */
    .official-invoice {
        background: #fff;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        color: #1e293b;
        padding: 30px;
        border: 2px solid #cbd5e1;
        border-radius: 12px;
        max-width: 210mm;
        margin: auto;
        box-shadow: 0 4px 6px rgba(0,0,0,0.05);
    }
    .official-invoice .inv-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 3px solid #1e3a8a;
        padding-bottom: 20px;
        margin-bottom: 25px;
    }
    .official-invoice .logo-area {
        display: flex;
        align-items: center;
    }
    .official-invoice .logo-area img {
        width: 70px;
        height: 70px;
        margin-right: 15px;
    }
    .official-invoice .logo-area .company-details {
        font-size: 14px;
    }
    .official-invoice .logo-area .company-name {
        font-size: 22px;
        font-weight: 700;
        color: #1e3a8a;
    }
    .official-invoice .inv-title {
        text-align: right;
    }
    .official-invoice .inv-title h2 {
        font-size: 32px;
        color: #1e3a8a;
        margin: 0;
        font-weight: 800;
    }
    .official-invoice .inv-title .inv-number {
        font-size: 18px;
        font-weight: 600;
        color: #334155;
    }
    .official-invoice .inv-title .inv-date {
        font-size: 14px;
        color: #64748b;
    }
    .official-invoice .info-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 25px;
    }
    .official-invoice .info-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 15px;
    }
    .official-invoice .info-card label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: #64748b;
        margin-bottom: 5px;
    }
    .official-invoice .info-card span {
        font-size: 16px;
        font-weight: 500;
        color: #0f172a;
    }
    .official-invoice .items-table {
        width: 100%;
        border-collapse: collapse;
        margin: 20px 0;
    }
    .official-invoice .items-table th {
        background: #1e3a8a;
        color: white;
        padding: 12px;
        text-align: center;
        font-weight: 600;
        font-size: 15px;
    }
    .official-invoice .items-table td {
        padding: 12px;
        text-align: center;
        border-bottom: 1px solid #e2e8f0;
        font-size: 14px;
    }
    .official-invoice .items-table tr:nth-child(even) td {
        background: #f1f5f9;
    }
    .official-invoice .summary-box {
        display: flex;
        justify-content: flex-end;
        margin-top: 25px;
    }
    .official-invoice .summary-box table {
        width: 350px;
        border-collapse: collapse;
        font-size: 15px;
    }
    .official-invoice .summary-box td {
        padding: 10px 15px;
        border-bottom: 1px solid #e2e8f0;
        text-align: right;
    }
    .official-invoice .summary-box tr:last-child td {
        border-bottom: none;
        font-weight: 700;
        font-size: 18px;
        color: #1e3a8a;
        border-top: 2px solid #1e3a8a;
    }
    .official-invoice .notes-box {
        margin-top: 25px;
        padding: 12px 16px;
        background: #fef9c3;
        border-radius: 8px;
        font-size: 14px;
        border-left: 4px solid #eab308;
    }
    .official-invoice .footer-note {
        margin-top: 30px;
        text-align: center;
        font-size: 13px;
        color: #94a3b8;
        border-top: 1px dashed #cbd5e1;
        padding-top: 15px;
    }
    .status-official {
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: bold;
        display: inline-block;
    }
    .status-مدفوعة { background: #d1fae5; color: #065f46; }
    .status-مدفوعجزئياً { background: #dbeafe; color: #1e40af; }
    .status-معلقة { background: #fef3c7; color: #92400e; }

    /* طباعة */
    @media print {
        body * { visibility: hidden; }
        #viewModal, #viewModal * { visibility: visible; }
        #viewModal { position: absolute; top: 0; left: 0; width: 100%; }
        .official-invoice { border: none; box-shadow: none; padding: 0; }
    }
</style>

<div class="content">
    <button class="mobile-menu-btn" onclick="toggleSidebar()">☰ القائمة</button>
    <div class="content-header">
        <h1>فواتير المبيعات</h1>
        <div class="user-info">
            <div class="user-avatar"><?= getInitials($_SESSION['full_name'] ?? 'U') ?></div>
            <div><?= $_SESSION['full_name'] ?? 'مستخدم' ?></div>
        </div>
    </div>
    <?= getAlert() ?>

    <div class="card">
        <div class="card-header">
            <h2>قائمة الفواتير</h2>
            <button class="btn btn-success" onclick="openAddModal()">🚗 بيع سيارة</button>
        </div>
        <div class="card-body">
            <table class="table table-invoice">
                <thead>
                    <tr>
                        <th>الفاتورة</th><th>العميل</th><th>السيارة</th>
                        <th>الإجمالي</th><th>المدفوع</th><th>المتبقي</th><th>الحالة</th><th>إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($row = mysqli_fetch_assoc($result)):
                    $total = $row['total_amount']; $paid = $row['paid_amount'] ?? 0; $rem = $total - $paid;
                    $statusText = ($paid >= $total) ? 'مدفوعة' : (($paid > 0) ? 'مدفوع جزئياً' : 'معلقة');
                ?>
                    <tr>
                        <td><?= $row['invoice_no'] ?></td>
                        <td><?= htmlspecialchars($row['customer_name']) ?></td>
                        <td><?= htmlspecialchars($row['brand'] . ' ' . $row['model']) ?> (<?= $row['vin_number'] ?: '---' ?>)</td>
                        <td><?= formatCurrency($total) ?></td>
                        <td><?= formatCurrency($paid) ?></td>
                        <td><?= formatCurrency($rem) ?></td>
                        <td><span class="status-badge status-<?= str_replace([' ', 'أ'], ['', 'ا'], $statusText) ?>"><?= $statusText ?></span></td>
                        <td>
                            <button class="btn btn-sm btn-info" onclick="viewInvoice(<?= $row['invoice_id'] ?>)">👁️</button>
                            <button class="btn btn-sm btn-warning" onclick="openEditModal(<?= $row['invoice_id'] ?>)">✏️</button>
                            <a href="?delete=<?= $row['invoice_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('حذف الفاتورة وإعادة السيارة للمخزون؟')">🗑️</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ========== مودال الإضافة ========== -->
<div id="addModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>🚗 بيع سيارة من المخزون</h3>
            <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form method="post" id="addInvoiceForm" onsubmit="return validateAdd()">
                <input type="hidden" name="add_invoice" value="1">
                <input type="hidden" name="car_id" id="add_car_id">

                <div class="form-group position-relative">
                    <label>🔎 ابحث عن السيارة</label>
                    <input type="text" id="add_car_search_input" class="form-control smart-search" placeholder="الماركة / الموديل / رقم الهيكل" autocomplete="off" data-type="add">
                    <div class="smart-suggestions" id="addCarSuggestions"></div>
                </div>
                <div id="addSelectedCarInfo" style="display:none; background:#f0fdf4; padding:15px; border-radius:8px; margin-bottom:15px;">
                    <strong>السيارة:</strong> <span id="add_selected_car_label"></span><br>
                    <strong>السعر الأساسي:</strong> <span id="add_selected_car_price"></span> ريال
                </div>

                <div class="form-row" style="display:grid; grid-template-columns:1fr 1fr 1fr 1fr; gap:10px;">
                    <div class="form-group"><label>الإجمالي النهائي *</label><input type="number" step="0.01" name="total_amount" id="add_total_amount" readonly style="background:#e9ecef; font-weight:bold;"></div>
                    <div class="form-group"><label>الضريبة (%)</label><input type="number" name="tax_amount" id="add_tax" value="0" step="0.01" oninput="calculateTotal('add')"></div>
                    <div class="form-group"><label>طريقة الدفع</label><select name="payment_method"><option value="">---</option><option>نقدي</option><option>بطاقة (مدى/ائتمان)</option><option>تحويل بنكي</option></select></div>
                    <div class="form-group"><label>المدفوع الآن</label><input type="number" step="0.01" name="paid_amount" id="add_paid_amount" value="0" oninput="validatePartial('add')"></div>
                </div>

                <div class="form-row" style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-top:15px;">
                    <div class="form-group position-relative">
                        <label>اسم العميل <span style="color:red;" id="add_name_required" hidden>*</span></label>
                        <input type="text" name="customer_name" id="add_customer_name" class="form-control smart-search" autocomplete="off" data-field="customer_name" data-type="add">
                        <div class="smart-suggestions" id="add_name_suggestions"></div>
                    </div>
                    <div class="form-group position-relative">
                        <label>رقم الهاتف <span style="color:red;" id="add_phone_required" hidden>*</span></label>
                        <input type="text" name="customer_phone" id="add_customer_phone" class="form-control smart-search" autocomplete="off" data-field="customer_phone" data-type="add">
                        <div class="smart-suggestions" id="add_phone_suggestions"></div>
                    </div>
                </div>

                <h4 style="margin-top:20px;">🧾 خدمات / شروط إضافية</h4>
                <div id="addItemsContainer">
                    <div class="item-row">
                        <input type="text" name="description[]" class="form-control" placeholder="وصف">
                        <input type="number" name="quantity[]" class="form-control qty" value="1" min="1" style="width:80px;" oninput="calculateTotal('add')">
                        <input type="number" step="0.01" name="unit_price[]" class="form-control unit-price" value="0" min="0" style="width:120px;" oninput="calculateTotal('add')">
                        <button type="button" class="btn btn-danger btn-sm" onclick="removeItem(this, 'add')">×</button>
                    </div>
                </div>
                <button type="button" class="btn btn-info btn-sm" onclick="addItemRow('add')">➕ إضافة بند</button>

                <div class="form-group" style="margin-top:20px;">
                    <label>📝 ملاحظات</label>
                    <textarea name="notes" class="form-control"></textarea>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')">إلغاء</button>
                    <button type="submit" class="btn btn-success">💾 حفظ الفاتورة</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========== مودال التعديل (يُملأ عبر AJAX) ========== -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header"><h3>✏️ تعديل فاتورة</h3><button class="modal-close" onclick="closeModal('editModal')">&times;</button></div>
        <div class="modal-body" id="editModalBody"></div>
    </div>
</div>

<!-- ========== مودال العرض (سيتم ملؤه بتصميم الفاتورة الرسمية) ========== -->
<div id="viewModal" class="modal">
    <div class="modal-content" style="max-width:900px; background:transparent; box-shadow:none;">
        <div class="modal-header" style="background:white; border-radius:8px 8px 0 0;">
            <h3>🧾 فاتورة رسمية</h3>
            <button class="modal-close" onclick="closeModal('viewModal')">&times;</button>
        </div>
        <div class="modal-body" id="viewModalBody" style="background:white; border-radius:0 0 8px 8px;"></div>
        <div class="modal-footer" style="background:white; border-radius:0 0 8px 8px;">
            <button class="btn btn-secondary" onclick="closeModal('viewModal')">إغلاق</button>
            <button class="btn btn-primary" onclick="printInvoice()">🖨️ طباعة</button>
        </div>
    </div>
</div>

<script>
window.addSelectedCar = null;
window.editSelectedCar = null;

// ========== فتح المودال ==========
function openAddModal() {
    document.getElementById('addModal').style.display = 'flex';
    document.getElementById('addInvoiceForm').reset();
    document.getElementById('add_car_id').value = '';
    document.getElementById('add_car_search_input').value = '';
    document.getElementById('addSelectedCarInfo').style.display = 'none';
    window.addSelectedCar = null;
    document.getElementById('addItemsContainer').innerHTML = `
        <div class="item-row">
            <input type="text" name="description[]" class="form-control" placeholder="وصف">
            <input type="number" name="quantity[]" class="form-control qty" value="1" min="1" style="width:80px;" oninput="calculateTotal('add')">
            <input type="number" step="0.01" name="unit_price[]" class="form-control unit-price" value="0" min="0" style="width:120px;" oninput="calculateTotal('add')">
            <button type="button" class="btn btn-danger btn-sm" onclick="removeItem(this, 'add')">×</button>
        </div>`;
    document.querySelectorAll('#addModal .smart-search').forEach(el => el.dataset.type = 'add');
    calculateTotal('add');
    validatePartial('add');
}

function closeModal(id) { document.getElementById(id).style.display = 'none'; }
window.onclick = function(e) { if (e.target.classList.contains('modal')) e.target.style.display = 'none'; }

// ========== اختيار السيارة ==========
function selectCar(el, type) {
    const prefix = type === 'add' ? 'add' : 'edit';
    const car = {
        id: el.dataset.id,
        label: el.dataset.label,
        price: parseFloat(el.dataset.price)
    };
    window[prefix + 'SelectedCar'] = car;
    document.getElementById(prefix + '_car_id').value = car.id;
    document.getElementById(prefix + '_car_search_input').value = car.label;
    document.getElementById(prefix + '_selected_car_label').textContent = car.label;
    document.getElementById(prefix + '_selected_car_price').textContent = car.price.toFixed(2);
    document.getElementById(prefix + 'SelectedCarInfo').style.display = 'block';
    document.getElementById(prefix + 'CarSuggestions').classList.remove('active');
    calculateTotal(type);
    validatePartial(type);
}

// ========== حساب الإجمالي ==========
function calculateTotal(type) {
    const prefix = type === 'add' ? 'add' : 'edit';
    const car = window[prefix + 'SelectedCar'] || null;
    let carPrice = car ? car.price : 0;
    let itemsTotal = 0;
    const container = document.getElementById(prefix + 'ItemsContainer');
    if (container) {
        container.querySelectorAll('.item-row').forEach(row => {
            const qty = parseInt(row.querySelector('.qty').value) || 0;
            const price = parseFloat(row.querySelector('.unit-price').value) || 0;
            itemsTotal += qty * price;
        });
    }
    const subtotal = carPrice + itemsTotal;
    const taxRate = parseFloat(document.getElementById(prefix + '_tax').value) || 0;
    const tax = subtotal * (taxRate / 100);
    const total = subtotal + tax;
    document.getElementById(prefix + '_total_amount').value = total.toFixed(2);
    validatePartial(type);
}

// ========== التحقق من الدفع الجزئي ==========
function validatePartial(type) {
    const prefix = type === 'add' ? 'add' : 'edit';
    const total = parseFloat(document.getElementById(prefix + '_total_amount').value) || 0;
    const paid = parseFloat(document.getElementById(prefix + '_paid_amount').value) || 0;
    const nameReq = document.getElementById(prefix + '_name_required');
    const phoneReq = document.getElementById(prefix + '_phone_required');
    if (paid < total) {
        nameReq.hidden = false;
        phoneReq.hidden = false;
    } else {
        nameReq.hidden = true;
        phoneReq.hidden = true;
    }
}

// ========== إدارة البنود ==========
function addItemRow(type) {
    const container = document.getElementById(type + 'ItemsContainer');
    const div = document.createElement('div');
    div.className = 'item-row';
    div.innerHTML = `
        <input type="text" name="description[]" class="form-control" placeholder="وصف">
        <input type="number" name="quantity[]" class="form-control qty" value="1" min="1" style="width:80px;" oninput="calculateTotal('${type}')">
        <input type="number" step="0.01" name="unit_price[]" class="form-control unit-price" value="0" min="0" style="width:120px;" oninput="calculateTotal('${type}')">
        <button type="button" class="btn btn-danger btn-sm" onclick="removeItem(this, '${type}')">×</button>
    `;
    container.appendChild(div);
}
function removeItem(btn, type) {
    const row = btn.closest('.item-row');
    if (row.parentElement.children.length > 1) { row.remove(); calculateTotal(type); }
    else alert('يجب وجود بند واحد على الأقل');
}

// ========== البحث الذكي ==========
document.addEventListener('input', function(e) {
    if (!e.target.classList.contains('smart-search')) return;
    const input = e.target;
    const query = input.value.trim();
    const type = input.dataset.type || 'add';
    const prefix = type === 'add' ? 'add' : 'edit';
    let suggestionsDiv, field;

    if (input.id === prefix + '_car_search_input') {
        suggestionsDiv = document.getElementById(prefix + 'CarSuggestions');
        field = 'car_search';
    } else if (input.id === prefix + '_customer_name') {
        suggestionsDiv = document.getElementById(prefix + '_name_suggestions');
        field = 'customer_name';
    } else if (input.id === prefix + '_customer_phone') {
        suggestionsDiv = document.getElementById(prefix + '_phone_suggestions');
        field = 'customer_phone';
    } else return;

    clearTimeout(input._searchTimer);
    if (!query) { suggestionsDiv.classList.remove('active'); return; }

    input._searchTimer = setTimeout(() => {
        fetch(`sales.php?ajax=search_sales&field=${field}&q=${encodeURIComponent(query)}`)
            .then(res => res.json())
            .then(data => {
                suggestionsDiv.innerHTML = '';
                if (!data.length) {
                    suggestionsDiv.innerHTML = '<div class="suggestion-item text-muted">لا توجد نتائج</div>';
                    suggestionsDiv.classList.add('active');
                    return;
                }
                data.forEach(item => {
                    const div = document.createElement('div');
                    div.className = 'suggestion-item';
                    if (field === 'car_search') {
                        div.textContent = item.label;
                        div.dataset.id = item.car_id;
                        div.dataset.price = item.price;
                        div.dataset.label = item.label;
                        div.addEventListener('mousedown', function(e) {
                            e.preventDefault();
                            selectCar(div, type);
                        });
                    } else {
                        div.textContent = item.value;
                        div.addEventListener('mousedown', function(e) {
                            e.preventDefault();
                            input.value = item.value;
                            suggestionsDiv.classList.remove('active');
                        });
                    }
                    suggestionsDiv.appendChild(div);
                });
                suggestionsDiv.classList.add('active');
            });
    }, 300);
});

document.addEventListener('click', function(e) {
    if (!e.target.closest('.smart-search') && !e.target.closest('.smart-suggestions')) {
        document.querySelectorAll('.smart-suggestions').forEach(el => el.classList.remove('active'));
    }
});

function validateAdd() {
    if (!document.getElementById('add_car_id').value) { alert('الرجاء اختيار سيارة من المخزون'); return false; }
    const total = parseFloat(document.getElementById('add_total_amount').value) || 0;
    const paid = parseFloat(document.getElementById('add_paid_amount').value) || 0;
    const name = document.getElementById('add_customer_name').value.trim();
    const phone = document.getElementById('add_customer_phone').value.trim();
    if (paid < total) {
        if (!name) { alert('عند الدفع الجزئي، اسم العميل مطلوب.'); return false; }
        if (!phone) { alert('عند الدفع الجزئي، رقم الهاتف مطلوب.'); return false; }
    }
    return true;
}

// ========== مودال التعديل ==========
function openEditModal(invoice_id) {
    fetch('get_invoice_data.php?id=' + invoice_id)
        .then(r => r.json())
        .then(data => {
            if (data.error) { alert(data.error); return; }
            let html = `
            <form method="post" id="editInvoiceForm" onsubmit="return validateEdit()">
                <input type="hidden" name="edit_invoice" value="1">
                <input type="hidden" name="invoice_id" value="${data.invoice_id}">
                <input type="hidden" name="car_id" id="edit_car_id" value="${data.car_id || ''}">

                <div class="form-group position-relative">
                    <label>🔎 ابحث عن السيارة</label>
                    <input type="text" id="edit_car_search_input" class="form-control smart-search" placeholder="الماركة / الموديل / رقم الهيكل" autocomplete="off" data-type="edit" value="${data.car_label || ''}">
                    <div class="smart-suggestions" id="editCarSuggestions"></div>
                </div>
                <div id="editSelectedCarInfo" style="display:${data.car_id ? 'block' : 'none'}; background:#f0fdf4; padding:15px; border-radius:8px; margin-bottom:15px;">
                    <strong>السيارة:</strong> <span id="edit_selected_car_label">${data.car_label || ''}</span><br>
                    <strong>السعر الأساسي:</strong> <span id="edit_selected_car_price">${data.car_price || 0}</span> ريال
                </div>

                <div class="form-row" style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-top:15px;">
                    <div class="form-group position-relative">
                        <label>اسم العميل <span style="color:red;" id="edit_name_required" hidden>*</span></label>
                        <input type="text" name="customer_name" id="edit_customer_name" class="form-control smart-search" autocomplete="off" data-field="customer_name" data-type="edit" value="${data.customer_name || ''}">
                        <div class="smart-suggestions" id="edit_name_suggestions"></div>
                    </div>
                    <div class="form-group position-relative">
                        <label>رقم الهاتف <span style="color:red;" id="edit_phone_required" hidden>*</span></label>
                        <input type="text" name="customer_phone" id="edit_customer_phone" class="form-control smart-search" autocomplete="off" data-field="customer_phone" data-type="edit" value="${data.customer_phone || ''}">
                        <div class="smart-suggestions" id="edit_phone_suggestions"></div>
                    </div>
                </div>

                <div class="form-row" style="display:grid; grid-template-columns:1fr 1fr 1fr 1fr; gap:10px;">
                    <div class="form-group"><label>الإجمالي النهائي *</label><input type="number" step="0.01" name="total_amount" id="edit_total_amount" readonly style="background:#e9ecef; font-weight:bold;" value="${data.total_amount}"></div>
                    <div class="form-group"><label>الضريبة (%)</label><input type="number" name="tax_amount" id="edit_tax" value="${data.tax_amount}" step="0.01" oninput="calculateTotal('edit')"></div>
                    <div class="form-group"><label>طريقة الدفع</label><select name="payment_method" id="edit_payment_method"><option value="">---</option><option ${data.payment_method=='نقدي'?'selected':''}>نقدي</option><option ${data.payment_method=='بطاقة'?'selected':''}>بطاقة (مدى/ائتمان)</option><option ${data.payment_method=='تحويل بنكي'?'selected':''}>تحويل بنكي</option></select></div>
                    <div class="form-group"><label>المدفوع الآن</label><input type="number" step="0.01" name="paid_amount" id="edit_paid_amount" value="${data.paid_amount}" readonly style="background:#e9ecef;"></div>
                </div>

                <h4 style="margin-top:20px;">🧾 خدمات / شروط إضافية</h4>
                <div id="editItemsContainer">
                    ${data.items.map(item => `
                        <div class="item-row">
                            <input type="text" name="description[]" class="form-control" placeholder="وصف" value="${item.description}">
                            <input type="number" name="quantity[]" class="form-control qty" value="${item.quantity}" min="1" style="width:80px;" oninput="calculateTotal('edit')">
                            <input type="number" step="0.01" name="unit_price[]" class="form-control unit-price" value="${item.unit_price}" min="0" style="width:120px;" oninput="calculateTotal('edit')">
                            <button type="button" class="btn btn-danger btn-sm" onclick="removeItem(this, 'edit')">×</button>
                        </div>`).join('')}
                </div>
                <button type="button" class="btn btn-info btn-sm" onclick="addItemRow('edit')">➕ إضافة بند</button>

                <div class="form-group" style="margin-top:20px;">
                    <label>📝 ملاحظات</label>
                    <textarea name="notes" class="form-control">${data.notes || ''}</textarea>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">إلغاء</button>
                    <button type="submit" class="btn btn-primary">💾 حفظ التعديلات</button>
                </div>
            </form>
            <hr>
            <h5>إضافة دفعة سداد جديدة</h5>
            <form method="post" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                <input type="hidden" name="add_payment" value="1">
                <input type="hidden" name="invoice_id" value="${data.invoice_id}">
                <input type="number" step="0.01" name="pay_amount" class="form-control" placeholder="المبلغ" required style="flex:1; min-width:100px;">
                <select name="payment_method" class="form-control" style="flex:1; min-width:100px;">
                    <option value="نقدي">نقدي</option><option value="بطاقة">بطاقة</option><option value="تحويل">تحويل</option>
                </select>
                <input type="text" name="reference_number" class="form-control" placeholder="رقم المرجع" style="flex:1; min-width:100px;">
                <button type="submit" class="btn btn-success">💳 سداد</button>
            </form>`;

            document.getElementById('editModalBody').innerHTML = html;
            document.getElementById('editModal').style.display = 'flex';

            if (data.car_id) {
                window.editSelectedCar = { id: data.car_id, label: data.car_label || '', price: parseFloat(data.car_price) || 0 };
                document.getElementById('edit_car_id').value = data.car_id;
                document.getElementById('edit_selected_car_label').textContent = data.car_label || '';
                document.getElementById('edit_selected_car_price').textContent = (data.car_price || 0).toFixed(2);
                document.getElementById('editSelectedCarInfo').style.display = 'block';
            } else {
                window.editSelectedCar = null;
            }
            if (data.payment_method) document.getElementById('edit_payment_method').value = data.payment_method;
            calculateTotal('edit');
        });
}

function validateEdit() {
    if (!document.getElementById('edit_car_id').value) { alert('الرجاء اختيار سيارة'); return false; }
    const total = parseFloat(document.getElementById('edit_total_amount').value) || 0;
    const paid = parseFloat(document.getElementById('edit_paid_amount').value) || 0;
    const name = document.getElementById('edit_customer_name').value.trim();
    const phone = document.getElementById('edit_customer_phone').value.trim();
    if (paid < total) {
        if (!name) { alert('عند الدفع الجزئي، اسم العميل مطلوب.'); return false; }
        if (!phone) { alert('عند الدفع الجزئي، رقم الهاتف مطلوب.'); return false; }
    }
    return true;
}

// ========== عرض الفاتورة بتصميم رسمي ==========
function viewInvoice(invoice_id) {
    fetch('get_invoice_data.php?id=' + invoice_id)
        .then(r => r.json())
        .then(data => {
            if (data.error) { alert(data.error); return; }
            let itemsRows = '', subtotal = 0;
            if (data.items && data.items.length) {
                data.items.forEach(item => {
                    const total = parseFloat(item.total_price);
                    subtotal += total;
                    itemsRows += `<tr><td>${item.description}</td><td>${item.quantity}</td><td>${parseFloat(item.unit_price).toFixed(2)}</td><td>${total.toFixed(2)}</td></tr>`;
                });
            }
            const taxRate = parseFloat(data.tax_amount) || 0;
            const taxAmount = subtotal * (taxRate / 100);
            const grandTotal = subtotal + taxAmount;
            const paid = parseFloat(data.paid_amount) || 0;
            const remain = grandTotal - paid;
            let statusText = data.status || 'معلقة';
            if (paid >= grandTotal) statusText = 'مدفوعة';
            else if (paid > 0) statusText = 'مدفوع جزئياً';
            const carInfo = data.car_label || (data.car_brand ? `${data.car_brand} ${data.car_model} (${data.car_vin || ''})` : '---');

            const html = `
            <div class="official-invoice">
                <div class="inv-header">
                    <div class="logo-area">
                        <img src="../assets/images/logo.png" onerror="this.style.display='none'" alt="شعار الشركة">
                        <div class="company-details">
                            <div class="company-name">مجمع ومعرض الاسطورة</div>
                            <div>تجارة السيارات الجديدة والمستعملة</div>
                            <div>س.ت: 123456789 | جوال: 0500000000</div>
                        </div>
                    </div>
                    <div class="inv-title">
                        <h2>فاتورة بيع</h2>
                        <div class="inv-number">رقم: ${data.invoice_no}</div>
                        <div class="inv-date">التاريخ: ${data.invoice_date}</div>
                    </div>
                </div>
                <div class="info-grid">
                    <div class="info-card"><label>العميل</label><span>${data.customer_name}</span></div>
                    <div class="info-card"><label>رقم الهاتف</label><span>${data.customer_phone || 'غير محدد'}</span></div>
                    <div class="info-card"><label>السيارة</label><span>${carInfo}</span></div>
                    <div class="info-card"><label>طريقة الدفع</label><span>${data.payment_method || 'غير محدد'}</span></div>
                    <div class="info-card"><label>حالة الفاتورة</label><span class="status-official status-${statusText.replace(/\s/g,'')}">${statusText}</span></div>
                    <div class="info-card"><label>الرقم المرجعي</label><span>${data.reference_number || '---'}</span></div>
                </div>
                <table class="items-table">
                    <thead><tr><th>الوصف</th><th>الكمية</th><th>سعر الوحدة (ريال)</th><th>الإجمالي (ريال)</th></tr></thead>
                    <tbody>${itemsRows || '<tr><td colspan="4" style="text-align:center; padding:20px;">لا توجد بنود إضافية</td></tr>'}</tbody>
                </table>
                <div class="summary-box">
                    <table>
                        <tr><td>المجموع الفرعي</td><td>${subtotal.toFixed(2)} ريال</td></tr>
                        <tr><td>الضريبة (${taxRate}%)</td><td>${taxAmount.toFixed(2)} ريال</td></tr>
                        <tr><td>المجموع النهائي</td><td>${grandTotal.toFixed(2)} ريال</td></tr>
                        <tr><td>المدفوع</td><td style="color:#16a34a;">${paid.toFixed(2)} ريال</td></tr>
                        <tr><td>المتبقي</td><td style="color:#dc2626;">${remain.toFixed(2)} ريال</td></tr>
                    </table>
                </div>
                ${data.notes ? `<div class="notes-box"><strong>📝 ملاحظات / شروط:</strong> ${data.notes}</div>` : ''}
                <div class="footer-note">شكراً لتعاملكم معنا. نتطلع لخدمتكم مجدداً.<br>مجمع ومعرض الأسطورة © 2025</div>
            </div>`;
            document.getElementById('viewModalBody').innerHTML = html;
            document.getElementById('viewModal').style.display = 'flex';
        });
}

function printInvoice() {
    const content = document.getElementById('viewModalBody').innerHTML;
    const win = window.open('', '_blank');
    win.document.write(`<html dir="rtl"><head><title>طباعة الفاتورة</title>
        <style>
            body { font-family: 'Segoe UI', Tahoma, sans-serif; margin: 20px; color: #000; }
            .official-invoice { max-width: 210mm; margin: auto; padding: 20px; border: 1px solid #ccc; }
            .inv-header { display: flex; justify-content: space-between; border-bottom: 3px solid #1e3a8a; padding-bottom: 15px; margin-bottom: 20px; }
            .logo-area { display: flex; align-items: center; }
            .logo-area img { width: 60px; height: 60px; margin-right: 10px; }
            .company-name { font-size: 20px; font-weight: bold; color: #1e3a8a; }
            .inv-title h2 { font-size: 28px; color: #1e3a8a; margin: 0; }
            .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px; }
            .info-card { background: #f9fafb; border: 1px solid #ddd; padding: 8px; border-radius: 6px; }
            .items-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
            .items-table th { background: #1e3a8a; color: #fff; padding: 8px; }
            .items-table td { padding: 8px; border-bottom: 1px solid #ddd; text-align: center; }
            .summary-box { display: flex; justify-content: flex-end; margin-top: 20px; }
            .summary-box table { width: 300px; border-collapse: collapse; }
            .summary-box td { padding: 6px 12px; }
            .notes-box { margin-top: 20px; padding: 10px; background: #fef9c3; border-radius: 6px; }
            .footer-note { margin-top: 30px; text-align: center; font-size: 12px; color: #666; }
            .status-official { padding: 2px 8px; border-radius: 12px; }
            @media print { body { margin: 0; } }
        </style></head><body>${content}</body></html>`);
    win.document.close();
    win.print();
}
</script>

<?php include '../Includes/footer.php'; ?>