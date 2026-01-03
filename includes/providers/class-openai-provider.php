<?php
/**
 * OpenAI Provider
 * Handles communication with the OpenAI API with enhanced error handling.
 *
 * @package DeepSeek_Chat
 * @since 4.0.0
 */

if (!defined('ABSPATH')) exit;

// Ensure the interface is loaded
if (!interface_exists('DS_AI_Provider_Interface')) {
    require_once dirname(__FILE__) . '/interface-ai-provider.php';
}
// Ensure DS_Settings is loaded
if (!class_exists('DS_Settings')) {
    $settings_path = DS_CHAT_INCLUDES_PATH . 'core/class-settings.php'; // Adjust path if needed
    if (file_exists($settings_path)) require_once $settings_path;
}

class DS_OpenAI_Provider implements DS_AI_Provider_Interface {

    private $api_key;
    private $api_url = 'https://api.openai.com/v1/chat/completions';

    public function __construct() {
        $settings = new DS_Settings();
        $this->api_key = $settings->get('openai_api_key'); // Reads DS_CHAT_OPENAI_API_KEY from wp-config
    }

    /**
     * Send request to OpenAI API with comprehensive error handling.
     *
     * @param array $messages Conversation messages.
     * @param array $options Additional options (model, temperature, max_tokens).
     * @return array Response array with 'content', 'model', 'usage'.
     * @throws Exception On API key issues, connection errors, HTTP errors, or invalid responses.
     */
    public function send_request($messages, $options = []) {
        // 1. Check for API Key
        if (empty($this->api_key)) {
            error_log('OpenAI Provider Error: API key is not configured in wp-config.php (DS_CHAT_OPENAI_API_KEY).');
            throw new Exception(__('کلید API OpenAI در `wp-config.php` تنظیم نشده است.', 'ds-chat'));
        }

        // SECURITY FIX: Validate that API URL uses HTTPS
        if (strpos($this->api_url, 'https://') !== 0) {
            throw new Exception('Invalid API URL: Must use HTTPS');
        }

        // 2. Prepare Request Data
        $model = $options['model'] ?? 'gpt-4o-mini'; // Sensible default
        $temperature = isset($options['temperature']) ? floatval($options['temperature']) : 0.7;
        $max_tokens = isset($options['max_tokens']) ? intval($options['max_tokens']) : 1500;

        $body = json_encode([
            'model' => $model,
            'messages' => $messages,
            'temperature' => $temperature,
            'max_tokens' => $max_tokens,
        ]);

        if ($body === false) {
            error_log('OpenAI Provider Error: Failed to JSON encode request body.');
            throw new Exception(__('خطا در آماده‌سازی درخواست برای API OpenAI.', 'ds-chat'));
        }

        $headers = [
            'Authorization' => 'Bearer ' . $this->api_key,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];

        $args = [
            'headers' => $headers,
            'body' => $body,
            'timeout' => 90, // OpenAI can sometimes be slower
            'method' => 'POST',
             'data_format' => 'body',
             'sslverify' => apply_filters('ds_http_request_sslverify', true),
        ];

        // 3. Make the HTTP Request
        $response = wp_remote_post($this->api_url, $args);

        // 4. Check for WP_Error
        if (is_wp_error($response)) {
            $error_message = $response->get_error_message();
            error_log('OpenAI Provider wp_remote_post Error: ' . $error_message);
            throw new Exception(sprintf(__('خطا در ارتباط با سرور OpenAI: %s', 'ds-chat'), $error_message));
        }

        // 5. Check HTTP Status Code
        $status_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        if ($status_code >= 400) {
            $api_error_message = "HTTP Status $status_code";
            $decoded_body = json_decode($response_body, true);
            // OpenAI error structure: { "error": { "message": "...", "type": "...", ... } }
            if (json_last_error() === JSON_ERROR_NONE && isset($decoded_body['error']['message'])) {
                 $api_error_message = $decoded_body['error']['message'];
            } elseif (!empty($response_body)) {
                 $api_error_message .= ' - Response: ' . substr(strip_tags($response_body), 0, 100);
            } else {
                 $api_error_message .= ' - ' . wp_remote_retrieve_response_message($response);
            }
            error_log("OpenAI Provider HTTP Error ($status_code): " . $api_error_message);
            if ($status_code === 401) {
                 throw new Exception(__('خطای احراز هویت: کلید API OpenAI نامعتبر یا منقضی شده است.', 'ds-chat'));
            } elseif ($status_code === 429) {
                 throw new Exception(__('خطای محدودیت درخواست: تعداد درخواست‌ها یا سهمیه OpenAI شما تمام شده است.', 'ds-chat'));
            }
            throw new Exception(sprintf(__('خطا در دریافت پاسخ از OpenAI (کد: %d): %s', 'ds-chat'), $status_code, $api_error_message));
        }

        // 6. Decode JSON Response Body
        $data = json_decode($response_body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            if (defined('DS_CHAT_DEBUG') && DS_CHAT_DEBUG) {
                error_log('OpenAI Provider JSON Decode Error: ' . json_last_error_msg() . ' - Body: ' . substr($response_body, 0, 500));
            }
            throw new Exception(__('پاسخ دریافتی از سرور OpenAI نامعتبر است (خطای JSON).', 'ds-chat'));
        }

        // 7. Check for API-Specific Errors (Redundant check)
        if (isset($data['error'])) {
            $error_message = is_array($data['error']) ? ($data['error']['message'] ?? json_encode($data['error'])) : $data['error'];
            error_log('OpenAI Provider API Returned Error: ' . $error_message);
            throw new Exception(sprintf(__('API OpenAI خطا برگرداند: %s', 'ds-chat'), $error_message));
        }

        // 8. Validate the expected response structure
        if (!isset($data['choices'][0]['message']['content'])) {
            if (defined('DS_CHAT_DEBUG') && DS_CHAT_DEBUG) {
                error_log('OpenAI Provider Error: Invalid response structure. "content" missing. Response: ' . substr($response_body, 0, 500));
            }
            throw new Exception(__('ساختار پاسخ دریافتی از OpenAI نامعتبر است.', 'ds-chat'));
        }

        // 9. Return successful data
        return [
            'content' => $data['choices'][0]['message']['content'],
            'model' => $data['model'] ?? $model,
            'usage' => $data['usage'] ?? [],
        ];
    }

