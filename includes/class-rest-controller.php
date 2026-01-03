<?php
/**
 * REST API Controller
 * Handles REST requests for DeepSeek Chat logic.
 *
 * @package DeepSeek_Chat
 * @since 4.0.0 / 4.2.5 (Security Fix: Rate Limiting)
 */

if (!defined('ABSPATH')) exit;

class DS_REST_Controller {

    private $namespace = 'ds-chat/v1'; // Namespace for the routes
    
    // --- RATE LIMITING CONSTANTS ---
    const RATE_LIMIT_COUNT = 10;      // Max requests allowed
    const RATE_LIMIT_PERIOD = 60;     // Time window in seconds (1 minute)

    public function __construct() {
        add_action('rest_api_init', [$this, 'register_routes']);
    }

    /**
     * Register REST API routes
     */
    public function register_routes() {
        // Submit lead - Publicly accessible for guests
        register_rest_route($this->namespace, '/submit-lead', [
            'methods' => WP_REST_Server::CREATABLE, // POST
            'callback' => [$this, 'handle_submit_lead'],
            'permission_callback' => [$this, 'check_public_access'] // Now includes rate limit
        ]);

        // Send chat message - Publicly accessible (handled by session/lead_id)
        register_rest_route($this->namespace, '/chat', [
            'methods' => WP_REST_Server::CREATABLE, // POST
            'callback' => [$this, 'handle_chat_message'],
            'permission_callback' => [$this, 'check_public_access'] // Now includes rate limit
        ]);

        // Get agent info - Public
        register_rest_route($this->namespace, '/agent/(?P<id>\d+)', [
            'methods' => WP_REST_Server::READABLE, // GET
            'callback' => [$this, 'handle_get_agent'],
            'permission_callback' => '__return_true'
        ]);

        // Get conversation history (Requires authentication/Admin)
        register_rest_route($this->namespace, '/conversation/(?P<lead_id>\d+)', [
            'methods' => WP_REST_Server::READABLE, // GET
            'callback' => [$this, 'handle_get_conversation'],
            'permission_callback' => [$this, 'check_admin_permission']
        ]);
    }

    /**
     * Permission callback for public endpoints.
     * Allows guests to submit leads/chats, but checks Rate Limit.
     */
    public function check_public_access(WP_REST_Request $request) {
        $check = $this->check_rate_limit();
        
        if (is_wp_error($check)) {
            return $check; // Returns WP_Error with status 429
        }
        
        // Ideally, you should implement a Nonce check or Recaptcha verification here.
        return true;
    }

     /**
      * Permission callback for admin-only endpoints.
      */
     public function check_admin_permission() {
         if (current_user_can('manage_options')) {
             return true;
         }
         return new WP_Error(
             'rest_forbidden',
             __('شما مجوز دسترسی به این منبع را ندارید.', 'ds-chat'),
             ['status' => is_user_logged_in() ? 403 : 401]
         );
     }

