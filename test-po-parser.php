<?php
/**
 * Test script for .po parser
 * Run: php test-po-parser.php
 */

// Simple .po parser for testing
function parse_po_file($po_file) {
    $translations = [];
    
    if (!file_exists($po_file)) {
        echo "❌ فایل پیدا نشد: $po_file\n";
        return $translations;
    }
    
    $lines = file($po_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (empty($lines)) {
        return $translations;
    }
    
    $msgid = '';
    $msgstr = '';
    $current_key = null;
    
    foreach ($lines as $line) {
        $line = trim($line);
        
        // نادیده گرفتن نظرات و خط‌های خالی
        if (empty($line) || strpos($line, '#') === 0) {
            // اگر داده‌ای بود، ذخیره کن
            if (!empty($msgid) && !empty($msgstr)) {
                $translations[$msgid] = $msgstr;
            }
            $msgid = '';
            $msgstr = '';
            $current_key = null;
            continue;
        }
        
        // استخراج msgid
        if (strpos($line, 'msgid "') === 0) {
            if (!empty($msgid) && !empty($msgstr)) {
                $translations[$msgid] = $msgstr;
            }
            $msgid = extract_po_value($line);
            $msgstr = '';
            $current_key = 'msgid';
        }
        // استخراج msgstr
        elseif (strpos($line, 'msgstr "') === 0) {
            $msgstr = extract_po_value($line);
            $current_key = 'msgstr';
        }
        // ادامهٔ خط قبلی (multiline)
        elseif (strpos($line, '"') === 0 && $current_key) {
            $value = extract_po_value($line);
            if ($current_key === 'msgid') {
                $msgid .= $value;
            } elseif ($current_key === 'msgstr') {
                $msgstr .= $value;
            }
        }
    }
    
    // آخرین آیتم
    if (!empty($msgid) && !empty($msgstr)) {
        $translations[$msgid] = $msgstr;
    }
    
    return $translations;
}

function extract_po_value($line) {
    // بازیابی مقدار بین نقل‌قول‌ها
    if (preg_match('/^(?:msgid|msgstr)\s+"(.*)"\s*$/', $line, $matches)) {
        return unescape_po_string($matches[1]);
    } elseif (preg_match('/^"(.*)"\s*$/', $line, $matches)) {
        return unescape_po_string($matches[1]);
    }
    return '';
}

function unescape_po_string($str) {
    // حذف نقل‌قول‌های اضافی و escape sequence‌ها
    $str = stripslashes($str);
    $str = str_replace('\\"', '"', $str);
    $str = str_replace('\\n', "\n", $str);
    $str = str_replace('\\t', "\t", $str);
    $str = str_replace('\\\\', '\\', $str);
    return trim($str);
}

// Test the parser
echo "🧪 تست پارسر .po\n";
echo "=" . str_repeat("=", 50) . "\n\n";

$po_file = __DIR__ . '/languages/ds-chat-fa_IR.po';
$translations = parse_po_file($po_file);

echo "✅ تعداد ترجمه‌های یافت‌شده: " . count($translations) . "\n\n";

// نمونه ترجمه‌ها
$samples = [
    'Analytics Dashboard',
    'Total Conversations',
    'Total Messages',
    'Total Leads',
    'Conversion Rate',
];

echo "📋 نمونه‌های ترجمه:\n";
echo "-" . str_repeat("-", 50) . "\n";

foreach ($samples as $key) {
    if (isset($translations[$key])) {
        echo "EN: $key\n";
        echo "FA: " . $translations[$key] . "\n\n";
    } else {
        echo "⚠️  کلید پیدا نشد: $key\n\n";
    }
}

echo "✅ تست کامل شد!\n";
