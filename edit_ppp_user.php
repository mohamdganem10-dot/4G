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

$user_id = trim($_POST['user_id'] ?? $_POST['id'] ?? '');
$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');
$profile = trim($_POST['profile'] ?? '');
$service = trim($_POST['service'] ?? '');

if (empty($user_id) || empty($username)) {
    echo json_encode(['success' => false, 'message' => 'البيانات غير مكتملة']);
    exit;
}

try {
    $client = new Client([
        'host' => $mk_host,
        'user' => $mk_user,
        'pass' => $mk_pass,
        'port' => $mk_port
    ]);

    $query = (new Query('/ppp/secret/set'))
        ->equal('.id', $user_id)
        ->equal('name', $username);

    if (!empty($password)) {
        $query->equal('password', $password);
    }

    if (!empty($profile)) {
        $query->equal('profile', $profile);
    }

    if (!empty($service)) {
        $query->equal('service', $service);
    }

    $client->query($query)->read();

    echo json_encode(['success' => true, 'message' => 'تم تحديث مستخدم PPP بنجاح']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'خطأ في تحديث مستخدم PPP: ' . $e->getMessage()]);
}
?>