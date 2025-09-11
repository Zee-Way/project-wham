<div class="health-error">
    <div class="page-header">
        <h2><i class="fa fa-exclamation-triangle text-danger"></i> Health Monitoring Error</h2>
        <p class="lead">Something went wrong with the health monitoring system</p>
    </div>
    
    <div class="row">
        <div class="col-md-8">
            
            <!-- Error Details -->
            <div class="panel panel-danger">
                <div class="panel-heading">
                    <h4 class="panel-title">
                        <i class="fa fa-bug"></i> Error Details
                    </h4>
                </div>
                <div class="panel-body">
                    <div class="error-summary">
                        <h4>{$error.title|default:"Unknown Error"}</h4>
                        <p class="lead">{$error.message|default:"An unexpected error occurred while processing your request."}</p>
                        
                        {if $error.code}
                            <div class="error-code">
                                <strong>Error Code:</strong> <code>{$error.code}</code>
                            </div>
                        {/if}
                        
                        {if $error.timestamp}
                            <div class="error-timestamp">
                                <strong>Time:</strong> {$error.timestamp|date_format:"%M %j, %Y %H:%i:%s"}
                            </div>
                        {/if}
                    </div>
                    
                    {if $error.details}
                        <div class="error-details">
                            <h5>Technical Details</h5>
                            <div class="well">
                                <pre class="error-trace">{$error.details}</pre>
                            </div>
                        </div>
                    {/if}
                    
                    {if $error.suggestions}
                        <div class="error-suggestions">
                            <h5>Suggested Actions</h5>
                            <ul class="list-unstyled">
                                {foreach from=$error.suggestions item=suggestion}
                                    <li><i class="fa fa-arrow-right text-info"></i> {$suggestion}</li>
                                {/foreach}
                            </ul>
                        </div>
                    {/if}
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4 class="panel-title">
                        <i class="fa fa-wrench"></i> Quick Actions
                    </h4>
                </div>
                <div class="panel-body">
                    <div class="btn-group">
                        <a href="?action=health_dashboard" class="btn btn-primary">
                            <i class="fa fa-dashboard"></i> Back to Dashboard
                        </a>
                        <button type="button" class="btn btn-info" onclick="window.location.reload()">
                            <i class="fa fa-refresh"></i> Retry
                        </button>
                        <button type="button" class="btn btn-warning" onclick="runDiagnostics()">
                            <i class="fa fa-stethoscope"></i> Run Diagnostics
                        </button>
                        <button type="button" class="btn btn-danger" onclick="reportError()">
                            <i class="fa fa-flag"></i> Report Issue
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- System Diagnostics -->
            <div class="panel panel-info" id="diagnostics-panel" style="display: none;">
                <div class="panel-heading">
                    <h4 class="panel-title">
                        <i class="fa fa-stethoscope"></i> System Diagnostics
                        <button type="button" class="close" onclick="hideDiagnostics()">&times;</button>
                    </h4>
                </div>
                <div class="panel-body">
                    <div class="diagnostics-loading text-center" style="padding: 20px;">
                        <i class="fa fa-spinner fa-spin fa-2x"></i>
                        <p>Running system diagnostics...</p>
                    </div>
                    <div class="diagnostics-results" style="display: none;">
                        <!-- Results will be populated via AJAX -->
                    </div>
                </div>
            </div>
            
        </div>
        
        <div class="col-md-4">
            
            <!-- Error Information -->
            <div class="panel panel-warning">
                <div class="panel-heading">
                    <h4 class="panel-title">
                        <i class="fa fa-info-circle"></i> What Happened?
                    </h4>
                </div>
                <div class="panel-body">
                    <div class="error-explanation">
                        {if $error.type == 'database'}
                            <p>There was a problem connecting to or querying the database. This might be temporary.</p>
                            <div class="troubleshooting">
                                <h6>Possible Causes:</h6>
                                <ul class="small">
                                    <li>Database server is temporarily unavailable</li>
                                    <li>Database connection limits reached</li>
                                    <li>Network connectivity issues</li>
                                    <li>Database table corruption</li>
                                </ul>
                            </div>
                        {elseif $error.type == 'api'}
                            <p>There was a problem communicating with external services or APIs.</p>
                            <div class="troubleshooting">
                                <h6>Possible Causes:</h6>
                                <ul class="small">
                                    <li>External API is down or slow</li>
                                    <li>Network connectivity issues</li>
                                    <li>API credentials expired or invalid</li>
                                    <li>Rate limiting or quotas exceeded</li>
                                </ul>
                            </div>
                        {elseif $error.type == 'permission'}
                            <p>You don't have sufficient permissions to perform this action.</p>
                            <div class="troubleshooting">
                                <h6>What to do:</h6>
                                <ul class="small">
                                    <li>Contact your administrator</li>
                                    <li>Check your user role permissions</li>
                                    <li>Verify you're logged in correctly</li>
                                </ul>
                            </div>
                        {elseif $error.type == 'configuration'}
                            <p>There's a configuration issue preventing this feature from working properly.</p>
                            <div class="troubleshooting">
                                <h6>Possible Issues:</h6>
                                <ul class="small">
                                    <li>Missing configuration settings</li>
                                    <li>Invalid API credentials</li>
                                    <li>Required services not configured</li>
                                    <li>File permissions issues</li>
                                </ul>
                            </div>
                        {else}
                            <p>An unexpected error occurred. This might be a temporary issue.</p>
                            <div class="troubleshooting">
                                <h6>Try these steps:</h6>
                                <ul class="small">
                                    <li>Refresh the page and try again</li>
                                    <li>Clear your browser cache</li>
                                    <li>Check if the issue persists</li>
                                    <li>Contact support if it continues</li>
                                </ul>
                            </div>
                        {/if}
                    </div>
                </div>
            </div>
            
            <!-- System Status -->
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4 class="panel-title">
                        <i class="fa fa-heartbeat"></i> System Status
                    </h4>
                </div>
                <div class="panel-body">
                    <div class="system-status">
                        <div class="status-item">
                            <span class="status-label">Health Monitoring:</span>
                            <span class="status-indicator">
                                <span class="label label-{if $system_status.health_service}success{else}danger{/if}">
                                    {if $system_status.health_service}Online{else}Offline{/if}
                                </span>
                            </span>
                        </div>
                        <div class="status-item">
                            <span class="status-label">Database:</span>
                            <span class="status-indicator">
                                <span class="label label-{if $system_status.database}success{else}danger{/if}">
                                    {if $system_status.database}Connected{else}Disconnected{/if}
                                </span>
                            </span>
                        </div>
                        <div class="status-item">
                            <span class="status-label">LogicBoxes API:</span>
                            <span class="status-indicator">
                                <span class="label label-{if $system_status.lb_api}success{else}warning{/if}">
                                    {if $system_status.lb_api}Available{else}Unavailable{/if}
                                </span>
                            </span>
                        </div>
                        <div class="status-item">
                            <span class="status-label">Cron Jobs:</span>
                            <span class="status-indicator">
                                <span class="label label-{if $system_status.cron_jobs}success{else}warning{/if}">
                                    {if $system_status.cron_jobs}Running{else}Not Running{/if}
                                </span>
                            </span>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="text-center">
                        <small class="text-muted">
                            Last checked: {date('M j, Y H:i')}
                        </small>
                        <br>
                        <button type="button" class="btn btn-xs btn-default" onclick="refreshSystemStatus()">
                            <i class="fa fa-refresh"></i> Refresh
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Contact Support -->
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4 class="panel-title">
                        <i class="fa fa-life-ring"></i> Need Help?
                    </h4>
                </div>
                <div class="panel-body">
                    <p class="small">If this error persists, please contact our support team with the following information:</p>
                    
                    <div class="support-info">
                        <div class="info-item">
                            <strong>Error ID:</strong> 
                            <code>{$error.id|default:uniqid()}</code>
                        </div>
                        <div class="info-item">
                            <strong>Timestamp:</strong> 
                            <code>{date('Y-m-d H:i:s')}</code>
                        </div>
                        <div class="info-item">
                            <strong>User Agent:</strong> 
                            <code class="small">{$smarty.server.HTTP_USER_AGENT|truncate:50}</code>
                        </div>
                    </div>
                    
                    <div class="support-actions">
                        <button type="button" class="btn btn-primary btn-block" onclick="copyErrorInfo()">
                            <i class="fa fa-copy"></i> Copy Error Info
                        </button>
                        <a href="mailto:support@example.com?subject=Health Monitoring Error&body=Error ID: {$error.id|default:uniqid()}" 
                           class="btn btn-default btn-block">
                            <i class="fa fa-envelope"></i> Email Support
                        </a>
                    </div>
                </div>
            </div>
            
        </div>
    </div>
