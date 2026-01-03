<?php
/**
 * Logging Wrapper for Unified Error/Info/Warning Handling
 *
 * Provides a single interface for logging that uses DS_Error_Handler if available,
 * else falls back to error_log. Ensures consistency across the plugin.
 *
 * @package DeepSeek_Chat
 * @since 4.2.2
 */

if (!defined('ABSPATH')) exit;

class DS_Logger {

    const LEVEL_DEBUG = 'debug';
    const LEVEL_INFO = 'info';
    const LEVEL_WARNING = 'warning';
    const LEVEL_ERROR = 'error';
    const LEVEL_CRITICAL = 'critical';

    /**
     * Log a message with optional context.
     *
     * @param string $message
     * @param string $level One of LEVEL_*
     * @param array $context Optional context array
     */
    public static function log(string $message, string $level = self::LEVEL_INFO, array $context = []) {
        if (class_exists('DS_Error_Handler')) {
            self::log_via_error_handler($message, $level, $context);
        } else {
            self::log_via_error_log($message, $level, $context);
        }
    }

    /**
     * Log via DS_Error_Handler if available.
     */
    private static function log_via_error_handler(string $message, string $level, array $context) {
        $error_handler_level = self::map_to_error_handler_level($level);
        DS_Error_Handler::log($message, $error_handler_level, $context);
    }

    /**
     * Fallback: log via error_log.
     */
    private static function log_via_error_log(string $message, string $level, array $context) {
        $log_entry = sprintf(
            '[%s] %s %s',
            strtoupper($level),
            $message,
            !empty($context) ? '| Context: ' . json_encode($context) : ''
        );
        error_log($log_entry);
    }

    /**
     * Map simple level string to DS_Error_Handler level.
     */
    private static function map_to_error_handler_level(string $level): string {
        $mapping = [
            self::LEVEL_DEBUG => DS_Error_Handler::LEVEL_DEBUG ?? 'debug',
            self::LEVEL_INFO => DS_Error_Handler::LEVEL_INFO ?? 'info',
            self::LEVEL_WARNING => DS_Error_Handler::LEVEL_WARNING ?? 'warning',
            self::LEVEL_ERROR => DS_Error_Handler::LEVEL_ERROR ?? 'error',
            self::LEVEL_CRITICAL => DS_Error_Handler::LEVEL_CRITICAL ?? 'critical',
        ];
        return $mapping[$level] ?? DS_Error_Handler::LEVEL_INFO ?? 'info';
    }

    /**
     * Convenience methods
     */
    public static function debug(string $message, array $context = []) {
        self::log($message, self::LEVEL_DEBUG, $context);
    }

    public static function info(string $message, array $context = []) {
        self::log($message, self::LEVEL_INFO, $context);
    }

    public static function warning(string $message, array $context = []) {
        self::log($message, self::LEVEL_WARNING, $context);
    }

    public static function error(string $message, array $context = []) {
        self::log($message, self::LEVEL_ERROR, $context);
    }

    public static function critical(string $message, array $context = []) {
        self::log($message, self::LEVEL_CRITICAL, $context);
    }
}
