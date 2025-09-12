/**
 * ZeeWay Dashboard JavaScript
 * Handles dashboard widgets, real-time updates, and interactive features
 */

class ZeeWayDashboard {
    constructor() {
        this.widgets = {};
        this.refreshIntervals = {};
        this.isRefreshing = false;
        
        this.init();
    }

    init() {
        this.setupWidgets();
        this.setupRefreshControls();
        this.setupRealTimeUpdates();
        this.setupQuickStats();
        this.bindEvents();
        
        // Start auto-refresh if enabled
        if (this.isAutoRefreshEnabled()) {
            this.startAutoRefresh();
        }
    }

    setupWidgets() {
        const self = this;
        
        // Initialize each widget
        $('.dashboard-widget').each(function() {
            const $widget = $(this);
            const widgetId = $widget.data('widget-id');
            const refreshInterval = $widget.data('refresh-interval') || 30000; // Default 30 seconds
            
            self.widgets[widgetId] = {
                element: $widget,
                refreshInterval: refreshInterval,
                lastUpdate: Date.now(),
                isLoading: false
            };
            
            // Setup widget-specific controls
            self.setupWidgetControls($widget, widgetId);
        });
    }

    setupWidgetControls($widget, widgetId) {
        const self = this;
        
        // Refresh button
        $widget.find('.refresh-widget').on('click', function(e) {
            e.preventDefault();
            self.refreshWidget(widgetId);
        });
        
        // Settings button
        $widget.find('.widget-settings').on('click', function(e) {
            e.preventDefault();
            self.showWidgetSettings(widgetId);
        });
        
        // Minimize/maximize button
        $widget.find('.minimize-widget').on('click', function(e) {
            e.preventDefault();
            self.toggleWidget(widgetId);
        });
        
        // Close button
        $widget.find('.close-widget').on('click', function(e) {
            e.preventDefault();
            self.hideWidget(widgetId);
        });
    }

    setupRefreshControls() {
        const self = this;
        
        // Global refresh button
        $('#refreshDashboard').on('click', function(e) {
            e.preventDefault();
            self.refreshAllWidgets();
        });
        
        // Auto-refresh toggle
        $('#autoRefreshToggle').on('change', function() {
            if ($(this).is(':checked')) {
                self.startAutoRefresh();
            } else {
                self.stopAutoRefresh();
            }
        });
        
        // Refresh interval selector
        $('#refreshInterval').on('change', function() {
            const interval = parseInt($(this).val());
            self.updateRefreshInterval(interval);
        });
    }

    setupRealTimeUpdates() {
        // Setup EventSource for real-time updates if supported
        if (typeof(EventSource) !== "undefined") {
            this.setupEventSource();
        }
        
        // Fallback to polling for older browsers
        this.setupPolling();
    }

    setupEventSource() {
        const self = this;
        
        try {
            const eventSource = new EventSource(ZeeWayConfig.endpoints.realtime);
            
            eventSource.onmessage = function(event) {
                const data = JSON.parse(event.data);
                self.handleRealTimeUpdate(data);
            };
            
            eventSource.onerror = function(event) {
                console.warn('EventSource error, falling back to polling');
                eventSource.close();
                self.setupPolling();
            };
            
            this.eventSource = eventSource;
        } catch (error) {
            console.warn('EventSource not available, using polling');
            this.setupPolling();
        }
    }

    setupPolling() {
        const self = this;
        
        // Poll for updates every 30 seconds
        this.pollingInterval = setInterval(function() {
            if (!self.isRefreshing) {
                self.checkForUpdates();
            }
        }, 30000);
    }

    setupQuickStats() {
        this.refreshQuickStats();
    }

    bindEvents() {
        const self = this;
        
        // Window resize handler
        $(window).on('resize', function() {
            self.handleResize();
        });
        
        // Page visibility change handler
        $(document).on('visibilitychange', function() {
            if (document.hidden) {
                self.pauseAutoRefresh();
            } else {
                self.resumeAutoRefresh();
            }
        });
        
        // Before unload handler
        $(window).on('beforeunload', function() {
            self.cleanup();
        });
    }

