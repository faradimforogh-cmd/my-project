<?php
/**
 * Settings Manager Class
 * Manages plugin settings, reading sensitive data from wp-config.php constants.
 * Updated to prevent early translation calls in defaults.
 *
 * @package DeepSeek_Chat
 * @since 4.0.0
 */

if (!defined('ABSPATH')) exit;

class DS_Settings {

    private $option_name = 'ds_chat_all_options'; // Option name for non-sensitive settings
    private $defaults = [];

    public function __construct() {
        $this->set_defaults();
        $this->init_hooks();
    }

    /**
     * Set default settings (for non-sensitive options)
     * REMOVED translation functions from direct assignment.
     */
    private function set_defaults() {
        $this->defaults = [
            // Main Settings
            // Use plain English strings here; translation will happen upon retrieval/display.
            'enable_chat_widget' => 1, // NEW: Default to ON (1)
            'ds_welcome_message' => 'Hello! How can I help you today?', // English default
            'ds_chat_color' => '#2563eb',
            'default_agent_id' => 1,
            'enable_shared_inbox' => 1,
            'enable_smart_trigger' => 0,
            'smart_trigger_delay' => 10,

            // Advanced Settings
            'enable_auto_sync' => 1,
            'auto_sync_frequency' => 'daily',
            'max_conversation_length' => 20,
            'enable_rate_limiting' => 1,
            'rate_limit_messages' => 10,
            'rate_limit_period' => 60,

            // AI Settings
            'default_temperature' => 0.7,
            'default_max_tokens' => 1500,
            'enable_streaming' => 0,
            'enable_function_calling' => 1,
            'default_system_prompt' => 'You are a helpful assistant.',

            // Security Settings
            'enable_captcha' => 0,
            'enable_ip_blocking' => 0,
            'blocked_ips' => '',
            'enable_geo_blocking' => 0,
            'blocked_countries' => '',
            'max_failed_attempts' => 5,
            'lockout_duration' => 3600,
            'enable_2fa' => 0,

            // Appearance Settings
            'chat_position' => 'bottom-right',
            'chat_size' => 'medium',
            'enable_animations' => 1,
            'enable_sound' => 0,
            'chat_theme' => 'light',
            'custom_css' => '',

            // Notification Settings
            'enable_email_notifications' => 0,
            'notification_email' => '',
            'notify_new_conversation' => 1,
            'notify_human_takeover' => 1,
            'notify_error' => 1,
            'enable_slack_notifications' => 0,
            'slack_webhook' => '',

            // Advanced/Logging Settings
            'enable_logging' => 1,
            'log_level' => 'error',
            'log_retention_days' => 30,
            'enable_debug_mode' => 0,
            'enable_performance_monitoring' => 0,
            'enable_caching' => 1,
            'cache_ttl' => 3600,

            // Sensitive keys are handled by constants, not defaults here.
        ];
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_action('admin_init', [$this, 'register_settings']);
    }