     /**
      * Helper function to get the real user IP address.
      * Handles common proxies/CDNs.
      */
     private function get_user_ip() {
         if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
             $ip = sanitize_text_field($_SERVER['HTTP_CLIENT_IP']);
         } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
             // Use the first IP in the list if multiple are present
             $ips = explode(',', sanitize_text_field($_SERVER['HTTP_X_FORWARDED_FOR']));
             $ip = trim($ips[0]);
         } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
             $ip = sanitize_text_field($_SERVER['REMOTE_ADDR']);
         } else {
             $ip = 'UNKNOWN_IP';
         }
         return $ip;
     }

    /**
     * Implements Rate Limiting based on user IP using Transients.
     *
     * @return bool|WP_Error True if request is allowed, WP_Error if limit exceeded.
     */
    private function check_rate_limit() {
        $ip = $this->get_user_ip();
        $transient_key = 'ds_chat_rate_' . md5($ip);
        
        $current_requests = (int) get_transient($transient_key);

        if ($current_requests >= self::RATE_LIMIT_COUNT) {
             // Rate limit exceeded
            return new WP_Error(
                'rest_rate_limit_exceeded',
                sprintf(__('تعداد درخواست‌های شما (%d در %d ثانیه) بیش از حد مجاز است. لطفاً پس از مدتی مجدداً تلاش کنید.', 'ds-chat'), self::RATE_LIMIT_COUNT, self::RATE_LIMIT_PERIOD),
                ['status' => 429, 'limit' => self::RATE_LIMIT_COUNT, 'period' => self::RATE_LIMIT_PERIOD]
            );
        }

        // Increment count and set/update transient
        if ($current_requests === 0) {
            // New request, set transient with full expiration period
            set_transient($transient_key, 1, self::RATE_LIMIT_PERIOD);
        } else {
            // Existing transient, calculate time remaining to maintain the sliding window effect
            // Note: This relies on the internal _transient_timeout option which is generally reliable.
            $ttl = get_option('_transient_timeout_' . $transient_key);
            $time_left = $ttl > time() ? $ttl - time() : self::RATE_LIMIT_PERIOD; 
            
            // Update the count without resetting the time (maintaining the existing window)
            set_transient($transient_key, $current_requests + 1, $time_left);
        }

        return true; // Request allowed
    }


    /**
     * Handle submit lead
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function handle_submit_lead(WP_REST_Request $request) {
        $params = $request->get_json_params();

        $name = isset($params['name']) ? sanitize_text_field($params['name']) : '';
        $phone = isset($params['phone']) ? sanitize_text_field($params['phone']) : '';
        $email = isset($params['email']) ? sanitize_email($params['email']) : '';

        if (empty($name) || empty($phone)) {
            return new WP_Error('missing_data', __('نام و شماره تماس الزامی است.', 'ds-chat'), ['status' => 400]);
        }

        // Validate phone number (Iran format)
        if (!preg_match('/^09\d{9}$/', $phone)) {
             return new WP_Error('invalid_phone', __('شماره تماس نامعتبر است.', 'ds-chat'), ['status' => 400]);
        }

        // --- Database Interaction ---
        // We assume DS_Database returns standard wpdb access or handles queries via standard WP methods.
        global $wpdb;
        
        // Fallback if DS_Database handles table prefixes internally
        $db = new DS_Database();
        $leads_table = $db->table('leads');
        
        // Check for existing phone number
        $existing_lead_id = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$leads_table} WHERE phone = %s", $phone));

         if ($existing_lead_id) {
             // Lead already exists
             $lead_id = $existing_lead_id;
             $message = __('شما قبلاً ثبت نام کرده‌اید.', 'ds-chat');
             $status_code = 200;
         } else {
             // Insert new lead
             $data = ['name' => $name, 'phone' => $phone, 'email' => $email, 'status' => 'active'];
             $format = ['%s', '%s', '%s', '%s'];
             
             $inserted = $wpdb->insert($leads_table, $data, $format);

             if ($inserted) {
                 $lead_id = $wpdb->insert_id;
                 $message = __('اطلاعات با موفقیت ثبت شد.', 'ds-chat');
                 $status_code = 201;
             } else {
                  error_log("REST Submit Lead: Insert failed - " . $wpdb->last_error);
                  return new WP_Error('insert_failed', __('خطا در ثبت اطلاعات.', 'ds-chat'), ['status' => 500]);
             }
         }

        return new WP_REST_Response([
            'success' => true,
            'lead_id' => (int) $lead_id,
            'message' => $message
        ], $status_code);
    }

    /**
     * Handle chat message
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function handle_chat_message(WP_REST_Request $request) {
        $params = $request->get_json_params();

        $message = isset($params['message']) ? sanitize_textarea_field($params['message']) : '';
        $lead_id = isset($params['lead_id']) ? intval($params['lead_id']) : 0;
        $history = isset($params['history']) && is_array($params['history']) ? $params['history'] : [];

        if (empty($message)) {
             return new WP_Error('missing_message', __('پیام نمی‌تواند خالی باشد.', 'ds-chat'), ['status' => 400]);
        }
         if ($lead_id <= 0) {
             return new WP_Error('invalid_lead_id', __('شناسه کاربر نامعتبر است.', 'ds-chat'), ['status' => 400]);
         }

        // Sanitize conversation history
        $sanitized_history = [];
        foreach ($history as $item) {
            if (isset($item['role']) && isset($item['content']) && is_string($item['role']) && is_string($item['content'])) {
                 $role = sanitize_text_field($item['role']);
                 if (in_array($role, ['user', 'assistant', 'system'])) {
                    $sanitized_history[] = [
                        'role' => $role,
                        'content' => sanitize_textarea_field($item['content'])
                    ];
                 }
            }
        }
        $sanitized_history = array_slice($sanitized_history, -10);


        // --- Dependencies Check ---
         if (!class_exists('DS_Conversation_Manager') || !class_exists('DS_Agent') || !class_exists('DS_Settings')) { 
             return new WP_Error('internal_error', 'Required classes missing.', ['status' => 500]); 
         }

        $conversation_manager = new DS_Conversation_Manager();
        $settings = new DS_Settings();

        // Check human takeover
        if ($conversation_manager->has_human_takeover($lead_id)) {
            return new WP_REST_Response([
                'success' => true,
                'reply' => __('یک اپراتور انسانی به زودی پاسخ خواهد داد.', 'ds-chat'),
                'human_takeover' => true
            ], 200);
        }

        $agent_id_to_use = $settings->get('default_agent_id', 1);
        $agent = new DS_Agent($agent_id_to_use);
        
        if (!$agent->is_active()) {
             return new WP_Error('agent_inactive', __('عامل هوش مصنوعی انتخاب شده فعال نیست.', 'ds-chat'), ['status' => 503]);
        }

        try {
             // Get AI Response
             $ai_response = $agent->get_response($message, $sanitized_history);

             // Save turn
             $conversation_manager->save_turn($lead_id, $message, $ai_response, $agent_id_to_use);

             return new WP_REST_Response([
                 'success' => true,
                 'reply' => $ai_response,
                 'human_takeover' => false
             ], 200);

        } catch (Exception $e) {
             error_log("REST Chat AI Error: " . $e->getMessage());
             return new WP_Error('ai_error', __('خطا در دریافت پاسخ از هوش مصنوعی.', 'ds-chat'), ['status' => 500]);
        }
    }

    /**
     * Handle get agent info.
     */
    public function handle_get_agent(WP_REST_Request $request) {
        $agent_id = intval($request['id']);
        if ($agent_id <= 0) {
            return new WP_Error('invalid_id', __('شناسه عامل نامعتبر است.', 'ds-chat'), ['status' => 400]);
        }

         if (!class_exists('DS_Agent_Manager')) { return new WP_Error('internal_error', 'Agent manager missing.', ['status' => 500]); }

        $agent_manager = new DS_Agent_Manager();
        $agent = $agent_manager->get_agent($agent_id);

        if ($agent) {
             $public_agent_data = [
                 'id' => $agent['id'],
                 'name' => $agent['name'],
             ];
            return new WP_REST_Response(['success' => true, 'agent' => $public_agent_data], 200);
        } else {
            return new WP_Error('not_found', __('عامل یافت نشد.', 'ds-chat'), ['status' => 404]);
        }
    }

    /**
     * Handle get conversation history.
     */
    public function handle_get_conversation(WP_REST_Request $request) {
        $lead_id = intval($request['lead_id']);
        if ($lead_id <= 0) {
            return new WP_Error('invalid_id', __('شناسه کاربر نامعتبر است.', 'ds-chat'), ['status' => 400]);
        }

         if (!class_exists('DS_Conversation_Manager')) { return new WP_Error('internal_error', 'Conversation manager missing.', ['status' => 500]); }

        $conversation_manager = new DS_Conversation_Manager();
        $conversation_details = $conversation_manager->get_conversation_details($lead_id);

        if ($conversation_details) {
            return new WP_REST_Response([
                'success' => true,
                'lead' => $conversation_details['lead'],
                'messages' => $conversation_details['messages'],
                'human_takeover' => $conversation_details['conversation']['human_takeover'] ?? false,
                'agent_id' => $conversation_details['conversation']['agent_id'] ?? null
            ], 200);
        } else {
             return new WP_Error('conversation_not_found', __('مکالمه‌ای یافت نشد.', 'ds-chat'), ['status' => 404]);
        }
    }

} // End Class