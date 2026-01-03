<?php
if (!defined('ABSPATH')) exit;

class PDF_Parser {

    /**
     * تابع اصلی پردازش فایل
     */
    public function parse_file($filename) {
        if (!file_exists($filename)) return '';
        
        // 1. استفاده از موتور اختصاصی (کتابخانه آفلاین)
        // این کلاس در فایل class-deep-pdf-engine.php تعریف شده و باید قبلاً لود شده باشد
        if (class_exists('Deep_PDF_Engine')) {
            $engine = new Deep_PDF_Engine();
            $text = $engine->parse($filename);
            
            // اگر متنی استخراج شد، آن را تمیز کن و برگردان
            if (!empty($text) && strlen($text) > 20) {
                return $this->normalize_text($text);
            }
        } else {
             error_log("DS Error: Deep_PDF_Engine class not found! Make sure class-deep-pdf-engine.php is loaded.");
        }

        // 2. فال‌بک (روش اضطراری)
        // اگر موتور اختصاصی نتوانست (مثلاً فایل رمزنگاری نداشت و ساده بود)
        // تلاش می‌کنیم متن‌های ساده داخل پرانتز را بخوانیم
        $content = file_get_contents($filename);
        if ($content === false) {
            error_log("DS PDF Parser: Failed to read file: $filename");
            return '';
        }
        if ($content) {
            $text = $this->simple_extract($content);
            if (!empty($text)) {
                return $this->normalize_text($text);
            }
        }

        return '';
    }

    /**
     * استخراج ساده برای PDFهای بدون رمزنگاری
     */
    private function simple_extract($content) {
        $text = '';
        // الگوی استاندارد PDF برای متن: (Text content)
        if (preg_match_all('/\((.*?)\)/', $content, $matches)) {
            foreach ($matches[1] as $m) {
                $text .= $m . " ";
            }
        }
        return $text;
    }

    /**
     * استانداردسازی متن فارسی و حذف کاراکترهای زائد
     */
    private function normalize_text($text) {
        if (empty($text)) return '';
        
        // همسان‌سازی حروف فارسی و اعداد
        $text = str_replace(
            ['ي', 'ك', 'ى', 'ة', '٠','١','٢','٣','٤','٥','٦','٧','٨','٩'], 
            ['ی', 'ک', 'ی', 'ه', '0','1','2','3','4','5','6','7','8','9'], 
            $text
        );
        
        // حذف کاراکترهای کنترلی (باینری) که ممکن است دیتابیس را خراب کنند
        // حذف محدوده 00-08, 0B-0C, 0E-1F
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text);
        
        // حذف فاصله‌های اضافی و تکراری
        $text = preg_replace('/\s+/', ' ', $text);
        
        return trim($text);
    }
}