</div>

<script>
function runDiagnostics() {
    var panel = $('#diagnostics-panel');
    var loading = panel.find('.diagnostics-loading');
    var results = panel.find('.diagnostics-results');
    
    panel.show();
    loading.show();
    results.hide();
    
    $.post('?action=health_diagnostics', {
        'csrf_token': '{$csrf_token}'
    }, function(response) {
        loading.hide();
        
        if (response.success) {
            var html = '<div class="diagnostic-results">';
            
            $.each(response.diagnostics, function(key, diagnostic) {
                var statusClass = diagnostic.status === 'pass' ? 'success' : 
                                 diagnostic.status === 'warning' ? 'warning' : 'danger';
                var statusIcon = diagnostic.status === 'pass' ? 'check' : 
                                diagnostic.status === 'warning' ? 'exclamation-triangle' : 'times';
                
                html += '<div class="diagnostic-item">';
                html += '<div class="diagnostic-header">';
                html += '<i class="fa fa-' + statusIcon + ' text-' + statusClass + '"></i> ';
                html += '<strong>' + diagnostic.name + '</strong>';
                html += '<span class="pull-right label label-' + statusClass + '">' + 
                        diagnostic.status.toUpperCase() + '</span>';
                html += '</div>';
                html += '<div class="diagnostic-details">';
                html += '<p>' + diagnostic.message + '</p>';
                if (diagnostic.details) {
                    html += '<pre class="diagnostic-trace">' + diagnostic.details + '</pre>';
                }
                html += '</div>';
                html += '</div>';
            });
            
            html += '</div>';
            results.html(html).show();
        } else {
            results.html('<div class="alert alert-danger">Failed to run diagnostics: ' + response.error + '</div>').show();
        }
    }).fail(function() {
        loading.hide();
        results.html('<div class="alert alert-danger">Failed to communicate with diagnostics service.</div>').show();
    });
}

