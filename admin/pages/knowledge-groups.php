<?php
/**
 * Knowledge Groups Admin Page
 * Updated: Cleaned up inline styles, relies on admin-style.css.
 *
 * @package DeepSeek_Chat
 * @since 4.4.0
 * @path admin/pages/knowledge-groups.php
 */

if (!defined('ABSPATH')) exit;

$knowledge_group = null;
$groups = [];

if (class_exists('DS_Knowledge_Group')) {
    $knowledge_group = new DS_Knowledge_Group();
    $groups = $knowledge_group->get_all_groups();
} else {
     echo '<div class="notice notice-error"><p>' . esc_html__('خطا: کلاس DS_Knowledge_Group یافت نشد.', 'ds-chat') . '</p></div>';
}
?>

<div class="wrap ds-admin-page" id="ds-knowledge-groups-page">
    <h1>
        <span class="dashicons dashicons-category"></span>
        <?php esc_html_e('مدیریت گروه‌های دانش', 'ds-chat'); ?>
    </h1>
    
    <p class="description">
        <?php esc_html_e('گروه‌های دانش به شما کمک می‌کنند تا فایل‌های مرتبط را دسته‌بندی کرده و به عامل‌های (Agents) مختلف اختصاص دهید.', 'ds-chat'); ?>
    </p>

    <div style="margin: 20px 0;">
        <button type="button" id="ds-create-group-btn" class="button button-primary button-large">
            <span class="dashicons dashicons-plus-alt2"></span>
            <?php esc_html_e('ایجاد گروه جدید', 'ds-chat'); ?>
        </button>
    </div>

    <div id="ds-groups-container" class="ds-groups-grid">
        <?php if (!empty($groups)): ?>
            <?php foreach ($groups as $group): ?>
                <div class="ds-group-card" data-group-id="<?php echo esc_attr($group['id']); ?>">
                    <div class="ds-group-card-header">
                        <span class="dashicons <?php echo esc_attr($group['icon'] ?? 'dashicons-book'); ?> ds-group-icon"></span>
                        <h3 class="ds-group-name"><?php echo esc_html($group['name']); ?></h3>
                    </div>
                    
                    <div class="ds-group-card-body">
                        <p class="ds-group-description">
                            <?php echo esc_html($group['description'] ?: __('بدون توضیحات', 'ds-chat')); ?>
                        </p>
                        
                        <div class="ds-group-meta">
                            <span class="ds-file-count">
                                <span class="dashicons dashicons-media-document"></span>
                                <?php printf(__('%d فایل', 'ds-chat'), intval($group['file_count'] ?? 0)); ?>
                            </span>
                            
                            <span class="ds-status-badge <?php echo esc_attr($group['status'] ?? 'inactive'); ?>">
                                <?php echo ($group['status'] ?? 'inactive') === 'active' ? __('فعال', 'ds-chat') : __('غیرفعال', 'ds-chat'); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="ds-group-card-footer">
                        <button type="button" class="button ds-edit-group" data-group-id="<?php echo esc_attr($group['id']); ?>">
                            <span class="dashicons dashicons-edit"></span>
                            <?php esc_html_e('ویرایش', 'ds-chat'); ?>
                        </button>
                        
                        <button type="button" class="button ds-view-files" data-group-id="<?php echo esc_attr($group['id']); ?>">
                            <span class="dashicons dashicons-visibility"></span>
                            <?php esc_html_e('فایل‌ها', 'ds-chat'); ?>
                        </button>
                        
                        <button type="button" class="button button-link-delete ds-delete-group" data-group-id="<?php echo esc_attr($group['id']); ?>">
                            <span class="dashicons dashicons-trash"></span>
                            <?php esc_html_e('حذف', 'ds-chat'); ?>
                            <span class="spinner" style="float: none; margin-right: 5px;"></span>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="ds-empty-state" style="grid-column: 1 / -1;">
                <span class="dashicons dashicons-info-outline" style="font-size: 48px; color: #ccc;"></span>
                <p><?php esc_html_e('هیچ گروهی وجود ندارد. برای شروع، یک گروه جدید ایجاد کنید.', 'ds-chat'); ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal: Unified Group Modal -->
