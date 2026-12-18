<?php
// pages/send_notification.php - إرسال إشعارات عبر تليجرام وبوت
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';
include '../Includes/notifications.php';

if (!isLoggedIn() || $_SESSION['role'] != 'مدير') {
    redirect('../index.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $recipient_type = $_POST['recipient_type'];
    $recipient_id = $_POST['recipient_id'] ?? null;
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? '';
    $telegram_id = $_POST['telegram_id'] ?? '';
    $message = sanitize($_POST['message']);
    $channel = $_POST['channel'];

    // جلب بيانات المستلم حسب النوع
    if ($recipient_type == 'user' && $recipient_id) {
        $res = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $recipient_id");
        $user = mysqli_fetch_assoc($res);
        $phone = $user['phone'] ?? '';
        $email = $user['email'] ?? '';
        $telegram_id = $user['telegram_id'] ?? '';
    } elseif ($recipient_type == 'customer' && $recipient_id) {
        $res = mysqli_query($conn, "SELECT * FROM customers WHERE customer_id = $recipient_id");
        $cust = mysqli_fetch_assoc($res);
        $phone = $cust['phone'] ?? '';
        $email = $cust['email'] ?? '';
        $telegram_id = $cust['telegram_id'] ?? '';
    }

    $success = sendNotification($conn, $recipient_type, $recipient_id, $phone, $email, $telegram_id, $message, $channel);
    if ($success) {
        displayAlert('تم إرسال الإشعار', 'success');
    } else {
        displayAlert('فشل الإرسال', 'error');
    }
    redirect('send_notification.php');
}

$pageTitle = 'إرسال إشعار';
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
    max-width: 600px;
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
.telegram-info {
    background: #e8f0fe;
    border: 1px solid #c5d8f8;
    border-radius: 8px;
    padding: 15px;
    margin: 10px 0;
    display: flex;
    align-items: center;
    gap: 10px;
}
.telegram-info .icon { font-size: 28px; }
.telegram-info .text { color: #1a3c6e; font-size: 14px; }
</style>

<div class="content">
    <button class="mobile-menu-btn" onclick="toggleSidebar()">☰ القائمة</button>

    <div class="content-header">
        <h1>📨 إرسال إشعار</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo getInitials($_SESSION['full_name']); ?></div>
            <div><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
        </div>
    </div>

    <?php echo getAlert(); ?>

    <div class="card">
        <div class="card-body">
            <form method="post">
                <div class="form-grid">
                    <div class="form-group">
                        <label>نوع المستلم</label>
                        <select name="recipient_type" id="recipient_type" class="form-control" required>
                            <option value="customer">عميل</option>
                            <option value="user">مستخدم داخلي</option>
                            <option value="custom">رقم/بريد/تيليجرام مخصص</option>
                        </select>
                    </div>
                    <div class="form-group" id="recipient_select" style="display: none;">
                        <label>اختر المستلم</label>
                        <select name="recipient_id" class="form-control">
                            <!-- ستملأ بواسطة JS -->
                        </select>
                    </div>
                    <div class="form-group" id="custom_fields" style="display: none;">
                        <label>رقم الهاتف</label>
                        <input type="text" name="phone" class="form-control" placeholder="مثال: 0551234567">
                        <label>البريد الإلكتروني</label>
                        <input type="email" name="email" class="form-control" placeholder="example@domain.com">
                        <label>معرف تيليجرام (chat_id)</label>
                        <input type="text" name="telegram_id" class="form-control" placeholder="مثال: 123456789">
                    </div>
                    <div class="form-group">
                        <label>قناة الإرسال</label>
                        <select name="channel" class="form-control" required>
                            <option value="sms">📱 SMS</option>
                            <option value="whatsapp">💬 واتساب</option>
                            <option value="email">📧 بريد إلكتروني</option>
                            <option value="telegram">✈️ تيليجرام</option>
                        </select>
                    </div>
                    <div class="form-group full-width">
                        <label>الرسالة</label>
                        <textarea name="message" class="form-control" rows="5" required placeholder="أدخل نص الرسالة..."></textarea>
                    </div>
                </div>

                <!-- معلومات تيليجرام -->
                <div class="telegram-info">
                    <span class="icon">✈️</span>
                    <span class="text">
                        <strong>💡 ملاحظة:</strong> لإرسال إشعارات عبر تيليجرام، تأكد من:
                        <br>1. تفعيل بوت التليجرام في النظام.
                        <br>2. إضافة <strong>معرف تيليجرام (chat_id)</strong> للمستلم في قاعدة البيانات.
                        <br>3. يمكنك الحصول على chat_id عبر @userinfobot.
                        <br><a href="#" onclick="openBotInfo()" style="color:#1e3a8a;">📖 كيفية الحصول على chat_id</a>
                    </span>
                </div>

                <div class="save-container">
                    <button type="submit" class="save-btn">📤 إرسال</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ===== مودال معلومات البوت ===== -->
    <div id="botModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>🤖 كيفية الحصول على chat_id في تيليجرام</h3>
                <button class="modal-close" onclick="closeModal('botModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div style="line-height:2;">
                    <p><strong>1. أنشئ بوت تيليجرام:</strong></p>
                    <p>• افتح تطبيق تيليجرام وابحث عن <code>@BotFather</code>.</p>
                    <p>• أرسل <code>/newbot</code> واتبع التعليمات لإنشاء بوت.</p>
                    <p>• ستحصل على <strong>TOKEN</strong> مثل: <code>123456:ABC-DEF1234ghIkl-zyx57W2v1u123ew11</code></p>
                    <br>
                    <p><strong>2. احصل على chat_id:</strong></p>
                    <p>• ابحث عن <code>@userinfobot</code> في تيليجرام.</p>
                    <p>• أرسل <code>/start</code> ثم أرسل أي رسالة.</p>
                    <p>• سيرسل لك البوت معرفك: <code>Your chat_id: 123456789</code></p>
                    <br>
                    <p><strong>3. أضف chat_id في قاعدة البيانات:</strong></p>
                    <p>• أضف chat_id في جدول <code>users</code> أو <code>customers</code>.</p>
                    <p>• يمكنك استخدام حقن SQL: <code>ALTER TABLE users ADD telegram_id VARCHAR(50);</code></p>
                    <br>
                    <p><strong>4. تأكد من تفعيل البوت:</strong></p>
                    <p>• في ملف <code>includes/notifications.php</code>، تأكد من إضافة <code>define('BOT_TOKEN', 'your_token_here');</code></p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" onclick="closeModal('botModal')">حسنًا، فهمت</button>
            </div>
        </div>
    </div>
</div>

<script>
// ===== تحميل المستلمين =====
document.getElementById('recipient_type').addEventListener('change', function() {
    const type = this.value;
    const selectDiv = document.getElementById('recipient_select');
    const customDiv = document.getElementById('custom_fields');
    if (type == 'custom') {
        selectDiv.style.display = 'none';
        customDiv.style.display = 'block';
        customDiv.querySelectorAll('input').forEach(inp => inp.value = '');
    } else {
        selectDiv.style.display = 'block';
        customDiv.style.display = 'none';
        fetch('get_recipients.php?type=' + type)
            .then(res => res.json())
            .then(data => {
                let options = '<option value="">اختر المستلم</option>';
                data.forEach(item => {
                    options += `<option value="${item.id}">${item.name} (${item.phone || 'لا يوجد هاتف'})</option>`;
                });
                selectDiv.querySelector('select').innerHTML = options;
            })
            .catch(() => {
                selectDiv.querySelector('select').innerHTML = '<option value="">حدث خطأ في التحميل</option>';
            });
    }
});

// ===== فتح مودال معلومات البوت =====
function openBotInfo() {
    document.getElementById('botModal').style.display = 'flex';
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


