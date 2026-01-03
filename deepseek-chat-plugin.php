<?php
/**
 * Plugin Name: DeepSeek AI Chat
 * Description: یک دستیار هوشمند وردپرس با قابلیت پشتیبانی از چندین مدل هوش مصنوعی (DeepSeek, OpenAI, Claude, Gemini) و سیستم مدیریت دانش پیشرفته.
 * Version: 4.2.2
 * Author: DeepSeek Chat Team
 * Text Domain: ds-chat
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) exit;

// تعریف ثابت‌ها
define('DS_CHAT_VERSION', '4.2.2');
define('DS_CHAT_PLUGIN_FILE', __FILE__);
define('DS_CHAT_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('DS_CHAT_PLUGIN_URL', plugin_dir_url(__FILE__));
define('DS_CHAT_INCLUDES_PATH', DS_CHAT_PLUGIN_PATH . 'includes/');
define('DS_CHAT_ADMIN_PATH', DS_CHAT_PLUGIN_PATH . 'admin/');
define('DS_CHAT_ASSETS_URL', DS_CHAT_PLUGIN_URL . 'assets/');
define('DS_CHAT_DEBUG', defined('WP_DEBUG') && WP_DEBUG);

// Admin page hooks constants
define('DS_CHAT_ANALYTICS_HOOK', 'deepseek-chat_page_ds-chat-analytics');
define('DS_CHAT_DASHBOARD_SLUG', 'ds-chat-dashboard');
define('DS_CHAT_AGENTS_SLUG', 'ds-chat-agents');

// بارگذاری فایل‌های هسته (ترتیب مهم است)
require_once DS_CHAT_INCLUDES_PATH . 'core/class-settings.php';
require_once DS_CHAT_INCLUDES_PATH . 'core/class-database.php';

// بارگذاری مبدل تاریخ (با بررسی وجود فایل برای جلوگیری از خطا)
// نکته: فایل class-date-converter.php باید در مسیر includes/core/ باشد
$date_converter_path = DS_CHAT_INCLUDES_PATH . 'core/class-date-converter.php';
if (file_exists($date_converter_path)) {
    require_once $date_converter_path;
}

// بارگذاری هسته اصلی پلاگین
require_once DS_CHAT_INCLUDES_PATH . 'core/class-plugin-core.php';

// هوک راه‌اندازی پلاگین
add_action('plugins_loaded', function() {
    if (class_exists('DS_Plugin_Core')) {
        DS_Plugin_Core::instance();
    } else {
        // لاگ خطا در صورت عدم بارگذاری کلاس اصلی
        if (class_exists('DS_Error_Handler')) {
            DS_Error_Handler::critical('DS_Plugin_Core class not found!', ['component' => 'plugin_main']);
        } else {
            error_log('DS Chat Error: DS_Plugin_Core class not found!');
        }
        
        // نمایش پیام خطا در پنل ادمین (اختیاری)
        add_action('admin_notices', function() {
            ?>
            <div class="notice notice-error is-dismissible">
                <p><?php esc_html_e('خطای حیاتی: کلاس اصلی پلاگین DeepSeek Chat یافت نشد. لطفاً مطمئن شوید تمام فایل‌های پلاگین به درستی آپلود شده‌اند.', 'ds-chat'); ?></p>
            </div>
            <?php
        });
    }
});

// هوک‌های فعال‌سازی و غیرفعال‌سازی
if (class_exists('DS_Plugin_Core')) {
    register_activation_hook(DS_CHAT_PLUGIN_FILE, ['DS_Plugin_Core', 'activate']);
    register_deactivation_hook(DS_CHAT_PLUGIN_FILE, ['DS_Plugin_Core', 'deactivate']);
}

// بارگذاری ترجمه‌ها
add_action('init', 'ds_chat_load_textdomain');

function ds_chat_load_textdomain() {
    load_plugin_textdomain(
        'ds-chat',
        false,
        dirname(plugin_basename(DS_CHAT_PLUGIN_FILE)) . '/languages'
    );
}
?>