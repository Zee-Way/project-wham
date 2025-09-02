/**
 * ZeeWay Client Area JavaScript Functions
 * Handles interactive functionality for the client interface
 */

var ZeeWayClient = {
    
    // Configuration
    config: {
        apiEndpoint: 'clientarea.php',
        loadingClass: 'zeeway-loading',
        fadeSpeed: 300,
        diagnosticSteps: [
            { name: 'service_info', label: 'Service Information', progress: 10 },
            { name: 'dns_check', label: 'DNS Resolution', progress: 25 },
            { name: 'http_check', label: 'Website Connectivity', progress: 40 },
            { name: 'ssl_check', label: 'SSL Certificate', progress: 55 },
            { name: 'quota_check', label: 'Resource Quotas', progress: 70 },
            { name: 'expiry_check', label: 'Service Expiry', progress: 85 },
            { name: 'backup_check', label: 'Backup Status', progress: 100 }
        ]
    },
    
    // Current state
    state: {
        currentDiagnosticRunId: null,
        isRunningDiagnostics: false
    },
    
    // Initialize client interface
    init: function() {
        this.bindEvents();
        this.setupModals();
        this.initializeTooltips();
        this.checkForAutoRefresh();
    },
    
    // Bind event handlers
    bindEvents: function() {
        var self = this;
        
        // Global AJAX error handler
        $(document).ajaxError(function(event, xhr, settings, error) {
            if (xhr.status !== 0 && !settings.suppressErrors) {
                self.showAlert('Connection error. Please try again.', 'danger');
            }
        });
        
        // Diagnostic buttons
        $(document).on('click', '[data-action="run-diagnostics"]', function(e) {
            e.preventDefault();
            var serviceId = $(this).data('service-id');
            self.runDiagnostics(serviceId);
        });
        
        // Panel access buttons
        $(document).on('click', '[data-action="access-panel"]', function(e) {
            e.preventDefault();
            var serviceId = $(this).data('service-id');
            self.accessPanel(serviceId);
        });
        
        // Backup refresh buttons
        $(document).on('click', '[data-action="refresh-backup"]', function(e) {
            e.preventDefault();
            var serviceId = $(this).data('service-id');
            self.refreshBackupStatus(serviceId);
        });
        
        // Modal events
        $('.modal').on('hidden.bs.modal', function() {
            self.cleanupModal($(this));
        });
    },
    
    // Setup modal configurations
    setupModals: function() {
        // Diagnostic modal
        $('#diagnosticModal').on('show.bs.modal', function() {
            $(this).find('.modal-body').html(ZeeWayClient.getLoadingHTML('Preparing diagnostics...'));
        });
    },
    
    // Initialize tooltips
    initializeTooltips: function() {
        $('[data-toggle="tooltip"]').tooltip();
        $('[title]').tooltip();
    },
    
    // Check for auto-refresh requirements
    checkForAutoRefresh: function() {
        // Auto-refresh backup status if stale
        $('.backup-status[data-stale="true"]').each(function() {
            var serviceId = $(this).data('service-id');
            if (serviceId) {
                setTimeout(function() {
                    ZeeWayClient.refreshBackupStatus(serviceId, true);
                }, 2000);
            }
        });
    },
    
    // Diagnostic Functions
    runDiagnostics: function(serviceId) {
        if (this.state.isRunningDiagnostics) {
            this.showAlert('Diagnostics are already running. Please wait.', 'warning');
            return;
        }
        
        this.state.isRunningDiagnostics = true;
        this.showDiagnosticProgress(serviceId);
    },
    
    showDiagnosticProgress: function(serviceId) {
        var self = this;
        var modal = $('#diagnosticModal');
        
        // Show modal with progress
        modal.modal('show');
        modal.find('.modal-title').text('Running Health Check');
        modal.find('.modal-body').html(this.createProgressHTML());
        modal.find('#modal-create-ticket-btn').hide();
        
        // Start progress simulation
        this.simulateProgress(function() {
            self.executeDiagnostics(serviceId, modal);
        });
    },
    
    simulateProgress: function(callback) {
        var self = this;
        var currentStep = 0;
        var progressBar = $('.zeeway-progress-bar');
        var progressText = $('#progress-message');
        
        var progressInterval = setInterval(function() {
            if (currentStep < self.config.diagnosticSteps.length) {
                var step = self.config.diagnosticSteps[currentStep];
                progressBar.css('width', step.progress + '%');
                progressBar.text(step.progress + '%');
                progressText.text('Checking ' + step.label + '...');
                currentStep++;
            } else {
                clearInterval(progressInterval);
                progressBar.css('width', '100%');
                progressBar.text('100%');
                progressText.text('Completing diagnostics...');
                
                setTimeout(function() {
                    if (typeof callback === 'function') {
                        callback();
                    }
                }, 1000);
            }
        }, 800);
    },
    
    executeDiagnostics: function(serviceId, modal) {
        var self = this;
        
        $.ajax({
            url: this.buildUrl('run_diagnostics'),
            method: 'POST',
            data: { 
                service_id: serviceId,
                modop: 'custom',
                a: 'zeeway',
                action: 'run_diagnostics'
            },
            dataType: 'json',
            suppressErrors: true,
            success: function(response) {
                self.state.isRunningDiagnostics = false;
                
                if (response.success) {
                    self.state.currentDiagnosticRunId = response.run_id;
                    self.displayDiagnosticResults(response.results, response.overall_status, modal);
                    modal.find('#modal-create-ticket-btn').show();
                } else {
                    modal.find('.modal-body').html(self.createErrorHTML(response.error || 'Diagnostics failed'));
                }
            },
            error: function() {
                self.state.isRunningDiagnostics = false;
                modal.find('.modal-body').html(self.createErrorHTML('Unable to run diagnostics. Please try again.'));
            }
        });
    },
    
    displayDiagnosticResults: function(results, overallStatus, modal) {
        var html = this.generateDiagnosticHTML(results, overallStatus);
        modal.find('.modal-body').html(html);
        modal.find('.modal-title').text('Diagnostic Results');
        
        // Auto-expand failed or warning items
        modal.find('.panel-danger .panel-collapse, .panel-warning .panel-collapse').collapse('show');
    },
    
    generateDiagnosticHTML: function(results, overallStatus) {
        var html = '<div class="diagnostic-results-container">';
        
        // Overall status
        var statusClass = overallStatus === 'success' ? 'success' : 
                         (overallStatus === 'warning' ? 'warning' : 'danger');
        var statusIcon = overallStatus === 'success' ? 'check-circle' : 
                        (overallStatus === 'warning' ? 'exclamation-triangle' : 'times-circle');
        
        html += '<div class="alert alert-' + statusClass + ' text-center">';
        html += '<h4><i class="fa fa-' + statusIcon + '"></i> Overall Health: ' + overallStatus.toUpperCase() + '</h4>';
        html += '</div>';
        
        // Action buttons
        html += '<div class="text-center" style="margin-bottom: 20px;">';
        html += '<button type="button" class="btn btn-primary" onclick="ZeeWayClient.createSupportTicket()">';
        html += '<i class="fa fa-ticket"></i> Create Support Ticket</button>';
        html += '</div>';
        
        // Individual results
        html += '<div class="panel-group" id="diagnostic-accordion">';
        
        var checkIndex = 0;
        for (var checkName in results) {
            var result = results[checkName];
            html += this.createDiagnosticPanel(result, checkIndex);
            checkIndex++;
        }
        
        html += '</div></div>';
        
        return html;
    },
    
    createDiagnosticPanel: function(result, index) {
        var panelClass = result.status === 'success' ? 'panel-success' : 
                        (result.status === 'warning' ? 'panel-warning' : 
                        (result.status === 'error' ? 'panel-danger' : 'panel-info'));
        
        var iconClass = result.status === 'success' ? 'fa-check-circle' : 
                       (result.status === 'warning' ? 'fa-exclamation-triangle' : 
                       (result.status === 'error' ? 'fa-times-circle' : 'fa-info-circle'));
        
        var html = '<div class="panel ' + panelClass + '">';
        html += '<div class="panel-heading">';
        html += '<h6 class="panel-title">';
        html += '<a data-toggle="collapse" data-parent="#diagnostic-accordion" href="#collapse' + index + '">';
        html += '<i class="fa ' + iconClass + '"></i> ' + result.name;
        html += '<span class="pull-right"><i class="fa fa-chevron-down"></i></span>';
        html += '</a></h6></div>';
        
        html += '<div id="collapse' + index + '" class="panel-collapse collapse">';
        html += '<div class="panel-body">';
        html += '<p><strong>Status:</strong> ' + result.message + '</p>';
        
        if (result.data && Object.keys(result.data).length > 0) {
            html += '<h6>Technical Details:</h6>';
            html += '<div class="table-responsive">';
            html += '<table class="table table-condensed">';
            
            for (var key in result.data) {
                var value = result.data[key];
                var displayKey = key.replace(/_/g, ' ').replace(/\b\w/g, function(l) {
                    return l.toUpperCase();
                });
                
                html += '<tr><td><strong>' + displayKey + ':</strong></td><td>';
                
                if (typeof value === 'object' && value !== null) {
                    if (Array.isArray(value)) {
                        html += value.join(', ');
                    } else {
                        html += JSON.stringify(value);
                    }
                } else {
                    html += value || 'N/A';
                }
                
                html += '</td></tr>';
            }
            
            html += '</table></div>';
        }
        
        html += '</div></div></div>';
        
        return html;
    },
    
    // Panel Access Functions
    accessPanel: function(serviceId) {
        var self = this;
        
        this.showLoading('Generating panel access...');
        
        $.ajax({
            url: this.buildUrl('generate_panel_sso'),
            method: 'POST',
            data: {
                service_id: serviceId,
                modop: 'custom',
                a: 'zeeway',
                action: 'ajax',
                method: 'generate_panel_sso'
            },
            dataType: 'json',
            success: function(response) {
                self.hideLoading();
                if (response.success) {
                    window.open(response.sso_url, '_blank');
                } else {
                    self.showAlert('Panel access failed: ' + response.error, 'danger');
                }
            },
            error: function() {
                self.hideLoading();
                self.showAlert('Panel access request failed. Please try again.', 'danger');
            }
        });
    },
    
    // Backup Functions
    refreshBackupStatus: function(serviceId, silent) {
        var self = this;
        
        if (!silent) {
            this.showLoading('Checking backup status...');
        }
        
        $.ajax({
            url: this.buildUrl('refresh_backup_status'),
            method: 'GET',
            data: {
                service_id: serviceId,
                modop: 'custom',
                a: 'zeeway',
                action: 'ajax',
                method: 'refresh_backup_status'
            },
            dataType: 'json',
            success: function(response) {
                if (!silent) {
                    self.hideLoading();
                }
                
                if (response.success) {
                    if (!silent) {
                        self.showAlert('Backup status updated successfully!', 'success');
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else {
                        self.updateBackupDisplay(serviceId, response.status);
                    }
                } else {
                    if (!silent) {
                        self.showAlert('Failed to refresh backup status: ' + response.error, 'danger');
                    }
                }
            },
            error: function() {
                if (!silent) {
                    self.hideLoading();
                    self.showAlert('Backup status check failed. Please try again.', 'danger');
                }
            }
        });
    },
    
    updateBackupDisplay: function(serviceId, status) {
        var backupElement = $('.backup-status[data-service-id="' + serviceId + '"]');
        if (backupElement.length) {
            var hasBackup = status.provider !== 'none';
            
            backupElement.removeClass('protected unprotected')
                        .addClass(hasBackup ? 'protected' : 'unprotected');
            
            var html = '<strong>Backup Status:</strong> ';
            if (hasBackup) {
                html += '<span class="label label-success">Protected</span>';
                if (status.provider === 'codeguard') {
                    html += ' <small>(CodeGuard)</small>';
                } else if (status.provider === 'native') {
                    html += ' <small>(Native)</small>';
                }
            } else {
                html += '<span class="label label-danger">Not Protected</span>';
            }
            
            backupElement.html(html);
        }
    },
    
    // Support Functions
    createSupportTicket: function() {
        if (!this.state.currentDiagnosticRunId) {
            this.showAlert('No diagnostic results available', 'warning');
            return;
        }
        
        var subject = prompt('Enter support ticket subject:', 'WordPress Hosting Issue - Diagnostic Report');
        if (!subject) return;
        
        var self = this;
        this.showLoading('Creating support ticket...');
        
        $.ajax({
            url: this.buildUrl('create_support_ticket'),
            method: 'POST',
            data: {
                run_id: this.state.currentDiagnosticRunId,
                subject: subject,
                modop: 'custom',
                a: 'zeeway',
                action: 'ajax',
                method: 'create_support_ticket'
            },
            dataType: 'json',
            success: function(response) {
                self.hideLoading();
                if (response.success) {
                    self.showAlert('Support ticket #' + response.ticket_id + ' created successfully!', 'success');
                    window.open('supporttickets.php?action=view&id=' + response.ticket_id, '_blank');
                } else {
                    self.showAlert('Failed to create ticket: ' + response.error, 'danger');
                }
            },
            error: function() {
                self.hideLoading();
                self.showAlert('Failed to create support ticket. Please try again.', 'danger');
            }
        });
    },
    
    // UI Helper Functions
    createProgressHTML: function() {
        var html = '<div class="text-center">';
        html += '<div class="zeeway-progress">';
        html += '<div class="zeeway-progress-bar progress-bar-striped active" style="width: 0%">0%</div>';
        html += '</div>';
        html += '<p id="progress-message">Initializing diagnostic checks...</p>';
        html += '</div>';
        return html;
    },
    
    createErrorHTML: function(message) {
        var html = '<div class="alert alert-danger text-center">';
        html += '<h5><i class="fa fa-exclamation-triangle"></i> Error</h5>';
        html += '<p>' + message + '</p>';
        html += '<button type="button" class="btn btn-default" data-dismiss="modal">Close</button>';
        html += '</div>';
        return html;
    },
    
    getLoadingHTML: function(message) {
        var html = '<div class="text-center">';
        html += '<i class="fa fa-spinner fa-spin fa-2x" style="color: #007bff; margin-bottom: 15px;"></i>';
        html += '<p>' + (message || 'Loading...') + '</p>';
        html += '</div>';
        return html;
    },
    
    showLoading: function(message) {
        var loading = $('#zeeway-loading');
        if (loading.length === 0) {
            var html = '<div id="zeeway-loading" class="' + this.config.loadingClass + '">' +
                      '<div class="zeeway-loading-content">' +
                      '<i class="fa fa-spinner fa-spin"></i>' +
                      '<p>' + (message || 'Loading...') + '</p>' +
                      '</div></div>';
            $('body').append(html);
        } else {
            loading.find('p').text(message || 'Loading...');
            loading.show();
        }
    },
    
    hideLoading: function() {
        $('#zeeway-loading').fadeOut(this.config.fadeSpeed, function() {
            $(this).remove();
        });
    },
    
    showAlert: function(message, type, duration) {
        type = type || 'info';
        duration = duration || 5000;
        
        var alertClass = 'alert-' + type;
        var alertId = 'zeeway-alert-' + Date.now();
        
        var html = '<div id="' + alertId + '" class="alert ' + alertClass + ' alert-dismissible fadeIn" ' +
                  'style="position: fixed; top: 20px; right: 20px; z-index: 10000; min-width: 300px;">' +
                  '<button type="button" class="close" data-dismiss="alert">&times;</button>' +
                  message + '</div>';
        
        $('body').append(html);
        
        // Auto-remove after duration
        setTimeout(function() {
            $('#' + alertId).fadeOut(ZeeWayClient.config.fadeSpeed, function() {
                $(this).remove();
            });
        }, duration);
    },
    
    cleanupModal: function(modal) {
        // Reset modal state
        modal.find('.modal-body').empty();
        modal.find('.modal-title').text('');
        modal.find('[id^="modal-"]').hide();
        
        // Reset diagnostic state
        if (modal.attr('id') === 'diagnosticModal') {
            this.state.currentDiagnosticRunId = null;
            this.state.isRunningDiagnostics = false;
        }
    },
    
    buildUrl: function(action) {
        return this.config.apiEndpoint + '?action=productdetails';
    },
    
    // Utility Functions
    formatBytes: function(bytes, decimals) {
        if (bytes === 0) return '0 Bytes';
        var k = 1024;
        var dm = decimals || 2;
        var sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
        var i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
    },
    
    timeAgo: function(date) {
        var now = new Date();
        var diff = now - new Date(date);
        var seconds = Math.floor(diff / 1000);
        var minutes = Math.floor(seconds / 60);
        var hours = Math.floor(minutes / 60);
        var days = Math.floor(hours / 24);
        
        if (days > 0) return days + ' day' + (days > 1 ? 's' : '') + ' ago';
        if (hours > 0) return hours + ' hour' + (hours > 1 ? 's' : '') + ' ago';
        if (minutes > 0) return minutes + ' minute' + (minutes > 1 ? 's' : '') + ' ago';
        return 'Just now';
    }
};

// Export functions to global scope for inline event handlers
window.runDiagnostics = function(serviceId) {
    ZeeWayClient.runDiagnostics(serviceId);
};

window.accessPanel = function(serviceId) {
    ZeeWayClient.accessPanel(serviceId);
};

window.refreshBackupStatus = function(serviceId) {
    ZeeWayClient.refreshBackupStatus(serviceId);
};

window.createSupportTicket = function() {
    ZeeWayClient.createSupportTicket();
};

// Initialize when document is ready
$(document).ready(function() {
    ZeeWayClient.init();
});
