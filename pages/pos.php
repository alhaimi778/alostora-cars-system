<?php
// pages/pos.php - نظام نقاط البيع المتكامل مع صلاحيات
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

if (!isLoggedIn()) {
    redirect('../index.php');
}

// ===== التحقق من صلاحية نقاط البيع =====
if (!has_permission('pos_view')) {
    displayAlert('⚠️ لا تملك صلاحية الوصول إلى هذه الصفحة', 'error');
    redirect('home.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// ===== إنشاء سلة جديدة أو استرجاع السلة النشطة =====
$cart = null;
$cart_items = [];

$result = mysqli_query($conn, "SELECT * FROM pos_carts WHERE user_id = $user_id AND status = 'active' ORDER BY created_at DESC LIMIT 1");
if (mysqli_num_rows($result) > 0) {
    $cart = mysqli_fetch_assoc($result);
    $items_result = mysqli_query($conn, "SELECT * FROM pos_cart_items WHERE cart_id = {$cart['cart_id']}");
    while ($item = mysqli_fetch_assoc($items_result)) {
        $cart_items[] = $item;
    }
} else {
    $sql = "INSERT INTO pos_carts (user_id) VALUES (?)";
    $stmt = prepared_query($conn, $sql, 'i', [$user_id]);
    if ($stmt) {
        $cart_id = mysqli_insert_id($conn);
        $cart = ['cart_id' => $cart_id, 'user_id' => $user_id, 'customer_name' => null, 'customer_phone' => null, 'total_amount' => 0];
    }
}

// ===== إضافة عنصر إلى السلة =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_item'])) {
    $product_type = $_POST['product_type'];
    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity']) ?: 1;

    if ($product_type == 'car') {
        $res = mysqli_query($conn, "SELECT price FROM cars WHERE car_id = $product_id AND status='Available'");
        $row = mysqli_fetch_assoc($res);
        $price = $row['price'] ?? 0;
        if ($price == 0) {
            displayAlert('هذه السيارة غير متوفرة', 'error');
            redirect('pos.php');
        }
    } elseif ($product_type == 'accessory') {
        $res = mysqli_query($conn, "SELECT price, qty FROM accessories WHERE acc_id = $product_id");
        $row = mysqli_fetch_assoc($res);
        $price = $row['price'] ?? 0;
        if (($row['qty'] ?? 0) < $quantity) {
            displayAlert('الكمية غير متوفرة في المخزون', 'error');
            redirect('pos.php');
        }
    } elseif ($product_type == 'service') {
        $res = mysqli_query($conn, "SELECT price FROM services WHERE service_id = $product_id AND status='active'");
        $row = mysqli_fetch_assoc($res);
        $price = $row['price'] ?? 0;
    } else {
        $price = 0;
    }

    if ($price > 0 && $cart) {
        $total = $price * $quantity;
        
        // التحقق من عدم تكرار المنتج (تحديث الكمية)
        $check = mysqli_query($conn, "SELECT item_id, quantity FROM pos_cart_items WHERE cart_id = {$cart['cart_id']} AND product_type = '$product_type' AND product_id = $product_id");
        if (mysqli_num_rows($check) > 0) {
            $existing = mysqli_fetch_assoc($check);
            $new_qty = $existing['quantity'] + $quantity;
            $new_total = $price * $new_qty;
            $diff = $price * $quantity;
            mysqli_query($conn, "UPDATE pos_cart_items SET quantity = $new_qty, total_price = $new_total WHERE item_id = {$existing['item_id']}");
            mysqli_query($conn, "UPDATE pos_carts SET total_amount = total_amount + $diff WHERE cart_id = {$cart['cart_id']}");
            displayAlert('تم تحديث الكمية', 'success');
        } else {
            $sql = "INSERT INTO pos_cart_items (cart_id, product_type, product_id, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = prepared_query($conn, $sql, 'isiiid', [$cart['cart_id'], $product_type, $product_id, $quantity, $price, $total]);
            if ($stmt) {
                mysqli_query($conn, "UPDATE pos_carts SET total_amount = total_amount + $total WHERE cart_id = {$cart['cart_id']}");
                displayAlert('تمت الإضافة', 'success');
            } else {
                displayAlert('حدث خطأ أثناء الإضافة', 'error');
            }
        }
    } else {
        displayAlert('المنتج غير متوفر أو السعر غير صحيح', 'error');
    }
    redirect('pos.php');
}

// ===== تحديث كمية عنصر في السلة =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_qty'])) {
    $item_id = intval($_POST['item_id']);
    $new_qty = intval($_POST['quantity']) ?: 1;
    if ($new_qty < 1) $new_qty = 1;

    $item = mysqli_fetch_assoc(mysqli_query($conn, "SELECT unit_price, total_price, cart_id FROM pos_cart_items WHERE item_id = $item_id"));
    if ($item) {
        $new_total = $item['unit_price'] * $new_qty;
        $difference = $new_total - $item['total_price'];
        mysqli_query($conn, "UPDATE pos_cart_items SET quantity = $new_qty, total_price = $new_total WHERE item_id = $item_id");
        mysqli_query($conn, "UPDATE pos_carts SET total_amount = total_amount + $difference WHERE cart_id = {$item['cart_id']}");
        displayAlert('تم تحديث الكمية', 'success');
    }
    redirect('pos.php');
}

