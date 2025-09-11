<div class="health-settings">
    <div class="page-header">
        <h2><i class="fa fa-cog"></i> Health Monitoring Settings</h2>
        <p class="lead">Configure thresholds, alert policies, and monitoring options</p>
    </div>
    
    <form method="POST" action="?action=health_settings">
        <input type="hidden" name="csrf_token" value="{$csrf_token}">
        
        <div class="row">
            <div class="col-md-8">
                
                <!-- Performance Thresholds -->
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4 class="panel-title">
                            <i class="fa fa-tachometer"></i> Performance Thresholds
                        </h4>
                    </div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="threshold_ok">OK Threshold (ms)</label>
                                    <input type="number" class="form-control" id="threshold_ok" name="threshold_ok" 
                                           value="{$settings.threshold_ok}" min="1" max="5000" required>
                                    <small class="help-block">Response times below this value are considered healthy</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="threshold_warn">Warning Threshold (ms)</label>
                                    <input type="number" class="form-control" id="threshold_warn" name="threshold_warn" 
                                           value="{$settings.threshold_warn}" min="100" max="10000" required>
                                    <small class="help-block">Response times above this value trigger warnings</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fa fa-info-circle"></i>
                            <strong>Threshold Guidelines:</strong>
                            <ul class="mb-0">
                                <li>OK: Under 800ms for optimal user experience</li>
                                <li>Warning: 800-2000ms indicates potential issues</li>
                                <li>Failure: Over 2000ms or HTTP errors (4xx/5xx)</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <!-- Alert Configuration -->
                <div class="panel panel-warning">
                    <div class="panel-heading">
                        <h4 class="panel-title">
                            <i class="fa fa-bell"></i> Alert Configuration
                        </h4>
                    </div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="alert_failure_threshold">Failure Threshold</label>
                                    <input type="number" class="form-control" id="alert_failure_threshold" 
                                           name="alert_failure_threshold" value="{$settings.alert_failure_threshold}" 
                                           min="1" max="10" required>
                                    <small class="help-block">Number of consecutive failures before alerting</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="alert_time_window">Time Window (minutes)</label>
                                    <input type="number" class="form-control" id="alert_time_window" 
                                           name="alert_time_window" value="{$settings.alert_time_window}" 
                                           min="5" max="1440" required>
                                    <small class="help-block">Time window for counting consecutive failures</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="email_recipients">Alert Email Recipients</label>
                            <textarea class="form-control" id="email_recipients" name="email_recipients" 
                                      rows="3" placeholder="admin@example.com, ops@example.com">{$settings.email_recipients}</textarea>
                            <small class="help-block">Comma-separated list of email addresses for health alerts</small>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="fa fa-exclamation-triangle"></i>
                            <strong>Alert Policy:</strong> When {$settings.alert_failure_threshold} consecutive failures 
                            occur within {$settings.alert_time_window} minutes, the system will create a support ticket 
                            and send email notifications to the specified recipients.
                        </div>
                    </div>
                </div>
                
                <!-- Check Types Configuration -->
                <div class="panel panel-info">
                    <div class="panel-heading">
                        <h4 class="panel-title">
                            <i class="fa fa-check-square"></i> Monitoring Configuration
                        </h4>
                    </div>
                    <div class="panel-body">
                        <div class="checkbox">
                            <label>
                                <input type="checkbox" name="wordpress_enabled" value="1" 
                                       {if $settings.wordpress_enabled}checked{/if}>
                                <strong>Enable WordPress Health Checks</strong>
                            </label>
                            <p class="help-block">Monitor WordPress sites for availability and basic health indicators</p>
                        </div>
                        
                        <div class="checkbox">
                            <label>
                                <input type="checkbox" name="webhook_enabled" value="1" 
                                       {if $settings.webhook_enabled}checked{/if}>
                                <strong>Enable Webhook Notifications</strong>
                            </label>
                            <p class="help-block">Send health alerts to external webhook endpoints</p>
                        </div>
                        
                        <div class="form-group webhook-config" style="{if !$settings.webhook_enabled}display: none;{/if}">
                            <label for="webhook_url">Webhook URL</label>
                            <input type="url" class="form-control" id="webhook_url" name="webhook_url" 
                                   value="{$settings.webhook_url}" placeholder="https://hooks.slack.com/...">
                            <small class="help-block">URL to receive POST notifications for health alerts</small>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fa fa-clock-o"></i>
                            <strong>Schedule:</strong> Health checks run automatically every hour via cron job. 
                            Manual checks can be triggered from the dashboard at any time.
                        </div>
                    </div>
                </div>
                
            </div>
            
            <div class="col-md-4">
                
                <!-- Save Actions -->
                <div class="panel panel-primary">
                    <div class="panel-heading">
                        <h4 class="panel-title">
                            <i class="fa fa-save"></i> Save Settings
                        </h4>
                    </div>
                    <div class="panel-body">
                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fa fa-save"></i> Save Configuration
                        </button>
                        <a href="?action=health_dashboard" class="btn btn-default btn-block">
                            <i class="fa fa-arrow-left"></i> Back to Dashboard
                        </a>
                        
                        <hr>
                        
                        <button type="button" class="btn btn-success btn-block" onclick="testConfiguration()">
                            <i class="fa fa-play"></i> Test Configuration
                        </button>
                        <small class="help-block">Run a test health check with current settings</small>
                    </div>
                </div>
                
                <!-- Current Status -->
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4 class="panel-title">
                            <i class="fa fa-info-circle"></i> Current Status
                        </h4>
                    </div>
                    <div class="panel-body">
                        <div class="status-item">
                            <i class="fa fa-cloud text-primary"></i>
                            <span>LogicBoxes API</span>
                            <span class="pull-right">
                                <span class="label label-success">Active</span>
                            </span>
                        </div>
                        <div class="status-item">
                            <i class="fa fa-key text-info"></i>
                            <span>Panel SSO</span>
                            <span class="pull-right">
                                <span class="label label-success">Active</span>
                            </span>
                        </div>
                        <div class="status-item">
                            <i class="fa fa-wordpress text-muted"></i>
                            <span>WordPress Health</span>
                            <span class="pull-right">
                                <span class="label label-{if $settings.wordpress_enabled}success{else}default{/if}">
                                    {if $settings.wordpress_enabled}Enabled{else}Disabled{/if}
                                </span>
                            </span>
                        </div>
                        
                        <hr>
                        
                        <div class="cron-status">
                            <h6>Cron Job Status</h6>
                            <div class="status-item">
                                <i class="fa fa-clock-o text-success"></i>
                                <span>zeeway_health_check</span>
                                <span class="pull-right">
                                    <span class="label label-success">Running</span>
                                </span>
                            </div>
                            <small class="text-muted">Next run: Every hour at :00</small>
                        </div>
                    </div>
                </div>
                
                <!-- Documentation -->
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4 class="panel-title">
                            <i class="fa fa-book"></i> Documentation
                        </h4>
                    </div>
                    <div class="panel-body">
                        <div class="doc-links">
                            <a href="#" class="doc-link">
                                <i class="fa fa-file-text"></i> Health Monitoring Guide
                            </a>
                            <a href="#" class="doc-link">
                                <i class="fa fa-cog"></i> Threshold Configuration
                            </a>
                            <a href="#" class="doc-link">
                                <i class="fa fa-bell"></i> Alert Setup Guide
                            </a>
                            <a href="#" class="doc-link">
                                <i class="fa fa-question-circle"></i> Troubleshooting
                            </a>
                        </div>
                    </div>
                </div>
                
            </div>
        </div>
    </form>
