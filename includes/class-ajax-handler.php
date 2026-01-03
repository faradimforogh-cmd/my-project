<?php
/**
 * AJAX Handler Class
 * Manages various AJAX requests for both frontend and admin.
 * Updated: Added 'ds_update_file_folder' handler.
 *
 * @package DeepSeek_Chat
 * @since 4.3.9
 * @path includes/class-ajax-handler.php
 */

if (!defined('ABSPATH')) exit;

class DS_AJAX_Handler {

    /**
     * Frontend AJAX Handler instance
     * @var DS_Frontend_AJAX_Handler
     */
    private $frontend_handler;

    /**
     * Admin AJAX Handler instance
     * @var DS_Admin_AJAX_Handler
     */
    private $admin_handler;

    /**
     * Load delegated AJAX handlers
     */
    private function load_handlers(): void {
        // Load frontend handler
        require_once DS_CHAT_INCLUDES_PATH . 'ajax/class-frontend-ajax-handler.php';
        $this->frontend_handler = new DS_Frontend_AJAX_Handler();

        // Load admin handler
        require_once DS_CHAT_INCLUDES_PATH . 'ajax/class-admin-ajax-handler.php';
        $this->admin_handler = new DS_Admin_AJAX_Handler();
    }

    /**
     * Constructor - Initialize delegated handlers
     */
    public function __construct() {
        // Load delegated handlers
        $this->load_handlers();

        // Frontend AJAX (logged in + logged out)
        add_action('wp_ajax_ds_submit_lead_frontend', [$this, 'handle_submit_lead_frontend']);
        add_action('wp_ajax_nopriv_ds_submit_lead_frontend', [$this, 'handle_submit_lead_frontend']);

        add_action('wp_ajax_ds_chat_message_frontend', [$this, 'handle_chat_message_frontend']);
        add_action('wp_ajax_nopriv_ds_chat_message_frontend', [$this, 'handle_chat_message_frontend']);

        // Admin AJAX - API Connection Tests
        add_action('wp_ajax_ds_test_connection', [$this, 'handle_test_db_connection']);
        add_action('wp_ajax_ds_test_deepseek_api', [$this, 'handle_test_deepseek_api']);
        add_action('wp_ajax_ds_test_openai_api', [$this, 'handle_test_openai_api']);
        add_action('wp_ajax_ds_test_claude_api', [$this, 'handle_test_claude_api']);
        add_action('wp_ajax_ds_test_gemini_api', [$this, 'handle_test_gemini_api']);

        // Shared Inbox / Conversation related AJAX actions
        add_action('wp_ajax_ds_send_admin_message', [$this, 'handle_send_admin_message']);
        add_action('wp_ajax_ds_switch_to_ai', [$this, 'handle_switch_to_ai']);
        add_action('wp_ajax_ds_takeover_conversation', [$this, 'handle_takeover_conversation']);
        add_action('wp_ajax_ds_get_conversation_details', [$this, 'handle_get_conversation_details']);
        add_action('wp_ajax_ds_generate_summary', [$this, 'handle_generate_summary']);
        add_action('wp_ajax_ds_delete_conversation', [$this, 'handle_delete_conversation']);

        // Knowledge Base AJAX Actions
        add_action('wp_ajax_ds_upload_knowledge_file', [$this, 'handle_upload_knowledge_file']);
        add_action('wp_ajax_ds_delete_knowledge_file', [$this, 'handle_delete_knowledge_file']);
        add_action('wp_ajax_ds_get_file_content', [$this, 'handle_get_file_content']);
        add_action('wp_ajax_ds_save_file_content', [$this, 'handle_save_file_content']);
        // NEW: Update file folder/group
        add_action('wp_ajax_ds_update_file_folder', [$this, 'handle_update_file_folder']);

        // Agent Management AJAX Actions
        // Note: create, update, delete are handled by DS_Admin_AJAX_Handler
        // Only keeping get methods here for backward compatibility
        add_action('wp_ajax_ds_get_all_agents', [$this, 'handle_get_all_agents']);
        add_action('wp_ajax_ds_get_agent', [$this, 'handle_get_agent']);

        // Knowledge Group AJAX Actions
        add_action('wp_ajax_ds_create_knowledge_group', [$this, 'handle_create_knowledge_group']);
        add_action('wp_ajax_ds_update_knowledge_group', [$this, 'handle_update_knowledge_group']);
        add_action('wp_ajax_ds_delete_knowledge_group', [$this, 'handle_delete_knowledge_group']);
        add_action('wp_ajax_ds_get_all_groups', [$this, 'handle_get_all_groups']);
        add_action('wp_ajax_ds_assign_file_to_group', [$this, 'handle_assign_file_to_group']);
        add_action('wp_ajax_ds_remove_file_from_group', [$this, 'handle_remove_file_from_group']);
        add_action('wp_ajax_ds_get_group_files', [$this, 'handle_get_group_files']);

        // Web Crawler AJAX Actions
        add_action('wp_ajax_ds_crawl_url', [$this, 'handle_crawl_url']);
        add_action('wp_ajax_ds_crawl_woocommerce', [$this, 'handle_crawl_woocommerce']);
        add_action('wp_ajax_ds_get_woocommerce_categories', [$this, 'handle_get_woocommerce_categories']);
        add_action('wp_ajax_ds_get_web_sources', [$this, 'handle_get_web_sources']);
        add_action('wp_ajax_ds_delete_web_source', [$this, 'handle_delete_web_source']);
        add_action('wp_ajax_ds_sync_web_source', [$this, 'handle_sync_web_source']);
        add_action('wp_ajax_ds_get_web_source_content', [$this, 'handle_get_web_source_content']);
        add_action('wp_ajax_ds_update_web_source', [$this, 'handle_update_web_source']);
    }

