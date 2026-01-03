<?php
if (!defined('ABSPATH')) exit;

class PDF_Parser {

    const MAX_FILE_SIZE = 15728640; // 15 MB

    public function parse_file($filename) {
        if (!file_exists($filename)) return '';
        if (filesize($filename) > self::MAX_FILE_SIZE) return '';

        $content = file_get_contents($filename);
        if ($content === false) {
            error_log("DS Legacy PDF Parser: Failed to read file: $filename");
            return '';
        }
        if (!$content) return '';

        $text = $this->extract_text($content);

        // پاکسازی نهایی: فقط حروف انگلیسی، اعداد و علائم نگارشی اصلی را نگه دار
        return $this->clean_english_text($text);
    }

    private function extract_text($content) {
        $full_text = '';
        
        // 1. پیدا کردن تمام Stream ها
        if (preg_match_all('/stream[\r\n\s]+(.*?)[\r\n\s]+endstream/s', $content, $matches)) {
            
            foreach ($matches[1] as $stream_data) {
                $stream_data = trim($stream_data);
                
                // تلاش ساده برای بازگشایی فشرده‌سازی
                $decoded_stream = @gzuncompress($stream_data);
                if ($decoded_stream === false) {
                     $decoded_stream = @gzinflate($stream_data);
                }
                
                if ($decoded_stream) {
                    $full_text .= $this->parse_stream_content($decoded_stream);
                }
            }
        }

        // اگر روش استریم نتیجه نداد، متن خام را چک کن (برای PDFهای قدیمی یا غیرفشرده)
        if (empty(trim($full_text))) {
            $full_text = $this->extract_raw_text($content);
        }

        return $full_text;
    }

    private function parse_stream_content($stream) {
        $text = '';
        
        // تمرکز روی استخراج رشته‌های داخل پرانتز (Text Strings) که انکودینگ ساده دارند.

        // 1. استخراج متن داخل پرانتز: (Hello World) Tj/TJ*
        // [\\x20-\\x7E] محدوده کاراکترهای قابل چاپ ASCII است.
        if (preg_match_all('/\(([\x20-\x7E\s]+)\)\s*T[j*]/', $stream, $matches)) {
            foreach ($matches[1] as $m) {
                // دکد کردن اسکیپ‌های ساده
                $m = str_replace(['\\(', '\\)', '\\\\', '\\r', '\\n'], ['(', ')', '\\', ' ', ' '], $m);
                $text .= $m . " ";
            }
        }
        
        // 2. استخراج متن داخل آرایه (TJ)
        if (preg_match_all('/\[(.*?)\]\s*TJ/', $stream, $matches)) {
            foreach ($matches[1] as $array_content) {
                // جستجو برای رشته‌های داخل پرانتز در آرایه
                if (preg_match_all('/\(([\x20-\x7E\s]+)\)/', $array_content, $sub_matches)) {
                    foreach ($sub_matches[1] as $m) {
                        $m = str_replace(['\\(', '\\)', '\\\\', '\\r', '\\n'], ['(', ')', '\\', ' ', ' '], $m);
                        $text .= $m . " ";
                    }
                }
            }
        }
        
        // رشته‌های Hexadecimal نادیده گرفته می‌شوند (چون معمولاً فارسی/یونیکد هستند)
        
        return $text;
    }

    private function extract_raw_text($content) {
        // حذف تمام بایت‌های کنترلی و باینری
        $content = preg_replace('/[^[:print:]\s]/', '', $content);
        // فقط رشته‌های طولانی‌تر از 3 کاراکتر ASCII را نگه دار
        if (preg_match_all('/\b[\x20-\x7E\s]{3,}\b/', $content, $matches)) {
             return implode(' ', $matches[0]);
        }
        return '';
    }

    /**
     * فیلتر نهایی: تضمین می‌کند فقط کاراکترهای انگلیسی/ASCII باقی بمانند.
     */
    private function clean_english_text($text) {
        if (empty($text)) return '';
        
        // 1. حذف کاراکترهای غیر ASCII (کدهای 127 به بالا)
        // محدوده \x20-\x7E شامل حروف، اعداد و علائم نگارشی انگلیسی است.
        $text = preg_replace('/[^\x20-\x7E\s]/', '', $text);
        
        // 2. حذف فاصله‌های اضافی
        $text = preg_replace('/\s+/', ' ', $text);
        
        return trim($text);
    }
}