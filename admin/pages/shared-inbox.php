<?php
/**
 * Shared Inbox - Modern UI
 * طراحی جدید و حرفه‌ای برای صندوق مشترک
 *
 * @package DeepSeek_Chat
 * @since 4.2.4
 * @path admin/pages/shared-inbox.php
 */

if (!defined('ABSPATH')) exit;

// Dependency Check
$conversation_manager = $conversation_manager ?? (class_exists('DS_Conversation_Manager') ? new DS_Conversation_Manager() : null);
$shared_inbox = $shared_inbox ?? (class_exists('DS_Shared_Inbox') && class_exists('DS_Database') ? new DS_Shared_Inbox(new DS_Database(), $conversation_manager) : null);

if (!$conversation_manager) {
    echo '<div class="notice notice-error"><p>' . esc_html__('خطا: وابستگی‌های لازم بارگذاری نشدند.', 'ds-chat') . '</p></div>';
    return;
}

$active_conversations = $conversation_manager->get_active_conversations();
$current_user = wp_get_current_user();

// Canned Responses (can be loaded from settings)
$canned_responses = apply_filters('ds_canned_responses', [
    'سلام، وقت بخیر 👋',
    'چطور می‌توانم کمکتان کنم؟',
    'لطفاً کمی صبر کنید...',
    'مشکل شما بررسی شد.',
    'آیا سوال دیگری دارید؟',
    'ممنون از تماس شما 🙏',
    'لطفاً اطلاعات بیشتری بدهید.',
    'در حال بررسی هستم...',
    'مشکل حل شد ✅',
    'خواهش می‌کنم 😊'
]);

// Get current user for assignment
$current_user_id = get_current_user_id();
$all_admins = get_users(['role' => 'administrator', 'fields' => ['ID', 'display_name']]);
?>