    // --- Helper for API Testing ---
    
    private function test_api_provider($provider_class, $settings_key, $display_name) {
        if (!check_ajax_referer('ds_admin_nonce', 'nonce', false)) {
            wp_send_json_error(['message' => __('نشست شما منقضی شده است. لطفاً صفحه را رفرش کنید.', 'ds-chat')]);
            return;
        }
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'ds-chat')]);
            return;
        }
        if (!class_exists($provider_class)) {
            $file_path = DS_CHAT_INCLUDES_PATH . 'providers/class-' . strtolower(str_replace(['DS_', '_Provider', '_'], ['', '', '-'], $provider_class)) . '-provider.php';
            if (file_exists($file_path)) require_once $file_path;
            if (!class_exists($provider_class)) {
                wp_send_json_error(['message' => sprintf(__('کلاس ارائه‌دهنده %s یافت نشد.', 'ds-chat'), $provider_class)]);
                return;
            }
        }
        try {
            $settings = new DS_Settings();
            $api_key = $settings->get($settings_key);
            if (empty($api_key)) {
                wp_send_json_error(['message' => sprintf(__('کلید API برای %s در فایل wp-config.php تعریف نشده است.', 'ds-chat'), $display_name)]);
                return;
            }
            $provider = new $provider_class();
            if ($provider->validate_api_key()) {
                wp_send_json_success(['message' => sprintf(__('اتصال به %s با موفقیت برقرار شد. ✅', 'ds-chat'), $display_name)]);
            } else {
                wp_send_json_error(['message' => sprintf(__('اتصال به %s برقرار نشد. لطفاً اعتبار کلید API و دسترسی اینترنت سرور را بررسی کنید.', 'ds-chat'), $display_name)]);
            }
        } catch (Exception $e) {
            error_log("DS API Test Error ($display_name): " . $e->getMessage());
            wp_send_json_error(['message' => sprintf(__('خطا در تست اتصال %s: %s', 'ds-chat'), $display_name, $e->getMessage())]);
        }
    }

    // --- Admin API Test Handlers ---
    public function handle_test_db_connection() {
        if (!$this->verify_admin_request()) return;
        
        $db = new DS_Database(); 
        $error_msg = null; 
        $conn = $db->get_connection($error_msg);
        
        if ($conn) {
            $type = ($conn instanceof wpdb) ? __('دیتابیس وردپرس', 'ds-chat') : __('دیتابیس خارجی', 'ds-chat');
            wp_send_json_success(['message' => sprintf(__('اتصال به %s موفقیت‌آمیز بود.', 'ds-chat'), $type)]);
        } else {
            wp_send_json_error(['message' => __('خطا در اتصال به دیتابیس: ', 'ds-chat') . ($error_msg ?? 'نامشخص')]);
        }
    }
    public function handle_test_deepseek_api() { $this->test_api_provider('DS_DeepSeek_Provider', 'deepseek_api_key', __('DeepSeek', 'ds-chat')); }
    public function handle_test_openai_api() { $this->test_api_provider('DS_OpenAI_Provider', 'openai_api_key', __('OpenAI', 'ds-chat')); }
    public function handle_test_claude_api() { $this->test_api_provider('DS_Claude_Provider', 'anthropic_api_key', __('Claude', 'ds-chat')); }
    public function handle_test_gemini_api() { $this->test_api_provider('DS_Gemini_Provider', 'google_api_key', __('Gemini', 'ds-chat')); }

    // --- Conversation Delete Handler ---
    public function handle_delete_conversation() {
        if (!$this->verify_admin_request()) return;
        
        $lead_id = isset($_POST['lead_id']) ? intval($_POST['lead_id']) : 0;
        if ($lead_id <= 0) {
            wp_send_json_error(['message' => __('شناسه نامعتبر است', 'ds-chat')], 400);
            return;
        }
        
        if (class_exists('DS_Conversation_Manager')) {
            $mgr = new DS_Conversation_Manager();
            if ($mgr->delete_lead_data($lead_id)) {
                wp_send_json_success(['message' => __('اطلاعات کاربر و مکالمات با موفقیت حذف شد.', 'ds-chat')]);
            } else {
                wp_send_json_error(['message' => __('خطا در حذف اطلاعات.', 'ds-chat')], 500);
            }
        } else {
            $this->send_class_missing_error('DS_Conversation_Manager');
        }
    }

    // --- Frontend AJAX Handlers (Delegated) ---
    public function handle_submit_lead_frontend() {
        $this->frontend_handler->handle_submit_lead();
    }

    public function handle_chat_message_frontend() {
        $this->frontend_handler->handle_chat_message();
    }

    // --- Security Helper Methods ---
    /**
     * Verify admin request (nonce + permission)
     * 
     * @param string $nonce_name Nonce action name
     * @param string $nonce_field Nonce field name
     * @return bool True if valid
     */
    private function verify_admin_request($nonce_name = 'ds_admin_nonce', $nonce_field = 'nonce') {
        if (class_exists('DS_Security_Helper')) {
            return DS_Security_Helper::verify_admin_nonce($nonce_name, $nonce_field);
        }
        
        // Fallback if Security Helper is not available
        if (!check_ajax_referer($nonce_name, $nonce_field, false)) {
            wp_send_json_error([
                'message' => __('نشست شما منقضی شده است. لطفاً صفحه را رفرش کنید.', 'ds-chat'),
                'code' => 'invalid_nonce'
            ], 403);
            return false;
        }
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error([
                'message' => __('شما مجوز دسترسی به این عملیات را ندارید.', 'ds-chat'),
                'code' => 'unauthorized'
            ], 403);
            return false;
        }
        
        return true;
    }

    // --- Helper Functions for Component Handlers ---
    private function get_shared_inbox_instance() {
        if (class_exists('DS_Shared_Inbox') && class_exists('DS_Database') && class_exists('DS_Conversation_Manager')) {
            return new DS_Shared_Inbox(new DS_Database(), new DS_Conversation_Manager());
        }
        return null;
    }
    private function send_class_missing_error($class_name) {
        wp_send_json_error(['message' => sprintf(__('خطا: کلاس %s یافت نشد.', 'ds-chat'), $class_name)], 500);
    }

    // --- Forwarding Handlers ---
    public function handle_send_admin_message() { $i = $this->get_shared_inbox_instance(); if($i) $i->ajax_send_admin_message(); else $this->send_class_missing_error('DS_Shared_Inbox'); }
    public function handle_switch_to_ai() { $i = $this->get_shared_inbox_instance(); if($i) $i->ajax_switch_to_ai(); else $this->send_class_missing_error('DS_Shared_Inbox'); }
    public function handle_takeover_conversation() { $i = $this->get_shared_inbox_instance(); if($i) $i->ajax_takeover_conversation(); else $this->send_class_missing_error('DS_Shared_Inbox'); }
    public function handle_generate_summary() { $i = $this->get_shared_inbox_instance(); if($i) $i->ajax_generate_summary(); else $this->send_class_missing_error('DS_Shared_Inbox'); }
    public function handle_get_conversation_details() { if(class_exists('DS_Conversation_Manager')) (new DS_Conversation_Manager())->ajax_get_conversation_details(); else $this->send_class_missing_error('DS_Conversation_Manager'); }

    // --- Knowledge Manager Handlers ---
    public function handle_upload_knowledge_file() { if(class_exists('DS_Knowledge_Manager')) (new DS_Knowledge_Manager())->ajax_upload_file(); else $this->send_class_missing_error('DS_Knowledge_Manager'); }
    public function handle_delete_knowledge_file() { if(class_exists('DS_Knowledge_Manager')) (new DS_Knowledge_Manager())->ajax_delete_file(); else $this->send_class_missing_error('DS_Knowledge_Manager'); }
    public function handle_get_file_content() { if(class_exists('DS_Knowledge_Manager')) (new DS_Knowledge_Manager())->ajax_get_file_content(); else $this->send_class_missing_error('DS_Knowledge_Manager'); }
    public function handle_save_file_content() { if(class_exists('DS_Knowledge_Manager')) (new DS_Knowledge_Manager())->ajax_save_file_content(); else $this->send_class_missing_error('DS_Knowledge_Manager'); }
    public function handle_update_file_folder() { if(class_exists('DS_Knowledge_Manager')) (new DS_Knowledge_Manager())->ajax_update_file_folder(); else $this->send_class_missing_error('DS_Knowledge_Manager'); }

    // --- Others ---
    // Note: create, update, delete agent handlers moved to DS_Admin_AJAX_Handler
    // Keeping get methods for backward compatibility
    public function handle_get_all_agents() { if(class_exists('DS_Agent_Manager')) (new DS_Agent_Manager())->ajax_get_all_agents(); else $this->send_class_missing_error('DS_Agent_Manager'); }
    public function handle_get_agent() { if(class_exists('DS_Agent_Manager')) (new DS_Agent_Manager())->ajax_get_agent(); else $this->send_class_missing_error('DS_Agent_Manager'); }
    public function handle_create_knowledge_group() { if(class_exists('DS_Knowledge_Group')) (new DS_Knowledge_Group())->ajax_create_group(); else $this->send_class_missing_error('DS_Knowledge_Group'); }
    public function handle_update_knowledge_group() { if(class_exists('DS_Knowledge_Group')) (new DS_Knowledge_Group())->ajax_update_group(); else $this->send_class_missing_error('DS_Knowledge_Group'); }
    public function handle_delete_knowledge_group() { if(class_exists('DS_Knowledge_Group')) (new DS_Knowledge_Group())->ajax_delete_group(); else $this->send_class_missing_error('DS_Knowledge_Group'); }
    public function handle_get_all_groups() { if(class_exists('DS_Knowledge_Group')) (new DS_Knowledge_Group())->ajax_get_all_groups(); else $this->send_class_missing_error('DS_Knowledge_Group'); }
    public function handle_assign_file_to_group() { if(class_exists('DS_Knowledge_Group')) (new DS_Knowledge_Group())->ajax_assign_file_to_group(); else $this->send_class_missing_error('DS_Knowledge_Group'); }
    public function handle_remove_file_from_group() { if(class_exists('DS_Knowledge_Group')) (new DS_Knowledge_Group())->ajax_remove_file_from_group(); else $this->send_class_missing_error('DS_Knowledge_Group'); }
    public function handle_get_group_files() { if(class_exists('DS_Knowledge_Group')) (new DS_Knowledge_Group())->ajax_get_group_files(); else $this->send_class_missing_error('DS_Knowledge_Group'); }
    public function handle_crawl_url() { if(class_exists('DS_Web_Crawler')) (new DS_Web_Crawler())->ajax_crawl_url(); else $this->send_class_missing_error('DS_Web_Crawler'); }
    public function handle_crawl_woocommerce() { if(class_exists('DS_Web_Crawler')) (new DS_Web_Crawler())->ajax_crawl_woocommerce(); else $this->send_class_missing_error('DS_Web_Crawler'); }
    public function handle_get_woocommerce_categories() { if(class_exists('DS_Web_Crawler')) (new DS_Web_Crawler())->ajax_get_woocommerce_categories(); else $this->send_class_missing_error('DS_Web_Crawler'); }
    public function handle_get_web_sources() { if(class_exists('DS_Web_Crawler')) (new DS_Web_Crawler())->ajax_get_web_sources(); else $this->send_class_missing_error('DS_Web_Crawler'); }
    public function handle_delete_web_source() { if(class_exists('DS_Web_Crawler')) (new DS_Web_Crawler())->ajax_delete_web_source(); else $this->send_class_missing_error('DS_Web_Crawler'); }
    public function handle_sync_web_source() { if(class_exists('DS_Web_Crawler')) (new DS_Web_Crawler())->ajax_sync_web_source(); else $this->send_class_missing_error('DS_Web_Crawler'); }
    public function handle_get_web_source_content() { if(class_exists('DS_Web_Crawler')) (new DS_Web_Crawler())->ajax_get_source_content(); else $this->send_class_missing_error('DS_Web_Crawler'); }
    public function handle_update_web_source() { if(class_exists('DS_Web_Crawler')) (new DS_Web_Crawler())->ajax_update_web_source(); else $this->send_class_missing_error('DS_Web_Crawler'); }

} // End Class