<div id="ds-group-modal" class="ds-modal" style="display: none;">
    <div class="ds-modal-content">
        <div class="ds-modal-header">
            <h2 id="ds-group-modal-title"><?php esc_html_e('ایجاد گروه جدید', 'ds-chat'); ?></h2>
            <button type="button" class="ds-modal-close" aria-label="<?php esc_attr_e('بستن', 'ds-chat'); ?>">&times;</button>
        </div>
        
        <div class="ds-modal-body">
            <form id="ds-group-form">
                <input type="hidden" id="ds-group-id" name="group_id" value="">
                
                <div class="ds-form-group">
                    <label for="ds-group-name"><?php esc_html_e('نام گروه', 'ds-chat'); ?> <span class="required">*</span></label>
                    <input type="text" id="ds-group-name" name="name" required maxlength="255" placeholder="<?php esc_attr_e('مثال: راهنمای محصولات', 'ds-chat'); ?>">
                </div>
                
                <div class="ds-form-group">
                    <label for="ds-group-description"><?php esc_html_e('توضیحات', 'ds-chat'); ?></label>
                    <textarea id="ds-group-description" name="description" rows="3" placeholder="<?php esc_attr_e('توضیحات کوتاه درباره این گروه...', 'ds-chat'); ?>"></textarea>
                </div>
                
                <div class="ds-form-group">
                    <label for="ds-group-icon"><?php esc_html_e('آیکون', 'ds-chat'); ?></label>
                    <select id="ds-group-icon" name="icon">
                        <option value="dashicons-book">📚 کتاب</option>
                        <option value="dashicons-media-document">📄 سند</option>
                        <option value="dashicons-admin-site">🌐 وبسایت</option>
                        <option value="dashicons-cart">🛒 فروشگاه</option>
                        <option value="dashicons-welcome-learn-more">📖 آموزش</option>
                        <option value="dashicons-editor-help">❓ سوالات متداول</option>
                        <option value="dashicons-megaphone">📢 اعلان‌ها</option>
                        <option value="dashicons-groups">👥 تیم</option>
                    </select>
                </div>
                
                <div class="ds-form-group" id="ds-group-status-field" style="display: none;">
                    <label for="ds-group-status"><?php esc_html_e('وضعیت', 'ds-chat'); ?></label>
                    <select id="ds-group-status" name="status">
                        <option value="active"><?php esc_html_e('فعال', 'ds-chat'); ?></option>
                        <option value="inactive"><?php esc_html_e('غیرفعال', 'ds-chat'); ?></option>
                    </select>
                </div>
            </form>
        </div>
        
        <div class="ds-modal-footer">
            <button type="button" id="ds-save-group" class="button button-primary button-large">
                <span class="button-text"><?php esc_html_e('ذخیره گروه', 'ds-chat'); ?></span>
                <span class="spinner"></span>
            </button>
            <button type="button" class="button button-secondary ds-modal-close"><?php esc_html_e('انصراف', 'ds-chat'); ?></button>
        </div>
    </div>
</div>

<!-- Modal: View Files (Simple List) -->
<div id="ds-files-modal" class="ds-modal" style="display: none;">
    <div class="ds-modal-content ds-modal-large">
        <div class="ds-modal-header">
            <h2 id="ds-files-modal-title"><?php esc_html_e('فایل‌های گروه', 'ds-chat'); ?></h2>
            <button type="button" class="ds-modal-close" aria-label="<?php esc_attr_e('بستن', 'ds-chat'); ?>">&times;</button>
        </div>
        <div class="ds-modal-body">
            <div id="ds-files-list">
                <p class="loading-text"><?php esc_html_e('در حال بارگذاری...', 'ds-chat'); ?></p>
            </div>
        </div>
        <div class="ds-modal-footer">
            <button type="button" class="button button-secondary ds-modal-close"><?php esc_html_e('بستن', 'ds-chat'); ?></button>
        </div>
    </div>
</div>