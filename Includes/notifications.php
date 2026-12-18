<?php
// includes/notifications.php - نظام الإشعارات مع دعم تيليجرام وواتساب
require_once 'db_config.php';

// ===== إعدادات تيليجرام =====
define('BOT_TOKEN', 'YOUR_BOT_TOKEN_HERE'); // استبدل بـ TOKEN الخاص بك

// ===== إعدادات واتساب (Twilio أو Meta) =====
// اختر الطريقة التي تناسبك وقم بتفعيلها

// ---- خيار 1: Twilio WhatsApp API ----
//define('TWILIO_SID', 'YOUR_TWILIO_ACCOUNT_SID');
//define('TWILIO_TOKEN', 'YOUR_TWILIO_AUTH_TOKEN');
//define('TWILIO_WHATSAPP_FROM', 'whatsapp:+14155238886'); // رقم البوت

// ---- خيار 2: Meta Cloud API (WhatsApp Business) ----
//define('META_ACCESS_TOKEN', 'YOUR_META_ACCESS_TOKEN');
//define('META_PHONE_NUMBER_ID', 'YOUR_PHONE_NUMBER_ID');
//define('META_FROM', 'YOUR_WHATSAPP_NUMBER'); // رقم البوت (مع رمز الدولة)

// ===== دالة إرسال بريد إلكتروني =====
function sendEmail($to, $subject, $message, $from = "noreply@carshowroom.com") {
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: $from" . "\r\n";
    return mail($to, $subject, $message, $headers);
}

// ===== دالة إرسال SMS (محاكاة) =====
function sendSMS($phone, $message) {
    // يمكنك استبدالها بـ API حقيقي مثل Unifonic
    return true;
}

// ===== دالة إرسال واتساب (باستخدام Twilio) =====
function sendWhatsApp($to, $message) {
    // إذا كنت تستخدم Twilio
    // $sid = TWILIO_SID;
    // $token = TWILIO_TOKEN;
    // $from = TWILIO_WHATSAPP_FROM;
    // 
    // $url = "https://api.twilio.com/2010-04-01/Accounts/$sid/Messages.json";
    // $data = [
    //     'From' => $from,
    //     'To' => 'whatsapp:' . $to,
    //     'Body' => $message
    // ];
    // 
    // $ch = curl_init();
    // curl_setopt($ch, CURLOPT_URL, $url);
    // curl_setopt($ch, CURLOPT_POST, true);
    // curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    // curl_setopt($ch, CURLOPT_USERPWD, "$sid:$token");
    // curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    // $response = curl_exec($ch);
    // $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    // curl_close($ch);
    // return $httpCode == 201;

    // محاكاة (للاختبار)
    error_log("✅ WhatsApp: تم إرسال رسالة إلى $to");
    return true;
}

// ===== دالة إرسال عبر تيليجرام =====
function sendTelegram($chat_id, $message) {
    $token = BOT_TOKEN;
    if (empty($token) || $token == 'YOUR_BOT_TOKEN_HERE') {
        error_log('❌ Telegram Bot Token غير مضبوط!');
        return false;
    }

    $url = "https://api.telegram.org/bot" . $token . "/sendMessage";
    $postData = [
        'chat_id' => $chat_id,
        'text' => $message,
        'parse_mode' => 'HTML',
        'disable_web_page_preview' => true
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        error_log("❌ Telegram cURL Error: $error");
        return false;
    }

    $result = json_decode($response, true);
    if ($httpCode == 200 && isset($result['ok']) && $result['ok'] === true) {
        return true;
    } else {
        $errorMsg = $result['description'] ?? 'خطأ غير معروف';
        error_log("❌ Telegram API Error: $errorMsg");
        return false;
    }
}

// ===== دالة موحدة لإرسال إشعار =====
function sendNotification($conn, $recipient_type, $recipient_id, $phone, $email, $telegram_id, $whatsapp_number, $message, $channel) {
    $success = false;

    if ($channel == 'email' && $email) {
        $success = sendEmail($email, 'إشعار من معرض السيارات', $message);
    } elseif ($channel == 'sms' && $phone) {
        $success = sendSMS($phone, $message);
    } elseif ($channel == 'whatsapp' && ($whatsapp_number || $phone)) {
        $number = $whatsapp_number ?: $phone;
        // تأكد من وجود رمز الدولة (+966 أو 966)
        if (!preg_match('/^\+?[0-9]{10,15}$/', $number)) {
            error_log("❌ رقم واتساب غير صحيح: $number");
            return false;
        }
        $success = sendWhatsApp($number, $message);
    } elseif ($channel == 'telegram' && $telegram_id) {
        $success = sendTelegram($telegram_id, $message);
    } else {
        error_log("❌ sendNotification: معلومات غير كافية للقناة $channel");
        return false;
    }

    // تسجيل الإشعار في قاعدة البيانات
    $status = $success ? 'sent' : 'failed';
    $response = $success ? '' : 'فشل الإرسال';
    
    $sql = "INSERT INTO notifications (recipient_type, recipient_id, recipient_phone, recipient_email, message, channel, status, response) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = prepared_query($conn, $sql, 'sissssss', [
        $recipient_type,
        $recipient_id,
        $phone,
        $email,
        $message,
        $channel,
        $status,
        $response
    ]);

    return $success;
}
?>

