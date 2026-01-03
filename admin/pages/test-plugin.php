<?php
/**
 * Plugin Functionality Test Page
 * 
 * @package DeepSeek_Chat
 * @since 5.1.0
 */

if (!defined('ABSPATH')) exit;

require_once DS_CHAT_PLUGIN_PATH . 'tests/test-plugin-simple.php';

?>
<div class="wrap ds-admin-page">
    <h1><?php esc_html_e('تست عملکرد پلاگین', 'ds-chat'); ?></h1>
    <p><?php esc_html_e('این صفحه تست‌های جامعی برای بررسی عملکرد پلاگین انجام می‌دهد.', 'ds-chat'); ?></p>
    
    <div style="margin: 20px 0;">
        <a href="<?php echo esc_url(add_query_arg('ds_test', '1')); ?>" class="button button-primary">
            <?php esc_html_e('اجرای تست‌ها', 'ds-chat'); ?>
        </a>
    </div>

    <?php
    if (isset($_GET['ds_test']) && $_GET['ds_test'] === '1') {
        DS_Simple_Plugin_Test::run();
    }
    ?>
</div>

