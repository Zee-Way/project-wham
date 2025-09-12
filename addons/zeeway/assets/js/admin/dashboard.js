/**
 * ZeeWay License Validation Dashboard JavaScript
 * Handles AJAX interactions for admin dashboard widgets
 */

(function($) {
    'use strict';

    const ZeeWayDashboard = {
        // Configuration
        config: {
            refreshInterval: 30000, // 30 seconds
            ajaxTimeout: 10000,
            baseUrl: window.ZeeWayConfig ? window.ZeeWayConfig.moduleUrl : this.detectModuleUrl(),
            endpoints: {
                status: 'ajax/dashboard_status.php',
                alerts: 'ajax/critical_alerts.php',
                validations: 'ajax/recent_validations.php',
                metrics: 'ajax/performance_metrics.php',
                serverInfo: 'ajax/server_info.php',
                validate: 'ajax/validate_license.php',
                refresh: 'ajax/refresh_cache.php'
            }
        },

        // Widget instances
        widgets: {},

        // Initialize dashboard
        init: function() {
            this.bindEvents();
            this.initializeWidgets();
            this.startAutoRefresh();
            this.initializeTooltips();
        },

        // Bind global events
        bindEvents: function() {
            // Global refresh button
            $(document).on('click', '.refresh-all-widgets', this.refreshAllWidgets.bind(this));
            
            // Widget refresh buttons
            $(document).on('click', '.widget-refresh', this.refreshWidget.bind(this));
            
            // Quick action buttons
            $(document).on('click', '.validate-license-btn', this.validateLicense.bind(this));
            $(document).on('click', '.refresh-cache-btn', this.refreshCache.bind(this));
            $(document).on('click', '.view-history-btn', this.viewValidationHistory.bind(this));
            $(document).on('click', '.check-status-btn', this.checkLicenseStatus.bind(this));
            
            // Auto-refresh toggle
            $(document).on('change', '.auto-refresh-toggle', this.toggleAutoRefresh.bind(this));
            
            // Widget collapse/expand
            $(document).on('click', '.widget-collapse', this.toggleWidgetCollapse.bind(this));
        },

        // Initialize all widgets
        initializeWidgets: function() {
            this.widgets.statusSummary = new StatusSummaryWidget();
            this.widgets.criticalAlerts = new CriticalAlertsWidget();
            this.widgets.recentValidations = new RecentValidationsWidget();
            this.widgets.performanceMetrics = new PerformanceMetricsWidget();
            this.widgets.quickActions = new QuickActionsWidget();
            this.widgets.serverInfo = new ServerInfoWidget();

            // Initialize each widget
            Object.values(this.widgets).forEach(widget => {
                if (widget.init) {
                    widget.init();
                }
            });
        },

        // Start auto-refresh timer
        startAutoRefresh: function() {
            if (this.autoRefreshTimer) {
                clearInterval(this.autoRefreshTimer);
            }

            this.autoRefreshTimer = setInterval(() => {
                if ($('.auto-refresh-toggle').is(':checked')) {
                    this.refreshAllWidgets();
                }
            }, this.config.refreshInterval);
        },

        // Refresh all widgets
        refreshAllWidgets: function() {
            const $button = $('.refresh-all-widgets');
            this.setButtonLoading($button, true);

            const promises = Object.values(this.widgets).map(widget => {
                if (widget.refresh) {
                    return widget.refresh();
                }
                return Promise.resolve();
            });

            Promise.all(promises)
                .finally(() => {
                    this.setButtonLoading($button, false);
                    this.showNotification('Dashboard refreshed successfully', 'success');
                });
        },

        // Refresh individual widget
        refreshWidget: function(e) {
            e.preventDefault();
            const $button = $(e.currentTarget);
            const widgetId = $button.closest('.dashboard-widget').data('widget-id');
            
            if (this.widgets[widgetId] && this.widgets[widgetId].refresh) {
                this.setButtonLoading($button, true);
                this.widgets[widgetId].refresh()
                    .finally(() => {
                        this.setButtonLoading($button, false);
                    });
            }
        },

        // Validate license action
        validateLicense: function(e) {
            e.preventDefault();
            const $button = $(e.currentTarget);
            
            this.setButtonLoading($button, true);
            
            this.makeAjaxRequest('validate', {}, 'POST')
                .then(response => {
                    if (response.success) {
                        this.showNotification('License validation completed', 'success');
                        // Refresh relevant widgets
                        if (this.widgets.statusSummary) {
                            this.widgets.statusSummary.refresh();
                        }
                        if (this.widgets.recentValidations) {
                            this.widgets.recentValidations.refresh();
                        }
                    } else {
                        this.showNotification(response.message || 'Validation failed', 'error');
                    }
                })
                .catch(error => {
                    this.showNotification('Error during validation: ' + error.message, 'error');
                })
                .finally(() => {
                    this.setButtonLoading($button, false);
                });
        },

        // Refresh cache action
        refreshCache: function(e) {
            e.preventDefault();
            const $button = $(e.currentTarget);
            
            this.setButtonLoading($button, true);
            
            this.makeAjaxRequest('refresh', {}, 'POST')
                .then(response => {
                    if (response.success) {
                        this.showNotification('Cache refreshed successfully', 'success');
                        this.refreshAllWidgets();
                    } else {
                        this.showNotification(response.message || 'Cache refresh failed', 'error');
                    }
                })
                .catch(error => {
                    this.showNotification('Error refreshing cache: ' + error.message, 'error');
                })
                .finally(() => {
                    this.setButtonLoading($button, false);
                });
        },

        // View validation history
        viewValidationHistory: function(e) {
            e.preventDefault();
            window.location.href = this.config.baseUrl + 'pages/validation_history.php';
        },

        // Check license status
        checkLicenseStatus: function(e) {
            e.preventDefault();
            window.location.href = this.config.baseUrl + 'pages/license_status.php';
        },

        // Toggle auto-refresh
        toggleAutoRefresh: function(e) {
            const enabled = $(e.currentTarget).is(':checked');
            if (enabled) {
                this.startAutoRefresh();
                this.showNotification('Auto-refresh enabled', 'info');
            } else {
                if (this.autoRefreshTimer) {
                    clearInterval(this.autoRefreshTimer);
                }
                this.showNotification('Auto-refresh disabled', 'info');
            }
        },

        // Toggle widget collapse
        toggleWidgetCollapse: function(e) {
            e.preventDefault();
            const $widget = $(e.currentTarget).closest('.dashboard-widget');
            const $content = $widget.find('.widget-content');
            
            $content.slideToggle();
            $widget.toggleClass('collapsed');
        },

        // Utility: Make AJAX request
        makeAjaxRequest: function(endpoint, data = {}, method = 'GET') {
            return new Promise((resolve, reject) => {
                $.ajax({
                    url: this.config.baseUrl + this.config.endpoints[endpoint],
                    method: method,
                    data: data,
                    timeout: this.config.ajaxTimeout,
                    dataType: 'json',
                    success: function(response) {
                        resolve(response);
                    },
                    error: function(xhr, status, error) {
                        reject(new Error(error || 'Request failed'));
                    }
                });
            });
        },

        // Utility: Set button loading state
        setButtonLoading: function($button, loading) {
            if (loading) {
                $button.prop('disabled', true);
                $button.find('i').removeClass().addClass('fas fa-spinner fa-spin');
                $button.data('original-text', $button.text());
                $button.find('.btn-text').text('Loading...');
            } else {
                $button.prop('disabled', false);
                $button.find('i').removeClass('fa-spinner fa-spin');
                const originalText = $button.data('original-text');
                if (originalText) {
                    $button.find('.btn-text').text(originalText);
                }
                // Restore original icon (will be handled by individual widgets)
                setTimeout(() => {
                    $button.find('i').removeClass().addClass($button.data('icon-class') || 'fas fa-sync');
                }, 100);
            }
        },

        // Utility: Show notification
        showNotification: function(message, type = 'info') {
            // Use WHMCS notification system if available
            if (typeof WHMCS !== 'undefined' && WHMCS.utils && WHMCS.utils.showMessage) {
                WHMCS.utils.showMessage(message, type);
                return;
            }

            // Fallback to custom notification
            const alertClass = type === 'success' ? 'alert-success' : 
                              type === 'error' ? 'alert-danger' : 
                              type === 'warning' ? 'alert-warning' : 'alert-info';
            
            const $notification = $(`
                <div class="alert ${alertClass} alert-dismissible fade show zeeway-notification" role="alert">
                    ${message}
                    <button type="button" class="close" data-dismiss="alert">
                        <span>&times;</span>
                    </button>
                </div>
            `);

            $('.main-content').prepend($notification);
            
            // Auto-hide after 5 seconds
            setTimeout(() => {
                $notification.fadeOut(() => $notification.remove());
            }, 5000);
        },

        // Initialize tooltips
        initializeTooltips: function() {
            $('[data-toggle="tooltip"]').tooltip();
        },

        // Detect module URL when ZeeWayConfig is not available
        detectModuleUrl: function() {
            // Extract admin directory from current path
            const pathname = window.location.pathname;
            const adminDirMatch = pathname.match(/\/([^\/]+)\/addonmodules\.php/);
            const adminDir = adminDirMatch ? adminDirMatch[1] : 'admin';
            
            return pathname.replace('/' + adminDir + '/', '/modules/addons/zeeway/');
        }
    };

    // Widget Base Class
    class BaseWidget {
        constructor(widgetId) {
            this.widgetId = widgetId;
            this.$widget = $(`.dashboard-widget[data-widget-id="${widgetId}"]`);
            this.$content = this.$widget.find('.widget-content');
        }

        init() {
            // Override in subclasses
        }

        refresh() {
            // Override in subclasses
            return Promise.resolve();
        }

        updateContent(html) {
            this.$content.html(html);
        }

        showLoading() {
            this.$content.html(`
                <div class="text-center p-3">
                    <i class="fas fa-spinner fa-spin"></i>
                    <span class="ml-2">Loading...</span>
                </div>
            `);
        }

        showError(message) {
            this.$content.html(`
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span class="ml-2">${message}</span>
                </div>
            `);
        }
    }

    // Status Summary Widget
    class StatusSummaryWidget extends BaseWidget {
        constructor() {
            super('statusSummary');
        }

        refresh() {
            this.showLoading();
            return ZeeWayDashboard.makeAjaxRequest('status')
                .then(response => {
                    if (response.success) {
                        this.updateContent(response.html);
                    } else {
                        this.showError(response.message || 'Failed to load status');
                    }
                })
                .catch(error => {
                    this.showError('Error loading status: ' + error.message);
                });
        }
    }

    // Critical Alerts Widget
    class CriticalAlertsWidget extends BaseWidget {
        constructor() {
            super('criticalAlerts');
        }

        refresh() {
            this.showLoading();
            return ZeeWayDashboard.makeAjaxRequest('alerts')
                .then(response => {
                    if (response.success) {
                        this.updateContent(response.html);
                        this.updateAlertBadge(response.count);
                    } else {
                        this.showError(response.message || 'Failed to load alerts');
                    }
                })
                .catch(error => {
                    this.showError('Error loading alerts: ' + error.message);
                });
        }

        updateAlertBadge(count) {
            const $badge = this.$widget.find('.widget-header .badge');
            if (count > 0) {
                $badge.text(count).show();
            } else {
                $badge.hide();
            }
        }
    }

    // Recent Validations Widget
    class RecentValidationsWidget extends BaseWidget {
        constructor() {
            super('recentValidations');
        }

        refresh() {
            this.showLoading();
            return ZeeWayDashboard.makeAjaxRequest('validations')
                .then(response => {
                    if (response.success) {
                        this.updateContent(response.html);
                    } else {
                        this.showError(response.message || 'Failed to load validations');
                    }
                })
                .catch(error => {
                    this.showError('Error loading validations: ' + error.message);
                });
        }
    }

    // Performance Metrics Widget
    class PerformanceMetricsWidget extends BaseWidget {
        constructor() {
            super('performanceMetrics');
        }

        init() {
            // Initialize chart if needed
            this.initChart();
        }

        refresh() {
            this.showLoading();
            return ZeeWayDashboard.makeAjaxRequest('metrics')
                .then(response => {
                    if (response.success) {
                        this.updateContent(response.html);
                        if (response.chartData) {
                            this.updateChart(response.chartData);
                        }
                    } else {
                        this.showError(response.message || 'Failed to load metrics');
                    }
                })
                .catch(error => {
                    this.showError('Error loading metrics: ' + error.message);
                });
        }

        initChart() {
            // Chart initialization will be handled by the template
            // This is a placeholder for chart-specific logic
        }

        updateChart(data) {
            // Update chart data - implementation depends on chart library
            const event = new CustomEvent('updateMetricsChart', { detail: data });
            this.$widget[0].dispatchEvent(event);
        }
    }

    // Quick Actions Widget
    class QuickActionsWidget extends BaseWidget {
        constructor() {
            super('quickActions');
        }

        init() {
            // Actions are handled by global event handlers
            // This widget doesn't need special initialization
        }
    }

    // Server Info Widget
    class ServerInfoWidget extends BaseWidget {
        constructor() {
            super('serverInfo');
        }

        refresh() {
            this.showLoading();
            return ZeeWayDashboard.makeAjaxRequest('serverInfo')
                .then(response => {
                    if (response.success) {
                        this.updateContent(response.html);
                    } else {
                        this.showError(response.message || 'Failed to load server info');
                    }
                })
                .catch(error => {
                    this.showError('Error loading server info: ' + error.message);
                });
        }
    }

    // Initialize when document is ready
    $(document).ready(function() {
        ZeeWayDashboard.init();
    });

    // Export for global access
    window.ZeeWayDashboard = ZeeWayDashboard;

})(jQuery);
