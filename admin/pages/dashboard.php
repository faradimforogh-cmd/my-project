<?php
if (!defined('ABSPATH')) exit;

// Ensure dependencies are available (passed via include_admin_page in DS_Plugin_Core)
$database = $database ?? null; // Use instance from DS_Plugin_Core if available
$conversation_manager = $conversation_manager ?? null; // Use instance from DS_Plugin_Core if available
$agent_manager = $agent_manager ?? null; // Use instance from DS_Plugin_Core if available
$knowledge_manager = $knowledge_manager ?? null; // Use instance from DS_Plugin_Core if available

// Check if critical classes/objects are missing
if (!class_exists('DS_Shared_Inbox') || !$database || !$conversation_manager || !$agent_manager || !$knowledge_manager) {
    echo '<div class="notice notice-error"><p>' . esc_html__('خطا: یک یا چند مؤلفه اصلی پلاگین (مانند Database, Conversation Manager, Shared Inbox) بارگذاری نشده‌اند. لطفاً پلاگین را غیرفعال و دوباره فعال کنید یا با پشتیبانی تماس بگیرید.', 'ds-chat') . '</p></div>';
    return; // Stop rendering the page if core components are missing
}

// <<<<<===== اصلاح شد: پاس دادن وابستگی‌ها =====>>>>>
// Instantiate Shared_Inbox with dependencies
$shared_inbox = new DS_Shared_Inbox($database, $conversation_manager);
// =====>>>>>

// Get statistics
$stats = $shared_inbox->get_inbox_stats(); // Now uses the correctly instantiated object
$agents = $agent_manager->get_all_agents();
$files = $knowledge_manager->get_all_files();
$active_agents = array_filter($agents, fn($a) => isset($a['status']) && $a['status'] === 'active');

