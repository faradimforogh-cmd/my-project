<?php
/**
 * Simple Plugin Functionality Test
 * Can be run via WordPress admin or CLI
 *
 * @package DeepSeek_Chat
 * @since 5.1.0
 */

if (!defined('ABSPATH')) {
    // If running standalone, try to load WordPress
    $wp_load = dirname(dirname(dirname(__FILE__))) . '/wp-load.php';
    if (file_exists($wp_load)) {
        require_once $wp_load;
    } else {
        die('WordPress not found. Please run this test from WordPress admin or ensure wp-load.php is accessible.');
    }
}

class DS_Simple_Plugin_Test {

    public static function run() {
        $results = [
            'passed' => [],
            'failed' => [],
            'warnings' => []
        ];

        echo "<h2>🧪 تست عملکرد پلاگین DeepSeek AI Chat</h2>\n";
        echo "<style>
            .test-result { padding: 10px; margin: 5px 0; border-radius: 4px; }
            .test-pass { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
            .test-fail { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
            .test-warn { background: #fff3cd; color: #856404; border: 1px solid #ffeaa7; }
            .test-summary { margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 4px; }
        </style>\n";

        // Test 1: Constants
        self::test_constants($results);

        // Test 2: Core Classes
        self::test_core_classes($results);

        // Test 3: Manager Classes
        self::test_manager_classes($results);

        // Test 4: Security Helper
        self::test_security_helper($results);

        // Test 5: Database
        self::test_database($results);

        // Test 6: File Existence
        self::test_file_existence($results);

        // Test 7: Asset Files
        self::test_asset_files($results);

        // Display Summary
        self::display_summary($results);
    }

    private static function test_constants(&$results) {
        echo "<h3>📋 تست ثابت‌ها</h3>\n";
        
        $constants = [
            'DS_CHAT_VERSION',
            'DS_CHAT_PLUGIN_FILE',
            'DS_CHAT_PLUGIN_PATH',
            'DS_CHAT_PLUGIN_URL',
            'DS_CHAT_INCLUDES_PATH',
            'DS_CHAT_ADMIN_PATH',
            'DS_CHAT_ASSETS_URL',
        ];

        foreach ($constants as $constant) {
            if (defined($constant)) {
                $value = constant($constant);
                echo "<div class='test-result test-pass'>✅ $constant: " . esc_html($value) . "</div>\n";
                $results['passed'][] = $constant;
            } else {
                echo "<div class='test-result test-fail'>❌ $constant تعریف نشده است</div>\n";
                $results['failed'][] = $constant;
            }
        }
    }

    private static function test_core_classes(&$results) {
        echo "<h3>🔧 تست کلاس‌های هسته</h3>\n";
        
        $classes = [
            'DS_Plugin_Core',
            'DS_Database',
            'DS_Settings',
            'DS_Error_Handler',
            'DS_Security_Helper',
        ];

        foreach ($classes as $class) {
            if (class_exists($class)) {
                echo "<div class='test-result test-pass'>✅ کلاس $class موجود است</div>\n";
                $results['passed'][] = $class;
            } else {
                echo "<div class='test-result test-fail'>❌ کلاس $class یافت نشد</div>\n";
                $results['failed'][] = $class;
            }
        }
    }

    private static function test_manager_classes(&$results) {
        echo "<h3>👥 تست کلاس‌های Manager</h3>\n";
        
        $classes = [
            'DS_Agent_Manager',
            'DS_Knowledge_Manager',
            'DS_Conversation_Manager',
            'DS_AI_Orchestrator',
            'DS_Language_Manager',
            'DS_Analytics_Manager',
        ];

        foreach ($classes as $class) {
            if (class_exists($class)) {
                echo "<div class='test-result test-pass'>✅ کلاس $class موجود است</div>\n";
                $results['passed'][] = $class;
                
                // Test singleton if applicable
                if (method_exists($class, 'instance')) {
                    try {
                        $instance = $class::instance();
                        echo "<div class='test-result test-pass'>✅ $class::instance() کار می‌کند</div>\n";
                        $results['passed'][] = "$class::instance()";
                    } catch (Exception $e) {
                        echo "<div class='test-result test-fail'>❌ $class::instance() خطا: " . esc_html($e->getMessage()) . "</div>\n";
                        $results['failed'][] = "$class::instance()";
                    }
                }
            } else {
                echo "<div class='test-result test-fail'>❌ کلاس $class یافت نشد</div>\n";
                $results['failed'][] = $class;
            }
        }
    }

    private static function test_security_helper(&$results) {
        echo "<h3>🔒 تست Security Helper</h3>\n";
        
        if (!class_exists('DS_Security_Helper')) {
            echo "<div class='test-result test-fail'>❌ DS_Security_Helper یافت نشد</div>\n";
            $results['failed'][] = 'DS_Security_Helper';
            return;
        }

        // Test phone validation
        $phone_valid = DS_Security_Helper::validate_phone('09123456789');
        if ($phone_valid === '09123456789') {
            echo "<div class='test-result test-pass'>✅ validate_phone() برای شماره معتبر کار می‌کند</div>\n";
            $results['passed'][] = 'validate_phone(valid)';
        } else {
            echo "<div class='test-result test-fail'>❌ validate_phone() برای شماره معتبر کار نمی‌کند</div>\n";
            $results['failed'][] = 'validate_phone(valid)';
        }

        $phone_invalid = DS_Security_Helper::validate_phone('123');
        if ($phone_invalid === false) {
            echo "<div class='test-result test-pass'>✅ validate_phone() برای شماره نامعتبر false برمی‌گرداند</div>\n";
            $results['passed'][] = 'validate_phone(invalid)';
        } else {
            echo "<div class='test-result test-fail'>❌ validate_phone() برای شماره نامعتبر باید false برگرداند</div>\n";
            $results['failed'][] = 'validate_phone(invalid)';
        }

        // Test sanitize_text
        $sanitized = DS_Security_Helper::sanitize_text('<script>alert("xss")</script>');
        if (strpos($sanitized, '<script>') === false) {
            echo "<div class='test-result test-pass'>✅ sanitize_text() تگ‌های script را حذف می‌کند</div>\n";
            $results['passed'][] = 'sanitize_text';
        } else {
            echo "<div class='test-result test-fail'>❌ sanitize_text() تگ‌های script را حذف نمی‌کند</div>\n";
            $results['failed'][] = 'sanitize_text';
        }
    }

    private static function test_database(&$results) {
        echo "<h3>💾 تست Database</h3>\n";
        
        if (!class_exists('DS_Database')) {
            echo "<div class='test-result test-fail'>❌ DS_Database یافت نشد</div>\n";
            $results['failed'][] = 'DS_Database';
            return;
        }

        try {
            $db = new DS_Database();
            echo "<div class='test-result test-pass'>✅ DS_Database instantiate شد</div>\n";
            $results['passed'][] = 'DS_Database::__construct()';
            
            // Test table method
            $table = $db->table('leads');
            if (!empty($table)) {
                echo "<div class='test-result test-pass'>✅ table() method کار می‌کند: " . esc_html($table) . "</div>\n";
                $results['passed'][] = 'table()';
            } else {
                echo "<div class='test-result test-fail'>❌ table() method کار نمی‌کند</div>\n";
                $results['failed'][] = 'table()';
            }

            // Test connection
            $conn = $db->get_connection($error);
            if ($conn) {
                echo "<div class='test-result test-pass'>✅ get_connection() کار می‌کند</div>\n";
                $results['passed'][] = 'get_connection()';
            } else {
                echo "<div class='test-result test-warn'>⚠️ get_connection() خطا: " . esc_html($error ?? 'نامشخص') . "</div>\n";
                $results['warnings'][] = 'get_connection()';
            }
        } catch (Exception $e) {
            echo "<div class='test-result test-fail'>❌ DS_Database خطا: " . esc_html($e->getMessage()) . "</div>\n";
            $results['failed'][] = 'DS_Database';
        }
    }

    private static function test_file_existence(&$results) {
        echo "<h3>📁 تست وجود فایل‌ها</h3>\n";
        
        $base_path = defined('DS_CHAT_PLUGIN_PATH') ? DS_CHAT_PLUGIN_PATH : '';
        if (empty($base_path)) {
            echo "<div class='test-result test-warn'>⚠️ DS_CHAT_PLUGIN_PATH تعریف نشده است</div>\n";
            return;
        }
        
        $critical_files = [
            'deepseek-chat-plugin.php',
            'includes/core/class-plugin-core.php',
            'includes/core/class-database.php',
            'includes/core/class-settings.php',
            'includes/class-security-helper.php',
            'includes/class-error-handler.php',
            'includes/class-ajax-handler.php',
            'includes/ajax/class-frontend-ajax-handler.php',
            'includes/ajax/class-admin-ajax-handler.php',
            'includes/class-language-manager.php',
            'includes/class-analytics-manager.php',
        ];

        foreach ($critical_files as $file) {
            $file_path = $base_path . $file;
            if (file_exists($file_path)) {
                $size = filesize($file_path);
                echo "<div class='test-result test-pass'>✅ فایل $file موجود است (" . self::format_bytes($size) . ")</div>\n";
                $results['passed'][] = $file;
            } else {
                echo "<div class='test-result test-fail'>❌ فایل $file یافت نشد</div>\n";
                $results['failed'][] = $file;
            }
        }
    }

    private static function test_asset_files(&$results) {
        echo "<h3>🎨 تست فایل‌های Asset</h3>\n";
        
        $base_path = defined('DS_CHAT_PLUGIN_PATH') ? DS_CHAT_PLUGIN_PATH : '';
        if (empty($base_path)) {
            return;
        }
        
        $asset_files = [
            'assets/css/chat-style.css',
            'assets/css/admin-style.css',
            'assets/js/chat-script.js',
            'assets/js/admin-script.js',
            'assets/js/language-manager.js',
            'assets/js/voice-manager.js',
            'assets/js/analytics.js',
        ];

        foreach ($asset_files as $file) {
            $file_path = $base_path . $file;
            if (file_exists($file_path)) {
                $size = filesize($file_path);
                echo "<div class='test-result test-pass'>✅ فایل $file موجود است (" . self::format_bytes($size) . ")</div>\n";
                $results['passed'][] = $file;
            } else {
                echo "<div class='test-result test-fail'>❌ فایل $file یافت نشد</div>\n";
                $results['failed'][] = $file;
            }
        }
    }

    private static function format_bytes($bytes, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, $precision) . ' ' . $units[$pow];
    }

    private static function display_summary($results) {
        $total = count($results['passed']) + count($results['failed']) + count($results['warnings']);
        $success_rate = $total > 0 ? round((count($results['passed']) / $total) * 100, 2) : 0;

        echo "<div class='test-summary'>\n";
        echo "<h3>📊 خلاصه نتایج</h3>\n";
        echo "<p><strong>✅ تست‌های موفق:</strong> " . count($results['passed']) . "</p>\n";
        echo "<p><strong>❌ تست‌های ناموفق:</strong> " . count($results['failed']) . "</p>\n";
        echo "<p><strong>⚠️ هشدارها:</strong> " . count($results['warnings']) . "</p>\n";
        echo "<p><strong>📈 درصد موفقیت:</strong> {$success_rate}%</p>\n";
        
        if (count($results['failed']) === 0 && count($results['warnings']) === 0) {
            echo "<p style='color: green; font-weight: bold;'>🎉 تمام تست‌ها با موفقیت پاس شدند!</p>\n";
        } elseif (count($results['failed']) === 0) {
            echo "<p style='color: orange; font-weight: bold;'>⚠️ تمام تست‌ها پاس شدند اما برخی هشدارها وجود دارد.</p>\n";
        } else {
            echo "<p style='color: red; font-weight: bold;'>❌ برخی تست‌ها ناموفق بودند. لطفاً بررسی کنید.</p>\n";
        }
        echo "</div>\n";
    }
}

// Run tests if accessed directly
if (isset($_GET['ds_test']) && $_GET['ds_test'] === '1') {
    DS_Simple_Plugin_Test::run();
}