    /**
     * Register settings sections and fields (only for non-sensitive options)
     */
    public function register_settings() {
        register_setting(
            'ds_chat_settings_group',
            $this->option_name,
            [$this, 'sanitize_settings'] // Sanitize only non-sensitive fields
        );

        // --- Main Settings Section ---
        add_settings_section(
            'ds_main_settings',
            __('تنظیمات اصلی', 'ds-chat'), // Translation here is safe (runs later)
             null,
            'ds-chat-settings-main'
        );

        // NEW FIELD: Enable/Disable Widget
        add_settings_field(
            'enable_chat_widget',
            __('وضعیت ویجت چت', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-main',
            'ds_main_settings',
            ['type' => 'checkbox', 'name' => 'enable_chat_widget', 'label' => __('نمایش ویجت چت در فرانت‌اند سایت', 'ds-chat')]
        );


        add_settings_field(
            'ds_welcome_message',
            __('پیام خوشآمدگویی', 'ds-chat'), // Translation here is safe
            [$this, 'render_field'],
            'ds-chat-settings-main',
            'ds_main_settings',
            ['type' => 'textarea', 'name' => 'ds_welcome_message', 'description' => __('پیامی که در ابتدای چت به کاربر نمایش داده می‌شود.', 'ds-chat')]
        );

        add_settings_field(
            'ds_chat_color',
            __('رنگ اصلی', 'ds-chat'), // Translation here is safe
            [$this, 'render_field'],
            'ds-chat-settings-main',
            'ds_main_settings',
            ['type' => 'color', 'name' => 'ds_chat_color', 'description' => __('رنگ اصلی ویجت چت.', 'ds-chat')]
        );

        add_settings_field(
            'default_agent_id',
            __('عامل پیشفرض', 'ds-chat'), // Translation here is safe
            [$this, 'render_field'],
            'ds-chat-settings-main',
            'ds_main_settings',
            ['type' => 'select', 'name' => 'default_agent_id', 'options' => $this->get_agents_options(), 'description' => __('عاملی که به صورت پیشفرض برای شروع چت استفاده می‌شود.', 'ds-chat')]
        );

        add_settings_field(
            'enable_smart_trigger',
            __('باز شدن خودکار چت', 'ds-chat'), // Translation here is safe
            [$this, 'render_field'],
            'ds-chat-settings-main',
            'ds_main_settings',
            ['type' => 'checkbox', 'name' => 'enable_smart_trigger', 'label' => __('فعال کردن باز شدن خودکار ویجت چت پس از تاخیر مشخص', 'ds-chat')]
        );

        add_settings_field(
            'smart_trigger_delay',
            __('تاخیر باز شدن (ثانیه)', 'ds-chat'), // Translation here is safe
            [$this, 'render_field'],
            'ds-chat-settings-main',
            'ds_main_settings',
            ['type' => 'number', 'name' => 'smart_trigger_delay', 'description' => __('مدت زمان (به ثانیه) قبل از باز شدن خودکار ویجت.', 'ds-chat')]
        );

        // --- API & DB Configuration Info Section ---
        add_settings_section(
            'ds_config_info_settings',
            __('تنظیمات اتصال (API)', 'ds-chat'), // Translation here is safe
            [$this, 'config_info_section_callback'],
            'ds-chat-settings-api'
        );
         add_settings_section(
            'ds_db_config_info_settings',
             __('تنظیمات دیتابیس خارجی', 'ds-chat'), // Translation here is safe
             [$this, 'db_config_info_section_callback'],
            'ds-chat-settings-db'
         );

        // --- AI Settings Section ---
        add_settings_section(
            'ds_ai_settings',
            __('تنظیمات پیشرفته AI', 'ds-chat'),
            [$this, 'ai_settings_section_callback'],
            'ds-chat-settings-ai'
        );

        add_settings_field(
            'default_temperature',
            __('دمای پیش‌فرض (Temperature)', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-ai',
            'ds_ai_settings',
            ['type' => 'number', 'name' => 'default_temperature', 'min' => 0, 'max' => 2, 'step' => 0.1, 'description' => __('کنترل خلاقیت پاسخ‌ها (0 = دقیق، 2 = خلاق).', 'ds-chat')]
        );

        add_settings_field(
            'default_max_tokens',
            __('حداکثر توکن‌ها (Max Tokens)', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-ai',
            'ds_ai_settings',
            ['type' => 'number', 'name' => 'default_max_tokens', 'min' => 100, 'max' => 4000, 'step' => 100, 'description' => __('حداکثر طول پاسخ AI.', 'ds-chat')]
        );

        add_settings_field(
            'default_system_prompt',
            __('پیش‌فرض System Prompt', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-ai',
            'ds_ai_settings',
            ['type' => 'textarea', 'name' => 'default_system_prompt', 'rows' => 4, 'description' => __('پیش‌فرض System Prompt برای تمام عامل‌ها (می‌توان در هر عامل تغییر داد).', 'ds-chat')]
        );

        add_settings_field(
            'enable_streaming',
            __('فعال‌سازی Streaming', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-ai',
            'ds_ai_settings',
            ['type' => 'checkbox', 'name' => 'enable_streaming', 'label' => __('نمایش پاسخ‌ها به صورت تدریجی (Streaming)', 'ds-chat')]
        );

        add_settings_field(
            'enable_function_calling',
            __('فعال‌سازی Function Calling', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-ai',
            'ds_ai_settings',
            ['type' => 'checkbox', 'name' => 'enable_function_calling', 'label' => __('اجازه استفاده از Function Calling برای AI', 'ds-chat')]
        );

        // --- Security Settings Section ---
        add_settings_section(
            'ds_security_settings',
            __('تنظیمات امنیتی', 'ds-chat'),
            [$this, 'security_settings_section_callback'],
            'ds-chat-settings-security'
        );

        add_settings_field(
            'enable_rate_limiting',
            __('محدودیت نرخ (Rate Limiting)', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-security',
            'ds_security_settings',
            ['type' => 'checkbox', 'name' => 'enable_rate_limiting', 'label' => __('فعال‌سازی محدودیت نرخ ارسال پیام', 'ds-chat')]
        );

        add_settings_field(
            'rate_limit_messages',
            __('تعداد پیام‌های مجاز', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-security',
            'ds_security_settings',
            ['type' => 'number', 'name' => 'rate_limit_messages', 'min' => 1, 'max' => 100, 'description' => __('تعداد پیام‌های مجاز در هر دوره زمانی.', 'ds-chat')]
        );

        add_settings_field(
            'rate_limit_period',
            __('دوره زمانی (ثانیه)', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-security',
            'ds_security_settings',
            ['type' => 'number', 'name' => 'rate_limit_period', 'min' => 10, 'max' => 3600, 'description' => __('دوره زمانی برای محدودیت نرخ (به ثانیه).', 'ds-chat')]
        );

        add_settings_field(
            'enable_captcha',
            __('فعال‌سازی CAPTCHA', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-security',
            'ds_security_settings',
            ['type' => 'checkbox', 'name' => 'enable_captcha', 'label' => __('استفاده از CAPTCHA برای جلوگیری از ربات‌ها', 'ds-chat')]
        );

        add_settings_field(
            'enable_ip_blocking',
            __('مسدودسازی IP', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-security',
            'ds_security_settings',
            ['type' => 'checkbox', 'name' => 'enable_ip_blocking', 'label' => __('فعال‌سازی مسدودسازی IP', 'ds-chat')]
        );

        add_settings_field(
            'blocked_ips',
            __('آدرس‌های IP مسدود شده', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-security',
            'ds_security_settings',
            ['type' => 'textarea', 'name' => 'blocked_ips', 'rows' => 4, 'description' => __('هر IP در یک خط جداگانه وارد کنید.', 'ds-chat')]
        );

        add_settings_field(
            'max_failed_attempts',
            __('حداکثر تلاش‌های ناموفق', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-security',
            'ds_security_settings',
            ['type' => 'number', 'name' => 'max_failed_attempts', 'min' => 3, 'max' => 10, 'description' => __('تعداد تلاش‌های ناموفق قبل از قفل شدن.', 'ds-chat')]
        );

        add_settings_field(
            'lockout_duration',
            __('مدت زمان قفل (ثانیه)', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-security',
            'ds_security_settings',
            ['type' => 'number', 'name' => 'lockout_duration', 'min' => 60, 'max' => 86400, 'description' => __('مدت زمان قفل شدن پس از تلاش‌های ناموفق.', 'ds-chat')]
        );

        // --- Appearance Settings Section ---
        add_settings_section(
            'ds_appearance_settings',
            __('تنظیمات ظاهر', 'ds-chat'),
            [$this, 'appearance_settings_section_callback'],
            'ds-chat-settings-appearance'
        );

        add_settings_field(
            'chat_position',
            __('موقعیت ویجت', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-appearance',
            'ds_appearance_settings',
            ['type' => 'select', 'name' => 'chat_position', 'options' => [
                'bottom-right' => __('پایین راست', 'ds-chat'),
                'bottom-left' => __('پایین چپ', 'ds-chat'),
                'top-right' => __('بالا راست', 'ds-chat'),
                'top-left' => __('بالا چپ', 'ds-chat')
            ], 'description' => __('موقعیت نمایش ویجت چت در صفحه.', 'ds-chat')]
        );

        add_settings_field(
            'chat_size',
            __('اندازه ویجت', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-appearance',
            'ds_appearance_settings',
            ['type' => 'select', 'name' => 'chat_size', 'options' => [
                'small' => __('کوچک', 'ds-chat'),
                'medium' => __('متوسط', 'ds-chat'),
                'large' => __('بزرگ', 'ds-chat')
            ], 'description' => __('اندازه ویجت چت.', 'ds-chat')]
        );

        add_settings_field(
            'chat_theme',
            __('تم رنگی', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-appearance',
            'ds_appearance_settings',
            ['type' => 'select', 'name' => 'chat_theme', 'options' => [
                'light' => __('روشن', 'ds-chat'),
                'dark' => __('تاریک', 'ds-chat'),
                'auto' => __('خودکار (بر اساس سیستم)', 'ds-chat')
            ], 'description' => __('تم رنگی ویجت چت.', 'ds-chat')]
        );

        add_settings_field(
            'enable_animations',
            __('انیمیشن‌ها', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-appearance',
            'ds_appearance_settings',
            ['type' => 'checkbox', 'name' => 'enable_animations', 'label' => __('فعال‌سازی انیمیشن‌ها در ویجت', 'ds-chat')]
        );

        add_settings_field(
            'enable_sound',
            __('صدا', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-appearance',
            'ds_appearance_settings',
            ['type' => 'checkbox', 'name' => 'enable_sound', 'label' => __('فعال‌سازی صدا برای پیام‌های جدید', 'ds-chat')]
        );

        add_settings_field(
            'custom_css',
            __('CSS سفارشی', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-appearance',
            'ds_appearance_settings',
            ['type' => 'textarea', 'name' => 'custom_css', 'rows' => 8, 'description' => __('CSS سفارشی برای استایل‌دهی به ویجت چت.', 'ds-chat')]
        );

        // --- Notification Settings Section ---
        add_settings_section(
            'ds_notification_settings',
            __('تنظیمات اعلان‌ها', 'ds-chat'),
            [$this, 'notification_settings_section_callback'],
            'ds-chat-settings-notifications'
        );

        add_settings_field(
            'enable_email_notifications',
            __('اعلان‌های ایمیل', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-notifications',
            'ds_notification_settings',
            ['type' => 'checkbox', 'name' => 'enable_email_notifications', 'label' => __('فعال‌سازی اعلان‌های ایمیل', 'ds-chat')]
        );

        add_settings_field(
            'notification_email',
            __('ایمیل دریافت اعلان‌ها', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-notifications',
            'ds_notification_settings',
            ['type' => 'email', 'name' => 'notification_email', 'description' => __('ایمیل برای دریافت اعلان‌ها.', 'ds-chat')]
        );

        add_settings_field(
            'notify_new_conversation',
            __('اعلان مکالمه جدید', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-notifications',
            'ds_notification_settings',
            ['type' => 'checkbox', 'name' => 'notify_new_conversation', 'label' => __('ارسال اعلان هنگام شروع مکالمه جدید', 'ds-chat')]
        );

        add_settings_field(
            'notify_human_takeover',
            __('اعلان ورود اپراتور', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-notifications',
            'ds_notification_settings',
            ['type' => 'checkbox', 'name' => 'notify_human_takeover', 'label' => __('ارسال اعلان هنگام ورود اپراتور به چت', 'ds-chat')]
        );

        add_settings_field(
            'notify_error',
            __('اعلان خطا', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-notifications',
            'ds_notification_settings',
            ['type' => 'checkbox', 'name' => 'notify_error', 'label' => __('ارسال اعلان هنگام بروز خطا', 'ds-chat')]
        );

        add_settings_field(
            'enable_slack_notifications',
            __('اعلان‌های Slack', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-notifications',
            'ds_notification_settings',
            ['type' => 'checkbox', 'name' => 'enable_slack_notifications', 'label' => __('فعال‌سازی اعلان‌های Slack', 'ds-chat')]
        );

        add_settings_field(
            'slack_webhook',
            __('Slack Webhook URL', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-notifications',
            'ds_notification_settings',
            ['type' => 'url', 'name' => 'slack_webhook', 'description' => __('URL Webhook برای ارسال اعلان‌ها به Slack.', 'ds-chat')]
        );

        // --- Advanced Settings Section ---
        add_settings_section(
            'ds_advanced_settings',
            __('تنظیمات پیشرفته', 'ds-chat'),
            [$this, 'advanced_settings_section_callback'],
            'ds-chat-settings-advanced'
        );

        add_settings_field(
            'enable_logging',
            __('فعال‌سازی لاگ', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-advanced',
            'ds_advanced_settings',
            ['type' => 'checkbox', 'name' => 'enable_logging', 'label' => __('فعال‌سازی ثبت لاگ', 'ds-chat')]
        );

        add_settings_field(
            'log_level',
            __('سطح لاگ', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-advanced',
            'ds_advanced_settings',
            ['type' => 'select', 'name' => 'log_level', 'options' => [
                'debug' => __('Debug', 'ds-chat'),
                'info' => __('Info', 'ds-chat'),
                'warning' => __('Warning', 'ds-chat'),
                'error' => __('Error', 'ds-chat')
            ], 'description' => __('سطح جزئیات لاگ.', 'ds-chat')]
        );

        add_settings_field(
            'log_retention_days',
            __('مدت نگهداری لاگ (روز)', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-advanced',
            'ds_advanced_settings',
            ['type' => 'number', 'name' => 'log_retention_days', 'min' => 1, 'max' => 365, 'description' => __('تعداد روزهای نگهداری لاگ‌ها.', 'ds-chat')]
        );

        add_settings_field(
            'enable_debug_mode',
            __('حالت Debug', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-advanced',
            'ds_advanced_settings',
            ['type' => 'checkbox', 'name' => 'enable_debug_mode', 'label' => __('فعال‌سازی حالت Debug (فقط برای توسعه)', 'ds-chat')]
        );

        add_settings_field(
            'enable_performance_monitoring',
            __('مانیتورینگ کارایی', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-advanced',
            'ds_advanced_settings',
            ['type' => 'checkbox', 'name' => 'enable_performance_monitoring', 'label' => __('فعال‌سازی مانیتورینگ کارایی', 'ds-chat')]
        );

        add_settings_field(
            'enable_caching',
            __('کش', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-advanced',
            'ds_advanced_settings',
            ['type' => 'checkbox', 'name' => 'enable_caching', 'label' => __('فعال‌سازی کش برای بهبود کارایی', 'ds-chat')]
        );

        add_settings_field(
            'cache_ttl',
            __('زمان انقضای کش (ثانیه)', 'ds-chat'),
            [$this, 'render_field'],
            'ds-chat-settings-advanced',
            'ds_advanced_settings',
            ['type' => 'number', 'name' => 'cache_ttl', 'min' => 60, 'max' => 86400, 'description' => __('زمان انقضای کش (Time To Live).', 'ds-chat')]
        );
    }

    /**
     * Callback to display instructions for API keys in wp-config.php
     */
    public function config_info_section_callback() {
        // Translation functions used here are safe because this runs on admin page load (after init)
        echo '<div class="notice notice-info inline"><p>';
        echo '<strong>' . __('مهم:', 'ds-chat') . '</strong> ' . __('برای افزایش امنیت، کلیدهای API باید در فایل `wp-config.php` تعریف شوند.', 'ds-chat');
        echo '<br>' . __('لطفاً ثابت‌های زیر را به فایل `wp-config.php` خود اضافه کنید و مقادیر صحیح را جایگزین نمایید:', 'ds-chat');
        echo '</p><pre style="direction: ltr; text-align: left; background: #f0f0f1; padding: 10px; border-radius: 4px; white-space: pre-wrap; word-wrap: break-word;">';
        echo esc_html("define('DS_CHAT_DEEPSEEK_API_KEY', 'sk-your-deepseek-api-key-here');\n");
        echo esc_html("define('DS_CHAT_OPENAI_API_KEY', 'sk-your-openai-api-key-here');\n");
        echo esc_html("define('DS_CHAT_ANTHROPIC_API_KEY', 'sk-your-anthropic-key-here');\n");
        echo esc_html("define('DS_CHAT_GOOGLE_API_KEY', 'your-google-api-key-here');");
        echo '</pre><p>';
        echo __('پس از تعریف این ثابت‌ها، نیازی به وارد کردن آن‌ها در این صفحه نیست.', 'ds-chat');
        echo '</p></div>';

        // Add Test API buttons here
        echo '<div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd;">';
        echo '<h3>' . __('تست اتصال APIها', 'ds-chat') . '</h3>';
        echo '<p>' . __('برای بررسی صحت کلیدهای API تعریف شده در `wp-config.php`، دکمه‌های زیر را کلیک کنید.', 'ds-chat') . '</p>';
        // Ensure the button IDs match those used in admin-script.js
        echo '<button type="button" id="ds-test-deepseek-api" class="button button-secondary">' . __('🤖 تست API دیپ‌سیک', 'ds-chat') . '</button> ';
        // Add buttons for other APIs if test functions exist in DS_AJAX_Handler
        // echo '<button type="button" id="ds-test-openai-api" class="button button-secondary">' . __('🧪 تست API OpenAI', 'ds-chat') . '</button> ';
        // echo '<button type="button" id="ds-test-claude-api" class="button button-secondary">' . __('☁️ تست API Claude', 'ds-chat') . '</button> ';
        // echo '<button type="button" id="ds-test-gemini-api" class="button button-secondary">' . __('✨ تست API Gemini', 'ds-chat') . '</button> ';
        echo '<div id="ds-api-test-result" style="margin-top: 10px;"></div>';
        echo '</div>';
    }

     /**
     * Callback to display instructions for External DB in wp-config.php
     */
    public function db_config_info_section_callback() {
        // Translation functions used here are safe
        echo '<div class="notice notice-info inline"><p>';
        echo '<strong>' . __('اتصال به دیتابیس خارجی:', 'ds-chat') . '</strong> ' . __('برای استفاده از دیتابیس خارجی، ثابت‌های زیر را در فایل `wp-config.php` تعریف کنید:', 'ds-chat');
        echo '</p><pre style="direction: ltr; text-align: left; background: #f0f0f1; padding: 10px; border-radius: 4px; white-space: pre-wrap; word-wrap: break-word;">';
        echo esc_html("define('DS_CHAT_USE_EXTERNAL_DB', true); // Set to false to use WordPress DB\n");
        echo esc_html("define('DS_CHAT_EXT_DB_HOST', 'your_external_db_host');\n");
        echo esc_html("define('DS_CHAT_EXT_DB_NAME', 'your_external_db_name');\n");
        echo esc_html("define('DS_CHAT_EXT_DB_USER', 'your_external_db_user');\n");
        echo esc_html("define('DS_CHAT_EXT_DB_PASSWORD', 'your_external_db_password');");
        echo '</pre><p>';
        echo __('اگر `DS_CHAT_USE_EXTERNAL_DB` برابر `false` باشد یا تعریف نشود، از دیتابیس وردپرس استفاده خواهد شد.', 'ds-chat');
        echo '</p></div>';

        // Database connection test button (ensure ID matches JS)
         echo '<div style="margin-top: 15px;">';
         echo '<h3>' . __('تست اتصال دیتابیس', 'ds-chat') . '</h3>';
         echo '<p>' . __('برای تست اتصال به دیتابیس (داخلی یا خارجی بر اساس تنظیمات `wp-config.php`) دکمه زیر را کلیک کنید.', 'ds-chat') . '</p>';
         echo '<button type="button" id="ds-test-connection" class="button button-secondary">' . __('🔄 تست اتصال به دیتابیس', 'ds-chat') . '</button>';
         echo '<div id="ds-connection-test-result" style="margin-top: 10px;"></div>';
         echo '</div>';
    }

    /**
     * Callback for AI Settings section
     */
    public function ai_settings_section_callback() {
        echo '<p>' . __('تنظیمات پیشرفته برای هوش مصنوعی و پاسخ‌های AI.', 'ds-chat') . '</p>';
    }

    /**
     * Callback for Security Settings section
     */
    public function security_settings_section_callback() {
        echo '<p>' . __('تنظیمات امنیتی برای محافظت از سیستم در برابر حملات و سوء استفاده.', 'ds-chat') . '</p>';
    }

    /**
     * Callback for Appearance Settings section
     */
    public function appearance_settings_section_callback() {
        echo '<p>' . __('تنظیمات ظاهر و استایل ویجت چت.', 'ds-chat') . '</p>';
    }

    /**
     * Callback for Notification Settings section
     */
    public function notification_settings_section_callback() {
        echo '<p>' . __('تنظیمات اعلان‌ها و هشدارها برای رویدادهای مهم.', 'ds-chat') . '</p>';
    }

    /**
     * Callback for Advanced Settings section
     */
    public function advanced_settings_section_callback() {
        echo '<p>' . __('تنظیمات پیشرفته برای لاگ، دیباگ و بهینه‌سازی کارایی.', 'ds-chat') . '</p>';
    }


    /**
     * Render field HTML (only for non-sensitive fields)
     */
    public function render_field($args) {
        $options = $this->get_all(); // Get non-sensitive options from DB
        $name = $args['name'];
        $type = $args['type'];
        // Get value from saved options, or use the default from $this->defaults
        $value = $options[$name] ?? ($this->defaults[$name] ?? '');

        // Note: Sensitive fields (password, API keys, DB details) are no longer rendered here.

        switch ($type) {
            case 'textarea':
                // For welcome message, display the saved value (might be English default or user's custom text)
                printf(
                    '<textarea name="%s[%s]" rows="3" class="large-text" placeholder="%s">%s</textarea>',
                    esc_attr($this->option_name),
                    esc_attr($name),
                    esc_attr($args['placeholder'] ?? ''), // Placeholder can be translated if needed
                    esc_textarea($value) // Display saved value
                );
                break;

            case 'color':
                printf(
                    '<input type="color" name="%s[%s]" value="%s" />',
                    esc_attr($this->option_name),
                    esc_attr($name),
                    esc_attr($value)
                );
                break;

            case 'checkbox':
                printf(
                    '<label><input type="checkbox" name="%s[%s]" value="1" %s /> %s</label>',
                    esc_attr($this->option_name),
                    esc_attr($name),
                    checked(1, intval($value), false),
                    esc_html($args['label'] ?? '') // Label text comes from register_settings (already translated)
                );
                break;

            case 'select':
                printf('<select name="%s[%s]">', esc_attr($this->option_name), esc_attr($name));
                foreach ($args['options'] ?? [] as $opt_value => $opt_label) {
                    printf(
                        '<option value="%s" %s>%s</option>',
                        esc_attr($opt_value),
                        selected($value, $opt_value, false),
                        esc_html($opt_label) // Option labels come from get_agents_options (already translated)
                    );
                }
                echo '</select>';
                break;

            case 'number':
                $min = isset($args['min']) ? 'min="' . esc_attr($args['min']) . '"' : '';
                $max = isset($args['max']) ? 'max="' . esc_attr($args['max']) . '"' : '';
                $step = isset($args['step']) ? 'step="' . esc_attr($args['step']) . '"' : '';
                printf(
                    '<input type="number" name="%s[%s]" value="%s" class="small-text" %s %s %s placeholder="%s" />',
                    esc_attr($this->option_name),
                    esc_attr($name),
                    esc_attr($value),
                    $min,
                    $max,
                    $step,
                    esc_attr($args['placeholder'] ?? '0')
                );
                break;

            case 'email':
                printf(
                    '<input type="email" name="%s[%s]" value="%s" class="regular-text" placeholder="%s" />',
                    esc_attr($this->option_name),
                    esc_attr($name),
                    esc_attr($value),
                    esc_attr($args['placeholder'] ?? '')
                );
                break;

            case 'url':
                printf(
                    '<input type="url" name="%s[%s]" value="%s" class="regular-text" placeholder="%s" />',
                    esc_attr($this->option_name),
                    esc_attr($name),
                    esc_attr($value),
                    esc_attr($args['placeholder'] ?? '')
                );
                break;

            case 'textarea':
                $rows = isset($args['rows']) ? intval($args['rows']) : 3;
                printf(
                    '<textarea name="%s[%s]" rows="%d" class="large-text code" placeholder="%s">%s</textarea>',
                    esc_attr($this->option_name),
                    esc_attr($name),
                    $rows,
                    esc_attr($args['placeholder'] ?? ''),
                    esc_textarea($value)
                );
                break;

            case 'text':
            default:
                printf(
                    '<input type="text" name="%s[%s]" value="%s" class="regular-text" placeholder="%s" />',
                    esc_attr($this->option_name),
                    esc_attr($name),
                    esc_attr($value),
                    esc_attr($args['placeholder'] ?? '')
                );
                break;
        }

        // Description text comes from register_settings (already translated)
        if (!empty($args['description'])) {
            printf('<p class="description">%s</p>', wp_kses_post($args['description']));
        }
    }

    /**
     * Get agents options for select field
     * (Translation functions used here are safe as this runs later)
     */
    private function get_agents_options() {
        if (!class_exists('DS_Agent_Manager')) {
             // Try to load if missing
             $manager_path = DS_CHAT_INCLUDES_PATH . 'class-agent-manager.php';
             if (file_exists($manager_path)) require_once $manager_path;
             else return [0 => __('خطا: مدیریت عامل یافت نشد', 'ds-chat')];
        }
         // Check again
         if (!class_exists('DS_Agent_Manager')) {
            return [0 => __('خطا: مدیریت عامل یافت نشد', 'ds-chat')];
         }

        $agent_manager = new DS_Agent_Manager();
        $agents = $agent_manager->get_all_agents();

        $options = [0 => __('-- عامل پیشفرض را انتخاب کنید --', 'ds-chat')];
        if (is_array($agents)) {
            foreach ($agents as $agent) {
                 if (isset($agent['id']) && isset($agent['name'])) {
                    $options[$agent['id']] = $agent['name'] . ($agent['status'] !== 'active' ? ' (' . __('غیرفعال', 'ds-chat') . ')' : '');
                 }
            }
        }

        // Ensure current saved value is included even if agent deleted
        $current_options = $this->get_all();
        $current_id = $current_options['default_agent_id'] ?? 0;
        if ($current_id > 0 && !isset($options[$current_id])) {
            $options[$current_id] = sprintf(__('عامل حذف شده (ID: %d)', 'ds-chat'), $current_id);
        }

        return $options;
    }


    /**
     * Sanitize settings (only non-sensitive options)
     */
    public function sanitize_settings($input) {
        $sanitized = [];
        $current_options = get_option($this->option_name, []); // Get currently saved options
        $defaults_local = $this->defaults; // Use the local defaults property

        if (!is_array($input)) {
             // Return current options if input is invalid to prevent data loss
             return $current_options;
        }

        // Loop through the known defaults to process expected keys
        foreach ($defaults_local as $key => $default_value) {
             // Sensitive keys are NOT handled here
             if (in_array($key, [ /* list sensitive keys */ ])) continue;

             if (isset($input[$key])) {
                 $value = $input[$key];
                 // Apply sanitization based on the key
                 switch ($key) {
                     case 'ds_welcome_message':
                         $sanitized[$key] = sanitize_textarea_field(wp_unslash($value)); // Use wp_unslash for textareas
                         break;
                     case 'ds_chat_color':
                         $sanitized[$key] = sanitize_hex_color($value);
                         break;
                    case 'default_agent_id':
                    case 'smart_trigger_delay':
                    case 'max_conversation_length':
                    case 'rate_limit_messages':
                    case 'rate_limit_period':
                        $sanitized[$key] = intval($value);
                        break;
                    case 'enable_chat_widget': // NEW FIELD
                    case 'enable_shared_inbox':
                    case 'enable_smart_trigger':
                    case 'enable_auto_sync':
                    case 'enable_rate_limiting':
                        // Checkbox value will be '1' if checked, or not present if unchecked
                        $sanitized[$key] = ($value == '1') ? 1 : 0;
                        break;
                    case 'auto_sync_frequency':
                         $allowed_frequencies = ['hourly', 'daily', 'weekly'];
                         $sanitized[$key] = in_array($value, $allowed_frequencies) ? sanitize_key($value) : 'daily'; // Use sanitize_key
                         break;
                    default:
                        $sanitized[$key] = sanitize_text_field(wp_unslash($value)); // Use wp_unslash for text fields too
                        break;
                 }
             } else {
                 // If the key is not in the input (e.g., unchecked checkbox), set appropriate default
                 if (in_array($key, ['enable_chat_widget', 'enable_shared_inbox', 'enable_smart_trigger', 'enable_auto_sync', 'enable_rate_limiting'])) { // Added enable_chat_widget
                     $sanitized[$key] = 0; // Unchecked checkbox means 0
                 } else {
                     // For other fields, keep the existing value or the default if not set
                     $sanitized[$key] = $current_options[$key] ?? $default_value;
                 }
             }
        }

        // Merge sanitized input with potentially existing but unsaved options
        // This handles cases where settings pages are split and only partial input is sent
        // However, it's generally safer to return only the keys that were actually processed.
        // Let's return only the sanitized keys based on defaults.
        return $sanitized;
    }


    /**
     * Get all non-sensitive settings stored in the database, merged with defaults.
     */
    public function get_all() {
        $options = get_option($this->option_name, []);
        // Ensure defaults are applied for any missing non-sensitive settings
        return wp_parse_args($options, $this->defaults);
    }
    
    /**
     * Get default settings
     */
    public function get_defaults() {
        return $this->defaults;
    }

    /**
     * Get single setting value. Reads sensitive data from constants if defined,
     * otherwise falls back to non-sensitive options database/defaults.
     */
    public function get($key, $default = null) {
        // Prioritize wp-config.php constants for sensitive data
        switch ($key) {
            case 'ds_api_key':
            case 'deepseek_api_key':
                return defined('DS_CHAT_DEEPSEEK_API_KEY') ? DS_CHAT_DEEPSEEK_API_KEY : '';
            case 'openai_api_key':
                return defined('DS_CHAT_OPENAI_API_KEY') ? DS_CHAT_OPENAI_API_KEY : '';
            case 'anthropic_api_key':
                return defined('DS_CHAT_ANTHROPIC_API_KEY') ? DS_CHAT_ANTHROPIC_API_KEY : '';
            case 'google_api_key':
                return defined('DS_CHAT_GOOGLE_API_KEY') ? DS_CHAT_GOOGLE_API_KEY : '';
            case 'use_external_db':
                return defined('DS_CHAT_USE_EXTERNAL_DB') ? (bool)DS_CHAT_USE_EXTERNAL_DB : false;
            case 'ds_db_host':
                if (!$this->get('use_external_db')) return 'localhost'; // WP default
                return defined('DS_CHAT_EXT_DB_HOST') ? DS_CHAT_EXT_DB_HOST : '';
            case 'ds_db_name':
                 if (!$this->get('use_external_db')) return defined('DB_NAME') ? DB_NAME : ''; // WP DB name
                return defined('DS_CHAT_EXT_DB_NAME') ? DS_CHAT_EXT_DB_NAME : '';
            case 'ds_db_user':
                 if (!$this->get('use_external_db')) return defined('DB_USER') ? DB_USER : ''; // WP DB user
                return defined('DS_CHAT_EXT_DB_USER') ? DS_CHAT_EXT_DB_USER : '';
            case 'ds_db_pass':
                 if (!$this->get('use_external_db')) return defined('DB_PASSWORD') ? DB_PASSWORD : ''; // WP DB pass
                return defined('DS_CHAT_EXT_DB_PASSWORD') ? DS_CHAT_EXT_DB_PASSWORD : '';
            default:
                // For non-sensitive settings, read from WP options merged with defaults
                $options = $this->get_all();
                // Return the value if key exists, otherwise the provided default, otherwise null
                 return $options[$key] ?? $default;
        }
    }


    /**
     * Update a non-sensitive setting in the database.
     */
    public function update($key, $value) {
         // Prevent updating sensitive keys
         if (in_array($key, [ /* list sensitive keys */ ])) {
             trigger_error(sprintf(__('Cannot update sensitive setting "%s" via options. Define it in wp-config.php instead.', 'ds-chat'), $key), E_USER_WARNING);
             return false;
         }

        $options = get_option($this->option_name, []); // Get only saved options
        $options[$key] = $value; // Update the specific key

         // Re-sanitize the entire set before saving? Or trust the input value type?
         // Let's rely on sanitize_settings to handle the full object on save,
         // but maybe basic type check here?
         // For simplicity now, just update and save. Sanitize_settings will run on form submit.
         // However, if calling update() programmatically, ensure value is sanitized first.
         // $sanitized_value = ... apply sanitization based on $key ...
         // $options[$key] = $sanitized_value;

        return update_option($this->option_name, $options);
    }

} // End Class