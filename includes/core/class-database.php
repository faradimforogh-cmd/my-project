<?php
/**
 * Database Management Class
 * Handles table creation and updates.
 * Fixed: Optimized run_alter_table to check for column existence before running ALTER command, resolving 'Duplicate column name' error.
 *
 * @package DeepSeek_Chat
 * @since 4.3.12
 * @path includes/core/class-database.php
 */

if (!defined('ABSPATH')) exit;

class DS_Database {

    private $wpdb;
    private $external_conn = null;
    private $settings;

    public function __construct() {
        global $wpdb;
        $this->wpdb = $wpdb;
        
        if (!class_exists('DS_Settings')) {
             $settings_path = defined('DS_CHAT_INCLUDES_PATH') ? DS_CHAT_INCLUDES_PATH . 'core/class-settings.php' : '';
             if (file_exists($settings_path)) {
                 require_once $settings_path;
             }
        }
        if (class_exists('DS_Settings')) {
            $this->settings = new DS_Settings();
        }
    }

    /**
     * Get database connection.
     */
    public function get_connection(&$error_message = null) {
        if (!$this->settings) {
            $error_message = __('تنظیمات بارگذاری نشده است.', 'ds-chat');
            return null;
        }

        $use_external = $this->settings->get('use_external_db');

        if ($use_external) {
            if ($this->external_conn === null) {
                 $this->external_conn = $this->connect_external_db($error_message);
            }
            return $this->external_conn;
        } else {
            $error_message = null;
            return $this->wpdb;
        }
    }

    private function connect_external_db(&$error_message = null) {
        $host = $this->settings->get('ds_db_host');
        $user = $this->settings->get('ds_db_user');
        $pass = $this->settings->get('ds_db_pass');
        $name = $this->settings->get('ds_db_name');

        if (empty($host) || empty($name) || empty($user)) {
             $error_message = __('اطلاعات دیتابیس خارجی در wp-config.php ناقص است.', 'ds-chat');
             error_log('DS Chat DB Error: ' . $error_message);
            return null;
        }

        mysqli_report(MYSQLI_REPORT_OFF);
        $port = null;
        if (strpos($host, ':') !== false) {
            list($host, $port) = explode(':', $host, 2);
            $port = (int)$port;
        }

        $conn = mysqli_connect($host, $user, $pass, $name, $port);

        if (!$conn) {
             $error_message = mysqli_connect_error();
             error_log('DS Chat External DB Connect Failed: ' . $error_message);
             return null;
        }

        $conn->set_charset('utf8mb4');
        return $conn;
    }

    public function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        $table_agents = $wpdb->prefix . 'ds_agents';
        $table_groups = $wpdb->prefix . 'ds_knowledge_groups';
        $table_files = $wpdb->prefix . 'ds_knowledge_files';
        $table_sources = $wpdb->prefix . 'ds_web_sources';

