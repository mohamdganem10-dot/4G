<?php
// بدء الجلسة
session_start();

// التحقق من تسجيل الدخول
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// تضمين ملف التكوين
require_once 'config.php';

// استخدام RouterOS\Client
use RouterOS\Client;
use RouterOS\Query;

// معالجة تعطيل/تشغيل مستخدم PPP
$message = '';
$message_type = '';

$user_id = $_GET['id'] ?? '';
$action = $_GET['action'] ?? '';

if (empty($user_id) || !in_array($action, ['enable', 'disable'])) {
    header('Location: ppp_users.php');
    exit;
}

try {
    $client = new Client([
        'host' => $mk_host,
        'user' => $mk_user,
        'pass' => $mk_pass,
        'port' => $mk_port
    ]);

    // تعطيل أو تشغيل مستخدم PPP
    $disabled_value = ($action === 'disable') ? 'yes' : 'no';

    $query = (new Query('/ppp/secret/set'))
        ->equal('.id', $user_id)
        ->equal('disabled', $disabled_value);

    $client->query($query)->read();

    $action_text = ($action === 'disable') ? 'تعطيل' : 'تشغيل';
    $message = 'تم ' . $action_text . ' مستخدم PPP بنجاح';
    $message_type = 'success';
} catch (Exception $e) {
    $action_text = ($action === 'disable') ? 'تعطيل' : 'تشغيل';
    $message = 'خطأ في ' . $action_text . ' مستخدم PPP: ' . $e->getMessage();
    $message_type = 'danger';
}

// إعادة التوجيه إلى صفحة مستخدمي PPP مع الرسالة
header('Location: ppp_users.php?message=' . urlencode($message) . '&type=' . $message_type);
exit;
?>