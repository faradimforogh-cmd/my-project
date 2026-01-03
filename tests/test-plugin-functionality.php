<?php
/**
 * Plugin Functionality Tests
 * Comprehensive tests for plugin functionality
 *
 * @package DeepSeek_Chat
 * @since 5.1.0
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__FILE__) . '/../../');
}

// Load WordPress test environment
if (file_exists(ABSPATH . 'wp-load.php')) {
    require_once ABSPATH . 'wp-load.php';
}

class DS_Plugin_Functionality_Test {

    private $results = [];
    private $errors = [];

    public function __construct() {
        $this->run_all_tests();
        $this->display_results();
    }

    private function run_all_tests() {
        echo "🧪 شروع تست عملکرد پلاگین DeepSeek AI Chat...\n\n";

        // 1. Test Constants
        $this->test_constants();

        // 2. Test Core Classes
        $this->test_core_classes();

        // 3. Test Manager Classes
        $this->test_manager_classes();

        // 4. Test Security Helper
        $this->test_security_helper();

        // 5. Test Database
        $this->test_database();

        // 6. Test AJAX Handlers
        $this->test_ajax_handlers();

        // 7. Test New Features
        $this->test_new_features();

        // 8. Test File Existence
        $this->test_file_existence();

        // 9. Test Asset Files
        $this->test_asset_files();
    }

    private function test_constants() {
        echo "📋 تست ثابت‌ها...\n";
        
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
                $this->results[] = "✅ $constant: " . constant($constant);
            } else {
                $this->errors[] = "❌ $constant تعریف نشده است";
            }
        }
        echo "\n";
    }

    private function test_core_classes() {
        echo "🔧 تست کلاس‌های هسته...\n";
        
        $classes = [
            'DS_Plugin_Core',
            'DS_Database',
            'DS_Settings',
            'DS_Error_Handler',
            'DS_Security_Helper',
        ];

        foreach ($classes as $class) {
            if (class_exists($class)) {
                $this->results[] = "✅ کلاس $class موجود است";
                
                // Test instantiation if possible
                if ($class === 'DS_Plugin_Core') {
                    try {
                        $instance = DS_Plugin_Core::instance();
                        $this->results[] = "✅ $class::instance() کار می‌کند";
                    } catch (Exception $e) {
                        $this->errors[] = "❌ $class::instance() خطا: " . $e->getMessage();
                    }
                }
            } else {
                $this->errors[] = "❌ کلاس $class یافت نشد";
            }
        }
        echo "\n";
    }

    private function test_manager_classes() {
        echo "👥 تست کلاس‌های Manager...\n";
        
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
                $this->results[] = "✅ کلاس $class موجود است";
                
                // Test singleton pattern if applicable
                if (method_exists($class, 'instance')) {
                    try {
                        $instance = $class::instance();
                        $this->results[] = "✅ $class::instance() کار می‌کند";
                    } catch (Exception $e) {
                        $this->errors[] = "❌ $class::instance() خطا: " . $e->getMessage();
                    }
                }
            } else {
                $this->errors[] = "❌ کلاس $class یافت نشد";
            }
        }
        echo "\n";
    }

    private function test_security_helper() {
        echo "🔒 تست Security Helper...\n";
        
        if (!class_exists('DS_Security_Helper')) {
            $this->errors[] = "❌ DS_Security_Helper یافت نشد";
            return;
        }

        // Test phone validation
        $phone_valid = DS_Security_Helper::validate_phone('09123456789');
        if ($phone_valid === '09123456789') {
            $this->results[] = "✅ validate_phone() برای شماره معتبر کار می‌کند";
        } else {
            $this->errors[] = "❌ validate_phone() برای شماره معتبر کار نمی‌کند";
        }

        $phone_invalid = DS_Security_Helper::validate_phone('123');
        if ($phone_invalid === false) {
            $this->results[] = "✅ validate_phone() برای شماره نامعتبر false برمی‌گرداند";
        } else {
            $this->errors[] = "❌ validate_phone() برای شماره نامعتبر باید false برگرداند";
        }

        // Test email validation
        $email_valid = DS_Security_Helper::validate_email('test@example.com');
        if ($email_valid === 'test@example.com') {
            $this->results[] = "✅ validate_email() برای ایمیل معتبر کار می‌کند";
        } else {
            $this->errors[] = "❌ validate_email() برای ایمیل معتبر کار نمی‌کند";
        }

        // Test sanitize_text
        $sanitized = DS_Security_Helper::sanitize_text('<script>alert("xss")</script>');
        if (strpos($sanitized, '<script>') === false) {
            $this->results[] = "✅ sanitize_text() تگ‌های script را حذف می‌کند";
        } else {
            $this->errors[] = "❌ sanitize_text() تگ‌های script را حذف نمی‌کند";
        }

        echo "\n";
    }

    private function test_database() {
        echo "💾 تست Database...\n";
        
        if (!class_exists('DS_Database')) {
            $this->errors[] = "❌ DS_Database یافت نشد";
            return;
        }

        try {
            $db = new DS_Database();
            $this->results[] = "✅ DS_Database instantiate شد";
            
            // Test table method
            $table = $db->table('leads');
            if (!empty($table)) {
                $this->results[] = "✅ table() method کار می‌کند: $table";
            } else {
                $this->errors[] = "❌ table() method کار نمی‌کند";
            }

            // Test connection
            $conn = $db->get_connection($error);
            if ($conn) {
                $this->results[] = "✅ get_connection() کار می‌کند";
            } else {
                $this->errors[] = "❌ get_connection() خطا: " . ($error ?? 'نامشخص');
            }
        } catch (Exception $e) {
            $this->errors[] = "❌ DS_Database خطا: " . $e->getMessage();
        }

        echo "\n";
    }

    private function test_ajax_handlers() {
        echo "📡 تست AJAX Handlers...\n";
        
        $handlers = [
            'DS_AJAX_Handler',
            'DS_Frontend_AJAX_Handler',
            'DS_Admin_AJAX_Handler',
        ];

        foreach ($handlers as $handler) {
            if (class_exists($handler)) {
                $this->results[] = "✅ کلاس $handler موجود است";
            } else {
                $this->errors[] = "❌ کلاس $handler یافت نشد";
            }
        }

        echo "\n";
    }

    private function test_new_features() {
        echo "🆕 تست ویژگی‌های جدید...\n";
        
        // Test Language Manager
        if (class_exists('DS_Language_Manager')) {
            try {
                $lang_manager = DS_Language_Manager::instance();
                $supported = $lang_manager->get_supported_languages();
                if (is_array($supported) && !empty($supported)) {
                    $this->results[] = "✅ Language Manager: " . count($supported) . " زبان پشتیبانی می‌شود";
                } else {
                    $this->errors[] = "❌ Language Manager: زبان‌های پشتیبانی شده یافت نشد";
                }
            } catch (Exception $e) {
                $this->errors[] = "❌ Language Manager خطا: " . $e->getMessage();
            }
        }

        // Test Analytics Manager
        if (class_exists('DS_Analytics_Manager')) {
            try {
                $analytics = DS_Analytics_Manager::instance();
                $this->results[] = "✅ Analytics Manager instantiate شد";
                
                // Test table creation
                if (method_exists($analytics, 'create_table')) {
                    $analytics->create_table();
                    $this->results[] = "✅ Analytics table ایجاد شد";
                }
            } catch (Exception $e) {
                $this->errors[] = "❌ Analytics Manager خطا: " . $e->getMessage();
            }
        }

        echo "\n";
    }

    private function test_file_existence() {
        echo "📁 تست وجود فایل‌ها...\n";
        
        $base_path = defined('DS_CHAT_PLUGIN_PATH') ? DS_CHAT_PLUGIN_PATH : dirname(__FILE__) . '/../';
        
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
                $this->results[] = "✅ فایل $file موجود است";
            } else {
                $this->errors[] = "❌ فایل $file یافت نشد";
            }
        }

        echo "\n";
    }

    private function test_asset_files() {
        echo "🎨 تست فایل‌های Asset...\n";
        
        $base_path = defined('DS_CHAT_PLUGIN_PATH') ? DS_CHAT_PLUGIN_PATH : dirname(__FILE__) . '/../';
        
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
                $this->results[] = "✅ فایل $file موجود است (" . $this->format_bytes($size) . ")";
            } else {
                $this->errors[] = "❌ فایل $file یافت نشد";
            }
        }

        echo "\n";
    }

    private function format_bytes($bytes, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, $precision) . ' ' . $units[$pow];
    }

    private function display_results() {
        echo "\n" . str_repeat("=", 60) . "\n";
        echo "📊 نتایج تست\n";
        echo str_repeat("=", 60) . "\n\n";

        echo "✅ تست‌های موفق: " . count($this->results) . "\n";
        foreach ($this->results as $result) {
            echo "  $result\n";
        }

        if (!empty($this->errors)) {
            echo "\n❌ خطاها: " . count($this->errors) . "\n";
            foreach ($this->errors as $error) {
                echo "  $error\n";
            }
        } else {
            echo "\n🎉 هیچ خطایی یافت نشد!\n";
        }

        echo "\n" . str_repeat("=", 60) . "\n";
        echo "📈 خلاصه:\n";
        echo "  ✅ موفق: " . count($this->results) . "\n";
        echo "  ❌ خطا: " . count($this->errors) . "\n";
        echo "  📊 درصد موفقیت: " . round((count($this->results) / (count($this->results) + count($this->errors))) * 100, 2) . "%\n";
        echo str_repeat("=", 60) . "\n";
    }
}

// Run tests if executed directly
if (php_sapi_name() === 'cli' || (isset($_GET['run_tests']) && $_GET['run_tests'] === '1')) {
    new DS_Plugin_Functionality_Test();
}