// ===== حذف عنصر من السلة =====
if (isset($_GET['remove_item'])) {
    $item_id = intval($_GET['remove_item']);
    $res = mysqli_query($conn, "SELECT total_price, cart_id FROM pos_cart_items WHERE item_id = $item_id");
    $item = mysqli_fetch_assoc($res);
    if ($item) {
        mysqli_query($conn, "DELETE FROM pos_cart_items WHERE item_id = $item_id");
        mysqli_query($conn, "UPDATE pos_carts SET total_amount = total_amount - {$item['total_price']} WHERE cart_id = {$item['cart_id']}");
        displayAlert('تم الحذف', 'success');
    }
    redirect('pos.php');
}

// ===== مسح السلة بالكامل =====
if (isset($_GET['clear_cart'])) {
    if ($cart) {
        mysqli_query($conn, "DELETE FROM pos_cart_items WHERE cart_id = {$cart['cart_id']}");
        mysqli_query($conn, "UPDATE pos_carts SET total_amount = 0 WHERE cart_id = {$cart['cart_id']}");
        displayAlert('تم مسح السلة', 'success');
    }
    redirect('pos.php');
}

// ===== إتمام عملية البيع =====
if (isset($_POST['checkout'])) {
    if (empty($cart_items)) {
        displayAlert('السلة فارغة، أضف منتجات أولاً', 'error');
        redirect('pos.php');
    }

    $customer_name = sanitize($_POST['customer_name']) ?: 'عميل نقدي';
    $customer_phone = sanitize($_POST['customer_phone']);
    $tax = floatval($_POST['tax']) ?: 0;
    $payment_method = sanitize($_POST['payment_method']) ?: 'نقدي'; // طريقة الدفع المميزة
    $total = $cart['total_amount'];
    $tax_amount = $total * ($tax / 100);
    $grand_total = $total + $tax_amount;

    $invoice_no = 'INV-POS-' . time();
    $sql = "INSERT INTO invoices (invoice_no, customer_name, customer_phone, total_amount, tax_amount, status, user_id) VALUES (?, ?, ?, ?, ?, 'مدفوعة', ?)";
    $stmt = prepared_query($conn, $sql, 'sssddi', [$invoice_no, $customer_name, $customer_phone, $grand_total, $tax_amount, $user_id]);
    if ($stmt) {
        $invoice_id = mysqli_insert_id($conn);
        foreach ($cart_items as $item) {
            $desc = '';
            if ($item['product_type'] == 'car') {
                $car = mysqli_fetch_assoc(mysqli_query($conn, "SELECT brand, model FROM cars WHERE car_id = {$item['product_id']}"));
                $desc = "سيارة {$car['brand']} {$car['model']}";
                mysqli_query($conn, "UPDATE cars SET status='Sold' WHERE car_id = {$item['product_id']}");
            } elseif ($item['product_type'] == 'accessory') {
                $acc = mysqli_fetch_assoc(mysqli_query($conn, "SELECT name, qty FROM accessories WHERE acc_id = {$item['product_id']}"));
                $desc = "إكسسوار: {$acc['name']}";
                $new_qty = $acc['qty'] - $item['quantity'];
                mysqli_query($conn, "UPDATE accessories SET qty = $new_qty WHERE acc_id = {$item['product_id']}");
            } elseif ($item['product_type'] == 'service') {
                $serv = mysqli_fetch_assoc(mysqli_query($conn, "SELECT name FROM services WHERE service_id = {$item['product_id']}"));
                $desc = "خدمة: {$serv['name']}";
            }
            $sql_item = "INSERT INTO invoice_items (invoice_id, description, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?)";
            prepared_query($conn, $sql_item, 'isidd', [$invoice_id, $desc, $item['quantity'], $item['unit_price'], $item['total_price']]);
        }
        mysqli_query($conn, "DELETE FROM pos_carts WHERE cart_id = {$cart['cart_id']}");
        logActivity($conn, $user_id, 'POS Checkout', "تم إنشاء فاتورة $invoice_no بمبلغ $grand_total وسدادها عبر: $payment_method");
        displayAlert('تم إتمام البيع بنجاح وسداد الفاتورة', 'success');
        redirect('invoices.php');
    } else {
        displayAlert('فشل في إنشاء الفاتورة', 'error');
    }
}

