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

// معالجة حذف مستخدم PPP
$message = '';
$message_type = '';

if (isset($_GET['id']) && !empty($_GET['id'])) {
    $user_id = $_GET['id'];

    try {
        $client = new Client([
            'host' => $mk_host,
            'user' => $mk_user,
            'pass' => $mk_pass,
            'port' => $mk_port
        ]);

        // حذف مستخدم PPP
        $query = (new Query('/ppp/secret/remove'))
            ->equal('.id', $user_id);

        $client->query($query)->read();

        $message = 'تم حذف مستخدم PPP بنجاح';
        $message_type = 'success';
    } catch (Exception $e) {
        $message = 'خطأ في حذف مستخدم PPP: ' . $e->getMessage();
        $message_type = 'danger';
    }
} else {
    $message = 'معرف المستخدم غير صحيح';
    $message_type = 'danger';
}

// إعادة التوجيه إلى صفحة مستخدمي PPP مع الرسالة
header('Location: ppp_users.php?message=' . urlencode($message) . '&type=' . $message_type);
exit;
?>