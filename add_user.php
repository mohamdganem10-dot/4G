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

// الحصول على قائمة الملفات الشخصية المتاحة
$profiles = [];
try {
    $client = new Client([
        'host' => $mk_host,
        'user' => $mk_user,
        'pass' => $mk_pass,
        'port' => $mk_port
    ]);

    // الحصول على قائمة الملفات الشخصية
    $query = (new Query('/ip/hotspot/user/profile/print'));
    $response = $client->query($query)->read();
    $profiles = $response;
} catch (Exception $e) {
    // في حالة عدم القدرة على الاتصال، استخدم ملفات شخصية افتراضية
    $profiles = [
        ['name' => 'default'],
        ['name' => '1hour'],
        ['name' => '1day'],
        ['name' => '1week'],
        ['name' => '1month']
    ];
}

// معالجة إضافة المستخدم
$message = '';
$message_type = '';

// معالجة AJAX request لإضافة المستخدم
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');

    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $profile = trim($_POST['profile'] ?? 'default');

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

        // إضافة مستخدم جديد
        $query = (new Query('/ip/hotspot/user/add'))
            ->equal('name', $username)
            ->equal('password', $password)
            ->equal('profile', $profile);

        $client->query($query)->read();

        echo json_encode(['success' => true, 'message' => 'تم إضافة المستخدم بنجاح']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'خطأ في إضافة المستخدم: ' . $e->getMessage()]);
    }
    exit;
}

// معالجة POST request العادي (للتوافق مع الروابط المباشرة)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $profile = trim($_POST['profile'] ?? 'default');

    if (empty($username) || empty($password)) {
        $message = 'يرجى ملء جميع الحقول المطلوبة';
        $message_type = 'danger';
    } else {
        try {
            $client = new Client([
                'host' => $mk_host,
                'user' => $mk_user,
                'pass' => $mk_pass,
                'port' => $mk_port
            ]);

            // إضافة مستخدم جديد
            $query = (new Query('/ip/hotspot/user/add'))
                ->equal('name', $username)
                ->equal('password', $password)
                ->equal('profile', $profile);

            $client->query($query)->read();

            $message = 'تم إضافة المستخدم بنجاح';
            $message_type = 'success';
        } catch (Exception $e) {
            $message = 'خطأ في إضافة المستخدم: ' . $e->getMessage();
            $message_type = 'danger';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إضافة مستخدم جديد - MikroTik</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">MikroTik Control Panel</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <div class="navbar-nav ms-auto">
                    <a class="nav-link" href="dashboard.php">الرئيسية</a>
                    <a class="nav-link active" href="users.php">إدارة المستخدمين</a>
                    <a class="nav-link" href="logout.php">تسجيل الخروج</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>إضافة مستخدم جديد</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                            <div class="alert alert-<?php echo $message_type; ?>" role="alert">
                                <?php echo htmlspecialchars($message); ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="username" class="form-label">اسم المستخدم *</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">كلمة المرور *</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <div class="mb-3">
                                <label for="profile" class="form-label">الملف الشخصي</label>
                                <select class="form-select" id="profile" name="profile" required>
                                    <option value="">اختر الملف الشخصي</option>
                                    <?php foreach ($profiles as $prof): ?>
                                        <option value="<?php echo htmlspecialchars($prof['name']); ?>" <?php echo ($prof['name'] === 'default') ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($prof['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="d-flex justify-content-between">
                                <a href="users.php" class="btn btn-secondary">العودة</a>
                                <button type="submit" class="btn btn-primary">إضافة المستخدم</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>