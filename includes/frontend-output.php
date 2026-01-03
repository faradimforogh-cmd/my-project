<?php
/**
 * Frontend HTML Output for Chat Widget (Modern UI)
 * Renders the initial HTML structure with Premium Design
 * Inspired by: Intercom, Drift, Zendesk
 * 
 * @package DeepSeek_Chat
 * @version 5.0.0
 * @path includes/frontend-output.php
 */

if (!defined('ABSPATH')) exit;

function ds_chatbox_html() {
    if (is_admin() || apply_filters('ds_chat_disable_on_page', false)) {
        return;
    }

    // تنظیمات پیش‌فرض
    $welcome_message_raw = 'سلام! چطور می‌توانم کمکتان کنم؟';
    $chat_color = '#2563eb';
    $is_widget_enabled = true;
    
    // دریافت تنظیمات از کلاس
    if (class_exists('DS_Settings')) {
        $settings = new DS_Settings();
        $is_widget_enabled = (bool)$settings->get('enable_chat_widget', 1);
        
        if (!$is_widget_enabled) return;
        
        $welcome_message_raw = $settings->get('ds_welcome_message', $welcome_message_raw);
        $chat_color = $settings->get('ds_chat_color', $chat_color);
        $default_agent_id = $settings->get('default_agent_id', 1);
    }
    
    // دریافت سوالات پیشنهادی
    $starters = [];
    if (class_exists('DS_Agent_Manager')) {
        $agent_manager = new DS_Agent_Manager();
        $agent = $agent_manager->get_agent($default_agent_id);
        if ($agent && !empty($agent['conversation_starters'])) {
            $starters = $agent['conversation_starters'];
        }
    }
    
    $welcome_message_safe = wp_kses_post(__($welcome_message_raw, 'ds-chat'));
    
    // تنظیم رنگ اصلی به عنوان متغیر CSS اینلاین
    echo "<style>
    :root {
        --ds-primary: " . esc_attr($chat_color) . ";
        --ds-primary-gradient: linear-gradient(135deg, " . esc_attr($chat_color) . ", " . esc_attr(ds_chat_adjustBrightness($chat_color, -20)) . ");
    }
    </style>";
    ?>
    
    <div id="ds-chat-container">
        <!-- Chat Bubble -->
        <button
            id="ds-chat-bubble"
            type="button"
            class="ds-chat-bubble"
            aria-label="<?php esc_attr_e('باز کردن پنجره چت', 'ds-chat'); ?>"
            aria-expanded="false"
            aria-controls="ds-chat-widget">
            <svg class="ds-bubble-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                <circle cx="9" cy="10" r="1"/><circle cx="12" cy="10" r="1"/><circle cx="15" cy="10" r="1"/>
            </svg>
        </button>

        <!-- Chat Widget -->
        <div
            id="ds-chat-widget"
            class="ds-chat-widget"
            role="dialog"
            aria-modal="true"
            aria-labelledby="ds-chat-title"
            aria-describedby="ds-chat-desc"
            tabindex="-1"
            hidden>

            <!-- Header -->
            <header class="ds-chat-header">
                <div class="ds-header-profile">
                    <div class="ds-avatar">
                        <span class="ds-avatar-emoji">🤖</span>
                        <span class="ds-status-indicator" aria-label="<?php esc_attr_e('آنلاین', 'ds-chat'); ?>"></span>
                    </div>
                    <div class="ds-header-info">
                        <h2 id="ds-chat-title"><?php esc_html_e('پشتیبانی هوشمند', 'ds-chat'); ?></h2>
                        <p id="ds-chat-desc"><?php esc_html_e('پاسخگویی آنی', 'ds-chat'); ?></p>
                    </div>
                </div>
                <button
                    type="button"
                    class="ds-close-button"
                    aria-label="<?php esc_attr_e('بستن چت', 'ds-chat'); ?>">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </header>

            <!-- Chat Body -->
            <main id="ds-chat-body" class="ds-chat-body" role="log" aria-live="polite" aria-atomic="false">
                <!-- Welcome Message -->
                <div class="ds-message ds-message-assistant">
                    <div class="ds-message-content">
                        <?php echo $welcome_message_safe; ?>
                        <time class="ds-message-time"><?php echo current_time('H:i'); ?></time>
                    </div>
                </div>

                <!-- Suggested Questions -->
                <?php if (!empty($starters)): ?>
                <div class="ds-suggestions" role="group" aria-label="<?php esc_attr_e('سوالات پیشنهادی', 'ds-chat'); ?>">
                    <p class="ds-suggestions-title"><?php esc_html_e('سوالات متداول:', 'ds-chat'); ?></p>
                    <div class="ds-suggestions-list">
                        <?php foreach ($starters as $index => $starter): ?>
                        <button
                            type="button"
                            class="ds-suggestion-chip"
                            data-question="<?php echo esc_attr($starter); ?>"
                            aria-label="<?php echo esc_attr(sprintf(__('پرسیدن: %s', 'ds-chat'), $starter)); ?>">
                            <?php echo esc_html($starter); ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </main>

            <!-- Message Input -->
            <footer class="ds-chat-footer">
                <form id="ds-message-form" class="ds-message-form" aria-label="<?php esc_attr_e('فرم ارسال پیام', 'ds-chat'); ?>">
                    <div class="ds-input-container">
                        <label for="ds-message-input" class="sr-only"><?php esc_html_e('پیام شما', 'ds-chat'); ?></label>
                        <input
                            type="text"
                            id="ds-message-input"
                            class="ds-message-input"
                            autocomplete="off"
                            placeholder="<?php esc_attr_e('پیام خود را بنویسید...', 'ds-chat'); ?>"
                            aria-label="<?php esc_attr_e('پیام خود را بنویسید', 'ds-chat'); ?>">
                        <button
                            type="submit"
                            class="ds-send-button"
                            aria-label="<?php esc_attr_e('ارسال پیام', 'ds-chat'); ?>"
                            disabled>
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>
                            </svg>
                        </button>
                    </div>
                </form>
            </footer>
        </div>

        <!-- Lead Capture Modal -->
        <div id="ds-lead-modal" class="ds-modal" role="dialog" aria-modal="true" aria-labelledby="ds-lead-title" hidden>
            <div class="ds-modal-backdrop"></div>
            <div class="ds-modal-content">
                <header class="ds-modal-header">
                    <h2 id="ds-lead-title">پشتیبانی آنلاین</h2>
                    <button type="button" class="ds-modal-close" aria-label="بستن">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                </header>

                <div class="ds-modal-body">
                    <div class="ds-lead-intro">
                        <div class="ds-lead-icon">
                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="2" y="2" width="20" height="20" rx="6"/><path d="M8 10h.01M16 10h.01M8.5 15c1.5 1 5.5 1 7 0"/>
                            </svg>
                        </div>
                        <p>سلام! برای دریافت مشاوره رایگان، لطفا فرم زیر را تکمیل کنید.</p>
                    </div>

                    <form id="ds-lead-form" class="ds-lead-form" aria-label="فرم درخواست مشاوره">
                        <div class="ds-form-field">
                            <label for="ds-lead-name">نام و نام خانوادگی <span class="required">*</span></label>
                            <input
                                type="text"
                                id="ds-lead-name"
                                name="name"
                                required
                                placeholder="مثلاً محمد رضایی"
                                autocomplete="name">
                            <div class="ds-field-error" role="alert" aria-live="polite"></div>
                        </div>

                        <div class="ds-form-field">
                            <label for="ds-lead-phone">شماره موبایل <span class="required">*</span></label>
                            <input
                                type="tel"
                                id="ds-lead-phone"
                                name="phone"
                                required
                                placeholder="مثلاً 09123456789"
                                pattern="09[0-9]{9}"
                                autocomplete="tel">
                            <div class="ds-field-error" role="alert" aria-live="polite"></div>
                        </div>

                        <div class="ds-form-field">
                            <label for="ds-lead-email">ایمیل <span class="optional">(اختیاری)</span></label>
                            <input
                                type="email"
                                id="ds-lead-email"
                                name="email"
                                placeholder="مثلاً example@email.com"
                                autocomplete="email">
                            <div class="ds-field-error" role="alert" aria-live="polite"></div>
                        </div>

                        <div class="ds-form-field">
                            <label for="ds-lead-message">پیام شما <span class="optional">(اختیاری)</span></label>
                            <textarea
                                id="ds-lead-message"
                                name="message"
                                rows="3"
                                placeholder="سوال یا توضیح خود را بنویسید..."></textarea>
                        </div>

                        <button type="submit" class="ds-submit-button">
                            <span class="ds-button-text">ارسال درخواست</span>
                            <span class="ds-button-loading" hidden>
                                <span class="ds-spinner"></span>
                                ارسال...
                            </span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php
}

// تابع کمکی برای تنظیم رنگ گرادینت
function ds_chat_adjustBrightness($hex, $steps) {
    $hex = str_replace('#', '', $hex);
    if (strlen($hex) !== 6) return '#000000';
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    $r = max(0, min(255, $r + $steps));
    $g = max(0, min(255, $g + $steps));
    $b = max(0, min(255, $b + $steps));
    return sprintf("#%02x%02x%02x", $r, $g, $b);
}

add_action('wp_footer', 'ds_chatbox_html', 100);
?>
