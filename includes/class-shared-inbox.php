<?php
/**
 * Shared Inbox Logic
 * Handles admin actions for the shared inbox (takeover, messaging, stats).
 *
 * @package DeepSeek_Chat
 * @since 4.0.0
 * @path includes/class-shared-inbox.php
 */

if (!defined('ABSPATH')) exit;
 
if (!class_exists('DS_Shared_Inbox')) {

    class DS_Shared_Inbox {

        private $db;
        private $conv_manager;

        /**
         * Constructor.
         * Dependency Injection: It's better to pass dependencies explicitly.
         *
         * @param DS_Database|null $db
         * @param DS_Conversation_Manager|null $conv_manager
         */
        public function __construct(?DS_Database $db = null, ?DS_Conversation_Manager $conv_manager = null) {
            $this->db = $db ? $db : new DS_Database();
            $this->conv_manager = $conv_manager ? $conv_manager : new DS_Conversation_Manager();
        }

    public function ajax_takeover_conversation() {
        // Security: Verify nonce and permission
        if (!check_ajax_referer('ds_admin_nonce', 'nonce', false)) {
            wp_send_json_error(['message' => __('نشست منقضی شده است.', 'ds-chat'), 'code' => 'invalid_nonce'], 403);
            return;
        }
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز', 'ds-chat'), 'code' => 'unauthorized'], 403);
            return;
        }

        $lead_id = isset($_POST['lead_id']) ? intval($_POST['lead_id']) : 0;
        if ($lead_id <= 0) {
            wp_send_json_error(['message' => __('شناسه نامعتبر است', 'ds-chat')], 400);
            return;
        }
            
            if ($this->conv_manager->set_human_takeover($lead_id, true)) {
                $user = wp_get_current_user();
                $this->insert_message($lead_id, 'system', sprintf(__('اپراتور %s وارد شد.', 'ds-chat'), $user->display_name));
                wp_send_json_success(['message' => __('وارد شدید', 'ds-chat')]);
            } else {
                wp_send_json_error(['message' => __('خطا در ورود به چت', 'ds-chat')]);
            }
        }

    public function ajax_switch_to_ai() {
        // Security: Verify nonce and permission
        if (!check_ajax_referer('ds_admin_nonce', 'nonce', false)) {
            wp_send_json_error(['message' => __('نشست منقضی شده است.', 'ds-chat'), 'code' => 'invalid_nonce'], 403);
            return;
        }
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز', 'ds-chat'), 'code' => 'unauthorized'], 403);
            return;
        }

        $lead_id = isset($_POST['lead_id']) ? intval($_POST['lead_id']) : 0;
        if ($lead_id <= 0) {
            wp_send_json_error(['message' => __('شناسه نامعتبر است', 'ds-chat')], 400);
            return;
        }
            
            if ($this->conv_manager->set_human_takeover($lead_id, false)) {
                $this->insert_message($lead_id, 'system', __('بازگشت به هوش مصنوعی.', 'ds-chat'));
                wp_send_json_success(['message' => __('ربات فعال شد', 'ds-chat')]);
            } else {
                wp_send_json_error(['message' => __('خطا در تغییر وضعیت', 'ds-chat')]);
            }
        }

    public function ajax_send_admin_message() {
        // Security: Verify nonce and permission
        if (!check_ajax_referer('ds_admin_nonce', 'nonce', false)) {
            wp_send_json_error(['message' => __('نشست منقضی شده است.', 'ds-chat'), 'code' => 'invalid_nonce'], 403);
            return;
        }
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز', 'ds-chat'), 'code' => 'unauthorized'], 403);
            return;
        }

        $lead_id = isset($_POST['lead_id']) ? intval($_POST['lead_id']) : 0;
        $message = isset($_POST['message']) ? sanitize_textarea_field(wp_unslash($_POST['message'])) : '';
        
        if ($lead_id <= 0 || empty($message)) {
            wp_send_json_error(['message' => __('داده‌های نامعتبر', 'ds-chat')], 400);
            return;
        }

            if (!$this->conv_manager->has_human_takeover($lead_id)) {
                wp_send_json_error(['message' => __('ابتدا باید وارد چت شوید (Take Over).', 'ds-chat')]);
                return;
            }

            $user = wp_get_current_user();
            $meta = json_encode(['admin_id' => $user->ID, 'admin_name' => $user->display_name]);

            if ($this->insert_message($lead_id, 'admin', $message, $meta)) {
                wp_send_json_success(['message' => __('ارسال شد', 'ds-chat'), 'admin_name' => $user->display_name]);
            } else {
                wp_send_json_error(['message' => __('خطا در ارسال پیام', 'ds-chat')]);
            }
        }

        /**
         * AJAX: Generate AI Summary for a conversation
         */
    public function ajax_generate_summary() {
        // Security: Verify nonce and permission
        if (!check_ajax_referer('ds_admin_nonce', 'nonce', false)) {
            wp_send_json_error(['message' => __('نشست منقضی شده است.', 'ds-chat'), 'code' => 'invalid_nonce'], 403);
            return;
        }
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز', 'ds-chat'), 'code' => 'unauthorized'], 403);
            return;
        }

        $lead_id = isset($_POST['lead_id']) ? intval($_POST['lead_id']) : 0;
        if ($lead_id <= 0) {
            wp_send_json_error(['message' => __('شناسه نامعتبر', 'ds-chat')], 400);
            return;
        }

            // 1. Get Conversation History
            $conversation = $this->conv_manager->get_conversation_details($lead_id);
            if (!$conversation || empty($conversation['messages'])) {
                wp_send_json_error(['message' => __('مکالمه‌ای برای خلاصه‌سازی یافت نشد.', 'ds-chat')]);
            }

            // 2. Prepare Transcript
            $transcript = "";
            foreach (array_slice($conversation['messages'], -15) as $msg) { // Last 15 messages
                $role = ($msg['role'] === 'user') ? 'کاربر' : 'دستیار';
                $transcript .= "$role: " . strip_tags($msg['content']) . "\n";
            }

            // 3. Call AI for Summary
            if (!class_exists('DS_AI_Orchestrator')) {
                wp_send_json_error(['message' => 'AI Orchestrator missing']);
            }

            try {
                $orchestrator = new DS_AI_Orchestrator();
                // Use a fast model for summary
                $options = [
                    'provider' => 'gemini', // Or default
                    'model' => 'gemini-1.5-flash',
                    'temperature' => 0.3,
                    'max_tokens' => 200,
                    'system_prompt' => "تو یک دستیار مدیریتی هستی. متن زیر مکالمه پشتیبانی است. لطفاً یک خلاصه بسیار کوتاه (حداکثر ۳ خط) به زبان فارسی بنویس که شامل: ۱. مشکل/نیاز کاربر ۲. وضعیت فعلی (حل شده/نشده) باشد."
                ];
                
                $summary = $orchestrator->get_response("این متن مکالمه است:\n" . $transcript, [], $options);
                
                wp_send_json_success(['summary' => $summary]);

            } catch (Exception $e) {
                wp_send_json_error(['message' => 'خطای هوش مصنوعی: ' . $e->getMessage()]);
            }
        }

        private function insert_message($lead_id, $role, $content, $meta = null) {
            $conn = $this->db->get_connection();
            if (!$conn) return false;

            $conv_id = $this->conv_manager->get_or_create_conversation_id($lead_id);
            if (!$conv_id) return false;

            $table = $this->db->table('messages');
            $now = current_time('mysql');

            if ($conn instanceof wpdb) {
                return $conn->insert($table, [
                    'conversation_id' => $conv_id, 
                    'role' => $role, 
                    'content' => $content, 
                    'meta' => $meta, 
                    'created_at' => $now
                ]);
            } elseif ($conn instanceof mysqli) {
                $stmt = $conn->prepare("INSERT INTO {$table} (conversation_id, role, content, meta, created_at) VALUES (?, ?, ?, ?, ?)");
                if ($stmt) {
                    $stmt->bind_param("issss", $conv_id, $role, $content, $meta, $now);
                    $res = $stmt->execute();
                    $stmt->close();
                    return $res;
                }
            }
            return false;
        }

    public function get_inbox_stats() {
        $conn = $this->db->get_connection();
        $stats = ['total_active' => 0, 'human_takeover' => 0];
        
        if (!$conn) return $stats;

        $conv_table = $this->db->table('conversations');
        $date_limit = date('Y-m-d H:i:s', strtotime("-7 days"));

        if ($conn instanceof wpdb) {
            $stats['total_active'] = (int) $conn->get_var($conn->prepare("SELECT COUNT(id) FROM {$conv_table} WHERE updated_at >= %s AND status = 'active'", $date_limit));
            $stats['human_takeover'] = (int) $conn->get_var($conn->prepare("SELECT COUNT(id) FROM {$conv_table} WHERE human_takeover = 1 AND status = 'active'"));
        } elseif ($conn instanceof mysqli) {
            // FIX: استفاده از Prepared Statement برای جلوگیری از SQL Injection
            $stmt = $conn->prepare("SELECT COUNT(id) FROM {$conv_table} WHERE updated_at >= ? AND status = 'active'");
            if ($stmt) {
                $stmt->bind_param("s", $date_limit);
                $stmt->execute();
                $stmt->bind_result($count);
                $stmt->fetch();
                $stats['total_active'] = (int) $count;
                $stmt->close();
            }
            
            $stmt = $conn->prepare("SELECT COUNT(id) FROM {$conv_table} WHERE human_takeover = 1 AND status = 'active'");
            if ($stmt) {
                $stmt->execute();
                $stmt->bind_result($count);
                $stmt->fetch();
                $stats['human_takeover'] = (int) $count;
                $stmt->close();
            }
        }
        return $stats;
    }
    }
}