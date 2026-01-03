/**
 * Analytics Dashboard JavaScript
 * Handles charts and data visualization
 */

(function($) {
    'use strict';

    if (typeof dsAnalyticsData === 'undefined') return;

    const AnalyticsDashboard = {
        charts: {},

        init() {
            this.loadChartJS();
            this.initPeriodSelector();
        },

        loadChartJS() {
            // Load Chart.js from CDN
            if (typeof Chart === 'undefined') {
                const script = document.createElement('script');
                script.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js';
                script.onload = () => {
                    this.initCharts();
                };
                document.head.appendChild(script);
            } else {
                this.initCharts();
            }
        },

        initPeriodSelector() {
            $('#ds-analytics-period').on('change', function() {
                const period = $(this).val();
                const url = new URL(window.location);
                url.searchParams.set('period', period);
                window.location.href = url.toString();
            });
        },

        initCharts() {
            this.initMessageTrendsChart();
            this.initLanguageChart();
        },

        initMessageTrendsChart() {
            const ctx = document.getElementById('ds-message-trends-chart');
            if (!ctx) return;

            const data = dsAnalyticsData.messageTrends || [];
            const labels = data.map(item => item.date);
            const messageCounts = data.map(item => parseInt(item.count));
            const conversationCounts = data.map(item => parseInt(item.conversations));

            this.charts.messageTrends = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: dsAnalyticsData.i18n.messages,
                            data: messageCounts,
                            borderColor: '#2563eb',
                            backgroundColor: 'rgba(37, 99, 235, 0.1)',
                            tension: 0.4,
                            fill: true,
                        },
                        {
                            label: dsAnalyticsData.i18n.conversations,
                            data: conversationCounts,
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.1)',
                            tension: 0.4,
                            fill: true,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });
        },

        initLanguageChart() {
            const ctx = document.getElementById('ds-language-chart');
            if (!ctx) return;

            const data = dsAnalyticsData.languageDist || [];
            const labels = data.map(item => {
                const langNames = {
                    'en': 'English',
                    'fa': 'فارسی',
                    'ar': 'العربية',
                    'es': 'Español',
                    'fr': 'Français',
                    'de': 'Deutsch',
                };
                return langNames[item.language] || item.language.toUpperCase();
            });
            const counts = data.map(item => parseInt(item.count));

            // Generate colors
            const colors = [
                '#2563eb', '#10b981', '#f59e0b', '#ef4444',
                '#8b5cf6', '#ec4899', '#06b6d4', '#84cc16'
            ];

            this.charts.language = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: counts,
                        backgroundColor: colors.slice(0, labels.length),
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = ((context.parsed / total) * 100).toFixed(1);
                                    return context.label + ': ' + context.parsed + ' (' + percentage + '%)';
                                }
                            }
                        }
                    }
                }
            });
        }
    };

    // Initialize on document ready
    $(document).ready(() => {
        AnalyticsDashboard.init();
    });

})(jQuery);

