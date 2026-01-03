<?php
/**
 * Admin AJAX Handler Class
 * Handles AJAX requests from WordPress admin panel
 *
 * @package DeepSeek_Chat
 * @since 4.5.0
 * @path includes/ajax/class-admin-ajax-handler.php
 */

if (!defined('ABSPATH')) exit;

class DS_Admin_AJAX_Handler {

    /**
     * Constructor - Register AJAX actions
     */
    public function __construct() {
        // Admin-only AJAX
        add_action('wp_ajax_ds_test_api_key', [$this, 'handle_test_api_key']);
        add_action('wp_ajax_ds_save_settings', [$this, 'handle_save_settings']);
        add_action('wp_ajax_ds_upload_knowledge_file', [$this, 'handle_upload_knowledge_file']);
        add_action('wp_ajax_ds_delete_knowledge_file', [$this, 'handle_delete_knowledge_file']);
        add_action('wp_ajax_ds_update_file_folder', [$this, 'handle_update_file_folder']);
        add_action('wp_ajax_ds_create_agent', [$this, 'handle_create_agent']);
        add_action('wp_ajax_ds_update_agent', [$this, 'handle_update_agent']);
        add_action('wp_ajax_ds_delete_agent', [$this, 'handle_delete_agent']);
        add_action('wp_ajax_ds_create_knowledge_group', [$this, 'handle_create_knowledge_group']);
        add_action('wp_ajax_ds_update_knowledge_group', [$this, 'handle_update_knowledge_group']);
        add_action('wp_ajax_ds_delete_knowledge_group', [$this, 'handle_delete_knowledge_group']);
        add_action('wp_ajax_ds_crawl_url', [$this, 'handle_crawl_url']);
        add_action('wp_ajax_ds_delete_crawled_url', [$this, 'handle_delete_crawled_url']);
        
        // Shared Inbox Advanced Features
        add_action('wp_ajax_ds_save_lead_notes', [$this, 'handle_save_lead_notes']);
        add_action('wp_ajax_ds_update_lead_status', [$this, 'handle_update_lead_status']);
        add_action('wp_ajax_ds_assign_lead', [$this, 'handle_assign_lead']);
        add_action('wp_ajax_ds_toggle_lead_priority', [$this, 'handle_toggle_lead_priority']);
        add_action('wp_ajax_ds_export_conversation', [$this, 'handle_export_conversation']);
        add_action('wp_ajax_ds_mark_conversation_read', [$this, 'handle_mark_conversation_read']);
        add_action('wp_ajax_ds_check_new_messages', [$this, 'handle_check_new_messages']);
        add_action('wp_ajax_ds_get_active_conversations', [$this, 'handle_get_active_conversations']);
    }

    /**
     * Check admin permission (nonce + capability)
     * 
     * @param string $capability Required capability (default: manage_options)
     * @return bool True if authorized
     */
    private function check_admin_permission(string $capability = 'manage_options'): bool {
        // Verify nonce
        if (!check_ajax_referer('ds_admin_nonce', 'nonce', false)) {
            wp_send_json_error([
                'message' => __('نشست شما منقضی شده است. لطفاً صفحه را رفرش کنید.', 'ds-chat'),
                'code' => 'invalid_nonce'
            ], 403);
            return false;
        }
        
        // Check capability
        if (!current_user_can($capability)) {
            wp_send_json_error([
                'message' => __('شما دسترسی لازم برای این عملیات را ندارید.', 'ds-chat'),
                'code' => 'insufficient_permissions'
            ], 403);
            return false;
        }
        
        return true;
    }

    /**
     * Test API key validity
     * 
     * @return void Sends JSON response
     */
    public function handle_test_api_key(): void {
        if (!$this->check_admin_permission()) return;
        
        $provider = isset($_POST['provider']) ? sanitize_text_field(wp_unslash($_POST['provider'])) : '';
        $api_key = isset($_POST['api_key']) ? sanitize_text_field(wp_unslash($_POST['api_key'])) : '';
        
        if (empty($provider) || empty($api_key)) {
            wp_send_json_error(['message' => __('اطلاعات ناقص است.', 'ds-chat')], 400);
            return;
        }
        
        if (!class_exists('DS_API_Manager')) {
            wp_send_json_error(['message' => __('خطای سیستمی.', 'ds-chat')], 500);
            return;
        }
        
        try {
            $api_manager = new DS_API_Manager();
            $is_valid = $api_manager->test_api_key($provider, $api_key);
            
            if ($is_valid) {
                wp_send_json_success(['message' => __('API Key معتبر است.', 'ds-chat')]);
            } else {
                wp_send_json_error(['message' => __('API Key نامعتبر است.', 'ds-chat')], 401);
            }
        } catch (Exception $e) {
            error_log('DS Admin AJAX Error (test_api_key): ' . $e->getMessage());
            wp_send_json_error(['message' => __('خطا در تست API Key.', 'ds-chat')], 500);
        }
    }

    /**
     * Save plugin settings
     * 
     * @return void Sends JSON response
     */
    public function handle_save_settings(): void {
        if (!$this->check_admin_permission()) return;
        
        $settings_raw = isset($_POST['settings']) ? wp_unslash($_POST['settings']) : null;
        
        if (!is_array($settings_raw)) {
            wp_send_json_error(['message' => __('داده‌های نامعتبر.', 'ds-chat')], 400);
            return;
        }
        
        if (!class_exists('DS_Settings')) {
            wp_send_json_error(['message' => __('خطای سیستمی.', 'ds-chat')], 500);
            return;
        }
        
        try {
            $settings = new DS_Settings();
            $sanitized_settings = DS_Security_Helper::sanitize_array($settings_raw);
            
            $saved = $settings->save_all($sanitized_settings);
            
            if ($saved) {
                DS_Security_Helper::log_security_event('settings_updated', [
                    'user_id' => get_current_user_id()
                ]);
                
                wp_send_json_success(['message' => __('تنظیمات با موفقیت ذخیره شد.', 'ds-chat')]);
            } else {
                throw new Exception('Failed to save settings');
            }
        } catch (Exception $e) {
            error_log('DS Admin AJAX Error (save_settings): ' . $e->getMessage());
            wp_send_json_error(['message' => __('خطا در ذخیره تنظیمات.', 'ds-chat')], 500);
        }
    }

