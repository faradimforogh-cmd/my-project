<?php
/**
 * Security Helper Class
 * Centralized security functions for validation, sanitization, and protection
 *
 * @package DeepSeek_Chat
 * @since 4.3.0
 * @path includes/class-security-helper.php
 */

if (!defined('ABSPATH')) exit;

class DS_Security_Helper {

    /**
     * Validate and sanitize phone number (Iranian format)
     * 
     * @param string $phone Phone number to validate
     * @return string|false Sanitized phone or false if invalid
     */
    public static function validate_phone($phone) {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Iranian mobile format: 09XXXXXXXXX
        if (preg_match('/^09\d{9}$/', $phone)) {
            return $phone;
        }
        
        return false;
    }

    /**
     * Sanitize and validate email
     * 
     * @param string $email Email to validate
     * @return string|false Sanitized email or false if invalid
     */
    public static function validate_email($email) {
        $email = sanitize_email($email);
        
        if (is_email($email)) {
            return $email;
        }
        
        return false;
    }

    /**
     * Sanitize text input (removes HTML, scripts, etc.)
     * 
     * @param string $text Text to sanitize
     * @return string Sanitized text
     */
    public static function sanitize_text($text) {
        return sanitize_text_field(wp_unslash($text));
    }

    /**
     * Sanitize textarea input
     * 
     * @param string $text Textarea content
     * @return string Sanitized content
     */
    public static function sanitize_textarea($text) {
        return sanitize_textarea_field(wp_unslash($text));
    }

    /**
     * Sanitize HTML content (allows safe HTML tags)
     * 
     * @param string $html HTML content
     * @return string Sanitized HTML
     */
    public static function sanitize_html($html) {
        return wp_kses_post(wp_unslash($html));
    }

    /**
     * Validate integer ID
     * 
     * @param mixed $id ID to validate
     * @param int $min Minimum value (default 1)
     * @return int|false Valid ID or false
     */
    public static function validate_id($id, $min = 1) {
        $id = intval($id);
        return ($id >= $min) ? $id : false;
    }

    /**
     * Check if user has admin permission
     * 
     * @return bool
     */
    public static function is_admin_user() {
        return current_user_can('manage_options');
    }

    /**
     * Verify nonce and admin permission (combined check)
     * 
     * @param string $nonce_name Nonce action name
     * @param string $nonce_field Nonce field name
     * @return bool True if valid
     */
    public static function verify_admin_nonce($nonce_name = 'ds_admin_nonce', $nonce_field = 'nonce') {
        if (!check_ajax_referer($nonce_name, $nonce_field, false)) {
            wp_send_json_error([
                'message' => __('نشست شما منقضی شده است. لطفاً صفحه را رفرش کنید.', 'ds-chat'),
                'code' => 'invalid_nonce'
            ], 403);
            return false;
        }
        
        if (!self::is_admin_user()) {
            wp_send_json_error([
                'message' => __('شما مجوز دسترسی به این عملیات را ندارید.', 'ds-chat'),
                'code' => 'unauthorized'
            ], 403);
            return false;
        }
        
        return true;
    }

    /**
     * Prevent SQL Injection by escaping table names
     * 
     * @param string $table_name Table name to escape
     * @return string Escaped table name
     */
    public static function escape_table_name($table_name) {
        global $wpdb;
        return esc_sql($table_name);
    }

    /**
     * Log security events
     * 
     * @param string $event Event type
     * @param array $data Event data
     */
    public static function log_security_event($event, $data = []) {
        if (!defined('DS_CHAT_DEBUG') || !DS_CHAT_DEBUG) {
            return;
        }
        
        $log_entry = sprintf(
            '[DS Security] %s - Event: %s - Data: %s - IP: %s - User: %s',
            current_time('mysql'),
            $event,
            json_encode($data),
            self::get_user_ip(),
            get_current_user_id()
        );
        
        error_log($log_entry);
    }

