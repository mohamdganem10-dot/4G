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

$action = $_GET['action'] ?? '';

if ($action === 'run') {
    // قراءة إعدادات الجدولة
    $schedule_file = __DIR__ . '/backup_schedule.json';
    if (!file_exists($schedule_file)) {
        echo json_encode(['success' => false, 'message' => 'لا توجد إعدادات جدولة']);
        exit;
    }

    $schedule = json_decode(file_get_contents($schedule_file), true);
    if (!$schedule || !$schedule['enabled']) {
        echo json_encode(['success' => false, 'message' => 'الجدولة معطلة']);
        exit;
    }

    try {
        $client = new Client([
            'host' => $mk_host,
            'user' => $mk_user,
            'pass' => $mk_pass,
            'port' => $mk_port
        ]);

        // إنشاء نسخة احتياطية شاملة
        $query = (new Query('/ip/hotspot/user/print'));
        $users = $client->query($query)->read();

        $query = (new Query('/ip/hotspot/user/profile/print'));
        $profiles = $client->query($query)->read();

        $query = (new Query('/ip/hotspot/print'));
        $hotspot_settings = $client->query($query)->read();

        $backup_data = [
            'users' => $users,
            'profiles' => $profiles,
            'hotspot_settings' => $hotspot_settings,
            'backup_date' => date('Y-m-d H:i:s'),
            'mikrotik_info' => [
                'host' => $mk_host,
                'user' => $mk_user
            ],
            'scheduled_backup' => true
        ];

        $filename = 'scheduled_hotspot_full_backup_' . date('Y-m-d_H-i-s') . '.json';

        // إنشاء مجلد النسخ الاحتياطية إذا لم يكن موجوداً
        $backup_dir = __DIR__ . '/backups/';
        if (!is_dir($backup_dir)) {
            mkdir($backup_dir, 0755, true);
        }

        // حفظ النسخة الاحتياطية
        $filepath = $backup_dir . $filename;
        $json_data = json_encode($backup_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        if (file_put_contents($filepath, $json_data)) {
            // تحديث تاريخ آخر تشغيل
            $schedule['last_run'] = date('Y-m-d H:i:s');
            file_put_contents($schedule_file, json_encode($schedule, JSON_PRETTY_PRINT));

            echo json_encode(['success' => true, 'message' => 'تم إنشاء النسخة الاحتياطية المجدولة بنجاح', 'filename' => $filename]);
        } else {
            echo json_encode(['success' => false, 'message' => 'فشل في حفظ النسخة الاحتياطية']);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'خطأ في إنشاء النسخة الاحتياطية: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'إجراء غير صحيح']);
}
?>