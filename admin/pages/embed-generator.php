<?php
if (!defined('ABSPATH')) exit;

if (!current_user_can('manage_options')) {
    wp_die(__('شما دسترسی لازم برای مشاهده این صفحه را ندارید.', 'ds-chat'));
}

$agents = [];
if (class_exists('DS_Agent_Manager')) {
    $agent_manager = new DS_Agent_Manager();
    $all_agents = $agent_manager->get_all_agents();
    $agents = array_filter($all_agents, fn($agent) => isset($agent['status']) && $agent['status'] === 'active');
} else {
    echo '<div class="notice notice-error"><p>' . esc_html__('خطا: کلاس مدیریت عامل‌ها (DS_Agent_Manager) یافت نشد.', 'ds-chat') . '</p></div>';
}

$settings = class_exists('DS_Settings') ? new DS_Settings() : null;
$default_color = $settings ? $settings->get('ds_chat_color', '#2563eb') : '#2563eb';

?>
<div class="wrap ds-admin-page" id="ds-embed-generator-page">
    <h1>
        <span class="dashicons dashicons-embed-generic"></span>
        <?php esc_html_e('تولید کد ویجت برای سایت‌های خارجی', 'ds-chat'); ?>
    </h1>

    <div class="ds-card">
        <h2><?php esc_html_e('تنظیمات ویجت', 'ds-chat'); ?></h2>
        <p class="description"><?php esc_html_e('ظاهر و موقعیت ویجت را برای نصب در سایت‌های خارجی تنظیم کنید.', 'ds-chat'); ?></p>

        <form id="ds-embed-generator-form">
            <table class="form-table" role="presentation">
                <tbody>
                    <tr>
                        <th scope="row">
                            <label for="embed_agent_id"><?php esc_html_e('عامل هوش مصنوعی', 'ds-chat'); ?></label>
                        </th>
                        <td>
                            <select id="embed_agent_id" name="agent_id" class="regular-text">
                                <?php if (!empty($agents)): ?>
                                    <?php foreach ($agents as $agent): ?>
                                        <option value="<?php echo esc_attr($agent['id']); ?>">
                                            <?php echo esc_html($agent['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <option value="1" disabled><?php esc_html_e('هیچ عامل فعالی یافت نشد', 'ds-chat'); ?></option>
                                <?php endif; ?>
                            </select>
                            <p class="description"><?php esc_html_e('انتخاب کنید کدام عامل هوش مصنوعی به پیام‌های این ویجت پاسخ دهد.', 'ds-chat'); ?></p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="embed_primary_color"><?php esc_html_e('رنگ اصلی', 'ds-chat'); ?></label>
                        </th>
                        <td>
                            <input type="color" id="embed_primary_color" name="primary_color" value="<?php echo esc_attr($default_color); ?>" />
                            <p class="description"><?php esc_html_e('رنگ اصلی دکمه شناور و هدر پنجره چت.', 'ds-chat'); ?></p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="embed_position"><?php esc_html_e('موقعیت دکمه شناور', 'ds-chat'); ?></label>
                        </th>
                        <td>
                            <select id="embed_position" name="position" class="regular-text">
                                <option value="bottom-right" selected><?php esc_html_e('پایین راست', 'ds-chat'); ?></option>
                                <option value="bottom-left"><?php esc_html_e('پایین چپ', 'ds-chat'); ?></option>
                                <option value="top-right"><?php esc_html_e('بالا راست', 'ds-chat'); ?></option>
                                <option value="top-left"><?php esc_html_e('بالا چپ', 'ds-chat'); ?></option>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="embed_offset_x"><?php esc_html_e('فاصله افقی', 'ds-chat'); ?></label>
                        </th>
                        <td>
                            <input type="text" id="embed_offset_x" name="offset_x" value="20px" class="small-text" />
                            <p class="description"><?php esc_html_e('فاصله دکمه از لبه چپ یا راست صفحه (مثال: 20px).', 'ds-chat'); ?></p>
                        </td>
                    </tr>
                     <tr>
                        <th scope="row">
                            <label for="embed_offset_y"><?php esc_html_e('فاصله عمودی', 'ds-chat'); ?></label>
                        </th>
                        <td>
                            <input type="text" id="embed_offset_y" name="offset_y" value="20px" class="small-text" />
                            <p class="description"><?php esc_html_e('فاصله دکمه از لبه بالا یا پایین صفحه (مثال: 20px).', 'ds-chat'); ?></p>
                        </td>
                    </tr>


                    <tr>
                        <th scope="row">
                            <label for="embed_width"><?php esc_html_e('عرض پنجره چت', 'ds-chat'); ?></label>
                        </th>
                        <td>
                            <input type="text" id="embed_width" name="width" value="380px" class="small-text" />
                            <p class="description"><?php esc_html_e('عرض پنجره چت باز شده (مثال: 380px یا 90%).', 'ds-chat'); ?></p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="embed_height"><?php esc_html_e('ارتفاع پنجره چت', 'ds-chat'); ?></label>
                        </th>
                        <td>
                            <input type="text" id="embed_height" name="height" value="600px" class="small-text" />
                             <p class="description"><?php esc_html_e('ارتفاع پنجره چت باز شده (مثال: 600px یا 80vh).', 'ds-chat'); ?></p>
                        </td>
                    </tr>
                </tbody>
            </table>

            <p class="submit">
                <button type="button" id="ds-generate-embed-code" class="button button-primary button-large">
                    <span class="dashicons dashicons-editor-code"></span>
                    <?php esc_html_e('تولید کد Embed', 'ds-chat'); ?>
                </button>
            </p>
        </form>
    </div>

    <div class="ds-card" id="ds-embed-code-result" style="display: none;">
        <h2><?php esc_html_e('کد نهایی', 'ds-chat'); ?></h2>
        <p class="description"><?php esc_html_e('این کد را کپی کرده و قبل از بسته شدن تگ </body> در سایت خارجی خود قرار دهید:', 'ds-chat'); ?></p>

        <div style="position: relative; margin-top: 15px;">
            <textarea id="ds-embed-code-output" readonly rows="12" style="width: 100%; font-family: monospace; font-size: 13px; line-height: 1.6; padding: 15px; border: 1px solid #ccd0d4; border-radius: 4px; background: #f6f7f7; direction: ltr; text-align: left; white-space: pre; overflow-x: auto;"></textarea>
            <button type="button" id="ds-copy-embed-code" class="button button-secondary" style="position: absolute; top: 10px; right: 10px;">
                <span class="dashicons dashicons-clipboard"></span> <?php esc_html_e('کپی کد', 'ds-chat'); ?>
            </button>
        </div>

        <div id="ds-copy-feedback" style="color: #00a32a; margin-top: 10px; display: none; font-weight: 600;">
            ✓ <?php esc_html_e('کد با موفقیت کپی شد!', 'ds-chat'); ?>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    $('#ds-generate-embed-code').on('click', function() {
        const options = {
            agentId: $('#embed_agent_id').val() || 1,
            width: $('#embed_width').val() || '380px',
            height: $('#embed_height').val() || '600px',
            position: $('#embed_position').val() || 'bottom-right',
            offsetX: $('#embed_offset_x').val() || '20px',
            offsetY: $('#embed_offset_y').val() || '20px',
            primaryColor: $('#embed_primary_color').val() || '#2563eb'
        };
        const code = generateEmbedCode(options);
        $('#ds-embed-code-output').val(code);
        $('#ds-embed-code-result').slideDown();
    });

    $('#ds-copy-embed-code').on('click', function() {
        const codeArea = document.getElementById('ds-embed-code-output');
        navigator.clipboard.writeText(codeArea.value).then(() => {
            const feedback = $('#ds-copy-feedback');
            feedback.fadeIn().delay(2000).fadeOut();
            const $button = $(this);
            const originalText = $button.html();
            $button.html('<span class="dashicons dashicons-yes"></span> <?php echo esc_js(__('کپی شد!', 'ds-chat')); ?>');
            setTimeout(() => $button.html(originalText), 2000);
        }).catch(err => {
            console.error('Failed to copy text: ', err);
            alert('<?php echo esc_js(__('خطا در کپی کردن کد. لطفاً دستی کپی کنید.', 'ds-chat')); ?>');
        });
    });

    function generateEmbedCode(options) {
        const siteUrl = '<?php echo esc_url(home_url('/')); ?>';
        const pluginUrl = '<?php echo esc_url(DS_CHAT_PLUGIN_URL); ?>';

        const escaped = {
            pluginUrl: pluginUrl.replace(/'/g, "\\'"),
            siteUrl: siteUrl.replace(/'/g, "\\'"),
            width: options.width.replace(/'/g, "\\'"),
            height: options.height.replace(/'/g, "\\'"),
            position: options.position.replace(/'/g, "\\'"),
            offsetX: options.offsetX.replace(/'/g, "\\'"),
            offsetY: options.offsetY.replace(/'/g, "\\'"),
            primaryColor: options.primaryColor.replace(/'/g, "\\'")
        };

        return `<div id="ds-chat-embed-container"></div>
<script>
(function() {
    var script = document.createElement('script');
    script.src = '${escaped.pluginUrl}assets/js/embed.js';
    script.async = true;
    script.onload = function() {
        if (typeof DSChatEmbed !== 'undefined') {
            DSChatEmbed.init({
                agentId: ${options.agentId},
                apiUrl: '${escaped.siteUrl}',
                width: '${escaped.width}',
                height: '${escaped.height}',
                position: '${escaped.position}',
                offsetX: '${escaped.offsetX}',
                offsetY: '${escaped.offsetY}',
                primaryColor: '${escaped.primaryColor}'
            });
        } else {
            console.error('DS Chat Embed Error: DSChatEmbed object not found after script load.');
        }
    };
    script.onerror = function() {
        console.error('DS Chat Embed Error: Failed to load embed.js script from ${escaped.pluginUrl}assets/js/embed.js');
    };
    document.body.appendChild(script);
})();
<\/script>
`;
    }
});
</script>