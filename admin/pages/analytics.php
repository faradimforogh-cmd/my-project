<?php
/**
 * Analytics Dashboard Page
 * 
 * @package DeepSeek_Chat
 * @since 5.1.0
 */

if (!defined('ABSPATH')) exit;

$analytics = DS_Analytics_Manager::instance();
$period = isset($_GET['period']) ? sanitize_text_field($_GET['period']) : '7d';
$conversation_metrics = $analytics->get_conversation_metrics($period);
$lead_metrics = $analytics->get_lead_metrics($period);
$message_trends = $analytics->get_message_trends($period);
$language_dist = $analytics->get_language_distribution($period);
$top_agents = $analytics->get_top_agents($period, 10);
?>

<div class="wrap ds-admin-page">
    <h1><?php esc_html_e('Analytics Dashboard', 'ds-chat'); ?></h1>

    <!-- Period Selector -->
    <div class="ds-analytics-period-selector">
        <label><?php esc_html_e('Period:', 'ds-chat'); ?></label>
        <select id="ds-analytics-period" class="ds-period-select">
            <option value="1d" <?php selected($period, '1d'); ?>><?php esc_html_e('Last 24 Hours', 'ds-chat'); ?></option>
            <option value="7d" <?php selected($period, '7d'); ?>><?php esc_html_e('Last 7 Days', 'ds-chat'); ?></option>
            <option value="30d" <?php selected($period, '30d'); ?>><?php esc_html_e('Last 30 Days', 'ds-chat'); ?></option>
            <option value="90d" <?php selected($period, '90d'); ?>><?php esc_html_e('Last 90 Days', 'ds-chat'); ?></option>
            <option value="1y" <?php selected($period, '1y'); ?>><?php esc_html_e('Last Year', 'ds-chat'); ?></option>
        </select>
    </div>

    <!-- Key Metrics Cards -->
    <div class="ds-analytics-cards">
        <div class="ds-metric-card">
            <div class="ds-metric-icon">💬</div>
            <div class="ds-metric-content">
                <div class="ds-metric-label"><?php esc_html_e('Total Conversations', 'ds-chat'); ?></div>
                <div class="ds-metric-value"><?php echo esc_html(number_format($conversation_metrics['total_conversations'])); ?></div>
            </div>
        </div>

        <div class="ds-metric-card">
            <div class="ds-metric-icon">📨</div>
            <div class="ds-metric-content">
                <div class="ds-metric-label"><?php esc_html_e('Total Messages', 'ds-chat'); ?></div>
                <div class="ds-metric-value"><?php echo esc_html(number_format($conversation_metrics['total_messages'])); ?></div>
            </div>
        </div>

        <div class="ds-metric-card">
            <div class="ds-metric-icon">👥</div>
            <div class="ds-metric-content">
                <div class="ds-metric-label"><?php esc_html_e('Total Leads', 'ds-chat'); ?></div>
                <div class="ds-metric-value"><?php echo esc_html(number_format($lead_metrics['total_leads'])); ?></div>
            </div>
        </div>

        <div class="ds-metric-card">
            <div class="ds-metric-icon">📊</div>
            <div class="ds-metric-content">
                <div class="ds-metric-label"><?php esc_html_e('Conversion Rate', 'ds-chat'); ?></div>
                <div class="ds-metric-value"><?php echo esc_html($lead_metrics['conversion_rate']); ?>%</div>
            </div>
        </div>

        <div class="ds-metric-card">
            <div class="ds-metric-icon">⏱️</div>
            <div class="ds-metric-content">
                <div class="ds-metric-label"><?php esc_html_e('Avg Duration', 'ds-chat'); ?></div>
                <div class="ds-metric-value"><?php echo esc_html(ds_format_duration($conversation_metrics['avg_duration'])); ?></div>
            </div>
        </div>

        <div class="ds-metric-card">
            <div class="ds-metric-icon">📝</div>
            <div class="ds-metric-content">
                <div class="ds-metric-label"><?php esc_html_e('Avg Messages/Conv', 'ds-chat'); ?></div>
                <div class="ds-metric-value"><?php echo esc_html(number_format($conversation_metrics['avg_messages'], 1)); ?></div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="ds-analytics-charts-row">
        <!-- Message Trends Chart -->
        <div class="ds-chart-card">
            <h3><?php esc_html_e('Message Trends', 'ds-chat'); ?></h3>
            <canvas id="ds-message-trends-chart"></canvas>
        </div>

        <!-- Language Distribution Chart -->
        <div class="ds-chart-card">
            <h3><?php esc_html_e('Language Distribution', 'ds-chat'); ?></h3>
            <canvas id="ds-language-chart"></canvas>
        </div>
    </div>

    <!-- Bottom Row -->
    <div class="ds-analytics-bottom-row">
        <!-- Top Agents -->
        <div class="ds-table-card">
            <h3><?php esc_html_e('Top Agents', 'ds-chat'); ?></h3>
            <table class="ds-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Agent', 'ds-chat'); ?></th>
                        <th><?php esc_html_e('Messages', 'ds-chat'); ?></th>
                        <th><?php esc_html_e('Conversations', 'ds-chat'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($top_agents)): ?>
                        <?php foreach ($top_agents as $agent): ?>
                            <tr>
                                <td>
                                    <?php
                                    $agent_manager = new DS_Agent_Manager();
                                    $agent_data = $agent_manager->get_agent($agent['agent_id']);
                                    echo esc_html($agent_data['name'] ?? 'Unknown');
                                    ?>
                                </td>
                                <td><?php echo esc_html(number_format($agent['message_count'])); ?></td>
                                <td><?php echo esc_html(number_format($agent['conversations'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="ds-empty-state">
                                <?php esc_html_e('No data available', 'ds-chat'); ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// Chart data
const dsAnalyticsData = {
    messageTrends: <?php echo json_encode($message_trends); ?>,
    languageDist: <?php echo json_encode($language_dist); ?>,
    period: '<?php echo esc_js($period); ?>'
};
</script>

<?php
/**
 * Format duration in seconds to human readable
 */
function ds_format_duration(int $seconds): string {
    if ($seconds < 60) {
        return $seconds . 's';
    } elseif ($seconds < 3600) {
        return round($seconds / 60) . 'm';
    } else {
        return round($seconds / 3600, 1) . 'h';
    }
}
?>

<script> 
// Chart data and translations 
const dsAnalyticsData = { 
    messageTrends: <?php echo json_encode($message_trends); ?>, 
    languageDist: <?php echo json_encode($language_dist); ?>, 
    period: '<?php echo esc_js($period); ?>', 
    i18n: { 
        messages: '<?php esc_html_e('Messages', 'ds-chat'); ?>', 
        conversations: '<?php esc_html_e('Conversations', 'ds-chat'); ?>', 
        english: '<?php esc_html_e('English', 'ds-chat'); ?>', 
        persian: '<?php esc_html_e('?????', 'ds-chat'); ?>', 
        arabic: '<?php esc_html_e('???????', 'ds-chat'); ?>', 
        spanish: '<?php esc_html_e('Espa�ol', 'ds-chat'); ?>', 
        french: '<?php esc_html_e('Fran�ais', 'ds-chat'); ?>', 
        german: '<?php esc_html_e('Deutsch', 'ds-chat'); ?>' 
    } 
}; 
</script>