    refreshWidget(widgetId) {
        const widget = this.widgets[widgetId];
        if (!widget || widget.isLoading) {
            return;
        }

        const $widget = widget.element;
        const $content = $widget.find('.widget-content');
        const $refreshBtn = $widget.find('.refresh-widget');

        // Set loading state
        widget.isLoading = true;
        $refreshBtn.addClass('loading').prop('disabled', true);
        $content.addClass('loading');

        // Add loading overlay
        this.showLoadingOverlay($widget);

        const ajaxData = {
            action: 'refresh_widget',
            widget_id: widgetId,
            csrf_token: ZeeWayConfig.csrf_token
        };

        $.ajax({
            url: ZeeWayConfig.endpoints.dashboard,
            type: 'POST',
            data: ajaxData,
            dataType: 'json',
            timeout: 30000,
            success: (response) => {
                this.handleWidgetRefreshSuccess(widgetId, response);
            },
            error: (xhr, status, error) => {
                this.handleWidgetRefreshError(widgetId, xhr, status, error);
            },
            complete: () => {
                // Remove loading state
                widget.isLoading = false;
                $refreshBtn.removeClass('loading').prop('disabled', false);
                $content.removeClass('loading');
                this.hideLoadingOverlay($widget);
                
                // Update last refresh time
                widget.lastUpdate = Date.now();
                this.updateLastRefreshTime($widget);
            }
        });
    }

    handleWidgetRefreshSuccess(widgetId, response) {
        if (response.success) {
            const $widget = this.widgets[widgetId].element;
            const $content = $widget.find('.widget-content');
            
            // Update widget content
            if (response.html) {
                $content.html(response.html);
            }
            
            // Update widget data attributes
            if (response.data) {
                this.updateWidgetData($widget, response.data);
            }
            
            // Trigger widget refresh event
            $widget.trigger('widget:refreshed', [response]);
            
            // Show success notification
            this.showNotification('Widget refreshed successfully', 'success');
            
        } else {
            this.showNotification(response.message || 'Failed to refresh widget', 'error');
        }
    }

    handleWidgetRefreshError(widgetId, xhr, status, error) {
        console.error('Widget refresh error:', error);
        
        let message = 'Failed to refresh widget';
        if (status === 'timeout') {
            message = 'Request timed out. Please try again.';
        } else if (xhr.status === 403) {
            message = 'Permission denied. Please refresh the page.';
        } else if (xhr.status >= 500) {
            message = 'Server error. Please try again later.';
        }
        
        this.showNotification(message, 'error');
    }

    refreshAllWidgets() {
        if (this.isRefreshing) {
            return;
        }

        this.isRefreshing = true;
        const widgetIds = Object.keys(this.widgets);
        let completed = 0;

        // Show global loading indicator
        this.showGlobalLoading();

        widgetIds.forEach(widgetId => {
            this.refreshWidget(widgetId);
            
            // Listen for completion
            this.widgets[widgetId].element.one('widget:refreshed widget:error', () => {
                completed++;
                if (completed === widgetIds.length) {
                    this.isRefreshing = false;
                    this.hideGlobalLoading();
                    this.showNotification('All widgets refreshed', 'success');
                }
            });
        });
    }

    startAutoRefresh() {
        if (this.autoRefreshTimer) {
            clearInterval(this.autoRefreshTimer);
        }

        const interval = this.getRefreshInterval();
        this.autoRefreshTimer = setInterval(() => {
            if (!document.hidden && !this.isRefreshing) {
                this.refreshAllWidgets();
            }
        }, interval);

        this.updateAutoRefreshIndicator(true);
    }

    stopAutoRefresh() {
        if (this.autoRefreshTimer) {
            clearInterval(this.autoRefreshTimer);
            this.autoRefreshTimer = null;
        }

        this.updateAutoRefreshIndicator(false);
    }

    pauseAutoRefresh() {
        this.autoRefreshPaused = true;
    }

    resumeAutoRefresh() {
        this.autoRefreshPaused = false;
    }

    checkForUpdates() {
        $.ajax({
            url: ZeeWayConfig.endpoints.check_updates,
            type: 'GET',
            data: {
                last_check: this.lastUpdateCheck || 0
            },
            dataType: 'json',
            success: (response) => {
                if (response.updates && response.updates.length > 0) {
                    this.handleUpdates(response.updates);
                }
                this.lastUpdateCheck = Date.now();
            },
            error: (xhr, status, error) => {
                console.warn('Update check failed:', error);
            }
        });
    }

    handleUpdates(updates) {
        updates.forEach(update => {
            switch (update.type) {
                case 'widget_data':
                    this.updateWidgetFromServer(update.widget_id, update.data);
                    break;
                case 'notification':
                    this.showNotification(update.message, update.level);
                    break;
                case 'quick_stats':
                    this.updateQuickStats(update.data);
                    break;
                case 'alert':
                    this.handleAlert(update);
                    break;
            }
        });
    }

