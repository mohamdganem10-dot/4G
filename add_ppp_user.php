<?php
// بدء الجلسة
session_start();

// التحقق من تسجيل الدخول
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'غير مصرح لك بالوصول']);
    exit;
}

// تضمين ملف التكوين
require_once 'config.php';

// استخدام RouterOS\Client
use RouterOS\Client;
use RouterOS\Query;

header('Content-Type: application/json');

$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');
$profile = trim($_POST['profile'] ?? 'default');
$service = trim($_POST['service'] ?? 'pppoe');

if (empty($username) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'يرجى ملء جميع الحقول المطلوبة']);
    exit;
}

try {
    $client = new Client([
        'host' => $mk_host,
        'user' => $mk_user,
        'pass' => $mk_pass,
        'port' => $mk_port
    ]);

    // إضافة مستخدم PPP جديد
    $query = (new Query('/ppp/secret/add'))
        ->equal('name', $username)
        ->equal('password', $password)
        ->equal('profile', $profile)
        ->equal('service', $service);

    $client->query($query)->read();

    echo json_encode(['success' => true, 'message' => 'تم إضافة مستخدم PPP بنجاح']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'خطأ في إضافة مستخدم PPP: ' . $e->getMessage()]);
}
?>