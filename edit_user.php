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

// الحصول على بيانات المستخدم المراد تعديله
$user_id = $_GET['id'] ?? '';
$user_data = [];
$profiles = [];
$message = '';
$message_type = '';

if (empty($user_id)) {
    header('Location: users.php');
    exit;
}

try {
    $client = new Client([
        'host' => $mk_host,
        'user' => $mk_user,
        'pass' => $mk_pass,
        'port' => $mk_port
    ]);

    // الحصول على بيانات المستخدم
    $query = (new Query('/ip/hotspot/user/print'))
        ->where('.id', $user_id);
    $response = $client->query($query)->read();

    if (!empty($response)) {
        $user_data = $response[0];
    } else {
        $message = 'المستخدم غير موجود';
        $message_type = 'danger';
    }

    // الحصول على قائمة الملفات الشخصية
    $query = (new Query('/ip/hotspot/user/profile/print'));
    $response = $client->query($query)->read();
    $profiles = $response;
} catch (Exception $e) {
    $message = 'خطأ في الاتصال بـ MikroTik: ' . $e->getMessage();
    $message_type = 'danger';
}

// معالجة AJAX request لتحديث المستخدم
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');

    $user_id = trim($_POST['user_id'] ?? $_POST['id'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $profile = trim($_POST['profile'] ?? '');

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

        $query = (new Query('/ip/hotspot/user/set'))
            ->equal('.id', $user_id)
            ->equal('name', $username);

        if (!empty($password)) {
            $query->equal('password', $password);
        }

        if (!empty($profile)) {
            $query->equal('profile', $profile);
        }

        $client->query($query)->read();

        echo json_encode(['success' => true, 'message' => 'تم تحديث المستخدم بنجاح']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'خطأ في تحديث المستخدم: ' . $e->getMessage()]);
    }
    exit;
}

// معالجة POST request العادي (للتوافق مع الروابط المباشرة)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($user_data)) {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $profile = trim($_POST['profile'] ?? '');

    if (empty($username)) {
        $message = 'اسم المستخدم مطلوب';
        $message_type = 'danger';
    } else {
        try {
            $query = (new Query('/ip/hotspot/user/set'))
                ->equal('.id', $user_id)
                ->equal('name', $username);

            if (!empty($password)) {
                $query->equal('password', $password);
            }

            if (!empty($profile)) {
                $query->equal('profile', $profile);
            }

            $client->query($query)->read();

            $message = 'تم تحديث المستخدم بنجاح';
            $message_type = 'success';

            // إعادة تحميل بيانات المستخدم
            $query = (new Query('/ip/hotspot/user/print'))
                ->where('.id', $user_id);
            $response = $client->query($query)->read();
            if (!empty($response)) {
                $user_data = $response[0];
            }
        } catch (Exception $e) {
            $message = 'خطأ في تحديث المستخدم: ' . $e->getMessage();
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
    <title>تعديل مستخدم - MikroTik</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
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
                        <h5>تعديل المستخدم</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                            <div class="alert alert-<?php echo $message_type; ?>" role="alert">
                                <?php echo htmlspecialchars($message); ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($user_data)): ?>
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label for="username" class="form-label">اسم المستخدم *</label>
                                    <input type="text" class="form-control" id="username" name="username" value="<?php echo htmlspecialchars($user_data['name'] ?? ''); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="password" class="form-label">كلمة المرور (اتركها فارغة إذا لم تريد تغييرها)</label>
                                    <input type="password" class="form-control" id="password" name="password" placeholder="اتركها فارغة للاحتفاظ بالكلمة الحالية">
                                </div>
                                <div class="mb-3">
                                    <label for="profile" class="form-label">الملف الشخصي</label>
                                    <select class="form-select" id="profile" name="profile">
                                        <option value="">اختر الملف الشخصي</option>
                                        <?php foreach ($profiles as $prof): ?>
                                            <option value="<?php echo htmlspecialchars($prof['name']); ?>" <?php echo (isset($user_data['profile']) && $user_data['profile'] === $prof['name']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($prof['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <a href="users.php" class="btn btn-secondary">العودة</a>
                                    <button type="submit" class="btn btn-primary">تحديث المستخدم</button>
                                </div>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-danger" role="alert">
                                المستخدم غير موجود أو حدث خطأ في الاتصال.
                            </div>
                            <a href="users.php" class="btn btn-secondary">العودة إلى قائمة المستخدمين</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>