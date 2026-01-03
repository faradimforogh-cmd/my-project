<?php
/**
 * Knowledge Manager Class
 * Handles file uploads, storage, and retrieval for the Knowledge Base.
 * Updated: Ensures 'folder' column exists using smart DB helper.
 *
 * @package DeepSeek_Chat
 * @since 4.3.14
 * @path includes/class-knowledge-manager.php
 */

if (!defined('ABSPATH')) exit;

class DS_Knowledge_Manager {

    private $upload_dir;
    private $allowed_extensions = ['pdf', 'docx', 'xlsx', 'txt']; 

    public function __construct() {
        $upload_info = wp_upload_dir();
        $this->upload_dir = $upload_info['basedir'] . '/ds-chat-archives/';
        
        if (!file_exists($this->upload_dir)) {
            wp_mkdir_p($this->upload_dir);
            file_put_contents($this->upload_dir . 'index.php', '<?php // Silence is golden');
            file_put_contents($this->upload_dir . '.htaccess', 'Options -Indexes' . PHP_EOL . '<Files *.php>' . PHP_EOL . 'deny from all' . PHP_EOL . '</Files>');
        }
    }

    // --- New Method for Drag & Drop Move ---
    public function ajax_update_file_folder() {
        check_ajax_referer('ds_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);

        $file_id = isset($_POST['file_id']) ? intval($_POST['file_id']) : 0;
        $group_id = isset($_POST['group_id']) ? intval($_POST['group_id']) : 0;
        $folder = isset($_POST['folder']) ? sanitize_text_field($_POST['folder']) : '';

        if ($file_id <= 0) wp_send_json_error(['message' => 'Invalid ID']);

        global $wpdb;
        $db = new DS_Database();
        $table = $db->table('knowledge_files');
        
        // Ensure column exists for safety, though now handled gracefully by run_alter_table
        $this->ensure_folder_column_exists($db);

        // Prepare update data
        $data = ['group_id' => $group_id];
        
        // If folder is 'uncategorized' or empty, set to empty string
        $data['folder'] = empty($folder) || $folder === 'uncategorized' ? '' : $folder;

        $updated = $wpdb->update($table, $data, ['id' => $file_id], ['%d', '%s'], ['%d']);

        if ($updated !== false) {
            wp_send_json_success(['message' => __('فایل منتقل شد', 'ds-chat')]);
        } else {
            wp_send_json_error(['message' => __('خطا در انتقال', 'ds-chat')]);
        }
    }

    /**
     * Upload file (public method for use by AJAX handlers)
     * 
     * @param array $file File array from $_FILES
     * @param string $folder Optional folder name
     * @param int $group_id Optional group ID (if not provided, will try to get from POST)
     * @return array Result array with 'success' and 'file_id' or 'message'
     */
    public function upload_file($file, $folder = '', $group_id = null) {
        if (empty($file) || !isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return [
                'success' => false,
                'message' => __('فایل آپلود نشد.', 'ds-chat')
            ];
        }

        // Get group_id from parameter or POST
        if ($group_id === null) {
            $group_id = isset($_POST['group_id']) ? intval($_POST['group_id']) : 0;
        } else {
            $group_id = intval($group_id);
        }

        if (empty($group_id) || $group_id <= 0) {
            if (!class_exists('DS_Knowledge_Group') || empty((new DS_Knowledge_Group())->get_all_groups())) {
                return [
                    'success' => false,
                    'message' => __('خطا: هیچ گروه دانشی یافت نشد. لطفاً یک گروه ایجاد کنید.', 'ds-chat')
                ];
            } else {
                return [
                    'success' => false,
                    'message' => __('لطفاً برای آپلود، یک گروه دانش فعال را انتخاب کنید.', 'ds-chat')
                ];
            }
        }

        try {
            $result = $this->process_uploaded_file($file, $group_id, $folder);
            
            return [
                'success' => true,
                'file_id' => $result['id'],
                'file' => $result,
                'message' => sprintf(__('فایل "%s" با موفقیت آپلود و پردازش شد.', 'ds-chat'), $result['name'])
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function ajax_upload_file() {
        check_ajax_referer('ds_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);
        if (empty($_FILES['file'])) wp_send_json_error(['message' => 'No file']);

        $group_id = isset($_POST['group_id']) ? sanitize_text_field(wp_unslash($_POST['group_id'])) : '';
        $folder = isset($_POST['folder']) ? sanitize_text_field(wp_unslash($_POST['folder'])) : ''; 

        if (empty($group_id) || $group_id === '0' || intval($group_id) <= 0) {
            if (!class_exists('DS_Knowledge_Group') || empty((new DS_Knowledge_Group())->get_all_groups())) {
                 wp_send_json_error(['message' => __('خطا: هیچ گروه دانشی یافت نشد. لطفاً یک گروه ایجاد کنید.', 'ds-chat')]);
            } else {
                 wp_send_json_error(['message' => __('لطفاً برای آپلود، یک گروه دانش فعال را انتخاب کنید.', 'ds-chat')]);
            }
            return;
        }

        try {
            $result = $this->process_uploaded_file($_FILES['file'], intval($group_id), $folder);
            
            // NEW: Include success message in the data
            wp_send_json_success(['file' => $result, 'message' => sprintf(__('فایل "%s" با موفقیت آپلود و پردازش شد.', 'ds-chat'), $result['name'])]);
        } catch (Exception $e) {
            wp_send_json_error(['message' => $e->getMessage()]);
        }
    }

    private function process_uploaded_file($file, $group_id, $folder = '') {
        if (!class_exists('DS_File_Processor')) throw new Exception('File Processor Missing');
        $processor = new DS_File_Processor();
        
        $temp_path = $file['tmp_name'];
        $original_filename = sanitize_file_name($file['name']);
        $path_info = pathinfo($original_filename);
        $extension = strtolower($path_info['extension'] ?? '');

        if (!in_array($extension, $this->allowed_extensions)) {
            throw new Exception(__('پسوند فایل مجاز نیست. فقط (PDF, DOCX, XLSX, TXT) پشتیبانی می‌شود.', 'ds-chat'));
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $temp_path);
        
        if (!in_array($mime, ['application/pdf', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/plain', 'application/zip', 'application/msword', 'application/vnd.ms-excel'])) {
             if ($extension === 'php' || strpos($mime, 'php') !== false) {
                 throw new Exception(__('نوع فایل امنیتی ممنوع است.', 'ds-chat'));
             }
        }

        $content = $processor->extract_content($temp_path, $mime);
        
        global $wpdb;
        $db = new DS_Database();
        $table = $db->table('knowledge_files');
        
        // Ensure column exists for safety
        $this->ensure_folder_column_exists($db);
        
        $group_id = intval($group_id);

        $wpdb->insert($table, [
            'group_id' => $group_id,
            'folder' => trim($folder),
            'name' => $original_filename,
            'file_type' => $mime,
            'content' => '', 
            'char_count' => function_exists('mb_strlen') ? mb_strlen($content) : strlen($content),
            'status' => 'active'
        ], ['%d', '%s', '%s', '%s', '%s', '%d', '%s']);

        $file_id = $wpdb->insert_id;
        
        $new_filename = md5(time() . $file_id) . '.' . $extension;
        $path = $this->upload_dir . $new_filename;
        
        if (file_put_contents($path, $content) === false) {
            $wpdb->delete($table, ['id' => $file_id]);
            throw new Exception(__('خطا در ذخیره فایل در پوشه آرشیو', 'ds-chat'));
        }
        
        $wpdb->update($table, ['file_path' => $path, 'created_at' => current_time('mysql')], ['id' => $file_id]);
        
        $saved = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $file_id), ARRAY_A);
        $saved['icon'] = $processor->get_file_icon($mime);
        
        // PERFORMANCE: Clear cache after upload
        $this->clear_files_cache($group_id);
        
        return $saved;
    }

    private function ensure_folder_column_exists($db) {
        $db->run_alter_table('knowledge_files', "ADD COLUMN folder varchar(100) DEFAULT NULL AFTER group_id");
    }

    public function ajax_delete_file() {
        check_ajax_referer('ds_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);
        $this->delete_file(intval($_POST['file_id']));
        wp_send_json_success(['message' => __('حذف شد', 'ds-chat')]);
    }

    public function delete_file($file_id) {
        global $wpdb;
        $db = new DS_Database();
        $table = $db->table('knowledge_files');

        $file = $wpdb->get_row($wpdb->prepare("SELECT file_path, group_id FROM $table WHERE id = %d", $file_id), ARRAY_A);
        
        if ($file && !empty($file['file_path']) && file_exists($file['file_path'])) {
            unlink($file['file_path']);
        }
        
        $result = $wpdb->delete($table, ['id' => $file_id]);
        
        // PERFORMANCE: Clear cache after deletion
        if ($result && isset($file['group_id'])) {
            $this->clear_files_cache($file['group_id']);
        }
        
        return $result;
    }

    public function ajax_get_file_content() {
        check_ajax_referer('ds_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);
        try {
            wp_send_json_success(['content' => $this->get_file_content(intval($_POST['file_id']))]);
        } catch (Exception $e) {
            wp_send_json_error(['message' => $e->getMessage()]);
        }
    }

    public function get_file_content($file_id) {
        global $wpdb;
        $db = new DS_Database();
        $table = $db->table('knowledge_files');

        $path = $wpdb->get_var($wpdb->prepare("SELECT file_path FROM $table WHERE id = %d", $file_id));
        if (!$path || !file_exists($path)) {
            throw new Exception(__('فایل یافت نشد', 'ds-chat'));
        }
        
        $content = file_get_contents($path);
        if ($content === false) {
            throw new Exception(__('خطا در خواندن فایل', 'ds-chat'));
        }
        
        return $content;
    }

    public function ajax_save_file_content() {
        check_ajax_referer('ds_admin_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);
        
        $file_id = intval($_POST['file_id']);
        $content = wp_unslash($_POST['content']);
        
        global $wpdb;
        $db = new DS_Database();
        $table = $db->table('knowledge_files');

        $path = $wpdb->get_var($wpdb->prepare("SELECT file_path FROM $table WHERE id = %d", $file_id));
        
        if ($path && file_put_contents($path, $content) !== false) {
            $wpdb->update($table, ['char_count' => function_exists('mb_strlen') ? mb_strlen($content) : strlen($content)], ['id' => $file_id]);
            wp_send_json_success(['message' => __('ذخیره شد', 'ds-chat'), 'char_count' => function_exists('mb_strlen') ? mb_strlen($content) : strlen($content)]);
        } else {
            wp_send_json_error(['message' => __('خطا در ذخیره', 'ds-chat')]);
        }
    }

    public function get_all_files($group_id = null) {
        // PERFORMANCE: Cache results for 1 hour
        $cache_key = 'ds_files_' . ($group_id ?? 'all');
        $cached = get_transient($cache_key);
        
        if (false !== $cached && is_array($cached)) {
            return $cached;
        }
        
        global $wpdb;
        $db = new DS_Database();
        $table = $db->table('knowledge_files');
        
        $escaped_table = esc_sql($table);
        if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table)) != $table) return [];

        $has_folder = $wpdb->get_results($wpdb->prepare("SHOW COLUMNS FROM {$escaped_table} LIKE %s", 'folder'));

        $sql = "SELECT * FROM {$escaped_table}";
        $where = ["status='active'"];
        
        if ($group_id !== null && $group_id > 0) {
            $where[] = $wpdb->prepare("group_id = %d", $group_id);
        } else if ($group_id === 0) {
             // Show files that are not assigned to any group
             $where[] = "group_id IS NULL OR group_id = 0"; 
        }

        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        
        if (!empty($has_folder)) {
            $sql .= " ORDER BY folder ASC, created_at DESC";
        } else {
            $sql .= " ORDER BY created_at DESC";
        }
        
        $results = $wpdb->get_results($sql, ARRAY_A);
        
        $proc = class_exists('DS_File_Processor') ? new DS_File_Processor() : null;
        foreach ($results as &$row) {
            $row['icon'] = $proc ? $proc->get_file_icon($row['file_type']) : 'dashicons-media-default';
        }
        
        // Cache for 1 hour
        set_transient($cache_key, $results, HOUR_IN_SECONDS);
        
        return $results;
    }
    
    /**
     * Clear cache when files are modified
     */
    private function clear_files_cache($group_id = null) {
        delete_transient('ds_files_all');
        if ($group_id) {
            delete_transient('ds_files_' . $group_id);
        }
        // Clear all group-specific caches (brute force approach)
        global $wpdb;
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
            '_transient_ds_files_%'
        ));
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
            '_transient_timeout_ds_files_%'
        ));
    }
}