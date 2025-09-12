/**
 * ZeeWay Admin Licensing Dashboard JavaScript
 * Handles AJAX interactions, real-time updates, and UI feedback
 */

(function($) {
    'use strict';

    // Global validation state
    var validationInProgress = false;

    /**
     * Initialize the licensing dashboard
     */
    function initLicensingDashboard() {
        // Bind event handlers
        bindEventHandlers();
        
        // Auto-refresh if needed
        scheduleAutoRefresh();
        
        // Initialize tooltips
        $('[data-toggle="tooltip"]').tooltip();
    }

    /**
     * Bind all event handlers
     */
    function bindEventHandlers() {
        // Validate all licenses button
        $('#validateAllBtn').on('click', function() {
            validateAllLicenses();
        });

        // Configuration button
        $('#configurationBtn').on('click', function() {
            showConfiguration();
        });

        // Refresh page button
        $('#refreshBtn').on('click', function() {
            location.reload();
        });

        // Modal close handlers
        $('.modal').on('hidden.bs.modal', function() {
            $(this).find('.modal-body').html('');
        });
    }

    /**
     * Validate a specific service license
     */
    window.validateService = function(serviceType, button) {
        if (validationInProgress) {
            showAlert('warning', 'Validation already in progress. Please wait...');
            return;
        }

        var $button = $(button);
        var originalText = $button.html();
        
        // Update button state
        $button.addClass('btn-loading').prop('disabled', true);
        $button.html('<i class="fa fa-spinner fa-spin"></i> Validating...');
        
        validationInProgress = true;

        $.ajax({
            url: window.location.href,
            type: 'POST',
            data: {
                action: 'validate_service',
                service_type: serviceType
            },
            dataType: 'json',
            timeout: 30000,
            success: function(response) {
                if (response.success) {
                    showAlert('success', 'License validation completed for ' + serviceType.toUpperCase());
                    
                    // Refresh the page to show updated status
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                } else {
                    showAlert('danger', 'Validation failed: ' + (response.message || 'Unknown error'));
                }
            },
            error: function(xhr, status, error) {
                var errorMsg = 'Validation failed';
                if (status === 'timeout') {
                    errorMsg = 'Validation timed out. This may indicate a network issue.';
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                } else {
                    errorMsg += ': ' + error;
                }
                showAlert('danger', errorMsg);
            },
            complete: function() {
                // Restore button state
                $button.removeClass('btn-loading').prop('disabled', false);
                $button.html(originalText);
                validationInProgress = false;
            }
        });
    };

    /**
     * Validate all licenses
     */
    function validateAllLicenses() {
        if (validationInProgress) {
            showAlert('warning', 'Validation already in progress. Please wait...');
            return;
        }

        var $button = $('#validateAllBtn');
        var originalText = $button.html();
        
        // Show progress indicator
        $button.addClass('btn-loading').prop('disabled', true);
        $button.html('<i class="fa fa-spinner fa-spin"></i> Validating All...');
        $('.validation-in-progress').show();
        
        validationInProgress = true;

        $.ajax({
            url: window.location.href,
            type: 'POST',
            data: {
                action: 'validate_all'
            },
            dataType: 'json',
            timeout: 60000, // Longer timeout for validating all
            success: function(response) {
                if (response.success) {
                    var message = 'All licenses validated successfully';
                    if (response.data && response.data.results) {
                        var results = response.data.results;
                        message += ': ' + results.successful + ' successful, ' + results.failed + ' failed';
                    }
                    showAlert('success', message);
                    
                    // Refresh the page to show updated status
                    setTimeout(function() {
                        location.reload();
                    }, 2000);
                } else {
                    showAlert('danger', 'Bulk validation failed: ' + (response.message || 'Unknown error'));
                }
            },
            error: function(xhr, status, error) {
                var errorMsg = 'Bulk validation failed';
                if (status === 'timeout') {
                    errorMsg = 'Validation timed out. Some licenses may still be processing.';
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                } else {
                    errorMsg += ': ' + error;
                }
                showAlert('danger', errorMsg);
            },
            complete: function() {
                // Restore button state
                $button.removeClass('btn-loading').prop('disabled', false);
                $button.html(originalText);
                $('.validation-in-progress').hide();
                validationInProgress = false;
            }
        });
    }

    /**
     * Show server configuration modal
     */
    function showConfiguration() {
        var $modal = $('#configurationModal');
        var $modalBody = $modal.find('.modal-body');
        
        // Show loading state
        $modalBody.html('<div class="text-center"><i class="fa fa-spinner fa-spin fa-2x"></i><br><br>Loading configuration...</div>');
        $modal.modal('show');

        $.ajax({
            url: window.location.href,
            type: 'POST',
            data: {
                action: 'get_configuration'
            },
            dataType: 'json',
            timeout: 15000,
            success: function(response) {
                if (response.success && response.data) {
                    var config = response.data;
                    var html = '<div class="row">';
                    
                    // Server Information
                    html += '<div class="col-md-6">';
                    html += '<h5><i class="fa fa-server"></i> Server Information</h5>';
                    html += '<table class="table table-condensed">';
                    html += '<tr><td><strong>Hostname:</strong></td><td><code>' + config.hostname + '</code></td></tr>';
                    html += '<tr><td><strong>Server IP:</strong></td><td><code>' + config.server_ip + '</code></td></tr>';
                    html += '<tr><td><strong>Egress IP:</strong></td><td><code>' + config.egress_ip + '</code></td></tr>';
                    html += '<tr><td><strong>Environment:</strong></td><td><code>' + config.environment + '</code></td></tr>';
                    html += '</table>';
                    html += '</div>';
                    
                    // Licensing Configuration
                    html += '<div class="col-md-6">';
                    html += '<h5><i class="fa fa-cog"></i> Licensing Configuration</h5>';
                    html += '<table class="table table-condensed">';
                    html += '<tr><td><strong>Endpoint:</strong></td><td><code>' + config.license_endpoint + '</code></td></tr>';
                    html += '<tr><td><strong>Grace Period:</strong></td><td><code>' + config.grace_period_hours + ' hours</code></td></tr>';
                    html += '<tr><td><strong>License Bypass:</strong></td><td><code>' + (config.bypass_active ? 'Active' : 'Inactive') + '</code></td></tr>';
                    if (config.bypass_active && config.bypass_expires) {
                        html += '<tr><td><strong>Bypass Expires:</strong></td><td><code>' + config.bypass_expires + '</code></td></tr>';
                    }
                    html += '</table>';
                    html += '</div>';
                    
                    html += '</div>';
                    
                    // Additional Details
                    if (config.additional_info) {
                        html += '<hr><h5><i class="fa fa-info-circle"></i> Additional Information</h5>';
                        html += '<pre>' + JSON.stringify(config.additional_info, null, 2) + '</pre>';
                    }
                    
                    $modalBody.html(html);
                } else {
                    $modalBody.html('<div class="alert alert-danger">Failed to load configuration: ' + (response.message || 'Unknown error') + '</div>');
                }
            },
            error: function(xhr, status, error) {
                var errorMsg = 'Failed to load configuration';
                if (status === 'timeout') {
                    errorMsg = 'Request timed out while loading configuration.';
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                } else {
                    errorMsg += ': ' + error;
                }
                $modalBody.html('<div class="alert alert-danger">' + errorMsg + '</div>');
            }
        });
    }

    /**
     * Show validation details for a service
     */
    window.showValidationDetails = function(serviceType, responseData) {
        var $modal = $('#validationDetailsModal');
        var $modalTitle = $modal.find('.modal-title');
        var $modalBody = $modal.find('.modal-body');
        
        $modalTitle.html('<i class="fa fa-info-circle"></i> Validation Details: ' + serviceType.toUpperCase());
        
        var html = '<h5>Last Validation Response</h5>';
        html += '<pre>' + JSON.stringify(responseData, null, 2) + '</pre>';
        
        $modalBody.html(html);
        $modal.modal('show');
    };

    /**
     * Show alert message
     */
    function showAlert(type, message) {
        var alertClass = 'alert-' + type;
        var iconClass = {
            'success': 'fa-check-circle',
            'warning': 'fa-exclamation-triangle',
            'danger': 'fa-exclamation-circle',
            'info': 'fa-info-circle'
        }[type] || 'fa-info-circle';

        var alertHtml = '<div class="alert ' + alertClass + ' alert-dismissible" role="alert">';
        alertHtml += '<button type="button" class="close" data-dismiss="alert" aria-label="Close">';
        alertHtml += '<span aria-hidden="true">&times;</span>';
        alertHtml += '</button>';
        alertHtml += '<i class="fa ' + iconClass + '"></i> ';
        alertHtml += '<strong>' + type.charAt(0).toUpperCase() + type.slice(1) + ':</strong> ';
        alertHtml += message;
        alertHtml += '</div>';

        // Remove any existing alerts
        $('.alert-dismissible').remove();
        
        // Add new alert at the top of the content
        $('.content-wrapper').prepend(alertHtml);
        
        // Auto-dismiss success alerts after 5 seconds
        if (type === 'success') {
            setTimeout(function() {
                $('.alert-success').fadeOut(500, function() {
                    $(this).remove();
                });
            }, 5000);
        }

        // Scroll to top to show alert
        $('html, body').animate({ scrollTop: 0 }, 300);
    }

    /**
     * Schedule auto-refresh if enabled
     */
    function scheduleAutoRefresh() {
        // Auto-refresh every 5 minutes if not in development mode
        var isDevelopment = $('body').hasClass('development-mode');
        if (!isDevelopment && window.autoRefreshEnabled !== false) {
            setTimeout(function() {
                if (!validationInProgress) {
                    location.reload();
                }
            }, 5 * 60 * 1000); // 5 minutes
        }
    }

    /**
     * Format timestamps for display
     */
    function formatTimestamp(timestamp) {
        if (!timestamp) return 'Never';
        
        var date = new Date(timestamp);
        var now = new Date();
        var diff = now - date;
        
        // Show relative time for recent timestamps
        if (diff < 60000) { // Less than 1 minute
            return 'Just now';
        } else if (diff < 3600000) { // Less than 1 hour
            var minutes = Math.floor(diff / 60000);
            return minutes + ' minute' + (minutes !== 1 ? 's' : '') + ' ago';
        } else if (diff < 86400000) { // Less than 1 day
            var hours = Math.floor(diff / 3600000);
            return hours + ' hour' + (hours !== 1 ? 's' : '') + ' ago';
        } else {
            // Show full date for older timestamps
            return date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
        }
    }

    /**
     * Update status badges and indicators
     */
    function updateStatusIndicators() {
        $('.status-timestamp').each(function() {
            var timestamp = $(this).data('timestamp');
            if (timestamp) {
                $(this).text(formatTimestamp(timestamp));
            }
        });
    }

    // Initialize when document is ready
    $(document).ready(function() {
        initLicensingDashboard();
        updateStatusIndicators();
        
        // Update timestamps every minute
        setInterval(updateStatusIndicators, 60000);
    });

})(jQuery);
