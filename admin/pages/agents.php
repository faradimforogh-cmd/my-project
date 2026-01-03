<?php
if (!defined('ABSPATH')) exit;

if (!current_user_can('manage_options')) {
    wp_die(__('شما دسترسی لازم برای مشاهده این صفحه را ندارید.', 'ds-chat'));
}

$agent_manager = new DS_Agent_Manager();
$agents = $agent_manager->get_all_agents();

$knowledge_groups = [];
if (class_exists('DS_Knowledge_Group')) {
    $kg_manager = new DS_Knowledge_Group();
    $knowledge_groups = $kg_manager->get_all_groups();
}

$settings = class_exists('DS_Settings') ? new DS_Settings() : null;
$default_agent_id = $settings ? (int)$settings->get('default_agent_id', 1) : 1;

$ai_providers = [
    'deepseek' => 'DeepSeek',
    'openai' => 'OpenAI (GPT)',
    'claude' => 'Anthropic Claude',
    'gemini' => 'Google Gemini'
];

$ai_models = [
    'deepseek' => ['deepseek-chat' => 'DeepSeek Chat (پیش‌فرض)', 'deepseek-reasoner' => 'DeepSeek Reasoner'],
    'openai' => ['gpt-4o' => 'GPT-4o', 'gpt-4o-mini' => 'GPT-4o Mini', 'gpt-3.5-turbo' => 'GPT-3.5 Turbo'],
    'claude' => ['claude-3-5-sonnet-20241022' => 'Claude 3.5 Sonnet', 'claude-3-haiku-20240307' => 'Claude 3 Haiku'],
    'gemini' => ['gemini-2.5-flash' => 'Gemini 2.5 Flash', 'gemini-2.5-pro' => 'Gemini 2.5 Pro']
];

$action = isset($_GET['action']) ? sanitize_key($_GET['action']) : 'list';
$agent_id = isset($_GET['agent_id']) ? intval($_GET['agent_id']) : 0;

if ($action === 'edit' && $agent_id > 0) {
    $current_agent = $agent_manager->get_agent($agent_id);
    if (!$current_agent) $action = 'list';
}
?>

