<?php
if (!defined('ABSPATH')) exit;

class DS_Agent_Manager {

    public function __construct() {}

    /**
     * Helper to ensure the conversation_starters column exists in the agents table (internal DB).
     */
    private function ensure_starters_column_exists($db) {
         // agents table is one of the tables defined with $wpdb->prefix
         // Check if the column exists using a fast query
         global $wpdb;
         $table_name = $wpdb->prefix . 'ds_agents';
         
         // Use DESCRIBE or CHECK TABLE to see if column exists
         $column_exists = $wpdb->get_var("SHOW COLUMNS FROM {$table_name} LIKE 'conversation_starters'");
         
         if (!$column_exists) {
              error_log("DS Agent Manager: Running ALTER TABLE to add conversation_starters.");
              // Run the alter table command via the dedicated safe helper
              // This targets the internal WPDB tables (which includes wpdo_ds_agents)
              $db->run_alter_table('agents', 'ADD COLUMN conversation_starters text');
         }
    }

    public function ajax_create_agent() {
        check_ajax_referer('ds_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز', 'ds-chat')]);
            return;
        }

        $name = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
        if (empty($name)) { wp_send_json_error(['message' => __('نام عامل الزامی است', 'ds-chat')]); return; }
        
        $starters = isset($_POST['starters']) ? $_POST['starters'] : [];
        if (!is_array($starters)) $starters = [];
        $starters = array_map('sanitize_text_field', $starters);
        $starters = array_filter($starters, function($value) { return !empty(trim($value)); });
        $starters = array_values($starters);

        $data = [
            'name' => $name,
            'description' => isset($_POST['description']) ? sanitize_textarea_field(wp_unslash($_POST['description'])) : '',
            'model_provider' => isset($_POST['model_provider']) ? sanitize_text_field($_POST['model_provider']) : 'deepseek',
            'model_name' => isset($_POST['model_name']) ? sanitize_text_field($_POST['model_name']) : 'deepseek-chat',
            'temperature' => isset($_POST['temperature']) ? floatval($_POST['temperature']) : 0.7,
            'max_tokens' => isset($_POST['max_tokens']) ? intval($_POST['max_tokens']) : 1500,
            'system_prompt' => isset($_POST['system_prompt']) ? sanitize_textarea_field(wp_unslash($_POST['system_prompt'])) : '',
            'knowledge_group_ids' => isset($_POST['knowledge_group_ids']) ? array_map('intval', (array)$_POST['knowledge_group_ids']) : [],
            'conversation_starters' => $starters,
            'status' => 'active'
        ];

        $result_id = $this->create_agent($data);

        if ($result_id) {
            wp_send_json_success(['agent_id' => $result_id, 'message' => __('عامل با موفقیت ایجاد شد', 'ds-chat')]);
        } else {
            wp_send_json_error(['message' => __('خطا در ایجاد عامل', 'ds-chat')]);
        }
    }

    public function create_agent($data) {
        global $wpdb;
        $db = new DS_Database();
        $table_name = $db->table('agents');
        
        // Ensure column exists in case dbDelta failed previously
        $this->ensure_starters_column_exists($db);

        $knowledge_json = json_encode($data['knowledge_group_ids'] ?? []);
        $starters_json = json_encode($data['conversation_starters'] ?? [], JSON_UNESCAPED_UNICODE);

        $db_data = [
            'name' => $data['name'],
            'description' => $data['description'] ?? '',
            'model_provider' => $data['model_provider'] ?? 'deepseek',
            'model_name' => $data['model_name'] ?? 'deepseek-chat',
            'temperature' => $data['temperature'] ?? 0.7,
            'max_tokens' => $data['max_tokens'] ?? 1500,
            'system_prompt' => $data['system_prompt'] ?? '',
            'knowledge_group_ids' => $knowledge_json,
            'conversation_starters' => $starters_json,
            'status' => 'active'
        ];

        $inserted = $wpdb->insert($table_name, $db_data, ['%s', '%s', '%s', '%s', '%f', '%d', '%s', '%s', '%s', '%s']);
        
        if ($inserted === false) {
            error_log("DS_Agent_Manager Create Error: " . $wpdb->last_error);
            return false;
        }
        return (int) $wpdb->insert_id;
    }

    public function ajax_update_agent() {
        check_ajax_referer('ds_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) { wp_send_json_error(['message' => 'Unauthorized']); return; }

        $agent_id = intval($_POST['agent_id']);
        if ($agent_id <= 0) { wp_send_json_error(['message' => 'Invalid ID']); return; }

        $starters = isset($_POST['starters']) ? $_POST['starters'] : [];
        if (!is_array($starters)) $starters = [];
        
        $starters = array_map('sanitize_text_field', $starters);
        $starters = array_filter($starters, function($value) { return !empty(trim($value)); });
        $starters = array_values($starters);

        $data = [
            'name' => sanitize_text_field(wp_unslash($_POST['name'])),
            'description' => sanitize_textarea_field(wp_unslash($_POST['description'])),
            'model_provider' => sanitize_text_field($_POST['model_provider']),
            'model_name' => sanitize_text_field($_POST['model_name']),
            'temperature' => isset($_POST['temperature']) ? floatval($_POST['temperature']) : 0.7,
            'max_tokens' => isset($_POST['max_tokens']) ? intval($_POST['max_tokens']) : 1500,
            'system_prompt' => sanitize_textarea_field(wp_unslash($_POST['system_prompt'])),
            'knowledge_group_ids' => isset($_POST['knowledge_group_ids']) ? array_map('intval', (array)$_POST['knowledge_group_ids']) : [],
            'conversation_starters' => $starters,
            'status' => sanitize_text_field($_POST['status'])
        ];

        if ($this->update_agent($agent_id, $data)) {
            wp_send_json_success(['message' => __('بروزرسانی شد', 'ds-chat')]);
        } else {
            wp_send_json_error(['message' => __('خطا در بروزرسانی', 'ds-chat')]);
        }
    }

    public function update_agent($agent_id, $data) {
        global $wpdb;
        $db = new DS_Database();
        $table_name = $db->table('agents');
        
        // Ensure column exists before attempting update
        $this->ensure_starters_column_exists($db);

        $db_fields = [
            'name', 'description', 'model_provider', 'model_name', 'temperature', 
            'max_tokens', 'system_prompt', 'status'
        ];

        $db_data = [];
        foreach ($db_fields as $field) {
            if (isset($data[$field])) {
                $db_data[$field] = $data[$field];
            }
        }
        
        $db_data['knowledge_group_ids'] = json_encode($data['knowledge_group_ids'] ?? []);
        $db_data['conversation_starters'] = json_encode($data['conversation_starters'] ?? [], JSON_UNESCAPED_UNICODE);
        
        $updated = $wpdb->update($table_name, $db_data, ['id' => $agent_id], null, ['%d']);
        
        if ($updated === false) {
             $error_msg = $wpdb->last_error ?: 'Unknown database error';
             if (class_exists('DS_Error_Handler')) {
                 DS_Error_Handler::error('Agent update failed: ' . $error_msg, [
                     'agent_id' => $agent_id,
                     'component' => 'agent_manager',
                     'db_data' => $db_data
                 ]);
             } else {
                 error_log("DS_Agent_Manager Update Error: " . $error_msg);
             }
             return false;
        }
        
        // PERFORMANCE: Clear cache after update
        if ($updated !== false) {
            $this->clear_agents_cache();
        }
        
        return $updated !== false;
    }

    public function ajax_delete_agent() {
        check_ajax_referer('ds_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);

        $agent_id = intval($_POST['agent_id']);
        $settings = new DS_Settings();
        if ($agent_id == $settings->get('default_agent_id', 0)) {
            wp_send_json_error(['message' => __('نمی‌توانید عامل پیش‌فرض را حذف کنید', 'ds-chat')]);
            return;
        }

        if ($this->delete_agent($agent_id)) wp_send_json_success(['message' => __('حذف شد', 'ds-chat')]);
        else wp_send_json_error(['message' => __('خطا در حذف', 'ds-chat')]);
    }

    public function delete_agent($agent_id) {
        global $wpdb;
        $db = new DS_Database();
        $table_name = $db->table('agents');
        $result = $wpdb->delete($table_name, ['id' => $agent_id], ['%d']);
        
        // PERFORMANCE: Clear cache after deletion
        if ($result) {
            $this->clear_agents_cache();
        }
        
        return $result;
    }

    public function ajax_get_all_agents() {
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);
        wp_send_json_success(['agents' => $this->get_all_agents()]);
    }

    public function get_all_agents() {
        // PERFORMANCE: Cache agents for 30 minutes
        $cache_key = 'ds_all_agents';
        $cached = get_transient($cache_key);
        
        if (false !== $cached && is_array($cached)) {
            return $cached;
        }
        
        global $wpdb;
        $db = new DS_Database();
        $table_name = $db->table('agents');
        
        $escaped_table = esc_sql($table_name);
        if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table_name)) != $table_name) {
            return [];
        }

        $results = $wpdb->get_results("SELECT * FROM {$escaped_table} ORDER BY created_at DESC", ARRAY_A);

        if (!is_array($results)) return [];

        foreach ($results as &$row) {
            $row['knowledge_group_ids'] = json_decode($row['knowledge_group_ids'] ?? '[]', true) ?: [];
            $row['conversation_starters'] = json_decode($row['conversation_starters'] ?? '[]', true) ?: []; 
        }
        
        // Cache for 30 minutes
        set_transient($cache_key, $results, 30 * MINUTE_IN_SECONDS);
        
        return $results;
    }
    
    /**
     * Clear agents cache
     */
    private function clear_agents_cache() {
        delete_transient('ds_all_agents');
        // Also clear individual agent caches
        global $wpdb;
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
            '_transient_ds_agent_%'
        ));
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
            '_transient_timeout_ds_agent_%'
        ));
    }

    public function ajax_get_agent() {
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);
        $agent_id = intval($_POST['agent_id']);
        $agent = $this->get_agent($agent_id);
        if ($agent) wp_send_json_success(['agent' => $agent]);
        else wp_send_json_error(['message' => __('یافت نشد', 'ds-chat')]);
    }

    public function get_agent($agent_id) {
        // PERFORMANCE: Cache individual agent for 30 minutes
        $cache_key = 'ds_agent_' . $agent_id;
        $cached = get_transient($cache_key);
        
        if (false !== $cached && is_array($cached)) {
            return $cached;
        }
        
        global $wpdb;
        $db = new DS_Database();
        $table_name = $db->table('agents');
        
        $agent = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_name} WHERE id = %d", $agent_id), ARRAY_A);

        if ($agent) {
             $agent['knowledge_group_ids'] = json_decode($agent['knowledge_group_ids'] ?? '[]', true) ?: [];
             $agent['conversation_starters'] = json_decode($agent['conversation_starters'] ?? '[]', true) ?: [];
             
             // Cache for 30 minutes
             set_transient($cache_key, $agent, 30 * MINUTE_IN_SECONDS);
        }
        return $agent;
    }
}