    /**
     * Validate API key by making a simple test request.
     */
    public function validate_api_key() {
        if (empty($this->api_key)) {
            return false;
        }
        try {
            $test_messages = [['role' => 'user', 'content' => 'Test']];
            $options = ['max_tokens' => 5, 'model' => 'gpt-3.5-turbo']; // Use a cheap model for validation
            $response = $this->send_request($test_messages, $options);
            return isset($response['content']);
        } catch (Exception $e) {
            error_log('OpenAI Provider API Key Validation Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get provider name.
     */
    public function get_provider_name() {
        return 'OpenAI';
    }

    /**
     * Get available models.
     */
    public function get_available_models() {
        return [
            'gpt-4o' => __('GPT-4o (پرچمدار)', 'ds-chat'),
            'gpt-4o-mini' => __('GPT-4o Mini (سریع و ارزان)', 'ds-chat'),
            'gpt-4-turbo' => __('GPT-4 Turbo', 'ds-chat'),
            //'gpt-4-turbo-preview' => __('GPT-4 Turbo Preview', 'ds-chat'), // Older preview
            //'gpt-4' => __('GPT-4', 'ds-chat'), // Base GPT-4 less common now
            'gpt-3.5-turbo' => __('GPT-3.5 Turbo (اقتصادی)', 'ds-chat'),
        ];
    }

    /**
     * Check if streaming is supported.
     */
    public function supports_streaming() {
        return true;
    }
}