<div class="wrap ds-admin-page" id="ds-agents-page">
    <h1><span class="dashicons dashicons-admin-users"></span> <?php _e('مدیریت عامل‌های هوش مصنوعی', 'ds-chat'); ?></h1>

    <?php if ($action === 'list'): ?>
        <!-- List View -->
        <div class="ds-card">
            <div class="ds-card-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="margin: 0;"><?php _e('لیست عامل‌ها', 'ds-chat'); ?></h2>
                <button type="button" class="button button-primary" id="ds-create-agent-btn">
                    <span class="dashicons dashicons-plus-alt"></span> <?php _e('ایجاد عامل جدید', 'ds-chat'); ?>
                </button>
            </div>
            <?php if (!empty($agents)): ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th style="width: 30%;"><?php _e('نام عامل', 'ds-chat'); ?></th>
                            <th><?php _e('مدل', 'ds-chat'); ?></th>
                            <th><?php _e('سوالات پیشنهادی', 'ds-chat'); ?></th>
                            <th><?php _e('وضعیت', 'ds-chat'); ?></th>
                            <th><?php _e('عملیات', 'ds-chat'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($agents as $agent): $is_default = ($agent['id'] == $default_agent_id); ?>
                            <tr data-agent-id="<?php echo esc_attr($agent['id']); ?>" class="<?php echo $is_default ? 'ds-default-agent-row' : ''; ?>">
                                <td>
                                    <strong><?php echo esc_html($agent['name']); ?></strong>
                                    <?php if ($is_default): ?> <span class="ds-badge ds-badge-primary"><?php _e('پیش‌فرض', 'ds-chat'); ?></span> <?php endif; ?>
                                </td>
                                <td><?php echo esc_html($agent['model_name']); ?></td>
                                <td><?php echo count($agent['conversation_starters'] ?? []); ?> <?php _e('سوال', 'ds-chat'); ?></td>
                                <td><span class="ds-status-badge <?php echo $agent['status']; ?>"><?php echo $agent['status'] === 'active' ? __('فعال', 'ds-chat') : __('غیرفعال', 'ds-chat'); ?></span></td>
                                <td>
                                    <a href="?page=ds-chat-agents&action=edit&agent_id=<?php echo $agent['id']; ?>" class="button button-small"><span class="dashicons dashicons-edit"></span></a>
                                    <button type="button" class="button button-small button-link-delete ds-delete-agent" data-agent-id="<?php echo $agent['id']; ?>" <?php disabled($is_default); ?>><span class="dashicons dashicons-trash"></span></button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="ds-empty-state"><p><?php _e('هنوز عاملی ایجاد نشده است.', 'ds-chat'); ?></p></div>
            <?php endif; ?>
        </div>

    <?php elseif ($action === 'edit'): ?>
        <!-- Edit View -->
        <div class="ds-card">
            <h2><?php _e('ویرایش عامل', 'ds-chat'); ?>: <?php echo esc_html($current_agent['name']); ?></h2>
            <form id="ds-agent-form" method="post">
                <input type="hidden" name="agent_id" value="<?php echo esc_attr($agent_id); ?>">
                
                <table class="form-table">
                    <tr><th><label><?php _e('نام عامل', 'ds-chat'); ?></label></th><td><input type="text" name="name" class="regular-text" value="<?php echo esc_attr($current_agent['name']); ?>" required></td></tr>
                    <tr><th><label><?php _e('توضیحات', 'ds-chat'); ?></label></th><td><textarea name="description" class="large-text" rows="2"><?php echo esc_textarea($current_agent['description']); ?></textarea></td></tr>
                    <tr>
                        <th><label><?php _e('مدل هوش مصنوعی', 'ds-chat'); ?></label></th>
                        <td>
                             <select name="model_provider" id="model_provider">
                                 <?php foreach($ai_providers as $k=>$v) echo "<option value='$k' ".selected($current_agent['model_provider'], $k, false).">$v</option>"; ?>
                             </select>
                             <select name="model_name" id="model_name"><option value="<?php echo esc_attr($current_agent['model_name']); ?>"><?php echo esc_html($current_agent['model_name']); ?></option></select>
                        </td>
                    </tr>
                    <tr><th><label>System Prompt</label></th><td><textarea name="system_prompt" class="large-text" rows="5"><?php echo esc_textarea($current_agent['system_prompt']); ?></textarea></td></tr>

                    <!-- Knowledge Groups -->
                    <?php if (!empty($knowledge_groups)): ?>
                    <tr>
                        <th><label><?php _e('گروه‌های دانش', 'ds-chat'); ?></label></th>
                        <td>
                            <fieldset>
                                <?php foreach ($knowledge_groups as $group): ?>
                                    <label style="margin-right: 10px;"><input type="checkbox" name="knowledge_group_ids[]" value="<?php echo esc_attr($group['id']); ?>" <?php checked(in_array($group['id'], $current_agent['knowledge_group_ids'])); ?>> <?php echo esc_html($group['name']); ?></label>
                                <?php endforeach; ?>
                            </fieldset>
                        </td>
                    </tr>
                    <?php endif; ?>

                    <!-- Conversation Starters -->
                    <tr>
                        <th scope="row"><label><?php _e('سوالات شروع‌کننده', 'ds-chat'); ?></label></th>
                        <td>
                            <div id="ds-starters-wrapper">
                                <?php 
                                $starters = $current_agent['conversation_starters'] ?? [];
                                if (empty($starters)) $starters = ['']; 
                                foreach ($starters as $starter): ?>
                                    <div class="ds-starter-row" style="margin-bottom: 10px; display: flex; gap: 10px;">
                                        <input type="text" name="starters[]" class="regular-text" value="<?php echo esc_attr($starter); ?>" placeholder="<?php esc_attr_e('مثلاً: قیمت سرویس‌ها چقدر است؟', 'ds-chat'); ?>">
                                        <button type="button" class="button ds-remove-starter" title="<?php esc_attr_e('حذف', 'ds-chat'); ?>"><span class="dashicons dashicons-no-alt" style="margin-top: 4px;"></span></button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" class="button button-secondary" id="ds-add-starter">
                                <span class="dashicons dashicons-plus"></span> <?php _e('افزودن سوال جدید', 'ds-chat'); ?>
                            </button>
                            <p class="description"><?php _e('این سوالات در ابتدای چت به کاربر نمایش داده می‌شوند.', 'ds-chat'); ?></p>
                        </td>
                    </tr>

                    <tr><th><label><?php _e('وضعیت', 'ds-chat'); ?></label></th><td><select name="status"><option value="active" <?php selected($current_agent['status'], 'active'); ?>>فعال</option><option value="inactive" <?php selected($current_agent['status'], 'inactive'); ?>>غیرفعال</option></select></td></tr>
                </table>
                <p class="submit"><button type="submit" class="button button-primary button-large"><?php _e('ذخیره تغییرات', 'ds-chat'); ?></button></p>
            </form>
        </div>
    <?php endif; ?>
</div>

<!-- Create Agent Modal -->
<div id="ds-create-agent-modal" class="ds-modal" style="display: none;">
    <div class="ds-modal-backdrop"></div>
    <div class="ds-modal-content" style="max-width: 700px; max-height: 90vh; overflow-y: auto;">
        <div class="ds-modal-header">
            <h2><?php _e('ایجاد عامل جدید', 'ds-chat'); ?></h2>
            <span class="ds-modal-close">&times;</span>
        </div>
        <div class="ds-modal-body">
            <form id="ds-create-agent-form">
                <table class="form-table">
                    <tr>
                        <th><label><?php _e('نام عامل', 'ds-chat'); ?> *</label></th>
                        <td><input type="text" name="name" class="regular-text" required></td>
                    </tr>
                    <tr>
                        <th><label><?php _e('توضیحات', 'ds-chat'); ?></label></th>
                        <td><textarea name="description" class="large-text" rows="2"></textarea></td>
                    </tr>
                    <tr>
                        <th><label><?php _e('مدل هوش مصنوعی', 'ds-chat'); ?></label></th>
                        <td>
                            <select name="model_provider" id="ds-create-model-provider" style="margin-right: 10px;">
                                <?php foreach($ai_providers as $k=>$v): ?>
                                    <option value="<?php echo esc_attr($k); ?>" <?php selected($k, 'deepseek'); ?>><?php echo esc_html($v); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select name="model_name" id="ds-create-model-name">
                                <?php 
                                $default_models = $ai_models['deepseek'] ?? [];
                                foreach($default_models as $k=>$v): ?>
                                    <option value="<?php echo esc_attr($k); ?>" <?php selected($k, 'deepseek-chat'); ?>><?php echo esc_html($v); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label><?php _e('System Prompt', 'ds-chat'); ?></label></th>
                        <td><textarea name="system_prompt" class="large-text" rows="5" placeholder="<?php esc_attr_e('دستورالعمل‌های خاص برای این عامل...', 'ds-chat'); ?>"></textarea></td>
                    </tr>
                    <?php if (!empty($knowledge_groups)): ?>
                    <tr>
                        <th><label><?php _e('گروه‌های دانش', 'ds-chat'); ?></label></th>
                        <td>
                            <fieldset>
                                <?php foreach ($knowledge_groups as $group): ?>
                                    <label style="margin-right: 10px; display: inline-block; margin-bottom: 5px;">
                                        <input type="checkbox" name="knowledge_group_ids[]" value="<?php echo esc_attr($group['id']); ?>">
                                        <?php echo esc_html($group['name']); ?>
                                    </label>
                                <?php endforeach; ?>
                            </fieldset>
                        </td>
                    </tr>
                    <?php endif; ?>
                    <tr>
                        <th><label><?php _e('سوالات شروع‌کننده', 'ds-chat'); ?></label></th>
                        <td>
                            <div id="ds-new-starters-wrapper">
                                <div class="ds-starter-row" style="margin-bottom: 10px; display: flex; gap: 10px;">
                                    <input type="text" name="starters[]" class="regular-text" placeholder="<?php esc_attr_e('مثلاً: قیمت سرویس‌ها چقدر است؟', 'ds-chat'); ?>">
                                    <button type="button" class="button ds-remove-starter"><span class="dashicons dashicons-no-alt" style="margin-top: 4px;"></span></button>
                                </div>
                                <div class="ds-starter-row" style="margin-bottom: 10px; display: flex; gap: 10px;">
                                    <input type="text" name="starters[]" class="regular-text" placeholder="<?php esc_attr_e('مثلاً: چگونه می‌توانم ثبت نام کنم؟', 'ds-chat'); ?>">
                                    <button type="button" class="button ds-remove-starter"><span class="dashicons dashicons-no-alt" style="margin-top: 4px;"></span></button>
                                </div>
                            </div>
                            <button type="button" class="button button-secondary" id="ds-add-new-starter">
                                <span class="dashicons dashicons-plus"></span> <?php _e('افزودن سوال جدید', 'ds-chat'); ?>
                            </button>
                        </td>
                    </tr>
                    <tr>
                        <th><label><?php _e('وضعیت', 'ds-chat'); ?></label></th>
                        <td>
                            <select name="status">
                                <option value="active" selected><?php _e('فعال', 'ds-chat'); ?></option>
                                <option value="inactive"><?php _e('غیرفعال', 'ds-chat'); ?></option>
                            </select>
                        </td>
                    </tr>
                </table>
                <p class="submit">
                    <button type="submit" class="button button-primary button-large"><?php _e('ایجاد عامل', 'ds-chat'); ?></button>
                    <button type="button" class="button ds-modal-close" style="margin-right: 10px;"><?php _e('انصراف', 'ds-chat'); ?></button>
                </p>
            </form>
        </div>
    </div>
</div>

<script>
var dsAiModels = <?php echo json_encode($ai_models); ?>;
jQuery(document).ready(function($) {
    
    // Add New Starter Field
    $('#ds-add-starter').on('click', function() {
        const row = `<div class="ds-starter-row" style="margin-bottom: 10px; display: flex; gap: 10px;">
                        <input type="text" name="starters[]" class="regular-text" placeholder="<?php esc_attr_e('سوال جدید...', 'ds-chat'); ?>">
                        <button type="button" class="button ds-remove-starter"><span class="dashicons dashicons-no-alt" style="margin-top: 4px;"></span></button>
                     </div>`;
        $('#ds-starters-wrapper').append(row);
    });

    // Remove Starter Field
    $(document).on('click', '.ds-remove-starter', function() {
        $(this).closest('.ds-starter-row').remove();
    });

    // Update Agent Form Submission (FIXED LOGIC)
    $('#ds-agent-form').on('submit', function(e) {
       e.preventDefault();
       const $form = $(this);
       const $submitButton = $form.find('button[type="submit"]');
       $submitButton.prop('disabled', true);

       let formData = $form.serializeArray();
       
       // Initialize data object with array holders for multi-value fields
       let data = {
           action: 'ds_update_agent',
           nonce: dsAdminData.nonce,
           knowledge_group_ids: [],
           starters: []
       };
       
       // Process form data manually to handle arrays correctly
       formData.forEach(item => {
           if (item.name === 'knowledge_group_ids[]') {
               data.knowledge_group_ids.push(item.value);
           } else if (item.name === 'starters[]') {
               data.starters.push(item.value);
           } else {
               // For standard fields
               data[item.name] = item.value;
           }
       });

       $.post(dsAdminData.ajaxUrl, data)
       .done(function(response) {
           if (response.success) {
               // Show success message logic (can rely on admin-script.js helper or simple alert)
               alert(response.data?.message || 'بروزرسانی موفق');
               window.location.href = '?page=ds-chat-agents';
           } else {
               alert(response.data?.message || 'خطا در بروزرسانی');
               $submitButton.prop('disabled', false);
           }
       })
       .fail(function() {
           alert('خطای سرور');
           $submitButton.prop('disabled', false);
       });
   });
});
</script>