</div>

<script>
$(document).ready(function() {
    // Toggle webhook configuration visibility
    $('input[name="webhook_enabled"]').change(function() {
        if ($(this).is(':checked')) {
            $('.webhook-config').slideDown();
        } else {
            $('.webhook-config').slideUp();
        }
    });
    
    // Validate thresholds
    $('#threshold_ok, #threshold_warn').on('input', function() {
        validateThresholds();
    });
    
    // Update alert policy text when values change
    $('#alert_failure_threshold, #alert_time_window').on('input', function() {
        updateAlertPolicyText();
    });
});

function validateThresholds() {
    var okThreshold = parseInt($('#threshold_ok').val());
    var warnThreshold = parseInt($('#threshold_warn').val());
    
    if (okThreshold >= warnThreshold) {
        $('#threshold_warn').get(0).setCustomValidity('Warning threshold must be higher than OK threshold');
    } else {
        $('#threshold_warn').get(0).setCustomValidity('');
    }
}

function updateAlertPolicyText() {
    var failures = $('#alert_failure_threshold').val();
    var timeWindow = $('#alert_time_window').val();
    
    $('.alert-warning strong').next().text(
        'When ' + failures + ' consecutive failures occur within ' + 
        timeWindow + ' minutes, the system will create a support ticket and send email notifications to the specified recipients.'
    );
}

