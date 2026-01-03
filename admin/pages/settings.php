<?php
/**
 * Settings Admin Page
 * Renders the settings page with tabs for different sections.
 * Displays instructions for sensitive settings configured via wp-config.php.
 *
 * @package DeepSeek_Chat
 * @since 4.0.0
 */

// Exit if accessed directly.
if (!defined('ABSPATH')) exit;

// Check user capability
if (!current_user_can('manage_options')) {
    wp_die(__('شما دسترسی لازم برای مشاهده این صفحه را ندارید.', 'ds-chat'));
}

// Get the active tab from the URL, default to 'main_settings'
$active_tab = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : 'main_settings';
?>

<div class="wrap ds-admin-page" id="ds-settings-page">
    <h1>
        <span class="dashicons dashicons-admin-settings"></span>
        <?php esc_html_e('تنظیمات چت DeepSeek AI Pro', 'ds-chat'); ?>
    </h1>

    <p class="description">
        <?php esc_html_e('تنظیمات اصلی و نحوه پیکربندی اتصالات پلاگین را در این بخش مدیریت کنید.', 'ds-chat'); ?>
    </p>

    <h2 class="nav-tab-wrapper">
        <a href="?page=ds-chat-settings&tab=main_settings" class="nav-tab <?php echo $active_tab == 'main_settings' ? 'nav-tab-active' : ''; ?>">
            <?php esc_html_e('تنظیمات اصلی', 'ds-chat'); ?>
        </a>
        <a href="?page=ds-chat-settings&tab=ai_settings" class="nav-tab <?php echo $active_tab == 'ai_settings' ? 'nav-tab-active' : ''; ?>">
            <?php esc_html_e('تنظیمات AI', 'ds-chat'); ?>
        </a>
        <a href="?page=ds-chat-settings&tab=security_settings" class="nav-tab <?php echo $active_tab == 'security_settings' ? 'nav-tab-active' : ''; ?>">
            <?php esc_html_e('امنیت', 'ds-chat'); ?>
        </a>
        <a href="?page=ds-chat-settings&tab=appearance_settings" class="nav-tab <?php echo $active_tab == 'appearance_settings' ? 'nav-tab-active' : ''; ?>">
            <?php esc_html_e('ظاهر', 'ds-chat'); ?>
        </a>
        <a href="?page=ds-chat-settings&tab=notification_settings" class="nav-tab <?php echo $active_tab == 'notification_settings' ? 'nav-tab-active' : ''; ?>">
            <?php esc_html_e('اعلان‌ها', 'ds-chat'); ?>
        </a>
        <a href="?page=ds-chat-settings&tab=api_settings" class="nav-tab <?php echo $active_tab == 'api_settings' ? 'nav-tab-active' : ''; ?>">
            <?php esc_html_e('پیکربندی API', 'ds-chat'); ?>
        </a>
        <a href="?page=ds-chat-settings&tab=db_settings" class="nav-tab <?php echo $active_tab == 'db_settings' ? 'nav-tab-active' : ''; ?>">
            <?php esc_html_e('پیکربندی دیتابیس', 'ds-chat'); ?>
        </a>
        <a href="?page=ds-chat-settings&tab=advanced_settings" class="nav-tab <?php echo $active_tab == 'advanced_settings' ? 'nav-tab-active' : ''; ?>">
            <?php esc_html_e('پیشرفته', 'ds-chat'); ?>
        </a>
        </h2>

    <form method="post" action="options.php">
        <?php
        // Output necessary hidden fields for the settings API (nonce, action, etc.)
        settings_fields('ds_chat_settings_group'); // Matches the group name in register_setting()
        ?>

        <div class="ds-tab-content <?php echo $active_tab == 'main_settings' ? 'ds-tab-active' : ''; ?>">
            <?php do_settings_sections('ds-chat-settings-main'); ?>
        </div>

        <div class="ds-tab-content <?php echo $active_tab == 'api_settings' ? 'ds-tab-active' : ''; ?>">
            <?php
            // Render the 'ds_config_info_settings' section (contains instructions and test buttons)
            // The third argument ('ds-chat-settings-api') should match the page slug used in add_settings_section.
            do_settings_sections('ds-chat-settings-api');
            ?>
        </div>

        <div class="ds-tab-content <?php echo $active_tab == 'ai_settings' ? 'ds-tab-active' : ''; ?>">
            <?php do_settings_sections('ds-chat-settings-ai'); ?>
            <?php submit_button(__('ذخیره تنظیمات AI', 'ds-chat')); ?>
        </div>

        <div class="ds-tab-content <?php echo $active_tab == 'security_settings' ? 'ds-tab-active' : ''; ?>">
            <?php do_settings_sections('ds-chat-settings-security'); ?>
            <?php submit_button(__('ذخیره تنظیمات امنیتی', 'ds-chat')); ?>
        </div>

        <div class="ds-tab-content <?php echo $active_tab == 'appearance_settings' ? 'ds-tab-active' : ''; ?>">
            <?php do_settings_sections('ds-chat-settings-appearance'); ?>
            <?php submit_button(__('ذخیره تنظیمات ظاهر', 'ds-chat')); ?>
        </div>

        <div class="ds-tab-content <?php echo $active_tab == 'notification_settings' ? 'ds-tab-active' : ''; ?>">
            <?php do_settings_sections('ds-chat-settings-notifications'); ?>
            <?php submit_button(__('ذخیره تنظیمات اعلان‌ها', 'ds-chat')); ?>
        </div>

        <div class="ds-tab-content <?php echo $active_tab == 'db_settings' ? 'ds-tab-active' : ''; ?>">
            <?php
            // Render the 'ds_db_config_info_settings' section (contains instructions and test button)
            // The third argument ('ds-chat-settings-db') should match the page slug used in add_settings_section.
            do_settings_sections('ds-chat-settings-db');
            ?>
        </div>

        <div class="ds-tab-content <?php echo $active_tab == 'advanced_settings' ? 'ds-tab-active' : ''; ?>">
            <?php do_settings_sections('ds-chat-settings-advanced'); ?>
            <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd;">
                <h3><?php esc_html_e('صادرات و واردات تنظیمات', 'ds-chat'); ?></h3>
                <p class="description"><?php esc_html_e('می‌توانید تنظیمات را صادر کرده و در جای دیگر وارد کنید.', 'ds-chat'); ?></p>
                <p>
                    <button type="button" id="ds-export-settings" class="button button-secondary">
                        <span class="dashicons dashicons-download" style="vertical-align: middle;"></span>
                        <?php esc_html_e('صادرات تنظیمات', 'ds-chat'); ?>
                    </button>
                    <button type="button" id="ds-import-settings" class="button button-secondary">
                        <span class="dashicons dashicons-upload" style="vertical-align: middle;"></span>
                        <?php esc_html_e('واردات تنظیمات', 'ds-chat'); ?>
                    </button>
                    <input type="file" id="ds-import-file" accept=".json" style="display: none;">
                </p>
                <div id="ds-import-export-result" style="margin-top: 10px;"></div>
            </div>
            <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd;">
                <h3><?php esc_html_e('عملیات پیشرفته', 'ds-chat'); ?></h3>
                <p>
                    <button type="button" id="ds-clear-cache" class="button button-secondary">
                        <span class="dashicons dashicons-update" style="vertical-align: middle;"></span>
                        <?php esc_html_e('پاک کردن کش', 'ds-chat'); ?>
                    </button>
                    <button type="button" id="ds-reset-settings" class="button button-link-delete">
                        <span class="dashicons dashicons-undo" style="vertical-align: middle;"></span>
                        <?php esc_html_e('بازنشانی به پیش‌فرض', 'ds-chat'); ?>
                    </button>
                </p>
                <div id="ds-advanced-actions-result" style="margin-top: 10px;"></div>
            </div>
            <?php submit_button(__('ذخیره تنظیمات پیشرفته', 'ds-chat')); ?>
        </div>

        <?php
        // Output the save settings button only if the active tab allows saving (e.g., Main Settings)
        // Or always show it if any tab might have saveable options in the future.
        // For now, let's show it only on the main tab as others are informational.
        if ($active_tab == 'main_settings') {
             submit_button(__('ذخیره تنظیمات اصلی', 'ds-chat'));
        } elseif (in_array($active_tab, ['api_settings', 'db_settings'])) {
             echo '<p class="description" style="margin-top: 20px;">' . __('تنظیمات API و دیتابیس از طریق فایل `wp-config.php` مدیریت می‌شوند و در این صفحه قابل تغییر نیستند.', 'ds-chat') . '</p>';
             // Optionally add a general 'Test Connections' button here if useful
        }

        ?>
    </form>
</div><style>
/* Basic styles for tabs - can be moved to admin-style.css */
.ds-tab-content {
    display: none;
    padding-top: 20px;
    /* Removed border/background from here, rely on form-table or card styling */
}
.ds-tab-content.ds-tab-active {
    display: block;
    animation: dsFadeIn 0.5s ease-in-out;
}
@keyframes dsFadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}
/* Style for instruction sections */
.ds-tab-content .notice {
    margin-top: 0; /* Align notice with top */
}
.ds-tab-content pre {
     max-width: 100%;
     overflow-x: auto; /* Allow horizontal scroll for long code lines */
}
</style>

<script>
// Basic JavaScript for handling tabs (optional, can enhance user experience)
jQuery(document).ready(function($) {
    // Optional: Add smooth scrolling or other JS enhancements if needed.
    // Ensure test buttons work (should be handled by admin-script.js via IDs)
});
</script>