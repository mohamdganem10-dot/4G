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
$monitoring_data = [];

try {
    $client = new Client([
        'host' => $mk_host,
        'user' => $mk_user,
        'pass' => $mk_pass,
        'port' => $mk_port
    ]);

    // مراقبة الواجهات
    $query = (new Query('/interface/monitor-traffic'));
    $query->equal('interface', 'all');
    $query->equal('once', '');
    $interfaces_traffic = $client->query($query)->read();

    $monitoring_data['interfaces'] = $interfaces_traffic;

    // مراقبة المستخدمين النشطين
    $query = (new Query('/ip/hotspot/active/print'));
    $active_users = $client->query($query)->read();
    $monitoring_data['active_users'] = $active_users;

    // مراقبة الاتصالات PPP النشطة
    $query = (new Query('/ppp/active/print'));
    $ppp_active = $client->query($query)->read();
    $monitoring_data['ppp_active'] = $ppp_active;

    // معلومات النظام
    $query = (new Query('/system/resource/print'));
    $system_info = $client->query($query)->read();
    $monitoring_data['system'] = $system_info[0] ?? [];

} catch (Exception $e) {
    $message = 'خطأ في الحصول على بيانات المراقبة: ' . $e->getMessage();
    $message_type = 'danger';
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مراقبة الشبكة - MikroTik</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                    <a class="nav-link" href="diagnostics.php">التشخيص</a>
                    <a class="nav-link active" href="monitoring.php">المراقبة</a>
                    <a class="nav-link" href="logout.php">تسجيل الخروج</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mt-5 pt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><i class="fas fa-chart-line"></i> مراقبة الشبكة في الوقت الفعلي</h1>
            <button type="button" class="btn btn-primary" onclick="refreshData()">
                <i class="fas fa-sync-alt"></i> تحديث
            </button>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>" role="alert">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- إحصائيات عامة -->
            <div class="col-md-12 mb-4">
                <div class="row">
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title"><i class="fas fa-users text-primary"></i></h5>
                                <h3 class="text-primary"><?php echo count($monitoring_data['active_users'] ?? []); ?></h3>
                                <p class="card-text">مستخدمين نشطين</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title"><i class="fas fa-phone text-success"></i></h5>
                                <h3 class="text-success"><?php echo count($monitoring_data['ppp_active'] ?? []); ?></h3>
                                <p class="card-text">اتصالات PPP نشطة</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title"><i class="fas fa-server text-info"></i></h5>
                                <h3 class="text-info"><?php echo htmlspecialchars($monitoring_data['system']['cpu-load'] ?? 0); ?>%</h3>
                                <p class="card-text">استخدام المعالج</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title"><i class="fas fa-memory text-warning"></i></h5>
                                <h3 class="text-warning"><?php echo htmlspecialchars($monitoring_data['system']['free-memory'] ?? 0); ?> MB</h3>
                                <p class="card-text">الذاكرة الحرة</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- حركة المرور على الواجهات -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-network-wired"></i> حركة المرور على الواجهات</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>الواجهة</th>
                                        <th>التنزيل (RX)</th>
                                        <th>الرفع (TX)</th>
                                        <th>الحالة</th>
                                    </tr>
                                </thead>
                                <tbody id="interfacesTable">
                                    <?php if (!empty($monitoring_data['interfaces'])): ?>
                                        <?php foreach ($monitoring_data['interfaces'] as $interface): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($interface['name'] ?? 'غير محدد'); ?></td>
                                                <td><?php echo number_format(($interface['rx-bits-per-second'] ?? 0) / 1000000, 2); ?> Mbps</td>
                                                <td><?php echo number_format(($interface['tx-bits-per-second'] ?? 0) / 1000000, 2); ?> Mbps</td>
                                                <td>
                                                    <span class="badge bg-<?php echo ($interface['status'] ?? 'disabled') === 'link-ok' ? 'success' : 'danger'; ?>">
                                                        <?php echo ($interface['status'] ?? 'disabled') === 'link-ok' ? 'نشط' : 'معطل'; ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">لا توجد بيانات متاحة</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- المستخدمون النشطون -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-users"></i> المستخدمون النشطون</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>المستخدم</th>
                                        <th>عنوان IP</th>
                                        <th>عنوان MAC</th>
                                        <th>وقت الاتصال</th>
                                    </tr>
                                </thead>
                                <tbody id="activeUsersTable">
                                    <?php if (!empty($monitoring_data['active_users'])): ?>
                                        <?php foreach (array_slice($monitoring_data['active_users'], 0, 10) as $user): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($user['user'] ?? 'غير محدد'); ?></td>
                                                <td><?php echo htmlspecialchars($user['address'] ?? 'غير محدد'); ?></td>
                                                <td><?php echo htmlspecialchars($user['mac-address'] ?? 'غير محدد'); ?></td>
                                                <td><?php echo htmlspecialchars($user['uptime'] ?? 'غير محدد'); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">لا يوجد مستخدمون نشطون</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if (count($monitoring_data['active_users'] ?? []) > 10): ?>
                            <div class="text-muted text-center mt-2">
                                و <?php echo count($monitoring_data['active_users']) - 10; ?> مستخدم آخر...
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- اتصالات PPP النشطة -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-phone"></i> اتصالات PPP النشطة</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>الاسم</th>
                                        <th>الخدمة</th>
                                        <th>عنوان IP</th>
                                        <th>وقت الاتصال</th>
                                    </tr>
                                </thead>
                                <tbody id="pppTable">
                                    <?php if (!empty($monitoring_data['ppp_active'])): ?>
                                        <?php foreach (array_slice($monitoring_data['ppp_active'], 0, 10) as $ppp): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($ppp['name'] ?? 'غير محدد'); ?></td>
                                                <td><?php echo htmlspecialchars($ppp['service'] ?? 'غير محدد'); ?></td>
                                                <td><?php echo htmlspecialchars($ppp['address'] ?? 'غير محدد'); ?></td>
                                                <td><?php echo htmlspecialchars($ppp['uptime'] ?? 'غير محدد'); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">لا توجد اتصالات PPP نشطة</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if (count($monitoring_data['ppp_active'] ?? []) > 10): ?>
                            <div class="text-muted text-center mt-2">
                                و <?php echo count($monitoring_data['ppp_active']) - 10; ?> اتصال آخر...
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- الرسوم البيانية -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-pie"></i> استخدام الموارد</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="resourcesChart" width="400" height="200"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // رسم بياني للموارد
        const ctx = document.getElementById('resourcesChart').getContext('2d');
        const resourcesChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['المعالج', 'الذاكرة الحرة', 'الذاكرة المستخدمة'],
                datasets: [{
                    data: [
                        <?php echo htmlspecialchars($monitoring_data['system']['cpu-load'] ?? 0); ?>,
                        <?php echo htmlspecialchars($monitoring_data['system']['free-memory'] ?? 0); ?>,
                        <?php echo htmlspecialchars(($monitoring_data['system']['total-memory'] ?? 0) - ($monitoring_data['system']['free-memory'] ?? 0)); ?>
                    ],
                    backgroundColor: [
                        'rgba(255, 99, 132, 0.8)',
                        'rgba(54, 162, 235, 0.8)',
                        'rgba(255, 205, 86, 0.8)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                    }
                }
            }
        });

        // تحديث البيانات كل 30 ثانية
        setInterval(refreshData, 30000);

        function refreshData() {
            // إظهار مؤشر التحميل
            const button = event.target;
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري التحديث...';
            button.disabled = true;

            // إعادة تحميل الصفحة بعد فترة قصيرة لإظهار التأثير
            setTimeout(() => {
                location.reload();
            }, 500);
        }
    </script>
</body>
</html>