function testConfiguration() {
    var btn = $('button:contains("Test Configuration")');
    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Testing...');
    
    // Get current form values
    var formData = $('form').serialize();
    
    $.ajax({
        url: '?action=health_run_checks',
        method: 'POST',
        data: formData + '&ajax=1&test_mode=1',
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showAlert('success', 'Configuration test completed successfully!');
            } else {
                showAlert('error', 'Configuration test failed: ' + response.message);
            }
        },
        error: function() {
            showAlert('error', 'Failed to test configuration');
        },
        complete: function() {
            btn.prop('disabled', false).html('<i class="fa fa-play"></i> Test Configuration');
        }
    });
}

function showAlert(type, message) {
    var alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
    var alertHtml = '<div class="alert ' + alertClass + ' alert-dismissible" style="margin-top: 10px;">' +
                   '<button type="button" class="close" data-dismiss="alert">&times;</button>' +
                   message + '</div>';
    
    $('.page-header').after(alertHtml);
    
    setTimeout(function() {
        $('.alert').fadeOut();
    }, 5000);
}
</script>

<style>
.health-settings .page-header {
    padding-bottom: 20px;
    margin-bottom: 30px;
    border-bottom: 1px solid #eee;
}

.status-item {
    display: flex;
    align-items: center;
    padding: 8px 0;
    border-bottom: 1px solid #f5f5f5;
}

.status-item:last-child {
    border-bottom: none;
}

.status-item i {
    margin-right: 10px;
    width: 20px;
}

.status-item span:first-of-type {
    flex-grow: 1;
}

.cron-status {
    margin-top: 15px;
}

.cron-status h6 {
    margin-bottom: 10px;
    color: #666;
    font-weight: bold;
}

.doc-links {
    display: flex;
    flex-direction: column;
}

.doc-link {
    padding: 8px 0;
    text-decoration: none;
    color: #337ab7;
    border-bottom: 1px solid #f5f5f5;
}

.doc-link:last-child {
    border-bottom: none;
}

.doc-link:hover {
    text-decoration: none;
    color: #23527c;
    background-color: #f5f5f5;
    margin: 0 -15px;
    padding-left: 15px;
    padding-right: 15px;
}

.doc-link i {
    margin-right: 8px;
    width: 16px;
}

.webhook-config {
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1px solid #eee;
}

.form-group .help-block {
    margin-top: 5px;
    margin-bottom: 0;
}

.checkbox label {
    font-weight: normal;
}

.checkbox .help-block {
    margin-left: 20px;
    margin-top: 5px;
}

@media (max-width: 768px) {
    .health-settings .col-md-4 {
        margin-top: 30px;
    }
    
    .status-item {
        flex-wrap: wrap;
    }
    
    .status-item .pull-right {
        margin-top: 5px;
    }
}
</style>
