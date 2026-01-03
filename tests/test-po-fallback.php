<?php
/**
 * WordPress Test for .po Fallback Translation Loader
 * 
 * To test in WordPress:
 * 1. Copy this file to your WordPress root: wp-content/plugins/deepseek-chat/tests/test-po-fallback.php
 * 2. Access via: wp-admin/admin.php?page=test-po-fallback
 * 3. Or load via: wp eval-file tests/test-po-fallback.php
 */

// Test: Load translations from .po file without .mo

echo "<h2>🧪 تست Fallback ترجمهٔ .PO</h2>";
echo "<hr>";

// Include WordPress
if (file_exists('../../wp-load.php')) {
    require_once('../../wp-load.php');
}

if (!function_exists('__')) {
    echo "❌ WordPress بارگذاری نشد. دستورات وردپرس دسترس‌پذیر نیستند.";
    exit;
}

echo "<h3>✅ WordPress بارگذاری شد</h3>";
echo "<p>تاریخ: " . date('Y-m-d H:i:s') . "</p>";

// Check if DS_CHAT plugin is loaded
if (!class_exists('DS_Language_Manager')) {
    echo "<p style='color: red;'>❌ DS_Language_Manager کلاس بارگذاری نشده</p>";
    exit;
}

echo "<p style='color: green;'>✅ DS_Language_Manager کلاس موجود است</p>";

// Get WordPress language setting
$wp_lang = get_option('WPLANG', 'en_US');
echo "<h3>⚙️ تنظیمات WordPress</h3>";
echo "<ul>";
echo "<li><strong>WPLANG:</strong> " . esc_html($wp_lang) . "</li>";
echo "<li><strong>لوکیشن پلاگین:</strong> " . esc_html(dirname(dirname(__FILE__))) . "</li>";
echo "<li><strong>فولدر زبان:</strong> " . esc_html(dirname(dirname(__FILE__)) . '/languages') . "</li>";
echo "</ul>";

// Check for .po files
echo "<h3>📁 فایل‌های زبان</h3>";
$lang_dir = dirname(dirname(__FILE__)) . '/languages';
$po_files = glob($lang_dir . '/*.po');
$mo_files = glob($lang_dir . '/*.mo');

echo "<h4>فایل‌های .PO موجود:</h4>";
if (!empty($po_files)) {
    echo "<ul style='color: green;'>";
    foreach ($po_files as $file) {
        $size = filesize($file);
        echo "<li>✅ " . basename($file) . " (" . number_format($size) . " bytes)</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color: red;'>❌ هیچ فایل .PO پیدا نشد</p>";
}

echo "<h4>فایل‌های .MO موجود:</h4>";
if (!empty($mo_files)) {
    echo "<ul>";
    foreach ($mo_files as $file) {
        $size = filesize($file);
        echo "<li>📦 " . basename($file) . " (" . number_format($size) . " bytes)</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color: orange;'>⚠️  هیچ فایل .MO پیدا نشد (fallback استفاده می‌شود)</p>";
}

// Test translations
echo "<h3>🔤 تست ترجمه‌ها</h3>";

$test_strings = [
    'Analytics Dashboard' => 'داشبورد تحلیل و آمار',
    'Total Conversations' => 'کل مکالمات',
    'Total Messages' => 'کل پیام‌ها',
    'Total Leads' => 'کل مخاطبین',
    'Conversion Rate' => 'نرخ تبدیل',
];

echo "<table border='1' cellpadding='10' style='width: 100%;'>";
echo "<tr style='background: #f0f0f0;'>";
echo "<th>اصل (EN)</th>";
echo "<th>انتظار شده (FA)</th>";
echo "<th>نتیجهٔ دریافتی</th>";
echo "<th>وضعیت</th>";
echo "</tr>";

foreach ($test_strings as $original => $expected) {
    // Use __() function which should use the fallback filter
    $translated = __($original, 'ds-chat');
    
    // Check if translation matches expected
    $is_translated = ($translated !== $original);
    $is_correct = ($translated === $expected);
    
    echo "<tr>";
    echo "<td>" . esc_html($original) . "</td>";
    echo "<td>" . esc_html($expected) . "</td>";
    echo "<td>" . esc_html($translated) . "</td>";
    echo "<td>";
    
    if ($is_correct) {
        echo "<span style='color: green; font-weight: bold;'>✅ صحیح</span>";
    } elseif ($is_translated) {
        echo "<span style='color: orange;'>⚠️  ترجمه شد اما متفاوت</span>";
    } else {
        echo "<span style='color: red;'>❌ ترجمه نشد</span>";
    }
    
    echo "</td>";
    echo "</tr>";
}

echo "</table>";

// Log file check
echo "<h3>📋 خطاها و هشدارها</h3>";
$wp_error_log = WP_CONTENT_DIR . '/debug.log';
if (file_exists($wp_error_log)) {
    echo "<p>✅ فایل debug.log موجود است</p>";
    $tail = shell_exec("tail -20 " . escapeshellarg($wp_error_log));
    echo "<pre style='background: #f5f5f5; padding: 10px; overflow-x: auto;'>";
    echo esc_html($tail ?? 'خطا در خواندن فایل');
    echo "</pre>";
} else {
    echo "<p style='color: orange;'>⚠️  فایل debug.log پیدا نشد (نمی‌توانیم خطاها را بررسی کنیم)</p>";
}

echo "<hr>";
echo "<p style='font-size: 12px; color: #666;'>تست کامل شد - " . date('Y-m-d H:i:s') . "</p>";
