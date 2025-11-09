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

// محاولة الاتصال بـ MikroTik والحصول على معلومات النظام
$system_info = [];
$error_message = '';

try {
    $client = new Client([
        'host' => $mk_host,
        'user' => $mk_user,
        'pass' => $mk_pass,
        'port' => $mk_port
    ]);

    // الحصول على معلومات النظام
    $query = (new Query('/system/resource/print'));
    $response = $client->query($query)->read();

    if (!empty($response)) {
        $system_info = $response[0];
    } else {
        $error_message = 'لم يتم العثور على معلومات النظام';
    }
} catch (Exception $e) {
    $error_message = 'خطأ في الاتصال بـ MikroTik: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <meta name="theme-color" content="#007bff">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="MikroTik CP">
    <link rel="manifest" href="manifest.json">
    <title>لوحة التحكم - MikroTik</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .card {
            margin-bottom: 1rem;
        }
        .metric-value {
            font-size: 2rem;
            font-weight: bold;
            color: #007bff;
        }
        .navbar-toggler {
            border: none;
        }
        .navbar-toggler:focus {
            box-shadow: none;
        }

        /* تحسينات للهواتف المحمولة */
        @media (max-width: 768px) {
            .container {
                padding-left: 10px;
                padding-right: 10px;
            }
            .card-body {
                padding: 1rem 0.75rem;
            }
            .btn {
                font-size: 0.9rem;
                padding: 0.5rem 1rem;
            }
            .table-responsive {
                font-size: 0.85rem;
            }
            .metric-value {
                font-size: 1.5rem;
            }
            .navbar-brand {
                font-size: 1rem;
            }
            .nav-link {
                font-size: 0.9rem;
                padding: 0.5rem;
            }
        }

        /* تحسينات للشاشات الصغيرة جداً */
        @media (max-width: 480px) {
            .container {
                padding-left: 5px;
                padding-right: 5px;
            }
            .card-header h5 {
                font-size: 1rem;
            }
            .btn-group .btn {
                padding: 0.25rem 0.5rem;
                font-size: 0.8rem;
            }
            .table th, .table td {
                padding: 0.25rem;
                font-size: 0.75rem;
            }
        }
    </style>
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
                    <a class="nav-link active" href="dashboard.php">الرئيسية</a>
                    <a class="nav-link" href="users.php">إدارة المستخدمين</a>
                    <a class="nav-link" href="card_designer.php">تصميم البطاقات</a>
                    <a class="nav-link" href="backup.php">النسخ الاحتياطية</a>
                    <a class="nav-link" href="restore.php">الاستعادة</a>
                    <a class="nav-link" href="diagnostics.php">التشخيص</a>
                    <a class="nav-link" href="monitoring.php">المراقبة</a>
                    <a class="nav-link" href="settings.php">الإعدادات</a>
                    <a class="nav-link" href="logout.php">تسجيل الخروج</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mt-5 pt-4">
        <h1 class="mb-4">لوحة التحكم</h1>

        <?php if ($error_message): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($system_info)): ?>
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5>معلومات النظام</h5>
                        </div>
                        <div class="card-body">
                            <p><strong>الإصدار:</strong> <?php echo htmlspecialchars($system_info['version'] ?? 'غير محدد'); ?></p>
                            <p><strong>النموذج:</strong> <?php echo htmlspecialchars($system_info['board-name'] ?? 'غير محدد'); ?></p>
                            <p><strong>المعالج:</strong> <?php echo htmlspecialchars($system_info['cpu'] ?? 'غير محدد'); ?></p>
                            <p><strong>الذاكرة الإجمالية:</strong> <?php echo htmlspecialchars($system_info['total-memory'] ?? 'غير محدد'); ?> MB</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5>استخدام الموارد</h5>
                        </div>
                        <div class="card-body">
                            <p><strong>الذاكرة الحرة:</strong> <span class="metric-value"><?php echo htmlspecialchars($system_info['free-memory'] ?? 'غير محدد'); ?> MB</span></p>
                            <p><strong>استخدام المعالج:</strong> <span class="metric-value"><?php echo htmlspecialchars($system_info['cpu-load'] ?? 'غير محدد'); ?>%</span></p>
                            <p><strong>وقت التشغيل:</strong> <?php echo htmlspecialchars($system_info['uptime'] ?? 'غير محدد'); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="row mt-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h5>الإجراءات السريعة</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-2">
                            <div class="col-6 col-sm-4 col-md-2">
                                <a href="users.php" class="btn btn-primary w-100">
                                    <i class="fas fa-users d-block d-sm-none"></i>
                                    <span class="d-none d-sm-inline">إدارة المستخدمين</span>
                                </a>
                            </div>
                            <div class="col-6 col-sm-4 col-md-2">
                                <a href="ppp_users.php" class="btn btn-info w-100">
                                    <i class="fas fa-phone d-block d-sm-none"></i>
                                    <span class="d-none d-sm-inline">البروادباند</span>
                                </a>
                            </div>
                            <div class="col-6 col-sm-4 col-md-2">
                                <a href="diagnostics.php" class="btn btn-warning w-100">
                                    <i class="fas fa-stethoscope d-block d-sm-none"></i>
                                    <span class="d-none d-sm-inline">التشخيص</span>
                                </a>
                            </div>
                            <div class="col-6 col-sm-4 col-md-2">
                                <a href="monitoring.php" class="btn btn-success w-100">
                                    <i class="fas fa-chart-line d-block d-sm-none"></i>
                                    <span class="d-none d-sm-inline">المراقبة</span>
                                </a>
                            </div>
                            <div class="col-6 col-sm-4 col-md-2">
                                <a href="backup.php" class="btn btn-secondary w-100">
                                    <i class="fas fa-save d-block d-sm-none"></i>
                                    <span class="d-none d-sm-inline">النسخ الاحتياطي</span>
                                </a>
                            </div>
                            <div class="col-6 col-sm-4 col-md-2">
                                <button type="button" class="btn btn-light w-100" data-bs-toggle="modal" data-bs-target="#advancedSettingsModal">
                                    <i class="fas fa-cogs d-block d-sm-none"></i>
                                    <span class="d-none d-sm-inline">إعدادات متقدمة</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Advanced Settings Modal -->
    <div class="modal fade" id="advancedSettingsModal" tabindex="-1" aria-labelledby="advancedSettingsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="advancedSettingsModalLabel">إعدادات متقدمة</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="advancedSettingsMessage"></div>

                    <!-- تبويبات الإعدادات المتقدمة -->
                    <ul class="nav nav-tabs" id="advancedSettingsTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="interfaces-tab" data-bs-toggle="tab" data-bs-target="#interfaces" type="button" role="tab" aria-controls="interfaces" aria-selected="true">الواجهات</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="dhcp-tab" data-bs-toggle="tab" data-bs-target="#dhcp" type="button" role="tab" aria-controls="dhcp" aria-selected="false">خادم DHCP</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="firewall-tab" data-bs-toggle="tab" data-bs-target="#firewall" type="button" role="tab" aria-controls="firewall" aria-selected="false">جدار الحماية</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="system-tab" data-bs-toggle="tab" data-bs-target="#system" type="button" role="tab" aria-controls="system" aria-selected="false">النظام</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="ppp-tab" data-bs-toggle="tab" data-bs-target="#ppp" type="button" role="tab" aria-controls="ppp" aria-selected="false">البروادباند (PPP)</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="wireguard-tab" data-bs-toggle="tab" data-bs-target="#wireguard" type="button" role="tab" aria-controls="wireguard" aria-selected="false">WireGuard</button>
                        </li>
                    </ul>

                    <div class="tab-content mt-3" id="advancedSettingsTabContent">
                        <!-- تبويب الواجهات -->
                        <div class="tab-pane fade show active" id="interfaces" role="tabpanel" aria-labelledby="interfaces-tab">
                            <h6>معلومات الواجهات</h6>
                            <div id="interfacesContent">
                                <p class="text-muted">جاري تحميل معلومات الواجهات...</p>
                            </div>
                        </div>

                        <!-- تبويب DHCP -->
                        <div class="tab-pane fade" id="dhcp" role="tabpanel" aria-labelledby="dhcp-tab">
                            <h6>إعدادات خادم DHCP</h6>
                            <div id="dhcpContent">
                                <p class="text-muted">جاري تحميل إعدادات DHCP...</p>
                            </div>
                        </div>

                        <!-- تبويب جدار الحماية -->
                        <div class="tab-pane fade" id="firewall" role="tabpanel" aria-labelledby="firewall-tab">
                            <h6>قواعد جدار الحماية</h6>
                            <div id="firewallContent">
                                <p class="text-muted">جاري تحميل قواعد جدار الحماية...</p>
                            </div>
                        </div>

                        <!-- تبويب النظام -->
                        <div class="tab-pane fade" id="system" role="tabpanel" aria-labelledby="system-tab">
                            <h6>إعدادات النظام</h6>
                            <div id="systemContent">
                                <p class="text-muted">جاري تحميل إعدادات النظام...</p>
                            </div>
                        </div>

                        <!-- تبويب البروادباند (PPP) -->
                        <div class="tab-pane fade" id="ppp" role="tabpanel" aria-labelledby="ppp-tab">
                            <h6>إعدادات البروادباند (PPP)</h6>
                            <div id="pppContent">
                                <p class="text-muted">جاري تحميل إعدادات PPP...</p>
                            </div>
                        </div>

                        <!-- تبويب WireGuard -->
                        <div class="tab-pane fade" id="wireguard" role="tabpanel" aria-labelledby="wireguard-tab">
                            <h6>إعدادات WireGuard</h6>
                            <div id="wireguardContent">
                                <p class="text-muted">جاري تحميل إعدادات WireGuard...</p>
                            </div>
                            <hr>
                            <h6>إدارة الأقران (Peers)</h6>
                            <div id="wireguardPeersContent">
                                <p class="text-muted">جاري تحميل قائمة الأقران...</p>
                            </div>
                            <hr>
                            <div class="mb-3">
                                <button type="button" class="btn btn-primary btn-sm" onclick="generateWireGuardConfig()">
                                    <i class="fas fa-download"></i> إنشاء ملف التكوين
                                </button>
                                <button type="button" class="btn btn-success btn-sm" onclick="addWireGuardPeer()">
                                    <i class="fas fa-plus"></i> إضافة قرين جديد
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Service Worker Registration -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js')
                    .then(registration => {
                        console.log('Service Worker registered successfully:', registration.scope);

                        // التحقق من وجود تحديثات
                        registration.addEventListener('updatefound', () => {
                            const newWorker = registration.installing;
                            newWorker.addEventListener('statechange', () => {
                                if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                                    // إظهار إشعار التحديث
                                    showUpdateNotification();
                                }
                            });
                        });
                    })
                    .catch(error => {
                        console.log('Service Worker registration failed:', error);
                    });
            });
        }

        // إشعار التحديث
        function showUpdateNotification() {
            const notification = document.createElement('div');
            notification.className = 'alert alert-info alert-dismissible fade show position-fixed';
            notification.style.cssText = 'top: 70px; right: 10px; left: 10px; z-index: 9999;';
            notification.innerHTML = `
                <strong>تحديث متوفر!</strong> تم تحديث التطبيق. يرجى إعادة تحميل الصفحة للحصول على أحدث التحديثات.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                <div class="mt-2">
                    <button type="button" class="btn btn-sm btn-primary" onclick="updateApp()">تحديث الآن</button>
                </div>
            `;
            document.body.appendChild(notification);
        }

        function updateApp() {
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.ready.then(registration => {
                    registration.waiting.postMessage({ type: 'SKIP_WAITING' });
                });
            }
            window.location.reload();
        }

        // التحقق من حالة الاتصال
        function checkOnlineStatus() {
            const statusIndicator = document.createElement('div');
            statusIndicator.id = 'online-status';
            statusIndicator.className = 'position-fixed';
            statusIndicator.style.cssText = 'top: 60px; right: 10px; z-index: 9999; font-size: 0.8rem;';

            if (navigator.onLine) {
                statusIndicator.innerHTML = '<span class="badge bg-success">متصل</span>';
            } else {
                statusIndicator.innerHTML = '<span class="badge bg-danger">غير متصل</span>';
            }

            const existing = document.getElementById('online-status');
            if (existing) {
                existing.remove();
            }
            document.body.appendChild(statusIndicator);

            // إزالة المؤشر بعد 3 ثوانٍ
            setTimeout(() => {
                const indicator = document.getElementById('online-status');
                if (indicator) {
                    indicator.remove();
                }
            }, 3000);
        }

        // مراقبة حالة الاتصال
        window.addEventListener('online', checkOnlineStatus);
        window.addEventListener('offline', checkOnlineStatus);

        // التحقق من التثبيت
        let deferredPrompt;
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;

            // إظهار زر التثبيت
            showInstallButton();
        });

        function showInstallButton() {
            const installBtn = document.createElement('button');
            installBtn.className = 'btn btn-success btn-sm position-fixed';
            installBtn.style.cssText = 'bottom: 20px; left: 20px; z-index: 9999;';
            installBtn.innerHTML = '<i class="fas fa-download"></i> تثبيت التطبيق';
            installBtn.onclick = installApp;

            document.body.appendChild(installBtn);
        }

        async function installApp() {
            if (deferredPrompt) {
                deferredPrompt.prompt();
                const { outcome } = await deferredPrompt.userChoice;
                if (outcome === 'accepted') {
                    console.log('User accepted the install prompt');
                }
                deferredPrompt = null;
            }
        }
    </script>

    <script>
        // تحميل بيانات الإعدادات المتقدمة عند فتح النافذة
        document.getElementById('advancedSettingsModal').addEventListener('show.bs.modal', function () {
            loadInterfaces();
        });

        // تحميل بيانات الواجهات
        function loadInterfaces() {
            const contentDiv = document.getElementById('interfacesContent');
            contentDiv.innerHTML = '<div class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">جاري التحميل...</span></div><p class="mt-2">جاري تحميل معلومات الواجهات...</p></div>';

            fetch('api_advanced.php?action=interfaces')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let html = '<div class="table-responsive"><table class="table table-sm"><thead><tr><th>الاسم</th><th>النوع</th><th>الحالة</th><th>عنوان MAC</th></tr></thead><tbody>';
                        data.data.slice(0, 20).forEach(interface => { // عرض أول 20 واجهة فقط
                            html += `<tr>
                                <td>${interface.name || 'غير محدد'}</td>
                                <td>${interface.type || 'غير محدد'}</td>
                                <td><span class="badge bg-${interface.running === 'true' ? 'success' : 'danger'}">${interface.running === 'true' ? 'نشط' : 'معطل'}</span></td>
                                <td>${interface['mac-address'] || 'غير محدد'}</td>
                            </tr>`;
                        });
                        if (data.data.length > 20) {
                            html += `<tr><td colspan="4" class="text-muted text-center">... و ${data.data.length - 20} واجهة أخرى</td></tr>`;
                        }
                        html += '</tbody></table></div>';
                        contentDiv.innerHTML = html;
                    } else {
                        contentDiv.innerHTML = '<div class="alert alert-danger">خطأ في تحميل بيانات الواجهات</div>';
                    }
                })
                .catch(error => {
                    contentDiv.innerHTML = '<div class="alert alert-danger">خطأ في الاتصال</div>';
                });
        }

        // تحميل بيانات DHCP عند النقر على التبويب
        document.getElementById('dhcp-tab').addEventListener('click', function() {
            const contentDiv = document.getElementById('dhcpContent');
            contentDiv.innerHTML = '<div class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">جاري التحميل...</span></div><p class="mt-2">جاري تحميل إعدادات DHCP...</p></div>';

            fetch('api_advanced.php?action=dhcp')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let html = '<div class="table-responsive"><table class="table table-sm"><thead><tr><th>الاسم</th><th>الواجهة</th><th>نطاق العناوين</th><th>الحالة</th></tr></thead><tbody>';
                        data.data.slice(0, 10).forEach(dhcp => { // عرض أول 10 خوادم DHCP فقط
                            html += `<tr>
                                <td>${dhcp.name || 'غير محدد'}</td>
                                <td>${dhcp.interface || 'غير محدد'}</td>
                                <td>${dhcp['lease-time'] || 'غير محدد'}</td>
                                <td><span class="badge bg-${dhcp.disabled === 'false' ? 'success' : 'danger'}">${dhcp.disabled === 'false' ? 'نشط' : 'معطل'}</span></td>
                            </tr>`;
                        });
                        if (data.data.length > 10) {
                            html += `<tr><td colspan="4" class="text-muted text-center">... و ${data.data.length - 10} خادم DHCP آخر</td></tr>`;
                        }
                        html += '</tbody></table></div>';
                        contentDiv.innerHTML = html;
                    } else {
                        contentDiv.innerHTML = '<div class="alert alert-danger">خطأ في تحميل بيانات DHCP</div>';
                    }
                })
                .catch(error => {
                    contentDiv.innerHTML = '<div class="alert alert-danger">خطأ في الاتصال</div>';
                });
        });

        // تحميل بيانات جدار الحماية عند النقر على التبويب
        document.getElementById('firewall-tab').addEventListener('click', function() {
            const contentDiv = document.getElementById('firewallContent');
            contentDiv.innerHTML = '<div class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">جاري التحميل...</span></div><p class="mt-2">جاري تحميل قواعد جدار الحماية...</p></div>';

            fetch('api_advanced.php?action=firewall')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let html = '<div class="table-responsive"><table class="table table-sm"><thead><tr><th>السلسلة</th><th>الإجراء</th><th>البروتوكول</th><th>المنفذ</th></tr></thead><tbody>';
                        data.data.slice(0, 10).forEach(rule => { // عرض أول 10 قواعد فقط
                            html += `<tr>
                                <td>${rule.chain || 'غير محدد'}</td>
                                <td><span class="badge bg-${rule.action === 'accept' ? 'success' : 'danger'}">${rule.action || 'غير محدد'}</span></td>
                                <td>${rule.protocol || 'غير محدد'}</td>
                                <td>${rule['dst-port'] || 'غير محدد'}</td>
                            </tr>`;
                        });
                        html += '</tbody></table></div>';
                        contentDiv.innerHTML = html;
                    } else {
                        contentDiv.innerHTML = '<div class="alert alert-danger">خطأ في تحميل بيانات جدار الحماية</div>';
                    }
                })
                .catch(error => {
                    contentDiv.innerHTML = '<div class="alert alert-danger">خطأ في الاتصال</div>';
                });
        });

        // تحميل بيانات النظام عند النقر على التبويب
        document.getElementById('system-tab').addEventListener('click', function() {
            const contentDiv = document.getElementById('systemContent');
            contentDiv.innerHTML = '<div class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">جاري التحميل...</span></div><p class="mt-2">جاري تحميل إعدادات النظام...</p></div>';

            fetch('api_advanced.php?action=system')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let html = '<div class="row">';
                        html += `<div class="col-md-6"><strong>اسم المضيف:</strong> ${data.data['identity'] || 'غير محدد'}</div>`;
                        html += `<div class="col-md-6"><strong>المنطقة الزمنية:</strong> ${data.data['time-zone-name'] || 'غير محدد'}</div>`;
                        html += '</div><hr>';
                        html += '<h6>إحصائيات الذاكرة:</h6>';
                        html += '<div class="progress mb-2"><div class="progress-bar" role="progressbar" style="width: ' + (data.data['cpu-load'] || 0) + '%">' + (data.data['cpu-load'] || 0) + '% CPU</div></div>';
                        html += '<small class="text-muted">الذاكرة الحرة: ' + (data.data['free-memory'] || 0) + ' MB من ' + (data.data['total-memory'] || 0) + ' MB</small>';
                        contentDiv.innerHTML = html;
                    } else {
                        contentDiv.innerHTML = '<div class="alert alert-danger">خطأ في تحميل بيانات النظام</div>';
                    }
                })
                .catch(error => {
                    contentDiv.innerHTML = '<div class="alert alert-danger">خطأ في الاتصال</div>';
                });
        });

        // تحميل بيانات البروادباند (PPP) عند النقر على التبويب
        document.getElementById('ppp-tab').addEventListener('click', function() {
            const contentDiv = document.getElementById('pppContent');
            contentDiv.innerHTML = '<div class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">جاري التحميل...</span></div><p class="mt-2">جاري تحميل إعدادات PPP...</p></div>';

            fetch('api_advanced.php?action=ppp')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let html = '<div class="table-responsive"><table class="table table-sm"><thead><tr><th>الاسم</th><th>النوع</th><th>الحالة</th><th>عنوان IP</th><th>العميل</th></tr></thead><tbody>';
                        data.data.slice(0, 15).forEach(ppp => { // عرض أول 15 اتصال PPP فقط
                            html += `<tr>
                                <td>${ppp.name || 'غير محدد'}</td>
                                <td>${ppp.type || 'غير محدد'}</td>
                                <td><span class="badge bg-${ppp.disabled === 'false' ? 'success' : 'danger'}">${ppp.disabled === 'false' ? 'نشط' : 'معطل'}</span></td>
                                <td>${ppp['remote-address'] || ppp['local-address'] || 'غير محدد'}</td>
                                <td>${ppp['caller-id'] || 'غير محدد'}</td>
                            </tr>`;
                        });
                        html += '</tbody></table></div>';
                        if (data.data.length > 15) {
                            html += `<div class="text-muted text-center mt-2">... و ${data.data.length - 15} اتصال PPP آخر</div>`;
                        }
                        contentDiv.innerHTML = html;
                    } else {
                        contentDiv.innerHTML = '<div class="alert alert-danger">خطأ في تحميل بيانات PPP</div>';
                    }
                })
                .catch(error => {
                    contentDiv.innerHTML = '<div class="alert alert-danger">خطأ في الاتصال</div>';
                });
        });

        // تحميل بيانات WireGuard عند النقر على التبويب
        document.getElementById('wireguard-tab').addEventListener('click', function() {
            loadWireGuardInterfaces();
            loadWireGuardPeers();
        });

        // تحميل واجهات WireGuard
        function loadWireGuardInterfaces() {
            const contentDiv = document.getElementById('wireguardContent');
            contentDiv.innerHTML = '<div class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">جاري التحميل...</span></div><p class="mt-2">جاري تحميل إعدادات WireGuard...</p></div>';

            fetch('api_advanced.php?action=wireguard')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let html = '<div class="table-responsive"><table class="table table-sm"><thead><tr><th>الاسم</th><th>الحالة</th><th>المنفذ</th><th>عنوان IP</th><th>الأقران</th><th>الإجراءات</th></tr></thead><tbody>';
                        data.data.slice(0, 10).forEach(wg => { // عرض أول 10 واجهة WireGuard فقط
                            html += `<tr>
                                <td>${wg.name || 'غير محدد'}</td>
                                <td><span class="badge bg-${wg.disabled === 'false' ? 'success' : 'danger'}">${wg.disabled === 'false' ? 'نشط' : 'معطل'}</span></td>
                                <td>${wg['listen-port'] || 'غير محدد'}</td>
                                <td>${wg['interface'] || 'غير محدد'}</td>
                                <td>${wg['peers'] || 'غير محدد'}</td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" onclick="editWireGuardInterface('${wg.name}')">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteWireGuardInterface('${wg.name}')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>`;
                        });
                        html += '</tbody></table></div>';
                        if (data.data.length > 10) {
                            html += `<div class="text-muted text-center mt-2">... و ${data.data.length - 10} واجهة WireGuard أخرى</div>`;
                        }
                        contentDiv.innerHTML = html;
                    } else {
                        contentDiv.innerHTML = '<div class="alert alert-danger">خطأ في تحميل بيانات WireGuard</div>';
                    }
                })
                .catch(error => {
                    contentDiv.innerHTML = '<div class="alert alert-danger">خطأ في الاتصال</div>';
                });
        }

        // تحميل أقران WireGuard
        function loadWireGuardPeers() {
            const peersDiv = document.getElementById('wireguardPeersContent');
            peersDiv.innerHTML = '<div class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">جاري التحميل...</span></div><p class="mt-2">جاري تحميل قائمة الأقران...</p></div>';

            fetch('api_advanced.php?action=wireguard_peers')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let html = '<div class="table-responsive"><table class="table table-sm"><thead><tr><th>الاسم</th><th>المفتاح العام</th><th>عنوان IP المسموح</th><th>الحالة</th><th>الإجراءات</th></tr></thead><tbody>';
                        data.data.slice(0, 15).forEach(peer => { // عرض أول 15 قرين فقط
                            html += `<tr>
                                <td>${peer.comment || peer['interface'] || 'غير محدد'}</td>
                                <td><code class="small">${peer['public-key'] ? peer['public-key'].substring(0, 20) + '...' : 'غير محدد'}</code></td>
                                <td>${peer['allowed-address'] || 'غير محدد'}</td>
                                <td><span class="badge bg-${peer.disabled === 'false' ? 'success' : 'danger'}">${peer.disabled === 'false' ? 'نشط' : 'معطل'}</span></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" onclick="editWireGuardPeer('${peer['.id']}')">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteWireGuardPeer('${peer['.id']}')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>`;
                        });
                        html += '</tbody></table></div>';
                        if (data.data.length > 15) {
                            html += `<div class="text-muted text-center mt-2">... و ${data.data.length - 15} قرين آخر</div>`;
                        }
                        peersDiv.innerHTML = html;
                    } else {
                        peersDiv.innerHTML = '<div class="alert alert-danger">خطأ في تحميل بيانات الأقران</div>';
                    }
                })
                .catch(error => {
                    peersDiv.innerHTML = '<div class="alert alert-danger">خطأ في الاتصال</div>';
                });
        }

        // إنشاء ملف تكوين WireGuard
        function generateWireGuardConfig() {
            fetch('api_advanced.php?action=wireguard_config')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.interfaces.length > 0) {
                        const interface = data.interfaces[0];
                        let config = `[Interface]\n`;
                        config += `PrivateKey = ${interface['private-key'] || 'YOUR_PRIVATE_KEY'}\n`;
                        config += `Address = 10.0.0.1/24\n`;
                        config += `ListenPort = ${interface['listen-port'] || 51820}\n\n`;

                        if (data.peers && data.peers.length > 0) {
                            data.peers.forEach(peer => {
                                config += `[Peer]\n`;
                                config += `PublicKey = ${peer['public-key']}\n`;
                                config += `AllowedIPs = ${peer['allowed-address'] || '10.0.0.2/32'}\n`;
                                config += `Endpoint = ${interface['listen-port'] ? 'YOUR_SERVER_IP:' + interface['listen-port'] : 'YOUR_SERVER_IP:51820'}\n\n`;
                            });
                        }

                        // تحميل الملف
                        const blob = new Blob([config], { type: 'text/plain' });
                        const url = window.URL.createObjectURL(blob);
                        const a = document.createElement('a');
                        a.href = url;
                        a.download = 'wireguard-server.conf';
                        document.body.appendChild(a);
                        a.click();
                        window.URL.revokeObjectURL(url);
                        document.body.removeChild(a);

                        alert('تم إنشاء ملف التكوين بنجاح!');
                    } else {
                        alert('خطأ في إنشاء ملف التكوين');
                    }
                })
                .catch(error => {
                    alert('خطأ في الاتصال');
                });
        }

        // إضافة قرين جديد
        function addWireGuardPeer() {
            const publicKey = prompt('أدخل المفتاح العام للقرين:');
            if (publicKey) {
                const allowedAddress = prompt('أدخل عنوان IP المسموح (مثل: 10.0.0.2/32):', '10.0.0.2/32');
                if (allowedAddress) {
                    // هنا يمكن إضافة API call لإضافة القرين
                    alert('ميزة إضافة القرين ستكون متاحة قريباً. حالياً يرجى إضافتها يدوياً في MikroTik.');
                }
            }
        }

        // تعديل واجهة WireGuard
        function editWireGuardInterface(name) {
            alert(`ميزة تعديل الواجهة ${name} ستكون متاحة قريباً.`);
        }

        // حذف واجهة WireGuard
        function deleteWireGuardInterface(name) {
            if (confirm(`هل أنت متأكد من حذف الواجهة ${name}؟`)) {
                alert('ميزة الحذف ستكون متاحة قريباً.');
            }
        }

        // تعديل قرين WireGuard
        function editWireGuardPeer(id) {
            alert(`ميزة تعديل القرين ${id} ستكون متاحة قريباً.`);
        }

        // حذف قرين WireGuard
        function deleteWireGuardPeer(id) {
            if (confirm('هل أنت متأكد من حذف هذا القرين؟')) {
                alert('ميزة الحذف ستكون متاحة قريباً.');
            }
        }
    </script>
</body>
</html>