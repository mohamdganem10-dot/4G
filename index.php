<?php
// بدء الجلسة
session_start();

// التحقق من تسجيل الدخول
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    // إعادة التوجيه إلى لوحة التحكم إذا كان المستخدم مسجل دخول
    header('Location: dashboard.php');
    exit;
} else {
    // إعادة التوجيه إلى صفحة تسجيل الدخول إذا لم يكن مسجل دخول
    header('Location: login.php');
    exit;
}
?>

<link rel="manifest" href="manifest.json">
<script>
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js')
    .then(() => console.log('Service Worker registered'))
    .catch(err => console.log('Service Worker failed', err));
}
</script>
