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
$available_backups = [];

// الحصول على قائمة النسخ الاحتياطية المتاحة
$backup_dir = __DIR__ . '/backups/';
if (is_dir($backup_dir)) {
    $files = scandir($backup_dir);
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..' && pathinfo($file, PATHINFO_EXTENSION) === 'json') {
            $filepath = $backup_dir . $file;
            $backup_data = json_decode(file_get_contents($filepath), true);
            $available_backups[] = [
                'filename' => $file,
                'filepath' => $filepath,
                'size' => filesize($filepath),
                'date' => date('Y-m-d H:i:s', filemtime($filepath)),
                'backup_date' => $backup_data['backup_date'] ?? 'غير محدد',
                'type' => isset($backup_data['scheduled_backup']) ? 'مجدول' : 'يدوي',
                'data' => $backup_data
            ];
        }
    }
    // ترتيب حسب التاريخ (الأحدث أولاً)
    usort($available_backups, function($a, $b) {
        return strtotime($b['date']) - strtotime($a['date']);
    });
}

// معالجة طلب الاستعادة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['restore_backup'])) {
    $backup_file = $_POST['backup_file'];
    $restore_type = $_POST['restore_type'];

    $filepath = $backup_dir . $backup_file;
    if (!file_exists($filepath)) {
        $message = 'ملف النسخة الاحتياطية غير موجود';
        $message_type = 'danger';
    } else {
        $backup_data = json_decode(file_get_contents($filepath), true);

        if (!$backup_data) {
            $message = 'خطأ في قراءة ملف النسخة الاحتياطية';
            $message_type = 'danger';
        } else {
            try {
                $client = new Client([
                    'host' => $mk_host,
                    'user' => $mk_user,
                    'pass' => $mk_pass,
                    'port' => $mk_port
                ]);

                $restored_items = 0;

                switch ($restore_type) {
                    case 'users':
                        if (isset($backup_data['users']) && is_array($backup_data['users'])) {
                            foreach ($backup_data['users'] as $user) {
                                try {
                                    $query = (new Query('/ip/hotspot/user/add'))
                                        ->equal('name', $user['name'])
                                        ->equal('password', $user['password'] ?? '')
                                        ->equal('profile', $user['profile'] ?? 'default');
                                    $client->query($query)->read();
                                    $restored_items++;
                                } catch (Exception $e) {
                                    // تجاهل الأخطاء الفردية
                                }
                            }
                        }
                        break;

                    case 'profiles':
                        if (isset($backup_data['profiles']) && is_array($backup_data['profiles'])) {
                            foreach ($backup_data['profiles'] as $profile) {
                                try {
                                    $query = (new Query('/ip/hotspot/user/profile/add'))
                                        ->equal('name', $profile['name'])
                                        ->equal('rate-limit', $profile['rate-limit'] ?? '');
                                    $client->query($query)->read();
                                    $restored_items++;
                                } catch (Exception $e) {
                                    // تجاهل الأخطاء الفردية
                                }
                            }
                        }
                        break;

                    case 'full':
                        // استعادة الملفات الشخصية أولاً
                        if (isset($backup_data['profiles']) && is_array($backup_data['profiles'])) {
                            foreach ($backup_data['profiles'] as $profile) {
                                try {
                                    $query = (new Query('/ip/hotspot/user/profile/add'))
                                        ->equal('name', $profile['name'])
                                        ->equal('rate-limit', $profile['rate-limit'] ?? '');
                                    $client->query($query)->read();
                                    $restored_items++;
                                } catch (Exception $e) {
                                    // تجاهل الأخطاء الفردية
                                }
                            }
                        }

                        // ثم استعادة المستخدمين
                        if (isset($backup_data['users']) && is_array($backup_data['users'])) {
                            foreach ($backup_data['users'] as $user) {
                                try {
                                    $query = (new Query('/ip/hotspot/user/add'))
                                        ->equal('name', $user['name'])
                                        ->equal('password', $user['password'] ?? '')
                                        ->equal('profile', $user['profile'] ?? 'default');
                                    $client->query($query)->read();
                                    $restored_items++;
                                } catch (Exception $e) {
                                    // تجاهل الأخطاء الفردية
                                }
                            }
                        }
                        break;
                }

                $message = 'تم استعادة ' . $restored_items . ' عنصر بنجاح من النسخة الاحتياطية';
                $message_type = 'success';

            } catch (Exception $e) {
                $message = 'خطأ في الاستعادة: ' . $e->getMessage();
                $message_type = 'danger';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>استعادة الإعدادات - MikroTik</title>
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
                    <a class="nav-link" href="backup.php">النسخ الاحتياطية</a>
                    <a class="nav-link active" href="restore.php">الاستعادة</a>
                    <a class="nav-link" href="logout.php">تسجيل الخروج</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mt-5 pt-4">
        <h1 class="mb-4"><i class="fas fa-undo"></i> استعادة الإعدادات من النسخ الاحتياطية</h1>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>" role="alert">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-8">
                <?php if (!empty($available_backups)): ?>
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-list"></i> النسخ الاحتياطية المتاحة</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>اسم الملف</th>
                                            <th>نوع النسخة</th>
                                            <th>تاريخ الإنشاء</th>
                                            <th>الحجم</th>
                                            <th>الإجراءات</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($available_backups as $backup): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($backup['filename']); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $backup['type'] === 'مجدول' ? 'info' : 'primary'; ?>">
                                                        <?php echo htmlspecialchars($backup['type']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo htmlspecialchars($backup['backup_date']); ?></td>
                                                <td><?php echo number_format($backup['size'] / 1024, 1) . ' KB'; ?></td>
                                                <td>
                                                    <button type="button" class="btn btn-sm btn-outline-success" onclick="restoreBackup('<?php echo htmlspecialchars($backup['filename']); ?>')">
                                                        <i class="fas fa-undo"></i> استعادة
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-outline-info" onclick="viewBackupContent('<?php echo htmlspecialchars($backup['filename']); ?>')">
                                                        <i class="fas fa-eye"></i> عرض
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info" role="alert">
                        لا توجد نسخ احتياطية متاحة للاستعادة.
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-info-circle"></i> معلومات مهمة</h5>
                    </div>
                    <div class="card-body">
                        <h6>تحذيرات الاستعادة:</h6>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-exclamation-triangle text-warning"></i> قد يتم الكتابة فوق الإعدادات الحالية</li>
                            <li><i class="fas fa-exclamation-triangle text-warning"></i> تأكد من النسخة الاحتياطية قبل الاستعادة</li>
                            <li><i class="fas fa-exclamation-triangle text-warning"></i> قد يستغرق الأمر بعض الوقت حسب حجم البيانات</li>
                        </ul>

                        <div class="alert alert-danger mt-3">
                            <small>
                                <i class="fas fa-exclamation-triangle"></i>
                                <strong>تحذير:</strong> الاستعادة قد تؤثر على الاتصالات النشطة. يُفضل إجراؤها في أوقات الذروة المنخفضة.
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal للاستعادة -->
    <div class="modal fade" id="restoreModal" tabindex="-1" aria-labelledby="restoreModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="restoreModalLabel">استعادة النسخة الاحتياطية</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="restoreForm" method="POST" action="">
                        <input type="hidden" id="backup_file" name="backup_file">
                        <div class="mb-3">
                            <label for="restore_type" class="form-label">نوع الاستعادة</label>
                            <select class="form-select" id="restore_type" name="restore_type" required>
                                <option value="">اختر النوع</option>
                                <option value="users">استعادة المستخدمين فقط</option>
                                <option value="profiles">استعادة الملفات الشخصية فقط</option>
                                <option value="full">استعادة شاملة</option>
                            </select>
                        </div>
                        <div class="alert alert-warning">
                            <strong>تحذير:</strong> هذا الإجراء قد يؤثر على الإعدادات الحالية. هل تريد المتابعة؟
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" form="restoreForm" name="restore_backup" class="btn btn-danger">
                        <i class="fas fa-undo"></i> استعادة
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal لعرض محتوى النسخة الاحتياطية -->
    <div class="modal fade" id="viewModal" tabindex="-1" aria-labelledby="viewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewModalLabel">عرض النسخة الاحتياطية</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <pre id="backupViewContent" style="max-height: 400px; overflow-y: auto;"></pre>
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
        function restoreBackup(filename) {
            document.getElementById('backup_file').value = filename;
            new bootstrap.Modal(document.getElementById('restoreModal')).show();
        }

        function viewBackupContent(filename) {
            const modal = new bootstrap.Modal(document.getElementById('viewModal'));
            const contentDiv = document.getElementById('backupViewContent');
            contentDiv.innerHTML = '<div class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">جاري التحميل...</span></div><p class="mt-2">جاري تحميل محتوى النسخة الاحتياطية...</p></div>';
            modal.show();

            fetch('backups/' + filename)
                .then(response => response.json())
                .then(data => {
                    contentDiv.innerHTML = '<pre>' + JSON.stringify(data, null, 2) + '</pre>';
                })
                .catch(error => {
                    contentDiv.innerHTML = '<div class="alert alert-danger">خطأ في تحميل النسخة الاحتياطية: ' + error.message + '</div>';
                });
        }
    </script>
</body>
</html>