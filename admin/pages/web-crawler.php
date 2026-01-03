<?php
/**
 * Web Crawler Management Page
 *
 * @package DeepSeek_Chat
 * @since 4.0.0 / 4.2.3 (Refactored)
 */

if (!defined('ABSPATH')) exit;

// Check user capability
if (!current_user_can('manage_options')) {
    wp_die(__('شما دسترسی لازم برای مشاهده این صفحه را ندارید.', 'ds-chat'));
}

// Initialize Web Crawler (ensure class exists)
$web_crawler = null;
if (class_exists('DS_Web_Crawler')) {
    $web_crawler = new DS_Web_Crawler();
} else {
    echo '<div class="notice notice-error"><p>' . esc_html__('خطا: کلاس DS_Web_Crawler یافت نشد.', 'ds-chat') . '</p></div>';
}

// Get sources only if crawler is available
$sources = $web_crawler ? $web_crawler->get_all_web_sources() : [];

// Get knowledge groups for dropdown
$knowledge_groups = [];
if (class_exists('DS_Knowledge_Group')) {
    $kg_manager = new DS_Knowledge_Group();
    $knowledge_groups = $kg_manager->get_all_groups();
}
?>

<div class="wrap ds-admin-page" id="ds-web-crawler-page">
    <h1>
        <span class="dashicons dashicons-search"></span>
        <?php esc_html_e('وب کراولر - استخراج محتوا از وب', 'ds-chat'); ?>
    </h1>

    <div class="ds-card">
        <h2><?php esc_html_e('استخراج محتوا از URL', 'ds-chat'); ?></h2>
        <p><?php esc_html_e('با وارد کردن آدرس URL، محتوای آن صفحه به طور خودکار استخراج و به پایگاه دانش اضافه می‌شود.', 'ds-chat'); ?></p>

        <form id="ds-crawl-url-form">
            <div class="ds-form-row">
                <div class="ds-form-group" style="flex: 1;">
                    <label for="crawl_url"><?php esc_html_e('آدرس URL', 'ds-chat'); ?> <span class="required">*</span></label>
                    <input type="url" id="crawl_url" name="url" class="large-text" placeholder="https://example.com/page" required>
                    <p class="description"><?php esc_html_e('آدرس کامل صفحه‌ای که می‌خواهید محتوای آن استخراج شود', 'ds-chat'); ?></p>
                </div>
                 <?php if (!empty($knowledge_groups)): ?>
                 <div class="ds-form-group" style="min-width: 200px;">
                    <label for="crawl_group_id"><?php esc_html_e('افزودن به گروه (اختیاری)', 'ds-chat'); ?></label>
                    <select id="crawl_group_id" name="group_id">
                        <option value=""><?php esc_html_e('-- بدون گروه --', 'ds-chat'); ?></option>
                        <?php foreach ($knowledge_groups as $group): ?>
                            <option value="<?php echo esc_attr($group['id']); ?>">
                                <?php echo esc_html($group['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                 </div>
                 <?php endif; ?>
            </div>

            <p class="submit">
                <button type="submit" class="button button-primary button-large">
                    <span class="dashicons dashicons-download"></span>
                    <?php esc_html_e('استخراج محتوا', 'ds-chat'); ?>
                </button>
                <span class="spinner" style="float: none; vertical-align: middle;"></span>
            </p>

            <div id="ds-crawl-feedback" style="margin-top: 15px;"></div>
        </form>
    </div>

    <?php if (class_exists('WooCommerce')): ?>
    <div class="ds-card">
        <h2><?php esc_html_e('استخراج محصولات WooCommerce', 'ds-chat'); ?></h2>
        <p><?php esc_html_e('محصولات فروشگاه شما به طور خودکار استخراج و به پایگاه دانش اضافه می‌شوند. می‌توانید دسته‌بندی‌های مورد نظر را انتخاب کنید.', 'ds-chat'); ?></p>

        <form id="ds-crawl-woocommerce-form">
            <div class="ds-form-group">
                <label for="woo_categories"><?php esc_html_e('دسته‌بندی محصولات', 'ds-chat'); ?></label>
                <div id="ds-woo-categories-container" style="margin-top: 10px;">
                    <p class="description" id="ds-categories-loading">
                        <span class="spinner is-active" style="float: none; margin: 0 5px;"></span>
                        <?php esc_html_e('در حال بارگذاری دسته‌بندی‌ها...', 'ds-chat'); ?>
                    </p>
                    <div id="ds-categories-list" style="display: none; max-height: 300px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; border-radius: 4px; background: #f9f9f9;">
                        <!-- Categories will be loaded here -->
                    </div>
                    <p class="description" style="margin-top: 8px;">
                        <?php esc_html_e('اگر هیچ دسته‌بندی انتخاب نشود، تمام محصولات استخراج می‌شوند.', 'ds-chat'); ?>
                    </p>
                </div>
            </div>

             <?php if (!empty($knowledge_groups)): ?>
                 <div class="ds-form-group" style="max-width: 300px; margin-bottom: 20px;">
                    <label for="woo_group_id"><?php esc_html_e('افزودن به گروه (اختیاری)', 'ds-chat'); ?></label>
                    <select id="woo_group_id" name="group_id">
                        <option value=""><?php esc_html_e('-- بدون گروه --', 'ds-chat'); ?></option>
                        <?php foreach ($knowledge_groups as $group): ?>
                            <option value="<?php echo esc_attr($group['id']); ?>">
                                <?php echo esc_html($group['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                 </div>
             <?php endif; ?>

            <p class="submit">
                <button type="submit" class="button button-primary button-large">
                    <span class="dashicons dashicons-products"></span>
                    <?php esc_html_e('شروع استخراج', 'ds-chat'); ?>
                </button>
                <span class="spinner" style="float: none; vertical-align: middle;"></span>
            </p>

            <div id="ds-woo-feedback" style="margin-top: 15px;"></div>
            <div id="ds-woo-progress" style="display: none; margin-top: 10px; background: #f0f0f1; border-radius: 4px; height: 20px; overflow: hidden;">
                <div class="bar" style="background: #2271b1; width: 0%; height: 100%; transition: width 0.3s;"></div>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <div class="ds-card">
        <h2><?php esc_html_e('منابع وب ذخیره شده', 'ds-chat'); ?></h2>

        <?php if (!empty($sources)): ?>
            <table class="wp-list-table widefat fixed striped ds-sources-table">
                <thead>
                    <tr>
                        <th scope="col" class="manage-column column-url"><?php esc_html_e('URL / منبع', 'ds-chat'); ?></th>
                        <th scope="col" class="manage-column column-type"><?php esc_html_e('نوع', 'ds-chat'); ?></th>
                        <th scope="col" class="manage-column column-chars"><?php esc_html_e('کاراکترها', 'ds-chat'); ?></th>
                        <th scope="col" class="manage-column column-date"><?php esc_html_e('آخرین بروزرسانی', 'ds-chat'); ?></th>
                        <th scope="col" class="manage-column column-actions"><?php esc_html_e('عملیات', 'ds-chat'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sources as $source): ?>
                        <tr data-source-id="<?php echo esc_attr($source['id']); ?>">
                            <td class="column-url">
                                <?php if ($source['source_type'] === 'woocommerce'): ?>
                                    <strong><?php esc_html_e('محصولات WooCommerce', 'ds-chat'); ?></strong>
                                <?php else: ?>
                                    <a href="<?php echo esc_url($source['url']); ?>" target="_blank" rel="noopener" title="<?php echo esc_attr($source['url']); ?>">
                                        <?php echo esc_html(wp_basename(parse_url($source['url'], PHP_URL_PATH))) ?: esc_html(parse_url($source['url'], PHP_URL_HOST)); ?>
                                    </a>
                                    <small style="display: block; color: #666; direction: ltr; text-align: left;"><?php echo esc_html(parse_url($source['url'], PHP_URL_HOST)); ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="column-type">
                                <?php if ($source['source_type'] === 'woocommerce'): ?>
                                    <span class="ds-badge ds-badge-woo"><?php esc_html_e('WooCommerce', 'ds-chat'); ?></span>
                                <?php else: ?>
                                    <span class="ds-badge ds-badge-url"><?php esc_html_e('URL', 'ds-chat'); ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="column-chars"><?php echo number_format_i18n($source['char_count'] ?? 0); ?></td>
                            <td class="column-date">
                                <?php
                                $sync_time = strtotime($source['last_synced'] ?? $source['created_at']);
                                echo esc_html(date_i18n(get_option('date_format') . ' H:i', $sync_time));
                                ?>
                            </td>
                            <td class="column-actions">
                                <button type="button" class="button button-secondary button-small ds-edit-source" data-source-id="<?php echo esc_attr($source['id']); ?>" title="<?php esc_attr_e('ویرایش محتوا', 'ds-chat'); ?>">
                                    <span class="dashicons dashicons-edit"></span>
                                </button>
                                <button type="button" class="button button-secondary button-small ds-sync-source" data-source-id="<?php echo esc_attr($source['id']); ?>" title="<?php esc_attr_e('محتوا را مجدداً استخراج و بروزرسانی کنید', 'ds-chat'); ?>">
                                    <span class="dashicons dashicons-update-alt"></span>
                                </button>
                                <button type="button" class="button button-link-delete ds-delete-source" data-source-id="<?php echo esc_attr($source['id']); ?>" title="<?php esc_attr_e('حذف این منبع', 'ds-chat'); ?>">
                                    <span class="dashicons dashicons-trash"></span>
                                </button>
                                <span class="spinner"></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                 <tfoot>
                     <tr>
                         <th scope="col"><?php esc_html_e('URL / منبع', 'ds-chat'); ?></th>
                         <th scope="col"><?php esc_html_e('نوع', 'ds-chat'); ?></th>
                         <th scope="col"><?php esc_html_e('کاراکترها', 'ds-chat'); ?></th>
                         <th scope="col"><?php esc_html_e('آخرین بروزرسانی', 'ds-chat'); ?></th>
                         <th scope="col"><?php esc_html_e('عملیات', 'ds-chat'); ?></th>
                     </tr>
                 </tfoot>
            </table>
        <?php else: ?>
            <div class="ds-empty-state">
                <span class="dashicons dashicons-admin-site"></span>
                <p><?php esc_html_e('هنوز منبع وبی اضافه نشده است.', 'ds-chat'); ?></p>
                <p><?php esc_html_e('با استفاده از فرم بالا، محتوای صفحات وب یا محصولات فروشگاه را استخراج کنید.', 'ds-chat'); ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Edit Source Modal -->
<div id="ds-edit-source-modal" class="ds-modal" style="display: none;">
    <div class="ds-modal-content ds-modal-large">
        <div class="ds-modal-header">
            <h2 id="ds-edit-source-title"><?php esc_html_e('ویرایش محتوای منبع', 'ds-chat'); ?></h2>
            <button type="button" class="ds-modal-close" aria-label="<?php esc_attr_e('بستن', 'ds-chat'); ?>">&times;</button>
        </div>
        <div class="ds-modal-body">
            <input type="hidden" id="ds-edit-source-id">
            <textarea id="ds-edit-source-content" rows="18" style="width: 100%; direction: rtl; font-family: monospace;"></textarea>
            <div class="ds-file-stats">
                <span id="ds-source-char-count">0 <?php esc_html_e('کاراکتر', 'ds-chat'); ?></span>
            </div>
        </div>
        <div class="ds-modal-footer">
            <button type="button" class="button button-primary" id="ds-save-source-content">
                <?php esc_html_e('ذخیره تغییرات', 'ds-chat'); ?>
                 <span class="spinner" style="float: none; vertical-align: middle;"></span>
            </button>
            <button type="button" class="button button-secondary ds-modal-close">
                <?php esc_html_e('انصراف', 'ds-chat'); ?>
            </button>
        </div>
    </div>
</div>

<style>
/* Styles can be moved to admin-style.css */
.ds-badge { display: inline-block; padding: 4px 10px; border-radius: 15px; font-size: 11px; font-weight: 500; line-height: 1.4; text-transform: uppercase; }
.ds-badge-url { background: #eff6ff; color: #1d4ed8; border: 1px solid #dbeafe; }
.ds-badge-woo { background: #f0fdf4; color: #15803d; border: 1px solid #dcfce7; }
.ds-empty-state { text-align: center; padding: 40px 20px; color: #64748b; background: #f8fafc; border-radius: 8px; border: 1px dashed #e2e8f0; }
.ds-empty-state .dashicons { font-size: 48px; color: #cbd5e1; margin-bottom: 15px; }
.ds-form-row { display: flex; gap: 20px; align-items: flex-start; flex-wrap: wrap; margin-bottom: 20px; }
.ds-form-group { margin-bottom: 0; }
.ds-sources-table .column-actions { width: 220px; }
.ds-sources-table .spinner { float: none; vertical-align: middle; margin-right: 5px; visibility: hidden; }
.ds-sources-table .spinner.is-active { visibility: visible; }
.button .dashicons { vertical-align: middle; margin-left: 3px; font-size: 18px; line-height: 1; }
.button.button-link-delete .dashicons { color: #dc3232; }
.required { color: #dc3232; margin-right: 2px; }
</style>

<script>
jQuery(document).ready(function($) {
    if (typeof dsAdminData === 'undefined' || !dsAdminData.ajaxUrl || !dsAdminData.nonce) {
        console.error('DS Web Crawler Error: dsAdminData object is missing.');
        return;
    }

    // I18N
    const i18n = {
        error: '<?php echo esc_js(__('خطا', 'ds-chat')); ?>',
        serverError: '<?php echo esc_js(__('خطای سرور.', 'ds-chat')); ?>',
        loading: '<?php echo esc_js(__('در حال بارگذاری...', 'ds-chat')); ?>',
        successUpdate: '<?php echo esc_js(__('بروزرسانی موفق', 'ds-chat')); ?>',
        confirmDelete: '<?php echo esc_js(__('آیا مطمئن هستید؟', 'ds-chat')); ?>',
        extracting: '<?php echo esc_js(__('در حال استخراج...', 'ds-chat')); ?>',
        batchProcess: '<?php echo esc_js(__('در حال پردازش دسته: ', 'ds-chat')); ?>'
    };

    // URL Crawler
    $('#ds-crawl-url-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const feedback = $('#ds-crawl-feedback');
        const spinner = form.find('.spinner');
        const submitBtn = form.find('button[type="submit"]');
        const url = $('#crawl_url').val().trim();
        
        if (!url) return;
        
        spinner.addClass('is-active');
        submitBtn.prop('disabled', true);
        feedback.html('<div class="notice notice-info"><p>' + i18n.extracting + '</p></div>').show();
        
        $.post(dsAdminData.ajaxUrl, {
            action: 'ds_crawl_url',
            nonce: dsAdminData.nonce,
            url: url,
            group_id: $('#crawl_group_id').val()
        }, function(response) {
            if (response.success) {
                feedback.html('<div class="notice notice-success is-dismissible"><p>' + dsEscapeHtml(response.data.message) + '</p></div>');
                form[0].reset();
                setTimeout(() => location.reload(), 1500);
            } else {
                feedback.html('<div class="notice notice-error is-dismissible"><p>' + dsEscapeHtml(response.data.message || i18n.error) + '</p></div>');
            }
        }).fail(() => feedback.html('<div class="notice notice-error"><p>' + i18n.serverError + '</p></div>'))
          .always(() => { spinner.removeClass('is-active'); submitBtn.prop('disabled', false); });
    });

    // Load WooCommerce Categories
    function loadWooCommerceCategories() {
        $.post(dsAdminData.ajaxUrl, {
            action: 'ds_get_woocommerce_categories',
            nonce: dsAdminData.nonce
        })
        .done(function(response) {
            $('#ds-categories-loading').hide();
            const container = $('#ds-categories-list');
            
            if (response.success && response.data && response.data.categories && response.data.categories.length > 0) {
                container.show();
                let html = '<div style="display: flex; flex-direction: column; gap: 8px;">';
                
                response.data.categories.forEach(function(cat) {
                    const indent = cat.parent > 0 ? 'margin-right: 20px;' : '';
                    html += `
                        <label style="display: flex; align-items: center; ${indent}">
                            <input type="checkbox" class="ds-category-checkbox" value="${cat.id}" style="margin-left: 8px;">
                            <span>${dsEscapeHtml(cat.name)}</span>
                            <span style="color: #666; font-size: 12px; margin-right: 8px;">(${cat.count} محصول)</span>
                        </label>
                    `;
                });
                
                html += '</div>';
                html += '<div style="margin-top: 10px; padding-top: 10px; border-top: 1px solid #ddd;">';
                html += '<button type="button" id="ds-select-all-categories" class="button button-small" style="margin-left: 5px;"><?php echo esc_js(__('انتخاب همه', 'ds-chat')); ?></button>';
                html += '<button type="button" id="ds-deselect-all-categories" class="button button-small"><?php echo esc_js(__('لغو انتخاب همه', 'ds-chat')); ?></button>';
                html += '</div>';
                
                container.html(html);
                
                // Select/Deselect All handlers
                $('#ds-select-all-categories').on('click', function() {
                    $('.ds-category-checkbox').prop('checked', true);
                });
                
                $('#ds-deselect-all-categories').on('click', function() {
                    $('.ds-category-checkbox').prop('checked', false);
                });
            } else {
                container.html('<p style="color: #666; text-align: center; padding: 20px;"><?php echo esc_js(__('هیچ دسته‌بندی یافت نشد.', 'ds-chat')); ?></p>').show();
            }
        })
        .fail(function() {
            $('#ds-categories-loading').html('<span style="color: #d63638;"><?php echo esc_js(__('خطا در بارگذاری دسته‌بندی‌ها.', 'ds-chat')); ?></span>');
        });
    }
    
    // Load categories on page load if WooCommerce is active
    <?php if (class_exists('WooCommerce')): ?>
    loadWooCommerceCategories();
    <?php endif; ?>

    // WooCommerce Crawler (Batch Processing)
    $('#ds-crawl-woocommerce-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const feedback = $('#ds-woo-feedback');
        const spinner = form.find('.spinner');
        const submitBtn = form.find('button[type="submit"]');
        const groupId = $('#woo_group_id').val();
        const progressBar = $('#ds-woo-progress');
        
        // Get selected category IDs
        const selectedCategories = [];
        $('.ds-category-checkbox:checked').each(function() {
            selectedCategories.push(parseInt($(this).val()));
        });
        
        if (!confirm('<?php echo esc_js(__('آیا می‌خواهید محصولات را استخراج کنید؟', 'ds-chat')); ?>')) return;

        spinner.addClass('is-active');
        submitBtn.prop('disabled', true);
        progressBar.show();
        progressBar.find('.bar').css('width', '0%');
        
        let totalProcessed = 0;
        const categoryIds = selectedCategories.length > 0 ? selectedCategories : [];

        function processBatch(page) {
            const categoryInfo = categoryIds.length > 0 
                ? ' (دسته‌بندی‌های انتخاب شده: ' + categoryIds.length + ')' 
                : ' (همه محصولات)';
            feedback.html('<div class="notice notice-info"><p>' + i18n.batchProcess + page + categoryInfo + '</p></div>');
            
            $.post(dsAdminData.ajaxUrl, {
                action: 'ds_crawl_woocommerce',
                nonce: dsAdminData.nonce,
                group_id: groupId || '',
                category_ids: categoryIds,
                page: page
            }, function(response) {
                if (response.success) {
                    totalProcessed += (response.data.total_processed || 0);
                    const percent = response.data.has_more ? Math.min(90, (page * 10)) : 100;
                    progressBar.find('.bar').css('width', percent + '%');
                    
                    if (response.data.has_more) {
                        // Continue to next batch
                        processBatch(response.data.next_page);
                    } else {
                        // Done
                        progressBar.find('.bar').css('width', '100%');
                        feedback.html('<div class="notice notice-success"><p>' + 'اتمام استخراج! مجموع محصولات: ' + totalProcessed + categoryInfo + '</p></div>');
                        spinner.removeClass('is-active');
                        submitBtn.prop('disabled', false);
                        setTimeout(() => location.reload(), 2000);
                    }
                } else {
                    feedback.html('<div class="notice notice-error"><p>' + dsEscapeHtml(response.data.message || i18n.error) + '</p></div>');
                    spinner.removeClass('is-active');
                    submitBtn.prop('disabled', false);
                }
            }).fail(function() {
                feedback.html('<div class="notice notice-error"><p>' + i18n.serverError + '</p></div>');
                spinner.removeClass('is-active');
                submitBtn.prop('disabled', false);
            });
        }

        // Start with page 1
        processBatch(1);
    });

    // Edit Source Logic
    const $editModal = $('#ds-edit-source-modal');
    const $editContent = $('#ds-edit-source-content');
    const $editSourceId = $('#ds-edit-source-id');
    const $saveButton = $('#ds-save-source-content');
    const $charCount = $('#ds-source-char-count');

    $(document).on('click', '.ds-edit-source', function() {
        const sourceId = $(this).data('source-id');
        if (!sourceId) return;

        $editSourceId.val(sourceId);
        $editContent.val(i18n.loading);
        $editModal.fadeIn(300);
        
        $.post(dsAdminData.ajaxUrl, {
            action: 'ds_get_web_source_content',
            nonce: dsAdminData.nonce,
            source_id: sourceId
        }, function(response) {
            if (response.success) {
                $editContent.val(response.data.content);
                $charCount.text((response.data.content.length).toLocaleString('fa-IR') + ' کاراکتر');
            } else {
                $editContent.val('Error loading content.');
            }
        });
    });

    $saveButton.on('click', function() {
        const id = $editSourceId.val();
        const content = $editContent.val();
        const btn = $(this);
        
        btn.prop('disabled', true);
        
        $.post(dsAdminData.ajaxUrl, {
            action: 'ds_update_web_source',
            nonce: dsAdminData.nonce,
            source_id: id,
            content: content
        }, function(response) {
            if (response.success) {
                dsShowNotice(i18n.successUpdate, 'success');
                $editModal.fadeOut();
                const row = $('.ds-sources-table tr[data-source-id="' + id + '"]');
                if(row.length) row.find('.column-chars').text(response.data.char_count.toLocaleString('fa-IR'));
            } else {
                dsShowNotice(response.data.message || i18n.error, 'error');
            }
        }).always(() => btn.prop('disabled', false));
    });

    $('.ds-modal-close').on('click', function() { $(this).closest('.ds-modal').fadeOut(300); });
    
    // Other existing handlers (Sync, Delete) remain similar...
    $('.ds-delete-source').on('click', function() {
        if(!confirm(i18n.confirmDelete)) return;
        const btn = $(this);
        const id = btn.data('source-id');
        $.post(dsAdminData.ajaxUrl, { action: 'ds_delete_web_source', nonce: dsAdminData.nonce, source_id: id }, function(res) {
            if(res.success) { btn.closest('tr').remove(); }
        });
    });

    $('.ds-sync-source').on('click', function() {
        if(!confirm('بروزرسانی؟')) return;
        const btn = $(this);
        const id = btn.data('source-id');
        btn.prop('disabled', true);
        $.post(dsAdminData.ajaxUrl, { action: 'ds_sync_web_source', nonce: dsAdminData.nonce, source_id: id }, function(res) {
            if(res.success) dsShowNotice(i18n.successUpdate, 'success');
            else dsShowNotice(res.data.message, 'error');
        }).always(() => btn.prop('disabled', false));
    });

    function dsShowNotice(msg, type) {
        // Simplified notice function
        alert(msg); 
    }
    
    function dsEscapeHtml(text) {
        if (typeof text !== 'string') return '';
        return text.replace(/[&<>"']/g, function(m) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]; });
    }
});
</script>