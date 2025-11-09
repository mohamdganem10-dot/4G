<?php
// بدء الجلسة
session_start();

// التحقق من تسجيل الدخول
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'غير مصرح لك بالوصول']);
    exit;
}

// تضمين ملف التكوين
require_once 'config.php';

// استخدام RouterOS\Client
use RouterOS\Client;
use RouterOS\Query;

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

try {
    $client = new Client([
        'host' => $mk_host,
        'user' => $mk_user,
        'pass' => $mk_pass,
        'port' => $mk_port
    ]);

    switch ($action) {
        case 'interfaces':
            // الحصول على معلومات الواجهات
            $query = (new Query('/interface/print'));
            $response = $client->query($query)->read();
            echo json_encode(['success' => true, 'data' => $response]);
            break;

        case 'dhcp':
            // الحصول على إعدادات DHCP
            $query = (new Query('/ip/dhcp-server/print'));
            $response = $client->query($query)->read();
            echo json_encode(['success' => true, 'data' => $response]);
            break;

        case 'firewall':
            // الحصول على قواعد جدار الحماية
            $query = (new Query('/ip/firewall/filter/print'));
            $response = $client->query($query)->read();
            echo json_encode(['success' => true, 'data' => $response]);
            break;

        case 'system':
            // الحصول على معلومات النظام المفصلة
            $identity_query = (new Query('/system/identity/print'));
            $identity = $client->query($identity_query)->read();

            $clock_query = (new Query('/system/clock/print'));
            $clock = $client->query($clock_query)->read();

            $resource_query = (new Query('/system/resource/print'));
            $resource = $client->query($resource_query)->read();

            $system_data = array_merge(
                $identity[0] ?? [],
                $clock[0] ?? [],
                $resource[0] ?? []
            );

            echo json_encode(['success' => true, 'data' => $system_data]);
            break;

        case 'ppp':
            // الحصول على إعدادات البروادباند (PPP)
            $query = (new Query('/ppp/active/print'));
            $response = $client->query($query)->read();
            echo json_encode(['success' => true, 'data' => $response]);
            break;

        case 'wireguard':
            // الحصول على إعدادات WireGuard
            $query = (new Query('/interface/wireguard/print'));
            $response = $client->query($query)->read();
            echo json_encode(['success' => true, 'data' => $response]);
            break;

        case 'wireguard_peers':
            // الحصول على أقران WireGuard
            $query = (new Query('/interface/wireguard/peers/print'));
            $response = $client->query($query)->read();
            echo json_encode(['success' => true, 'data' => $response]);
            break;

        case 'wireguard_config':
            // الحصول على تكوين WireGuard التفصيلي
            $interfaces_query = (new Query('/interface/wireguard/print'));
            $interfaces = $client->query($interfaces_query)->read();

            $peers_query = (new Query('/interface/wireguard/peers/print'));
            $peers = $client->query($peers_query)->read();

            echo json_encode([
                'success' => true,
                'interfaces' => $interfaces,
                'peers' => $peers
            ]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'إجراء غير صحيح']);
            break;
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'خطأ في الاتصال بـ MikroTik: ' . $e->getMessage()]);
}
?>