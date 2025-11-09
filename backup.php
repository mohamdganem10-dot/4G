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

$message = '';
$message_type = '';

// معالجة طلب النسخة الاحتياطية
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['backup_type'])) {
    $backup_type = $_POST['backup_type'];

    try {
        $client = new Client([
            'host' => $mk_host,
            'user' => $mk_user,
            'pass' => $mk_pass,
            'port' => $mk_port
        ]);

        $backup_data = [];

        switch ($backup_type) {
            case 'users':
                // نسخ احتياطي للمستخدمين
                $query = (new Query('/ip/hotspot/user/print'));
                $users = $client->query($query)->read();
                $backup_data['users'] = $users;
                $filename = 'hotspot_users_backup_' . date('Y-m-d_H-i-s') . '.json';
                break;

            case 'profiles':
                // نسخ احتياطي للملفات الشخصية
                $query = (new Query('/ip/hotspot/user/profile/print'));
                $profiles = $client->query($query)->read();
                $backup_data['profiles'] = $profiles;
                $filename = 'hotspot_profiles_backup_' . date('Y-m-d_H-i-s') . '.json';
                break;

            case 'full':
                // نسخ احتياطي شامل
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
                    ]
                ];
                $filename = 'hotspot_full_backup_' . date('Y-m-d_H-i-s') . '.json';
                break;

            default:
                throw new Exception('نوع النسخ الاحتياطي غير صحيح');
        }

        // إنشاء مجلد النسخ الاحتياطية إذا لم يكن موجوداً
        $backup_dir = __DIR__ . '/backups/';
        if (!is_dir($backup_dir)) {
            mkdir($backup_dir, 0755, true);
        }

        // حفظ النسخة الاحتياطية
        $filepath = $backup_dir . $filename;
        $json_data = json_encode($backup_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        if (file_put_contents($filepath, $json_data)) {
            $message = 'تم إنشاء النسخة الاحتياطية بنجاح: ' . $filename;
            $message_type = 'success';

            // إنشاء رابط لتحميل الملف
            $download_link = 'backups/' . $filename;
        } else {
            throw new Exception('فشل في حفظ النسخة الاحتياطية');
        }

    } catch (Exception $e) {
        $message = 'خطأ في إنشاء النسخة الاحتياطية: ' . $e->getMessage();
        $message_type = 'danger';
    }
}

// معالجة طلب النسخ الاحتياطي التلقائي
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['schedule_backup'])) {
    $schedule_type = $_POST['schedule_type'];
    $schedule_time = $_POST['schedule_time'];

    // حفظ إعدادات الجدولة في ملف
    $schedule_data = [
        'type' => $schedule_type,
        'time' => $schedule_time,
        'enabled' => true,
        'last_run' => null
    ];

    $schedule_file = __DIR__ . '/backup_schedule.json';
    if (file_put_contents($schedule_file, json_encode($schedule_data, JSON_PRETTY_PRINT))) {
        $message = 'تم جدولة النسخ الاحتياطي التلقائي بنجاح';
        $message_type = 'success';
    } else {
        $message = 'فشل في حفظ إعدادات الجدولة';
        $message_type = 'danger';
    }
}

// قراءة إعدادات الجدولة الحالية
$schedule_file = __DIR__ . '/backup_schedule.json';
$current_schedule = null;
if (file_exists($schedule_file)) {
    $current_schedule = json_decode(file_get_contents($schedule_file), true);
}

