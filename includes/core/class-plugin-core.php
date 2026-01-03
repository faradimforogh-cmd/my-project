<?php
/**
 * Plugin Core Class
 * Initializes the plugin, loads dependencies, and manages admin assets.
 * Updated to include Select2 for better UI and to fix theme conflicts.
 *
 * @package DeepSeek_Chat
 * @since 4.0.0
 * @path includes/class-plugin-core.php
 */

if (!defined('ABSPATH')) exit;

class DS_Plugin_Core {

    private static $instance = null;
    private $database;
    private $settings;
    private $agent_manager;
    private $knowledge_manager;
    private $conversation_manager;
    private $ai_orchestrator;

    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        if (class_exists('DS_Database')) $this->database = new DS_Database();
        else { 
            if (class_exists('DS_Error_Handler')) {
                DS_Error_Handler::critical('DS_Database class missing during core init.', ['component' => 'plugin_core']);
            } else {
                error_log('DS Chat CRITICAL Error: DS_Database class missing during core init.');
            }
            return; 
        }

        if (class_exists('DS_Settings')) $this->settings = new DS_Settings();
        else { 
            if (class_exists('DS_Error_Handler')) {
                DS_Error_Handler::critical('DS_Settings class missing during core init.', ['component' => 'plugin_core']);
            } else {
                error_log('DS Chat CRITICAL Error: DS_Settings class missing during core init.');
            }
            return; 
        }