<div class="ds-chat-app" id="ds-app">
    
    <!-- Left Column: Conversation List -->
    <div class="ds-sidebar-list">
        <div class="ds-list-header">
            <div class="ds-search-wrapper">
                <input type="text" id="ds-search-users" placeholder="<?php esc_attr_e('جستجو در کاربران...', 'ds-chat'); ?>">
                <span class="dashicons dashicons-search"></span>
            </div>
        </div>
        
        <div class="ds-filter-tabs">
            <button class="ds-tab-btn active" data-filter="all"><?php esc_html_e('همه', 'ds-chat'); ?></button>
            <button class="ds-tab-btn" data-filter="human"><?php esc_html_e('منتظر پاسخ', 'ds-chat'); ?></button>
            <button class="ds-tab-btn" data-filter="ai"><?php esc_html_e('هوش مصنوعی', 'ds-chat'); ?></button>
            <button class="ds-tab-btn" data-filter="priority">
                <span class="dashicons dashicons-star-filled" style="font-size: 14px;"></span>
                <?php esc_html_e('اولویت', 'ds-chat'); ?>
            </button>
            <button class="ds-tab-btn" data-filter="unread">
                <span class="dashicons dashicons-email-alt" style="font-size: 14px;"></span>
                <?php esc_html_e('خوانده نشده', 'ds-chat'); ?>
            </button>
        </div>

        <div class="ds-conversations" id="ds-conversations-list">
            <?php if (!empty($active_conversations)): ?>
                <?php foreach ($active_conversations as $conv): 
                     $is_human = !empty($conv['human_takeover']) && $conv['human_takeover'] == 1;
                     $is_online = (strtotime($conv['last_update'] ?? 'now') > (current_time('timestamp') - 120));
                     $initial = mb_substr($conv['name'], 0, 1);
                ?>
                    <div class="ds-conv-item <?php echo $is_human ? 'status-human' : ''; ?> <?php echo !empty($conv['is_priority']) ? 'ds-priority' : ''; ?> <?php echo !empty($conv['unread_count']) && $conv['unread_count'] > 0 ? 'ds-unread' : ''; ?>" 
                         data-lead-id="<?php echo esc_attr($conv['lead_id']); ?>"
                         data-status="<?php echo $is_human ? 'human' : 'ai'; ?>"
                         data-priority="<?php echo !empty($conv['is_priority']) ? '1' : '0'; ?>"
                         data-unread="<?php echo !empty($conv['unread_count']) ? esc_attr($conv['unread_count']) : '0'; ?>">
                        
                        <div class="ds-avatar">
                            <?php echo esc_html($initial); ?>
                            <span class="ds-status-indicator <?php echo $is_online ? 'ds-status-online' : 'ds-status-offline'; ?>"></span>
                        </div>
                        
                        <div class="ds-conv-details">
                            <div class="ds-conv-top">
                                <span class="ds-user-name">
                                    <?php if (!empty($conv['is_priority'])): ?>
                                        <span class="dashicons dashicons-star-filled" style="font-size: 14px; color: #f59e0b; vertical-align: middle;"></span>
                                    <?php endif; ?>
                                    <?php echo esc_html($conv['name']); ?>
                                    <?php if (!empty($conv['unread_count']) && $conv['unread_count'] > 0): ?>
                                        <span class="ds-unread-badge"><?php echo esc_html($conv['unread_count']); ?></span>
                                    <?php endif; ?>
                                </span>
                                <span class="ds-time"><?php echo esc_html(human_time_diff(strtotime($conv['last_update'] ?? 'now'), current_time('timestamp'))); ?></span>
                            </div>
                            <div class="ds-last-msg">
                                <?php if($is_human): ?><span class="ds-human-tag">اپراتور</span><?php endif; ?>
                                <?php echo esc_html(wp_trim_words($conv['last_message'] ?? '', 6, '...')); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="padding: 30px; text-align: center; color: #94a3b8;">
                    <span class="dashicons dashicons-email-alt" style="font-size: 32px; margin-bottom: 10px;"></span>
                    <p><?php esc_html_e('هیچ مکالمه فعالی وجود ندارد.', 'ds-chat'); ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Middle Column: Chat Area -->
    <div class="ds-chat-area">
        <!-- Toolbar -->
        <div class="ds-chat-toolbar" id="ds-chat-toolbar" style="display:none;">
            <div class="ds-active-user">
                <h3 id="ds-header-name"></h3>
                <span id="ds-header-status"></span>
            </div>
            <div class="ds-actions">
                <button type="button" id="ds-action-summary" class="ds-tooltip" title="خلاصه با AI">
                    <span class="dashicons dashicons-text"></span> خلاصه
                </button>
                <button type="button" id="ds-action-takeover" class="ds-btn-primary">
                    <span class="dashicons dashicons-businessman"></span> ورود به چت
                </button>
                <button type="button" id="ds-action-ai" style="display:none;">
                    <span class="dashicons dashicons-desktop"></span> بازگشت به ربات
                </button>
                <!-- NEW: Delete Button -->
                <button type="button" id="ds-action-delete" class="button button-link-delete" style="color: #dc3232; border-color: #dc3232;" title="حذف مکالمه">
                    <span class="dashicons dashicons-trash"></span>
                </button>
                <button type="button" id="ds-toggle-info" class="ds-mobile-only" style="display: none;">
                    <span class="dashicons dashicons-info"></span>
                </button>
                <button type="button" id="ds-toggle-sidebar" class="ds-mobile-only" style="display: none;">
                    <span class="dashicons dashicons-menu"></span>
                </button>
            </div>
        </div>

        <!-- Messages -->
        <div class="ds-messages-wrapper" id="ds-messages-wrapper">
            <div class="ds-empty-chat" id="ds-empty-state">
                <span class="dashicons dashicons-format-chat ds-empty-icon"></span>
                <p><?php esc_html_e('برای مشاهده جزئیات، یک مکالمه را انتخاب کنید.', 'ds-chat'); ?></p>
            </div>
            <div id="ds-messages-list" style="display:none;"></div>
        </div>
        
        <!-- AI Summary Result Box -->
        <div id="ds-summary-result" style="display:none; background: #f0fdf4; padding: 15px; border-top: 1px solid #dcfce7; font-size: 13px; color: #166534;">
             <strong>✨ خلاصه هوشمند:</strong> <span class="content"></span>
        </div>

        <!-- Composer -->
        <div class="ds-composer" id="ds-composer" style="display:none;">
            <div class="ds-composer-tools">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                    <span style="font-size: 12px; color: var(--ds-text-secondary);"><?php esc_html_e('پاسخ‌های آماده:', 'ds-chat'); ?></span>
                    <button type="button" id="ds-toggle-canned" class="button button-small" style="padding: 4px 8px; font-size: 11px;">
                        <span class="dashicons dashicons-arrow-down-alt2" id="ds-canned-toggle-icon"></span>
                    </button>
                </div>
                <div id="ds-canned-container" style="display: flex; flex-wrap: wrap; gap: 6px;">
                    <?php foreach($canned_responses as $cr): ?>
                        <span class="ds-canned-chip" onclick="insertCanned('<?php echo esc_js($cr); ?>')">
                            <?php echo esc_html($cr); ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="ds-input-group">
                <button type="button" id="ds-emoji-btn" class="ds-emoji-btn" title="<?php esc_attr_e('ایموجی', 'ds-chat'); ?>">
                    <span class="dashicons dashicons-smiley"></span>
                </button>
                <textarea id="ds-msg-input" placeholder="<?php esc_attr_e('پیام خود را بنویسید... (Enter برای ارسال، Shift+Enter برای خط جدید)', 'ds-chat'); ?>"></textarea>
                <button type="button" id="ds-send-btn" class="ds-send-btn" title="<?php esc_attr_e('ارسال (Enter)', 'ds-chat'); ?>">
                    <span class="dashicons dashicons-arrow-left-alt"></span>
                </button>
            </div>
            <div id="ds-typing-indicator" style="display: none; padding: 8px 15px; font-size: 12px; color: var(--ds-text-secondary); font-style: italic;">
                <span class="dashicons dashicons-edit" style="font-size: 14px; vertical-align: middle;"></span>
                <?php esc_html_e('در حال تایپ...', 'ds-chat'); ?>
            </div>
        </div>
    </div>

    <!-- Right Column: User Info -->
    <div class="ds-info-sidebar" id="ds-info-sidebar">
        <div id="ds-user-details" style="display:none;">
            <div class="ds-user-profile">
                <div class="ds-big-avatar" id="ds-profile-avatar">A</div>
                <h3 class="ds-profile-name" id="ds-profile-name-text"></h3>
                <p class="ds-profile-meta" id="ds-profile-phone"></p>
            </div>

            <div class="ds-info-block">
                <span class="ds-info-title"><?php esc_html_e('اطلاعات فنی', 'ds-chat'); ?></span>
                <div class="ds-info-row"><span class="ds-info-label">IP:</span> <span class="ds-info-value" id="ds-info-ip">-</span></div>
                <div class="ds-info-row"><span class="ds-info-label">مرورگر:</span> <span class="ds-info-value" id="ds-info-browser">-</span></div>
                <div class="ds-info-row"><span class="ds-info-label">سیستم عامل:</span> <span class="ds-info-value" id="ds-info-os">-</span></div>
                <div class="ds-info-row"><span class="ds-info-label">اولین بازدید:</span> <span class="ds-info-value" id="ds-info-first">-</span></div>
            </div>

            <div class="ds-info-block">
                <span class="ds-info-title"><?php esc_html_e('یادداشت‌های خصوصی', 'ds-chat'); ?></span>
                <textarea id="ds-lead-notes" class="ds-note-input" placeholder="<?php esc_attr_e('یادداشت برای سایر ادمین‌ها...', 'ds-chat'); ?>"></textarea>
                <button type="button" id="ds-save-notes" class="button button-small" style="width:100%; margin-top: 8px;">
                    <span class="dashicons dashicons-yes-alt" style="font-size: 14px; vertical-align: middle;"></span>
                    <?php esc_html_e('ذخیره یادداشت', 'ds-chat'); ?>
                </button>
                <div id="ds-notes-saved" style="display: none; color: var(--ds-success); font-size: 12px; margin-top: 5px;">
                    <span class="dashicons dashicons-saved" style="font-size: 14px;"></span> ذخیره شد
                </div>
            </div>
            
            <div class="ds-info-block">
                <span class="ds-info-title"><?php esc_html_e('وضعیت لید', 'ds-chat'); ?></span>
                <select id="ds-lead-status" style="width:100%;">
                    <option value="new"><?php esc_html_e('جدید', 'ds-chat'); ?></option>
                    <option value="contacted"><?php esc_html_e('تماس گرفته شده', 'ds-chat'); ?></option>
                    <option value="in_progress"><?php esc_html_e('در حال پیگیری', 'ds-chat'); ?></option>
                    <option value="resolved"><?php esc_html_e('حل شده', 'ds-chat'); ?></option>
                    <option value="closed"><?php esc_html_e('بسته شده', 'ds-chat'); ?></option>
                </select>
            </div>
            
            <div class="ds-info-block">
                <span class="ds-info-title"><?php esc_html_e('اختصاص به', 'ds-chat'); ?></span>
                <select id="ds-assign-to" style="width:100%;">
                    <option value=""><?php esc_html_e('اختصاص نده', 'ds-chat'); ?></option>
                    <?php foreach ($all_admins as $admin): ?>
                        <option value="<?php echo esc_attr($admin->ID); ?>" <?php selected($current_user_id, $admin->ID); ?>>
                            <?php echo esc_html($admin->display_name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="ds-info-block">
                <span class="ds-info-title"><?php esc_html_e('اولویت', 'ds-chat'); ?></span>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <button type="button" id="ds-toggle-priority" class="button button-small" style="flex: 1;">
                        <span class="dashicons dashicons-star-empty" id="ds-priority-icon"></span>
                        <span id="ds-priority-text"><?php esc_html_e('عادی', 'ds-chat'); ?></span>
                    </button>
                </div>
            </div>
            
            <div class="ds-info-block">
                <span class="ds-info-title"><?php esc_html_e('عملیات', 'ds-chat'); ?></span>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <button type="button" id="ds-export-conversation" class="button button-small" style="width:100%;">
                        <span class="dashicons dashicons-download" style="font-size: 14px;"></span>
                        <?php esc_html_e('خروجی مکالمه', 'ds-chat'); ?>
                    </button>
                    <button type="button" id="ds-mark-read" class="button button-small" style="width:100%;">
                        <span class="dashicons dashicons-yes" style="font-size: 14px;"></span>
                        <?php esc_html_e('علامت‌گذاری به عنوان خوانده شده', 'ds-chat'); ?>
                    </button>
                </div>
            </div>
        </div>
        <div id="ds-no-user-details" style="text-align:center; color:#94a3b8; padding-top:50px;">
            <p><?php esc_html_e('کاربری انتخاب نشده است', 'ds-chat'); ?></p>
        </div>
    </div>
</div>

<script>
// Inline Helper for Canned Responses
function insertCanned(text) {
    const input = document.getElementById('ds-msg-input');
    input.value = text;
    input.focus();
}

// JavaScript Logic for New UI
jQuery(document).ready(function($) {
    // Search Functionality
    $('#ds-search-users').on('input', function() {
        const searchTerm = $(this).val().toLowerCase().trim();
        if (searchTerm === '') {
            $('.ds-conv-item').show();
            return;
        }
        
        $('.ds-conv-item').each(function() {
            const userName = $(this).find('.ds-user-name').text().toLowerCase();
            const lastMsg = $(this).find('.ds-last-msg').text().toLowerCase();
            const matches = userName.includes(searchTerm) || lastMsg.includes(searchTerm);
            $(this).toggle(matches);
        });
    });
    
    // Handle Tab Switching
    $('.ds-tab-btn').on('click', function() {
        $('.ds-tab-btn').removeClass('active');
        $(this).addClass('active');
        const filter = $(this).data('filter');
        
        // Apply search filter if active
        const searchTerm = $('#ds-search-users').val().toLowerCase().trim();
        
        $('.ds-conv-item').each(function() {
            const status = $(this).data('status');
            const matchesFilter = filter === 'all' || status === filter;
            
            let matchesSearch = true;
            if (searchTerm !== '') {
                const userName = $(this).find('.ds-user-name').text().toLowerCase();
                const lastMsg = $(this).find('.ds-last-msg').text().toLowerCase();
                matchesSearch = userName.includes(searchTerm) || lastMsg.includes(searchTerm);
            }
            
            $(this).toggle(matchesFilter && matchesSearch);
        });
    });

    // Handle Conversation Selection
    $('.ds-conv-item').on('click', function() {
        $('.ds-conv-item').removeClass('active');
        $(this).addClass('active');
        
        const leadId = $(this).data('lead-id');
        loadConversation(leadId);
    });

    // Load Conversation Details (AJAX)
    function loadConversation(leadId) {
        if (!leadId) {
            dsShowNotice('شناسه مکالمه نامعتبر است.', 'error');
            return;
        }
        
        // Show Loading State
        $('#ds-empty-state').hide();
        $('#ds-messages-list').hide().html('<div class="ds-loading-spinner"><span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span> در حال بارگذاری...</div>');
        $('#ds-chat-toolbar, #ds-composer, #ds-user-details').hide();
        $('#ds-summary-result').hide();
        $('#ds-no-user-details').show();

        $.post(dsAdminData.ajaxUrl, {
            action: 'ds_get_conversation_details',
            nonce: dsAdminData.nonce,
            lead_id: leadId
        })
        .done(function(res) {
            if(res.success) {
                const data = res.data;
                
                // Update Header
                $('#ds-header-name').text(data.lead.name);
                $('#ds-header-status').text(data.conversation.human_takeover ? 'در حال گفتگو با اپراتور' : 'در حال گفتگو با هوش مصنوعی');
                
                // Update Sidebar Info
                $('#ds-profile-name-text').text(data.lead.name);
                $('#ds-profile-phone').text(data.lead.phone);
                $('#ds-profile-avatar').text(data.lead.name.charAt(0));
                
                // Handle Actions State
                if(data.conversation.human_takeover == 1) {
                    $('#ds-action-takeover').hide();
                    $('#ds-action-ai').show();
                } else {
                    $('#ds-action-takeover').show();
                    $('#ds-action-ai').hide();
                }

                // Render Messages
                const msgsHtml = data.messages.map(msg => {
                    const type = msg.role === 'user' ? 'user' : (msg.role === 'admin' ? 'admin' : 'assistant');
                    const bubbleClass = type === 'user' ? 'ds-msg-user' : (type === 'admin' ? 'ds-msg-system' : 'ds-msg-assistant');
                    const finalClass = type === 'admin' ? 'ds-msg-user' : bubbleClass; 
                    const bgStyle = type === 'admin' ? 'background:#fef3c7; color:#92400e; border:1px solid #f59e0b;' : '';

                    return `<div class="ds-msg-bubble ${finalClass}" style="${bgStyle}">
                                ${msg.content}
                                <div class="ds-msg-meta">${msg.timestamp}</div>
                            </div>`;
                }).join('');
                
                $('#ds-messages-list').html(msgsHtml).show();
                
                // Show Interface
                $('#ds-chat-toolbar, #ds-composer, #ds-user-details').fadeIn();
                
                // Scroll to bottom
                const wrapper = document.getElementById('ds-messages-wrapper');
                wrapper.scrollTop = wrapper.scrollHeight;
                
                // Store current lead ID for actions
                $('#ds-chat-toolbar').data('lead-id', leadId);
                
                // Show user details
                $('#ds-no-user-details').hide();
            } else {
                dsShowNotice(res.data?.message || 'خطا در بارگذاری مکالمه.', 'error');
                $('#ds-empty-state').show();
            }
        })
        .fail(function() {
            dsShowNotice('خطای سرور در بارگذاری مکالمه.', 'error');
            $('#ds-empty-state').show();
        });
    }

    // Action Buttons Handlers
    $('#ds-action-takeover').on('click', function() {
        const leadId = $('#ds-chat-toolbar').data('lead-id');
        if(!leadId) {
            dsShowNotice('لطفاً ابتدا یک مکالمه را انتخاب کنید.', 'error');
            return;
        }
        const $btn = $(this);
        $btn.prop('disabled', true).html('<span class="spinner is-active" style="float: none; margin: 0 5px;"></span> در حال انجام...');
        $.post(dsAdminData.ajaxUrl, { 
            action: 'ds_takeover_conversation', 
            nonce: dsAdminData.nonce, 
            lead_id: leadId 
        })
        .done(function(res) {
            $btn.prop('disabled', false).html('<span class="dashicons dashicons-businessman"></span> ورود به چت');
            if(res.success) {
                dsShowNotice('شما وارد چت شدید.', 'success');
                loadConversation(leadId);
            } else {
                dsShowNotice(res.data?.message || 'خطا در ورود به چت.', 'error');
            }
        })
        .fail(function() {
            $btn.prop('disabled', false).html('<span class="dashicons dashicons-businessman"></span> ورود به چت');
            dsShowNotice('خطای سرور.', 'error');
        });
    });

    $('#ds-action-ai').on('click', function() {
        const leadId = $('#ds-chat-toolbar').data('lead-id');
        if(!leadId) {
            dsShowNotice('لطفاً ابتدا یک مکالمه را انتخاب کنید.', 'error');
            return;
        }
        const $btn = $(this);
        $btn.prop('disabled', true).html('<span class="spinner is-active" style="float: none; margin: 0 5px;"></span> در حال انجام...');
        $.post(dsAdminData.ajaxUrl, { 
            action: 'ds_switch_to_ai', 
            nonce: dsAdminData.nonce, 
            lead_id: leadId 
        })
        .done(function(res) {
            $btn.prop('disabled', false).html('<span class="dashicons dashicons-desktop"></span> بازگشت به ربات');
            if(res.success) {
                dsShowNotice('مکالمه به هوش مصنوعی واگذار شد.', 'success');
                loadConversation(leadId);
            } else {
                dsShowNotice(res.data?.message || 'خطا در واگذاری به هوش مصنوعی.', 'error');
            }
        })
        .fail(function() {
            $btn.prop('disabled', false).html('<span class="dashicons dashicons-desktop"></span> بازگشت به ربات');
            dsShowNotice('خطای سرور.', 'error');
        });
    });

    // Handle Delete in Shared Inbox
    $('#ds-action-delete').on('click', function() {
        const leadId = $('#ds-chat-toolbar').data('lead-id');
        if(!leadId || !confirm('آیا از حذف این کاربر و تمام مکالمات او اطمینان دارید؟')) return;
        
        const btn = $(this);
        btn.prop('disabled', true);
        
        $.post(dsAdminData.ajaxUrl, { action: 'ds_delete_conversation', nonce: dsAdminData.nonce, lead_id: leadId }, function(res) {
            if(res.success) {
                // Remove item from sidebar
                $('.ds-conv-item[data-lead-id="' + leadId + '"]').slideUp(300, function() { $(this).remove(); });
                // Hide chat area
                $('#ds-chat-toolbar, #ds-composer, #ds-user-details').hide();
                $('#ds-messages-list').hide();
                $('#ds-empty-state').show();
            } else {
                alert(res.data.message || 'خطا در حذف');
                btn.prop('disabled', false);
            }
        });
    });

    $('#ds-send-btn').on('click', function() {
        const text = $('#ds-msg-input').val().trim();
        const leadId = $('#ds-chat-toolbar').data('lead-id');
        
        if(!text) {
            dsShowNotice('لطفاً پیامی وارد کنید.', 'error');
            return;
        }
        
        if(!leadId) {
            dsShowNotice('لطفاً ابتدا یک مکالمه را انتخاب کنید.', 'error');
            return;
        }
        
        const $btn = $(this);
        $btn.prop('disabled', true);
        
        // Optimistic UI update
        const tempId = 'temp-' + Date.now();
        const tempMsg = $(`<div class="ds-msg-bubble ds-msg-user" id="${tempId}" style="opacity: 0.7;">
            ${$('<div>').text(text).html()}
            <div class="ds-msg-meta">در حال ارسال...</div>
        </div>`);
        $('#ds-messages-list').append(tempMsg);
        const wrapper = document.getElementById('ds-messages-wrapper');
        wrapper.scrollTop = wrapper.scrollHeight;
        $('#ds-msg-input').val('').css('height', 'auto');

        $.post(dsAdminData.ajaxUrl, { 
            action: 'ds_send_admin_message', 
            nonce: dsAdminData.nonce, 
            lead_id: leadId, 
            message: text 
        })
        .done(function(res) {
            $btn.prop('disabled', false);
            if(res.success) {
                // Remove temp message and reload
                $('#' + tempId).remove();
                loadConversation(leadId);
            } else {
                $('#' + tempId).remove();
                dsShowNotice(res.data?.message || 'خطا در ارسال پیام.', 'error');
            }
        })
        .fail(function() {
            $btn.prop('disabled', false);
            $('#' + tempId).remove();
            dsShowNotice('خطای سرور در ارسال پیام.', 'error');
        });
    });

    // Enter key support (Shift+Enter for new line)
    $('#ds-msg-input').on('keydown', function(e) {
        if(e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            $('#ds-send-btn').click();
        }
    });
    
    // Auto-resize textarea
    $('#ds-msg-input').on('input', function() {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 120) + 'px';
    });
    
    // Summary Handler
    $('#ds-action-summary').on('click', function() {
        const leadId = $('#ds-chat-toolbar').data('lead-id');
        if(!leadId) {
            dsShowNotice('لطفاً ابتدا یک مکالمه را انتخاب کنید.', 'error');
            return;
        }
        
        const $btn = $(this);
        $btn.prop('disabled', true).html('<span class="spinner is-active" style="float: none; margin: 0 5px;"></span> در حال تولید...');
        
        $.post(dsAdminData.ajaxUrl, { 
            action: 'ds_generate_summary', 
            nonce: dsAdminData.nonce, 
            lead_id: leadId 
        })
        .done(function(res) {
            $btn.prop('disabled', false).html('<span class="dashicons dashicons-text"></span> خلاصه');
            if(res.success && res.data && res.data.summary) {
                $('#ds-summary-result .content').text(res.data.summary);
                $('#ds-summary-result').slideDown();
            } else {
                dsShowNotice(res.data?.message || 'خطا در تولید خلاصه.', 'error');
            }
        })
        .fail(function() {
            $btn.prop('disabled', false).html('<span class="dashicons dashicons-text"></span> خلاصه');
            dsShowNotice('خطای سرور در تولید خلاصه.', 'error');
        });
    });
    
    // Mobile Toggle Handlers
    $('#ds-toggle-sidebar').on('click', function() {
        $('.ds-sidebar-list').toggleClass('show');
    });
    
    $('#ds-toggle-info').on('click', function() {
        $('.ds-info-sidebar').toggleClass('show');
    });
    
    // Close sidebars when clicking outside on mobile
    $(document).on('click', function(e) {
        if ($(window).width() <= 768) {
            if (!$(e.target).closest('.ds-sidebar-list, #ds-toggle-sidebar').length) {
                $('.ds-sidebar-list').removeClass('show');
            }
            if (!$(e.target).closest('.ds-info-sidebar, #ds-toggle-info').length) {
                $('.ds-info-sidebar').removeClass('show');
            }
        }
    });
    
    // Helper function for showing notices (if not exists)
    if (typeof dsShowNotice === 'undefined') {
        window.dsShowNotice = function(message, type) {
            const noticeClass = type === 'error' ? 'notice-error' : (type === 'success' ? 'notice-success' : 'notice-info');
            const $notice = $(`
                <div class="notice ${noticeClass} is-dismissible" style="position: fixed; top: 32px; right: 20px; z-index: 100001; max-width: 400px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                    <p style="margin: 0;">${message}</p>
                    <button type="button" class="notice-dismiss"><span class="screen-reader-text">بستن</span></button>
                </div>
            `);
            $('body').append($notice);
            $notice.find('.notice-dismiss').on('click', function() {
                $notice.fadeOut(() => $notice.remove());
            });
            setTimeout(() => $notice.fadeOut(() => $notice.remove()), 5000);
        };
    }
    
    // Add spin animation for loading
    if (!$('style#ds-spin-animation').length) {
        $('head').append(`
            <style id="ds-spin-animation">
                @keyframes spin {
                    from { transform: rotate(0deg); }
                    to { transform: rotate(360deg); }
                }
            </style>
        `);
    }
});
</script>