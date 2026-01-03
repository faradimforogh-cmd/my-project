<?php
/**
 * Knowledge Base Admin Page
 * Updated: Unified Tree Sidebar (Groups > Folders) with enhanced UI. Added Jalali Date to file cards.
 *
 * @package DeepSeek_Chat
 * @since 4.3.14
 * @path admin/pages/knowledge-base.php
 */

if (!defined('ABSPATH')) exit;

$knowledge_manager = $knowledge_manager ?? (class_exists('DS_Knowledge_Manager') ? new DS_Knowledge_Manager() : null);
$knowledge_group = $knowledge_group ?? (class_exists('DS_Knowledge_Group') ? new DS_Knowledge_Group() : null);

$groups = $knowledge_group ? $knowledge_group->get_all_groups() : [];
$all_files = $knowledge_manager ? $knowledge_manager->get_all_files() : [];

// Build Tree Structure: Group -> Folders
$tree_data = [];
$existing_folders = []; // For autocomplete

// Initialize groups in tree
foreach ($groups as $g) {
    $tree_data[$g['id']] = [
        'info' => $g,
        'folders' => [], // 'folder_name' => count
        'root_count' => 0 // files in group but no folder
    ];
}

foreach ($all_files as $file) {
    $gid = intval($file['group_id']);
    $folder = trim($file['folder'] ?? '');
    
    if (!empty($folder)) {
        $existing_folders[] = $folder;
    }

    if (isset($tree_data[$gid])) {
        if (!empty($folder)) {
            if (!isset($tree_data[$gid]['folders'][$folder])) {
                $tree_data[$gid]['folders'][$folder] = 0;
            }
            $tree_data[$gid]['folders'][$folder]++;
        } else {
            $tree_data[$gid]['root_count']++;
        }
    }
}
$existing_folders = array_unique($existing_folders);
?>

