<?php
/**
 * Analytics Manager Class
 * Handles analytics data collection, storage, and retrieval
 *
 * @package DeepSeek_Chat
 * @since 5.1.0
 */

if (!defined('ABSPATH')) exit;

class DS_Analytics_Manager {

    private static $instance = null;
    private $table_name;

    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'ds_analytics';
        $this->init_hooks();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_action('ds_chat_message_sent', [$this, 'track_message'], 10, 3);
        add_action('ds_lead_created', [$this, 'track_lead'], 10, 2);
        add_action('ds_conversation_started', [$this, 'track_conversation_start'], 10, 1);
        add_action('ds_conversation_ended', [$this, 'track_conversation_end'], 10, 2);
    }

    /**
     * Create analytics table
     */
    public function create_table() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS {$this->table_name} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            event_type varchar(50) NOT NULL,
            event_data longtext,
            user_id bigint(20) UNSIGNED DEFAULT NULL,
            lead_id bigint(20) UNSIGNED DEFAULT NULL,
            conversation_id bigint(20) UNSIGNED DEFAULT NULL,
            agent_id bigint(20) UNSIGNED DEFAULT NULL,
            ip_address varchar(45) DEFAULT NULL,
            user_agent text,
            language varchar(10) DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY event_type (event_type),
            KEY created_at (created_at),
            KEY user_id (user_id),
            KEY lead_id (lead_id),
            KEY conversation_id (conversation_id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    /**
     * Track an event
     */
    public function track_event(string $event_type, array $data = []): bool {
        global $wpdb;

        $insert_data = [
            'event_type' => sanitize_text_field($event_type),
            'event_data' => json_encode($data),
            'user_id' => get_current_user_id() ?: null,
            'ip_address' => DS_Security_Helper::get_user_ip(),
            'user_agent' => sanitize_text_field($_SERVER['HTTP_USER_AGENT'] ?? ''),
            'language' => $this->get_user_language(),
            'created_at' => current_time('mysql'),
        ];

        // Add optional IDs
        if (isset($data['lead_id'])) {
            $insert_data['lead_id'] = absint($data['lead_id']);
        }
        if (isset($data['conversation_id'])) {
            $insert_data['conversation_id'] = absint($data['conversation_id']);
        }
        if (isset($data['agent_id'])) {
            $insert_data['agent_id'] = absint($data['agent_id']);
        }

        // Build format array dynamically
        $formats = [
            'event_type' => '%s',
            'event_data' => '%s',
            'user_id' => '%d',
            'ip_address' => '%s',
            'user_agent' => '%s',
            'language' => '%s',
            'created_at' => '%s',
            'lead_id' => '%d',
            'conversation_id' => '%d',
            'agent_id' => '%d',
        ];

        $format_array = [];
        foreach ($insert_data as $key => $value) {
            $format_array[] = $formats[$key] ?? '%s';
        }

        $result = $wpdb->insert(
            $this->table_name,
            $insert_data,
            $format_array
        );

        return $result !== false;
    }

    /**
     * Track message sent
     */
    public function track_message(string $message, string $role, int $conversation_id): void {
        $this->track_event('message_sent', [
            'message' => $message,
            'role' => $role,
            'conversation_id' => $conversation_id,
            'message_length' => strlen($message),
        ]);
    }

    /**
     * Track lead created
     */
    public function track_lead(int $lead_id, array $lead_data): void {
        $this->track_event('lead_created', [
            'lead_id' => $lead_id,
            'name' => $lead_data['name'] ?? '',
            'phone' => $lead_data['phone'] ?? '',
        ]);
    }

    /**
     * Track conversation start
     */
    public function track_conversation_start(int $conversation_id): void {
        $this->track_event('conversation_started', [
            'conversation_id' => $conversation_id,
        ]);
    }

    /**
     * Track conversation end
     */
    public function track_conversation_end(int $conversation_id, int $message_count): void {
        $this->track_event('conversation_ended', [
            'conversation_id' => $conversation_id,
            'message_count' => $message_count,
            'duration' => $this->calculate_conversation_duration($conversation_id),
        ]);
    }

    /**
     * Calculate conversation duration
     */
    private function calculate_conversation_duration(int $conversation_id): int {
        global $wpdb;
        
        $start = $wpdb->get_var($wpdb->prepare(
            "SELECT MIN(created_at) FROM {$this->table_name} 
            WHERE conversation_id = %d AND event_type = 'message_sent'",
            $conversation_id
        ));
        
        if (!$start) {
            return 0;
        }

        $end = current_time('mysql');
        return strtotime($end) - strtotime($start);
    }

    /**
     * Get user language
     */
    private function get_user_language(): string {
        if (isset($_COOKIE['ds_chat_lang'])) {
            return sanitize_text_field($_COOKIE['ds_chat_lang']);
        }
        return 'en';
    }

    /**
     * Get statistics
     */
    public function get_stats(array $filters = []): array {
        global $wpdb;

        $where = ['1=1'];
        $params = [];

        // Date range
        if (!empty($filters['start_date'])) {
            $where[] = "created_at >= %s";
            $params[] = $filters['start_date'];
        }
        if (!empty($filters['end_date'])) {
            $where[] = "created_at <= %s";
            $params[] = $filters['end_date'];
        }

        // Event type
        if (!empty($filters['event_type'])) {
            $where[] = "event_type = %s";
            $params[] = $filters['event_type'];
        }

        $where_clause = implode(' AND ', $where);
        $query = "SELECT * FROM {$this->table_name} WHERE {$where_clause} ORDER BY created_at DESC";

        if (!empty($params)) {
            $query = $wpdb->prepare($query, $params);
        }

        return $wpdb->get_results($query, ARRAY_A);
    }

    /**
     * Get conversation metrics
     */
    public function get_conversation_metrics(string $period = '7d'): array {
        global $wpdb;

        $date_range = $this->get_date_range($period);
        
        // First, get conversation stats
        $conv_stats = $wpdb->get_results($wpdb->prepare(
            "SELECT 
                conversation_id,
                COUNT(*) as message_count,
                TIMESTAMPDIFF(SECOND, MIN(created_at), MAX(created_at)) as duration
            FROM {$this->table_name}
            WHERE event_type = 'message_sent' 
            AND created_at >= %s
            AND conversation_id IS NOT NULL
            GROUP BY conversation_id",
            $date_range['start']
        ), ARRAY_A);

        $total_conversations = count($conv_stats);
        $total_messages = array_sum(array_column($conv_stats, 'message_count'));
        $avg_messages = $total_conversations > 0 ? $total_messages / $total_conversations : 0;
        $durations = array_filter(array_column($conv_stats, 'duration'), function($d) { return $d > 0; });
        $avg_duration = !empty($durations) ? array_sum($durations) / count($durations) : 0;

        return [
            'total_conversations' => (int)$total_conversations,
            'total_messages' => (int)$total_messages,
            'avg_messages' => round((float)$avg_messages, 1),
            'avg_duration' => (int)$avg_duration,
        ];
    }

    /**
     * Get lead metrics
     */
    public function get_lead_metrics(string $period = '7d'): array {
        global $wpdb;

        $date_range = $this->get_date_range($period);
        
        $total = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->table_name} 
            WHERE event_type = 'lead_created' AND created_at >= %s",
            $date_range['start']
        ));

        return [
            'total_leads' => (int)$total,
            'conversion_rate' => $this->calculate_conversion_rate($date_range),
        ];
    }

    /**
     * Get message trends (for charts)
     */
    public function get_message_trends(string $period = '7d', string $group_by = 'day'): array {
        global $wpdb;

        $date_range = $this->get_date_range($period);
        $format = $group_by === 'hour' ? '%Y-%m-%d %H:00:00' : '%Y-%m-%d';
        
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT 
                DATE_FORMAT(created_at, %s) as date,
                COUNT(*) as count,
                COUNT(DISTINCT conversation_id) as conversations
            FROM {$this->table_name}
            WHERE event_type = 'message_sent' 
            AND created_at >= %s
            GROUP BY DATE_FORMAT(created_at, %s)
            ORDER BY date ASC",
            $format,
            $date_range['start'],
            $format
        ), ARRAY_A);

        return $results;
    }

    /**
     * Get language distribution
     */
    public function get_language_distribution(string $period = '7d'): array {
        global $wpdb;

        $date_range = $this->get_date_range($period);
        
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT 
                language,
                COUNT(*) as count,
                COUNT(DISTINCT lead_id) as unique_users
            FROM {$this->table_name}
            WHERE created_at >= %s
            AND language IS NOT NULL
            GROUP BY language
            ORDER BY count DESC",
            $date_range['start']
        ), ARRAY_A);

        return $results;
    }

    /**
     * Get top agents
     */
    public function get_top_agents(string $period = '7d', int $limit = 10): array {
        global $wpdb;

        $date_range = $this->get_date_range($period);
        
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT 
                agent_id,
                COUNT(*) as message_count,
                COUNT(DISTINCT conversation_id) as conversations
            FROM {$this->table_name}
            WHERE event_type = 'message_sent'
            AND agent_id IS NOT NULL
            AND created_at >= %s
            GROUP BY agent_id
            ORDER BY message_count DESC
            LIMIT %d",
            $date_range['start'],
            $limit
        ), ARRAY_A);

        return $results;
    }

    /**
     * Get date range for period
     */
    private function get_date_range(string $period): array {
        $end = current_time('mysql');
        
        switch ($period) {
            case '1d':
                $start = date('Y-m-d H:i:s', strtotime('-1 day'));
                break;
            case '7d':
                $start = date('Y-m-d H:i:s', strtotime('-7 days'));
                break;
            case '30d':
                $start = date('Y-m-d H:i:s', strtotime('-30 days'));
                break;
            case '90d':
                $start = date('Y-m-d H:i:s', strtotime('-90 days'));
                break;
            case '1y':
                $start = date('Y-m-d H:i:s', strtotime('-1 year'));
                break;
            default:
                $start = date('Y-m-d H:i:s', strtotime('-7 days'));
        }

        return ['start' => $start, 'end' => $end];
    }

    /**
     * Calculate conversion rate
     */
    private function calculate_conversion_rate(array $date_range): float {
        global $wpdb;

        $leads = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT lead_id) FROM {$this->table_name} 
            WHERE event_type = 'lead_created' AND created_at >= %s",
            $date_range['start']
        ));

        $conversations = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT conversation_id) FROM {$this->table_name} 
            WHERE event_type = 'conversation_started' AND created_at >= %s",
            $date_range['start']
        ));

        if ($leads == 0) {
            return 0;
        }

        return round(($conversations / $leads) * 100, 2);
    }

    /**
     * Clean old analytics data
     */
    public function clean_old_data(int $days = 365): int {
        global $wpdb;

        $date_limit = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        
        return $wpdb->query($wpdb->prepare(
            "DELETE FROM {$this->table_name} WHERE created_at < %s",
            $date_limit
        ));
    }
}

