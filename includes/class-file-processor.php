<?php
/**
 * File Processor Class
 * Optimized for Cost Efficiency: Uses Hybrid Extraction (Local First, AI Fallback).
 * Fixed: Re-added missing get_file_icon method.
 *
 * @package DeepSeek_Chat
 * @since 4.3.4
 * @path includes/class-file-processor.php
 */

if (!defined('ABSPATH')) exit;

if (defined('DS_CHAT_PLUGIN_PATH')) {
    // بارگذاری وابستگی‌ها
    if (file_exists(DS_CHAT_PLUGIN_PATH . 'includes/legacy/class-simple-xlsx.php')) {
        require_once DS_CHAT_PLUGIN_PATH . 'includes/legacy/class-simple-xlsx.php';
    } elseif (file_exists(DS_CHAT_PLUGIN_PATH . 'includes/SimpleXLSX.php')) {
        require_once DS_CHAT_PLUGIN_PATH . 'includes/SimpleXLSX.php';
    }
    
    // بارگذاری PDF Engine (قبل از PDF Parser)
    if (file_exists(DS_CHAT_PLUGIN_PATH . 'includes/lib/class-deep-pdf-engine.php')) {
        require_once DS_CHAT_PLUGIN_PATH . 'includes/lib/class-deep-pdf-engine.php';
    }
    
    // بارگذاری PDF Parser داخلی
    if (file_exists(DS_CHAT_PLUGIN_PATH . 'includes/lib/pdf-parser.php')) {
        require_once DS_CHAT_PLUGIN_PATH . 'includes/lib/pdf-parser.php';
    } elseif (file_exists(DS_CHAT_PLUGIN_PATH . 'includes/legacy/pdf-parser.php')) {
        require_once DS_CHAT_PLUGIN_PATH . 'includes/legacy/pdf-parser.php';
    }

    // بارگذاری DeepSeek Provider
    if (file_exists(DS_CHAT_PLUGIN_PATH . 'includes/providers/class-deepseek-provider.php')) {
         require_once DS_CHAT_PLUGIN_PATH . 'includes/providers/class-deepseek-provider.php';
    }
}

class DS_File_Processor {

    const MAX_FILE_SIZE = 15728640; // 15 MB
    
    // محدودیت ارسال کاراکتر به هوش مصنوعی برای کاهش هزینه (حدود 3000 تا 4000 توکن)
    const MAX_AI_INPUT_CHARS = 15000; 

    /**
     * Extract content from file
     *
     * @param string $file_path File path
     * @param string $mime_type MIME type
     * @return string Extracted content
     * @throws Exception
     */
    public function extract_content(string $file_path, string $mime_type): string {
        $content = '';

        if (!file_exists($file_path) || filesize($file_path) > self::MAX_FILE_SIZE) {
            throw new Exception(__('فایل یافت نشد یا حجم آن بیش از حد مجاز است.', 'ds-chat'));
        }

        switch ($mime_type) {
            case 'application/pdf':
                $content = $this->extract_pdf($file_path);
                break;
                
            case 'application/vnd.openxmlformats-officedocument.wordprocessingml.document':
                $content = $this->extract_docx($file_path);
                break;
                
            case 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet':
                $content = $this->extract_xlsx($file_path);
                break;
                
            case 'text/plain':
                $content = file_get_contents($file_path);
                break;
                
            default:
                // تلاش برای خواندن فایل‌های متنی ناشناس
                $raw = file_get_contents($file_path);
                if ($raw === false) {
                    error_log("DS File Processor: Failed to read file: $file_path");
                    throw new Exception(__('خطا در خواندن فایل.', 'ds-chat'));
                }
                if ($raw && $this->is_text_file($raw)) {
                    $content = $raw;
                } else {
                    throw new Exception(__('فرمت فایل پشتیبانی نمی‌شود.', 'ds-chat'));
                }
        }
        
        return $this->clean_content($content);
    }
    
