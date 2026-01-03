<?php
/**
 * Shortcode Handler Class
 * 
 * @package DeepSeek_Chat
 * @since 4.0.0
 */

if (!defined('ABSPATH')) exit;

class DS_Shortcode_Handler {
    
    public function __construct() {
        $this->register_shortcodes();
    }
    
    /**
     * Register all shortcodes
     */
    private function register_shortcodes() {
        add_shortcode('ds_chat', [$this, 'render_chat_shortcode']);
        add_shortcode('ds_chat_button', [$this, 'render_button_shortcode']);
        add_shortcode('ds_chat_inline', [$this, 'render_inline_shortcode']);
    }
    
    /**
     * Render main chat shortcode
     * Usage: [ds_chat agent_id="1"]
     */
    public function render_chat_shortcode($atts) {
        $atts = shortcode_atts([
            'agent_id' => 0,
            'height' => '600px',
            'width' => '100%',
        ], $atts, 'ds_chat');
        
        $agent_id = intval($atts['agent_id']);
        
        if ($agent_id <= 0) {
            $settings = new DS_Settings();
            $agent_id = $settings->get('default_agent_id', 1);
        }
        
        $height = esc_attr($atts['height']);
        $width = esc_attr($atts['width']);
        
        ob_start();
        ?>
        <div class="ds-chat-embed" style="width: <?php echo $width; ?>; height: <?php echo $height; ?>; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;">
            <iframe 
                src="<?php echo esc_url(add_query_arg(['ds_chat_embed' => 1, 'agent_id' => $agent_id], home_url('/'))); ?>" 
                style="width: 100%; height: 100%; border: none;"
                title="<?php echo esc_attr(__('چت آنلاین', 'ds-chat')); ?>"
            ></iframe>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render button shortcode
     * Usage: [ds_chat_button text="چت با ما" agent_id="1"]
     */
    public function render_button_shortcode($atts) {
        $atts = shortcode_atts([
            'text' => __('چت با ما', 'ds-chat'),
            'agent_id' => 0,
            'class' => '',
        ], $atts, 'ds_chat_button');
        
        $agent_id = intval($atts['agent_id']);
        $text = esc_html($atts['text']);
        $class = esc_attr($atts['class']);
        
        ob_start();
        ?>
        <button 
            class="ds-chat-trigger-button <?php echo $class; ?>" 
            data-agent-id="<?php echo $agent_id; ?>"
            onclick="if(typeof dsChatTrigger !== 'undefined') dsChatTrigger.openChat(<?php echo $agent_id; ?>);"
        >
            <?php echo $text; ?>
        </button>
        <style>
            .ds-chat-trigger-button {
                background: var(--ds-main-color, #2563eb);
                color: white;
                border: none;
                padding: 12px 24px;
                border-radius: 8px;
                font-size: 16px;
                cursor: pointer;
                transition: all 0.3s ease;
            }
            .ds-chat-trigger-button:hover {
                transform: translateY(-2px);
                box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
            }
        </style>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render inline chat shortcode
     * Usage: [ds_chat_inline agent_id="1"]
     */
    public function render_inline_shortcode($atts) {
        $atts = shortcode_atts([
            'agent_id' => 0,
        ], $atts, 'ds_chat_inline');
        
        $agent_id = intval($atts['agent_id']);
        
        if ($agent_id <= 0) {
            $settings = new DS_Settings();
            $agent_id = $settings->get('default_agent_id', 1);
        }
        
        ob_start();
        ?>
        <div class="ds-chat-inline-container" data-agent-id="<?php echo $agent_id; ?>">
            <div class="ds-chat-inline-header">
                <h3><?php _e('چت آنلاین', 'ds-chat'); ?></h3>
            </div>
            <div id="ds-inline-chat-body-<?php echo $agent_id; ?>" class="ds-chat-body">
                <!-- Messages will be loaded here -->
            </div>
            <form id="ds-inline-message-form-<?php echo $agent_id; ?>" class="ds-chat-footer">
                <input type="text" placeholder="<?php echo esc_attr(__('پیام خود را بنویسید...', 'ds-chat')); ?>" class="ds-inline-message-input" />
                <button type="submit" class="ds-inline-send-button">
                    <?php _e('ارسال', 'ds-chat'); ?>
                </button>
            </form>
        </div>
        <style>
            .ds-chat-inline-container {
                max-width: 800px;
                margin: 20px auto;
                border: 1px solid #e2e8f0;
                border-radius: 12px;
                overflow: hidden;
            }
            .ds-chat-inline-header {
                background: var(--ds-main-color, #2563eb);
                color: white;
                padding: 16px 20px;
            }
            .ds-chat-inline-header h3 {
                margin: 0;
                font-size: 18px;
            }
        </style>
        <?php
        return ob_get_clean();
    }
}

// Initialize shortcode handler
new DS_Shortcode_Handler();