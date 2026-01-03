<?php
/**
 * Frontend AJAX Handler Class
 * Handles AJAX requests from frontend (public-facing)
 *
 * @package DeepSeek_Chat
 * @since 4.5.0
 * @path includes/ajax/class-frontend-ajax-handler.php
 */

if (!defined('ABSPATH')) exit;

class DS_Frontend_AJAX_Handler {

    /**
     * Constructor - Register AJAX actions
     */
    public function __construct() {
        // Frontend AJAX (logged in + logged out)
        add_action('wp_ajax_ds_submit_lead_frontend', [$this, 'handle_submit_lead']);
        add_action('wp_ajax_nopriv_ds_submit_lead_frontend', [$this, 'handle_submit_lead']);

        add_action('wp_ajax_ds_chat_message_frontend', [$this, 'handle_chat_message']);
        add_action('wp_ajax_nopriv_ds_chat_message_frontend', [$this, 'handle_chat_message']);
    }

    /**
     * Handle lead submission from frontend
     * 
     * @return void Sends JSON response
     */
    public function handle_submit_lead(): void {
        // Security: Verify nonce
        if (!check_ajax_referer('ds_chat_nonce', 'nonce', false)) {
            wp_send_json_error([
                'message' => __('نشست شما منقضی شده است. لطفاً صفحه را رفرش کنید.', 'ds-chat'),
                'code' => 'invalid_nonce'
            ], 403);
            return;
        }
        
        // SECURITY: Rate limiting - 5 lead submissions per 5 minutes
        if (!$this->check_rate_limit('submit_lead', 5, 300)) return;
        
        // Validate and sanitize input
        $name = isset($_POST['name']) ? DS_Security_Helper::sanitize_text($_POST['name']) : '';
        $phone = isset($_POST['phone']) ? DS_Security_Helper::sanitize_text($_POST['phone']) : '';
        $email = isset($_POST['email']) ? DS_Security_Helper::validate_email($_POST['email']) : '';

        if (empty($name) || empty($phone)) {
            wp_send_json_error([
                'message' => __('نام و شماره تماس الزامی است.', 'ds-chat')
            ], 400);
            return;
        }
        
        // Validate phone number
        $phone = DS_Security_Helper::validate_phone($phone);
        if (!$phone) {
            wp_send_json_error([
                'message' => __('شماره تماس نامعتبر است. فرمت صحیح: 09XXXXXXXXX', 'ds-chat')
            ], 400);
            return;
        }
        
        try {
            $db = new DS_Database();
            $conn = $db->get_connection($db_error);
            
            if (!$conn) {
                throw new Exception('Database connection failed');
            }
            
            $leads_table = $db->table('leads');
            
            // Check for existing lead
            $existing_id = null;
            if ($conn instanceof wpdb) {
                $existing_id = $conn->get_var($conn->prepare(
                    "SELECT id FROM {$leads_table} WHERE phone = %s",
                    $phone
                ));
            } elseif ($conn instanceof mysqli) {
                $stmt = $conn->prepare("SELECT id FROM {$leads_table} WHERE phone = ?");
                $stmt->bind_param("s", $phone);
                $stmt->execute();
                $stmt->bind_result($existing_id);
                $stmt->fetch();
                $stmt->close();
            }
            
            if ($existing_id) {
                wp_send_json_success([
                    'lead_id' => (int)$existing_id,
                    'message' => __('خوش آمدید!', 'ds-chat')
                ]);
                return;
            }
            
            // Insert new lead
            $inserted = false;
            $lead_id = 0;
            
            if ($conn instanceof wpdb) {
                $inserted = $conn->insert(
                    $leads_table,
                    ['name' => $name, 'phone' => $phone, 'email' => $email, 'status' => 'active'],
                    ['%s', '%s', '%s', '%s']
                );
                $lead_id = $conn->insert_id;
            } elseif ($conn instanceof mysqli) {
                $stmt = $conn->prepare("INSERT INTO {$leads_table} (name, phone, email, status) VALUES (?, ?, ?, 'active')");
                $stmt->bind_param("sss", $name, $phone, $email);
                $inserted = $stmt->execute();
                $lead_id = $conn->insert_id;
                $stmt->close();
            }
            
            if ($inserted) {
                DS_Security_Helper::log_security_event('lead_created', ['lead_id' => $lead_id]);
                
                // Track analytics
                if (class_exists('DS_Analytics_Manager')) {
                    $analytics = DS_Analytics_Manager::instance();
                    $analytics->track_lead($lead_id, ['name' => $name, 'phone' => $phone, 'email' => $email]);
                    do_action('ds_lead_created', $lead_id, ['name' => $name, 'phone' => $phone, 'email' => $email]);
                }
                
                wp_send_json_success([
                    'lead_id' => (int)$lead_id,
                    'message' => __('ثبت شد.', 'ds-chat')
                ], 201);
            } else {
                throw new Exception('Failed to insert lead');
            }
            
        } catch (Exception $e) {
            error_log('DS Frontend AJAX Error (submit_lead): ' . $e->getMessage());
            wp_send_json_error([
                'message' => __('خطای سرور. لطفاً دوباره تلاش کنید.', 'ds-chat')
            ], 500);
        }
    }

