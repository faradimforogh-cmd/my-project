<?php
/**
 * Knowledge Group Manager Class
 * Handles CRUD operations for knowledge groups.
 * Fixed: Added missing get_group method to resolve Fatal Error.
 *
 * @package DeepSeek_Chat
 * @since 4.3.5
 * @path includes/knowledge/class-knowledge-group.php
 */

if (!defined('ABSPATH')) exit;

class DS_Knowledge_Group {

    public function __construct() {}

    public function ajax_create_group() {
        check_ajax_referer('ds_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);

        $id = $this->create_group([
            'name' => sanitize_text_field($_POST['name']),
            'description' => sanitize_textarea_field($_POST['description']),
            'icon' => sanitize_text_field($_POST['icon'])
        ]);

        if ($id) wp_send_json_success(['group_id' => $id, 'message' => __('ایجاد شد', 'ds-chat')]);
        else wp_send_json_error(['message' => __('خطا', 'ds-chat')]);
    }

    public function create_group($data) {
        global $wpdb;
        $table = $wpdb->prefix . 'ds_knowledge_groups';
        $res = $wpdb->insert($table, array_merge($data, ['status' => 'active']));
        return $res ? $wpdb->insert_id : false;
    }

    public function ajax_update_group() {
        check_ajax_referer('ds_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);
        
        $this->update_group(intval($_POST['group_id']), [
            'name' => sanitize_text_field($_POST['name']),
            'description' => sanitize_textarea_field($_POST['description']),
            'icon' => sanitize_text_field($_POST['icon']),
            'status' => sanitize_text_field($_POST['status'])
        ]);
        wp_send_json_success(['message' => __('بروزرسانی شد', 'ds-chat')]);
    }

    public function update_group($id, $data) {
        global $wpdb;
        $table = $wpdb->prefix . 'ds_knowledge_groups';
        return $wpdb->update($table, $data, ['id' => $id]);
    }

    public function ajax_delete_group() {
        check_ajax_referer('ds_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);
        $id = intval($_POST['group_id']);
        
        if (count($this->get_files_by_group($id)) > 0) { wp_send_json_error(['message' => 'گروه خالی نیست']); return; }
        
        $this->delete_group($id);
        wp_send_json_success(['message' => __('حذف شد', 'ds-chat')]);
    }

    public function delete_group($id) {
        global $wpdb;
        $table = $wpdb->prefix . 'ds_knowledge_groups';
        return $wpdb->delete($table, ['id' => $id]);
    }

    public function ajax_get_all_groups() {
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);
        wp_send_json_success(['groups' => $this->get_all_groups()]);
    }

    public function get_all_groups() {
        global $wpdb;
        $groups_table = $wpdb->prefix . 'ds_knowledge_groups';
        $files_table = $wpdb->prefix . 'ds_knowledge_files';
        
        if ($wpdb->get_var("SHOW TABLES LIKE '$groups_table'") != $groups_table) return [];

        return $wpdb->get_results("
            SELECT g.*, (SELECT COUNT(id) FROM $files_table WHERE group_id = g.id AND status = 'active') as file_count 
            FROM $groups_table g ORDER BY created_at DESC
        ", ARRAY_A) ?: [];
    }

    public function ajax_assign_file_to_group() {
        check_ajax_referer('ds_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);
        
        $file_id = intval($_POST['file_id']);
        $group_id = ($_POST['group_id'] !== '') ? intval($_POST['group_id']) : null;
        
        $this->assign_file_to_group($file_id, $group_id);
        wp_send_json_success(['message' => __('انجام شد', 'ds-chat')]);
    }

    public function assign_file_to_group($file_id, $group_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'ds_knowledge_files';
        return $wpdb->update($table, ['group_id' => $group_id], ['id' => $file_id], ['%d'], ['%d']);
    }

    public function ajax_get_group_files() {
        check_ajax_referer('ds_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);
        wp_send_json_success(['files' => $this->get_files_by_group(intval($_POST['group_id']))]);
    }

    public function get_files_by_group($group_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'ds_knowledge_files';
        return $wpdb->get_results($wpdb->prepare("SELECT * FROM $table WHERE group_id = %d AND status='active'", $group_id), ARRAY_A);
    }

    /**
     * Get a single group by ID.
     * This method was missing and causing the Fatal Error.
     */
    public function get_group($id) {
        global $wpdb;
        $table = $wpdb->prefix . 'ds_knowledge_groups';
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d", $id), ARRAY_A);
    }

    public function get_knowledge_base_for_agent($agent_id, $user_query = '') {
        // PERFORMANCE: Cache knowledge base for 1 hour
        $cache_key = 'ds_kb_agent_' . $agent_id;
        $cached = get_transient($cache_key);
        
        if (false !== $cached) {
            return $cached;
        }
        
        global $wpdb;
        $agents_table = $wpdb->prefix . 'ds_agents';
        $groups_table = $wpdb->prefix . 'ds_knowledge_groups';
        $files_table = $wpdb->prefix . 'ds_knowledge_files';
        
        $json = $wpdb->get_var($wpdb->prepare("SELECT knowledge_group_ids FROM $agents_table WHERE id=%d", $agent_id));
        $ids = json_decode($json, true);
        if (empty($ids)) return '';
        
        $ids = array_map('intval', $ids);
        $placeholders = implode(',', array_fill(0, count($ids), '%d'));
        
        // PERFORMANCE FIX: Single query instead of N+1
        // Get all files from all groups in one query
        $files = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT f.id, f.name, f.file_path 
                FROM $files_table f 
                INNER JOIN $groups_table g ON f.group_id = g.id 
                WHERE f.group_id IN ($placeholders) 
                AND f.status = 'active' 
                AND g.status = 'active'
                ORDER BY f.created_at DESC
                LIMIT 50",
                $ids
            ),
            ARRAY_A
        );
        
        $content = '';
        foreach ($files as $f) {
            try {
                // Read file directly instead of using Knowledge Manager
                if (!empty($f['file_path']) && file_exists($f['file_path'])) {
                    $txt = file_get_contents($f['file_path']);
                    if ($txt) {
                        // Limit content per file to 5000 chars for performance
                        $txt = mb_substr($txt, 0, 5000);
                        $content .= "--- FILE: {$f['name']} ---\n$txt\n\n";
                    }
                }
            } catch (Exception $e) {
                error_log('DS Knowledge Base Error: ' . $e->getMessage());
            }
        }
        
        $result = trim($content);
        
        // Cache for 1 hour
        set_transient($cache_key, $result, HOUR_IN_SECONDS);
        
        return $result;
    }
    
    /**
     * Clear knowledge base cache for agents using this group
     */
    public function clear_kb_cache_for_group($group_id) {
        $agents = $this->get_agents_using_group($group_id);
        foreach ($agents as $agent) {
            delete_transient('ds_kb_agent_' . $agent['id']);
        }
    }
    
    public function get_agents_using_group($group_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'ds_agents';
        $like = '%"' . $wpdb->esc_like(strval($group_id)) . '"%';
        return $wpdb->get_results($wpdb->prepare("SELECT id FROM $table WHERE knowledge_group_ids LIKE %s", $like), ARRAY_A);
    }
}