    /**
     * استخراج متن PDF با استراتژی بهینه (Cost-Effective Strategy)
     */
    private function extract_pdf($file_path) {
        // 1. استخراج محلی (رایگان)
        $raw_text = '';
        if (class_exists('PDF_Parser')) {
            $parser = new PDF_Parser();
            $raw_text = $parser->parse_file($file_path);
        }

        // تمیزکاری اولیه
        $clean_text = $this->clean_content($raw_text);

        // 2. بررسی هوشمند کیفیت متن (Heuristic Check)
        // اگر متن طولانی است و میزان حروف الفبا نسبت به کل متن قابل قبول است، یعنی استخراج موفق بوده.
        // در این صورت برای صرفه‌جویی، از ارسال به DeepSeek خودداری می‌کنیم.
        if (strlen($clean_text) > 100 && $this->is_content_readable($clean_text)) {
            return $clean_text;
        }

        // 3. استفاده از DeepSeek فقط در صورت شکست روش محلی یا کیفیت پایین متن
        if (class_exists('DS_DeepSeek_Provider')) {
            try {
                $provider = new DS_DeepSeek_Provider();
                
                // محدود کردن متن ورودی برای جلوگیری از هزینه‌های گزاف
                // ارسال تنها 15000 کاراکتر اول (حدود 5-7 صفحه متنی)
                $text_to_process = mb_substr($raw_text, 0, self::MAX_AI_INPUT_CHARS); 

                $messages = [
                    [
                        'role' => 'system',
                        'content' => 'You are a document repair assistant. The user provides raw, possibly garbled text extracted from a PDF. Your task: 1. Fix encoding/spacing issues (focus on Persian/Farsi). 2. Remove binary artifacts. 3. Output ONLY the clean text. If text is empty/unreadable, assume valid content.'
                    ],
                    [
                        'role' => 'user',
                        'content' => "Fix this text:\n\n" . $text_to_process
                    ]
                ];

                // استفاده از مدل deepseek-chat (ارزان‌تر و سریع‌تر)
                $options = [
                    'model' => 'deepseek-chat',
                    'temperature' => 0.1, // دمای بسیار پایین برای جلوگیری از خلاقیت و حفظ اصل متن
                    'max_tokens' => 2500  // محدودیت خروجی برای کنترل هزینه
                ];

                $response = $provider->send_request($messages, $options);
                
                if (!empty($response['content'])) {
                    return $response['content'];
                }

            } catch (Exception $e) {
                error_log('DeepSeek PDF Processing Failed (Fallback to raw): ' . $e->getMessage());
                // در صورت خطا در API، همان متن محلی را برمی‌گردانیم تا فرآیند متوقف نشود
                return $clean_text;
            }
        }

        return $clean_text;
    }
    
    private function extract_docx($file_path) {
        $content = '';
        $zip = new ZipArchive();
        if ($zip->open($file_path) === true) {
            $xml = $zip->getFromName('word/document.xml');
            if ($xml) {
                $dom = new DOMDocument();
                @$dom->loadXML($xml);
                $paragraphs = $dom->getElementsByTagName('p');
                foreach ($paragraphs as $p) {
                    $texts = $p->getElementsByTagName('t');
                    foreach ($texts as $t) {
                        $content .= $t->nodeValue;
                    }
                    $content .= "\n";
                }
            }
            $zip->close();
        }
        return $content;
    }
    
    private function extract_xlsx($file_path) {
        if (!class_exists('SimpleXLSX')) return '';
        try {
            $xlsx = SimpleXLSX::parse($file_path);
            if (!$xlsx) return '';
            
            $content = '';
            foreach ($xlsx->sheetNames() as $i => $sheetName) {
                $content .= "Sheet: $sheetName\n";
                foreach ($xlsx->rows($i) as $row) {
                    $content .= implode("\t", $row) . "\n";
                }
                $content .= "\n";
            }
            return $content;
        } catch (Exception $e) {
            return '';
        }
    }
    
    /**
     * تمیزکاری و استانداردسازی متن با PHP (رایگان و سریع)
     */
    private function clean_content($content) {
        if (empty($content)) return '';

        // نرمال‌سازی یونیکد
        if (class_exists('Normalizer')) {
            $content = Normalizer::normalize($content, Normalizer::FORM_C);
        }
        
        // تبدیل اعداد فارسی/عربی به انگلیسی
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $arabic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $content = str_replace($persian, $english, $content);
        $content = str_replace($arabic, $english, $content);

        // اصلاح حروف خاص فارسی (ی و ک)
        $content = str_replace(['ي', 'ك', 'ى'], ['ی', 'ک', 'ی'], $content);

        // حذف کاراکترهای کنترلی و غیرقابل چاپ
        $content = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $content);
        
        // استانداردسازی خطوط جدید
        $content = str_replace(["\r\n", "\r"], "\n", $content);
        
        // حذف فاصله‌های تکراری (بیش از 2 فاصله)
        $content = preg_replace('/[ \t]{2,}/', ' ', $content);
        
        return trim($content);
    }

    /**
     * بررسی هوشمند کیفیت متن
     * اگر نسبت حروف الفبا به کل کاراکترها بالا باشد، متن سالم است.
     */
    private function is_content_readable($text) {
        $total_len = mb_strlen($text);
        if ($total_len === 0) return false;

        // شمارش حروف فارسی، انگلیسی و اعداد
        // \p{L} یعنی هر حرفی در هر زبانی
        preg_match_all('/[\p{L}\p{N}\s]/u', $text, $matches);
        $valid_chars = count($matches[0]);

        // اگر بیش از 70 درصد متن کاراکترهای معتبر باشد، یعنی متن سالم است
        // و نیازی به هزینه برای هوش مصنوعی نیست
        return ($valid_chars / $total_len) > 0.70;
    }

    private function is_text_file($string) {
        return !preg_match('/[\x00-\x08\x0E-\x1F\x80-\xFF]/', $string);
    }

    /**
     * دریافت آیکون فایل بر اساس نوع MIME
     * این متد برای جلوگیری از خطای Fatal Error بازگردانده شد.
     */
    public function get_file_icon($mime_type) {
        switch ($mime_type) {
            case 'application/pdf':
                return 'dashicons-media-document';
            case 'application/vnd.openxmlformats-officedocument.wordprocessingml.document':
            case 'application/msword':
                return 'dashicons-media-text';
            case 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet':
            case 'application/vnd.ms-excel':
                return 'dashicons-media-spreadsheet';
            case 'text/plain':
                return 'dashicons-text';
            default:
                return 'dashicons-media-default';
        }
    }
}