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

// معالجة حفظ التصميم
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $card_settings = [
        'network_name' => $_POST['network_name'] ?? '4G WiFi',
        'logo_url' => $_POST['logo_url'] ?? '',
        'background_color' => $_POST['background_color'] ?? '#ffffff',
        'text_color' => $_POST['text_color'] ?? '#000000',
        'border_color' => $_POST['border_color'] ?? '#000000',
        'font_size' => (int)($_POST['font_size'] ?? 12),
        'show_logo' => isset($_POST['show_logo']),
        'show_network_name' => isset($_POST['show_network_name']),
        'card_width' => (int)($_POST['card_width'] ?? 35),
        'card_height' => (int)($_POST['card_height'] ?? 20),
        'layout' => $_POST['layout'] ?? 'horizontal'
    ];

    // حفظ الإعدادات في ملف
    file_put_contents('card_settings.json', json_encode($card_settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    $message = 'تم حفظ إعدادات التصميم بنجاح';
    $message_type = 'success';
}

// تحميل الإعدادات المحفوظة
$card_settings = [];
if (file_exists('card_settings.json')) {
    $card_settings = json_decode(file_get_contents('card_settings.json'), true);
}

// قيم افتراضية
$default_settings = [
    'network_name' => '4G WiFi',
    'logo_url' => '',
    'background_color' => '#ffffff',
    'text_color' => '#000000',
    'border_color' => '#000000',
    'font_size' => 12,
    'show_logo' => true,
    'show_network_name' => true,
    'card_width' => 35,
    'card_height' => 20,
    'layout' => 'horizontal'
];

$settings = array_merge($default_settings, $card_settings);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تصميم البطاقات - MikroTik</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .card-preview {
            border: 2px dashed #dee2e6;
            padding: 20px;
            margin: 20px 0;
            background: #f8f9fa;
        }
        .preview-card {
            border: 1px solid #000;
            border-radius: 4px;
            padding: 2mm;
            background: white;
            display: inline-block;
            margin: 5px;
            font-size: 10px;
            width: 35mm;
            height: 20mm;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        .color-picker {
            width: 50px;
            height: 30px;
            border: 1px solid #ccc;
            cursor: pointer;
        }
        .settings-section {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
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
                    <a class="nav-link" href="dashboard.php">الرئيسية</a>
                    <a class="nav-link" href="users.php">إدارة المستخدمين</a>
                    <a class="nav-link active" href="card_designer.php">تصميم البطاقات</a>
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
        <div class="row">
            <div class="col-md-8">
                <h1 class="mb-4">تصميم بطاقات WiFi</h1>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>" role="alert">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <!-- إعدادات عامة -->
                    <div class="settings-section">
                        <h5>إعدادات عامة</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="network_name" class="form-label">اسم الشبكة</label>
                                    <input type="text" class="form-control" id="network_name" name="network_name" value="<?php echo htmlspecialchars($settings['network_name']); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="logo_url" class="form-label">رابط الشعار (اختياري)</label>
                                    <input type="url" class="form-control" id="logo_url" name="logo_url" value="<?php echo htmlspecialchars($settings['logo_url']); ?>" placeholder="https://example.com/logo.png">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="show_network_name" name="show_network_name" <?php echo $settings['show_network_name'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="show_network_name">
                                        عرض اسم الشبكة
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="show_logo" name="show_logo" <?php echo $settings['show_logo'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="show_logo">
                                        عرض الشعار
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ألوان -->
                    <div class="settings-section">
                        <h5>ألوان البطاقة</h5>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="background_color" class="form-label">لون الخلفية</label>
                                    <input type="color" class="form-control color-picker" id="background_color" name="background_color" value="<?php echo htmlspecialchars($settings['background_color']); ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="text_color" class="form-label">لون النص</label>
                                    <input type="color" class="form-control color-picker" id="text_color" name="text_color" value="<?php echo htmlspecialchars($settings['text_color']); ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="border_color" class="form-label">لون الحدود</label>
                                    <input type="color" class="form-control color-picker" id="border_color" name="border_color" value="<?php echo htmlspecialchars($settings['border_color']); ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- حجم وخط -->
                    <div class="settings-section">
                        <h5>حجم البطاقة والخط</h5>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="card_width" class="form-label">عرض البطاقة (mm)</label>
                                    <input type="number" class="form-control" id="card_width" name="card_width" value="<?php echo htmlspecialchars($settings['card_width']); ?>" min="20" max="50">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="card_height" class="form-label">ارتفاع البطاقة (mm)</label>
                                    <input type="number" class="form-control" id="card_height" name="card_height" value="<?php echo htmlspecialchars($settings['card_height']); ?>" min="15" max="30">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="font_size" class="form-label">حجم الخط (px)</label>
                                    <input type="number" class="form-control" id="font_size" name="font_size" value="<?php echo htmlspecialchars($settings['font_size']); ?>" min="8" max="16">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- تخطيط -->
                    <div class="settings-section">
                        <h5>تخطيط البطاقة</h5>
                        <div class="mb-3">
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="layout" id="layout_horizontal" value="horizontal" <?php echo $settings['layout'] === 'horizontal' ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="layout_horizontal">
                                    أفقي (USER | PASSWORD)
                                </label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="layout" id="layout_vertical" value="vertical" <?php echo $settings['layout'] === 'vertical' ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="layout_vertical">
                                    عمودي (USER تحت PASSWORD)
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="users.php" class="btn btn-secondary">العودة</a>
                        <button type="submit" class="btn btn-primary">حفظ التصميم</button>
                    </div>
                </form>
            </div>

            <div class="col-md-4">
                <h5>معاينة البطاقة</h5>
                <div class="card-preview">
                    <div class="preview-card" id="previewCard" style="
                        background-color: <?php echo htmlspecialchars($settings['background_color']); ?>;
                        color: <?php echo htmlspecialchars($settings['text_color']); ?>;
                        border-color: <?php echo htmlspecialchars($settings['border_color']); ?>;
                        font-size: <?php echo htmlspecialchars($settings['font_size']); ?>px;
                        width: <?php echo htmlspecialchars($settings['card_width']); ?>mm;
                        height: <?php echo htmlspecialchars($settings['card_height']); ?>mm;
                    ">
                        <?php if ($settings['show_network_name']): ?>
                            <div class="network-name" style="font-size: <?php echo $settings['font_size'] - 2; ?>px; font-weight: bold; color: <?php echo htmlspecialchars($settings['text_color']); ?>; text-align: center; margin-bottom: 2px;">
                                <?php echo htmlspecialchars($settings['network_name']); ?>
                            </div>
                        <?php endif; ?>

                        <div class="credentials-container" style="display: flex; justify-content: space-between; width: 100%; gap: 1mm;">
                            <div class="user-section" style="display: flex; flex-direction: column; align-items: center; flex: 1;">
                                <div class="user-label" style="font-size: <?php echo $settings['font_size'] - 4; ?>px; font-weight: bold;">USER</div>
                                <div class="user-box" style="border: 1px solid <?php echo htmlspecialchars($settings['border_color']); ?>; padding: 1mm; font-size: <?php echo $settings['font_size'] - 2; ?>px; font-weight: bold; text-align: center; width: 100%; min-height: 4mm; background: #f9f9f9;">123456</div>
                            </div>
                            <div class="pass-section" style="display: flex; flex-direction: column; align-items: center; flex: 1;">
                                <div class="pass-label" style="font-size: <?php echo $settings['font_size'] - 4; ?>px; font-weight: bold;">PASSWORD</div>
                                <div class="pass-box" style="border: 1px solid <?php echo htmlspecialchars($settings['border_color']); ?>; padding: 1mm; font-size: <?php echo $settings['font_size'] - 2; ?>px; font-weight: bold; text-align: center; width: 100%; min-height: 4mm; background: #f9f9f9;">7890</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="alert alert-info">
                    <strong>ملاحظة:</strong> التغييرات تُطبق فوراً في المعاينة ولكن يجب حفظها لتأثيرها على البطاقات المطبوعة.
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // تحديث المعاينة فوراً عند تغيير الإعدادات
        document.querySelectorAll('input, select').forEach(element => {
            element.addEventListener('input', updatePreview);
            element.addEventListener('change', updatePreview);
        });

        function updatePreview() {
            const networkName = document.getElementById('network_name').value;
            const backgroundColor = document.getElementById('background_color').value;
            const textColor = document.getElementById('text_color').value;
            const borderColor = document.getElementById('border_color').value;
            const fontSize = document.getElementById('font_size').value;
            const cardWidth = document.getElementById('card_width').value;
            const cardHeight = document.getElementById('card_height').value;
            const showNetworkName = document.getElementById('show_network_name').checked;

            const previewCard = document.getElementById('previewCard');
            const networkNameDiv = previewCard.querySelector('.network-name');

            previewCard.style.backgroundColor = backgroundColor;
            previewCard.style.color = textColor;
            previewCard.style.borderColor = borderColor;
            previewCard.style.fontSize = fontSize + 'px';
            previewCard.style.width = cardWidth + 'mm';
            previewCard.style.height = cardHeight + 'mm';

            if (networkNameDiv) {
                networkNameDiv.textContent = networkName;
                networkNameDiv.style.display = showNetworkName ? 'block' : 'none';
            }

            // تحديث ألوان الحدود والخلفيات
            previewCard.querySelectorAll('.user-box, .pass-box').forEach(box => {
                box.style.borderColor = borderColor;
            });
        }
    </script>
</body>
</html>