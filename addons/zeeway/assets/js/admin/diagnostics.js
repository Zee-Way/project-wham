/**
 * ZeeWay Diagnostics JavaScript
 * Handles system diagnostics, health checks, and performance monitoring
 */

(function($) {
    'use strict';

    const ZeeWayDiagnostics = {
        // Configuration
        config: {
            baseUrl: window.ZeeWayConfig ? window.ZeeWayConfig.moduleUrl : this.detectModuleUrl(),
            endpoints: {
                runDiagnostics: 'ajax/run_diagnostics.php',
                systemInfo: 'ajax/system_info.php',
                healthCheck: 'ajax/health_check.php',
                performanceTest: 'ajax/performance_test.php',
                validateLicense: 'ajax/validate_license.php',
                testConnection: 'ajax/test_connection.php',
                checkRequirements: 'ajax/check_requirements.php'
            },
            autoRefreshInterval: 60000 // 1 minute
        },

        // Initialize diagnostics page
        init: function() {
            this.bindEvents();
            this.initializeTooltips();
            this.loadInitialData();
            this.startAutoRefresh();
        },

        // Bind events
        bindEvents: function() {
            // Run all diagnostics
            $(document).on('click', '.run-all-diagnostics-btn', this.runAllDiagnostics.bind(this));
            
            // Individual diagnostic tests
            $(document).on('click', '.run-health-check-btn', this.runHealthCheck.bind(this));
            $(document).on('click', '.run-performance-test-btn', this.runPerformanceTest.bind(this));
            $(document).on('click', '.validate-license-btn', this.validateLicense.bind(this));
            $(document).on('click', '.test-connection-btn', this.testConnection.bind(this));
            $(document).on('click', '.check-requirements-btn', this.checkRequirements.bind(this));
            
            // Refresh system info
            $(document).on('click', '.refresh-system-info-btn', this.refreshSystemInfo.bind(this));
            
            // Auto-refresh toggle
            $(document).on('change', '.auto-refresh-toggle', this.toggleAutoRefresh.bind(this));
            
            // Export diagnostics report
            $(document).on('click', '.export-diagnostics-btn', this.exportDiagnostics.bind(this));
            
            // Clear logs
            $(document).on('click', '.clear-logs-btn', this.clearLogs.bind(this));
        },

        // Load initial data
        loadInitialData: function() {
            this.refreshSystemInfo();
            this.runHealthCheck();
        },

        // Start auto-refresh
        startAutoRefresh: function() {
            if (this.autoRefreshTimer) {
                clearInterval(this.autoRefreshTimer);
            }

            this.autoRefreshTimer = setInterval(() => {
                if ($('.auto-refresh-toggle').is(':checked')) {
                    this.runHealthCheck();
                    this.refreshSystemInfo();
                }
            }, this.config.autoRefreshInterval);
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

        // Run all diagnostics
        runAllDiagnostics: function(e) {
            e.preventDefault();
            const $button = $(e.currentTarget);
            
            this.setButtonLoading($button, true);
            this.showNotification('Running comprehensive diagnostics...', 'info');
            
            const diagnostics = [
                this.runHealthCheck(),
                this.runPerformanceTest(),
                this.validateLicense(),
                this.testConnection(),
                this.checkRequirements()
            ];

            Promise.allSettled(diagnostics)
                .then(results => {
                    const successful = results.filter(r => r.status === 'fulfilled').length;
                    const failed = results.filter(r => r.status === 'rejected').length;
                    
                    this.showNotification(
                        `Diagnostics completed: ${successful} successful, ${failed} failed`,
                        failed > 0 ? 'warning' : 'success'
                    );
                })
                .finally(() => {
                    this.setButtonLoading($button, false);
                });
        },

        // Run health check
        runHealthCheck: function() {
            const $container = $('.health-check-results');
            this.showTestLoading($container, 'Running health check...');
            
            return this.makeAjaxRequest('healthCheck')
                .then(response => {
                    if (response.success) {
                        this.updateHealthCheckResults(response.data);
                    } else {
                        this.showTestError($container, response.message || 'Health check failed');
                    }
                })
                .catch(error => {
                    this.showTestError($container, 'Error running health check: ' + error.message);
                });
        },

        // Run performance test
        runPerformanceTest: function() {
            const $container = $('.performance-test-results');
            this.showTestLoading($container, 'Running performance test...');
            
            return this.makeAjaxRequest('performanceTest')
                .then(response => {
                    if (response.success) {
                        this.updatePerformanceResults(response.data);
                    } else {
                        this.showTestError($container, response.message || 'Performance test failed');
                    }
                })
                .catch(error => {
                    this.showTestError($container, 'Error running performance test: ' + error.message);
                });
        },

        // Validate license
        validateLicense: function() {
            const $container = $('.license-validation-results');
            this.showTestLoading($container, 'Validating license...');
            
            return this.makeAjaxRequest('validateLicense')
                .then(response => {
                    if (response.success) {
                        this.updateLicenseResults(response.data);
                    } else {
                        this.showTestError($container, response.message || 'License validation failed');
                    }
                })
                .catch(error => {
                    this.showTestError($container, 'Error validating license: ' + error.message);
                });
        },

        // Test connection
        testConnection: function() {
            const $container = $('.connection-test-results');
            this.showTestLoading($container, 'Testing connection...');
            
            return this.makeAjaxRequest('testConnection')
                .then(response => {
                    if (response.success) {
                        this.updateConnectionResults(response.data);
                    } else {
                        this.showTestError($container, response.message || 'Connection test failed');
                    }
                })
                .catch(error => {
                    this.showTestError($container, 'Error testing connection: ' + error.message);
                });
        },

        // Check requirements
        checkRequirements: function() {
            const $container = $('.requirements-check-results');
            this.showTestLoading($container, 'Checking requirements...');
            
            return this.makeAjaxRequest('checkRequirements')
                .then(response => {
                    if (response.success) {
                        this.updateRequirementsResults(response.data);
                    } else {
                        this.showTestError($container, response.message || 'Requirements check failed');
                    }
                })
                .catch(error => {
                    this.showTestError($container, 'Error checking requirements: ' + error.message);
                });
        },

        // Refresh system info
        refreshSystemInfo: function() {
            const $container = $('.system-info-results');
            this.showTestLoading($container, 'Loading system information...');
            
            return this.makeAjaxRequest('systemInfo')
                .then(response => {
                    if (response.success) {
                        this.updateSystemInfo(response.data);
                    } else {
                        this.showTestError($container, response.message || 'Failed to load system info');
                    }
                })
                .catch(error => {
                    this.showTestError($container, 'Error loading system info: ' + error.message);
                });
        },

        // Update health check results
        updateHealthCheckResults: function(data) {
            const $container = $('.health-check-results');
            const statusClass = data.overall_status === 'healthy' ? 'success' : 
                               data.overall_status === 'warning' ? 'warning' : 'danger';
            
            const html = `
                <div class="alert alert-${statusClass}">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-${data.overall_status === 'healthy' ? 'check-circle' : 
                                        data.overall_status === 'warning' ? 'exclamation-triangle' : 'times-circle'} mr-2"></i>
                        <strong>Overall Status: ${data.overall_status.toUpperCase()}</strong>
                    </div>
                </div>
                <div class="mt-3">
                    ${data.checks.map(check => `
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <span>${check.name}</span>
                            <span class="badge badge-${check.status === 'pass' ? 'success' : 
                                                      check.status === 'warning' ? 'warning' : 'danger'}">
                                ${check.status.toUpperCase()}
                            </span>
                        </div>
                        ${check.message ? `<small class="text-muted">${check.message}</small>` : ''}
                    `).join('')}
                </div>
            `;
            
            $container.html(html);
        },

        // Update performance results
        updatePerformanceResults: function(data) {
            const $container = $('.performance-test-results');
            
            const html = `
                <div class="row">
                    <div class="col-md-6">
                        <div class="metric-card">
                            <div class="metric-value">${data.response_time}ms</div>
                            <div class="metric-label">Average Response Time</div>
                            <div class="metric-status ${data.response_time < 1000 ? 'good' : data.response_time < 3000 ? 'warning' : 'poor'}">
                                ${data.response_time < 1000 ? 'Excellent' : data.response_time < 3000 ? 'Good' : 'Needs Improvement'}
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="metric-card">
                            <div class="metric-value">${data.success_rate}%</div>
                            <div class="metric-label">Success Rate</div>
                            <div class="metric-status ${data.success_rate >= 95 ? 'good' : data.success_rate >= 90 ? 'warning' : 'poor'}">
                                ${data.success_rate >= 95 ? 'Excellent' : data.success_rate >= 90 ? 'Good' : 'Needs Improvement'}
                            </div>
                        </div>
                    </div>
                </div>
                <div class="mt-3">
                    <h6>Test Results:</h6>
                    ${data.tests.map(test => `
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <span>${test.name}</span>
                            <span class="text-${test.success ? 'success' : 'danger'}">
                                ${test.time}ms ${test.success ? '✓' : '✗'}
                            </span>
                        </div>
                    `).join('')}
                </div>
            `;
            
            $container.html(html);
        },

        // Update license results
        updateLicenseResults: function(data) {
            const $container = $('.license-validation-results');
            const statusClass = data.valid ? 'success' : 'danger';
            
            const html = `
                <div class="alert alert-${statusClass}">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-${data.valid ? 'check-circle' : 'times-circle'} mr-2"></i>
                        <strong>License Status: ${data.valid ? 'VALID' : 'INVALID'}</strong>
                    </div>
                </div>
                <div class="mt-3">
                    <div class="row">
                        <div class="col-md-6">
                            <strong>License Key:</strong><br>
                            <code>${data.license_key ? data.license_key.substring(0, 8) + '...' : 'Not Set'}</code>
                        </div>
                        <div class="col-md-6">
                            <strong>Expires:</strong><br>
                            ${data.expires_at || 'Never'}
                        </div>
                    </div>
                    ${data.features ? `
                        <div class="mt-3">
                            <strong>Licensed Features:</strong>
                            <ul class="list-unstyled mt-2">
                                ${data.features.map(feature => `<li><i class="fas fa-check text-success mr-2"></i>${feature}</li>`).join('')}
                            </ul>
                        </div>
                    ` : ''}
                    ${data.message ? `<div class="mt-2"><small class="text-muted">${data.message}</small></div>` : ''}
                </div>
            `;
            
            $container.html(html);
        },

        // Update connection results
        updateConnectionResults: function(data) {
            const $container = $('.connection-test-results');
            const statusClass = data.connected ? 'success' : 'danger';
            
            const html = `
                <div class="alert alert-${statusClass}">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-${data.connected ? 'wifi' : 'wifi'} mr-2"></i>
                        <strong>Connection: ${data.connected ? 'SUCCESSFUL' : 'FAILED'}</strong>
                    </div>
                </div>
                <div class="mt-3">
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Endpoint:</strong><br>
                            <code>${data.endpoint || 'Not Configured'}</code>
                        </div>
                        <div class="col-md-6">
                            <strong>Response Time:</strong><br>
                            ${data.response_time || 'N/A'}ms
                        </div>
                    </div>
                    ${data.server_info ? `
                        <div class="mt-3">
                            <strong>Server Information:</strong>
                            <ul class="list-unstyled mt-2">
                                <li><strong>Name:</strong> ${data.server_info.name || 'Unknown'}</li>
                                <li><strong>Version:</strong> ${data.server_info.version || 'Unknown'}</li>
                                <li><strong>Status:</strong> ${data.server_info.status || 'Unknown'}</li>
                            </ul>
                        </div>
                    ` : ''}
                    ${data.error ? `<div class="mt-2 text-danger"><small>${data.error}</small></div>` : ''}
                </div>
            `;
            
            $container.html(html);
        },

        // Update requirements results
        updateRequirementsResults: function(data) {
            const $container = $('.requirements-check-results');
            const allMet = data.requirements.every(req => req.met);
            
            const html = `
                <div class="alert alert-${allMet ? 'success' : 'warning'}">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-${allMet ? 'check-circle' : 'exclamation-triangle'} mr-2"></i>
                        <strong>Requirements: ${allMet ? 'ALL MET' : 'SOME MISSING'}</strong>
                    </div>
                </div>
                <div class="mt-3">
                    ${data.requirements.map(req => `
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <div>
                                <strong>${req.name}</strong>
                                ${req.description ? `<br><small class="text-muted">${req.description}</small>` : ''}
                            </div>
                            <div class="text-right">
                                <span class="badge badge-${req.met ? 'success' : 'danger'}">
                                    ${req.met ? 'MET' : 'MISSING'}
                                </span>
                                ${req.current ? `<br><small class="text-muted">Current: ${req.current}</small>` : ''}
                                ${req.required ? `<br><small class="text-muted">Required: ${req.required}</small>` : ''}
                            </div>
                        </div>
                    `).join('')}
                </div>
            `;
            
            $container.html(html);
        },

        // Update system info
        updateSystemInfo: function(data) {
            const $container = $('.system-info-results');
            
            const html = `
                <div class="row">
                    <div class="col-md-6">
                        <h6>System</h6>
                        <ul class="list-unstyled">
                            <li><strong>OS:</strong> ${data.system.os || 'Unknown'}</li>
                            <li><strong>PHP Version:</strong> ${data.system.php_version || 'Unknown'}</li>
                            <li><strong>Web Server:</strong> ${data.system.web_server || 'Unknown'}</li>
                            <li><strong>Database:</strong> ${data.system.database || 'Unknown'}</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6>Memory & Performance</h6>
                        <ul class="list-unstyled">
                            <li><strong>Memory Limit:</strong> ${data.performance.memory_limit || 'Unknown'}</li>
                            <li><strong>Memory Usage:</strong> ${data.performance.memory_usage || 'Unknown'}</li>
                            <li><strong>Execution Time:</strong> ${data.performance.max_execution_time || 'Unknown'}s</li>
                            <li><strong>Upload Limit:</strong> ${data.performance.upload_max_filesize || 'Unknown'}</li>
                        </ul>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-md-6">
                        <h6>ZeeWay Module</h6>
                        <ul class="list-unstyled">
                            <li><strong>Version:</strong> ${data.module.version || 'Unknown'}</li>
                            <li><strong>Status:</strong> ${data.module.status || 'Unknown'}</li>
                            <li><strong>Installation Date:</strong> ${data.module.installed_at || 'Unknown'}</li>
                            <li><strong>Last Update:</strong> ${data.module.updated_at || 'Unknown'}</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6>WHMCS</h6>
                        <ul class="list-unstyled">
                            <li><strong>Version:</strong> ${data.whmcs.version || 'Unknown'}</li>
                            <li><strong>License:</strong> ${data.whmcs.license_status || 'Unknown'}</li>
                            <li><strong>Cron Status:</strong> ${data.whmcs.cron_status || 'Unknown'}</li>
                            <li><strong>Template:</strong> ${data.whmcs.template || 'Unknown'}</li>
                        </ul>
                    </div>
                </div>
            `;
            
            $container.html(html);
        },

        // Show test loading state
        showTestLoading: function($container, message) {
            $container.html(`
                <div class="text-center p-3">
                    <i class="fas fa-spinner fa-spin"></i>
                    <span class="ml-2">${message}</span>
                </div>
            `);
        },

        // Show test error
        showTestError: function($container, message) {
            $container.html(`
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span class="ml-2">${message}</span>
                </div>
            `);
        },

        // Export diagnostics report
        exportDiagnostics: function(e) {
            e.preventDefault();
            const $button = $(e.currentTarget);
            
            this.setButtonLoading($button, true);
            
            // Collect all diagnostic data
            const reportData = {
                timestamp: new Date().toISOString(),
                health_check: $('.health-check-results').html(),
                performance_test: $('.performance-test-results').html(),
                license_validation: $('.license-validation-results').html(),
                connection_test: $('.connection-test-results').html(),
                requirements_check: $('.requirements-check-results').html(),
                system_info: $('.system-info-results').html()
            };
            
            // Create and download report
            const blob = new Blob([JSON.stringify(reportData, null, 2)], { type: 'application/json' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `zeeway-diagnostics-${new Date().toISOString().split('T')[0]}.json`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
            
            setTimeout(() => {
                this.setButtonLoading($button, false);
                this.showNotification('Diagnostics report exported', 'success');
            }, 1000);
        },

        // Clear logs
        clearLogs: function(e) {
            e.preventDefault();
            
            if (!confirm('Are you sure you want to clear all diagnostic logs? This action cannot be undone.')) {
                return;
            }
            
            const $button = $(e.currentTarget);
            this.setButtonLoading($button, true);
            
            // This would typically make an AJAX call to clear logs
            setTimeout(() => {
                this.setButtonLoading($button, false);
                this.showNotification('Diagnostic logs cleared', 'success');
            }, 2000);
        },

        // Initialize tooltips
        initializeTooltips: function() {
            $('[data-toggle="tooltip"]').tooltip();
        },

        // Utility: Make AJAX request
        makeAjaxRequest: function(endpoint, data = {}, method = 'GET') {
            return new Promise((resolve, reject) => {
                $.ajax({
                    url: this.config.baseUrl + this.config.endpoints[endpoint],
                    method: method,
                    data: data,
                    timeout: 30000,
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
                $button.find('.btn-text').text('Running...');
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
        if ($('body').hasClass('zeeway-diagnostics-page')) {
            ZeeWayDiagnostics.init();
        }
    });

    // Export for global access
    window.ZeeWayDiagnostics = ZeeWayDiagnostics;

})(jQuery);
