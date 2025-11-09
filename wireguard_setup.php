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

// معالجة إنشاء واجهة WireGuard جديدة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_interface'])) {
    try {
        $client = new Client([
            'host' => $mk_host,
            'user' => $mk_user,
            'pass' => $mk_pass,
            'port' => $mk_port
        ]);

        $interface_name = $_POST['interface_name'];
        $listen_port = (int)$_POST['listen_port'];
        $private_key = $_POST['private_key'];
        $address = $_POST['address'];

        // إنشاء واجهة WireGuard
        $query = (new Query('/interface/wireguard/add'))
            ->equal('name', $interface_name)
            ->equal('listen-port', $listen_port)
            ->equal('private-key', $private_key);

        $client->query($query)->read();

        // إضافة عنوان IP للواجهة
        $ip_query = (new Query('/ip/address/add'))
            ->equal('address', $address)
            ->equal('interface', $interface_name);

        $client->query($ip_query)->read();

        $message = 'تم إنشاء واجهة WireGuard بنجاح!';
        $message_type = 'success';

    } catch (Exception $e) {
        $message = 'خطأ في إنشاء واجهة WireGuard: ' . $e->getMessage();
        $message_type = 'danger';
    }
}

// معالجة إضافة قرين جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_peer'])) {
    try {
        $client = new Client([
            'host' => $mk_host,
            'user' => $mk_user,
            'pass' => $mk_pass,
            'port' => $mk_port
        ]);

        $interface = $_POST['peer_interface'];
        $public_key = $_POST['public_key'];
        $allowed_address = $_POST['allowed_address'];
        $endpoint = $_POST['endpoint'];
        $comment = $_POST['comment'];

        $query = (new Query('/interface/wireguard/peers/add'))
            ->equal('interface', $interface)
            ->equal('public-key', $public_key)
            ->equal('allowed-address', $allowed_address);

        if (!empty($endpoint)) {
            $query->equal('endpoint-address', $endpoint);
        }

        if (!empty($comment)) {
            $query->equal('comment', $comment);
        }

        $client->query($query)->read();

        $message = 'تم إضافة القرين بنجاح!';
        $message_type = 'success';

    } catch (Exception $e) {
        $message = 'خطأ في إضافة القرين: ' . $e->getMessage();
        $message_type = 'danger';
    }
}

