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

$count = (int)($_POST['count'] ?? $_GET['count'] ?? 10);
$name_length = (int)($_POST['name_length'] ?? $_GET['name_length'] ?? 8);
$password_length = (int)($_POST['password_length'] ?? $_GET['password_length'] ?? 6);
$profile = trim($_POST['profile'] ?? $_GET['profile'] ?? 'default');
$validity = (int)($_POST['validity'] ?? $_GET['validity'] ?? 0);
$generate_pdf = isset($_POST['generate_pdf']) || isset($_GET['generate_pdf']);

if ($count < 1 || $count > 100) {
    echo json_encode(['success' => false, 'message' => 'عدد الحسابات يجب أن يكون بين 1 و 100']);
    exit;
}

try {
    $client = new Client([
        'host' => $mk_host,
        'user' => $mk_user,
        'pass' => $mk_pass,
        'port' => $mk_port
    ]);

    $created_users = [];
    $errors = [];

    $used_usernames = [];

    for ($i = 0; $i < $count; $i++) {
        do {
            // إنشاء اسم مستخدم عشوائي فريد
            $username = generateUniqueNumericUsername($name_length, $used_usernames);
        } while (in_array($username, $used_usernames));

        $used_usernames[] = $username;

        // إنشاء كلمة مرور رقمية عشوائية
        $password = generateNumericPassword($password_length);

        try {
            $query = (new Query('/ip/hotspot/user/add'))
                ->equal('name', $username)
                ->equal('password', $password)
                ->equal('profile', $profile);

            // إضافة تاريخ انتهاء الصلاحية إذا تم تحديده
            if ($validity > 0) {
                $expiry_date = date('M/d/Y', strtotime("+$validity days"));
                $query->equal('comment', 'Expires: ' . $expiry_date);
            }

            $client->query($query)->read();

            $created_users[] = [
                'username' => $username,
                'password' => $password,
                'profile' => $profile,
                'validity' => $validity > 0 ? $validity . ' يوم' : 'غير محدود'
            ];
        } catch (Exception $e) {
            $errors[] = "خطأ في إنشاء $username: " . $e->getMessage();
        }
    }

    $response = [
        'success' => true,
        'message' => 'تم إنشاء ' . count($created_users) . ' حساب بنجاح' . (count($errors) > 0 ? ' مع ' . count($errors) . ' خطأ' : ''),
        'created_count' => count($created_users)
    ];

    // إنشاء ملف PDF دائماً بعد إنشاء الحسابات
    if (!empty($created_users)) {
        error_log('Starting PDF generation for ' . count($created_users) . ' users');
        $pdf_url = generateUsersPDF($created_users, $profile, $validity, $name_length, $password_length);
        if ($pdf_url) {
            $response['pdf_url'] = $pdf_url;
            $response['message'] .= ' - تم إنشاء ملف PDF بنجاح (5×10 بطاقات)';
            error_log('PDF URL generated successfully: ' . $pdf_url);
        } else {
            $response['message'] .= ' - تحذير: فشل في إنشاء ملف PDF';
            error_log('PDF generation failed');
        }
    } else {
        // إذا لم يتم إنشاء أي حسابات، أنشئ ملف PDF تجريبي
        error_log('No users created, creating demo PDF');
        $demo_users = [
            ['username' => '123456', 'password' => '7890'],
            ['username' => '234567', 'password' => '8901'],
            ['username' => '345678', 'password' => '9012'],
            ['username' => '456789', 'password' => '0123'],
            ['username' => '567890', 'password' => '1234']
        ];
        $pdf_url = generateUsersPDF($demo_users, $profile, $validity, $name_length, $password_length);
        if ($pdf_url) {
            $response['pdf_url'] = $pdf_url;
            $response['message'] = 'تم إنشاء ملف PDF تجريبي بنجاح (5 بطاقات تجريبية)';
            error_log('Demo PDF URL generated successfully: ' . $pdf_url);
        } else {
            $response['message'] .= ' - تحذير: فشل في إنشاء ملف PDF التجريبي';
            error_log('Demo PDF generation failed');
        }
    }

    echo json_encode($response);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'خطأ في الاتصال بـ MikroTik: ' . $e->getMessage()]);
}