    /**
     * Upload knowledge file
     * 
     * @return void Sends JSON response
     */
    public function handle_upload_knowledge_file(): void {
        if (!$this->check_admin_permission()) return;
        
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            wp_send_json_error(['message' => __('فایل آپلود نشد.', 'ds-chat')], 400);
            return;
        }
        
        if (!class_exists('DS_Knowledge_Manager')) {
            wp_send_json_error(['message' => __('خطای سیستمی.', 'ds-chat')], 500);
            return;
        }
        
        try {
            $knowledge_manager = new DS_Knowledge_Manager();
            $folder = isset($_POST['folder']) ? sanitize_text_field(wp_unslash($_POST['folder'])) : '';
            $group_id = isset($_POST['group_id']) ? intval($_POST['group_id']) : 0;
            
            $result = $knowledge_manager->upload_file($_FILES['file'], $folder, $group_id);
            
            if ($result['success']) {
                if (class_exists('DS_Security_Helper') && method_exists('DS_Security_Helper', 'log_security_event')) {
                    DS_Security_Helper::log_security_event('knowledge_file_uploaded', [
                        'file_id' => $result['file_id'],
                        'user_id' => get_current_user_id()
                    ]);
                }
                
                wp_send_json_success([
                    'message' => $result['message'] ?? __('فایل با موفقیت آپلود شد.', 'ds-chat'),
                    'file_id' => $result['file_id'],
                    'file' => $result['file'] ?? null
                ], 201);
            } else {
                wp_send_json_error([
                    'message' => $result['message'] ?? __('خطا در آپلود فایل.', 'ds-chat')
                ], 400);
            }
        } catch (Exception $e) {
            $error_message = $e->getMessage();
            if (class_exists('DS_Error_Handler')) {
                DS_Error_Handler::error('Upload knowledge file failed: ' . $error_message, [
                    'component' => 'admin_ajax'
                ]);
            } else {
                error_log('DS Admin AJAX Error (upload_knowledge_file): ' . $error_message);
            }
            wp_send_json_error(['message' => __('خطا در آپلود فایل.', 'ds-chat')], 500);
        } catch (Error $e) {
            // Catch fatal errors (PHP 7+)
            $error_message = $e->getMessage();
            if (class_exists('DS_Error_Handler')) {
                DS_Error_Handler::critical('Fatal error in upload_knowledge_file: ' . $error_message, [
                    'component' => 'admin_ajax',
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ]);
            } else {
                error_log('DS Admin AJAX Fatal Error (upload_knowledge_file): ' . $error_message);
            }
            wp_send_json_error(['message' => __('خطای سیستمی در آپلود فایل.', 'ds-chat')], 500);
        }
    }

    /**
     * Delete knowledge file
     * 
     * @return void Sends JSON response
     */
    public function handle_delete_knowledge_file(): void {
        if (!$this->check_admin_permission()) return;
        
        $file_id = isset($_POST['file_id']) ? DS_Security_Helper::validate_id($_POST['file_id']) : false;
        
        if (!$file_id) {
            wp_send_json_error(['message' => __('شناسه فایل نامعتبر است.', 'ds-chat')], 400);
            return;
        }
        
        if (!class_exists('DS_Knowledge_Manager')) {
            wp_send_json_error(['message' => __('خطای سیستمی.', 'ds-chat')], 500);
            return;
        }
        
        try {
            $knowledge_manager = new DS_Knowledge_Manager();
            $deleted = $knowledge_manager->delete_file($file_id);
            
            if ($deleted) {
                DS_Security_Helper::log_security_event('knowledge_file_deleted', [
                    'file_id' => $file_id,
                    'user_id' => get_current_user_id()
                ]);
                
                wp_send_json_success(['message' => __('فایل حذف شد.', 'ds-chat')]);
            } else {
                throw new Exception('Failed to delete file');
            }
        } catch (Exception $e) {
            error_log('DS Admin AJAX Error (delete_knowledge_file): ' . $e->getMessage());
            wp_send_json_error(['message' => __('خطا در حذف فایل.', 'ds-chat')], 500);
        }
    }

    /**
     * Update file folder
     * 
     * @return void Sends JSON response
     */
    public function handle_update_file_folder(): void {
        if (!$this->check_admin_permission()) return;
        
        $file_id = isset($_POST['file_id']) ? DS_Security_Helper::validate_id($_POST['file_id']) : false;
        $folder = isset($_POST['folder']) ? sanitize_text_field(wp_unslash($_POST['folder'])) : '';
        
        if (!$file_id) {
            wp_send_json_error(['message' => __('شناسه فایل نامعتبر است.', 'ds-chat')], 400);
            return;
        }
        
        if (!class_exists('DS_Knowledge_Manager')) {
            wp_send_json_error(['message' => __('خطای سیستمی.', 'ds-chat')], 500);
            return;
        }
        
        try {
            $knowledge_manager = new DS_Knowledge_Manager();
            $updated = $knowledge_manager->update_file_folder($file_id, $folder);
            
            if ($updated) {
                wp_send_json_success(['message' => __('پوشه فایل به‌روزرسانی شد.', 'ds-chat')]);
            } else {
                throw new Exception('Failed to update file folder');
            }
        } catch (Exception $e) {
            error_log('DS Admin AJAX Error (update_file_folder): ' . $e->getMessage());
            wp_send_json_error(['message' => __('خطا در به‌روزرسانی پوشه.', 'ds-chat')], 500);
        }
    }

    /**
     * Create new agent
     * 
     * @return void Sends JSON response
     */
    public function handle_create_agent(): void {
        if (!$this->check_admin_permission()) return;
        
        // Support both formats: direct form data or agent_data array
        if (isset($_POST['agent_data']) && is_array($_POST['agent_data'])) {
            $agent_data_raw = wp_unslash($_POST['agent_data']);
        } else {
            // Extract agent data from direct POST fields
            $agent_data_raw = [
                'name' => isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '',
                'description' => isset($_POST['description']) ? sanitize_textarea_field(wp_unslash($_POST['description'])) : '',
                'model_provider' => isset($_POST['model_provider']) ? sanitize_text_field(wp_unslash($_POST['model_provider'])) : 'deepseek',
                'model_name' => isset($_POST['model_name']) ? sanitize_text_field(wp_unslash($_POST['model_name'])) : 'deepseek-chat',
                'system_prompt' => isset($_POST['system_prompt']) ? sanitize_textarea_field(wp_unslash($_POST['system_prompt'])) : '',
                'status' => isset($_POST['status']) ? sanitize_text_field(wp_unslash($_POST['status'])) : 'active',
                'knowledge_group_ids' => isset($_POST['knowledge_group_ids']) && is_array($_POST['knowledge_group_ids']) 
                    ? array_map('intval', $_POST['knowledge_group_ids']) 
                    : [],
                'conversation_starters' => isset($_POST['starters']) && is_array($_POST['starters'])
                    ? array_filter(array_map('sanitize_text_field', array_map('wp_unslash', $_POST['starters'])))
                    : [],
            ];
        }
        
        // Validate required fields
        if (empty($agent_data_raw['name'])) {
            wp_send_json_error(['message' => __('نام عامل الزامی است.', 'ds-chat')], 400);
            return;
        }
        
        if (!class_exists('DS_Agent_Manager')) {
            wp_send_json_error(['message' => __('خطای سیستمی.', 'ds-chat')], 500);
            return;
        }
        
        try {
            $agent_manager = new DS_Agent_Manager();
            $agent_data = DS_Security_Helper::sanitize_array($agent_data_raw);
            
            $agent_id = $agent_manager->create_agent($agent_data);
            
            if ($agent_id) {
                if (method_exists('DS_Security_Helper', 'log_security_event')) {
                    DS_Security_Helper::log_security_event('agent_created', [
                        'agent_id' => $agent_id,
                        'user_id' => get_current_user_id()
                    ]);
                }
                
                wp_send_json_success([
                    'message' => __('عامل با موفقیت ایجاد شد.', 'ds-chat'),
                    'agent_id' => $agent_id
                ], 201);
            } else {
                throw new Exception('Failed to create agent');
            }
        } catch (Exception $e) {
            error_log('DS Admin AJAX Error (create_agent): ' . $e->getMessage());
            wp_send_json_error(['message' => __('خطا در ایجاد عامل: ', 'ds-chat') . $e->getMessage()], 500);
        }
    }

    /**
     * Update existing agent
     * 
     * @return void Sends JSON response
     */
    public function handle_update_agent(): void {
        if (!$this->check_admin_permission()) return;
        
        // Support both formats: direct form data or agent_data array
        if (isset($_POST['agent_data']) && is_array($_POST['agent_data'])) {
            // Format 1: agent_data array (from programmatic calls)
            $agent_id = isset($_POST['agent_id']) ? DS_Security_Helper::validate_id($_POST['agent_id']) : false;
            $agent_data_raw = wp_unslash($_POST['agent_data']);
        } else {
            // Format 2: Direct form data (from agents.php form)
            $agent_id = isset($_POST['agent_id']) ? DS_Security_Helper::validate_id($_POST['agent_id']) : false;
            if (!$agent_id) {
                wp_send_json_error(['message' => __('شناسه عامل نامعتبر است.', 'ds-chat')], 400);
                return;
            }
            
            // Build agent_data from form fields
            $starters = isset($_POST['starters']) ? (array)$_POST['starters'] : [];
            if (!is_array($starters)) $starters = [];
            $starters = array_map('sanitize_text_field', $starters);
            $starters = array_filter($starters, function($value) { return !empty(trim($value)); });
            $starters = array_values($starters);
            
            $agent_data_raw = [
                'name' => isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '',
                'description' => isset($_POST['description']) ? sanitize_textarea_field(wp_unslash($_POST['description'])) : '',
                'model_provider' => isset($_POST['model_provider']) ? sanitize_text_field(wp_unslash($_POST['model_provider'])) : 'deepseek',
                'model_name' => isset($_POST['model_name']) ? sanitize_text_field(wp_unslash($_POST['model_name'])) : 'deepseek-chat',
                'temperature' => isset($_POST['temperature']) ? floatval($_POST['temperature']) : 0.7,
                'max_tokens' => isset($_POST['max_tokens']) ? intval($_POST['max_tokens']) : 1500,
                'system_prompt' => isset($_POST['system_prompt']) ? sanitize_textarea_field(wp_unslash($_POST['system_prompt'])) : '',
                'knowledge_group_ids' => isset($_POST['knowledge_group_ids']) ? array_map('intval', (array)$_POST['knowledge_group_ids']) : [],
                'conversation_starters' => $starters,
                'status' => isset($_POST['status']) ? sanitize_text_field(wp_unslash($_POST['status'])) : 'active'
            ];
        }
        
        if (!$agent_id || !is_array($agent_data_raw)) {
            wp_send_json_error(['message' => __('داده‌های نامعتبر.', 'ds-chat')], 400);
            return;
        }
        
        if (!class_exists('DS_Agent_Manager')) {
            wp_send_json_error(['message' => __('خطای سیستمی.', 'ds-chat')], 500);
            return;
        }
        
        try {
            $agent_manager = new DS_Agent_Manager();
            
            // Sanitize array but preserve numeric and boolean values
            $agent_data = [];
            foreach ($agent_data_raw as $key => $value) {
                if (is_array($value)) {
                    $agent_data[$key] = DS_Security_Helper::sanitize_array($value);
                } elseif (is_numeric($value)) {
                    // Preserve numeric values (temperature, max_tokens, etc.)
                    $agent_data[$key] = $value;
                } elseif (is_bool($value)) {
                    // Preserve boolean values
                    $agent_data[$key] = $value;
                } elseif (in_array($key, ['name', 'description', 'model_provider', 'model_name', 'system_prompt', 'status'])) {
                    // Sanitize text fields
                    $agent_data[$key] = is_string($value) ? sanitize_text_field($value) : $value;
                } elseif ($key === 'temperature') {
                    $agent_data[$key] = floatval($value);
                } elseif ($key === 'max_tokens') {
                    $agent_data[$key] = intval($value);
                } elseif ($key === 'knowledge_group_ids') {
                    $agent_data[$key] = is_array($value) ? array_map('intval', $value) : [];
                } elseif ($key === 'conversation_starters') {
                    $agent_data[$key] = is_array($value) ? array_map('sanitize_text_field', $value) : [];
                } else {
                    $agent_data[$key] = is_string($value) ? sanitize_text_field($value) : $value;
                }
            }
            
            $updated = $agent_manager->update_agent($agent_id, $agent_data);
            
            if ($updated) {
                if (class_exists('DS_Security_Helper') && method_exists('DS_Security_Helper', 'log_security_event')) {
                    DS_Security_Helper::log_security_event('agent_updated', [
                        'agent_id' => $agent_id,
                        'user_id' => get_current_user_id()
                    ]);
                }
                
                wp_send_json_success(['message' => __('عامل به‌روزرسانی شد.', 'ds-chat')]);
            } else {
                throw new Exception('Failed to update agent');
            }
        } catch (Exception $e) {
            $error_message = $e->getMessage();
            $error_trace = $e->getTraceAsString();
            
            if (class_exists('DS_Error_Handler')) {
                DS_Error_Handler::error('Update agent failed: ' . $error_message, [
                    'agent_id' => $agent_id,
                    'component' => 'admin_ajax',
                    'trace' => $error_trace
                ]);
            } else {
                error_log('DS Admin AJAX Error (update_agent): ' . $error_message);
                error_log('Trace: ' . $error_trace);
            }
            
            // Send detailed error in debug mode, generic message otherwise
            $response_message = defined('WP_DEBUG') && WP_DEBUG 
                ? sprintf(__('خطا در به‌روزرسانی عامل: %s', 'ds-chat'), $error_message)
                : __('خطا در به‌روزرسانی عامل.', 'ds-chat');
            
            wp_send_json_error(['message' => $response_message], 500);
        } catch (Error $e) {
            // Catch fatal errors (PHP 7+)
            $error_message = $e->getMessage();
            $error_file = $e->getFile();
            $error_line = $e->getLine();
            
            if (class_exists('DS_Error_Handler')) {
                DS_Error_Handler::critical('Fatal error in update_agent: ' . $error_message, [
                    'agent_id' => $agent_id,
                    'component' => 'admin_ajax',
                    'file' => $error_file,
                    'line' => $error_line
                ]);
            } else {
                error_log(sprintf('DS Admin AJAX Fatal Error (update_agent): %s in %s on line %d', $error_message, $error_file, $error_line));
            }
            
            wp_send_json_error(['message' => __('خطای سیستمی در به‌روزرسانی عامل.', 'ds-chat')], 500);
        }
    }

    /**
     * Delete agent
     * 
     * @return void Sends JSON response
     */
    public function handle_delete_agent(): void {
        if (!$this->check_admin_permission()) return;
        
        $agent_id = isset($_POST['agent_id']) ? DS_Security_Helper::validate_id($_POST['agent_id']) : false;
        
        if (!$agent_id) {
            wp_send_json_error(['message' => __('شناسه عامل نامعتبر است.', 'ds-chat')], 400);
            return;
        }
        
        if (!class_exists('DS_Agent_Manager')) {
            wp_send_json_error(['message' => __('خطای سیستمی.', 'ds-chat')], 500);
            return;
        }
        
        try {
            $agent_manager = new DS_Agent_Manager();
            $deleted = $agent_manager->delete_agent($agent_id);
            
            if ($deleted) {
                DS_Security_Helper::log_security_event('agent_deleted', [
                    'agent_id' => $agent_id,
                    'user_id' => get_current_user_id()
                ]);
                
                wp_send_json_success(['message' => __('عامل حذف شد.', 'ds-chat')]);
            } else {
                throw new Exception('Failed to delete agent');
            }
        } catch (Exception $e) {
            error_log('DS Admin AJAX Error (delete_agent): ' . $e->getMessage());
            wp_send_json_error(['message' => __('خطا در حذف عامل.', 'ds-chat')], 500);
        }
    }

    /**
     * Create knowledge group
     * 
     * @return void Sends JSON response
     */
    public function handle_create_knowledge_group(): void {
        if (!$this->check_admin_permission()) return;
        
        $group_data_raw = isset($_POST['group_data']) ? wp_unslash($_POST['group_data']) : null;
        
        if (!is_array($group_data_raw)) {
            wp_send_json_error(['message' => __('داده‌های نامعتبر.', 'ds-chat')], 400);
            return;
        }
        
        if (!class_exists('DS_Knowledge_Group')) {
            wp_send_json_error(['message' => __('خطای سیستمی.', 'ds-chat')], 500);
            return;
        }
        
        try {
            $knowledge_group = new DS_Knowledge_Group();
            $group_data = DS_Security_Helper::sanitize_array($group_data_raw);
            
            $group_id = $knowledge_group->create_group($group_data);
            
            if ($group_id) {
                wp_send_json_success([
                    'message' => __('گروه دانش ایجاد شد.', 'ds-chat'),
                    'group_id' => $group_id
                ], 201);
            } else {
                throw new Exception('Failed to create knowledge group');
            }
        } catch (Exception $e) {
            error_log('DS Admin AJAX Error (create_knowledge_group): ' . $e->getMessage());
            wp_send_json_error(['message' => __('خطا در ایجاد گروه دانش.', 'ds-chat')], 500);
        }
    }

    /**
     * Update knowledge group
     * 
     * @return void Sends JSON response
     */
    public function handle_update_knowledge_group(): void {
        if (!$this->check_admin_permission()) return;
        
        $group_id = isset($_POST['group_id']) ? DS_Security_Helper::validate_id($_POST['group_id']) : false;
        $group_data_raw = isset($_POST['group_data']) ? wp_unslash($_POST['group_data']) : null;
        
        if (!$group_id || !is_array($group_data_raw)) {
            wp_send_json_error(['message' => __('داده‌های نامعتبر.', 'ds-chat')], 400);
            return;
        }
        
        if (!class_exists('DS_Knowledge_Group')) {
            wp_send_json_error(['message' => __('خطای سیستمی.', 'ds-chat')], 500);
            return;
        }
        
        try {
            $knowledge_group = new DS_Knowledge_Group();
            $group_data = DS_Security_Helper::sanitize_array($group_data_raw);
            
            $updated = $knowledge_group->update_group($group_id, $group_data);
            
            if ($updated) {
                wp_send_json_success(['message' => __('گروه دانش به‌روزرسانی شد.', 'ds-chat')]);
            } else {
                throw new Exception('Failed to update knowledge group');
            }
        } catch (Exception $e) {
            error_log('DS Admin AJAX Error (update_knowledge_group): ' . $e->getMessage());
            wp_send_json_error(['message' => __('خطا در به‌روزرسانی گروه دانش.', 'ds-chat')], 500);
        }
    }

    /**
     * Delete knowledge group
     * 
     * @return void Sends JSON response
     */
    public function handle_delete_knowledge_group(): void {
        if (!$this->check_admin_permission()) return;
        
        $group_id = isset($_POST['group_id']) ? DS_Security_Helper::validate_id($_POST['group_id']) : false;
        
        if (!$group_id) {
            wp_send_json_error(['message' => __('شناسه گروه نامعتبر است.', 'ds-chat')], 400);
            return;
        }
        
        if (!class_exists('DS_Knowledge_Group')) {
            wp_send_json_error(['message' => __('خطای سیستمی.', 'ds-chat')], 500);
            return;
        }
        
        try {
            $knowledge_group = new DS_Knowledge_Group();
            $deleted = $knowledge_group->delete_group($group_id);
            
            if ($deleted) {
                wp_send_json_success(['message' => __('گروه دانش حذف شد.', 'ds-chat')]);
            } else {
                throw new Exception('Failed to delete knowledge group');
            }
        } catch (Exception $e) {
            error_log('DS Admin AJAX Error (delete_knowledge_group): ' . $e->getMessage());
            wp_send_json_error(['message' => __('خطا در حذف گروه دانش.', 'ds-chat')], 500);
        }
    }

    /**
     * Crawl URL
     * 
     * @return void Sends JSON response
     */
    public function handle_crawl_url(): void {
        if (!$this->check_admin_permission()) return;
        
        $url = isset($_POST['url']) ? esc_url_raw(wp_unslash($_POST['url'])) : '';
        
        if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
            wp_send_json_error(['message' => __('آدرس URL نامعتبر است.', 'ds-chat')], 400);
            return;
        }
        
        if (!class_exists('DS_Web_Crawler')) {
            wp_send_json_error(['message' => __('خطای سیستمی.', 'ds-chat')], 500);
            return;
        }
        
        try {
            $crawler = new DS_Web_Crawler();
            $result = $crawler->crawl_url($url);
            
            if ($result['success']) {
                DS_Security_Helper::log_security_event('url_crawled', [
                    'url' => $url,
                    'user_id' => get_current_user_id()
                ]);
                
                wp_send_json_success([
                    'message' => __('URL با موفقیت خوانده شد.', 'ds-chat'),
                    'content_length' => strlen($result['content'])
                ]);
            } else {
                wp_send_json_error([
                    'message' => $result['message'] ?? __('خطا در خواندن URL.', 'ds-chat')
                ], 400);
            }
        } catch (Exception $e) {
            error_log('DS Admin AJAX Error (crawl_url): ' . $e->getMessage());
            wp_send_json_error(['message' => __('خطا در خواندن URL.', 'ds-chat')], 500);
        }
    }

    /**
     * Delete crawled URL
     * 
     * @return void Sends JSON response
     */
    public function handle_delete_crawled_url(): void {
        if (!$this->check_admin_permission()) return;
        
        $url_id = isset($_POST['url_id']) ? DS_Security_Helper::validate_id($_POST['url_id']) : false;
        
        if (!$url_id) {
            wp_send_json_error(['message' => __('شناسه URL نامعتبر است.', 'ds-chat')], 400);
            return;
        }
        
        if (!class_exists('DS_Web_Crawler')) {
            wp_send_json_error(['message' => __('خطای سیستمی.', 'ds-chat')], 500);
            return;
        }
        
        try {
            $crawler = new DS_Web_Crawler();
            $deleted = $crawler->delete_url($url_id);
            
            if ($deleted) {
                wp_send_json_success(['message' => __('URL حذف شد.', 'ds-chat')]);
            } else {
                throw new Exception('Failed to delete URL');
            }
        } catch (Exception $e) {
            error_log('DS Admin AJAX Error (delete_crawled_url): ' . $e->getMessage());
            wp_send_json_error(['message' => __('خطا در حذف URL.', 'ds-chat')], 500);
        }
    }
    
    /**
     * Save lead notes
     */
    public function handle_save_lead_notes(): void {
        if (!$this->check_admin_permission()) return;
        
        $lead_id = isset($_POST['lead_id']) ? DS_Security_Helper::validate_id($_POST['lead_id']) : false;
        $notes = isset($_POST['notes']) ? sanitize_textarea_field(wp_unslash($_POST['notes'])) : '';
        
        if (!$lead_id) {
            wp_send_json_error(['message' => __('شناسه نامعتبر است.', 'ds-chat')], 400);
            return;
        }
        
        try {
            $db = new DS_Database();
            $conn = $db->get_connection();
            $leads_table = $db->table('leads');
            
            // Check if notes column exists, if not add it
            $this->ensure_column_exists($leads_table, 'notes', 'TEXT DEFAULT NULL');
            
            if ($conn instanceof wpdb) {
                $updated = $conn->update(
                    $leads_table,
                    ['notes' => $notes],
                    ['id' => $lead_id],
                    ['%s'],
                    ['%d']
                );
            } elseif ($conn instanceof mysqli) {
                $stmt = $conn->prepare("UPDATE {$leads_table} SET notes = ? WHERE id = ?");
                $stmt->bind_param("si", $notes, $lead_id);
                $updated = $stmt->execute();
                $stmt->close();
            } else {
                throw new Exception('Database connection failed');
            }
            
            if ($updated !== false) {
                wp_send_json_success(['message' => __('یادداشت ذخیره شد.', 'ds-chat')]);
            } else {
                throw new Exception('Failed to save notes');
            }
        } catch (Exception $e) {
            if (class_exists('DS_Error_Handler')) {
                DS_Error_Handler::error('Save lead notes failed: ' . $e->getMessage(), [
                    'lead_id' => $lead_id,
                    'component' => 'admin_ajax'
                ]);
            }
            wp_send_json_error(['message' => __('خطا در ذخیره یادداشت.', 'ds-chat')], 500);
        }
    }
    
    /**
     * Update lead status
     */
    public function handle_update_lead_status(): void {
        if (!$this->check_admin_permission()) return;
        
        $lead_id = isset($_POST['lead_id']) ? DS_Security_Helper::validate_id($_POST['lead_id']) : false;
        $status = isset($_POST['status']) ? sanitize_text_field(wp_unslash($_POST['status'])) : '';
        
        if (!$lead_id || empty($status)) {
            wp_send_json_error(['message' => __('داده‌های نامعتبر است.', 'ds-chat')], 400);
            return;
        }
        
        $allowed_statuses = ['new', 'contacted', 'in_progress', 'resolved', 'closed', 'active'];
        if (!in_array($status, $allowed_statuses)) {
            wp_send_json_error(['message' => __('وضعیت نامعتبر است.', 'ds-chat')], 400);
            return;
        }
        
        try {
            $db = new DS_Database();
            $conn = $db->get_connection();
            $leads_table = $db->table('leads');
            
            if ($conn instanceof wpdb) {
                $updated = $conn->update(
                    $leads_table,
                    ['status' => $status],
                    ['id' => $lead_id],
                    ['%s'],
                    ['%d']
                );
            } elseif ($conn instanceof mysqli) {
                $stmt = $conn->prepare("UPDATE {$leads_table} SET status = ? WHERE id = ?");
                $stmt->bind_param("si", $status, $lead_id);
                $updated = $stmt->execute();
                $stmt->close();
            } else {
                throw new Exception('Database connection failed');
            }
            
            if ($updated !== false) {
                wp_send_json_success(['message' => __('وضعیت به‌روزرسانی شد.', 'ds-chat')]);
            } else {
                throw new Exception('Failed to update status');
            }
        } catch (Exception $e) {
            if (class_exists('DS_Error_Handler')) {
                DS_Error_Handler::error('Update lead status failed: ' . $e->getMessage(), [
                    'lead_id' => $lead_id,
                    'component' => 'admin_ajax'
                ]);
            }
            wp_send_json_error(['message' => __('خطا در به‌روزرسانی وضعیت.', 'ds-chat')], 500);
        }
    }
    
    /**
     * Assign lead to user
     */
    public function handle_assign_lead(): void {
        if (!$this->check_admin_permission()) return;
        
        $lead_id = isset($_POST['lead_id']) ? DS_Security_Helper::validate_id($_POST['lead_id']) : false;
        $user_id = isset($_POST['user_id']) ? DS_Security_Helper::validate_id($_POST['user_id']) : 0;
        
        if (!$lead_id) {
            wp_send_json_error(['message' => __('شناسه نامعتبر است.', 'ds-chat')], 400);
            return;
        }
        
        try {
            $db = new DS_Database();
            $conn = $db->get_connection();
            $leads_table = $db->table('leads');
            
            if ($conn instanceof wpdb) {
                $updated = $conn->update(
                    $leads_table,
                    ['assigned_to' => $user_id > 0 ? $user_id : null],
                    ['id' => $lead_id],
                    ['%d'],
                    ['%d']
                );
            } elseif ($conn instanceof mysqli) {
                $stmt = $conn->prepare("UPDATE {$leads_table} SET assigned_to = ? WHERE id = ?");
                $stmt->bind_param("ii", $user_id, $lead_id);
                $updated = $stmt->execute();
                $stmt->close();
            } else {
                throw new Exception('Database connection failed');
            }
            
            if ($updated !== false) {
                wp_send_json_success(['message' => __('اختصاص داده شد.', 'ds-chat')]);
            } else {
                throw new Exception('Failed to assign lead');
            }
        } catch (Exception $e) {
            if (class_exists('DS_Error_Handler')) {
                DS_Error_Handler::error('Assign lead failed: ' . $e->getMessage(), [
                    'lead_id' => $lead_id,
                    'component' => 'admin_ajax'
                ]);
            }
            wp_send_json_error(['message' => __('خطا در اختصاص.', 'ds-chat')], 500);
        }
    }
    
    /**
     * Toggle lead priority
     */
    public function handle_toggle_lead_priority(): void {
        if (!$this->check_admin_permission()) return;
        
        $lead_id = isset($_POST['lead_id']) ? DS_Security_Helper::validate_id($_POST['lead_id']) : false;
        $priority = isset($_POST['priority']) ? intval($_POST['priority']) : 0;
        
        if (!$lead_id) {
            wp_send_json_error(['message' => __('شناسه نامعتبر است.', 'ds-chat')], 400);
            return;
        }
        
        try {
            $db = new DS_Database();
            $conn = $db->get_connection();
            $leads_table = $db->table('leads');
            
            // Check if is_priority column exists, if not add it
            $this->ensure_column_exists($leads_table, 'is_priority', 'TINYINT(1) DEFAULT 0');
            
            if ($conn instanceof wpdb) {
                $updated = $conn->update(
                    $leads_table,
                    ['is_priority' => $priority],
                    ['id' => $lead_id],
                    ['%d'],
                    ['%d']
                );
            } elseif ($conn instanceof mysqli) {
                $stmt = $conn->prepare("UPDATE {$leads_table} SET is_priority = ? WHERE id = ?");
                $stmt->bind_param("ii", $priority, $lead_id);
                $updated = $stmt->execute();
                $stmt->close();
            } else {
                throw new Exception('Database connection failed');
            }
            
            if ($updated !== false) {
                wp_send_json_success(['message' => __('اولویت به‌روزرسانی شد.', 'ds-chat')]);
            } else {
                throw new Exception('Failed to update priority');
            }
        } catch (Exception $e) {
            if (class_exists('DS_Error_Handler')) {
                DS_Error_Handler::error('Toggle lead priority failed: ' . $e->getMessage(), [
                    'lead_id' => $lead_id,
                    'component' => 'admin_ajax'
                ]);
            }
            wp_send_json_error(['message' => __('خطا در به‌روزرسانی اولویت.', 'ds-chat')], 500);
        }
    }
    
    /**
     * Export conversation
     */
    public function handle_export_conversation(): void {
        if (!$this->check_admin_permission()) return;
        
        $lead_id = isset($_POST['lead_id']) ? DS_Security_Helper::validate_id($_POST['lead_id']) : false;
        
        if (!$lead_id) {
            wp_send_json_error(['message' => __('شناسه نامعتبر است.', 'ds-chat')], 400);
            return;
        }
        
        try {
            if (!class_exists('DS_Conversation_Manager')) {
                wp_send_json_error(['message' => __('خطای سیستمی.', 'ds-chat')], 500);
                return;
            }
            
            $conv_manager = new DS_Conversation_Manager();
            $conversation = $conv_manager->get_conversation_by_lead_id($lead_id);
            
            if (!$conversation) {
                wp_send_json_error(['message' => __('مکالمه یافت نشد.', 'ds-chat')], 404);
                return;
            }
            
            $db = new DS_Database();
            $conn = $db->get_connection();
            $leads_table = $db->table('leads');
            
            // Get lead info
            $lead = null;
            if ($conn instanceof wpdb) {
                $lead = $conn->get_row($conn->prepare("SELECT * FROM {$leads_table} WHERE id = %d", $lead_id), ARRAY_A);
            } elseif ($conn instanceof mysqli) {
                $stmt = $conn->prepare("SELECT * FROM {$leads_table} WHERE id = ?");
                $stmt->bind_param("i", $lead_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $lead = $result->fetch_assoc();
                $stmt->close();
            }
            
            // Build export content
            $content = "=== خروجی مکالمه ===\n\n";
            $content .= "نام: " . ($lead['name'] ?? 'نامشخص') . "\n";
            $content .= "تلفن: " . ($lead['phone'] ?? 'نامشخص') . "\n";
            $content .= "ایمیل: " . ($lead['email'] ?? '-') . "\n";
            $content .= "تاریخ ایجاد: " . ($lead['date_created'] ?? '-') . "\n";
            $content .= "\n=== پیام‌ها ===\n\n";
            
            if (!empty($conversation['messages'])) {
                foreach ($conversation['messages'] as $msg) {
                    $role = $msg['role'] === 'user' ? 'کاربر' : ($msg['role'] === 'admin' ? 'اپراتور' : 'دستیار');
                    $time = $msg['created_at'] ?? '';
                    $content .= "[$role] ($time):\n";
                    $content .= strip_tags($msg['content']) . "\n\n";
                }
            }
            
            wp_send_json_success(['content' => $content]);
        } catch (Exception $e) {
            if (class_exists('DS_Error_Handler')) {
                DS_Error_Handler::error('Export conversation failed: ' . $e->getMessage(), [
                    'lead_id' => $lead_id,
                    'component' => 'admin_ajax'
                ]);
            }
            wp_send_json_error(['message' => __('خطا در خروجی.', 'ds-chat')], 500);
        }
    }
    
    /**
     * Mark conversation as read
     */
    public function handle_mark_conversation_read(): void {
        if (!$this->check_admin_permission()) return;
        
        $lead_id = isset($_POST['lead_id']) ? DS_Security_Helper::validate_id($_POST['lead_id']) : false;
        
        if (!$lead_id) {
            wp_send_json_error(['message' => __('شناسه نامعتبر است.', 'ds-chat')], 400);
            return;
        }
        
        // For now, just return success. In future, can implement read tracking table
        wp_send_json_success(['message' => __('علامت‌گذاری شد.', 'ds-chat')]);
    }
    
    /**
     * Check for new messages
     */
    public function handle_check_new_messages(): void {
        if (!$this->check_admin_permission()) return;
        
        $lead_id = isset($_POST['lead_id']) ? DS_Security_Helper::validate_id($_POST['lead_id']) : false;
        $last_message_id = isset($_POST['last_message_id']) ? intval($_POST['last_message_id']) : 0;
        
        if (!$lead_id) {
            wp_send_json_error(['message' => __('شناسه نامعتبر است.', 'ds-chat')], 400);
            return;
        }
        
        try {
            if (!class_exists('DS_Conversation_Manager')) {
                wp_send_json_error(['message' => __('خطای سیستمی.', 'ds-chat')], 500);
                return;
            }
            
            $conv_manager = new DS_Conversation_Manager();
            $conversation = $conv_manager->get_conversation_by_lead_id($lead_id);
            
            if (!$conversation || empty($conversation['messages'])) {
                wp_send_json_success(['has_new' => false]);
                return;
            }
            
            $latest_message = end($conversation['messages']);
            $has_new = isset($latest_message['id']) && $latest_message['id'] > $last_message_id;
            
            wp_send_json_success(['has_new' => $has_new, 'last_message_id' => $latest_message['id'] ?? 0]);
        } catch (Exception $e) {
            wp_send_json_success(['has_new' => false]); // Fail silently
        }
    }
    
    /**
     * Get active conversations (for real-time updates)
     */
    public function handle_get_active_conversations(): void {
        if (!$this->check_admin_permission()) return;
        
        try {
            if (!class_exists('DS_Conversation_Manager')) {
                wp_send_json_error(['message' => __('خطای سیستمی.', 'ds-chat')], 500);
                return;
            }
            
            $conv_manager = new DS_Conversation_Manager();
            $conversations = $conv_manager->get_active_conversations();
            
            // Enhance with priority and unread count
            $db = new DS_Database();
            $conn = $db->get_connection();
            $leads_table = $db->table('leads');
            
            foreach ($conversations as &$conv) {
                $lead_id = $conv['lead_id'];
                
                // Get lead data
                if ($conn instanceof wpdb) {
                    $lead = $conn->get_row($conn->prepare("SELECT is_priority FROM {$leads_table} WHERE id = %d", $lead_id), ARRAY_A);
                } elseif ($conn instanceof mysqli) {
                    $stmt = $conn->prepare("SELECT is_priority FROM {$leads_table} WHERE id = ?");
                    $stmt->bind_param("i", $lead_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $lead = $result->fetch_assoc();
                    $stmt->close();
                } else {
                    $lead = null;
                }
                
                $conv['is_priority'] = !empty($lead['is_priority']);
                $conv['unread_count'] = 0; // Can be implemented with read tracking
            }
            
            wp_send_json_success(['conversations' => $conversations]);
        } catch (Exception $e) {
            if (class_exists('DS_Error_Handler')) {
                DS_Error_Handler::error('Get active conversations failed: ' . $e->getMessage(), [
                    'component' => 'admin_ajax'
                ]);
            }
            wp_send_json_error(['message' => __('خطا در دریافت مکالمات.', 'ds-chat')], 500);
        }
    }
    
    /**
     * Helper: Ensure column exists in table
     */
    private function ensure_column_exists($table, $column, $definition): void {
        $db = new DS_Database();
        $conn = $db->get_connection();
        
        if ($conn instanceof wpdb) {
            $column_exists = $conn->get_results($conn->prepare(
                "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = %s AND COLUMN_NAME = %s",
                $table,
                $column
            ));
            
            if (empty($column_exists)) {
                $db->run_alter_table($table, "ADD COLUMN {$column} {$definition}");
            }
        } elseif ($conn instanceof mysqli) {
            $stmt = $conn->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = ? AND COLUMN_NAME = ?");
            $stmt->bind_param("ss", $table, $column);
            $stmt->execute();
            $result = $stmt->get_result();
            $exists = $result->num_rows > 0;
            $stmt->close();
            
            if (!$exists) {
                $db->run_alter_table($table, "ADD COLUMN {$column} {$definition}");
            }
        }
    }
    
    /**
     * Export settings
     */
    public function handle_export_settings(): void {
        if (!$this->check_admin_permission()) return;
        
        try {
            $settings = new DS_Settings();
            $all_settings = $settings->get_all();
            
            // Remove sensitive data
            unset($all_settings['deepseek_api_key']);
            unset($all_settings['openai_api_key']);
            unset($all_settings['anthropic_api_key']);
            unset($all_settings['google_api_key']);
            
            $json = json_encode($all_settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            
            wp_send_json_success([
                'content' => $json,
                'filename' => 'ds-chat-settings-' . date('Y-m-d') . '.json'
            ]);
        } catch (Exception $e) {
            if (class_exists('DS_Error_Handler')) {
                DS_Error_Handler::error('Export settings failed: ' . $e->getMessage(), [
                    'component' => 'admin_ajax'
                ]);
            }
            wp_send_json_error(['message' => __('خطا در صادرات تنظیمات.', 'ds-chat')], 500);
        }
    }
    
    /**
     * Import settings
     */
    public function handle_import_settings(): void {
        if (!$this->check_admin_permission()) return;
        
        $json_content = isset($_POST['json_content']) ? wp_unslash($_POST['json_content']) : '';
        
        if (empty($json_content)) {
            wp_send_json_error(['message' => __('محتوای JSON خالی است.', 'ds-chat')], 400);
            return;
        }
        
        try {
            $imported = json_decode($json_content, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Invalid JSON: ' . json_last_error_msg());
            }
            
            $settings = new DS_Settings();
            $current = $settings->get_all();
            
            // Merge imported settings with current (imported takes precedence)
            $merged = array_merge($current, $imported);
            
            // Remove sensitive keys if they exist
            unset($merged['deepseek_api_key']);
            unset($merged['openai_api_key']);
            unset($merged['anthropic_api_key']);
            unset($merged['google_api_key']);
            
            // Save merged settings
            update_option('ds_chat_all_options', $merged);
            
            wp_send_json_success(['message' => __('تنظیمات با موفقیت وارد شدند.', 'ds-chat')]);
        } catch (Exception $e) {
            if (class_exists('DS_Error_Handler')) {
                DS_Error_Handler::error('Import settings failed: ' . $e->getMessage(), [
                    'component' => 'admin_ajax'
                ]);
            }
            wp_send_json_error(['message' => __('خطا در واردات تنظیمات: ', 'ds-chat') . $e->getMessage()], 500);
        }
    }
    
    /**
     * Clear cache
     */
    public function handle_clear_cache(): void {
        if (!$this->check_admin_permission()) return;
        
        try {
            // Clear WordPress transients
            global $wpdb;
            $escaped_options = esc_sql($wpdb->options);
            $wpdb->query("DELETE FROM {$escaped_options} WHERE option_name LIKE '_transient_ds_%'");
            $wpdb->query("DELETE FROM {$escaped_options} WHERE option_name LIKE '_transient_timeout_ds_%'");
            
            // Clear object cache if available
            if (function_exists('wp_cache_flush')) {
                wp_cache_flush();
            }
            
            wp_send_json_success(['message' => __('کش با موفقیت پاک شد.', 'ds-chat')]);
        } catch (Exception $e) {
            if (class_exists('DS_Error_Handler')) {
                DS_Error_Handler::error('Clear cache failed: ' . $e->getMessage(), [
                    'component' => 'admin_ajax'
                ]);
            }
            wp_send_json_error(['message' => __('خطا در پاک کردن کش.', 'ds-chat')], 500);
        }
    }
    
    /**
     * Reset settings to defaults
     */
    public function handle_reset_settings(): void {
        if (!$this->check_admin_permission()) return;
        
        if (!isset($_POST['confirm']) || $_POST['confirm'] !== 'yes') {
            wp_send_json_error(['message' => __('لطفاً تأیید کنید.', 'ds-chat')], 400);
            return;
        }
        
        try {
            $settings = new DS_Settings();
            $defaults = $settings->get_defaults();
            
            // Keep sensitive keys
            $current = $settings->get_all();
            $sensitive_keys = ['deepseek_api_key', 'openai_api_key', 'anthropic_api_key', 'google_api_key'];
            foreach ($sensitive_keys as $key) {
                if (isset($current[$key])) {
                    $defaults[$key] = $current[$key];
                }
            }
            
            update_option('ds_chat_all_options', $defaults);
            
            wp_send_json_success(['message' => __('تنظیمات به پیش‌فرض بازنشانی شدند.', 'ds-chat')]);
        } catch (Exception $e) {
            if (class_exists('DS_Error_Handler')) {
                DS_Error_Handler::error('Reset settings failed: ' . $e->getMessage(), [
                    'component' => 'admin_ajax'
                ]);
            }
            wp_send_json_error(['message' => __('خطا در بازنشانی تنظیمات.', 'ds-chat')], 500);
        }
    }
}