<div class="wrap ds-admin-page" id="ds-knowledge-base-page">
    <h1>
        <span class="dashicons dashicons-book"></span>
        <?php esc_html_e('مدیریت پایگاه دانش', 'ds-chat'); ?>
    </h1>

    <div class="ds-knowledge-layout">
        <!-- Sidebar: Unified Tree -->
        <div class="ds-knowledge-sidebar">
            <div class="ds-card" style="padding: 0;">
                <div class="ds-card-header" style="padding: 15px; border-bottom: 1px solid #eee; margin: 0;">
                    <h2 style="font-size: 14px; margin: 0;"><?php esc_html_e('ساختار دانش', 'ds-chat'); ?></h2>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=ds-chat-knowledge-groups')); ?>" class="button button-small ds-tooltip" aria-label="<?php esc_attr_e('مدیریت گروه‌ها', 'ds-chat'); ?>">
                        <span class="dashicons dashicons-admin-generic"></span>
                    </a>
                </div>

                <div class="ds-tree-container">
                    <ul class="ds-tree-root">
                        <!-- All Files Item -->
                        <li class="ds-tree-item" data-type="all">
                            <div class="ds-tree-content active" data-type="all">
                                <span class="dashicons dashicons-admin-page"></span>
                                <span class="text"><?php esc_html_e('همه فایل‌ها', 'ds-chat'); ?></span>
                                <span class="count"><?php echo count($all_files); ?></span>
                            </div>
                        </li>

                        <!-- Groups Loop -->
                        <?php foreach ($tree_data as $gid => $data): ?>
                            <li class="ds-tree-group" data-group-id="<?php echo $gid; ?>">
                                <div class="ds-tree-content ds-group-header ds-drop-target" data-drop-type="group" data-group="<?php echo $gid; ?>">
                                    <span class="dashicons dashicons-arrow-left-alt2 toggle-icon"></span>
                                    <span class="dashicons <?php echo esc_attr($data['info']['icon'] ?: 'dashicons-book'); ?> group-icon"></span>
                                    <span class="text"><?php echo esc_html($data['info']['name']); ?></span>
                                    <span class="count"><?php echo array_sum($data['folders']) + $data['root_count']; ?></span>
                                </div>
                                
                                <ul class="ds-tree-folders" style="display: none;">
                                    <!-- Root Folder of Group -->
                                    <li class="ds-tree-folder">
                                        <div class="ds-tree-content ds-drop-target" data-drop-type="folder" data-group="<?php echo $gid; ?>" data-folder="">
                                            <span class="dashicons dashicons-buddicons-topics"></span>
                                            <span class="text"><?php esc_html_e('اصلی (بدون پوشه)', 'ds-chat'); ?></span>
                                            <span class="count"><?php echo $data['root_count']; ?></span>
                                        </div>
                                    </li>
                                    <!-- Sub Folders -->
                                    <?php 
                                    ksort($data['folders']);
                                    foreach ($data['folders'] as $folder_name => $count): ?>
                                        <li class="ds-tree-folder">
                                            <div class="ds-tree-content ds-drop-target" data-drop-type="folder" data-group="<?php echo $gid; ?>" data-folder="<?php echo esc_attr($folder_name); ?>">
                                                <span class="dashicons dashicons-portfolio"></span>
                                                <span class="text"><?php echo esc_html($folder_name); ?></span>
                                                <span class="count"><?php echo $count; ?></span>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="ds-knowledge-main">
            <!-- Upload Area -->
            <div class="ds-card ds-upload-card">
                <div class="ds-card-header-toggle">
                    <h2><span class="dashicons dashicons-cloud-upload"></span> <?php esc_html_e('آپلود سریع', 'ds-chat'); ?></h2>
                    <button type="button" class="button button-small ds-toggle-upload"><span class="dashicons dashicons-arrow-down-alt2"></span></button>
                </div>
                <div class="ds-upload-content" style="<?php echo empty($all_files) ? '' : 'display:none;'; ?>">
                    <?php if (empty($groups)): ?>
                        <div class="notice notice-warning inline"><p><strong><?php esc_html_e('توجه:', 'ds-chat'); ?></strong> <?php esc_html_e('ابتدا باید یک گروه ایجاد کنید.', 'ds-chat'); ?></p></div>
                    <?php else: ?>
                        <form id="ds-upload-form" enctype="multipart/form-data">
                            <div class="ds-form-row">
                                <div class="ds-form-group" style="flex: 1;">
                                    <label><?php esc_html_e('گروه دانش', 'ds-chat'); ?> <span class="required">*</span></label>
                                    <select id="ds-file-group" name="group_id" style="width: 100%;" required>
                                        <option value=""><?php esc_html_e('انتخاب گروه...', 'ds-chat'); ?></option>
                                        <?php foreach ($groups as $group): ?>
                                            <option value="<?php echo esc_attr($group['id']); ?>"><?php echo esc_html($group['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="ds-form-group" style="flex: 1;">
                                    <label><?php esc_html_e('پوشه (اختیاری)', 'ds-chat'); ?></label>
                                    <input type="text" id="ds-file-folder" name="folder" list="ds-folders-list" placeholder="<?php esc_attr_e('نام پوشه...', 'ds-chat'); ?>" style="width: 100%;" autocomplete="off">
                                    <datalist id="ds-folders-list">
                                        <?php foreach ($existing_folders as $folder): ?>
                                            <option value="<?php echo esc_attr($folder); ?>">
                                        <?php endforeach; ?>
                                    </datalist>
                                </div>
                                <div style="flex: 0 0 auto; padding-top: 19px;">
                                    <input type="file" id="ds-knowledge-file" name="file" accept=".pdf,.docx,.xlsx,.txt" style="display: none;">
                                    <button type="button" class="button button-secondary ds-upload-trigger"><?php esc_html_e('انتخاب فایل', 'ds-chat'); ?></button>
                                </div>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px;">
                                <div id="ds-upload-filename" style="font-size: 12px; color: #666;"></div>
                                <button type="submit" class="button button-primary" id="ds-upload-submit-btn" disabled>
                                    <?php esc_html_e('آپلود و پردازش', 'ds-chat'); ?> <span class="spinner"></span>
                                </button>
                            </div>
                            <div id="ds-upload-feedback" style="margin-top: 10px;"></div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Files Grid -->
            <div class="ds-card" style="min-height: 500px;">
                <div class="ds-browser-header">
                    <h2 id="ds-current-view-title"><?php esc_html_e('همه فایل‌ها', 'ds-chat'); ?></h2>
                    <div class="ds-search-box">
                        <input type="search" id="ds-search-files" placeholder="<?php echo esc_attr(__('جستجو...', 'ds-chat')); ?>">
                    </div>
                </div>

                <div class="ds-files-grid" id="ds-files-grid-container">
                    <?php if (!empty($all_files)): ?>
                        <?php foreach ($all_files as $file): 
                            $gid = $file['group_id'];
                            $fname = $file['folder'] ?? '';
                            $group_name = $knowledge_group->get_group($gid)['name'] ?? __('بدون گروه', 'ds-chat');
                            
                            // NEW: تاریخ شمسی
                            $jalali_date = class_exists('DS_Date_Converter') ? DS_Date_Converter::to_jalali($file['created_at'], 'Y/m/d H:i:s') : $file['created_at'];

                        ?>
                            <div class="ds-file-card" 
                                 draggable="true"
                                 data-file-id="<?php echo esc_attr($file['id']); ?>" 
                                 data-group-id="<?php echo esc_attr($gid); ?>"
                                 data-folder="<?php echo esc_attr($fname); ?>"
                                 data-filename="<?php echo esc_attr($file['name']); ?>">
                                
                                <div class="ds-file-icon">
                                    <span class="dashicons <?php echo esc_attr($file['icon'] ?? 'dashicons-media-default'); ?>"></span>
                                </div>
                                <div class="ds-file-info">
                                    <h3 title="<?php echo esc_attr($file['name']); ?>"><?php echo esc_html(wp_trim_words($file['name'], 5, '...')); ?></h3>
                                    <div class="ds-file-meta">
                                        <span class="ds-badge-size"><?php echo number_format_i18n($file['char_count'] ?? 0); ?> کلمه</span>
                                        <span class="ds-badge-group"><?php echo esc_html($group_name); ?></span>
                                    </div>
                                    <div class="ds-file-path-info">
                                        <?php if($fname): ?><span class="dashicons dashicons-portfolio"></span> <?php echo esc_html($fname); ?><?php endif; ?>
                                        <span class="ds-file-date" title="<?php echo esc_attr($file['created_at']); ?>">
                                            <span class="dashicons dashicons-calendar-alt"></span> 
                                            <?php echo esc_html($jalali_date); ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="ds-file-actions">
                                    <button type="button" class="ds-action-btn ds-edit-file ds-tooltip" aria-label="<?php esc_attr_e('ویرایش محتوا', 'ds-chat'); ?>">
                                        <span class="dashicons dashicons-edit"></span>
                                    </button>
                                    <button type="button" class="ds-action-btn ds-delete-file ds-tooltip ds-delete-btn" aria-label="<?php esc_attr_e('حذف فایل', 'ds-chat'); ?>">
                                        <span class="dashicons dashicons-trash"></span>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="ds-empty-state">
                            <span class="dashicons dashicons-media-document" style="font-size: 48px; color: #cbd5e1;"></span>
                            <p style="margin-top: 10px;"><?php esc_html_e('هیچ فایلی برای نمایش وجود ندارد.', 'ds-chat'); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit File Modal -->
<div id="ds-edit-file-modal" class="ds-modal" style="display: none;">
    <div class="ds-modal-content" style="max-width: 800px;">
        <div class="ds-modal-header">
            <h2><?php esc_html_e('ویرایش محتوای فایل', 'ds-chat'); ?></h2>
            <span class="ds-modal-close">&times;</span>
        </div>
        <div class="ds-modal-body">
            <form id="ds-edit-file-form">
                <input type="hidden" id="ds-edit-file-id" name="file_id">
                <div class="ds-form-group">
                    <label><?php esc_html_e('محتوا', 'ds-chat'); ?></label>
                    <textarea id="ds-edit-file-content" name="content" rows="20" class="large-text code" style="width: 100%; font-family: monospace;"></textarea>
                    <p class="description"><?php esc_html_e('می‌توانید محتوای استخراج شده از فایل را ویرایش کنید.', 'ds-chat'); ?></p>
                </div>
                <div class="ds-modal-footer" style="margin-top: 20px; display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" class="button ds-modal-close"><?php esc_html_e('انصراف', 'ds-chat'); ?></button>
                    <button type="button" class="button button-primary" id="ds-save-file-content"><?php esc_html_e('ذخیره تغییرات', 'ds-chat'); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modals and Styles (omitted for brevity, assume they are present) -->
<style>
/* CSS Styles Update for Tree View Layout (Ensuring date is styled) */
/* ... (existing styles) ... */

/* File Card Optimization */
.ds-file-card { 
    background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; transition: all 0.2s ease; 
    position: relative; display: grid; grid-template-columns: 50px 1fr auto; 
    cursor: grab; height: 100px;
}
/* ... (other file card styles) ... */
.ds-file-path-info { 
    font-size: 11px; color: #64748b; margin-top: 5px; display: flex; align-items: center; gap: 8px; 
    flex-wrap: wrap; 
}
.ds-file-path-info .dashicons { font-size: 14px; color: #9ca3af; }
.ds-file-date { display: flex; align-items: center; gap: 4px; color: #64748b; }

/* ... (rest of the styles) ... */
</style>