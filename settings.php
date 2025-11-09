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

// معالجة حفظ الإعدادات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $settings_updated = false;

    // تحديث إعدادات MikroTik
    if (isset($_POST['mikrotik_host'])) {
        $new_config = "<?php\n";
        $new_config .= "// ملف التكوين للاتصال بـ MikroTik RouterOS API\n";
        $new_config .= "// هذا الملف يحتوي على إعدادات الاتصال بالسيرفر\n\n";
        $new_config .= "// بيانات الاتصال\n";
        $new_config .= "\$mk_host = \"" . addslashes($_POST['mikrotik_host']) . "\";\n";
        $new_config .= "\$mk_user = \"" . addslashes($_POST['mikrotik_user']) . "\";\n";
        $new_config .= "\$mk_pass = \"" . addslashes($_POST['mikrotik_pass']) . "\";\n";
        $new_config .= "\$mk_port = " . (int)$_POST['mikrotik_port'] . ";\n\n";
        $new_config .= "// إعدادات أخرى\n";
        $new_config .= "define('ADMIN_USERNAME', '" . addslashes($_POST['admin_username']) . "');\n";
        $new_config .= "define('ADMIN_PASSWORD', '" . addslashes($_POST['admin_password']) . "');\n\n";
        $new_config .= "// تضمين مكتبة RouterOS إذا كانت مطلوبة\n";
        $new_config .= "require_once 'vendor/autoload.php';\n";
        $new_config .= "?>";

        if (file_put_contents('config.php', $new_config)) {
            $message .= 'تم تحديث إعدادات MikroTik بنجاح. ';
            $settings_updated = true;
        } else {
            $message .= 'فشل في تحديث إعدادات MikroTik. ';
            $message_type = 'danger';
        }
    }

    // تحديث إعدادات النظام
    if (isset($_POST['system_name'])) {
        $system_settings = [
            'system_name' => $_POST['system_name'],
            'company_name' => $_POST['company_name'],
            'admin_email' => $_POST['admin_email'],
            'timezone' => $_POST['timezone'],
            'language' => $_POST['language'],
            'maintenance_mode' => isset($_POST['maintenance_mode']),
            'debug_mode' => isset($_POST['debug_mode']),
            'session_timeout' => (int)$_POST['session_timeout'],
            'max_login_attempts' => (int)$_POST['max_login_attempts']
        ];

        if (file_put_contents('system_settings.json', json_encode($system_settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
            $message .= 'تم تحديث إعدادات النظام بنجاح. ';
            $settings_updated = true;
        } else {
            $message .= 'فشل في تحديث إعدادات النظام. ';
            $message_type = 'danger';
        }
    }

    // تحديث إعدادات الوصول عن بعد
    if (isset($_POST['remote_access_enabled'])) {
        $remote_config = "<?php\n";
        $remote_config .= "// إعدادات الاتصال عن بعد\n";
        $remote_config .= "define('ENABLE_REMOTE_ACCESS', " . ($_POST['remote_access_enabled'] === 'true' ? 'true' : 'false') . ");\n";
        $remote_config .= "define('REMOTE_ACCESS_METHOD', '" . addslashes($_POST['remote_access_method']) . "');\n";
        $remote_config .= "define('DDNS_PROVIDER', '" . addslashes($_POST['ddns_provider']) . "');\n";
        $remote_config .= "define('DDNS_USERNAME', '" . addslashes($_POST['ddns_username']) . "');\n";
        $remote_config .= "define('DDNS_PASSWORD', '" . addslashes($_POST['ddns_password']) . "');\n";
        $remote_config .= "define('WIREGUARD_ENABLED', " . (isset($_POST['wireguard_enabled']) ? 'true' : 'false') . ");\n";
        $remote_config .= "define('WIREGUARD_INTERFACE', '" . addslashes(defined('WIREGUARD_INTERFACE') ? WIREGUARD_INTERFACE : 'wg0') . "');\n";
        $remote_config .= "define('WIREGUARD_PORT', " . (int)(defined('WIREGUARD_PORT') ? WIREGUARD_PORT : 51820) . ");\n";
        $remote_config .= "?>";

        // إضافة الإعدادات الجديدة إلى config.php
        $current_config = file_get_contents('config.php');
        // إزالة الإعدادات القديمة إذا وجدت
        $current_config = preg_replace('/\/\/ إعدادات الاتصال عن بعد.*?\?>$/s', '', $current_config);
        $current_config = rtrim($current_config, "\n") . "\n\n" . $remote_config;

        if (file_put_contents('config.php', $current_config)) {
            $message .= 'تم تحديث إعدادات الوصول عن بعد بنجاح. ';
            $settings_updated = true;
        } else {
            $message .= 'فشل في تحديث إعدادات الوصول عن بعد. ';
            $message_type = 'danger';
        }
    }

    if ($settings_updated && empty($message_type)) {
        $message_type = 'success';
    }
}

// قراءة الإعدادات الحالية
$current_config = file_get_contents('config.php');
preg_match('/\$mk_host = "([^"]*)"/', $current_config, $host_match);
preg_match('/\$mk_user = "([^"]*)"/', $current_config, $user_match);
preg_match('/\$mk_pass = "([^"]*)"/', $current_config, $pass_match);
preg_match('/\$mk_port = (\d+)/', $current_config, $port_match);
preg_match("/define\('ADMIN_USERNAME', '([^']*)'\)/", $current_config, $admin_user_match);
preg_match("/define\('ADMIN_PASSWORD', '([^']*)'\)/", $current_config, $admin_pass_match);

$system_settings = [];
if (file_exists('system_settings.json')) {
    $system_settings = json_decode(file_get_contents('system_settings.json'), true);
}

// قيم افتراضية للإعدادات
$default_system_settings = [
    'system_name' => 'MikroTik Control Panel',
    'company_name' => 'شركة الاتصالات',
    'admin_email' => 'admin@example.com',
    'timezone' => 'Asia/Riyadh',
    'language' => 'ar',
    'maintenance_mode' => false,
    'debug_mode' => false,
    'session_timeout' => 3600,
    'max_login_attempts' => 5
];

$settings = array_merge($default_system_settings, $system_settings);

// اختبار الاتصال بـ MikroTik
$connection_status = 'غير متصل';
$connection_class = 'danger';

if (!empty($host_match[1])) {
    try {
        $client = new Client([
            'host' => $host_match[1],
            'user' => $user_match[1],
            'pass' => $pass_match[1],
            'port' => (int)$port_match[1]
        ]);

        $query = (new Query('/system/identity/print'));
        $response = $client->query($query)->read();

        if (!empty($response)) {
            $connection_status = 'متصل - ' . htmlspecialchars($response[0]['name']);
            $connection_class = 'success';
        }
    } catch (Exception $e) {
        $connection_status = 'خطأ في الاتصال: ' . $e->getMessage();
        $connection_class = 'warning';
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الإعدادات - MikroTik</title>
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
                    <a class="nav-link" href="card_designer.php">تصميم البطاقات</a>
                    <a class="nav-link" href="backup.php">النسخ الاحتياطية</a>
                    <a class="nav-link" href="restore.php">الاستعادة</a>
                    <a class="nav-link" href="diagnostics.php">التشخيص</a>
                    <a class="nav-link" href="monitoring.php">المراقبة</a>
                    <a class="nav-link active" href="settings.php">الإعدادات</a>
                    <a class="nav-link" href="remote_access_guide.php">دليل الوصول عن بعد</a>
                    <a class="nav-link" href="wireguard_setup.php">إعداد WireGuard</a>
                    <a class="nav-link" href="logout.php">تسجيل الخروج</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mt-5 pt-4">
        <div class="row">
            <div class="col-md-12">
                <h1 class="mb-4"><i class="fas fa-cogs"></i> الإعدادات</h1>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>" role="alert">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <!-- حالة الاتصال -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-plug"></i> حالة الاتصال بـ MikroTik</h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-<?php echo $connection_class; ?>" role="alert">
                            <strong>الحالة:</strong> <?php echo $connection_status; ?>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <!-- إعدادات MikroTik -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5><i class="fas fa-server"></i> إعدادات MikroTik</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <div class="mb-3">
                                        <label for="mikrotik_host" class="form-label">عنوان السيرفر (IP)</label>
                                        <input type="text" class="form-control" id="mikrotik_host" name="mikrotik_host" value="<?php echo htmlspecialchars($host_match[1] ?? ''); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="mikrotik_user" class="form-label">اسم المستخدم</label>
                                        <input type="text" class="form-control" id="mikrotik_user" name="mikrotik_user" value="<?php echo htmlspecialchars($user_match[1] ?? ''); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="mikrotik_pass" class="form-label">كلمة المرور</label>
                                        <input type="password" class="form-control" id="mikrotik_pass" name="mikrotik_pass" value="<?php echo htmlspecialchars($pass_match[1] ?? ''); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="mikrotik_port" class="form-label">المنفذ</label>
                                        <input type="number" class="form-control" id="mikrotik_port" name="mikrotik_port" value="<?php echo htmlspecialchars($port_match[1] ?? '8728'); ?>" required>
                                    </div>
                                    <hr>
                                    <h6>إعدادات الإدارة</h6>
                                    <div class="mb-3">
                                        <label for="admin_username" class="form-label">اسم مستخدم الإدارة</label>
                                        <input type="text" class="form-control" id="admin_username" name="admin_username" value="<?php echo htmlspecialchars($admin_user_match[1] ?? 'admin'); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="admin_password" class="form-label">كلمة مرور الإدارة</label>
                                        <input type="password" class="form-control" id="admin_password" name="admin_password" value="<?php echo htmlspecialchars($admin_pass_match[1] ?? 'password'); ?>" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save"></i> حفظ إعدادات MikroTik
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <!-- إعدادات النظام -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5><i class="fas fa-sliders-h"></i> إعدادات النظام</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <div class="mb-3">
                                        <label for="system_name" class="form-label">اسم النظام</label>
                                        <input type="text" class="form-control" id="system_name" name="system_name" value="<?php echo htmlspecialchars($settings['system_name']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="company_name" class="form-label">اسم الشركة</label>
                                        <input type="text" class="form-control" id="company_name" name="company_name" value="<?php echo htmlspecialchars($settings['company_name']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="admin_email" class="form-label">البريد الإلكتروني للإدارة</label>
                                        <input type="email" class="form-control" id="admin_email" name="admin_email" value="<?php echo htmlspecialchars($settings['admin_email']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="timezone" class="form-label">المنطقة الزمنية</label>
                                        <select class="form-select" id="timezone" name="timezone" required>
                                            <option value="Asia/Riyadh" <?php echo ($settings['timezone'] === 'Asia/Riyadh') ? 'selected' : ''; ?>>آسيا/الرياض</option>
                                            <option value="Asia/Dubai" <?php echo ($settings['timezone'] === 'Asia/Dubai') ? 'selected' : ''; ?>>آسيا/دبي</option>
                                            <option value="Asia/Kuwait" <?php echo ($settings['timezone'] === 'Asia/Kuwait') ? 'selected' : ''; ?>>آسيا/الكويت</option>
                                            <option value="Europe/London" <?php echo ($settings['timezone'] === 'Europe/London') ? 'selected' : ''; ?>>أوروبا/لندن</option>
                                            <option value="America/New_York" <?php echo ($settings['timezone'] === 'America/New_York') ? 'selected' : ''; ?>>أمريكا/نيويورك</option>
                                        </select>
                                    </div>
                                    <hr>
                                    <h6>إعدادات الوصول عن بعد</h6>
                                    <div class="mb-3">
                                        <label for="remote_access_enabled" class="form-label">تفعيل الوصول عن بعد</label>
                                        <select class="form-select" id="remote_access_enabled" name="remote_access_enabled" required>
                                            <option value="true" <?php echo (defined('ENABLE_REMOTE_ACCESS') && ENABLE_REMOTE_ACCESS) ? 'selected' : ''; ?>>مفعل</option>
                                            <option value="false" <?php echo (!defined('ENABLE_REMOTE_ACCESS') || !ENABLE_REMOTE_ACCESS) ? 'selected' : ''; ?>>معطل</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="remote_access_method" class="form-label">طريقة الوصول عن بعد</label>
                                        <select class="form-select" id="remote_access_method" name="remote_access_method" required>
                                            <option value="ddns" <?php echo (defined('REMOTE_ACCESS_METHOD') && REMOTE_ACCESS_METHOD === 'ddns') ? 'selected' : ''; ?>>DDNS</option>
                                            <option value="static_ip" <?php echo (defined('REMOTE_ACCESS_METHOD') && REMOTE_ACCESS_METHOD === 'static_ip') ? 'selected' : ''; ?>>عنوان IP ثابت</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="ddns_provider" class="form-label">مزود DDNS</label>
                                        <select class="form-select" id="ddns_provider" name="ddns_provider">
                                            <option value="noip" <?php echo (defined('DDNS_PROVIDER') && DDNS_PROVIDER === 'noip') ? 'selected' : ''; ?>>No-IP</option>
                                            <option value="dyndns" <?php echo (defined('DDNS_PROVIDER') && DDNS_PROVIDER === 'dyndns') ? 'selected' : ''; ?>>DynDNS</option>
                                            <option value="duckdns" <?php echo (defined('DDNS_PROVIDER') && DDNS_PROVIDER === 'duckdns') ? 'selected' : ''; ?>>DuckDNS</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="ddns_username" class="form-label">اسم مستخدم DDNS</label>
                                        <input type="text" class="form-control" id="ddns_username" name="ddns_username" value="<?php echo htmlspecialchars(defined('DDNS_USERNAME') ? DDNS_USERNAME : ''); ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label for="ddns_password" class="form-label">كلمة مرور DDNS</label>
                                        <input type="password" class="form-control" id="ddns_password" name="ddns_password" value="<?php echo htmlspecialchars(defined('DDNS_PASSWORD') ? DDNS_PASSWORD : ''); ?>">
                                    </div>
                                    <div class="mb-3 form-check">
                                        <input type="checkbox" class="form-check-input" id="wireguard_enabled" name="wireguard_enabled" <?php echo (defined('WIREGUARD_ENABLED') && WIREGUARD_ENABLED) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="wireguard_enabled">تفعيل WireGuard للوصول عن بعد</label>
                                    </div>
                                    <div class="mb-3">
                                        <label for="language" class="form-label">اللغة</label>
                                        <select class="form-select" id="language" name="language" required>
                                            <option value="ar" <?php echo ($settings['language'] === 'ar') ? 'selected' : ''; ?>>العربية</option>
                                            <option value="en" <?php echo ($settings['language'] === 'en') ? 'selected' : ''; ?>>الإنجليزية</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="session_timeout" class="form-label">مهلة الجلسة (بالدقائق)</label>
                                        <input type="number" class="form-control" id="session_timeout" name="session_timeout" value="<?php echo htmlspecialchars($settings['session_timeout'] / 60); ?>" min="5" max="480" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="max_login_attempts" class="form-label">الحد الأقصى لمحاولات تسجيل الدخول</label>
                                        <input type="number" class="form-control" id="max_login_attempts" name="max_login_attempts" value="<?php echo htmlspecialchars($settings['max_login_attempts']); ?>" min="3" max="10" required>
                                    </div>
                                    <div class="mb-3 form-check">
                                        <input type="checkbox" class="form-check-input" id="maintenance_mode" name="maintenance_mode" <?php echo $settings['maintenance_mode'] ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="maintenance_mode">وضع الصيانة</label>
                                    </div>
                                    <div class="mb-3 form-check">
                                        <input type="checkbox" class="form-check-input" id="debug_mode" name="debug_mode" <?php echo $settings['debug_mode'] ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="debug_mode">وضع التصحيح</label>
                                    </div>
                                    <button type="submit" class="btn btn-success">
                                        <i class="fas fa-save"></i> حفظ إعدادات النظام
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- إحصائيات النظام -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-bar"></i> إحصائيات النظام</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h4><?php echo number_format(disk_free_space('/') / 1024 / 1024 / 1024, 1); ?> GB</h4>
                                    <small class="text-muted">مساحة فارغة</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h4><?php echo ini_get('memory_limit'); ?></h4>
                                    <small class="text-muted">حد الذاكرة</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h4><?php echo phpversion(); ?></h4>
                                    <small class="text-muted">إصدار PHP</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h4><?php echo date('H:i:s'); ?></h4>
                                    <small class="text-muted">الوقت الحالي</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>