    handleRealTimeUpdate(data) {
        switch (data.type) {
            case 'license_validation':
                this.updateValidationWidget(data);
                break;
            case 'server_status':
                this.updateServerWidget(data);
                break;
            case 'alert':
                this.updateAlertsWidget(data);
                break;
            case 'performance':
                this.updatePerformanceWidget(data);
                break;
        }
    }

    updateValidationWidget(data) {
        const $widget = $('#recent-validations-widget');
        if ($widget.length) {
            // Add new validation to the list
            const $validationsList = $widget.find('.validations-list');
            const validationHtml = this.renderValidationItem(data.validation);
            $validationsList.prepend(validationHtml);
            
            // Limit to last 10 validations
            $validationsList.find('.validation-item:gt(9)').remove();
            
            // Update stats
            this.updateValidationStats($widget, data.stats);
            
            // Highlight new item
            $validationsList.find('.validation-item:first').addClass('new');
        }
    }

    updateServerWidget(data) {
        const $widget = $('#server-info-widget');
        if ($widget.length) {
            const $serverItem = $widget.find(`[data-server-id="${data.server_id}"]`);
            if ($serverItem.length) {
                $serverItem.removeClass('status-online status-offline status-warning')
                          .addClass(`status-${data.status}`);
                
                $serverItem.find('.server-status i').attr('class', 
                    `fas fa-circle text-${this.getStatusColor(data.status)}`);
                
                if (data.response_time) {
                    $serverItem.find('.response-time').text(`${data.response_time}ms`);
                }
            }
        }
    }

    updateAlertsWidget(data) {
        const $widget = $('#critical-alerts-widget');
        if ($widget.length) {
            if (data.alert) {
                // Add new alert
                const alertHtml = this.renderAlertItem(data.alert);
                $widget.find('.alerts-list').prepend(alertHtml);
                
                // Update alert count
                this.updateAlertCount($widget);
                
                // Show notification for critical alerts
                if (data.alert.severity === 'critical') {
                    this.showNotification(data.alert.message, 'error', true);
                }
            }
        }
    }

    updatePerformanceWidget(data) {
        const $widget = $('#performance-metrics-widget');
        if ($widget.length) {
            // Update KPI values
            Object.keys(data.metrics).forEach(key => {
                const $metric = $widget.find(`[data-metric="${key}"]`);
                if ($metric.length) {
                    $metric.find('.kpi-value').text(data.metrics[key]);
                }
            });
            
            // Update charts if available
            if (window.performanceCharts && data.chart_data) {
                this.updatePerformanceCharts(data.chart_data);
            }
        }
    }

    refreshQuickStats() {
        $.ajax({
            url: ZeeWayConfig.endpoints.quick_stats,
            type: 'GET',
            dataType: 'json',
            success: (response) => {
                if (response.success) {
                    this.updateQuickStats(response.stats);
                }
            },
            error: (xhr, status, error) => {
                console.warn('Quick stats refresh failed:', error);
            }
        });
    }

    updateQuickStats(stats) {
        Object.keys(stats).forEach(key => {
            const $stat = $(`.quick-stat[data-stat="${key}"]`);
            if ($stat.length) {
                const $value = $stat.find('.stat-value');
                const $change = $stat.find('.stat-change');
                
                // Animate value change
                this.animateValue($value, stats[key].value);
                
                // Update change indicator
                if (stats[key].change !== undefined) {
                    $change.removeClass('positive negative')
                           .addClass(stats[key].change >= 0 ? 'positive' : 'negative')
                           .find('.change-value').text(Math.abs(stats[key].change) + '%');
                }
            }
        });
    }

    animateValue($element, newValue) {
        const currentValue = parseFloat($element.text().replace(/[^0-9.-]/g, '')) || 0;
        const increment = (newValue - currentValue) / 20;
        let current = currentValue;
        
        const timer = setInterval(() => {
            current += increment;
            if ((increment > 0 && current >= newValue) || 
                (increment < 0 && current <= newValue)) {
                current = newValue;
                clearInterval(timer);
            }
            $element.text(this.formatValue(current));
        }, 50);
    }