function hideDiagnostics() {
    $('#diagnostics-panel').hide();
}

function reportError() {
    var errorInfo = {
        'error_id': '{$error.id|default:uniqid()}',
        'error_code': '{$error.code}',
        'error_message': '{$error.message|escape:"javascript"}',
        'timestamp': '{date("Y-m-d H:i:s")}',
        'user_agent': navigator.userAgent,
        'url': window.location.href
    };
    
    if (confirm('Report this error to the development team? This will help us identify and fix the issue.')) {
        $.post('?action=health_report_error', {
            'error_info': JSON.stringify(errorInfo),
            'csrf_token': '{$csrf_token}'
        }, function(response) {
            if (response.success) {
                alert('Error report submitted successfully. Reference ID: ' + response.reference_id);
            } else {
                alert('Failed to submit error report. Please contact support directly.');
            }
        });
    }
}

function refreshSystemStatus() {
    $.get('?action=health_system_status', function(response) {
        if (response.success) {
            // Update status indicators
            $.each(response.status, function(service, status) {
                var indicator = $('.status-item:contains("' + service + '") .status-indicator .label');
                var newClass = status ? 'label-success' : 'label-danger';
                var newText = status ? (service === 'Database' ? 'Connected' : 
                                       service === 'LogicBoxes API' ? 'Available' : 
                                       service === 'Cron Jobs' ? 'Running' : 'Online') : 
                                      (service === 'Database' ? 'Disconnected' : 
                                       service === 'LogicBoxes API' ? 'Unavailable' : 
                                       service === 'Cron Jobs' ? 'Not Running' : 'Offline');
                
                indicator.removeClass('label-success label-danger label-warning')
                        .addClass(newClass)
                        .text(newText);
            });
        }
    });
}

