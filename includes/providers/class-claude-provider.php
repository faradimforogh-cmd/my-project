<?php
/**
 * Anthropic Claude Provider
 * Handles communication with the Anthropic Claude API with enhanced error handling.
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

class DS_Claude_Provider implements DS_AI_Provider_Interface {

    private $api_key;
    private $api_url = 'https://api.anthropic.com/v1/messages';
    private $api_version = '2023-06-01'; // Required API version header

    public function __construct() {
        $settings = new DS_Settings();
        $this->api_key = $settings->get('anthropic_api_key'); // Reads DS_CHAT_ANTHROPIC_API_KEY
    }

    /**
     * Send request to Claude API with comprehensive error handling.
     *
     * @param array $messages Conversation messages (OpenAI format).
     * @param array $options Additional options (model, temperature, max_tokens).
     * @return array Response array with 'content', 'model', 'usage'.
     * @throws Exception On API key issues, connection errors, HTTP errors, or invalid responses.
     */
    public function send_request($messages, $options = []) {
        // 1. Check for API Key
        if (empty($this->api_key)) {
            error_log('Claude Provider Error: API key is not configured in wp-config.php (DS_CHAT_ANTHROPIC_API_KEY).');
            throw new Exception(__('کلید API Anthropic (Claude) در `wp-config.php` تنظیم نشده است.', 'ds-chat'));
        }

        // SECURITY FIX: Validate that API URL uses HTTPS
        if (strpos($this->api_url, 'https://') !== 0) {
            throw new Exception('Invalid API URL: Must use HTTPS');
        }

        // 2. Prepare Request Data (Convert to Claude format)
        $model = $options['model'] ?? 'claude-3-5-sonnet-20240620'; // Use the latest Sonnet as default
        $temperature = isset($options['temperature']) ? floatval($options['temperature']) : 0.7;
        // Claude uses max_tokens differently, ensure it's within reasonable limits (e.g., max 4096)
        $max_tokens = min(4096, isset($options['max_tokens']) ? intval($options['max_tokens']) : 1500);

        $system_message = '';
        $formatted_messages = [];
        $has_user_message = false;

        foreach ($messages as $msg) {
            if ($msg['role'] === 'system' && empty($system_message)) { // Use the first system message
                $system_message = $msg['content'];
            } elseif (in_array($msg['role'], ['user', 'assistant'])) {
                 // Ensure alternating user/assistant roles if possible, Claude requires this structure
                 // Simple approach: just add them. More complex logic might be needed for strict alternation.
                $formatted_messages[] = [
                    'role' => $msg['role'], // 'user' or 'assistant'
                    'content' => $msg['content']
                ];
                if ($msg['role'] === 'user') $has_user_message = true;
            }
        }

        // Claude requires at least one user message
        if (!$has_user_message) {
            error_log('Claude Provider Error: No user message found in the input.');
            throw new Exception(__('برای ارسال درخواست به Claude، حداقل یک پیام کاربر لازم است.', 'ds-chat'));
        }

        $body_array = [
            'model' => $model,
            'messages' => $formatted_messages,
            'temperature' => $temperature,
            'max_tokens' => $max_tokens,
        ];

        if (!empty($system_message)) {
            $body_array['system'] = $system_message;
        }

        $body = json_encode($body_array);
        if ($body === false) {
            error_log('Claude Provider Error: Failed to JSON encode request body.');
            throw new Exception(__('خطا در آماده‌سازی درخواست برای API Claude.', 'ds-chat'));
        }

        $headers = [
            'x-api-key' => $this->api_key,
            'anthropic-version' => $this->api_version,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];

        $args = [
            'headers' => $headers,
            'body' => $body,
            'timeout' => 90,
            'method' => 'POST',
             'data_format' => 'body',
             'sslverify' => apply_filters('ds_http_request_sslverify', true),
        ];

        // 3. Make the HTTP Request
        $response = wp_remote_post($this->api_url, $args);

        // 4. Check for WP_Error
        if (is_wp_error($response)) {
            $error_message = $response->get_error_message();
            error_log('Claude Provider wp_remote_post Error: ' . $error_message);
            throw new Exception(sprintf(__('خطا در ارتباط با سرور Anthropic: %s', 'ds-chat'), $error_message));
        }

        // 5. Check HTTP Status Code
        $status_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        if ($status_code >= 400) {
            $api_error_message = "HTTP Status $status_code";
            $decoded_body = json_decode($response_body, true);
            // Claude error structure: { "type": "error", "error": { "type": "...", "message": "..." } }
            if (json_last_error() === JSON_ERROR_NONE && isset($decoded_body['error']['message'])) {
                 $api_error_message = $decoded_body['error']['message'];
                 if (isset($decoded_body['error']['type'])) {
                      $api_error_message .= ' (Type: ' . $decoded_body['error']['type'] . ')';
                 }
            } elseif (!empty($response_body)) {
                 $api_error_message .= ' - Response: ' . substr(strip_tags($response_body), 0, 100);
            } else {
                 $api_error_message .= ' - ' . wp_remote_retrieve_response_message($response);
            }
            error_log("Claude Provider HTTP Error ($status_code): " . $api_error_message);
            if ($status_code === 401 || $status_code === 403) {
                 throw new Exception(__('خطای احراز هویت: کلید API Anthropic نامعتبر یا مجوز کافی ندارد.', 'ds-chat'));
            } elseif ($status_code === 429) {
                 throw new Exception(__('خطای محدودیت درخواست: تعداد درخواست‌ها به API Anthropic بیش از حد مجاز بوده است.', 'ds-chat'));
            }
            throw new Exception(sprintf(__('خطا در دریافت پاسخ از Anthropic (کد: %d): %s', 'ds-chat'), $status_code, $api_error_message));
        }

        // 6. Decode JSON Response Body
        $data = json_decode($response_body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            if (defined('DS_CHAT_DEBUG') && DS_CHAT_DEBUG) {
                error_log('Claude Provider JSON Decode Error: ' . json_last_error_msg() . ' - Body: ' . substr($response_body, 0, 500));
            }
            throw new Exception(__('پاسخ دریافتی از سرور Anthropic نامعتبر است (خطای JSON).', 'ds-chat'));
        }

        // 7. Check for API-Specific Errors (Redundant check)
        if (isset($data['error']) || (isset($data['type']) && $data['type'] === 'error')) {
            $error_details = $data['error'] ?? $data; // Use 'error' field if available
            $error_message = $error_details['message'] ?? json_encode($error_details);
            error_log('Claude Provider API Returned Error: ' . $error_message);
            throw new Exception(sprintf(__('API Anthropic خطا برگرداند: %s', 'ds-chat'), $error_message));
        }

        // 8. Validate the expected response structure
        // Claude structure: { ..., "content": [ { "type": "text", "text": "..." } ], "usage": { ... } }
        if (!isset($data['content'][0]['text'])) {
             // Log if the structure is different (e.g., might be an image block or tool use)
             if (defined('DS_CHAT_DEBUG') && DS_CHAT_DEBUG) {
                 error_log('Claude Provider Error: Invalid response structure or non-text content block received. Response: ' . substr($response_body, 0, 500));
             }
             // For now, only handle the first text block if present
             // Find the first text block if structure is different
             $found_text = '';
             if (isset($data['content']) && is_array($data['content'])) {
                  foreach ($data['content'] as $block) {
                      if (isset($block['type']) && $block['type'] === 'text' && isset($block['text'])) {
                          $found_text = $block['text'];
                          break;
                      }
                  }
             }
             if (empty($found_text)) {
                 throw new Exception(__('ساختار پاسخ دریافتی از Anthropic نامعتبر است یا شامل محتوای متنی نیست.', 'ds-chat'));
             }
             // Use the found text if the primary check failed but a text block exists
             $data['content'][0]['text'] = $found_text;
        }


        // 9. Return successful data
        return [
            'content' => $data['content'][0]['text'], // Get text from the first content block
            'model' => $data['model'] ?? $model,
            'usage' => $data['usage'] ?? [], // Include token usage (input_tokens, output_tokens)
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
            // Claude requires at least one user message
            $test_messages = [['role' => 'user', 'content' => 'Test']];
            $options = ['max_tokens' => 5, 'model' => 'claude-3-haiku-20240307']; // Use fastest/cheapest model for validation
            $response = $this->send_request($test_messages, $options);
            return isset($response['content']);
        } catch (Exception $e) {
            error_log('Claude Provider API Key Validation Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get provider name.
     */
    public function get_provider_name() {
        return 'Anthropic Claude';
    }

    /**
     * Get available models.
     */
    public function get_available_models() {
        // Update model names if needed based on Anthropic documentation
        return [
            'claude-3-5-sonnet-20240620' => __('Claude 3.5 Sonnet (جدیدترین)', 'ds-chat'),
            'claude-3-opus-20240229' => __('Claude 3 Opus (قدرتمندترین)', 'ds-chat'),
            'claude-3-sonnet-20240229' => __('Claude 3 Sonnet (متعادل)', 'ds-chat'),
            'claude-3-haiku-20240307' => __('Claude 3 Haiku (سریع)', 'ds-chat'),
            // 'claude-2.1' => __('Claude 2.1', 'ds-chat'), // Older models if still relevant
            // 'claude-2.0' => __('Claude 2.0', 'ds-chat'),
            // 'claude-instant-1.2' => __('Claude Instant 1.2', 'ds-chat'),
        ];
    }

    /**
     * Check if streaming is supported.
     */
    public function supports_streaming() {
        return true; // Anthropic Messages API supports streaming
    }
}