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

// محاولة الاتصال بـ MikroTik والحصول على قائمة المستخدمين والملفات الشخصية
$users = [];
$profiles = [];
$error_message = '';

try {
    $client = new Client([
        'host' => $mk_host,
        'user' => $mk_user,
        'pass' => $mk_pass,
        'port' => $mk_port
    ]);

    // الحصول على قائمة مستخدمي الهوتسبوت
    $query = (new Query('/ip/hotspot/user/print'));
    $response = $client->query($query)->read();
    $users = $response;

    // الحصول على قائمة الملفات الشخصية
    $query = (new Query('/ip/hotspot/user/profile/print'));
    $response = $client->query($query)->read();
    $profiles = $response;
} catch (Exception $e) {
    $error_message = 'خطأ في الاتصال بـ MikroTik: ' . $e->getMessage();
    // ملفات شخصية افتراضية في حالة عدم الاتصال
    $profiles = [
        ['name' => 'default'],
        ['name' => '1hour'],
        ['name' => '1day'],
        ['name' => '1week'],
        ['name' => '1month']
    ];
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة مستخدمي الهوتسبوت - MikroTik</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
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
                    <a class="nav-link active" href="users.php">إدارة المستخدمين</a>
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>إدارة مستخدمي الهوتسبوت</h1>
            <div>
                <button type="button" class="btn btn-danger me-2" id="bulkDeleteBtn" style="display: none;" onclick="bulkDeleteUsers()">
                    حذف المحدد (<span id="selectedCount">0</span>)
                </button>
                <button type="button" class="btn btn-warning me-2" id="bulkDisableBtn" style="display: none;" onclick="bulkToggleUsers('disable')">
                    تعطيل المحدد
                </button>
                <button type="button" class="btn btn-success me-2" id="bulkEnableBtn" style="display: none;" onclick="bulkToggleUsers('enable')">
                    تشغيل المحدد
                </button>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#bulkAddModal">
                    إضافة حسابات دفعة واحدة
                </button>
            </div>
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

        <?php if (!empty($users)): ?>
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th><input type="checkbox" id="selectAll" onchange="toggleSelectAll()"></th>
                                    <th>الاسم</th>
                                    <th>كلمة المرور</th>
                                    <th>الملف الشخصي</th>
                                    <th>الحالة</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><input type="checkbox" class="user-checkbox" value="<?php echo htmlspecialchars($user['.id'] ?? ''); ?>" onchange="updateBulkActions()"></td>
                                        <td><?php echo htmlspecialchars($user['name'] ?? 'غير محدد'); ?></td>
                                        <td><?php echo htmlspecialchars($user['password'] ?? 'غير محدد'); ?></td>
                                        <td><?php echo htmlspecialchars($user['profile'] ?? 'غير محدد'); ?></td>
                                        <td>
                                            <?php
                                            $disabled = isset($user['disabled']) && $user['disabled'] === 'true';
                                            echo $disabled ? '<span class="badge bg-danger">معطل</span>' : '<span class="badge bg-success">نشط</span>';
                                            ?>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <button type="button" class="btn btn-warning btn-sm" title="تعديل" data-bs-toggle="modal" data-bs-target="#editUserModal" onclick="loadUserData('<?php echo htmlspecialchars($user['.id'] ?? ''); ?>', '<?php echo htmlspecialchars($user['name'] ?? ''); ?>', '<?php echo htmlspecialchars($user['profile'] ?? ''); ?>')">
                                                    <i class="fas fa-edit"></i> تعديل
                                                </button>
                                                <?php if (isset($user['disabled']) && $user['disabled'] === 'true'): ?>
                                                    <a href="toggle_user.php?id=<?php echo urlencode($user['.id'] ?? ''); ?>&action=enable" class="btn btn-success btn-sm" title="تشغيل" onclick="return confirm('هل أنت متأكد من تشغيل هذا المستخدم؟')">
                                                        <i class="fas fa-play"></i> تشغيل
                                                    </a>
                                                <?php else: ?>
                                                    <a href="toggle_user.php?id=<?php echo urlencode($user['.id'] ?? ''); ?>&action=disable" class="btn btn-secondary btn-sm" title="تعطيل" onclick="return confirm('هل أنت متأكد من تعطيل هذا المستخدم؟')">
                                                        <i class="fas fa-pause"></i> تعطيل
                                                    </a>
                                                <?php endif; ?>
                                                <a href="delete_user.php?id=<?php echo urlencode($user['.id'] ?? ''); ?>" class="btn btn-danger btn-sm" title="حذف" onclick="return confirm('هل أنت متأكد من حذف هذا المستخدم؟')">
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
                لا توجد مستخدمين في الهوتسبوت أو حدث خطأ في الاتصال.
            </div>
        <?php endif; ?>
    </div>

    <!-- Bulk Add Modal -->
    <div class="modal fade" id="bulkAddModal" tabindex="-1" aria-labelledby="bulkAddModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="bulkAddModalLabel">إضافة حسابات هوتسبوت دفعة واحدة</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="bulkAddForm">
                    <div class="modal-body">
                        <div id="bulkAddMessage"></div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="bulk_count" class="form-label">عدد الحسابات *</label>
                                    <input type="number" class="form-control" id="bulk_count" name="count" min="1" max="100" value="10" required>
                                </div>
                            </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="bulk_name_length" class="form-label">طول الاسم (بالأرقام) *</label>
                                    <input type="number" class="form-control" id="bulk_name_length" name="name_length" min="4" max="12" value="8" required>
                                    <small class="form-text text-muted">سيتم إنشاء أرقام عشوائية بهذا الطول</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="bulk_password_length" class="form-label">طول كلمة المرور *</label>
                                    <input type="number" class="form-control" id="bulk_password_length" name="password_length" min="3" max="16" value="6" required>
                                    <small class="form-text text-muted">كلمة مرور رقمية عشوائية</small>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="bulk_profile" class="form-label">الملف الشخصي *</label>
                                    <select class="form-select" id="bulk_profile" name="profile" required>
                                        <option value="">اختر الملف الشخصي</option>
                                        <?php foreach ($profiles ?? [] as $prof): ?>
                                            <option value="<?php echo htmlspecialchars($prof['name']); ?>" <?php echo ($prof['name'] === 'default') ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($prof['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="bulk_validity" class="form-label">مدة الصلاحية (بالأيام)</label>
                                    <input type="number" class="form-control" id="bulk_validity" name="validity" min="1" max="365" value="30" placeholder="اتركه فارغاً لمدة غير محدودة">
                                </div>
                            </div>
                        </div>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            سيتم إنشاء ملف PDF بالتصميم المختار (5×10 بطاقات) مع دعم كامل للنصوص العربية
                        </div>
                        <div class="alert alert-info">
                            <strong>ملاحظة:</strong> سيتم إنشاء حسابات بأرقام عشوائية فريدة مع كلمات مرور رقمية عشوائية
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-primary">إنشاء الحسابات</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Modals -->
    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addUserModalLabel">إضافة مستخدم جديد</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="addUserForm" method="POST" action="add_user.php">
                    <div class="modal-body">
                        <div id="addUserMessage"></div>
                        <div class="mb-3">
                            <label for="add_username" class="form-label">اسم المستخدم *</label>
                            <input type="text" class="form-control" id="add_username" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label for="add_password" class="form-label">كلمة المرور *</label>
                            <input type="password" class="form-control" id="add_password" name="password" required>
                        </div>
                        <div class="mb-3">
                            <label for="add_profile" class="form-label">الملف الشخصي</label>
                            <select class="form-select" id="add_profile" name="profile" required>
                                <option value="">اختر الملف الشخصي</option>
                                <?php foreach ($profiles ?? [] as $prof): ?>
                                    <option value="<?php echo htmlspecialchars($prof['name']); ?>" <?php echo ($prof['name'] === 'default') ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($prof['name']); ?>
                                    </option>
                                <?php endforeach; ?>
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

    <!-- Edit User Modal -->
    <div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editUserModalLabel">تعديل المستخدم</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editUserForm" method="POST" action="edit_user.php">
                    <div class="modal-body">
                        <div id="editUserMessage"></div>
                        <input type="hidden" id="edit_user_id" name="user_id">
                        <div class="mb-3">
                            <label for="edit_username" class="form-label">اسم المستخدم *</label>
                            <input type="text" class="form-control" id="edit_username" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_password" class="form-label">كلمة المرور (اتركها فارغة إذا لم تريد تغييرها)</label>
                            <input type="password" class="form-control" id="edit_password" name="password" placeholder="اتركها فارغة للاحتفاظ بالكلمة الحالية">
                        </div>
                        <div class="mb-3">
                            <label for="edit_profile" class="form-label">الملف الشخصي</label>
                            <select class="form-select" id="edit_profile" name="profile">
                                <option value="">اختر الملف الشخصي</option>
                                <?php foreach ($profiles ?? [] as $prof): ?>
                                    <option value="<?php echo htmlspecialchars($prof['name']); ?>">
                                        <?php echo htmlspecialchars($prof['name']); ?>
                                    </option>
                                <?php endforeach; ?>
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
        // تحميل بيانات المستخدم في نافذة التعديل
        function loadUserData(userId, userName, userProfile) {
            document.getElementById('edit_user_id').value = userId;
            document.getElementById('edit_username').value = userName;
            document.getElementById('edit_profile').value = userProfile;
        }

        // معالجة نموذج إضافة المستخدم
        document.getElementById('addUserForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(this);

            fetch('add_user.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(data => {
                if (data.includes('success')) {
                    location.reload();
                } else {
                    document.getElementById('addUserMessage').innerHTML = '<div class="alert alert-danger">حدث خطأ في إضافة المستخدم</div>';
                }
            })
            .catch(error => {
                document.getElementById('addUserMessage').innerHTML = '<div class="alert alert-danger">خطأ في الاتصال</div>';
            });
        });

        // معالجة نموذج تعديل المستخدم
        document.getElementById('editUserForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(this);
            const userId = document.getElementById('edit_user_id').value;
            formData.append('id', userId);

            fetch('edit_user.php?id=' + userId, {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(data => {
                if (data.includes('success')) {
                    location.reload();
                } else {
                    document.getElementById('editUserMessage').innerHTML = '<div class="alert alert-danger">حدث خطأ في تحديث المستخدم</div>';
                }
            })
            .catch(error => {
                document.getElementById('editUserMessage').innerHTML = '<div class="alert alert-danger">خطأ في الاتصال</div>';
            });
        });

        // دوال التحديد المتعدد
        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.user-checkbox');
            checkboxes.forEach(cb => cb.checked = selectAll.checked);
            updateBulkActions();
        }

        function updateBulkActions() {
            const checkboxes = document.querySelectorAll('.user-checkbox:checked');
            const count = checkboxes.length;

            document.getElementById('selectedCount').textContent = count;

            const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
            const bulkDisableBtn = document.getElementById('bulkDisableBtn');
            const bulkEnableBtn = document.getElementById('bulkEnableBtn');

            if (count > 0) {
                bulkDeleteBtn.style.display = 'inline-block';
                bulkDisableBtn.style.display = 'inline-block';
                bulkEnableBtn.style.display = 'inline-block';
            } else {
                bulkDeleteBtn.style.display = 'none';
                bulkDisableBtn.style.display = 'none';
                bulkEnableBtn.style.display = 'none';
            }
        }

        function bulkDeleteUsers() {
            const checkboxes = document.querySelectorAll('.user-checkbox:checked');
            if (checkboxes.length === 0) return;

            if (!confirm('هل أنت متأكد من حذف ' + checkboxes.length + ' مستخدم؟')) return;

            const userIds = Array.from(checkboxes).map(cb => cb.value);

            fetch('bulk_delete_users.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_ids: userIds })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('خطأ: ' + data.message);
                }
            })
            .catch(error => {
                alert('خطأ في الاتصال');
            });
        }

        function bulkToggleUsers(action) {
            const checkboxes = document.querySelectorAll('.user-checkbox:checked');
            if (checkboxes.length === 0) return;

            const actionText = action === 'disable' ? 'تعطيل' : 'تشغيل';
            if (!confirm('هل أنت متأكد من ' + actionText + ' ' + checkboxes.length + ' مستخدم؟')) return;

            const userIds = Array.from(checkboxes).map(cb => cb.value);

            fetch('bulk_toggle_users.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_ids: userIds, action: action })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('خطأ: ' + data.message);
                }
            })
            .catch(error => {
                alert('خطأ في الاتصال');
            });
        }

        // معالجة نموذج إضافة الحسابات دفعة واحدة
        document.getElementById('bulkAddForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(this);
            document.getElementById('bulkAddMessage').innerHTML = '<div class="alert alert-info">جاري إنشاء الحسابات...</div>';

            fetch('bulk_add_users.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('bulkAddMessage').innerHTML = '<div class="alert alert-success">' + data.message + '</div>';

                    // فتح ملف PDF في نافذة جديدة إذا كان متوفراً
                    if (data.pdf_url) {
                        setTimeout(() => {
                            window.open(data.pdf_url, '_blank');
                        }, 1000);
                    }

                    // إعادة تحميل الصفحة بعد 3 ثوانٍ
                    setTimeout(() => {
                        location.reload();
                    }, 3000);
                } else {
                    document.getElementById('bulkAddMessage').innerHTML = '<div class="alert alert-danger">' + (data.message || 'حدث خطأ في إنشاء الحسابات') + '</div>';
                }
            })
            .catch(error => {
                document.getElementById('bulkAddMessage').innerHTML = '<div class="alert alert-danger">خطأ في الاتصال</div>';
            });
        });
    </script>
</body>
</html>