<?php
// ملف التكوين للاتصال بـ MikroTik RouterOS API
// هذا الملف يحتوي على إعدادات الاتصال بالسيرفر

// بيانات الاتصال
$mk_host = "5.16.0.1";
$mk_user = "Abo";
$mk_pass = "19910120";
$mk_port = 8728;

// إعدادات أخرى
define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD', 'password');

// تضمين مكتبة RouterOS إذا كانت مطلوبة
require_once 'vendor/autoload.php';
?>