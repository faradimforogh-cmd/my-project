<?php
/**
 * Error Handler Class
 * Centralized error handling and logging
 *
 * @package DeepSeek_Chat
 * @since 4.5.0
 * @path includes/class-error-handler.php
 */

if (!defined('ABSPATH')) exit;

class DS_Error_Handler {

    /**
     * Log levels
     */
    const LEVEL_DEBUG = 'DEBUG';
    const LEVEL_INFO = 'INFO';
    const LEVEL_WARNING = 'WARNING';
    const LEVEL_ERROR = 'ERROR';
    const LEVEL_CRITICAL = 'CRITICAL';

    /**
     * Log an error message
     * 
     * @param string $message Error message
     * @param string $level Log level
     * @param array $context Additional context
     * @return void
     */
    public static function log(string $message, string $level = self::LEVEL_ERROR, array $context = []): void {
        // Check if debug mode is enabled
        if (!self::is_debug_enabled() && $level === self::LEVEL_DEBUG) {
            return;
        }

        $log_entry = self::format_log_entry($message, $level, $context);
        error_log($log_entry);

        // Store critical errors in database for admin review
        if ($level === self::LEVEL_CRITICAL) {
            self::store_critical_error($message, $context);
        }
    }

    /**
     * Log debug message
     * 
     * @param string $message Debug message
     * @param array $context Additional context
     * @return void
     */
    public static function debug(string $message, array $context = []): void {
        self::log($message, self::LEVEL_DEBUG, $context);
    }

    /**
     * Log info message
     * 
     * @param string $message Info message
     * @param array $context Additional context
     * @return void
     */
    public static function info(string $message, array $context = []): void {
        self::log($message, self::LEVEL_INFO, $context);
    }

    /**
     * Log warning message
     * 
     * @param string $message Warning message
     * @param array $context Additional context
     * @return void
     */
    public static function warning(string $message, array $context = []): void {
        self::log($message, self::LEVEL_WARNING, $context);
    }

    /**
     * Log error message
     * 
     * @param string $message Error message
     * @param array $context Additional context
     * @return void
     */
    public static function error(string $message, array $context = []): void {
        self::log($message, self::LEVEL_ERROR, $context);
    }

    /**
     * Log critical error
     * 
     * @param string $message Critical error message
     * @param array $context Additional context
     * @return void
     */
    public static function critical(string $message, array $context = []): void {
        self::log($message, self::LEVEL_CRITICAL, $context);
    }

    /**
     * Format log entry
     * 
     * @param string $message Log message
     * @param string $level Log level
     * @param array $context Additional context
     * @return string Formatted log entry
     */
    private static function format_log_entry(string $message, string $level, array $context): string {
        $timestamp = current_time('mysql');
        $user_id = get_current_user_id();
        $ip = DS_Security_Helper::get_user_ip();

        $context_str = !empty($context) ? ' | Context: ' . json_encode($context) : '';

        return sprintf(
            '[DS Chat] [%s] [%s] User: %d | IP: %s | %s%s',
            $timestamp,
            $level,
            $user_id,
            $ip,
            $message,
            $context_str
        );
    }

    /**
     * Check if debug mode is enabled
     * 
     * @return bool
     */
    private static function is_debug_enabled(): bool {
        return defined('DS_CHAT_DEBUG') && DS_CHAT_DEBUG === true;
    }

    /**
     * Store critical errors in database
     * 
     * @param string $message Error message
     * @param array $context Error context
     * @return void
     */
    private static function store_critical_error(string $message, array $context): void {
        try {
            $db = new DS_Database();
            $conn = $db->get_connection($error);

            if (!$conn) {
                return;
            }

            $table = $db->table('error_logs');

            // Create table if not exists
            self::maybe_create_error_log_table($db, $conn);

            $error_data = [
                'message' => $message,
                'context' => json_encode($context),
                'user_id' => get_current_user_id(),
                'ip_address' => DS_Security_Helper::get_user_ip(),
                'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field($_SERVER['HTTP_USER_AGENT']) : '',
                'created_at' => current_time('mysql')
            ];

            if ($conn instanceof wpdb) {
                $conn->insert($table, $error_data);
            } elseif ($conn instanceof mysqli) {
                $stmt = $conn->prepare(
                    "INSERT INTO {$table} (message, context, user_id, ip_address, user_agent, created_at) VALUES (?, ?, ?, ?, ?, ?)"
                );
                $stmt->bind_param(
                    "ssisss",
                    $error_data['message'],
                    $error_data['context'],
                    $error_data['user_id'],
                    $error_data['ip_address'],
                    $error_data['user_agent'],
                    $error_data['created_at']
                );
                $stmt->execute();
                $stmt->close();
            }
        } catch (Exception $e) {
            // Fail silently to avoid infinite loop
            error_log('DS Error Handler: Failed to store critical error - ' . $e->getMessage());
        }
    }