// ===== جلب المنتجات حسب النوع =====
$selected_type = isset($_GET['type']) ? $_GET['type'] : 'car';
$products_list = [];
if ($selected_type == 'car') {
    $products_list = mysqli_query($conn, "SELECT car_id, brand, model, price FROM cars WHERE status='Available' ORDER BY brand");
} elseif ($selected_type == 'accessory') {
    $products_list = mysqli_query($conn, "SELECT acc_id, name, price FROM accessories WHERE qty > 0 ORDER BY name");
} elseif ($selected_type == 'service') {
    $products_list = mysqli_query($conn, "SELECT service_id, name, price FROM services WHERE status='active' ORDER BY name");
}

$pageTitle = 'نقاط البيع';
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
    max-width: 600px;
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
.cart-total {
    font-size: 24px;
    font-weight: bold;
    color: #1e3a8a;
}
.btn-clear {
    background: #dc2626;
    color: white;
}
.btn-clear:hover { background: #b91c1c; }
.quick-product {
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    padding: 12px 18px;
    cursor: pointer;
    transition: 0.3s;
    text-align: center;
    min-width: 100px;
}
.quick-product:hover {
    border-color: #1e3a8a;
    background: #f0f9ff;
    transform: translateY(-2px);
}
.quick-product .price {
    color: #16a34a;
    font-weight: 600;
}
</style>

<div class="content">
    <button class="mobile-menu-btn" onclick="toggleSidebar()">☰ القائمة</button>

    <div class="content-header">
        <h1>🛒 نقاط البيع</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo getInitials($_SESSION['full_name']); ?></div>
            <div><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
        </div>
    </div>

    <?php echo getAlert(); ?>

    <div style="display:flex; gap:20px; flex-wrap:wrap;">
        <!-- قسم الإضافة -->
        <div style="flex:2; min-width:300px;">
            <div class="card">
                <div class="card-header"><h2>➕ إضافة منتج</h2></div>
                <div class="card-body">
                    <form method="get" style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:10px;">
                        <select name="type" class="form-control" style="width:150px;" onchange="this.form.submit()">
                            <option value="car" <?php echo $selected_type=='car'?'selected':''; ?>>🚗 سيارة</option>
                            <option value="accessory" <?php echo $selected_type=='accessory'?'selected':''; ?>>🛠 إكسسوار</option>
                            <option value="service" <?php echo $selected_type=='service'?'selected':''; ?>>🔧 خدمة</option>
                        </select>
                        <span style="color:#6b7280; font-size:14px; align-self:center;">
                            عرض: <?php echo $selected_type == 'car' ? 'السيارات المتوفرة' : ($selected_type == 'accessory' ? 'الإكسسوارات المتوفرة' : 'الخدمات النشطة'); ?>
                        </span>
                    </form>

                    <form method="post" style="display:flex; gap:10px; flex-wrap:wrap;">
                        <input type="hidden" name="product_type" value="<?php echo $selected_type; ?>">
                        <select name="product_id" class="form-control" style="flex:1;" required>
                            <option value="">اختر <?php echo $selected_type == 'car' ? 'السيارة' : ($selected_type == 'accessory' ? 'الإكسسوار' : 'الخدمة'); ?></option>
                            <?php while($item = mysqli_fetch_assoc($products_list)): 
                                if ($selected_type == 'car') {
                                    $name = $item['brand'] . ' ' . $item['model'];
                                    $price = $item['price'];
                                    $id = $item['car_id'];
                                } elseif ($selected_type == 'accessory') {
                                    $name = $item['name'];
                                    $price = $item['price'];
                                    $id = $item['acc_id'];
                                } else {
                                    $name = $item['name'];
                                    $price = $item['price'];
                                    $id = $item['service_id'];
                                }
                            ?>
                                <option value="<?php echo $id; ?>" data-price="<?php echo $price; ?>">
                                    <?php echo htmlspecialchars($name); ?> - <?php echo formatCurrency($price); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <input type="number" name="quantity" class="form-control" style="width:80px;" value="1" min="1">
                        <button type="submit" name="add_item" class="btn btn-success">➕ إضافة</button>
                    </form>
                </div>
            </div>

            <!-- منتجات سريعة -->
            <div class="card">
                <div class="card-header"><h2>⚡ منتجات سريعة</h2></div>
                <div class="card-body" style="display:flex; gap:10px; flex-wrap:wrap;">
                    <?php
                    $quick_products = [];
                    if ($selected_type == 'car') {
                        $quick_products = mysqli_query($conn, "SELECT car_id, brand, model, price FROM cars WHERE status='Available' LIMIT 6");
                    } elseif ($selected_type == 'accessory') {
                        $quick_products = mysqli_query($conn, "SELECT acc_id, name, price FROM accessories WHERE qty > 0 LIMIT 6");
                    } else {
                        $quick_products = mysqli_query($conn, "SELECT service_id, name, price FROM services WHERE status='active' LIMIT 6");
                    }
                    while($item = mysqli_fetch_assoc($quick_products)):
                        $id = $item['car_id'] ?? $item['acc_id'] ?? $item['service_id'];
                        $name = $item['brand'] ?? $item['model'] ?? $item['name'];
                        if (isset($item['brand']) && isset($item['model'])) $name = $item['brand'] . ' ' . $item['model'];
                    ?>
                        <div class="quick-product" onclick="quickAdd('<?php echo $selected_type; ?>', <?php echo $id; ?>, <?php echo $item['price']; ?>)">
                            <div><?php echo $selected_type == 'car' ? '🚗' : ($selected_type == 'accessory' ? '🛠' : '🔧'); ?><br><strong><?php echo htmlspecialchars($name); ?></strong></div>
                            <div class="price"><?php echo formatCurrency($item['price']); ?></div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>

        <!-- سلة المشتريات -->
        <div style="flex:1; min-width:320px;">
            <div class="card">
                <div class="card-header">
                    <h2>🛒 السلة</h2>
                    <?php if (!empty($cart_items)): ?>
                        <a href="?clear_cart=1" class="btn btn-sm btn-clear" onclick="return confirm('مسح السلة بالكامل؟')">🗑️ مسح الكل</a>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if (empty($cart_items)): ?>
                        <div style="text-align:center; padding:40px 0;">
                            <div style="font-size:60px;">🛒</div>
                            <h3>السلة فارغة</h3>
                            <p>أضف منتجات من القائمة</p>
                        </div>
                    <?php else: ?>
                        <div style="max-height:400px; overflow-y:auto;">
                            <table class="table" style="min-width:auto;">
                                <thead>
                                    <tr>
                                        <th>المنتج</th>
                                        <th>الكمية</th>
                                        <th>الإجمالي</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($cart_items as $item):
                                        $product_name = '';
                                        if ($item['product_type'] == 'car') {
                                            $car = mysqli_fetch_assoc(mysqli_query($conn, "SELECT brand, model FROM cars WHERE car_id = {$item['product_id']}"));
                                            $product_name = "🚗 {$car['brand']} {$car['model']}";
                                        } elseif ($item['product_type'] == 'accessory') {
                                            $acc = mysqli_fetch_assoc(mysqli_query($conn, "SELECT name FROM accessories WHERE acc_id = {$item['product_id']}"));
                                            $product_name = "🛠 {$acc['name']}";
                                        } elseif ($item['product_type'] == 'service') {
                                            $serv = mysqli_fetch_assoc(mysqli_query($conn, "SELECT name FROM services WHERE service_id = {$item['product_id']}"));
                                            $product_name = "🔧 {$serv['name']}";
                                        }
                                    ?>
                                    <tr>
                                        <td><small><?php echo $product_name; ?></small></td>
                                        <td>
                                            <form method="post" style="display:flex; gap:5px; align-items:center;">
                                                <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                                                <input type="hidden" name="update_qty" value="1">
                                                <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" style="width:50px;" onchange="this.form.submit()">
                                            </form>
                                        </td>
                                        <td><?php echo formatCurrency($item['total_price']); ?></td>
                                        <td><a href="?remove_item=<?php echo $item['item_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('حذف العنصر؟')">🗑️</a></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div style="margin-top:20px; border-top:2px solid #e5e7eb; padding-top:15px;">
                            <div style="display:flex; justify-content:space-between; font-size:18px;">
                                <span><strong>المجموع:</strong></span>
                                <span class="cart-total"><?php echo formatCurrency($cart['total_amount']); ?></span>
                            </div>
                            <form method="post" style="margin-top:15px;">
                                <div class="form-grid" style="grid-template-columns:1fr 1fr;">
                                    <div class="form-group">
                                        <label>اسم العميل</label>
                                        <input type="text" name="customer_name" class="form-control" placeholder="عميل نقدي">
                                    </div>
                                    <div class="form-group">
                                        <label>رقم الهاتف</label>
                                        <input type="text" name="customer_phone" class="form-control">
                                    </div>
                                </div>
                                <div class="form-grid" style="grid-template-columns:1fr 1fr; margin-top: 10px;">
                                    <div class="form-group">
                                        <label>الضريبة (%)</label>
                                        <input type="number" name="tax" class="form-control" value="0" step="0.01">
                                    </div>
                                    <div class="form-group">
                                        <label>طريقة الدفع</label>
                                        <select name="payment_method" class="form-control">
                                            <option value="نقدي">💵 نقدي</option>
                                            <option value="شبكة">💳 شبكة</option>
                                            <option value="تحويل">🏦 تحويل بنكي</option>
                                        </select>
                                    </div>
                                </div>
                                <button type="submit" name="checkout" class="btn btn-primary btn-lg" style="width:100%; margin-top:15px; padding:12px;">
                                    💳 إتمام البيع (<?php echo formatCurrency($cart['total_amount']); ?>)
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ===== مودال الإضافة المتقدم ===== -->
<div id="addModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>🔍 إضافة منتج</h3>
            <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form method="post" id="addForm">
                <input type="hidden" name="add_item" value="1">
                <div class="form-grid">
                    <div class="form-group">
                        <label>نوع المنتج *</label>
                        <select name="product_type" id="modal_product_type" class="form-control" required>
                            <option value="car">🚗 سيارة</option>
                            <option value="accessory">🛠 إكسسوار</option>
                            <option value="service">🔧 خدمة</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>المنتج *</label>
                        <select name="product_id" id="modal_product_id" class="form-control" required>
                            <option value="">اختر المنتج</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>الكمية</label>
                        <input type="number" name="quantity" class="form-control" value="1" min="1">
                    </div>
                    <div class="form-group">
                        <label>السعر</label>
                        <input type="text" id="modal_price" class="form-control" readonly>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')">إلغاء</button>
                    <button type="submit" class="btn btn-success">➕ إضافة</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// ============================================================
// دوال المودال المصححة بالكامل والمكتملة
// ============================================================
function openAddModal() {
    document.getElementById('addModal').style.display = 'flex';
    loadProducts('car'); // تحميل السيارات بشكل افتراضي عند الفتح
    
    document.getElementById('modal_product_type').addEventListener('change', function() {
        loadProducts(this.value);
    });
    
    document.getElementById('modal_product_id').addEventListener('change', function() {
        const selected = this.options[this.selectedIndex];
        const price = selected ? selected.getAttribute('data-price') : 0;
        document.getElementById('modal_price').value = price ? parseFloat(price).toFixed(2) + ' ريال' : '';
    });
}

function loadProducts(type) {
    const select = document.getElementById('modal_product_id');
    select.innerHTML = '<option value="">جاري التحميل...</option>';
    
    fetch('get_pos_products.php?type=' + type)
        .then(res => res.json())
        .then(data => {
            select.innerHTML = '<option value="">اختر المنتج</option>';
            if (data.length > 0) {
                data.forEach(item => {
                    let option = document.createElement('option');
                    let id = item.car_id || item.acc_id || item.service_id;
                    let name = item.name || (item.brand + ' ' + item.model);
                    option.value = id;
                    option.setAttribute('data-price', item.price);
                    option.textContent = name + ' - ' + parseFloat(item.price).toFixed(2) + ' ريال';
                    select.appendChild(option);
                });
            } else {
                select.innerHTML = '<option value="">لا توجد منتجات متوفرة</option>';
            }
        })
        .catch(err => {
            console.error('Error fetching products:', err);
            select.innerHTML = '<option value="">حدث خطأ في جلب البيانات</option>';
        });
}

function quickAdd(type, id, price) {
    // محاكاة الإضافة السريعة عن طريق النموذج الرئيسي
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'pos.php';
    
    const inputType = document.createElement('input');
    inputType.type = 'hidden';
    inputType.name = 'product_type';
    inputType.value = type;
    
    const inputId = document.createElement('input');
    inputId.type = 'hidden';
    inputId.name = 'product_id';
    inputId.value = id;
    
    const inputQty = document.createElement('input');
    inputQty.type = 'hidden';
    inputQty.name = 'quantity';
    inputQty.value = '1';
    
    const inputAdd = document.createElement('input');
    inputAdd.type = 'hidden';
    inputAdd.name = 'add_item';
    inputAdd.value = '1';
    
    form.appendChild(inputType);
    form.appendChild(inputId);
    form.appendChild(inputQty);
    form.appendChild(inputAdd);
    
    document.body.appendChild(form);
    form.submit();
}

function closeModal(id) {
    document.getElementById(id).style.display = 'none';
}

window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}
</script>

<?php include '../Includes/footer.php'; ?>