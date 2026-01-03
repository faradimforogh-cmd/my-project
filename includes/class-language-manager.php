<?php
/**
 * Language Manager Class
 * Handles multi-language support, language detection, and translation.
 *
 * @package DeepSeek_Chat
 * @since 5.1.0
 */

if (!defined('ABSPATH')) exit;

class DS_Language_Manager {

    private static $instance = null;
    private $supported_languages = [];
    private $rtl_languages = ['ar', 'he', 'fa', 'ur', 'yi'];
    private $translation_provider = 'auto'; // auto, google, deepl, openai

    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->init_supported_languages();
        $this->init_hooks();
    }

    /**
     * Initialize supported languages
     */
    private function init_supported_languages() {
        $this->supported_languages = [
            'en' => ['name' => 'English', 'native' => 'English', 'flag' => '🇺🇸'],
            'fa' => ['name' => 'Persian', 'native' => 'فارسی', 'flag' => '🇮🇷'],
            'ar' => ['name' => 'Arabic', 'native' => 'العربية', 'flag' => '🇸🇦'],
            'es' => ['name' => 'Spanish', 'native' => 'Español', 'flag' => '🇪🇸'],
            'fr' => ['name' => 'French', 'native' => 'Français', 'flag' => '🇫🇷'],
            'de' => ['name' => 'German', 'native' => 'Deutsch', 'flag' => '🇩🇪'],
            'it' => ['name' => 'Italian', 'native' => 'Italiano', 'flag' => '🇮🇹'],
            'pt' => ['name' => 'Portuguese', 'native' => 'Português', 'flag' => '🇵🇹'],
            'ru' => ['name' => 'Russian', 'native' => 'Русский', 'flag' => '🇷🇺'],
            'zh' => ['name' => 'Chinese', 'native' => '中文', 'flag' => '🇨🇳'],
            'ja' => ['name' => 'Japanese', 'native' => '日本語', 'flag' => '🇯🇵'],
            'ko' => ['name' => 'Korean', 'native' => '한국어', 'flag' => '🇰🇷'],
            'tr' => ['name' => 'Turkish', 'native' => 'Türkçe', 'flag' => '🇹🇷'],
            'hi' => ['name' => 'Hindi', 'native' => 'हिन्दी', 'flag' => '🇮🇳'],
            'nl' => ['name' => 'Dutch', 'native' => 'Nederlands', 'flag' => '🇳🇱'],
            'pl' => ['name' => 'Polish', 'native' => 'Polski', 'flag' => '🇵🇱'],
            'sv' => ['name' => 'Swedish', 'native' => 'Svenska', 'flag' => '🇸🇪'],
            'he' => ['name' => 'Hebrew', 'native' => 'עברית', 'flag' => '🇮🇱'],
            'ur' => ['name' => 'Urdu', 'native' => 'اردو', 'flag' => '🇵🇰'],
        ];
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_action('wp_enqueue_scripts', [$this, 'enqueue_scripts']);
        add_action('wp_ajax_ds_detect_language', [$this, 'ajax_detect_language']);
        add_action('wp_ajax_ds_translate_message', [$this, 'ajax_translate_message']);
        add_action('wp_ajax_nopriv_ds_detect_language', [$this, 'ajax_detect_language']);
        add_action('wp_ajax_nopriv_ds_translate_message', [$this, 'ajax_translate_message']);
        
        // Load text domain with auto-detected language
        add_action('plugins_loaded', [$this, 'load_plugin_textdomain']);
    }

    /**
     * Load plugin textdomain with auto-detection
     */
    public function load_plugin_textdomain() {
        $wp_lang = get_option('WPLANG', 'en_US');
        $lang_code = strtolower(substr($wp_lang, 0, 2));
        
        // تعیین پوشه زبان
        $mofile = DS_CHAT_PLUGIN_PATH . 'languages/ds-chat-' . $wp_lang . '.mo';
        
        // اگر فایل exact locale موجود نیست، از 2-letter code استفاده کن
        if (!file_exists($mofile) && $lang_code !== 'en') {
            $mofile = DS_CHAT_PLUGIN_PATH . 'languages/ds-chat-' . $lang_code . '.mo';
        }
        
        // برای انگلیسی
        if (!file_exists($mofile) && $lang_code === 'en') {
            $mofile = DS_CHAT_PLUGIN_PATH . 'languages/ds-chat-en_US.mo';
        }
        
        // برای فارسی
        if (!file_exists($mofile) && $lang_code === 'fa') {
            $mofile = DS_CHAT_PLUGIN_PATH . 'languages/ds-chat-fa_IR.mo';
        }
        
        load_plugin_textdomain('ds-chat', false, dirname(plugin_basename(DS_CHAT_PLUGIN_FILE)) . '/languages');
        
        // اگر فایل .mo موجود نیست، به‌صورت fallback از .po استفاده کن
        if (!file_exists($mofile)) {
            $this->load_translations_from_po($wp_lang, $lang_code);
        }
    }

    /**
     * Fallback: Load translations directly from .po file if .mo doesn't exist
     */
    private function load_translations_from_po($wp_lang, $lang_code) {
        // مسیرهای ممکن .po
        $po_candidates = [
            DS_CHAT_PLUGIN_PATH . 'languages/ds-chat-' . $wp_lang . '.po',
            DS_CHAT_PLUGIN_PATH . 'languages/ds-chat-' . $lang_code . '_*.po', // Wildcard
            DS_CHAT_PLUGIN_PATH . 'languages/ds-chat-fa_IR.po',  // فارسی
            DS_CHAT_PLUGIN_PATH . 'languages/ds-chat-en_US.po',  // انگلیسی
        ];
        
        $po_file = null;
        
        // جستجو برای اولین فایل موجود
        foreach ($po_candidates as $candidate) {
            if (strpos($candidate, '*') !== false) {
                // برای wildcard، glob استفاده کن
                $matches = glob($candidate);
                if (!empty($matches)) {
                    $po_file = $matches[0];
                    break;
                }
            } else {
                if (file_exists($candidate)) {
                    $po_file = $candidate;
                    break;
                }
            }
        }
        
        // اگر .po پیدا شد، ترجمه‌ها را بارگذاری کن
        if ($po_file && file_exists($po_file)) {
            $translations = $this->parse_po_file($po_file);
            if (!empty($translations)) {
                add_filter('gettext_' . 'ds-chat', function($translated, $original, $domain) use ($translations) {
                    return isset($translations[$original]) ? $translations[$original] : $translated;
                }, 10, 3);
            }
        }
    }

    /**
     * Parse .po file and extract translations
     */
    private function parse_po_file($po_file) {
        $translations = [];
        
        if (!file_exists($po_file)) {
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
                $msgid = $this->extract_po_value($line);
                $msgstr = '';
                $current_key = 'msgid';
            }
            // استخراج msgstr
            elseif (strpos($line, 'msgstr "') === 0) {
                $msgstr = $this->extract_po_value($line);
                $current_key = 'msgstr';
            }
            // ادامهٔ خط قبلی (multiline)
            elseif (strpos($line, '"') === 0 && $current_key) {
                $value = $this->extract_po_value($line);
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

    /**
     * Extract value from .po line
     */
    private function extract_po_value($line) {
        // بازیابی مقدار بین نقل‌قول‌ها
        if (preg_match('/^(?:msgid|msgstr)\s+"(.*)"\s*$/', $line, $matches)) {
            return $this->unescape_po_string($matches[1]);
        } elseif (preg_match('/^"(.*)"\s*$/', $line, $matches)) {
            return $this->unescape_po_string($matches[1]);
        }
        return '';
    }

    /**
     * Unescape .po file strings
     */
    private function unescape_po_string($str) {
        // حذف نقل‌قول‌های اضافی و escape sequence‌ها
        $str = stripslashes($str);
        $str = str_replace('\\"', '"', $str);
        $str = str_replace('\\n', "\n", $str);
        $str = str_replace('\\t', "\t", $str);
        $str = str_replace('\\\\', '\\', $str);
        return trim($str);
    }

    /**
     * Enqueue language scripts
     */
    public function enqueue_scripts() {
        $assets_url = defined('DS_CHAT_ASSETS_URL') ? DS_CHAT_ASSETS_URL : (defined('DS_CHAT_PLUGIN_URL') ? DS_CHAT_PLUGIN_URL . 'assets/' : '');
        
        wp_enqueue_script(
            'ds-language-manager',
            $assets_url . 'js/language-manager.js',
            ['jquery'],
            defined('DS_CHAT_VERSION') ? DS_CHAT_VERSION : '5.1.0',
            true
        );

        wp_localize_script('ds-language-manager', 'dsLanguageData', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ds_language_nonce'),
            'currentLang' => $this->get_user_language(),
            'supportedLangs' => $this->get_supported_languages(),
            'defaultLang' => $this->get_default_language(),
            'autoDetect' => $this->is_auto_detect_enabled(),
        ]);
    }

    /**
     * Get supported languages
     */
    public function get_supported_languages(): array {
        return $this->supported_languages;
    }

    /**
     * Get user's language preference
     */
    public function get_user_language(): string {
        // Check cookie first
        if (isset($_COOKIE['ds_chat_lang'])) {
            $lang = sanitize_text_field($_COOKIE['ds_chat_lang']);
            if (array_key_exists($lang, $this->supported_languages)) {
                return $lang;
            }
        }

        // Check browser language
        if ($this->is_auto_detect_enabled()) {
            $browser_lang = $this->detect_browser_language();
            if ($browser_lang) {
                return $browser_lang;
            }
        }

        // Fallback to default
        return $this->get_default_language();
    }

    /**
     * Detect browser language
     */
    public function detect_browser_language(): ?string {
        if (!isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
            return null;
        }

        $accept_language = sanitize_text_field($_SERVER['HTTP_ACCEPT_LANGUAGE']);
        $languages = explode(',', $accept_language);
        
        foreach ($languages as $lang) {
            $lang = trim(explode(';', $lang)[0]);
            $lang_code = strtolower(substr($lang, 0, 2));
            
            if (array_key_exists($lang_code, $this->supported_languages)) {
                return $lang_code;
            }
        }

        return null;
    }

    /**
     * Get default language (from WordPress site language)
     */
    public function get_default_language(): string {
        // خودکار از زبان وردپرس استفاده کن
        $wp_lang = get_option('WPLANG', 'en_US');
        
        // تبدیل فرمت وردپرس (en_US) به فرمت استاندارد (en)
        $lang_code = strtolower(substr($wp_lang, 0, 2));
        
        // اگر زبان پشتیبانی‌شده است، از آن استفاده کن
        if (array_key_exists($lang_code, $this->supported_languages)) {
            return $lang_code;
        }
        
        // اگر در تنظیمات ذخیره شده‌است، از آن استفاده کن
        $settings = new DS_Settings();
        $saved_lang = $settings->get('default_language', null);
        if ($saved_lang && array_key_exists($saved_lang, $this->supported_languages)) {
            return $saved_lang;
        }
        
        // پیش‌فرض انگلیسی
        return 'en';
    }

    /**
     * Check if auto-detect is enabled
     */
    public function is_auto_detect_enabled(): bool {
        $settings = new DS_Settings();
        return (bool)$settings->get('enable_language_auto_detect', 1);
    }

    /**
     * Check if language is RTL
     */
    public function is_rtl(string $lang_code): bool {
        return in_array($lang_code, $this->rtl_languages, true);
    }

    /**
     * Translate text
     */
    public function translate(string $text, string $target_lang, ?string $source_lang = null): string {
        if (empty($text)) {
            return $text;
        }

        // If source and target are same, return original
        if ($source_lang === $target_lang) {
            return $text;
        }

        // Auto-detect source if not provided
        if (!$source_lang) {
            $source_lang = $this->detect_text_language($text);
        }

        // Use translation provider
        $provider = $this->get_translation_provider();
        
        switch ($provider) {
            case 'google':
                return $this->translate_google($text, $target_lang, $source_lang);
            case 'deepl':
                return $this->translate_deepl($text, $target_lang, $source_lang);
            case 'openai':
                return $this->translate_openai($text, $target_lang, $source_lang);
            default:
                return $this->translate_free($text, $target_lang, $source_lang);
        }
    }

    /**
     * Detect text language using simple heuristics
     */
    private function detect_text_language(string $text): string {
        // Check for Persian/Arabic characters
        if (preg_match('/[\x{0600}-\x{06FF}]/u', $text)) {
            // Distinguish between Persian and Arabic
            if (preg_match('/[\x{06A9}\x{06CC}\x{06AF}]/u', $text)) {
                return 'fa'; // Persian
            }
            return 'ar'; // Arabic
        }

        // Check for Chinese characters
        if (preg_match('/[\x{4E00}-\x{9FFF}]/u', $text)) {
            return 'zh';
        }

        // Check for Japanese
        if (preg_match('/[\x{3040}-\x{309F}\x{30A0}-\x{30FF}]/u', $text)) {
            return 'ja';
        }

        // Check for Korean
        if (preg_match('/[\x{AC00}-\x{D7AF}]/u', $text)) {
            return 'ko';
        }

        // Check for Hebrew
        if (preg_match('/[\x{0590}-\x{05FF}]/u', $text)) {
            return 'he';
        }

        // Default to English
        return 'en';
    }

    /**
     * Free translation using MyMemory API (limited but free)
     */
    private function translate_free(string $text, string $target_lang, string $source_lang): string {
        $cache_key = 'ds_translate_' . md5($text . $source_lang . $target_lang);
        $cached = get_transient($cache_key);
        
        if ($cached !== false) {
            return $cached;
        }

        // Use MyMemory API (free tier: 10,000 words/day)
        $api_url = 'https://api.mymemory.translated.net/get';
        $params = [
            'q' => $text,
            'langpair' => $source_lang . '|' . $target_lang,
        ];

        $response = wp_remote_get(add_query_arg($params, $api_url), [
            'timeout' => 5,
        ]);

        if (is_wp_error($response)) {
            return $text; // Return original on error
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (isset($data['responseData']['translatedText'])) {
            $translated = $data['responseData']['translatedText'];
            set_transient($cache_key, $translated, DAY_IN_SECONDS);
            return $translated;
        }

        return $text;
    }

    /**
     * Translate using Google Translate API
     */
    private function translate_google(string $text, string $target_lang, string $source_lang): string {
        $settings = new DS_Settings();
        $api_key = $settings->get('google_translate_api_key');
        
        if (empty($api_key)) {
            return $this->translate_free($text, $target_lang, $source_lang);
        }

        $cache_key = 'ds_translate_google_' . md5($text . $source_lang . $target_lang);
        $cached = get_transient($cache_key);
        
        if ($cached !== false) {
            return $cached;
        }

        $api_url = 'https://translation.googleapis.com/language/translate/v2';
        $response = wp_remote_post($api_url, [
            'body' => json_encode([
                'q' => $text,
                'source' => $source_lang,
                'target' => $target_lang,
                'key' => $api_key,
            ]),
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'timeout' => 10,
        ]);

        if (is_wp_error($response)) {
            return $text;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (isset($data['data']['translations'][0]['translatedText'])) {
            $translated = $data['data']['translations'][0]['translatedText'];
            set_transient($cache_key, $translated, WEEK_IN_SECONDS);
            return $translated;
        }

        return $text;
    }

    /**
     * Translate using DeepL API
     */
    private function translate_deepl(string $text, string $target_lang, string $source_lang): string {
        $settings = new DS_Settings();
        $api_key = $settings->get('deepl_api_key');
        
        if (empty($api_key)) {
            return $this->translate_free($text, $target_lang, $source_lang);
        }

        $cache_key = 'ds_translate_deepl_' . md5($text . $source_lang . $target_lang);
        $cached = get_transient($cache_key);
        
        if ($cached !== false) {
            return $cached;
        }

        $api_url = 'https://api-free.deepl.com/v2/translate';
        $response = wp_remote_post($api_url, [
            'body' => [
                'text' => $text,
                'source_lang' => strtoupper($source_lang),
                'target_lang' => strtoupper($target_lang),
                'auth_key' => $api_key,
            ],
            'timeout' => 10,
        ]);

        if (is_wp_error($response)) {
            return $text;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (isset($data['translations'][0]['text'])) {
            $translated = $data['translations'][0]['text'];
            set_transient($cache_key, $translated, WEEK_IN_SECONDS);
            return $translated;
        }

        return $text;
    }

    /**
     * Translate using OpenAI API
     */
    private function translate_openai(string $text, string $target_lang, string $source_lang): string {
        $settings = new DS_Settings();
        $api_key = $settings->get('openai_api_key');
        
        if (empty($api_key)) {
            return $this->translate_free($text, $target_lang, $source_lang);
        }

        $cache_key = 'ds_translate_openai_' . md5($text . $source_lang . $target_lang);
        $cached = get_transient($cache_key);
        
        if ($cached !== false) {
            return $cached;
        }

        $target_lang_name = $this->supported_languages[$target_lang]['name'] ?? $target_lang;
        $source_lang_name = $this->supported_languages[$source_lang]['name'] ?? $source_lang;

        $prompt = "Translate the following text from {$source_lang_name} to {$target_lang_name}. Only return the translation, nothing else:\n\n{$text}";

        $response = wp_remote_post('https://api.openai.com/v1/chat/completions', [
            'headers' => [
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode([
                'model' => 'gpt-3.5-turbo',
                'messages' => [
                    ['role' => 'user', 'content' => $prompt],
                ],
                'max_tokens' => 500,
                'temperature' => 0.3,
            ]),
            'timeout' => 15,
        ]);

        if (is_wp_error($response)) {
            return $text;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (isset($data['choices'][0]['message']['content'])) {
            $translated = trim($data['choices'][0]['message']['content']);
            set_transient($cache_key, $translated, WEEK_IN_SECONDS);
            return $translated;
        }

        return $text;
    }

    /**
     * Get translation provider
     */
    private function get_translation_provider(): string {
        $settings = new DS_Settings();
        return $settings->get('translation_provider', 'auto');
    }

    /**
     * AJAX: Detect language
     */
    public function ajax_detect_language(): void {
        check_ajax_referer('ds_language_nonce', 'nonce');

        $text = isset($_POST['text']) ? sanitize_text_field(wp_unslash($_POST['text'])) : '';
        
        if (empty($text)) {
            wp_send_json_error(['message' => __('متن خالی است.', 'ds-chat')]);
            return;
        }

        $detected = $this->detect_text_language($text);
        
        wp_send_json_success([
            'language' => $detected,
            'language_name' => $this->supported_languages[$detected]['name'] ?? $detected,
            'is_rtl' => $this->is_rtl($detected),
        ]);
    }

    /**
     * AJAX: Translate message
     */
    public function ajax_translate_message(): void {
        check_ajax_referer('ds_language_nonce', 'nonce');

        $text = isset($_POST['text']) ? sanitize_text_field(wp_unslash($_POST['text'])) : '';
        $target_lang = isset($_POST['target_lang']) ? sanitize_text_field(wp_unslash($_POST['target_lang'])) : 'en';
        $source_lang = isset($_POST['source_lang']) ? sanitize_text_field(wp_unslash($_POST['source_lang'])) : null;
        
        if (empty($text)) {
            wp_send_json_error(['message' => __('متن خالی است.', 'ds-chat')]);
            return;
        }

        if (!array_key_exists($target_lang, $this->supported_languages)) {
            wp_send_json_error(['message' => __('زبان هدف نامعتبر است.', 'ds-chat')]);
            return;
        }

        $translated = $this->translate($text, $target_lang, $source_lang);
        
        wp_send_json_success([
            'translated_text' => $translated,
            'source_lang' => $source_lang ?: $this->detect_text_language($text),
            'target_lang' => $target_lang,
        ]);
    }
}

