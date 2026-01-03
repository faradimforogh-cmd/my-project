<?php
if (!defined('ABSPATH')) exit;

class Deep_PDF_Engine {
    private $objects = [];
    private $cmaps = [];
    private $raw_content = '';

    // مپ اضطراری فقط برای PDFهای فارسی خاص
    private $fallback_map = [
        '01'=>'ا', '02'=>'ب', '03'=>'پ', '04'=>'ت', '05'=>'ث', '06'=>'ج', '07'=>'چ', '08'=>'ح', 
        '09'=>'خ', '0A'=>'د', '0B'=>'ذ', '0C'=>'ر', '0D'=>'ز', '0E'=>'ژ', '0F'=>'س', '10'=>'ش', 
        '11'=>'ص', '12'=>'ض', '13'=>'ط', '14'=>'ظ', '15'=>'ع', '16'=>'غ', '17'=>'ف', '18'=>'ق', 
        '19'=>'ک', '1A'=>'گ', '1B'=>'ل', '1C'=>'م', '1D'=>'ن', '1E'=>'و', '1F'=>'ه', '20'=>'ی', 
        '21'=>'آ', '22'=>'ة', '23'=>'ء', '24'=>' ', '00'=>' '
    ];

    public function parse($filename) {
        $this->raw_content = file_get_contents($filename);
        if ($this->raw_content === false) {
            error_log("DS Deep PDF Engine: Failed to read file: $filename");
            return '';
        }
        if (!$this->raw_content) return '';

        // 1. استخراج تمام آبجکت‌ها
        $this->extract_objects();

        // 2. پیدا کردن جداول ترجمه (اگر باشد)
        $this->parse_all_cmaps();

        // 3. تلاش اول: استخراج به عنوان متن استاندارد (برای انگلیسی و PDFهای سالم)
        // پارامتر false یعنی: از مپ اضطراری استفاده نکن
        $text = $this->extract_text_content(false);

        // 4. بررسی هوشمند: آیا متن استخراج شده انگلیسی خوانا است؟
        if ($this->is_readable_content($text)) {
            error_log("DS Engine: Standard content detected (English/Normal PDF).");
            return $text;
        }

        // 5. اگر متن ناخوانا بود، تلاش با مپ اضطراری (برای فارسی خراب)
        error_log("DS Engine: Content unreadable. Retrying with Persian Fallback...");
        return $this->extract_text_content(true);
    }

    // تابع تشخیص اینکه آیا متن معنادار است یا خیر
    private function is_readable_content($text) {
        if (empty($text) || strlen($text) < 10) return false;
        
        $clean = preg_replace('/\s+/', '', $text);
        $total = strlen($clean);
        if ($total == 0) return false;

        // شمارش کاراکترهای الفبایی انگلیسی و اعداد
        $alnum = preg_match_all('/[a-zA-Z0-9\.\,\-\:\/]/', $clean);
        
        // اگر بیش از 60% متن کاراکترهای استاندارد بود، یعنی فایل انگلیسی سالم است
        if (($alnum / $total) > 0.6) return true;

        // اگر فارسی سالم هم باشد (یونیکد درست)، قبول است
        $persian = preg_match_all('/[\x{0600}-\x{06FF}]/u', $clean);
        if (($persian / $total) > 0.1) return true;

        return false;
    }

    private function extract_objects() {
        $offset = 0;
        // پیدا کردن آبجکت‌ها
        while (preg_match('/(\d+)\s+0\s+obj/', $this->raw_content, $match, PREG_OFFSET_CAPTURE, $offset)) {
            $obj_id = $match[1][0];
            $start_pos = $match[0][1];
            $offset = $start_pos + strlen($match[0][0]);
            
            $end_pos = strpos($this->raw_content, 'endobj', $offset);
            if ($end_pos !== false) {
                $length = $end_pos - $offset;
                $content = substr($this->raw_content, $offset, $length);
                // ذخیره آبجکت‌هایی که احتمالا حاوی متن یا CMap هستند
                if (strpos($content, 'stream') !== false || strpos($content, 'ToUnicode') !== false) {
                    $this->objects[$obj_id] = $content;
                }
            }
        }
    }

    private function get_stream_content($obj_data) {
        if (preg_match('/stream[\r\n\s]+(.*?)[\r\n\s]+endstream/s', $obj_data, $match)) {
            $stream = $match[1];
            if (strpos($obj_data, '/FlateDecode') !== false) {
                if (function_exists('gzuncompress')) {
                    $decoded = @gzuncompress($stream);
                    if ($decoded === false) $decoded = @gzinflate($stream);
                    return $decoded !== false ? $decoded : $stream;
                }
            }
            return $stream;
        }
        return null;
    }

    private function parse_all_cmaps() {
        foreach ($this->objects as $id => $data) {
            if (preg_match('/\/ToUnicode\s+(\d+)\s+0\s+R/', $data, $ref)) {
                $cmap_id = $ref[1];
                if (isset($this->objects[$cmap_id])) {
                    $cmap_stream = $this->get_stream_content($this->objects[$cmap_id]);
                    if ($cmap_stream) {
                        $this->cmaps[$id] = $this->parse_cmap_stream($cmap_stream);
                    }
                }
            }
        }
    }