?>
<div class="wrap ds-admin-page" id="ds-dashboard-page">
    <h1>
        <span class="dashicons dashicons-chart-area"></span>
        <?php esc_html_e('داشبورد چت DeepSeek AI Pro', 'ds-chat'); ?>
    </h1>

    <div id="ds-stats-cards">
        <div class="stat-card stat-card-blue">
            <div class="stat-card-content">
                <h3><?php esc_html_e('مکالمات فعال', 'ds-chat'); ?></h3>
                <p class="stat-number"><?php echo number_format_i18n($stats['total_active'] ?? 0); ?></p>
                <span class="stat-icon dashicons dashicons-format-chat"></span>
            </div>
            <div class="stat-card-footer">
                <span class="stat-label"><?php esc_html_e('بر اساس فعالیت اخیر', 'ds-chat'); ?></span>
            </div>
        </div>

        <div class="stat-card stat-card-green">
            <div class="stat-card-content">
                <h3><?php esc_html_e('عامل‌های فعال', 'ds-chat'); ?></h3>
                <p class="stat-number"><?php echo count($active_agents); ?> / <?php echo count($agents); ?></p>
                <span class="stat-icon dashicons dashicons-admin-users"></span>
            </div>
            <div class="stat-card-footer">
                <span class="stat-label"><?php esc_html_e('فعال / کل عامل‌ها', 'ds-chat'); ?></span>
            </div>
        </div>

        <div class="stat-card stat-card-purple">
            <div class="stat-card-content">
                <h3><?php esc_html_e('پایگاه دانش', 'ds-chat'); ?></h3>
                <p class="stat-number"><?php echo number_format_i18n(count($files)); ?></p>
                <span class="stat-icon dashicons dashicons-book"></span>
            </div>
            <div class="stat-card-footer">
                <span class="stat-label"><?php esc_html_e('فایل‌های آموزشی', 'ds-chat'); ?></span>
            </div>
        </div>

        <div class="stat-card stat-card-orange">
            <div class="stat-card-content">
                <h3><?php esc_html_e('مکالمات انسانی', 'ds-chat'); ?></h3>
                <p class="stat-number"><?php echo number_format_i18n($stats['human_takeover'] ?? 0); ?></p>
                <span class="stat-icon dashicons dashicons-businessman"></span>
            </div>
            <div class="stat-card-footer">
                <span class="stat-label"><?php esc_html_e('در انتظار پاسخ اپراتور', 'ds-chat'); ?></span>
            </div>
        </div>
    </div>

    <div class="ds-card ds-quick-actions">
        <h2><?php esc_html_e('دسترسی سریع', 'ds-chat'); ?></h2>
        <div class="ds-actions-grid">
            <a href="<?php echo esc_url(admin_url('admin.php?page=ds-chat-agents')); ?>" class="ds-action-btn ds-action-btn-primary">
                <span class="dashicons dashicons-admin-users"></span>
                <?php esc_html_e('مدیریت عامل‌ها', 'ds-chat'); ?>
            </a>
            <a href="<?php echo esc_url(admin_url('admin.php?page=ds-chat-knowledge')); ?>" class="ds-action-btn ds-action-btn-success">
                <span class="dashicons dashicons-book"></span>
                <?php esc_html_e('مدیریت دانش', 'ds-chat'); ?>
            </a>
            <a href="<?php echo esc_url(admin_url('admin.php?page=ds-chat-crawler')); ?>" class="ds-action-btn ds-action-btn-info">
                <span class="dashicons dashicons-search"></span>
                <?php esc_html_e('وب کراولر', 'ds-chat'); ?>
            </a>
            <a href="<?php echo esc_url(admin_url('admin.php?page=ds-chat-inbox')); ?>" class="ds-action-btn ds-action-btn-warning">
                <span class="dashicons dashicons-email-alt"></span>
                <?php esc_html_e('صندوق مشترک', 'ds-chat'); ?>
            </a>
        </div>
    </div>

    <div class="ds-dashboard-columns">
        <div class="ds-card">
            <h2><?php esc_html_e('عامل‌های اخیر', 'ds-chat'); ?></h2>
            <?php if (!empty($agents)): ?>
                <table class="wp-list-table widefat fixed striped ds-dashboard-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('نام عامل', 'ds-chat'); ?></th>
                            <th><?php esc_html_e('مدل', 'ds-chat'); ?></th>
                            <th><?php esc_html_e('وضعیت', 'ds-chat'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($agents, 0, 5) as $agent): ?>
                            <tr>
                                <td>
                                    <a href="<?php echo esc_url(admin_url('admin.php?page=ds-chat-agents&action=edit&agent_id=' . $agent['id'])); ?>">
                                        <strong><?php echo esc_html($agent['name']); ?></strong>
                                    </a>
                                </td>
                                <td>
                                    <span class="ds-badge ds-badge-<?php echo esc_attr($agent['model_provider'] ?? ''); ?>">
                                        <?php echo esc_html(ucfirst($agent['model_provider'] ?? 'N/A')); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (isset($agent['status']) && $agent['status'] === 'active'): ?>
                                        <span class="ds-status-badge active"><?php esc_html_e('فعال', 'ds-chat'); ?></span>
                                    <?php else: ?>
                                        <span class="ds-status-badge inactive"><?php esc_html_e('غیرفعال', 'ds-chat'); ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                 <p style="margin-top: 15px;"><a href="<?php echo esc_url(admin_url('admin.php?page=ds-chat-agents')); ?>" class="button button-secondary"><?php esc_html_e('مشاهده همه عامل‌ها', 'ds-chat'); ?></a></p>
            <?php else: ?>
                <p><?php esc_html_e('هنوز عاملی ایجاد نشده است.', 'ds-chat'); ?></p>
                <a href="<?php echo esc_url(admin_url('admin.php?page=ds-chat-agents')); ?>" class="button button-primary"><?php esc_html_e('ایجاد اولین عامل', 'ds-chat'); ?></a>
            <?php endif; ?>
        </div>

        <div class="ds-card">
            <h2><?php esc_html_e('اطلاعات سیستم', 'ds-chat'); ?></h2>
            <table class="ds-info-table">
                 <tbody>
                    <tr>
                        <td><strong><?php esc_html_e('نسخه افزونه:', 'ds-chat'); ?></strong></td>
                        <td><?php echo defined('DS_CHAT_VERSION') ? esc_html(DS_CHAT_VERSION) : 'N/A'; ?></td>
                    </tr>
                    <tr>
                        <td><strong><?php esc_html_e('نسخه PHP:', 'ds-chat'); ?></strong></td>
                        <td><?php echo esc_html(PHP_VERSION); ?></td>
                    </tr>
                    <tr>
                        <td><strong><?php esc_html_e('نسخه وردپرس:', 'ds-chat'); ?></strong></td>
                        <td><?php echo esc_html(get_bloginfo('version')); ?></td>
                    </tr>
                    <tr>
                        <td><strong><?php esc_html_e('اتصال دیتابیس:', 'ds-chat'); ?></strong></td>
                        <td>
                            <?php
                            $conn_status = '<span style="color: grey;">' . esc_html__('نامشخص', 'ds-chat') . '</span>';
                            if ($database) {
                                $conn = $database->get_connection($db_error_check);
                                if ($conn) {
                                    $db_type = ($conn instanceof wpdb) ? __('داخلی وردپرس', 'ds-chat') : __('خارجی', 'ds-chat');
                                    $conn_status = '<span style="color: green;">✓ ' . esc_html($db_type) . '</span>';
                                } else {
                                     $conn_status = '<span style="color: red;" title="' . esc_attr($db_error_check ?? '') . '">✗ ' . esc_html__('خطا', 'ds-chat') . '</span>';
                                }
                            }
                            echo $conn_status;
                            ?>
                        </td>
                    </tr>
                     <tr>
                         <td><strong><?php esc_html_e('حافظه PHP:', 'ds-chat'); ?></strong></td>
                         <td><?php echo esc_html(@ini_get('memory_limit')); ?></td>
                     </tr>
                 </tbody>
            </table>
        </div>
    </div>