// توليد مفتاح WireGuard جديد
if (isset($_GET['generate_key'])) {
    // توليد مفتاح خاص وعام باستخدام OpenSSL
    $private_key = shell_exec('openssl rand -base64 32');
    $private_key = trim($private_key);

    // توليد المفتاح العام من الخاص
    $public_key = shell_exec("echo '$private_key' | wg pubkey");
    $public_key = trim($public_key);

    echo json_encode([
        'private_key' => $private_key,
        'public_key' => $public_key
    ]);
    exit;
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إعداد WireGuard - MikroTik</title>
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
                    <a class="nav-link" href="settings.php">الإعدادات</a>
                    <a class="nav-link active" href="wireguard_setup.php">إعداد WireGuard</a>
                    <a class="nav-link" href="logout.php">تسجيل الخروج</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mt-5 pt-4">
        <div class="row">
            <div class="col-md-12">
                <h1 class="mb-4"><i class="fas fa-shield-alt"></i> إعداد WireGuard</h1>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>" role="alert">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <!-- أدوات WireGuard -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-tools"></i> أدوات WireGuard</h5>
                    </div>
                    <div class="card-body">
                        <button type="button" class="btn btn-primary" onclick="generateKeys()">
                            <i class="fas fa-key"></i> توليد مفاتيح جديدة
                        </button>
                        <button type="button" class="btn btn-info" onclick="showWireGuardStatus()">
                            <i class="fas fa-info-circle"></i> عرض حالة WireGuard
                        </button>
                        <div id="keyGenerator" class="mt-3" style="display: none;">
                            <div class="alert alert-info">
                                <h6>المفاتيح المولدة:</h6>
                                <p><strong>المفتاح الخاص:</strong> <code id="privateKey"></code></p>
                                <p><strong>المفتاح العام:</strong> <code id="publicKey"></code></p>
                                <button class="btn btn-sm btn-secondary" onclick="copyToClipboard('privateKey')">نسخ الخاص</button>
                                <button class="btn btn-sm btn-secondary" onclick="copyToClipboard('publicKey')">نسخ العام</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <!-- إنشاء واجهة WireGuard -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5><i class="fas fa-plus-circle"></i> إنشاء واجهة WireGuard جديدة</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <input type="hidden" name="create_interface" value="1">
                                    <div class="mb-3">
                                        <label for="interface_name" class="form-label">اسم الواجهة</label>
                                        <input type="text" class="form-control" id="interface_name" name="interface_name" value="wg0" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="listen_port" class="form-label">منفذ الاستماع</label>
                                        <input type="number" class="form-control" id="listen_port" name="listen_port" value="51820" min="1" max="65535" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="private_key" class="form-label">المفتاح الخاص</label>
                                        <input type="text" class="form-control" id="private_key" name="private_key" placeholder="أدخل المفتاح الخاص أو انقر على توليد مفاتيح" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="address" class="form-label">عنوان IP</label>
                                        <input type="text" class="form-control" id="address" name="address" value="10.0.0.1/24" required>
                                    </div>
                                    <button type="submit" class="btn btn-success">
                                        <i class="fas fa-plus"></i> إنشاء الواجهة
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <!-- إضافة قرين جديد -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5><i class="fas fa-user-plus"></i> إضافة قرين جديد</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <input type="hidden" name="add_peer" value="1">
                                    <div class="mb-3">
                                        <label for="peer_interface" class="form-label">الواجهة</label>
                                        <select class="form-select" id="peer_interface" name="peer_interface" required>
                                            <option value="">اختر الواجهة...</option>
                                            <!-- سيتم ملؤها ديناميكياً -->
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="public_key" class="form-label">المفتاح العام</label>
                                        <input type="text" class="form-control" id="public_key" name="public_key" placeholder="المفتاح العام للقرين" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="allowed_address" class="form-label">عنوان IP المسموح</label>
                                        <input type="text" class="form-control" id="allowed_address" name="allowed_address" value="10.0.0.2/32" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="endpoint" class="form-label">نقطة النهاية (اختياري)</label>
                                        <input type="text" class="form-control" id="endpoint" name="endpoint" placeholder="مثال: 192.168.1.100:51820">
                                    </div>
                                    <div class="mb-3">
                                        <label for="comment" class="form-label">تعليق (اختياري)</label>
                                        <input type="text" class="form-control" id="comment" name="comment" placeholder="وصف القرين">
                                    </div>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-plus"></i> إضافة القرين
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- تعليمات التكوين -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-book"></i> تعليمات التكوين</h5>
                    </div>
                    <div class="card-body">
                        <h6>للجهاز العميل (مثل الهاتف أو الكمبيوتر):</h6>
                        <ol>
                            <li>قم بتثبيت تطبيق WireGuard على جهازك</li>
                            <li>انقر على "توليد مفاتيح جديدة" للحصول على المفاتيح</li>
                            <li>أضف القرين باستخدام المفتاح العام</li>
                            <li>استخدم التكوين التالي في التطبيق:</li>
                        </ol>

                        <div class="bg-light p-3 rounded">
                            <code>
[Interface]<br>
PrivateKey = [المفتاح الخاص من الجهاز العميل]<br>
Address = 10.0.0.2/24<br>
<br>
[Peer]<br>
PublicKey = [المفتاح العام من السيرفر]<br>
AllowedIPs = 0.0.0.0/0<br>
Endpoint = [عنوان IP السيرفر]:51820<br>
PersistentKeepalive = 25
                            </code>
                        </div>

                        <div class="alert alert-warning mt-3">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>تنبيه:</strong> تأكد من فتح المنفذ 51820 في جدار الحماية وتوجيهه إلى سيرفر MikroTik.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // تحميل قائمة الواجهات
        function loadInterfaces() {
            fetch('api_advanced.php?action=wireguard')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const select = document.getElementById('peer_interface');
                        select.innerHTML = '<option value="">اختر الواجهة...</option>';
                        data.data.forEach(interface => {
                            select.innerHTML += `<option value="${interface.name}">${interface.name}</option>`;
                        });
                    }
                });
        }

        // توليد مفاتيح جديدة
        function generateKeys() {
            fetch('wireguard_setup.php?generate_key=1')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('privateKey').textContent = data.private_key;
                    document.getElementById('publicKey').textContent = data.public_key;
                    document.getElementById('keyGenerator').style.display = 'block';
                });
        }

        // نسخ إلى الحافظة
        function copyToClipboard(elementId) {
            const element = document.getElementById(elementId);
            navigator.clipboard.writeText(element.textContent);
            alert('تم نسخ المفتاح!');
        }

        // عرض حالة WireGuard
        function showWireGuardStatus() {
            fetch('api_advanced.php?action=wireguard_config')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let message = 'حالة WireGuard:\n\n';
                        message += `الواجهات: ${data.interfaces.length}\n`;
                        message += `الأقران: ${data.peers.length}\n`;
                        alert(message);
                    }
                });
        }

        // تحميل البيانات عند تحميل الصفحة
        document.addEventListener('DOMContentLoaded', function() {
            loadInterfaces();
        });
    </script>
</body>
</html>