    /**
     * Create error log table if not exists
     * 
     * @param DS_Database $db Database instance
     * @param wpdb|mysqli $conn Database connection
     * @return void
     */
    private static function maybe_create_error_log_table(DS_Database $db, $conn): void {
        $table = $db->table('error_logs');

        if ($conn instanceof wpdb) {
            $charset_collate = $conn->get_charset_collate();

            $sql = "CREATE TABLE IF NOT EXISTS {$table} (
                id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                message text NOT NULL,
                context longtext DEFAULT NULL,
                user_id bigint(20) UNSIGNED DEFAULT 0,
                ip_address varchar(45) DEFAULT NULL,
                user_agent text DEFAULT NULL,
                created_at datetime DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_created_at (created_at),
                KEY idx_user_id (user_id)
            ) {$charset_collate};";

            require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
            dbDelta($sql);
        } elseif ($conn instanceof mysqli) {
            $sql = "CREATE TABLE IF NOT EXISTS {$table} (
                id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                message text NOT NULL,
                context longtext DEFAULT NULL,
                user_id bigint(20) UNSIGNED DEFAULT 0,
                ip_address varchar(45) DEFAULT NULL,
                user_agent text DEFAULT NULL,
                created_at datetime DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_created_at (created_at),
                KEY idx_user_id (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

            $conn->query($sql);
        }
    }

    /**
     * Handle exception and log it
     * 
     * @param Exception $exception Exception to handle
     * @param string $context_message Additional context message
     * @return void
     */
    public static function handle_exception(Exception $exception, string $context_message = ''): void {
        $message = $context_message ? $context_message . ': ' : '';
        $message .= $exception->getMessage();

        $context = [
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString()
        ];

        self::critical($message, $context);
    }

    /**
     * Get recent error logs from database
     * 
     * @param int $limit Number of logs to retrieve
     * @return array Array of error logs
     */
    public static function get_recent_errors(int $limit = 50): array {
        try {
            $db = new DS_Database();
            $conn = $db->get_connection($error);

            if (!$conn) {
                return [];
            }

            $table = $db->table('error_logs');

            if ($conn instanceof wpdb) {
                return $conn->get_results(
                    $conn->prepare(
                        "SELECT * FROM {$table} ORDER BY created_at DESC LIMIT %d",
                        $limit
                    ),
                    ARRAY_A
                );
            } elseif ($conn instanceof mysqli) {
                $stmt = $conn->prepare("SELECT * FROM {$table} ORDER BY created_at DESC LIMIT ?");
                $stmt->bind_param("i", $limit);
                $stmt->execute();
                $result = $stmt->get_result();
                $errors = $result->fetch_all(MYSQLI_ASSOC);
                $stmt->close();
                return $errors;
            }
        } catch (Exception $e) {
            error_log('DS Error Handler: Failed to retrieve errors - ' . $e->getMessage());
        }

        return [];
    }

    /**
     * Clear old error logs (older than specified days)
     * 
     * @param int $days Number of days to keep
     * @return bool True on success
     */
    public static function clear_old_errors(int $days = 30): bool {
        try {
            $db = new DS_Database();
            $conn = $db->get_connection($error);

            if (!$conn) {
                return false;
            }

            $table = $db->table('error_logs');
            $date_limit = date('Y-m-d H:i:s', strtotime("-{$days} days"));

            if ($conn instanceof wpdb) {
                return $conn->query(
                    $conn->prepare("DELETE FROM {$table} WHERE created_at < %s", $date_limit)
                ) !== false;
            } elseif ($conn instanceof mysqli) {
                $stmt = $conn->prepare("DELETE FROM {$table} WHERE created_at < ?");
                $stmt->bind_param("s", $date_limit);
                $success = $stmt->execute();
                $stmt->close();
                return $success;
            }
        } catch (Exception $e) {
            error_log('DS Error Handler: Failed to clear old errors - ' . $e->getMessage());
        }

        return false;
    }
}

