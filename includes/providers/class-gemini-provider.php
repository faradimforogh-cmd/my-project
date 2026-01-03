<?php
/**
 * Google Gemini Provider
 * Handles communication with the Google AI Gemini API with enhanced error handling.
 *
 * @package DeepSeek_Chat
 * @since 4.0.0 / 4.2.3 (Multimodal File Processing - Model Fix)
 */

if (!defined('ABSPATH')) exit;

if (!interface_exists('DS_AI_Provider_Interface')) {
    require_once dirname(__FILE__) . '/interface-ai-provider.php';
}
if (!class_exists('DS_Settings')) {
    $settings_path = DS_CHAT_INCLUDES_PATH . 'core/class-settings.php';
    if (file_exists($settings_path)) require_once $settings_path;
}

class DS_Gemini_Provider implements DS_AI_Provider_Interface {

    private $api_key;
    private $api_base_url = 'https://generativelanguage.googleapis.com/v1beta/models/';

    public function __construct() {
        $settings = new DS_Settings();
        $this->api_key = $settings->get('google_api_key');
    }

    /**
     * ارسال درخواست به جِمینی
     */
    public function send_request($messages, $options = []) {
        if (empty($this->api_key)) {
            throw new Exception(__('کلید API Google تنظیم نشده است.', 'ds-chat'));
        }

        // SECURITY FIX: Validate that API URL uses HTTPS
        if (strpos($this->api_base_url, 'https://') !== 0) {
            throw new Exception('Invalid API URL: Must use HTTPS');
        }

        // FIX: استفاده از نام‌های پایدار مدل
        $model = $options['model'] ?? 'gemini-2.5-flash';
        $temperature = $options['temperature'] ?? 0.7;
        $max_tokens = $options['max_tokens'] ?? 1500;
        
        // SECURITY FIX: Send API key in header, not query string (prevents logging/exposure)
        $api_url = $this->api_base_url . $model . ':generateContent';

        $contents = [];
        $system_instruction = '';

        foreach ($messages as $msg) {
            if ($msg['role'] === 'system') {
                $system_instruction = $msg['content'];
            } else {
                $role = $msg['role'] === 'assistant' ? 'model' : 'user';
                
                $parts = [];
                // Check for multimodal parts (file data)
                if (isset($msg['base64_data']) && isset($msg['mime_type'])) {
                    // فایل PDF باید به عنوان یک part مجزا قبل از متن اصلی قرار گیرد
                    $parts[] = [
                        'inlineData' => [
                            'data' => $msg['base64_data'],
                            'mimeType' => $msg['mime_type']
                        ]
                    ];
                }
                
                // Add text part
                $parts[] = ['text' => $msg['content']];
                
                $contents[] = [
                    'role' => $role,
                    'parts' => $parts
                ];
            }
        }

        $body = [
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => $temperature,
                'maxOutputTokens' => $max_tokens,
            ]
        ];

        if (!empty($system_instruction)) {
            $body['systemInstruction'] = ['parts' => [['text' => $system_instruction]]];
        }
        
        $response = wp_remote_post($api_url, [
            'headers' => [
                'Content-Type' => 'application/json',
                'x-goog-api-key' => $this->api_key
            ],
            'body' => json_encode($body),
            'timeout' => 90,
        ]);

        if (is_wp_error($response)) {
            throw new Exception($response->get_error_message());
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (isset($data['error'])) {
             // FIX: نمایش خطای دقیق از API
            throw new Exception("Gemini API Error (Status {$response['response']['code']}): " . ($data['error']['message'] ?? __('خطای ناشناخته', 'ds-chat')));
        }

        if (!isset($data['candidates'][0]['content']['parts'][0]['text'])) {
            throw new Exception(__('پاسخ نامعتبر: متن استخراج شده در ساختار پاسخ یافت نشد.', 'ds-chat'));
        }

        return [
            'content' => $data['candidates'][0]['content']['parts'][0]['text'],
            'model' => $model,
            'usage' => $data['usageMetadata'] ?? [],
        ];
    }

    /**
     * متد جدید: پردازش یک فایل (PDF/تصویر) با استفاده از مدل Multimodal
     */
    public function process_file_for_content($file_path, $mime_type, $prompt) {
        if (empty($this->api_key)) {
            throw new Exception(__('کلید API Google برای پردازش فایل تنظیم نشده است.', 'ds-chat'));
        }
        
        $file_content = file_get_contents($file_path);
        if ($file_content === false) {
            error_log("DS Gemini Provider: Failed to read file: $file_path");
            throw new Exception(__('خطا در خواندن فایل از دیسک سرور.', 'ds-chat'));
        }

        $base64_data = base64_encode($file_content);

        $messages = [
            // فایل باید به عنوان یک Part در پیام کاربر تزریق شود
            [
                'role' => 'user', 
                'content' => $prompt,
                'mime_type' => $mime_type,
                'base64_data' => $base64_data
            ]
        ];

        // FIX: تغییر مدل به نام پایدار
        $options = [
            'model' => 'gemini-2.5-pro', // Pro برای تحلیل دقیق اسناد بهتر است
            'temperature' => 0.2, 
            'max_tokens' => 32000
        ];

        $response = $this->send_request($messages, $options);
        
        return $response['content'];
    }


    public function validate_api_key() {
        if (empty($this->api_key)) return false;
        try {
            $test_messages = [['role' => 'user', 'content' => 'Test']];
            // FIX: استفاده از مدل Flash به عنوان سریع‌ترین مدل
            $options = ['max_tokens' => 5, 'model' => 'gemini-2.5-flash']; 
            $response = $this->send_request($test_messages, $options);
            return isset($response['content']);
        } catch (Exception $e) {
            error_log('Gemini Provider API Key Validation Error: ' . $e->getMessage());
            return false;
        }
    }

    public function get_provider_name() { return 'Google Gemini'; }

    public function get_available_models() {
        // FIX: استفاده از نام‌های پایدار برای لیست مدل‌ها
        return [
            'gemini-2.5-pro' => __('Gemini 2.5 Pro (قدرتمند و دقیق)', 'ds-chat'),
            'gemini-2.5-flash' => __('Gemini 2.5 Flash (سریع و بهینه)', 'ds-chat'),
            // 'gemini-2.0-flash-exp' => __('Gemini 2.0 Flash (آزمایشی)', 'ds-chat'), // حذف مدل‌های قدیمی
        ];
    }

    public function supports_streaming() { return true; }
}