// الحصول على قائمة النسخ الاحتياطية المتاحة
$backups = [];
$backup_dir = __DIR__ . '/backups/';
if (is_dir($backup_dir)) {
    $files = scandir($backup_dir);
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..' && pathinfo($file, PATHINFO_EXTENSION) === 'json') {
            $filepath = $backup_dir . $file;
            $backups[] = [
                'filename' => $file,
                'size' => filesize($filepath),
                'date' => date('Y-m-d H:i:s', filemtime($filepath)),
                'download_link' => 'backups/' . $file
            ];
        }
    }
    // ترتيب حسب التاريخ (الأحدث أولاً)
    usort($backups, function($a, $b) {
        return strtotime($b['date']) - strtotime($a['date']);
    });
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>النسخ الاحتياطية - MikroTik</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">MikroTik Control Panel</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <div class="navbar-nav ms-auto">
                    <a class="nav-link" href="dashboard.php">الرئيسية</a>
                    <a class="nav-link" href="users.php">إدارة المستخدمين</a>
                    <a class="nav-link active" href="backup.php">النسخ الاحتياطية</a>
                    <a class="nav-link" href="logout.php">تسجيل الخروج</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mt-5 pt-4">
        <div class="row">
            <div class="col-md-8">
                <h1 class="mb-4">النسخ الاحتياطية</h1>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>" role="alert">
                        <?php echo htmlspecialchars($message); ?>
                        <?php if (isset($download_link)): ?>
                            <br><a href="<?php echo htmlspecialchars($download_link); ?>" class="btn btn-sm btn-outline-primary mt-2" download>
                                <i class="fas fa-download"></i> تحميل النسخة الاحتياطية
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- إنشاء نسخة احتياطية جديدة -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-plus-circle"></i> إنشاء نسخة احتياطية جديدة</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="backup_type" class="form-label">نوع النسخة الاحتياطية</label>
                                <select class="form-select" id="backup_type" name="backup_type" required>
                                    <option value="">اختر النوع</option>
                                    <option value="users">مستخدمي الهوتسبوت فقط</option>
                                    <option value="profiles">الملفات الشخصية فقط</option>
                                    <option value="full">نسخة احتياطية شاملة</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> إنشاء النسخة الاحتياطية
                            </button>
                        </form>
                    </div>
                </div>

                <!-- النسخ الاحتياطي التلقائي -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-clock"></i> النسخ الاحتياطي التلقائي</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($current_schedule): ?>
                            <div class="alert alert-info">
                                <strong>الجدولة الحالية:</strong><br>
                                النوع: <?php echo htmlspecialchars($current_schedule['type'] === 'daily' ? 'يومي' : 'أسبوعي'); ?><br>
                                الوقت: <?php echo htmlspecialchars($current_schedule['time']); ?><br>
                                آخر تشغيل: <?php echo $current_schedule['last_run'] ? htmlspecialchars($current_schedule['last_run']) : 'لم يتم التشغيل بعد'; ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="row">
                                <div class="col-md-6">
                                    <label for="schedule_type" class="form-label">نوع الجدولة</label>
                                    <select class="form-select" id="schedule_type" name="schedule_type" required>
                                        <option value="">اختر النوع</option>
                                        <option value="daily" <?php echo ($current_schedule && $current_schedule['type'] === 'daily') ? 'selected' : ''; ?>>يومي</option>
                                        <option value="weekly" <?php echo ($current_schedule && $current_schedule['type'] === 'weekly') ? 'selected' : ''; ?>>أسبوعي</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="schedule_time" class="form-label">الوقت</label>
                                    <input type="time" class="form-control" id="schedule_time" name="schedule_time" value="<?php echo htmlspecialchars($current_schedule['time'] ?? ''); ?>" required>
                                </div>
                            </div>
                            <div class="mt-3">
                                <button type="submit" name="schedule_backup" class="btn btn-success">
                                    <i class="fas fa-calendar-check"></i> جدولة النسخ الاحتياطي
                                </button>
                                <?php if ($current_schedule): ?>
                                    <button type="button" class="btn btn-warning" onclick="runScheduledBackup()">
                                        <i class="fas fa-play"></i> تشغيل الآن
                                    </button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- النسخ الاحتياطية المتاحة -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-history"></i> النسخ الاحتياطية المتاحة</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($backups)): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>اسم الملف</th>
                                            <th>الحجم</th>
                                            <th>تاريخ الإنشاء</th>
                                            <th>الإجراءات</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($backups as $backup): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($backup['filename']); ?></td>
                                                <td><?php echo number_format($backup['size'] / 1024, 1) . ' KB'; ?></td>
                                                <td><?php echo htmlspecialchars($backup['date']); ?></td>
                                                <td>
                                                    <a href="<?php echo htmlspecialchars($backup['download_link']); ?>" class="btn btn-sm btn-outline-primary" download>
                                                        <i class="fas fa-download"></i> تحميل
                                                    </a>
                                                    <button type="button" class="btn btn-sm btn-outline-info" onclick="viewBackup('<?php echo htmlspecialchars($backup['download_link']); ?>')">
                                                        <i class="fas fa-eye"></i> عرض
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info" role="alert">
                                لا توجد نسخ احتياطية متاحة حالياً.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-info-circle"></i> معلومات</h5>
                    </div>
                    <div class="card-body">
                        <h6>أنواع النسخ الاحتياطية:</h6>
                        <ul class="list-unstyled">
                            <li><strong>مستخدمي الهوتسبوت:</strong> يحفظ جميع المستخدمين وكلمات مرورهم</li>
                            <li><strong>الملفات الشخصية:</strong> يحفظ إعدادات الملفات الشخصية</li>
                            <li><strong>شامل:</strong> يحفظ كل شيء مع معلومات إضافية</li>
                        </ul>

                        <div class="alert alert-warning mt-3">
                            <small>
                                <i class="fas fa-exclamation-triangle"></i>
                                يُنصح بأخذ نسخة احتياطية دورية للحفاظ على البيانات.
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal لعرض النسخة الاحتياطية -->
    <div class="modal fade" id="backupModal" tabindex="-1" aria-labelledby="backupModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="backupModalLabel">عرض النسخة الاحتياطية</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <pre id="backupContent" style="max-height: 400px; overflow-y: auto;"></pre>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function viewBackup(fileUrl) {
            fetch(fileUrl)
                .then(response => response.json())
                .then(data => {
                    document.getElementById('backupContent').textContent = JSON.stringify(data, null, 2);
                    new bootstrap.Modal(document.getElementById('backupModal')).show();
                })
                .catch(error => {
                    alert('خطأ في تحميل النسخة الاحتياطية: ' + error.message);
                });
        }

        function runScheduledBackup() {
            if (confirm('هل تريد تشغيل النسخ الاحتياطي المجدول الآن؟')) {
                // إظهار مؤشر التحميل
                const button = event.target;
                const originalText = button.innerHTML;
                button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري التشغيل...';
                button.disabled = true;

                fetch('backup_cron.php?action=run')
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('تم تشغيل النسخ الاحتياطي بنجاح');
                            location.reload();
                        } else {
                            alert('خطأ في تشغيل النسخ الاحتياطي: ' + data.message);
                            button.innerHTML = originalText;
                            button.disabled = false;
                        }
                    })
                    .catch(error => {
                        alert('خطأ في الاتصال: ' + error.message);
                        button.innerHTML = originalText;
                        button.disabled = false;
                    });
            }
        }
    </script>
</body>
</html>