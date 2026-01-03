<?php
/**
 * Conversation Manager Class
 * Manages conversations and chat history supporting both WPDB and External MySQLi.
 *
 * @package DeepSeek_Chat
 * @since 4.0.0
 * @path includes/class-conversation-manager.php
 */

if (!defined('ABSPATH')) exit;

class DS_Conversation_Manager {

    private $db;

    public function __construct() {
        // Initialize DB helper
        if (class_exists('DS_Database')) {
            $this->db = new DS_Database();
        }
    }

    /**
     * AJAX: Get conversation details
     */
    public function ajax_get_conversation_details() {
        check_ajax_referer('ds_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) { 
            wp_send_json_error(['message' => __('دسترسی غیرمجاز', 'ds-chat')]); 
        }

        $lead_id = isset($_POST['lead_id']) ? intval($_POST['lead_id']) : 0;
        if ($lead_id <= 0) { 
            wp_send_json_error(['message' => __('شناسه نامعتبر است', 'ds-chat')]); 
        }

        $details = $this->get_conversation_details($lead_id);

        if ($details) {
            wp_send_json_success($details);
        } else {
            wp_send_json_error(['message' => __('کاربر یافت نشد یا مکالمه‌ای ندارد', 'ds-chat')], 404);
        }
    }

    /**
     * Delete all data related to a lead (Lead entry, Conversation, Messages).
     * NEW METHOD: Handles complete deletion logic.
     */
    public function delete_lead_data($lead_id) {
        $conn = $this->get_db_connection();
        if (!$conn) return false;

        $leads_table = $this->db->table('leads');
        $conv_table = $this->db->table('conversations');
        $msgs_table = $this->db->table('messages');

        // 1. Get Conversation ID associated with this lead
        $conv_id = null;
        if ($conn instanceof wpdb) {
            $conv_id = $conn->get_var($conn->prepare("SELECT id FROM {$conv_table} WHERE lead_id = %d", $lead_id));
        } elseif ($conn instanceof mysqli) {
            $stmt = $conn->prepare("SELECT id FROM {$conv_table} WHERE lead_id = ?");
            if ($stmt) {
                $stmt->bind_param("i", $lead_id); $stmt->execute();
                $stmt->bind_result($conv_id); $stmt->fetch(); $stmt->close();
            }
        }

        // 2. Delete Messages & Conversation Record
        if ($conv_id) {
            if ($conn instanceof wpdb) {
                $conn->delete($msgs_table, ['conversation_id' => $conv_id]);
                $conn->delete($conv_table, ['id' => $conv_id]);
            } elseif ($conn instanceof mysqli) {
                $conn->query("DELETE FROM {$msgs_table} WHERE conversation_id = " . (int)$conv_id);
                $conn->query("DELETE FROM {$conv_table} WHERE id = " . (int)$conv_id);
            }
        }

        // 3. Delete Lead Record
        if ($conn instanceof wpdb) {
            return $conn->delete($leads_table, ['id' => $lead_id]);
        } elseif ($conn instanceof mysqli) {
            return $conn->query("DELETE FROM {$leads_table} WHERE id = $lead_id");
        }
        
        return false;
    }

