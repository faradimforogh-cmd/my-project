<?php
/**
 * Conversations Admin Page
 * Displays a list of leads and allows viewing/managing conversations.
 * Includes deletion capability.
 *
 * @package DeepSeek_Chat
 * @since 4.0.0
 * @path admin/pages/conversations.php
 */

if (!defined('ABSPATH')) exit;

if (!current_user_can('manage_options')) {
    wp_die(__('شما دسترسی لازم برای مشاهده این صفحه را ندارید.', 'ds-chat'));
}

// Ensure necessary classes are available
if (!class_exists('DS_Conversation_Manager')) {
     echo '<div class="notice notice-error"><p>' . esc_html__('خطا: کلاس مدیریت مکالمات بارگذاری نشده است.', 'ds-chat') . '</p></div>';
     return;
}

global $wpdb;
$db = new DS_Database();
$leads_table = $db->table('leads');
$conv_table = $db->table('conversations');

$leads = [];
$conn = $db->get_connection($db_error);

if ($conn) {
    $query = "
        SELECT l.*,
               CASE WHEN c.id IS NOT NULL THEN 1 ELSE 0 END as has_conversation_record
        FROM {$leads_table} l
        LEFT JOIN {$conv_table} c ON l.id = c.lead_id
        ORDER BY l.date_created DESC
        LIMIT 1000";

    if ($conn instanceof wpdb) {
        $leads = $conn->get_results($query, ARRAY_A);
    } elseif ($conn instanceof mysqli) {
        $result = $conn->query($query);
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $leads[] = $row;
            }
        }
    }
    if ($leads === null) {
         error_log("Conversations Page DB Error.");
         $leads = [];
    }
} else {
    echo '<div class="notice notice-warning"><p>' . esc_html__('خطا در اتصال به دیتابیس.', 'ds-chat') . '</p></div>';
}

?>

<div class="wrap ds-admin-page" id="ds-conversations-page">
    <h1>
        <span class="dashicons dashicons-format-chat"></span>
        <?php esc_html_e('مکالمات کاربران', 'ds-chat'); ?>
    </h1>

    <div class="ds-card">
        <p class="description">
            <?php esc_html_e('در این صفحه می‌توانید لیست کاربرانی که اطلاعات تماس خود را ثبت کرده‌اند مشاهده کنید و مکالمات آن‌ها با هوش مصنوعی یا اپراتور را بازبینی یا حذف نمایید.', 'ds-chat'); ?>
        </p>

        <?php if (!empty($leads)): ?>
            <table class="wp-list-table widefat fixed striped" id="ds-conversations-table">
                <thead>
                    <tr>
                        <th scope="col" class="manage-column column-name"><?php esc_html_e('نام', 'ds-chat'); ?></th>
                        <th scope="col" class="manage-column column-phone"><?php esc_html_e('شماره تماس', 'ds-chat'); ?></th>
                        <th scope="col" class="manage-column column-date"><?php esc_html_e('تاریخ ثبت', 'ds-chat'); ?></th>
                        <th scope="col" class="manage-column column-status"><?php esc_html_e('وضعیت مکالمه', 'ds-chat'); ?></th>
                        <th scope="col" class="manage-column column-actions"><?php esc_html_e('عملیات', 'ds-chat'); ?></th>
                    </tr>
                </thead>
                <tbody id="ds-conversations-table-body">
                    <?php foreach ($leads as $lead): ?>
                        <tr data-lead-id="<?php echo esc_attr($lead['id']); ?>" data-name="<?php echo esc_attr($lead['name']); ?>">
                            <td class="column-name">
                                <strong><?php echo esc_html($lead['name']); ?></strong>
                                <?php if (!empty($lead['email'])): ?>
                                    <br><small><?php echo esc_html($lead['email']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="column-phone">
                                <?php echo esc_html($lead['phone']); ?>
                            </td>
                            <td class="column-date">
                                <?php
                                if (class_exists('DS_Date_Converter')) {
                                    echo esc_html(DS_Date_Converter::to_jalali($lead['date_created'], 'Y/m/d H:i'));
                                } else {
                                    $timestamp = strtotime($lead['date_created']);
                                    echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $timestamp));
                                }
                                ?>
                            </td>
                            <td class="column-status">
                                <?php
                                $has_conversation = !empty($lead['has_conversation_record']);
                                if ($has_conversation) {
                                    echo '<span class="ds-status-badge active"><span class="dashicons dashicons-yes"></span> ' . esc_html__('دارای مکالمه', 'ds-chat') . '</span>';
                                } else {
                                    echo '<span class="ds-status-badge"><span class="dashicons dashicons-minus"></span> ' . esc_html__('بدون مکالمه', 'ds-chat') . '</span>';
                                }
                                ?>
                            </td>
                            <td class="column-actions">
                                <button type="button" class="button button-secondary ds-view-conversation" data-lead-id="<?php echo esc_attr($lead['id']); ?>" <?php disabled(!$has_conversation); ?>>
                                    <span class="dashicons dashicons-visibility"></span> <?php esc_html_e('مشاهده', 'ds-chat'); ?>
                                </button>
                                <button type="button" class="button button-link-delete ds-delete-conversation" data-lead-id="<?php echo esc_attr($lead['id']); ?>">
                                    <span class="dashicons dashicons-trash"></span>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                 <tfoot>
                    <tr>
                        <th scope="col" class="manage-column column-name"><?php esc_html_e('نام', 'ds-chat'); ?></th>
                        <th scope="col" class="manage-column column-phone"><?php esc_html_e('شماره تماس', 'ds-chat'); ?></th>
                        <th scope="col" class="manage-column column-date"><?php esc_html_e('تاریخ ثبت', 'ds-chat'); ?></th>
                        <th scope="col" class="manage-column column-status"><?php esc_html_e('وضعیت مکالمه', 'ds-chat'); ?></th>
                        <th scope="col" class="manage-column column-actions"><?php esc_html_e('عملیات', 'ds-chat'); ?></th>
                    </tr>
                </tfoot>
            </table>
        <?php else: ?>
            <div class="ds-empty-state">
                <span class="dashicons dashicons-admin-users"></span>
                <p><?php esc_html_e('هنوز هیچ کاربری اطلاعات تماس خود را ثبت نکرده است.', 'ds-chat'); ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>

<div id="ds-conversation-modal" class="ds-modal" style="display: none;">
    <div class="ds-modal-content ds-modal-large">
        <div class="ds-modal-header">
            <h2 id="ds-conv-modal-title"><?php esc_html_e('مکالمه کاربر:', 'ds-chat'); ?> <span id="ds-conv-modal-username"></span></h2>
            <button type="button" class="ds-modal-close" aria-label="<?php esc_attr_e('بستن', 'ds-chat'); ?>">&times;</button>
        </div>
        <div class="ds-modal-body" id="ds-conversation-body" tabindex="0">
            <p class="loading-text"><?php esc_html_e('در حال بارگذاری مکالمه...', 'ds-chat'); ?></p>
        </div>
        <div class="ds-modal-footer">
            <button type="button" class="button button-secondary ds-modal-close"><?php esc_html_e('بستن', 'ds-chat'); ?></button>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    $('.ds-modal-close').on('click', function() {
        $(this).closest('.ds-modal').fadeOut();
    });
    $('.ds-modal').on('click', function(e) {
        if (e.target === this) {
            $(this).fadeOut();
        }
    });
});
</script>