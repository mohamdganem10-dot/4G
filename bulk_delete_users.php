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

$data = json_decode(file_get_contents('php://input'), true);
$user_ids = $data['user_ids'] ?? [];

if (empty($user_ids) || !is_array($user_ids)) {
    echo json_encode(['success' => false, 'message' => 'معرفات المستخدمين غير صحيحة']);
    exit;
}

try {
    $client = new Client([
        'host' => $mk_host,
        'user' => $mk_user,
        'pass' => $mk_pass,
        'port' => $mk_port
    ]);

    $deleted_count = 0;
    $errors = [];

    foreach ($user_ids as $user_id) {
        try {
            $query = (new Query('/ip/hotspot/user/remove'))
                ->equal('.id', $user_id);

            $client->query($query)->read();
            $deleted_count++;
        } catch (Exception $e) {
            $errors[] = "خطأ في حذف المستخدم $user_id: " . $e->getMessage();
        }
    }

    $message = 'تم حذف ' . $deleted_count . ' مستخدم بنجاح';
    if (!empty($errors)) {
        $message .= ' مع ' . count($errors) . ' خطأ';
    }

    echo json_encode([
        'success' => true,
        'message' => $message,
        'deleted_count' => $deleted_count
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'خطأ في الاتصال بـ MikroTik: ' . $e->getMessage()]);
}
?>