function copyErrorInfo() {
    var errorInfo = 'Error ID: {$error.id|default:uniqid()}\n' +
                   'Timestamp: {date("Y-m-d H:i:s")}\n' +
                   'Error Code: {$error.code}\n' +
                   'Message: {$error.message|escape:"javascript"}\n' +
                   'URL: ' + window.location.href + '\n' +
                   'User Agent: ' + navigator.userAgent;
    
    if (navigator.clipboard) {
        navigator.clipboard.writeText(errorInfo).then(function() {
            alert('Error information copied to clipboard');
        });
    } else {
        // Fallback for older browsers
        var textArea = document.createElement('textarea');
        textArea.value = errorInfo;
        document.body.appendChild(textArea);
        textArea.select();
        document.execCommand('copy');
        document.body.removeChild(textArea);
        alert('Error information copied to clipboard');
    }
}
</script>

<style>
.health-error .page-header {
    padding-bottom: 20px;
    margin-bottom: 30px;
    border-bottom: 1px solid #eee;
}

.error-summary h4 {
    margin-top: 0;
    color: #d9534f;
}

.error-code, .error-timestamp {
    margin: 10px 0;
}

.error-details {
    margin-top: 20px;
}

.error-trace {
    max-height: 200px;
    overflow-y: auto;
    font-size: 12px;
    background: #f8f8f8;
    border: 1px solid #ddd;
    padding: 10px;
}

.error-suggestions {
    margin-top: 20px;
}

.error-suggestions li {
    margin-bottom: 5px;
}

.error-suggestions i {
    margin-right: 8px;
}

.troubleshooting {
    margin-top: 15px;
    padding: 10px;
    background: #f9f9f9;
    border-radius: 4px;
}

.troubleshooting h6 {
    margin-top: 0;
    margin-bottom: 8px;
    font-weight: 600;
}

.troubleshooting ul {
    margin-bottom: 0;
}

.system-status .status-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 0;
    border-bottom: 1px solid #f0f0f0;
}

.system-status .status-item:last-child {
    border-bottom: none;
}

.status-label {
    font-weight: 500;
}

.support-info .info-item {
    margin-bottom: 8px;
    word-break: break-all;
}

.support-actions {
    margin-top: 15px;
}

.support-actions .btn {
    margin-bottom: 5px;
}

.diagnostic-item {
    margin-bottom: 15px;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
}

.diagnostic-header {
    display: flex;
    align-items: center;
    margin-bottom: 8px;
}

.diagnostic-header i {
    margin-right: 8px;
}

.diagnostic-details {
    margin-left: 24px;
}

.diagnostic-trace {
    margin-top: 8px;
    max-height: 150px;
    overflow-y: auto;
    font-size: 11px;
    background: #f5f5f5;
    border: 1px solid #ccc;
    padding: 8px;
}

@media (max-width: 768px) {
    .health-error .col-md-4 {
        margin-top: 30px;
    }
    
    .btn-group .btn {
        margin-bottom: 5px;
    }
    
    .system-status .status-item {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .status-indicator {
        margin-top: 5px;
    }
}
</style>