    /**
     * Handle chat message from frontend
     * 
     * @return void Sends JSON response
     */
    public function handle_chat_message(): void {
        // Security: Verify nonce
        if (!check_ajax_referer('ds_chat_nonce', 'nonce', false)) {
            wp_send_json_error([
                'message' => __('نشست شما منقضی شده است. لطفاً صفحه را رفرش کنید.', 'ds-chat'),
                'code' => 'invalid_nonce'
            ], 403);
            return;
        }
        
        // SECURITY: Rate limiting - 20 messages per minute
        if (!$this->check_rate_limit('chat_message', 20, 60)) return;
        
        // PERFORMANCE: Start timer
        if (class_exists('DS_Performance_Monitor')) {
            DS_Performance_Monitor::start_timer('chat_message');
        }
        
        // Validate input
        $message = isset($_POST['message']) ? DS_Security_Helper::sanitize_textarea($_POST['message']) : '';
        $lead_id = isset($_POST['lead_id']) ? DS_Security_Helper::validate_id($_POST['lead_id']) : false;
        $history_raw = isset($_POST['history']) ? wp_unslash($_POST['history']) : '[]';
        
        if (empty($message)) {
            wp_send_json_error(['message' => __('پیام خالی است.', 'ds-chat')], 400);
            return;
        }
        
        if (!$lead_id) {
            wp_send_json_error(['message' => __('کاربر نامعتبر.', 'ds-chat')], 400);
            return;
        }
        
        // Check dependencies
        if (!class_exists('DS_Conversation_Manager') || !class_exists('DS_Agent') || !class_exists('DS_Settings')) {
            wp_send_json_error(['message' => __('خطای سیستمی.', 'ds-chat')], 500);
            return;
        }
        
        try {
            $conversation_manager = new DS_Conversation_Manager();
            $settings = new DS_Settings();
            
            // Check human takeover
            if ($conversation_manager->has_human_takeover($lead_id)) {
                wp_send_json_success([
                    'reply' => __('منتظر پاسخ اپراتور باشید.', 'ds-chat'),
                    'human_takeover' => true
                ]);
                return;
            }
            
            // Parse and sanitize history
            $history = DS_Security_Helper::sanitize_json($history_raw);
            if (!is_array($history)) {
                $history = [];
            }
            $sanitized_history = array_slice($history, -10);
            
            // Get agent
            $agent_id = $settings->get('default_agent_id', 1);
            $agent = new DS_Agent($agent_id);
            
            if (!$agent->is_active()) {
                wp_send_json_error([
                    'message' => __('عامل هوش مصنوعی غیرفعال است.', 'ds-chat')
                ], 503);
                return;
            }
            
            // Get AI response
            $ai_response = $agent->get_response($message, $sanitized_history);
            
            // Save conversation
            $conversation = $conversation_manager->save_turn($lead_id, $message, $ai_response, $agent_id);
            $conversation_id = $conversation['conversation_id'] ?? 0;
            
            // Track analytics
            if (class_exists('DS_Analytics_Manager')) {
                $analytics = DS_Analytics_Manager::instance();
                $analytics->track_message($message, 'user', $conversation_id);
                $analytics->track_message($ai_response, 'assistant', $conversation_id);
                do_action('ds_chat_message_sent', $message, 'user', $conversation_id);
                do_action('ds_chat_message_sent', $ai_response, 'assistant', $conversation_id);
            }
            
            // PERFORMANCE: Stop timer and log
            if (class_exists('DS_Performance_Monitor')) {
                $metrics = DS_Performance_Monitor::stop_timer('chat_message');
                DS_Performance_Monitor::log_performance('chat_message', $metrics);
            }
            
            wp_send_json_success([
                'reply' => $ai_response,
                'human_takeover' => false
            ]);
            
        } catch (Exception $e) {
            error_log("DS Frontend AJAX Error (chat_message): " . $e->getMessage());
            wp_send_json_error([
                'message' => __('خطا در دریافت پاسخ. لطفاً دوباره تلاش کنید.', 'ds-chat')
            ], 500);
        }
    }

    /**
     * Check rate limit for frontend requests
     * 
     * @param string $action Action name
     * @param int $limit Max requests
     * @param int $period Time period in seconds
     * @return bool True if allowed
     */
    private function check_rate_limit(string $action, int $limit = 10, int $period = 60): bool {
        $ip = DS_Security_Helper::get_user_ip();
        $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field($_SERVER['HTTP_USER_AGENT']) : '';
        $identifier = md5($ip . $user_agent . $action);
        
        $transient_key = 'ds_rate_limit_' . $identifier;
        $current_count = (int) get_transient($transient_key);
        
        if ($current_count >= $limit) {
            wp_send_json_error([
                'message' => sprintf(
                    __('تعداد درخواست‌های شما بیش از حد مجاز است. لطفاً %d ثانیه صبر کنید.', 'ds-chat'),
                    $period
                ),
                'code' => 'rate_limit_exceeded',
                'retry_after' => $period
            ], 429);
            return false;
        }
        
        // Increment counter
        if ($current_count === 0) {
            set_transient($transient_key, 1, $period);
        } else {
            $ttl = get_option('_transient_timeout_' . $transient_key);
            $time_left = $ttl > time() ? $ttl - time() : $period;
            set_transient($transient_key, $current_count + 1, $time_left);
        }
        
        return true;
    }
}