        $this->load_dependencies();
        $this->init_hooks();
    }

    private function load_dependencies() {
        // Load security helper first
        $this->require_include_file('class-security-helper.php', true);
        
        // Load error handler
        $this->require_include_file('class-error-handler.php', true);
        
        // Load performance monitor
        $this->require_include_file('class-performance-monitor.php', true);
        
        // Load language manager
        $this->require_include_file('class-language-manager.php', true);
        if (class_exists('DS_Language_Manager')) {
            DS_Language_Manager::instance();
        }
        
        // Load analytics manager
        $this->require_include_file('class-analytics-manager.php', true);
        if (class_exists('DS_Analytics_Manager')) {
            $analytics = DS_Analytics_Manager::instance();
            $analytics->create_table();
        }
        
        $interface_loaded = $this->require_include_file('providers/interface-ai-provider.php', true);
        if (!$interface_loaded) {
             add_action('admin_notices', function() {
                echo '<div class="notice notice-error"><p>DS Chat Critical Error: AI Provider Interface not found.</p></div>';
             });
             return;
        }

        $this->require_include_file('providers/class-deepseek-provider.php');
        $this->require_include_file('providers/class-openai-provider.php');
        $this->require_include_file('providers/class-claude-provider.php');
        $this->require_include_file('providers/class-gemini-provider.php');

        if ($this->require_include_file('class-ai-orchestrator.php') && class_exists('DS_AI_Orchestrator')) {
            $this->ai_orchestrator = new DS_AI_Orchestrator();
        } else {
             if (class_exists('DS_Error_Handler')) {
                 DS_Error_Handler::error('AI Orchestrator class file missing or class not defined.', ['component' => 'plugin_core']);
             } else {
                 error_log('DS Chat Error: AI Orchestrator class file missing or class not defined.');
             }
        }

        $this->require_include_file('class-file-processor.php');

        if ($this->require_include_file('class-agent-manager.php') && class_exists('DS_Agent_Manager')) {
             $this->agent_manager = new DS_Agent_Manager();
        }
        if ($this->require_include_file('class-knowledge-manager.php') && class_exists('DS_Knowledge_Manager')) {
             $this->knowledge_manager = new DS_Knowledge_Manager();
        }
        if ($this->require_include_file('class-conversation-manager.php') && class_exists('DS_Conversation_Manager')) {
             $this->conversation_manager = new DS_Conversation_Manager();
        }

        $this->require_include_file('knowledge/class-knowledge-group.php');
        $this->require_include_file('class-agent.php');
        $this->require_include_file('frontend-output.php');

        if ($this->require_include_file('class-rest-controller.php') && class_exists('DS_REST_Controller')) {
             new DS_REST_Controller();
        }
        if ($this->require_include_file('class-ajax-handler.php') && class_exists('DS_AJAX_Handler')) {
             new DS_AJAX_Handler();
        }
        if ($this->require_include_file('class-shared-inbox.php') && class_exists('DS_Shared_Inbox')) {
             // Pass dependencies explicitly
             if ($this->database && $this->conversation_manager) {
                new DS_Shared_Inbox($this->database, $this->conversation_manager);
             } else {
                if (class_exists('DS_Error_Handler')) {
                    DS_Error_Handler::error('Cannot instantiate DS_Shared_Inbox due to missing dependencies.', ['component' => 'plugin_core']);
                } else {
                    error_log('DS Chat Error: Cannot instantiate DS_Shared_Inbox due to missing dependencies.');
                }
             }
        }
        if ($this->require_include_file('class-shortcode-handler.php') && class_exists('DS_Shortcode_Handler')) {
             new DS_Shortcode_Handler();
        }
    }

     private function require_include_file($relative_path, $is_critical = false) {
         $file_path = DS_CHAT_INCLUDES_PATH . $relative_path;
         if (file_exists($file_path)) {
             require_once $file_path;
             return true;
         } else {
              $log_level = $is_critical ? 'CRITICAL Error' : 'Error';
              $error_msg = sprintf("DS Chat Core %s: Required file not found at: %s", $log_level, $file_path);
              if (class_exists('DS_Error_Handler')) {
                  $level = $is_critical ? DS_Error_Handler::LEVEL_CRITICAL : DS_Error_Handler::LEVEL_ERROR;
                  DS_Error_Handler::log($error_msg, $level, ['file_path' => $file_path, 'component' => 'plugin_core']);
              } else {
                  error_log($error_msg);
              }
              trigger_error(sprintf("DS Chat Core Error: Required file '%s' not found.", esc_html($relative_path)), E_USER_WARNING);
              return false;
         }
     }

    private function init_hooks() {
        if (is_admin()) {
            add_action('admin_menu', [$this, 'register_admin_menu']);
            add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
            add_action('admin_notices', [$this, 'admin_notices']);
        }

        add_action('wp_enqueue_scripts', [$this, 'enqueue_frontend_assets']);
        add_action('wp_footer', 'ds_chatbox_html', 100);
        add_action('init', [$this, 'load_web_crawler']);
    }

    public function load_web_crawler() {
        if ($this->require_include_file('class-web-crawler.php') && class_exists('DS_Web_Crawler')) {
            new DS_Web_Crawler();
        } else {
             if (class_exists('DS_Error_Handler')) {
                 DS_Error_Handler::info('Web Crawler functionality might be unavailable.', ['component' => 'plugin_core']);
             } else {
                 error_log('DS Chat Info: Web Crawler functionality might be unavailable.');
             }
        }
    }

    public function register_admin_menu() {
        if (!function_exists('add_menu_page') || !function_exists('add_submenu_page')) {
             if (class_exists('DS_Error_Handler')) {
                 DS_Error_Handler::error('Core WordPress menu functions not available.', ['component' => 'plugin_core']);
             } else {
                 error_log('DS Chat Error: Core WordPress menu functions not available.');
             }
             return;
        }

        $page_title_main = __('چت DeepSeek AI Pro', 'ds-chat');
        $menu_title_main = __('چت DeepSeek', 'ds-chat');
        $capability = 'manage_options';
        $menu_slug_main = 'ds-chat-dashboard';

        // Main Menu
        add_menu_page(
            $page_title_main, $menu_title_main, $capability, $menu_slug_main,
            [$this, 'render_dashboard_page'], 'dashicons-format-chat', 6
        );

        // Submenus
        add_submenu_page($menu_slug_main, __('داشبورد', 'ds-chat'), __('داشبورد', 'ds-chat'), $capability, $menu_slug_main, [$this, 'render_dashboard_page']);
        add_submenu_page($menu_slug_main, __('عامل‌های هوش مصنوعی', 'ds-chat'), __('عامل‌ها', 'ds-chat'), $capability, 'ds-chat-agents', [$this, 'render_agents_page']);
        
        // Reordered: Knowledge Groups BEFORE Knowledge Base
        add_submenu_page($menu_slug_main, __('گروه‌های دانش', 'ds-chat'), __('گروه‌های دانش', 'ds-chat'), $capability, 'ds-chat-knowledge-groups', [$this, 'render_knowledge_groups_page']);
        add_submenu_page($menu_slug_main, __('پایگاه دانش', 'ds-chat'), __('پایگاه دانش', 'ds-chat'), $capability, 'ds-chat-knowledge', [$this, 'render_knowledge_page']);
        
        add_submenu_page($menu_slug_main, __('وب کراولر', 'ds-chat'), __('وب کراولر', 'ds-chat'), $capability, 'ds-chat-crawler', [$this, 'render_crawler_page']);
        add_submenu_page($menu_slug_main, __('صندوق مشترک', 'ds-chat'), __('صندوق مشترک', 'ds-chat'), $capability, 'ds-chat-inbox', [$this, 'render_inbox_page']);
        add_submenu_page($menu_slug_main, __('مکالمات', 'ds-chat'), __('مکالمات', 'ds-chat'), $capability, 'ds-chat-conversations', [$this, 'render_conversations_page']);
        add_submenu_page($menu_slug_main, __('تحلیل و آمار', 'ds-chat'), __('تحلیل و آمار', 'ds-chat'), $capability, 'ds-chat-analytics', [$this, 'render_analytics_page']);
        add_submenu_page($menu_slug_main, __('تولید کد ویجت', 'ds-chat'), __('کد ویجت', 'ds-chat'), $capability, 'ds-chat-embed', [$this, 'render_embed_page']);
        add_submenu_page($menu_slug_main, __('تست عملکرد', 'ds-chat'), __('تست عملکرد', 'ds-chat'), $capability, 'ds-chat-test', [$this, 'render_test_page']);
        add_submenu_page($menu_slug_main, __('تنظیمات', 'ds-chat'), __('تنظیمات', 'ds-chat'), $capability, 'ds-chat-settings', [$this, 'render_settings_page']);
    }


    public function enqueue_admin_assets($hook) {
        if (strpos($hook, 'ds-chat-') === false) return;

        $assets_base_url = defined('DS_CHAT_ASSETS_URL') ? DS_CHAT_ASSETS_URL : DS_CHAT_PLUGIN_URL . 'assets/';
        $admin_css_url = $assets_base_url . 'css/admin-style.css';
        $admin_js_url = $assets_base_url . 'js/admin-script.js';

        // --- Fix for Theme Conflict & Better UI ---
        // Enqueue Select2 from CDN (version 4.0.13 is stable and works with jQuery 3.x)
        // Note: jQuery Migrate warnings are from Select2's internal code, not critical
        wp_enqueue_style('select2', 'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css', [], '4.0.13');
        wp_enqueue_script('select2', 'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js', ['jquery'], '4.0.13', true);

        // Enqueue Admin Styles & Scripts
        wp_enqueue_style('ds-admin-style', $admin_css_url, ['select2'], DS_CHAT_VERSION);
        wp_enqueue_script('ds-admin-script', $admin_js_url, ['jquery', 'wp-i18n', 'select2'], DS_CHAT_VERSION, true);
        
        // Enqueue Analytics scripts for analytics page
        if (defined('DS_CHAT_ANALYTICS_HOOK') && $hook === DS_CHAT_ANALYTICS_HOOK) {
            $analytics_js_url = $assets_base_url . 'js/analytics.js';
            wp_enqueue_script('ds-analytics-script', $analytics_js_url, ['jquery'], DS_CHAT_VERSION, true);
        }

        // Add inline script to automatically apply Select2 to our plugin's select elements
        // Note: jQuery Migrate warnings from Select2 are harmless and can be ignored
        wp_add_inline_script('ds-admin-script', 'jQuery(document).ready(function($) { if($.fn.select2) { $(".ds-admin-page select:not(.no-select2)").select2({ dir: "rtl", width: "100%" }); } });');

        if (function_exists('wp_set_script_translations')) {
             wp_set_script_translations('ds-admin-script', 'ds-chat', DS_CHAT_PLUGIN_PATH . 'languages');
        }
        
        // Get current admin user name
        $current_user = wp_get_current_user();
        $admin_name = $current_user->exists() ? $current_user->display_name : 'Admin';

        wp_localize_script('ds-admin-script', 'dsAdminData', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'restUrl' => esc_url_raw(get_rest_url(null, 'ds-chat/v1/')),
            'nonce' => wp_create_nonce('ds_admin_nonce'),
            'restNonce' => wp_create_nonce('wp_rest'),
            'adminName' => $admin_name,
            'i18n' => [
                'confirm_delete' => __('آیا از حذف این مورد اطمینان دارید؟', 'ds-chat'),
                'error' => __('خطا', 'ds-chat'),
                'success' => __('موفقیت', 'ds-chat'),
                'loading' => __('در حال بارگذاری...', 'ds-chat'),
                'copied' => __('کپی شد!', 'ds-chat'),
            ],
             'aiModels' => $this->get_ai_models_for_js(),
        ]);
    }

    private function get_ai_models_for_js() {
        $models_by_provider = [];
        if ($this->ai_orchestrator && method_exists($this->ai_orchestrator, 'get_all_providers')) {
             $providers = $this->ai_orchestrator->get_all_providers();
             foreach ($providers as $key => $provider_instance) {
                  if ($provider_instance instanceof DS_AI_Provider_Interface) {
                       $models_by_provider[$key] = $provider_instance->get_available_models();
                  }
             }
        } else {
             // Fallback defaults if orchestrator isn't ready
             $models_by_provider = [
                'deepseek' => ['deepseek-chat' => 'DeepSeek Chat', 'deepseek-reasoner' => 'DeepSeek Reasoner'],
                'openai' => ['gpt-4o' => 'GPT-4o', 'gpt-3.5-turbo' => 'GPT-3.5 Turbo']
             ];
        }
        return $models_by_provider;
    }


    public function enqueue_frontend_assets() {
        if (!$this->settings) {
             if (class_exists('DS_Error_Handler')) {
                 DS_Error_Handler::error('Settings object not available for frontend assets.', ['component' => 'plugin_core']);
             } else {
                 error_log("DS Chat Frontend Assets Error: Settings object not available.");
             }
             return;
        }

        $assets_base_url = defined('DS_CHAT_ASSETS_URL') ? DS_CHAT_ASSETS_URL : DS_CHAT_PLUGIN_URL . 'assets/';
        $chat_css_url = $assets_base_url . 'css/chat-style.css';
        $chat_js_url = $assets_base_url . 'js/chat-script.js';
        
        // Modern UI assets (v5.0+) - Temporarily disabled due to conflicts with lead form
        // $chat_modern_css_url = $assets_base_url . 'css/chat-modern-ui.css';
        // $chat_modern_js_url = $assets_base_url . 'js/chat-modern-ui.js';

        // Cache busting is handled by version number; avoid time() to respect browser/CDN caching.
        wp_enqueue_style('ds-chat-style', $chat_css_url, [], DS_CHAT_VERSION);
        // wp_enqueue_style('ds-chat-modern-ui', $chat_modern_css_url, ['ds-chat-style'], DS_CHAT_VERSION);
        wp_enqueue_script('ds-chat-script', $chat_js_url, ['jquery'], DS_CHAT_VERSION, true);
        // wp_enqueue_script('ds-chat-modern-ui', $chat_modern_js_url, ['ds-chat-script'], DS_CHAT_VERSION, true);
        
        // Enqueue Language Manager
        $language_js_url = $assets_base_url . 'js/language-manager.js';
        wp_enqueue_script('ds-language-manager', $language_js_url, ['jquery', 'ds-chat-script'], DS_CHAT_VERSION, true);
        
        // Enqueue Voice Manager
        $voice_js_url = $assets_base_url . 'js/voice-manager.js';
        wp_enqueue_script('ds-voice-manager', $voice_js_url, ['jquery', 'ds-chat-script'], DS_CHAT_VERSION, true);

        $settings_all = $this->settings->get_all();
        $main_color = $settings_all['ds_chat_color'] ?? '#2563eb';
        $darker_color = $this->adjust_brightness($main_color, -30);

        $welcome_message_raw = $settings_all['ds_welcome_message'] ?? 'Hello! How can I help you today?';
        $welcome_message_translated = __($welcome_message_raw, 'ds-chat');


        wp_localize_script('ds-chat-script', 'dsChatData', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'restUrl' => esc_url_raw(get_rest_url(null, 'ds-chat/v1/')),
            'nonce' => wp_create_nonce('ds_chat_nonce'),
            'assetsUrl' => esc_url($assets_base_url),
            'settings' => [
                'welcomeMessage' => $welcome_message_translated,
                'primaryColor' => $main_color,
                'smartTrigger' => !empty($settings_all['enable_smart_trigger']),
                'smartTriggerDelay' => intval($settings_all['smart_trigger_delay'] ?? 10),
                'defaultAgentId' => intval($settings_all['default_agent_id'] ?? 1),
                // Appearance settings
                'chatPosition' => $settings_all['chat_position'] ?? 'bottom-right',
                'chatSize' => $settings_all['chat_size'] ?? 'medium',
                'chatTheme' => $settings_all['chat_theme'] ?? 'light',
                'enableAnimations' => !empty($settings_all['enable_animations']),
                'enableSound' => !empty($settings_all['enable_sound']),
                'customCss' => $settings_all['custom_css'] ?? '',
            ],
            'css_vars' => [
                 'main_color' => $main_color,
                 'gradient' => "linear-gradient(135deg, {$main_color}, {$darker_color})"
            ]
        ]);
    }

    public function admin_notices() {
        if (!$this->settings || !method_exists($this->settings, 'get')) return;
        if (!isset($_GET['page']) || strpos($_GET['page'], 'ds-chat-') === false) return;

        $missing_keys = [];
        if (empty($this->settings->get('deepseek_api_key'))) $missing_keys[] = 'DeepSeek (DS_CHAT_DEEPSEEK_API_KEY)';
        
        if (!empty($missing_keys)) {
            // Optional: Display notice.
        }
    }

    private function include_admin_page($page_name) {
         $page_path = DS_CHAT_ADMIN_PATH . 'pages/' . sanitize_file_name($page_name) . '.php';
         if (file_exists($page_path)) {
             // Extract variables for use in the included page
             $database = $this->database;
             $settings = $this->settings;
             $agent_manager = $this->agent_manager;
             $knowledge_manager = $this->knowledge_manager;
             $conversation_manager = $this->conversation_manager;
             $ai_orchestrator = $this->ai_orchestrator;
             
             // Add analytics manager if available
             if (class_exists('DS_Analytics_Manager')) {
                 $analytics = DS_Analytics_Manager::instance();
             }
             
             include $page_path;
         } else {
              echo '<div class="wrap"><h2>' . esc_html__('خطا', 'ds-chat') . '</h2><p>' . sprintf(esc_html__('فایل صفحه مدیریت (%s) یافت نشد.', 'ds-chat'), esc_html($page_name)) . '</p></div>';
         }
     }
    public function render_dashboard_page() { $this->include_admin_page('dashboard'); }
    public function render_agents_page() { $this->include_admin_page('agents'); }
    public function render_knowledge_page() { $this->include_admin_page('knowledge-base'); }
    public function render_knowledge_groups_page() { $this->include_admin_page('knowledge-groups'); }
    public function render_crawler_page() { $this->include_admin_page('web-crawler'); }
    public function render_inbox_page() { $this->include_admin_page('shared-inbox'); }
    public function render_conversations_page() { $this->include_admin_page('conversations'); }
    public function render_analytics_page() { $this->include_admin_page('analytics'); }
    public function render_embed_page() { $this->include_admin_page('embed-generator'); }
    public function render_test_page() { $this->include_admin_page('test-plugin'); }
    public function render_settings_page() { $this->include_admin_page('settings'); }

    public static function activate() {
         flush_rewrite_rules();
         if (class_exists('DS_Database')) {
             $db = new DS_Database();
             $db->create_tables();
         }
         if (class_exists('DS_Error_Handler')) {
             DS_Error_Handler::info('Plugin Activated.', ['component' => 'plugin_core']);
         } else {
             error_log('DS Chat: Plugin Activated.');
         }
    }

    public static function deactivate() {
         flush_rewrite_rules();
         wp_clear_scheduled_hook('ds_auto_sync_web_sources');
         if (class_exists('DS_Error_Handler')) {
             DS_Error_Handler::info('Plugin Deactivated.', ['component' => 'plugin_core']);
         } else {
             error_log('DS Chat: Deactivated.');
         }
    }

    private function adjust_brightness($hex, $steps) {
        $hex = str_replace('#', '', (string)$hex);
         if (strlen($hex) !== 6) return '#000000';
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        $r = max(0, min(255, $r + $steps));
        $g = max(0, min(255, $g + $steps));
        $b = max(0, min(255, $b + $steps));
         $r_hex = str_pad(dechex($r), 2, '0', STR_PAD_LEFT);
         $g_hex = str_pad(dechex($g), 2, '0', STR_PAD_LEFT);
         $b_hex = str_pad(dechex($b), 2, '0', STR_PAD_LEFT);
        return sprintf('#%s%s%s', $r_hex, $g_hex, $b_hex);
    }

    public function get_database() { return $this->database; }
    public function get_settings() { return $this->settings; }
    public function get_agent_manager() { return $this->agent_manager ?? null; }
    public function get_knowledge_manager() { return $this->knowledge_manager ?? null; }
    public function get_conversation_manager() { return $this->conversation_manager ?? null; }
    public function get_ai_orchestrator() { return $this->ai_orchestrator ?? null; }

}