</div>

<style>
#ds-stats-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 30px; }
.stat-card { background: #fff; border-radius: 12px; padding: 0; box-shadow: 0 2px 8px rgba(0,0,0,.08); overflow: hidden; transition: transform 0.3s ease, box-shadow 0.3s ease; border-left: 5px solid transparent; }
.stat-card:hover { transform: translateY(-4px); box-shadow: 0 4px 16px rgba(0,0,0,.12); }
.stat-card-content { padding: 20px; position: relative; }
.stat-card h3 { margin: 0 0 8px 0; font-size: 13px; color: #64748b; font-weight: 500; text-transform: uppercase; }
.stat-number { font-size: 28px; font-weight: 700; margin: 0; line-height: 1.2; }
.stat-icon { position: absolute; left: 20px; top: 50%; transform: translateY(-50%); font-size: 40px; opacity: 0.15; color: #9ca3af; }
.stat-card-footer { background: #f8fafc; padding: 10px 20px; border-top: 1px solid #e2e8f0; }
.stat-label { font-size: 12px; color: #64748b; }
.stat-card-blue { border-left-color: #3b82f6; } .stat-card-blue .stat-number { color: #2563eb; } .stat-card-blue .stat-icon { color: #3b82f6; }
.stat-card-green { border-left-color: #22c55e; } .stat-card-green .stat-number { color: #16a34a; } .stat-card-green .stat-icon { color: #22c55e; }
.stat-card-purple { border-left-color: #a855f7; } .stat-card-purple .stat-number { color: #9333ea; } .stat-card-purple .stat-icon { color: #a855f7; }
.stat-card-orange { border-left-color: #f97316; } .stat-card-orange .stat-number { color: #ea580c; } .stat-card-orange .stat-icon { color: #f97316; }
.ds-quick-actions { margin-bottom: 30px; }
.ds-actions-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-top: 15px; }
.ds-action-btn { display: flex; align-items: center; justify-content: center; gap: 8px; padding: 12px 18px; border-radius: 8px; text-decoration: none; font-weight: 500; transition: all 0.2s ease; border: 1px solid transparent; color: white; text-align: center; }
.ds-action-btn:hover { transform: translateY(-2px); box-shadow: 0 3px 8px rgba(0,0,0,.1); color: white; }
.ds-action-btn .dashicons { font-size: 18px; line-height: 1; }
.ds-action-btn-primary { background: #4f46e5; border-color: #4f46e5; } .ds-action-btn-primary:hover { background: #4338ca; }
.ds-action-btn-success { background: #16a34a; border-color: #16a34a; } .ds-action-btn-success:hover { background: #15803d; }
.ds-action-btn-info { background: #0ea5e9; border-color: #0ea5e9; } .ds-action-btn-info:hover { background: #0284c7; }
.ds-action-btn-warning { background: #f59e0b; border-color: #f59e0b; } .ds-action-btn-warning:hover { background: #d97706; }
.ds-dashboard-columns { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
.ds-dashboard-table thead th { background: transparent; border-bottom-width: 1px; font-size: 13px; }
.ds-dashboard-table td { padding: 10px 8px; font-size: 13px; }
.ds-info-table { width: 100%; border-collapse: collapse; }
.ds-info-table td { padding: 10px 0; border-bottom: 1px solid #f1f5f9; font-size: 13px; }
.ds-info-table tr:last-child td { border-bottom: none; }
.ds-info-table td:first-child { color: #64748b; padding-left: 10px; }
.ds-badge { display: inline-block; padding: 3px 8px; border-radius: 10px; font-size: 10px; font-weight: 500; line-height: 1.4; text-transform: uppercase; }
.ds-badge-deepseek { background: #dbeafe; color: #1e40af; } .ds-badge-openai { background: #dcfce7; color: #166534; } .ds-badge-claude { background: #fef3c7; color: #92400e; } .ds-badge-gemini { background: #fce7f3; color: #9f1239; }
.ds-status-badge { padding: 4px 10px; border-radius: 15px; font-size: 11px; font-weight: 500; }
.ds-status-badge.active { background-color: #dcfce7; color: #166534; } .ds-status-badge.inactive { background-color: #f3f4f6; color: #4b5563; }
</style>