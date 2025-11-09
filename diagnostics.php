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
$diagnostics = [];

try {
    $client = new Client([
        'host' => $mk_host,
        'user' => $mk_user,
        'pass' => $mk_pass,
        'port' => $mk_port
    ]);

    // فحص الاتصال
    $diagnostics['connection'] = [
        'status' => 'success',
        'message' => 'الاتصال بـ MikroTik ناجح'
    ];

    // فحص معلومات النظام
    $query = (new Query('/system/resource/print'));
    $system_info = $client->query($query)->read();
    $system_info = $system_info[0] ?? [];

    $diagnostics['system'] = [
        'cpu_load' => $system_info['cpu-load'] ?? 0,
        'free_memory' => $system_info['free-memory'] ?? 0,
        'total_memory' => $system_info['total-memory'] ?? 0,
        'uptime' => $system_info['uptime'] ?? 'غير محدد'
    ];

    // فحص الواجهات
    $query = (new Query('/interface/print'));
    $interfaces = $client->query($query)->read();
    $diagnostics['interfaces'] = [
        'total' => count($interfaces),
        'active' => count(array_filter($interfaces, function($i) { return ($i['running'] ?? 'false') === 'true'; })),
        'disabled' => count(array_filter($interfaces, function($i) { return ($i['disabled'] ?? 'false') === 'true'; }))
    ];

    // فحص DHCP
    $query = (new Query('/ip/dhcp-server/print'));
    $dhcp_servers = $client->query($query)->read();
    $diagnostics['dhcp'] = [
        'servers' => count($dhcp_servers),
        'active' => count(array_filter($dhcp_servers, function($s) { return ($s['disabled'] ?? 'false') === 'false'; }))
    ];

    // فحص جدار الحماية
    $query = (new Query('/ip/firewall/filter/print'));
    $firewall_rules = $client->query($query)->read();
    $diagnostics['firewall'] = [
        'rules' => count($firewall_rules)
    ];

    // فحص المستخدمين
    $query = (new Query('/ip/hotspot/user/print'));
    $hotspot_users = $client->query($query)->read();
    $diagnostics['hotspot'] = [
        'users' => count($hotspot_users),
        'active' => count(array_filter($hotspot_users, function($u) { return ($u['disabled'] ?? 'false') === 'false'; }))
    ];

    // فحص PPP
    $query = (new Query('/ppp/active/print'));
    $ppp_active = $client->query($query)->read();
    $diagnostics['ppp'] = [
        'active_connections' => count($ppp_active)
    ];

} catch (Exception $e) {
    $diagnostics['connection'] = [
        'status' => 'danger',
        'message' => 'خطأ في الاتصال: ' . $e->getMessage()
    ];
    $message = 'خطأ في تشخيص النظام: ' . $e->getMessage();
    $message_type = 'danger';
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تشخيص MikroTik - MikroTik</title>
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
                    <a class="nav-link active" href="diagnostics.php">التشخيص</a>
                    <a class="nav-link" href="monitoring.php">المراقبة</a>
                    <a class="nav-link" href="logout.php">تسجيل الخروج</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mt-5 pt-4">
        <h1 class="mb-4"><i class="fas fa-stethoscope"></i> تشخيص نظام MikroTik</h1>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>" role="alert">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- حالة الاتصال -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-plug"></i> حالة الاتصال</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($diagnostics['connection']['status'] === 'success'): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($diagnostics['connection']['message']); ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-times-circle"></i> <?php echo htmlspecialchars($diagnostics['connection']['message']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- موارد النظام -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-server"></i> موارد النظام</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>استخدام المعالج:</strong> <?php echo htmlspecialchars($diagnostics['system']['cpu_load'] ?? 0); ?>%</p>
                        <div class="progress mb-2">
                            <div class="progress-bar" role="progressbar" style="width: <?php echo htmlspecialchars($diagnostics['system']['cpu_load'] ?? 0); ?>%"></div>
                        </div>
                        <p><strong>الذاكرة الحرة:</strong> <?php echo htmlspecialchars($diagnostics['system']['free_memory'] ?? 0); ?> MB من <?php echo htmlspecialchars($diagnostics['system']['total_memory'] ?? 0); ?> MB</p>
                        <p><strong>وقت التشغيل:</strong> <?php echo htmlspecialchars($diagnostics['system']['uptime'] ?? 'غير محدد'); ?></p>
                    </div>
                </div>
            </div>

            <!-- الواجهات -->
            <div class="col-md-4 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-network-wired"></i> الواجهات</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>إجمالي الواجهات:</strong> <?php echo htmlspecialchars($diagnostics['interfaces']['total'] ?? 0); ?></p>
                        <p><strong>النشطة:</strong> <span class="text-success"><?php echo htmlspecialchars($diagnostics['interfaces']['active'] ?? 0); ?></span></p>
                        <p><strong>المعطلة:</strong> <span class="text-danger"><?php echo htmlspecialchars($diagnostics['interfaces']['disabled'] ?? 0); ?></span></p>
                    </div>
                </div>
            </div>

            <!-- DHCP -->
            <div class="col-md-4 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-list"></i> خادم DHCP</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>عدد الخوادم:</strong> <?php echo htmlspecialchars($diagnostics['dhcp']['servers'] ?? 0); ?></p>
                        <p><strong>النشطة:</strong> <span class="text-success"><?php echo htmlspecialchars($diagnostics['dhcp']['active'] ?? 0); ?></span></p>
                    </div>
                </div>
            </div>

            <!-- جدار الحماية -->
            <div class="col-md-4 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-shield-alt"></i> جدار الحماية</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>عدد القواعد:</strong> <?php echo htmlspecialchars($diagnostics['firewall']['rules'] ?? 0); ?></p>
                    </div>
                </div>
            </div>

            <!-- الهوتسبوت -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-wifi"></i> الهوتسبوت</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>إجمالي المستخدمين:</strong> <?php echo htmlspecialchars($diagnostics['hotspot']['users'] ?? 0); ?></p>
                        <p><strong>النشطين:</strong> <span class="text-success"><?php echo htmlspecialchars($diagnostics['hotspot']['active'] ?? 0); ?></span></p>
                    </div>
                </div>
            </div>

            <!-- PPP -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-phone"></i> البروادباند (PPP)</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>الاتصالات النشطة:</strong> <?php echo htmlspecialchars($diagnostics['ppp']['active_connections'] ?? 0); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="text-center mt-4">
            <button type="button" class="btn btn-primary" onclick="runDiagnostics()">
                <i class="fas fa-sync-alt"></i> تشغيل التشخيص مرة أخرى
            </button>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function runDiagnostics() {
            // إظهار مؤشر التحميل
            const button = event.target;
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري التشخيص...';
            button.disabled = true;

            // إعادة تحميل الصفحة بعد فترة قصيرة لإظهار التأثير
            setTimeout(() => {
                location.reload();
            }, 500);
        }
    </script>
</body>
</html>