    formatValue(value) {
        if (value >= 1000000) {
            return (value / 1000000).toFixed(1) + 'M';
        } else if (value >= 1000) {
            return (value / 1000).toFixed(1) + 'K';
        } else {
            return Math.round(value).toString();
        }
    }

    showLoadingOverlay($widget) {
        const $overlay = $('<div class="widget-loading-overlay"><i class="fas fa-spinner fa-spin"></i></div>');
        $widget.find('.widget-content').append($overlay);
    }

    hideLoadingOverlay($widget) {
        $widget.find('.widget-loading-overlay').remove();
    }

    showGlobalLoading() {
        $('#dashboardLoading').show();
    }

    hideGlobalLoading() {
        $('#dashboardLoading').hide();
    }

    showNotification(message, type = 'info', persistent = false) {
        const $notification = $(`
            <div class="zeeway-notification notification-${type}">
                <i class="fas fa-${this.getNotificationIcon(type)}"></i>
                <span class="notification-message">${message}</span>
                <button class="notification-close"><i class="fas fa-times"></i></button>
            </div>
        `);

        $('#notificationContainer').append($notification);

        // Auto-hide after 5 seconds unless persistent
        if (!persistent) {
            setTimeout(() => {
                $notification.fadeOut(() => $notification.remove());
            }, 5000);
        }

        // Handle close button
        $notification.find('.notification-close').on('click', function() {
            $notification.fadeOut(() => $notification.remove());
        });
    }

    getNotificationIcon(type) {
        const icons = {
            success: 'check-circle',
            error: 'exclamation-triangle',
            warning: 'exclamation-triangle',
            info: 'info-circle'
        };
        return icons[type] || 'info-circle';
    }

    getStatusColor(status) {
        const colors = {
            online: 'success',
            offline: 'danger',
            warning: 'warning',
            unknown: 'muted'
        };
        return colors[status] || 'muted';
    }

    updateLastRefreshTime($widget) {
        const now = new Date();
        const timeString = now.toLocaleTimeString();
        $widget.find('.last-refresh').text(`Last updated: ${timeString}`);
    }

    updateAutoRefreshIndicator(enabled) {
        const $indicator = $('#autoRefreshIndicator');
        if (enabled) {
            $indicator.addClass('active').text('Auto-refresh ON');
        } else {
            $indicator.removeClass('active').text('Auto-refresh OFF');
        }
    }

    isAutoRefreshEnabled() {
        return $('#autoRefreshToggle').is(':checked');
    }

    getRefreshInterval() {
        return parseInt($('#refreshInterval').val()) * 1000 || 60000; // Default 60 seconds
    }

    updateRefreshInterval(interval) {
        if (this.autoRefreshTimer) {
            this.stopAutoRefresh();
            this.startAutoRefresh();
        }
    }

    handleResize() {
        // Adjust widget layouts on resize
        $('.dashboard-widget').each(function() {
            const $widget = $(this);
            // Trigger widget resize event
            $widget.trigger('widget:resize');
        });
    }

    cleanup() {
        // Clean up intervals and event sources
        if (this.autoRefreshTimer) {
            clearInterval(this.autoRefreshTimer);
        }
        
        if (this.pollingInterval) {
            clearInterval(this.pollingInterval);
        }
        
        if (this.eventSource) {
            this.eventSource.close();
        }
    }

    // Widget management methods
    toggleWidget(widgetId) {
        const $widget = this.widgets[widgetId].element;
        const $content = $widget.find('.widget-content');
        const $toggle = $widget.find('.minimize-widget');
        
        if ($content.is(':visible')) {
            $content.slideUp();
            $toggle.find('i').removeClass('fa-minus').addClass('fa-plus');
            $widget.addClass('minimized');
        } else {
            $content.slideDown();
            $toggle.find('i').removeClass('fa-plus').addClass('fa-minus');
            $widget.removeClass('minimized');
        }
    }

    hideWidget(widgetId) {
        const $widget = this.widgets[widgetId].element;
        $widget.fadeOut(() => {
            $widget.addClass('hidden');
        });
    }

    showWidgetSettings(widgetId) {
        // Implementation for widget settings modal
        console.log('Show settings for widget:', widgetId);
    }
}

// Initialize dashboard when DOM is ready
$(document).ready(function() {
    // Check if we're on the dashboard page
    if ($('.zeeway-dashboard').length) {
        window.zeeWayDashboard = new ZeeWayDashboard();
    }
});

// Export for use in other modules
window.ZeeWayDashboard = ZeeWayDashboard;
