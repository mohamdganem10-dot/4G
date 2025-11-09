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
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>دليل الوصول عن بعد - MikroTik</title>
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
                    <a class="nav-link" href="logout.php">تسجيل الخروج</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mt-5 pt-4">
        <div class="row">
            <div class="col-md-12">
                <h1 class="mb-4"><i class="fas fa-globe"></i> دليل الوصول عن بعد</h1>

                <div class="alert alert-info" role="alert">
                    <i class="fas fa-info-circle"></i> هذا الدليل يوضح كيفية جعل سيرفر MikroTik متاحاً من أي مكان في العالم.
                </div>

                <!-- طريقة DDNS -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-server"></i> الطريقة الأولى: استخدام DDNS (موصى بها)</h5>
                    </div>
                    <div class="card-body">
                        <h6>خطوات التكوين:</h6>
                        <ol>
                            <li>سجل في خدمة DDNS مجانية مثل:
                                <ul>
                                    <li><a href="https://www.noip.com" target="_blank">No-IP</a></li>
                                    <li><a href="https://www.duckdns.org" target="_blank">DuckDNS</a></li>
                                    <li><a href="https://dyn.com" target="_blank">DynDNS</a></li>
                                </ul>
                            </li>
                            <li>احصل على اسم نطاق DDNS (مثل: yourname.ddns.net)</li>
                            <li>في لوحة تحكم MikroTik، أضف DDNS client:
                                <div class="bg-light p-3 mt-3 rounded">
                                    <code>/tool netwatch add host=google.com interval=30s<br>
                                    /ip dns set servers=8.8.8.8,8.8.4.4<br>
                                    /ip cloud set ddns-enabled=yes</code>
                                </div>
                            </li>
                            <li>في الإعدادات، حدد "DDNS" كطريقة الوصول وأدخل بياناتك</li>
                        </ol>
                    </div>
                </div>

                <!-- طريقة IP ثابت -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-network-wired"></i> الطريقة الثانية: عنوان IP ثابت</h5>
                    </div>
                    <div class="card-body">
                        <h6>متطلبات:</h6>
                        <ul>
                            <li>خدمة إنترنت مع عنوان IP ثابت من مزود الخدمة</li>
                            <li>تكوين الراوتر لتوجيه المنفذ 8728 إلى سيرفر MikroTik</li>
                        </ul>

                        <h6>خطوات التكوين:</h6>
                        <ol>
                            <li>احصل على عنوان IP ثابت من مزود الإنترنت</li>
                            <li>في الإعدادات، حدد "عنوان IP ثابت" كطريقة الوصول</li>
                            <li>أدخل عنوان IP الثابت في حقل "عنوان السيرفر"</li>
                        </ol>
                    </div>
                </div>

                <!-- WireGuard للوصول الآمن -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-shield-alt"></i> WireGuard للوصول الآمن (اختياري)</h5>
                    </div>
                    <div class="card-body">
                        <p>للحصول على أمان إضافي، يمكنك استخدام WireGuard VPN:</p>

                        <h6>تكوين WireGuard على MikroTik:</h6>
                        <div class="bg-light p-3 rounded">
                            <code>/interface wireguard add name=wg0 listen-port=51820 private-key="your-private-key"<br>
                            /ip address add address=10.0.0.1/24 interface=wg0<br>
                            /interface wireguard peers add interface=wg0 public-key="client-public-key" allowed-address=10.0.0.2/32</code>
                        </div>

                        <h6>على الجهاز العميل:</h6>
                        <ol>
                            <li>قم بتثبيت WireGuard</li>
                            <li>أنشئ ملف التكوين مع المفاتيح والعنوان</li>
                            <li>اتصل بالشبكة</li>
                        </ol>
                    </div>
                </div>

                <!-- نصائح الأمان -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-lock"></i> نصائح الأمان المهمة</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item">
                                <i class="fas fa-key text-warning"></i>
                                <strong>غير كلمات المرور الافتراضية:</strong> تأكد من تغيير جميع كلمات المرور الافتراضية
                            </li>
                            <li class="list-group-item">
                                <i class="fas fa-firewall text-warning"></i>
                                <strong>تكوين جدار الحماية:</strong> حد من الوصول إلى عناوين IP محددة فقط
                            </li>
                            <li class="list-group-item">
                                <i class="fas fa-user-shield text-warning"></i>
                                <strong>استخدم VPN:</strong> استخدم WireGuard أو OpenVPN للوصول الآمن
                            </li>
                            <li class="list-group-item">
                                <i class="fas fa-clock text-warning"></i>
                                <strong>المراقبة المستمرة:</strong> راقب السجلات بحثاً عن محاولات الوصول غير المصرح بها
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- اختبار الاتصال -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-check-circle"></i> اختبار الاتصال</h5>
                    </div>
                    <div class="card-body">
                        <p>بعد التكوين، يمكنك اختبار الاتصال من أي مكان:</p>
                        <ol>
                            <li>افتح متصفح ويب</li>
                            <li>اذهب إلى: <code>http://your-ddns-domain</code> أو <code>http://your-static-ip</code></li>
                            <li>يجب أن تظهر صفحة تسجيل الدخول</li>
                        </ol>

                        <div class="alert alert-success" role="alert">
                            <i class="fas fa-thumbs-up"></i> إذا نجح الاتصال، فإن التكوين صحيح!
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