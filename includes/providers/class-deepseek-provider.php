<?php
/**
 * DeepSeek AI Provider
 * Handles communication with the DeepSeek API with enhanced error handling.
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


class DS_DeepSeek_Provider implements DS_AI_Provider_Interface {

    private $api_key;
    private $api_url = 'https://api.deepseek.com/chat/completions';

    public function __construct() {
        // Use DS_Settings to get the key safely from wp-config.php constant
        $settings = new DS_Settings();
        $this->api_key = $settings->get('deepseek_api_key'); // Relies on DS_Settings reading the constant
    }

    /**
     * Send request to DeepSeek API with comprehensive error handling.
     *
     * @param array $messages Conversation messages.
     * @param array $options Additional options (model, temperature, max_tokens).
     * @return array Response array with 'content', 'model', 'usage'.
     * @throws Exception On API key issues, connection errors, HTTP errors, or invalid responses.
     */
    public function send_request($messages, $options = []) {
        // 1. Check for API Key
        if (empty($this->api_key)) {
            error_log('DeepSeek Provider Error: API key is not configured in wp-config.php (DS_CHAT_DEEPSEEK_API_KEY).');
            throw new Exception(__('کلید API DeepSeek در `wp-config.php` تنظیم نشده است.', 'ds-chat'));
        }

        // SECURITY FIX: Validate that API URL uses HTTPS
        if (strpos($this->api_url, 'https://') !== 0) {
            throw new Exception('Invalid API URL: Must use HTTPS');
        }

        // 2. Prepare Request Data
        $model = $options['model'] ?? 'deepseek-chat';
        $temperature = isset($options['temperature']) ? floatval($options['temperature']) : 0.7;
        $max_tokens = isset($options['max_tokens']) ? intval($options['max_tokens']) : 1500;

        $body = json_encode([
            'model' => $model,
            'messages' => $messages,
            'temperature' => $temperature,
            'max_tokens' => $max_tokens,
            // 'stream' => false, // Explicitly set stream to false if not handling streaming
        ]);

        if ($body === false) {
            error_log('DeepSeek Provider Error: Failed to JSON encode request body.');
            throw new Exception(__('خطا در آماده‌سازی درخواست برای API.', 'ds-chat'));
        }

        $headers = [
            'Authorization' => 'Bearer ' . $this->api_key,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json', // Be explicit about accepted response type
        ];

        $args = [
            'headers' => $headers,
            'body' => $body,
            'timeout' => 60, // Increased timeout for potentially long responses
            'method' => 'POST',
             'data_format' => 'body',
             'sslverify' => apply_filters('ds_http_request_sslverify', true), // Allow filtering SSL verification
        ];

        // 3. Make the HTTP Request
        $response = wp_remote_post($this->api_url, $args);

        // 4. Check for WP_Error (Connection issues, DNS errors, timeouts, etc.)
        if (is_wp_error($response)) {
            $error_message = $response->get_error_message();
            error_log('DeepSeek Provider wp_remote_post Error: ' . $error_message);
            throw new Exception(sprintf(__('خطا در ارتباط با سرور DeepSeek: %s', 'ds-chat'), $error_message));
        }

        // 5. Check HTTP Status Code
        $status_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        if ($status_code >= 400) {
            $api_error_message = "HTTP Status $status_code";
            $decoded_body = json_decode($response_body, true);
            if (json_last_error() === JSON_ERROR_NONE && isset($decoded_body['error']['message'])) {
                 $api_error_message = $decoded_body['error']['message'];
            } elseif (!empty($response_body)) {
                 // Try to get a snippet of the non-JSON body
                 $api_error_message .= ' - Response: ' . substr(strip_tags($response_body), 0, 100);
            } else {
                 $api_error_message .= ' - ' . wp_remote_retrieve_response_message($response);
            }
            error_log("DeepSeek Provider HTTP Error ($status_code): " . $api_error_message);
            // Provide more specific user messages for common errors
            if ($status_code === 401) {
                 throw new Exception(__('خطای احراز هویت: کلید API DeepSeek نامعتبر یا منقضی شده است.', 'ds-chat'));
            } elseif ($status_code === 429) {
                 throw new Exception(__('خطای محدودیت درخواست: تعداد درخواست‌ها به API DeepSeek بیش از حد مجاز بوده است.', 'ds-chat'));
            }
            throw new Exception(sprintf(__('خطا در دریافت پاسخ از DeepSeek (کد: %d): %s', 'ds-chat'), $status_code, $api_error_message));
        }

        // 6. Decode JSON Response Body
        $data = json_decode($response_body, true);

        // Check for JSON decoding errors
        if (json_last_error() !== JSON_ERROR_NONE) {
            if (defined('DS_CHAT_DEBUG') && DS_CHAT_DEBUG) {
                error_log('DeepSeek Provider JSON Decode Error: ' . json_last_error_msg() . ' - Body: ' . substr($response_body, 0, 500));
            }
            throw new Exception(__('پاسخ دریافتی از سرور DeepSeek نامعتبر است (خطای JSON).', 'ds-chat'));
        }

        // 7. Check for API-Specific Errors within the JSON data (redundant if HTTP check is thorough, but good practice)
        if (isset($data['error'])) {
            $error_message = is_array($data['error']) ? ($data['error']['message'] ?? json_encode($data['error'])) : $data['error'];
            error_log('DeepSeek Provider API Returned Error: ' . $error_message);
            throw new Exception(sprintf(__('API DeepSeek خطا برگرداند: %s', 'ds-chat'), $error_message));
        }

        // 8. Validate the expected response structure
        if (!isset($data['choices'][0]['message']['content'])) {
            if (defined('DS_CHAT_DEBUG') && DS_CHAT_DEBUG) {
                error_log('DeepSeek Provider Error: Invalid response structure. "content" missing. Response: ' . substr($response_body, 0, 500));
            }
            throw new Exception(__('ساختار پاسخ دریافتی از DeepSeek نامعتبر است.', 'ds-chat'));
        }

        // 9. Return successful data
        return [
            'content' => $data['choices'][0]['message']['content'],
            'model' => $data['model'] ?? $model, // Use returned model if available
            'usage' => $data['usage'] ?? [],   // Include token usage info
        ];
    }

    /**
     * Validate API key by making a simple test request.
     *
     * @return bool True if the key is likely valid, false otherwise.
     */
    public function validate_api_key() {
        if (empty($this->api_key)) {
            return false;
        }

        try {
            // Make a minimal request
            $test_messages = [['role' => 'user', 'content' => 'Test']];
            $options = ['max_tokens' => 5]; // Request a very short response

            $response = $this->send_request($test_messages, $options);

            // If send_request didn't throw an exception and returned content, key is likely valid
            return isset($response['content']);

        } catch (Exception $e) {
            // Log the specific validation error
            error_log('DeepSeek Provider API Key Validation Error: ' . $e->getMessage());
            return false; // Any exception during the test means the key is invalid or unusable
        }
    }

    /**
     * Get provider name.
     */
    public function get_provider_name() {
        return 'DeepSeek';
    }

    /**
     * Get available models for this provider.
     */
    public function get_available_models() {
        // These could potentially be fetched from an API endpoint in the future
        return [
            'deepseek-chat' => __('DeepSeek Chat (پیش‌فرض)', 'ds-chat'),
            'deepseek-coder' => __('DeepSeek Coder (کدنویسی)', 'ds-chat'), // Added Coder model
            // Add other models as they become available
        ];
    }

    /**
     * Check if streaming is supported (Assume yes for now, needs implementation if used).
     */
    public function supports_streaming() {
        return true; // Requires specific implementation in send_request if actually used
    }
}