    private function parse_cmap_stream($stream) {
        $map = [];
        if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $stream, $matches)) {
            foreach ($matches[1] as $i => $cid) {
                $map[hexdec($cid)] = $this->utf16hex_to_utf8($matches[2][$i]);
            }
        }
        return $map;
    }

    private function extract_text_content($use_fallback) {
        $full_text = '';
        
        foreach ($this->objects as $id => $data) {
            // فقط آبجکت‌های حاوی دستورات متنی
            if (strpos($data, 'TJ') !== false || strpos($data, 'Tj') !== false) {
                $stream = $this->get_stream_content($data);
                if (!$stream) continue;

                // 1. متن‌های هگز <...>
                if (preg_match_all('/<([0-9A-Fa-f]+)>\s*Tj/', $stream, $matches)) {
                    foreach ($matches[1] as $hex) {
                        $full_text .= $this->decode_hex($hex, $use_fallback) . " ";
                    }
                }
                
                // 2. متن‌های داخل پرانتز (...) - معمولاً انگلیسی ساده
                if (preg_match_all('/\((.*?)\)\s*Tj/', $stream, $matches)) {
                    foreach ($matches[1] as $txt) {
                        $full_text .= $this->decode_literal($txt) . " ";
                    }
                }

                // 3. متن‌های آرایه‌ای [...]
                if (preg_match_all('/\[(.*?)\]\s*TJ/', $stream, $matches)) {
                    foreach ($matches[1] as $content) {
                        // هگز داخل آرایه
                        if (preg_match_all('/<([0-9A-Fa-f]+)>/', $content, $subs)) {
                            foreach ($subs[1] as $hex) {
                                $full_text .= $this->decode_hex($hex, $use_fallback) . " ";
                            }
                        }
                        // پرانتز داخل آرایه
                        if (preg_match_all('/\((.*?)\)/', $content, $subs)) {
                            foreach ($subs[1] as $txt) {
                                $full_text .= $this->decode_literal($txt) . " ";
                            }
                        }
                    }
                }
            }
        }
        return $full_text;
    }

    private function decode_literal($txt) {
        // بازگردانی کاراکترهای اسکیپ شده در PDF
        $txt = str_replace(['\\(', '\\)', '\\\\'], ['(', ')', '\\'], $txt);
        // تبدیل کدهای Octal اگر باشد
        $txt = preg_replace_callback('/\\\\([0-7]{3})/', function($m) {
            return chr(octdec($m[1]));
        }, $txt);
        return $txt;
    }

    private function decode_hex($hex, $use_fallback) {
        $decoded = '';
        
        // اگر هگز طولانی است، یعنی احتمالا UTF-16 یا ASCII به هم چسبیده است
        // برای انگلیسی معمولا 2 بایت (ASCII) است، برای فارسی 4 بایت (UTF-16)
        
        // استراتژی: اگر فال‌بک خاموش است (حالت انگلیسی)، سعی کن 2تایی بخوانی
        $chunk_size = ($use_fallback) ? 4 : 2;
        
        // اگر طول هگز بر 4 بخش‌پذیر نیست ولی بر 2 هست، یعنی ASCII است
        if (strlen($hex) % 4 != 0 && strlen($hex) % 2 == 0) {
            $chunk_size = 2;
        }

        $chunks = str_split($hex, $chunk_size);
        
        foreach ($chunks as $code_hex) {
            $code_int = hexdec($code_hex);
            $char = '';

            // 1. اولویت با مپ اضطراری (فقط اگر روشن باشد)
            if ($use_fallback && isset($this->fallback_map[substr($code_hex, -2)])) {
                $char = $this->fallback_map[substr($code_hex, -2)];
            } 
            // 2. سپس جستجو در CMap
            else {
                foreach ($this->cmaps as $map) {
                    if (isset($map[$code_int])) {
                        $char = $map[$code_int];
                        break;
                    }
                }
            }

            // 3. اگر پیدا نشد
            if ($char === '') {
                // اگر کد در محدوده ASCII قابل چاپ است (انگلیسی)
                if ($code_int >= 32 && $code_int <= 126) {
                    $char = chr($code_int);
                } 
                // در غیر این صورت تبدیل یونیکد
                else {
                    $char = $this->utf16hex_to_utf8($code_hex);
                }
            }
            
            $decoded .= $char;
        }
        return $decoded;
    }

    private function utf16hex_to_utf8($hex) {
        // اگر 2 کاراکتر است (مثل 41) یعنی ASCII
        if (strlen($hex) == 2) {
            return chr(hexdec($hex));
        }
        
        // اگر 4 کاراکتر است (مثل 0627) یعنی Unicode
        if (strlen($hex) % 2 != 0) $hex = '0' . $hex;
        $str = @pack("H*", $hex);
        
        $out = '';
        for ($i = 0; $i < strlen($str); $i += 2) {
            $byte1 = ord($str[$i]);
            $byte2 = isset($str[$i+1]) ? ord($str[$i+1]) : 0;
            $code = ($byte1 << 8) + $byte2;

            if ($code < 0x80) $out .= chr($code);
            elseif ($code < 0x800) $out .= chr(0xC0 | ($code >> 6)) . chr(0x80 | ($code & 0x3F));
            else $out .= chr(0xE0 | ($code >> 12)) . chr(0x80 | (($code >> 6) & 0x3F)) . chr(0x80 | ($code & 0x3F));
        }
        return $out;
    }
}