        $sql_agents = "CREATE TABLE IF NOT EXISTS $table_agents (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            description text,
            model_provider varchar(50) NOT NULL DEFAULT 'deepseek',
            model_name varchar(100) NOT NULL DEFAULT 'deepseek-chat',
            temperature decimal(3,2) DEFAULT 0.70,
            max_tokens int(11) DEFAULT 1500,
            system_prompt longtext,
            knowledge_group_ids text,
            conversation_starters text, 
            status varchar(20) DEFAULT 'active' NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP NOT NULL,
            PRIMARY KEY  (id),
            KEY idx_status (status)
        ) $charset_collate;";

        $sql_groups = "CREATE TABLE IF NOT EXISTS $table_groups (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            description text,
            icon varchar(100) DEFAULT 'dashicons-book',
            status varchar(20) DEFAULT 'active' NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP NOT NULL,
            PRIMARY KEY  (id),
            KEY idx_status (status)
        ) $charset_collate;";

        $sql_files = "CREATE TABLE IF NOT EXISTS $table_files (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            group_id bigint(20) DEFAULT NULL,
            folder varchar(100) DEFAULT NULL, 
            name varchar(255) NOT NULL,
            file_type varchar(100),
            file_path text,
            content longtext,
            char_count int(11) DEFAULT 0,
            status varchar(20) DEFAULT 'active' NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
            PRIMARY KEY  (id),
            KEY group_id (group_id),
            KEY folder_idx (folder),
            KEY idx_status (status),
            KEY idx_group_status (group_id, status),
            KEY idx_created (created_at)
        ) $charset_collate;";

        $sql_sources = "CREATE TABLE IF NOT EXISTS $table_sources (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            group_id bigint(20) DEFAULT NULL,
            url text NOT NULL,
            source_type varchar(50) DEFAULT 'url' NOT NULL,
            auto_sync tinyint(1) DEFAULT 0 NOT NULL,
            sync_frequency varchar(50) DEFAULT 'daily',
            last_synced datetime DEFAULT NULL,
            content longtext,
            char_count int(11) DEFAULT 0,
            status varchar(20) DEFAULT 'active' NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP NOT NULL,
            PRIMARY KEY  (id),
            KEY group_id (group_id),
            KEY idx_status (status)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_agents);
        dbDelta($sql_groups);
        dbDelta($sql_files);
        dbDelta($sql_sources);

        // Force check for 'folder' column (Self-Healing)
        $this->run_alter_table('knowledge_files', "ADD COLUMN folder varchar(100) DEFAULT NULL AFTER group_id");

        // --- Chat Tables ---
        $is_external = $this->settings && $this->settings->get('use_external_db');
        $conn = $this->get_connection($conn_err);

        if ($is_external && !$conn) {
            error_log("DS Chat Critical: Could not connect to External DB to create tables. Error: $conn_err");
            return;
        }

        $table_leads = $this->table('leads');
        $table_conv = $this->table('conversations');
        $table_msgs = $this->table('messages');

        $external_collate = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';
        $collate_to_use = $is_external ? $external_collate : $charset_collate;

        $sql_leads = "CREATE TABLE IF NOT EXISTS $table_leads (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            phone varchar(50) NOT NULL,
            email varchar(255) DEFAULT NULL,
            assigned_to bigint(20) DEFAULT NULL,
            agent_id bigint(20) DEFAULT NULL,
            status varchar(50) DEFAULT 'active' NOT NULL,
            date_created datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
            last_interaction datetime DEFAULT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY unique_phone (phone),
            KEY agent_id (agent_id),
            KEY idx_status (status)
        ) $collate_to_use;";

        $sql_conv = "CREATE TABLE IF NOT EXISTS $table_conv (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            lead_id bigint(20) NOT NULL,
            agent_id bigint(20) DEFAULT NULL,
            human_takeover tinyint(1) DEFAULT 0 NOT NULL,
            assigned_admin_id bigint(20) DEFAULT NULL,
            status varchar(50) DEFAULT 'active' NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY unique_lead (lead_id),
            KEY agent_id (agent_id),
            KEY idx_updated (updated_at),
            KEY idx_status_updated (status, updated_at),
            KEY idx_human_takeover (human_takeover, status)
        ) $collate_to_use;";

        $sql_msgs = "CREATE TABLE IF NOT EXISTS $table_msgs (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            conversation_id bigint(20) NOT NULL,
            role varchar(20) NOT NULL,
            content text NOT NULL,
            meta json DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
            PRIMARY KEY  (id),
            KEY conversation_id (conversation_id),
            KEY idx_conv_created (conversation_id, created_at),
            KEY idx_role (role)
        ) $collate_to_use;";

        if ($is_external && $conn instanceof mysqli) {
            $conn->query($sql_leads);
            $conn->query($sql_conv);
            $conn->query($sql_msgs);
        } else {
            dbDelta($sql_leads); 
            dbDelta($sql_conv);
            dbDelta($sql_msgs);
        }

        update_option('ds_chat_db_version', defined('DS_CHAT_VERSION') ? DS_CHAT_VERSION : '1.0.0');
    }
    
    /**
     * Runs ALTER TABLE command safely, checking for column existence first.
     * @param string $table_name The base table name (e.g., 'knowledge_files').
     * @param string $alter_sql The ALTER command (e.g., "ADD COLUMN folder...").
     * @return bool True on success or if column already exists, false on failure.
     */
    public function run_alter_table($table_name, $alter_sql) {
        global $wpdb;
        $full_table_name = $this->wpdb->prefix . 'ds_' . sanitize_key($table_name);
        
        // 1. Check if table exists
        if ($wpdb->get_var("SHOW TABLES LIKE '$full_table_name'") != $full_table_name) {
             error_log("DS DB Alter Error: Table {$full_table_name} does not exist.");
             return false;
        }

        // 2. Check if column already exists (specific for 'ADD COLUMN')
        if (strpos($alter_sql, 'ADD COLUMN') !== false) {
             $column_name = explode(' ', trim(str_replace('ADD COLUMN', '', $alter_sql)))[0];
             $column_exists = $wpdb->get_var("SHOW COLUMNS FROM {$full_table_name} LIKE '{$column_name}'");
             if ($column_exists) {
                 // Column exists, no need to run ALTER TABLE and risk duplicate error
                 return true; 
             }
        }

        // 3. Execute the ALTER command and capture errors
        // Escape table name and alter SQL for security
        $escaped_table_name = esc_sql($full_table_name);
        // Note: ALTER SQL commands cannot use prepare(), so we validate and escape carefully
        // Only allow safe ALTER operations (ADD COLUMN, MODIFY COLUMN, etc.)
        $safe_alter_patterns = ['ADD COLUMN', 'MODIFY COLUMN', 'CHANGE COLUMN', 'DROP COLUMN', 'ADD INDEX', 'DROP INDEX'];
        $is_safe = false;
        foreach ($safe_alter_patterns as $pattern) {
            if (stripos($alter_sql, $pattern) !== false) {
                $is_safe = true;
                break;
            }
        }
        
        if (!$is_safe) {
            error_log("DS DB Alter: Unsafe ALTER command detected: $alter_sql");
            return false;
        }
        
        // Escape column names and values in ALTER SQL
        $escaped_alter_sql = esc_sql($alter_sql);
        $result = $wpdb->query("ALTER TABLE `{$escaped_table_name}` {$escaped_alter_sql}");
        
        if ($result === false) {
             if ($wpdb->last_error && strpos($wpdb->last_error, 'Duplicate column name') !== false) {
                 return true; // Already handled by step 2, but belt and suspenders
             }
             error_log("DS DB Alter Failed on {$full_table_name}. Error: " . $wpdb->last_error);
             return false;
        }
        return true;
    }

    public function table($name) {
        $prefix = $this->wpdb->prefix . 'ds_';
        
        if ($this->settings && $this->settings->get('use_external_db')) {
            $external_tables = ['leads', 'conversations', 'messages'];
            if (in_array($name, $external_tables)) {
                $prefix = 'ds_';
            }
        }
        return $prefix . sanitize_key($name);
    }

    public function __destruct() {
        if ($this->external_conn instanceof mysqli) {
             @$this->external_conn->close();
        }
    }
}