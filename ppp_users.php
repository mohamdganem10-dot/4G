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

// محاولة الاتصال بـ MikroTik والحصول على قائمة مستخدمي PPP
$ppp_users = [];
$ppp_profiles = [];
$error_message = '';

try {
    $client = new Client([
        'host' => $mk_host,
        'user' => $mk_user,
        'pass' => $mk_pass,
        'port' => $mk_port
    ]);

    // الحصول على قائمة مستخدمي PPP
    $query = (new Query('/ppp/secret/print'));
    $response = $client->query($query)->read();
    $ppp_users = $response;

    // الحصول على قائمة ملفات PPP الشخصية
    $query = (new Query('/ppp/profile/print'));
    $response = $client->query($query)->read();
    $ppp_profiles = $response;
} catch (Exception $e) {
    $error_message = 'خطأ في الاتصال بـ MikroTik: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة مستخدمي البروادباند - MikroTik</title>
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
                    <a class="nav-link" href="users.php">إدارة مستخدمي الهوتسبوت</a>
                    <a class="nav-link active" href="ppp_users.php">إدارة مستخدمي البروادباند</a>
                    <a class="nav-link" href="logout.php">تسجيل الخروج</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>إدارة مستخدمي البروادباند (PPP)</h1>
            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addPPPUserModal">
                إضافة مستخدم PPP جديد
            </button>
        </div>

        <?php if ($error_message): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['message'])): ?>
            <div class="alert alert-<?php echo htmlspecialchars($_GET['type'] ?? 'info'); ?>" role="alert">
                <?php echo htmlspecialchars($_GET['message']); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($ppp_users)): ?>
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>الاسم</th>
                                    <th>كلمة المرور</th>
                                    <th>الملف الشخصي</th>
                                    <th>الخدمة</th>
                                    <th>الحالة</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ppp_users as $user): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($user['name'] ?? 'غير محدد'); ?></td>
                                        <td><?php echo htmlspecialchars($user['password'] ?? 'غير محدد'); ?></td>
                                        <td><?php echo htmlspecialchars($user['profile'] ?? 'غير محدد'); ?></td>
                                        <td><?php echo htmlspecialchars($user['service'] ?? 'غير محدد'); ?></td>
                                        <td>
                                            <?php
                                            $disabled = isset($user['disabled']) && $user['disabled'] === 'true';
                                            echo $disabled ? '<span class="badge bg-danger">معطل</span>' : '<span class="badge bg-success">نشط</span>';
                                            ?>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <button type="button" class="btn btn-warning btn-sm" title="تعديل" onclick="loadPPPUserData('<?php echo htmlspecialchars($user['.id'] ?? ''); ?>', '<?php echo htmlspecialchars($user['name'] ?? ''); ?>', '<?php echo htmlspecialchars($user['profile'] ?? ''); ?>', '<?php echo htmlspecialchars($user['service'] ?? ''); ?>')">
                                                    <i class="fas fa-edit"></i> تعديل
                                                </button>
                                                <?php if (isset($user['disabled']) && $user['disabled'] === 'true'): ?>
                                                    <a href="toggle_ppp_user.php?id=<?php echo urlencode($user['.id'] ?? ''); ?>&action=enable" class="btn btn-success btn-sm" title="تشغيل" onclick="return confirm('هل أنت متأكد من تشغيل هذا المستخدم؟')">
                                                        <i class="fas fa-play"></i> تشغيل
                                                    </a>
                                                <?php else: ?>
                                                    <a href="toggle_ppp_user.php?id=<?php echo urlencode($user['.id'] ?? ''); ?>&action=disable" class="btn btn-secondary btn-sm" title="تعطيل" onclick="return confirm('هل أنت متأكد من تعطيل هذا المستخدم؟')">
                                                        <i class="fas fa-pause"></i> تعطيل
                                                    </a>
                                                <?php endif; ?>
                                                <a href="delete_ppp_user.php?id=<?php echo urlencode($user['.id'] ?? ''); ?>" class="btn btn-danger btn-sm" title="حذف" onclick="return confirm('هل أنت متأكد من حذف هذا المستخدم؟')">
                                                    <i class="fas fa-trash"></i> حذف
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-info" role="alert">
                لا توجد مستخدمي PPP أو حدث خطأ في الاتصال.
            </div>
        <?php endif; ?>
    </div>

    <!-- Modals -->
    <!-- Add PPP User Modal -->
    <div class="modal fade" id="addPPPUserModal" tabindex="-1" aria-labelledby="addPPPUserModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addPPPUserModalLabel">إضافة مستخدم PPP جديد</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="addPPPUserForm">
                    <div class="modal-body">
                        <div id="addPPPUserMessage"></div>
                        <div class="mb-3">
                            <label for="add_ppp_username" class="form-label">اسم المستخدم *</label>
                            <input type="text" class="form-control" id="add_ppp_username" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label for="add_ppp_password" class="form-label">كلمة المرور *</label>
                            <input type="password" class="form-control" id="add_ppp_password" name="password" required>
                        </div>
                        <div class="mb-3">
                            <label for="add_ppp_profile" class="form-label">الملف الشخصي</label>
                            <select class="form-select" id="add_ppp_profile" name="profile">
                                <option value="">اختر الملف الشخصي</option>
                                <?php foreach ($ppp_profiles as $prof): ?>
                                    <option value="<?php echo htmlspecialchars($prof['name']); ?>" <?php echo ($prof['name'] === 'default') ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($prof['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="add_ppp_service" class="form-label">نوع الخدمة</label>
                            <select class="form-select" id="add_ppp_service" name="service">
                                <option value="pppoe">PPPoE</option>
                                <option value="pptp">PPTP</option>
                                <option value="l2tp">L2TP</option>
                                <option value="ovpn">OpenVPN</option>
                                <option value="sstp">SSTP</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-primary">إضافة المستخدم</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit PPP User Modal -->
    <div class="modal fade" id="editPPPUserModal" tabindex="-1" aria-labelledby="editPPPUserModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editPPPUserModalLabel">تعديل مستخدم PPP</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editPPPUserForm">
                    <div class="modal-body">
                        <div id="editPPPUserMessage"></div>
                        <input type="hidden" id="edit_ppp_user_id" name="user_id">
                        <div class="mb-3">
                            <label for="edit_ppp_username" class="form-label">اسم المستخدم *</label>
                            <input type="text" class="form-control" id="edit_ppp_username" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_ppp_password" class="form-label">كلمة المرور (اتركها فارغة إذا لم تريد تغييرها)</label>
                            <input type="password" class="form-control" id="edit_ppp_password" name="password" placeholder="اتركها فارغة للاحتفاظ بالكلمة الحالية">
                        </div>
                        <div class="mb-3">
                            <label for="edit_ppp_profile" class="form-label">الملف الشخصي</label>
                            <select class="form-select" id="edit_ppp_profile" name="profile">
                                <option value="">اختر الملف الشخصي</option>
                                <?php foreach ($ppp_profiles as $prof): ?>
                                    <option value="<?php echo htmlspecialchars($prof['name']); ?>">
                                        <?php echo htmlspecialchars($prof['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="edit_ppp_service" class="form-label">نوع الخدمة</label>
                            <select class="form-select" id="edit_ppp_service" name="service">
                                <option value="pppoe">PPPoE</option>
                                <option value="pptp">PPTP</option>
                                <option value="l2tp">L2TP</option>
                                <option value="ovpn">OpenVPN</option>
                                <option value="sstp">SSTP</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-primary">تحديث المستخدم</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // تحميل بيانات مستخدم PPP في نافذة التعديل
        function loadPPPUserData(userId, userName, userProfile, userService) {
            document.getElementById('edit_ppp_user_id').value = userId;
            document.getElementById('edit_ppp_username').value = userName;
            document.getElementById('edit_ppp_profile').value = userProfile;
            document.getElementById('edit_ppp_service').value = userService;
            new bootstrap.Modal(document.getElementById('editPPPUserModal')).show();
        }

        // معالجة نموذج إضافة مستخدم PPP
        document.getElementById('addPPPUserForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(this);

            fetch('add_ppp_user.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    document.getElementById('addPPPUserMessage').innerHTML = '<div class="alert alert-danger">' + (data.message || 'حدث خطأ في إضافة المستخدم') + '</div>';
                }
            })
            .catch(error => {
                document.getElementById('addPPPUserMessage').innerHTML = '<div class="alert alert-danger">خطأ في الاتصال</div>';
            });
        });

        // معالجة نموذج تعديل مستخدم PPP
        document.getElementById('editPPPUserForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(this);
            const userId = document.getElementById('edit_ppp_user_id').value;
            formData.append('id', userId);

            fetch('edit_ppp_user.php?id=' + userId, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    document.getElementById('editPPPUserMessage').innerHTML = '<div class="alert alert-danger">' + (data.message || 'حدث خطأ في تحديث المستخدم') + '</div>';
                }
            })
            .catch(error => {
                document.getElementById('editPPPUserMessage').innerHTML = '<div class="alert alert-danger">خطأ في الاتصال</div>';
            });
        });
    </script>
</body>
</html>