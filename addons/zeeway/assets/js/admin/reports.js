/**
 * ZeeWay Reports JavaScript
 * Handles charts, filters, and exports for reporting interface
 */

(function($) {
    'use strict';

    const ZeeWayReports = {
        // Configuration
        config: {
            baseUrl: window.ZeeWayConfig ? window.ZeeWayConfig.moduleUrl : this.detectModuleUrl(),
            endpoints: {
                chartData: 'ajax/chart_data.php',
                exportData: 'ajax/export_data.php',
                filterData: 'ajax/filter_data.php'
            },
            charts: {}
        },

        // Initialize reports page
        init: function() {
            this.bindEvents();
            this.initializeDatePickers();
            this.initializeCharts();
            this.loadInitialData();
        },

        // Bind events
        bindEvents: function() {
            // Filter controls
            $(document).on('change', '.report-filter', this.applyFilters.bind(this));
            $(document).on('click', '.apply-filters-btn', this.applyFilters.bind(this));
            $(document).on('click', '.reset-filters-btn', this.resetFilters.bind(this));
            
            // Export buttons
            $(document).on('click', '.export-btn', this.exportData.bind(this));
            
            // Chart type toggles
            $(document).on('click', '.chart-type-btn', this.changeChartType.bind(this));
            
            // Refresh data
            $(document).on('click', '.refresh-data-btn', this.refreshData.bind(this));
        },

        // Initialize date pickers
        initializeDatePickers: function() {
            if ($.fn.daterangepicker) {
                $('.date-range-picker').daterangepicker({
                    startDate: moment().subtract(29, 'days'),
                    endDate: moment(),
                    ranges: {
                        'Today': [moment(), moment()],
                        'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                        'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                        'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                        'This Month': [moment().startOf('month'), moment().endOf('month')],
                        'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
                    },
                    locale: {
                        format: 'YYYY-MM-DD'
                    }
                }, (start, end) => {
                    this.applyFilters();
                });
            } else {
                // Fallback to regular date inputs
                $('.date-range-picker').attr('type', 'date');
            }
        },

        // Initialize charts
        initializeCharts: function() {
            this.initValidationTrendChart();
            this.initPerformanceChart();
            this.initStatusDistributionChart();
            this.initResponseTimeChart();
        },

        // Initialize validation trend chart
        initValidationTrendChart: function() {
            const ctx = document.getElementById('validationTrendChart');
            if (!ctx) return;

            this.config.charts.validationTrend = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Successful Validations',
                        borderColor: '#28a745',
                        backgroundColor: 'rgba(40, 167, 69, 0.1)',
                        data: [],
                        tension: 0.4
                    }, {
                        label: 'Failed Validations',
                        borderColor: '#dc3545',
                        backgroundColor: 'rgba(220, 53, 69, 0.1)',
                        data: [],
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false
                        }
                    },
                    interaction: {
                        mode: 'nearest',
                        axis: 'x',
                        intersect: false
                    }
                }
            });
        },

        // Initialize performance chart
        initPerformanceChart: function() {
            const ctx = document.getElementById('performanceChart');
            if (!ctx) return;

            this.config.charts.performance = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Average Response Time (ms)',
                        backgroundColor: '#007bff',
                        borderColor: '#0056b3',
                        data: []
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Response Time (ms)'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });
        },

        // Initialize status distribution chart
        initStatusDistributionChart: function() {
            const ctx = document.getElementById('statusDistributionChart');
            if (!ctx) return;

            this.config.charts.statusDistribution = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Success', 'Failed', 'Error', 'Timeout'],
                    datasets: [{
                        data: [],
                        backgroundColor: [
                            '#28a745',
                            '#dc3545',
                            '#ffc107',
                            '#6c757d'
                        ],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        },

        // Initialize response time chart
        initResponseTimeChart: function() {
            const ctx = document.getElementById('responseTimeChart');
            if (!ctx) return;

            this.config.charts.responseTime = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Response Time',
                        borderColor: '#17a2b8',
                        backgroundColor: 'rgba(23, 162, 184, 0.1)',
                        data: [],
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Time (ms)'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });
        },

        // Load initial data
        loadInitialData: function() {
            this.refreshData();
        },

        // Apply filters
        applyFilters: function() {
            const filters = this.getFilterValues();
            
            this.makeAjaxRequest('filterData', filters)
                .then(response => {
                    if (response.success) {
                        this.updateCharts(response.data);
                        this.updateSummaryCards(response.summary);
                        this.showNotification('Filters applied successfully', 'success');
                    } else {
                        this.showNotification(response.message || 'Failed to apply filters', 'error');
                    }
                })
                .catch(error => {
                    this.showNotification('Error applying filters: ' + error.message, 'error');
                });
        },

        // Reset filters
        resetFilters: function() {
            $('.report-filter').val('');
            $('.date-range-picker').data('daterangepicker').setStartDate(moment().subtract(29, 'days'));
            $('.date-range-picker').data('daterangepicker').setEndDate(moment());
            this.applyFilters();
        },

        // Get filter values
        getFilterValues: function() {
            const filters = {};
            
            $('.report-filter').each(function() {
                const $this = $(this);
                const name = $this.attr('name');
                const value = $this.val();
                
                if (value) {
                    filters[name] = value;
                }
            });

            // Get date range
            const dateRangePicker = $('.date-range-picker').data('daterangepicker');
            if (dateRangePicker) {
                filters.start_date = dateRangePicker.startDate.format('YYYY-MM-DD');
                filters.end_date = dateRangePicker.endDate.format('YYYY-MM-DD');
            }

            return filters;
        },

        // Export data
        exportData: function(e) {
            e.preventDefault();
            const $button = $(e.currentTarget);
            const format = $button.data('format');
            const reportType = $button.data('report-type');
            
            const filters = this.getFilterValues();
            filters.format = format;
            filters.report_type = reportType;
            
            this.setButtonLoading($button, true);
            
            // Create form for file download
            const $form = $('<form>', {
                method: 'POST',
                action: this.config.baseUrl + this.config.endpoints.exportData
            });
            
            Object.keys(filters).forEach(key => {
                $form.append($('<input>', {
                    type: 'hidden',
                    name: key,
                    value: filters[key]
                }));
            });
            
            $('body').append($form);
            $form.submit();
            $form.remove();
            
            setTimeout(() => {
                this.setButtonLoading($button, false);
            }, 2000);
        },

        // Change chart type
        changeChartType: function(e) {
            e.preventDefault();
            const $button = $(e.currentTarget);
            const chartId = $button.data('chart-id');
            const newType = $button.data('chart-type');
            
            if (this.config.charts[chartId]) {
                this.config.charts[chartId].config.type = newType;
                this.config.charts[chartId].update();
                
                // Update active button
                $button.siblings().removeClass('active');
                $button.addClass('active');
            }
        },

        // Refresh data
        refreshData: function() {
            const $button = $('.refresh-data-btn');
            this.setButtonLoading($button, true);
            
            this.makeAjaxRequest('chartData', this.getFilterValues())
                .then(response => {
                    if (response.success) {
                        this.updateCharts(response.data);
                        this.updateSummaryCards(response.summary);
                        this.showNotification('Data refreshed successfully', 'success');
                    } else {
                        this.showNotification(response.message || 'Failed to refresh data', 'error');
                    }
                })
                .catch(error => {
                    this.showNotification('Error refreshing data: ' + error.message, 'error');
                })
                .finally(() => {
                    this.setButtonLoading($button, false);
                });
        },

        // Update all charts
        updateCharts: function(data) {
            // Update validation trend chart
            if (this.config.charts.validationTrend && data.validationTrend) {
                const chart = this.config.charts.validationTrend;
                chart.data.labels = data.validationTrend.labels;
                chart.data.datasets[0].data = data.validationTrend.success;
                chart.data.datasets[1].data = data.validationTrend.failed;
                chart.update();
            }

            // Update performance chart
            if (this.config.charts.performance && data.performance) {
                const chart = this.config.charts.performance;
                chart.data.labels = data.performance.labels;
                chart.data.datasets[0].data = data.performance.values;
                chart.update();
            }

            // Update status distribution chart
            if (this.config.charts.statusDistribution && data.statusDistribution) {
                const chart = this.config.charts.statusDistribution;
                chart.data.datasets[0].data = data.statusDistribution.values;
                chart.update();
            }

            // Update response time chart
            if (this.config.charts.responseTime && data.responseTime) {
                const chart = this.config.charts.responseTime;
                chart.data.labels = data.responseTime.labels;
                chart.data.datasets[0].data = data.responseTime.values;
                chart.update();
            }
        },

        // Update summary cards
        updateSummaryCards: function(summary) {
            Object.keys(summary).forEach(key => {
                const $card = $(`.summary-card .card-value[data-metric="${key}"]`);
                if ($card.length) {
                    $card.text(summary[key]);
                }
            });
        },

        // Utility: Make AJAX request
        makeAjaxRequest: function(endpoint, data = {}, method = 'GET') {
            return new Promise((resolve, reject) => {
                $.ajax({
                    url: this.config.baseUrl + this.config.endpoints[endpoint],
                    method: method,
                    data: data,
                    timeout: 15000,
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
            
            setTimeout(() => {
                $notification.fadeOut(() => $notification.remove());
            }, 5000);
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

    // Initialize when document is ready
    $(document).ready(function() {
        if ($('body').hasClass('zeeway-reports-page')) {
            ZeeWayReports.init();
        }
    });

    // Export for global access
    window.ZeeWayReports = ZeeWayReports;

})(jQuery);
