<?php
/**
 * Performance Monitor Class
 * Tracks and logs performance metrics
 *
 * @package DeepSeek_Chat
 * @since 4.3.0
 * @path includes/class-performance-monitor.php
 */

if (!defined('ABSPATH')) exit;

class DS_Performance_Monitor {

    private static $timers = [];
    private static $queries_count = 0;
    private static $cache_hits = 0;
    private static $cache_misses = 0;

    /**
     * Start a performance timer
     * 
     * @param string $name Timer name
     */
    public static function start_timer($name) {
        self::$timers[$name] = [
            'start' => microtime(true),
            'memory_start' => memory_get_usage()
        ];
    }

    /**
     * Stop a performance timer and return duration
     * 
     * @param string $name Timer name
     * @return array Duration and memory usage
     */
    public static function stop_timer($name) {
        if (!isset(self::$timers[$name])) {
            return ['duration' => 0, 'memory' => 0];
        }

        $duration = microtime(true) - self::$timers[$name]['start'];
        $memory = memory_get_usage() - self::$timers[$name]['memory_start'];

        $result = [
            'duration' => round($duration * 1000, 2), // Convert to milliseconds
            'memory' => round($memory / 1024, 2), // Convert to KB
            'duration_formatted' => self::format_duration($duration),
            'memory_formatted' => self::format_memory($memory)
        ];

        unset(self::$timers[$name]);

        return $result;
    }

    /**
     * Log performance metrics
     * 
     * @param string $operation Operation name
     * @param array $metrics Metrics data
     */
    public static function log_performance($operation, $metrics = []) {
        if (!defined('DS_CHAT_DEBUG') || !DS_CHAT_DEBUG) {
            return;
        }

        $log_entry = sprintf(
            '[DS Performance] %s - Operation: %s - Duration: %sms - Memory: %sKB - Queries: %d - Cache: %d hits / %d misses',
            current_time('mysql'),
            $operation,
            $metrics['duration'] ?? 0,
            $metrics['memory'] ?? 0,
            self::$queries_count,
            self::$cache_hits,
            self::$cache_misses
        );

        error_log($log_entry);

        // Reset counters
        self::$queries_count = 0;
    }

    /**
     * Track database query
     */
    public static function track_query() {
        self::$queries_count++;
    }

    /**
     * Track cache hit
     */
    public static function track_cache_hit() {
        self::$cache_hits++;
    }

    /**
     * Track cache miss
     */
    public static function track_cache_miss() {
        self::$cache_misses++;
    }

    /**
     * Get current performance stats
     * 
     * @return array Performance statistics
     */
    public static function get_stats() {
        return [
            'queries' => self::$queries_count,
            'cache_hits' => self::$cache_hits,
            'cache_misses' => self::$cache_misses,
            'cache_hit_rate' => self::$cache_hits + self::$cache_misses > 0 
                ? round((self::$cache_hits / (self::$cache_hits + self::$cache_misses)) * 100, 2) 
                : 0,
            'memory_usage' => round(memory_get_usage() / 1024 / 1024, 2), // MB
            'peak_memory' => round(memory_get_peak_usage() / 1024 / 1024, 2), // MB
            'active_timers' => count(self::$timers)
        ];
    }

    /**
     * Format duration for display
     * 
     * @param float $seconds Duration in seconds
     * @return string Formatted duration
     */
    private static function format_duration($seconds) {
        if ($seconds < 0.001) {
            return round($seconds * 1000000, 2) . 'μs';
        } elseif ($seconds < 1) {
            return round($seconds * 1000, 2) . 'ms';
        } else {
            return round($seconds, 2) . 's';
        }
    }

    /**
     * Format memory for display
     * 
     * @param int $bytes Memory in bytes
     * @return string Formatted memory
     */
    private static function format_memory($bytes) {
        if ($bytes < 1024) {
            return $bytes . 'B';
        } elseif ($bytes < 1048576) {
            return round($bytes / 1024, 2) . 'KB';
        } else {
            return round($bytes / 1048576, 2) . 'MB';
        }
    }

    /**
     * Generate performance report
     * 
     * @return string HTML report
     */
    public static function generate_report() {
        $stats = self::get_stats();
        
        $report = '<div class="ds-performance-report" style="background: #f0f0f1; padding: 15px; margin: 10px 0; border-radius: 5px; font-family: monospace; font-size: 12px;">';
        $report .= '<h4 style="margin: 0 0 10px 0;">📊 Performance Report</h4>';
        $report .= '<table style="width: 100%; border-collapse: collapse;">';
        $report .= '<tr><td><strong>Database Queries:</strong></td><td>' . $stats['queries'] . '</td></tr>';
        $report .= '<tr><td><strong>Cache Hits:</strong></td><td>' . $stats['cache_hits'] . '</td></tr>';
        $report .= '<tr><td><strong>Cache Misses:</strong></td><td>' . $stats['cache_misses'] . '</td></tr>';
        $report .= '<tr><td><strong>Cache Hit Rate:</strong></td><td>' . $stats['cache_hit_rate'] . '%</td></tr>';
        $report .= '<tr><td><strong>Memory Usage:</strong></td><td>' . $stats['memory_usage'] . ' MB</td></tr>';
        $report .= '<tr><td><strong>Peak Memory:</strong></td><td>' . $stats['peak_memory'] . ' MB</td></tr>';
        $report .= '</table>';
        $report .= '</div>';
        
        return $report;
    }

    /**
     * Add performance data to AJAX response
     * 
     * @param array $response Original response
     * @return array Response with performance data
     */
    public static function add_to_response($response) {
        if (!defined('DS_CHAT_DEBUG') || !DS_CHAT_DEBUG) {
            return $response;
        }

        if (!is_array($response)) {
            $response = [];
        }

        $response['_performance'] = self::get_stats();

        return $response;
    }

    /**
     * Benchmark a function
     * 
     * @param callable $callback Function to benchmark
     * @param string $name Benchmark name
     * @return mixed Function result
     */
    public static function benchmark($callback, $name = 'operation') {
        self::start_timer($name);
        
        $result = call_user_func($callback);
        
        $metrics = self::stop_timer($name);
        self::log_performance($name, $metrics);
        
        return $result;
    }

    /**
     * Clear all performance data
     */
    public static function reset() {
        self::$timers = [];
        self::$queries_count = 0;
        self::$cache_hits = 0;
        self::$cache_misses = 0;
    }
}