    /**
     * Get user IP address (handles proxies and CDNs)
     * 
     * @return string User IP address
     */
    public static function get_user_ip() {
        $ip = 'UNKNOWN';
        
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = sanitize_text_field($_SERVER['HTTP_CLIENT_IP']);
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ips = explode(',', sanitize_text_field($_SERVER['HTTP_X_FORWARDED_FOR']));
            $ip = trim($ips[0]);
        } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
            $ip = sanitize_text_field($_SERVER['REMOTE_ADDR']);
        }
        
        // Validate IP format
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
        
        return 'UNKNOWN';
    }

    /**
     * Check if IP is from a private/internal network
     * 
     * @param string $ip IP address to check
     * @return bool True if private/internal
     */
    public static function is_private_ip($ip) {
        return filter_var(
            $ip, 
            FILTER_VALIDATE_IP, 
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) === false;
    }

    /**
     * Generate secure random token
     * 
     * @param int $length Token length
     * @return string Random token
     */
    public static function generate_token($length = 32) {
        return bin2hex(random_bytes($length / 2));
    }

    /**
     * Hash sensitive data
     * 
     * @param string $data Data to hash
     * @return string Hashed data
     */
    public static function hash_data($data) {
        return hash('sha256', $data . wp_salt());
    }

    /**
     * Prevent XSS by escaping output
     * 
     * @param string $text Text to escape
     * @return string Escaped text
     */
    public static function escape_output($text) {
        return esc_html($text);
    }

    /**
     * Sanitize JSON input
     * 
     * @param string $json JSON string
     * @return array|false Decoded array or false if invalid
     */
    public static function sanitize_json($json) {
        $data = json_decode($json, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return false;
        }
        
        return $data;
    }

    /**
     * Check if request is from allowed origin (CORS)
     * 
     * @return bool
     */
    public static function check_origin() {
        $allowed_origins = apply_filters('ds_allowed_origins', [home_url()]);
        
        if (isset($_SERVER['HTTP_ORIGIN'])) {
            $origin = esc_url_raw($_SERVER['HTTP_ORIGIN']);
            return in_array($origin, $allowed_origins);
        }
        
        return true; // Allow if no origin header
    }

    /**
     * Sanitize array recursively
     * 
     * @param array $array Array to sanitize
     * @return array Sanitized array
     */
    public static function sanitize_array($array) {
        if (!is_array($array)) {
            return [];
        }
        
        $sanitized = [];
        
        foreach ($array as $key => $value) {
            // Preserve original key if it's numeric or important
            $sanitized_key = is_numeric($key) ? $key : sanitize_key($key);
            
            if (is_array($value)) {
                $sanitized[$sanitized_key] = self::sanitize_array($value);
            } elseif (is_string($value)) {
                // Don't sanitize empty strings or already sanitized values
                $sanitized[$sanitized_key] = sanitize_text_field($value);
            } elseif (is_numeric($value)) {
                // Preserve numeric values (int/float)
                $sanitized[$sanitized_key] = $value;
            } elseif (is_bool($value)) {
                // Preserve boolean values
                $sanitized[$sanitized_key] = $value;
            } elseif (is_null($value)) {
                // Preserve null values
                $sanitized[$sanitized_key] = $value;
            } else {
                // For other types, try to convert to string and sanitize
                $sanitized[$sanitized_key] = sanitize_text_field((string)$value);
            }
        }
        
        return $sanitized;
    }

    /**
     * Check rate limit for a specific action
     * 
     * @param string $action Action identifier
     * @param int $limit Maximum requests allowed
     * @param int $period Time period in seconds
     * @param string $identifier Optional custom identifier (default: IP)
     * @return bool True if allowed, false if rate limit exceeded
     */
    public static function check_rate_limit($action, $limit = 10, $period = 60, $identifier = null) {
        if ($identifier === null) {
            $ip = self::get_user_ip();
            $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field($_SERVER['HTTP_USER_AGENT']) : '';
            $identifier = md5($ip . $user_agent . $action);
        }
        
        $transient_key = 'ds_rate_limit_' . $identifier;
        $current_count = (int) get_transient($transient_key);
        
        if ($current_count >= $limit) {
            self::log_security_event('rate_limit_exceeded', [
                'action' => $action,
                'identifier' => $identifier,
                'limit' => $limit,
                'period' => $period
            ]);
            return false;
        }
        
        // Increment counter
        if ($current_count === 0) {
            set_transient($transient_key, 1, $period);
        } else {
            $ttl = get_option('_transient_timeout_' . $transient_key);
            $time_left = $ttl > time() ? $ttl - time() : $period;
            set_transient($transient_key, $current_count + 1, $time_left);
        }
        
        return true;
    }

    /**
     * Validate URL and check if it's safe (not internal/private)
     * 
     * @param string $url URL to validate
     * @return bool True if safe
     */
    public static function is_url_safe($url) {
        // Validate URL format
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        
        // SECURITY FIX: Only allow HTTPS URLs for external APIs and web crawling
        $parsed = parse_url($url);
        if (!$parsed || !isset($parsed['scheme'])) {
            return false;
        }
        
        // Allow only https:// (reject http://, ftp://, file://, etc.)
        if ($parsed['scheme'] !== 'https') {
            self::log_security_event('unsafe_url_scheme', [
                'url' => $url,
                'scheme' => $parsed['scheme']
            ]);
            return false;
        }
        
        if (!isset($parsed['host'])) {
            return false;
        }
        
        $host = $parsed['host'];
        
        // Resolve hostname to IP
        $ip = gethostbyname($host);
        
        // Check if IP is private/internal
        if (self::is_private_ip($ip)) {
            self::log_security_event('ssrf_attempt_blocked', [
                'url' => $url,
                'resolved_ip' => $ip
            ]);
            return false;
        }
        
        // Check against blacklist
        $blacklisted_domains = apply_filters('ds_blacklisted_domains', [
            'localhost',
            '127.0.0.1',
            '0.0.0.0',
            '169.254.169.254', // AWS metadata
        ]);
        
        foreach ($blacklisted_domains as $blocked) {
            if (stripos($host, $blocked) !== false) {
                self::log_security_event('blacklisted_domain_blocked', [
                    'url' => $url,
                    'blocked_domain' => $blocked
                ]);
                return false;
            }
        }
        
        return true;
    }
}