    /**
     * Get active conversations list for Shared Inbox.
     */
    public function get_active_conversations() {
        $conn = $this->get_db_connection();
        if (!$conn) return [];

        $leads_table = $this->db->table('leads');
        $conv_table = $this->db->table('conversations');
        $messages_table = $this->db->table('messages');

        $query = "
            SELECT 
                l.id AS lead_id,
                l.name,
                l.phone,
                c.id AS conversation_id,
                c.agent_id,
                c.human_takeover,
                c.updated_at AS last_update,
                (SELECT content FROM {$messages_table} WHERE conversation_id = c.id ORDER BY created_at DESC LIMIT 1) AS last_message
            FROM {$leads_table} l
            JOIN {$conv_table} c ON l.id = c.lead_id
            WHERE l.status = 'active' AND c.status = 'active'
            ORDER BY c.updated_at DESC
            LIMIT 50
        ";

        if ($conn instanceof wpdb) {
            return $conn->get_results($query, ARRAY_A) ?: [];
        } elseif ($conn instanceof mysqli) {
            $result = $conn->query($query);
            $data = [];
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $data[] = $row;
                }
            }
            return $data;
        }
        return [];
    }

    public function get_conversation_details($lead_id) {
        $conn = $this->get_db_connection();
        if (!$conn) return null;

        $leads_table = $this->db->table('leads');
        $conv_table = $this->db->table('conversations');
        $messages_table = $this->db->table('messages');

        $lead = null;
        $conversation_row = null;
        $messages = [];

        // 1. Get Lead
        if ($conn instanceof wpdb) {
            $lead = $conn->get_row($conn->prepare("SELECT * FROM {$leads_table} WHERE id = %d", $lead_id), ARRAY_A);
        } elseif ($conn instanceof mysqli) {
            $stmt = $conn->prepare("SELECT * FROM {$leads_table} WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param("i", $lead_id); $stmt->execute();
                $res = $stmt->get_result(); $lead = $res->fetch_assoc(); $stmt->close();
            }
        }

        if (!$lead) return null;

        // 2. Get Conversation
        if ($conn instanceof wpdb) {
            $conversation_row = $conn->get_row($conn->prepare("SELECT * FROM {$conv_table} WHERE lead_id = %d", $lead_id), ARRAY_A);
        } elseif ($conn instanceof mysqli) {
            $stmt = $conn->prepare("SELECT * FROM {$conv_table} WHERE lead_id = ?");
            if ($stmt) {
                $stmt->bind_param("i", $lead_id); $stmt->execute();
                $res = $stmt->get_result(); $conversation_row = $res->fetch_assoc(); $stmt->close();
            }
        }

        // 3. Get Messages
        $conversation_id = $conversation_row['id'] ?? null;
        if ($conversation_id) {
            if ($conn instanceof wpdb) {
                $raw_messages = $conn->get_results($conn->prepare("SELECT role, content, meta, created_at FROM {$messages_table} WHERE conversation_id = %d ORDER BY created_at ASC", $conversation_id), ARRAY_A);
            } elseif ($conn instanceof mysqli) {
                $stmt = $conn->prepare("SELECT role, content, meta, created_at FROM {$messages_table} WHERE conversation_id = ? ORDER BY created_at ASC");
                if ($stmt) {
                    $stmt->bind_param("i", $conversation_id); $stmt->execute();
                    $res = $stmt->get_result();
                    while ($row = $res->fetch_assoc()) { $raw_messages[] = $row; }
                    $stmt->close();
                }
            }

            if (!empty($raw_messages)) {
                foreach ($raw_messages as $msg) {
                    $formatted_msg = [
                        'role' => $msg['role'],
                        'content' => $msg['content'],
                        'timestamp' => $msg['created_at']
                    ];
                    $meta = json_decode($msg['meta'] ?? '{}', true);
                    if ($msg['role'] === 'admin' && isset($meta['admin_name'])) {
                        $formatted_msg['admin_name'] = $meta['admin_name'];
                    }
                    $messages[] = $formatted_msg;
                }
            }
        }

        return [
            'lead' => $lead,
            'conversation' => [
                'id' => $conversation_id,
                'human_takeover' => (int) ($conversation_row['human_takeover'] ?? 0),
                'agent_id' => isset($conversation_row['agent_id']) ? (int) $conversation_row['agent_id'] : ($lead['agent_id'] ?? null)
            ],
            'messages' => $messages
        ];
    }
    
    /**
     * Alias for get_conversation_details
     * @param int $lead_id
     * @return array|null
     */
    public function get_conversation_by_lead_id($lead_id) {
        return $this->get_conversation_details($lead_id);
    }

    public function get_or_create_conversation_id($lead_id, $agent_id = null) {
        $conn = $this->get_db_connection();
        if (!$conn) return false;

        $conv_table = $this->db->table('conversations');
        $conversation_id = null;

        // Check existing
        if ($conn instanceof wpdb) {
            $conversation_id = $conn->get_var($conn->prepare("SELECT id FROM {$conv_table} WHERE lead_id = %d", $lead_id));
        } elseif ($conn instanceof mysqli) {
            $stmt = $conn->prepare("SELECT id FROM {$conv_table} WHERE lead_id = ?");
            if ($stmt) {
                $stmt->bind_param("i", $lead_id); $stmt->execute();
                $stmt->bind_result($conversation_id); $stmt->fetch(); $stmt->close();
            }
        }

        if ($conversation_id) return (int) $conversation_id;

        // Create new
        if ($agent_id === null && class_exists('DS_Settings')) {
            $settings = new DS_Settings();
            $agent_id = $settings->get('default_agent_id', null);
        }

        $data = [
            'lead_id' => $lead_id,
            'agent_id' => $agent_id,
            'status' => 'active',
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ];

        if ($conn instanceof wpdb) {
            $inserted = $conn->insert($conv_table, $data, ['%d', '%d', '%s', '%s', '%s']);
            return $inserted ? (int) $conn->insert_id : false;
        } elseif ($conn instanceof mysqli) {
            $stmt = $conn->prepare("INSERT INTO {$conv_table} (lead_id, agent_id, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("iisss", $data['lead_id'], $data['agent_id'], $data['status'], $data['created_at'], $data['updated_at']);
                $res = $stmt->execute();
                $new_id = $conn->insert_id;
                $stmt->close();
                return $res ? (int) $new_id : false;
            }
        }
        return false;
    }

    public function save_turn($lead_id, $user_message, $ai_response, $agent_id = null) {
        $conn = $this->get_db_connection();
        if (!$conn) return false;

        $conversation_id = $this->get_or_create_conversation_id($lead_id, $agent_id);
        if (!$conversation_id) return false;

        $messages_table = $this->db->table('messages');
        $now = current_time('mysql');

        if ($conn instanceof wpdb) {
            $conn->insert($messages_table, ['conversation_id' => $conversation_id, 'role' => 'user', 'content' => $user_message, 'created_at' => $now]);
            $conn->insert($messages_table, ['conversation_id' => $conversation_id, 'role' => 'assistant', 'content' => $ai_response, 'created_at' => $now]);
        } elseif ($conn instanceof mysqli) {
            $stmt = $conn->prepare("INSERT INTO {$messages_table} (conversation_id, role, content, created_at) VALUES (?, ?, ?, ?)");
            if ($stmt) {
                $role_user = 'user';
                $stmt->bind_param("isss", $conversation_id, $role_user, $user_message, $now);
                $stmt->execute();
                
                $role_asst = 'assistant';
                $stmt->bind_param("isss", $conversation_id, $role_asst, $ai_response, $now);
                $stmt->execute();
                $stmt->close();
            }
        }

        $this->update_conversation_timestamp($conversation_id);
        return true;
    }

    public function set_human_takeover($lead_id, $status = true) {
        $conn = $this->get_db_connection();
        if (!$conn) return false;

        $conv_table = $this->db->table('conversations');
        $conv_id = $this->get_or_create_conversation_id($lead_id);
        if (!$conv_id) return false;

        $takeover = $status ? 1 : 0;
        $admin_id = $status ? get_current_user_id() : null;
        $now = current_time('mysql');

        if ($conn instanceof wpdb) {
            return $conn->update($conv_table, ['human_takeover' => $takeover, 'assigned_admin_id' => $admin_id, 'updated_at' => $now], ['id' => $conv_id]);
        } elseif ($conn instanceof mysqli) {
            $stmt = $conn->prepare("UPDATE {$conv_table} SET human_takeover = ?, assigned_admin_id = ?, updated_at = ? WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param("iisi", $takeover, $admin_id, $now, $conv_id);
                $res = $stmt->execute();
                $stmt->close();
                return $res;
            }
        }
        return false;
    }

    public function has_human_takeover($lead_id) {
        $conn = $this->get_db_connection();
        if (!$conn) return false;

        $conv_table = $this->db->table('conversations');
        $status = 0;

        if ($conn instanceof wpdb) {
            $status = $conn->get_var($conn->prepare("SELECT human_takeover FROM {$conv_table} WHERE lead_id = %d", $lead_id));
        } elseif ($conn instanceof mysqli) {
            $stmt = $conn->prepare("SELECT human_takeover FROM {$conv_table} WHERE lead_id = ?");
            if ($stmt) {
                $stmt->bind_param("i", $lead_id); $stmt->execute();
                $stmt->bind_result($status); $stmt->fetch(); $stmt->close();
            }
        }
        return (int)$status === 1;
    }

    private function update_conversation_timestamp($conversation_id) {
        $conn = $this->get_db_connection();
        if (!$conn) return;
        
        $conv_table = $this->db->table('conversations');
        $now = current_time('mysql');

        if ($conn instanceof wpdb) {
            $conn->update($conv_table, ['updated_at' => $now], ['id' => $conversation_id]);
        } elseif ($conn instanceof mysqli) {
            $stmt = $conn->prepare("UPDATE {$conv_table} SET updated_at = ? WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param("si", $now, $conversation_id);
                $stmt->execute(); $stmt->close();
            }
        }
    }

    private function get_db_connection() {
        if (!$this->db) $this->db = new DS_Database();
        return $this->db->get_connection();
    }
}