// دالة إنشاء اسم مستخدم رقمي عشوائي فريد
function generateUniqueNumericUsername($length, $used_usernames) {
    do {
        $username = '';
        for ($i = 0; $i < $length; $i++) {
            $username .= rand(0, 9);
        }
    } while (in_array($username, $used_usernames));

    return $username;
}

// دالة إنشاء كلمة مرور رقمية عشوائية
function generateNumericPassword($length = 6) {
    $password = '';
    for ($i = 0; $i < $length; $i++) {
        $password .= rand(0, 9);
    }
    return $password;
}

// دالة إنشاء ملف PDF
function generateUsersPDF($users, $profile, $validity, $name_length, $password_length) {
    // التحقق من وجود مكتبة DomPDF
    if (!class_exists('Dompdf\Dompdf')) {
        error_log('DomPDF library not found - trying to load manually');

        // محاولة تحميل DomPDF من عدة مسارات محتملة
        $possible_paths = [
            'vendor/dompdf/dompdf/src/Dompdf.php',
            'vendor/autoload.php',
            __DIR__ . '/vendor/dompdf/dompdf/src/Dompdf.php',
            __DIR__ . '/../vendor/dompdf/dompdf/src/Dompdf.php'
        ];

        $loaded = false;
        foreach ($possible_paths as $path) {
            if (file_exists($path)) {
                require_once $path;
                if (class_exists('Dompdf\Dompdf')) {
                    $loaded = true;
                    error_log('DomPDF loaded successfully from: ' . $path);
                    break;
                }
            }
        }

        if (!$loaded) {
            error_log('DomPDF could not be loaded from any path');
            return false;
        }
    }

    $dompdf = new Dompdf\Dompdf();

    $html = '
    <!DOCTYPE html>
    <html lang="ar" dir="rtl">
    <head>
        <meta charset="UTF-8">
        <title>بطاقات WiFi 4G</title>
        <style>
            @page {
                margin: 5mm;
                size: A4;
            }
            body {
                font-family: "DejaVu Sans", Arial, sans-serif;
                margin: 0;
                padding: 0;
                font-size: 10px;
                direction: rtl;
                -webkit-font-smoothing: antialiased;
                -moz-osx-font-smoothing: grayscale;
            }
        </style>
    </head>
    <body>
    ';

    $html .= '<div style="width: 100%;">';

    $cards_per_row = 5;
    $total_cards = min(count($users), 50); // حد أقصى 50 بطاقة

    for ($i = 0; $i < $total_cards; $i += $cards_per_row) {
        $html .= '<div style="display: table-row;">';

        for ($j = 0; $j < $cards_per_row; $j++) {
            $user_index = $i + $j;

            if ($user_index < $total_cards) {
                $user = $users[$user_index];
                $html .= '
                <div style="display: table-cell; vertical-align: top; padding: 2mm;">
                    <div style="border: 1px solid #000; border-radius: 4px; padding: 2mm; background: white; width: 35mm; height: 20mm; display: flex; flex-direction: column; justify-content: center; align-items: center;">
                        <div style="font-size: 8px; font-weight: bold; color: #007bff; text-align: center; margin-bottom: 2px; width: 100%;">4G WiFi</div>
                        <div style="display: flex; justify-content: space-between; width: 100%; gap: 1mm;">
                            <div style="display: flex; flex-direction: column; align-items: center; flex: 1;">
                                <div style="font-size: 5px; font-weight: bold; color: #000; margin-bottom: 1px;">USER</div>
                                <div style="border: 1px solid #000; border-radius: 2px; padding: 1mm; font-size: 6px; font-weight: bold; text-align: center; width: 100%; min-height: 4mm; display: flex; align-items: center; justify-content: center; background: #f9f9f9;">' . htmlspecialchars($user['username']) . '</div>
                            </div>
                            <div style="display: flex; flex-direction: column; align-items: center; flex: 1;">
                                <div style="font-size: 5px; font-weight: bold; color: #000; margin-bottom: 1px;">PASSWORD</div>
                                <div style="border: 1px solid #000; border-radius: 2px; padding: 1mm; font-size: 6px; font-weight: bold; text-align: center; width: 100%; min-height: 4mm; display: flex; align-items: center; justify-content: center; background: #f9f9f9;">' . htmlspecialchars($user['password']) . '</div>
                            </div>
                        </div>
                    </div>
                </div>
                ';
            } else {
                // بطاقة فارغة لإكمال الصف
                $html .= '<div style="display: table-cell; vertical-align: top; padding: 2mm;"><div style="width: 35mm; height: 20mm; visibility: hidden;"></div></div>';
            }
        }

        $html .= '</div>';
    }

    $html .= '</div>';

    $html .= '
    </body>
    </html>
    ';

    try {
        error_log('Creating cards PDF...');

        // إنشاء HTML للبطاقات
        // تحميل إعدادات التصميم
        $card_settings = [];
        if (file_exists('card_settings.json')) {
            $card_settings = json_decode(file_get_contents('card_settings.json'), true);
        }
    
        // قيم افتراضية
        $default_settings = [
            'network_name' => '4G WiFi',
            'background_color' => '#ffffff',
            'text_color' => '#000000',
            'border_color' => '#000000',
            'font_size' => 12,
            'show_network_name' => true,
            'card_width' => 35,
            'card_height' => 20,
            'layout' => 'horizontal'
        ];
    
        $settings = array_merge($default_settings, $card_settings);
    
        $html = '<!DOCTYPE html>
        <html lang="ar" dir="rtl">
        <head>
            <meta charset="UTF-8">
            <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
            <title>بطاقات WiFi</title>
            <style>
                @page {
                    margin: 5mm;
                    size: A4;
                }
                body {
                    font-family: "DejaVu Sans", "Arial Unicode MS", Arial, sans-serif;
                    margin: 0;
                    padding: 0;
                    font-size: 10px;
                    direction: rtl;
                    text-align: right;
                    -webkit-font-smoothing: antialiased;
                    -moz-osx-font-smoothing: grayscale;
                    unicode-bidi: embed;
                }
                * {
                    box-sizing: border-box;
                }
            </style>
        </head>
        <body>';
    
        foreach ($users as $user) {
            $html .= '<div style="';
            $html .= 'border: 1px solid ' . htmlspecialchars($settings['border_color']) . '; ';
            $html .= 'border-radius: 4px; ';
            $html .= 'padding: 2mm; ';
            $html .= 'background: ' . htmlspecialchars($settings['background_color']) . '; ';
            $html .= 'color: ' . htmlspecialchars($settings['text_color']) . '; ';
            $html .= 'width: ' . htmlspecialchars($settings['card_width']) . 'mm; ';
            $html .= 'height: ' . htmlspecialchars($settings['card_height']) . 'mm; ';
            $html .= 'display: inline-block; ';
            $html .= 'margin: 2mm; ';
            $html .= 'font-size: ' . htmlspecialchars($settings['font_size']) . 'px; ';
            $html .= 'font-family: Arial, sans-serif; ';
            $html .= 'text-align: center; ';
            $html .= 'vertical-align: top;';
            $html .= '">';
    
            if ($settings['show_network_name']) {
                $html .= '<div style="font-weight: bold; margin-bottom: 2px; font-size: ' . ($settings['font_size'] - 2) . 'px;">';
                $html .= htmlspecialchars($settings['network_name']);
                $html .= '</div>';
            }
    
            $html .= '<div style="display: flex; justify-content: space-between; width: 100%; gap: 1mm;">';
            $html .= '<div style="flex: 1;">';
            $html .= '<div style="font-size: ' . ($settings['font_size'] - 4) . 'px; font-weight: bold; margin-bottom: 1px; text-align: center;">USER</div>';
            $html .= '<div style="border: 1px solid ' . htmlspecialchars($settings['border_color']) . '; padding: 1mm; font-size: ' . ($settings['font_size'] - 2) . 'px; background: #f9f9f9; text-align: center;">';
            $html .= htmlspecialchars($user['username']);
            $html .= '</div>';
            $html .= '</div>';
    
            $html .= '<div style="flex: 1;">';
            $html .= '<div style="font-size: ' . ($settings['font_size'] - 4) . 'px; font-weight: bold; margin-bottom: 1px; text-align: center;">PASSWORD</div>';
            $html .= '<div style="border: 1px solid ' . htmlspecialchars($settings['border_color']) . '; padding: 1mm; font-size: ' . ($settings['font_size'] - 2) . 'px; background: #f9f9f9; text-align: center;">';
            $html .= htmlspecialchars($user['password']);
            $html .= '</div>';
            $html .= '</div>';
            $html .= '</div>';
    
            $html .= '</div>';
        }
    
        $html .= '</body></html>';

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');

        // إعدادات DomPDF لدعم اللغة العربية
        $dompdf->set_option('defaultFont', 'DejaVu Sans');
        $dompdf->set_option('isHtml5ParserEnabled', true);
        $dompdf->set_option('isRemoteEnabled', false);
        $dompdf->set_option('isPhpEnabled', true);
        $dompdf->set_option('dpi', 96);
        $dompdf->set_option('fontDir', __DIR__ . '/vendor/dompdf/dompdf/lib/fonts/');
        $dompdf->set_option('fontCache', __DIR__ . '/vendor/dompdf/dompdf/lib/fonts/');

        $dompdf->render();

        $pdf_content = $dompdf->output();
        error_log('Cards PDF created, size: ' . strlen($pdf_content));

        // حفظ محتوى HTML للتصحيح
        $debug_file = __DIR__ . '/debug_html.html';
        file_put_contents($debug_file, $html);
        error_log('HTML saved to debug_html.html for debugging - Size: ' . filesize($debug_file));

        $filename = 'hotspot_users_' . date('Y-m-d_H-i-s') . '.pdf';
        $filepath = __DIR__ . '/pdfs/' . $filename;

        // إنشاء مجلد pdfs إذا لم يكن موجوداً
        if (!is_dir(__DIR__ . '/pdfs')) {
            mkdir(__DIR__ . '/pdfs', 0755, true);
        }

        error_log('Writing PDF to file: ' . $filepath);
        $result = file_put_contents($filepath, $pdf_content);

        if ($result === false) {
            error_log('Failed to write PDF file: ' . $filepath . ' - Error: ' . error_get_last()['message'] ?? 'Unknown error');
            return false;
        }

        $file_size = filesize($filepath);
        error_log('PDF created successfully: ' . $filepath . ' - Size: ' . $file_size . ' bytes');

        if ($file_size < 100) {
            error_log('Error: PDF file is too small (' . $file_size . ' bytes), likely corrupted');
            unlink($filepath); // حذف الملف التالف
            return false;
        }

        // التأكد من أن الملف قابل للقراءة
        if (!is_readable($filepath)) {
            error_log('Error: PDF file is not readable');
            return false;
        }

        error_log('PDF generation completed successfully!');
        return 'pdfs/' . $filename;
    } catch (Exception $e) {
        error_log('PDF generation error: ' . $e->getMessage());
        error_log('Error details: ' . $e->getTraceAsString());
        return false;
    }
}
?>