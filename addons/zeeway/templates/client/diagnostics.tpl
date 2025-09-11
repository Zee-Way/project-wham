<link rel="stylesheet" href="{$cssPath}">
<script src="{$jsPath}"></script>

<div class="zeeway-client">
    <div class="row">
        <div class="col-md-12">
            <h3>Service Diagnostics</h3>
            
            <div class="alert alert-info">
                <i class="fa fa-info-circle"></i> 
                Run diagnostic checks to identify potential issues with your WordPress hosting service.
                Reports can be automatically shared with support for faster troubleshooting.
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-8">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>
                        {$service->domain} 
                        <small>({$service->product_name})</small>
                    </h4>
                </div>
                <div class="panel-body">
                    <dl class="dl-horizontal">
                        <dt>Service ID:</dt>
                        <dd>{$service->id}</dd>
                        <dt>Status:</dt>
                        <dd>
                            {if $service->domainstatus == 'Active'}
                                <span class="label label-success">Active</span>
                            {elseif $service->domainstatus == 'Suspended'}
                                <span class="label label-warning">Suspended</span>
                            {else}
                                <span class="label label-default">{$service->domainstatus}</span>
                            {/if}
                        </dd>
                        <dt>Next Due:</dt>
                        <dd>{$service->nextduedate}</dd>
                    </dl>
                    
                    {if $canRunDiagnostics}
                        <div class="text-center" style="margin: 20px 0;">
                            <button type="button" class="btn btn-primary btn-lg" onclick="runDiagnostics()">
                                <i class="fa fa-stethoscope"></i> Run Health Check
                            </button>
                        </div>
                        
                        <div id="diagnostic-progress" style="display: none;">
                            <div class="progress">
                                <div class="progress-bar progress-bar-striped active" role="progressbar" style="width: 0%">
                                    <span class="sr-only">0% Complete</span>
                                </div>
                            </div>
                            <p class="text-center" id="progress-message">Initializing diagnostic checks...</p>
                        </div>
                        
                        <div id="diagnostic-results" style="display: none;">
                            <!-- Results will be populated here -->
                        </div>
                    {else}
                        <div class="alert alert-warning">
                            <i class="fa fa-exclamation-triangle"></i> 
                            Self-diagnostics are currently disabled. Please contact support for assistance.
                        </div>
                    {/if}
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h4>Diagnostic Checks</h4>
                </div>
                <div class="panel-body">
                    <p>The health check will examine:</p>
                    <ul>
                        <li><strong>DNS Records:</strong> A, AAAA, NS records and TTL</li>
                        <li><strong>Website Access:</strong> HTTP/HTTPS connectivity</li>
                        <li><strong>SSL Certificate:</strong> Validity and expiration</li>
                        <li><strong>Service Quotas:</strong> Plan limits and usage</li>
                        <li><strong>Account Status:</strong> Billing and renewal dates</li>
                        <li><strong>Backup Protection:</strong> Current backup status</li>
                    </ul>
                </div>
            </div>
            
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>Support Options</h4>
                </div>
                <div class="panel-body">
                    <button type="button" class="btn btn-success btn-block" onclick="createGeneralTicket()">
                        <i class="fa fa-ticket"></i> Create Support Ticket
                    </button>
                    
                    <button type="button" class="btn btn-info btn-block" onclick="accessPanel()">
                        <i class="fa fa-external-link"></i> Access Control Panel
                    </button>
                    
                    <button type="button" class="btn btn-warning btn-block" onclick="refreshBackupStatus()">
                        <i class="fa fa-refresh"></i> Refresh Backup Status
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    {if $diagnosticRuns|@count > 0}
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4>Diagnostic History</h4>
                    </div>
                    <div class="panel-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Overall Status</th>
                                        <th>Issues Found</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {foreach $diagnosticRuns as $run}
                                        <tr>
                                            <td>{$run->created_at->format('M j, Y H:i')}</td>
                                            <td>
                                                {assign var="status" value=$run->getOverallStatus()}
                                                {if $status == 'success'}
                                                    <span class="label label-success">Healthy</span>
                                                {elseif $status == 'warning'}
                                                    <span class="label label-warning">Issues Found</span>
                                                {else}
                                                    <span class="label label-danger">Problems Detected</span>
                                                {/if}
                                            </td>
                                            <td>
                                                {if $run->hasErrors()}
                                                    <span class="text-danger">Errors present</span>
                                                {elseif $run->hasWarnings()}
                                                    <span class="text-warning">Warnings present</span>
                                                {else}
                                                    <span class="text-success">No issues</span>
                                                {/if}
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-xs btn-info" onclick="viewHistoricalDiagnostic({$run->id})">
                                                    <i class="fa fa-eye"></i> View
                                                </button>
                                                <button type="button" class="btn btn-xs btn-primary" onclick="createTicketFromDiagnostic({$run->id})">
                                                    <i class="fa fa-ticket"></i> Create Ticket
                                                </button>
                                            </td>
                                        </tr>
                                    {/foreach}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    {/if}
</div>

<!-- Diagnostic Results Modal -->
<div class="modal fade" id="diagnosticModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Diagnostic Results</h4>
            </div>
            <div class="modal-body">
                <div id="modal-diagnostic-content">
                    <!-- Content will be loaded here -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="button" id="modal-create-ticket-btn" class="btn btn-primary" onclick="createTicketFromModal()" style="display: none;">
                    <i class="fa fa-ticket"></i> Create Support Ticket
                </button>
            </div>
        </div>
    </div>
</div>

<script>
{literal}
var serviceId = {/literal}{$service->id}{literal};
var currentDiagnosticRunId = null;
{literal}
var diagnosticSteps = [
    { name: 'service_info', label: 'Service Information', progress: 10 },
    { name: 'dns_check', label: 'DNS Resolution', progress: 25 },
    { name: 'http_check', label: 'Website Connectivity', progress: 40 },
    { name: 'ssl_check', label: 'SSL Certificate', progress: 55 },
    { name: 'quota_check', label: 'Resource Quotas', progress: 70 },
    { name: 'expiry_check', label: 'Service Expiry', progress: 85 },
    { name: 'backup_check', label: 'Backup Status', progress: 100 }
];{/literal}

{literal}
function runDiagnostics() {
    $('#diagnostic-progress').show();
    $('#diagnostic-results').hide();
    
    var progressIndex = 0;
    var progressInterval = setInterval(function() {
        if (progressIndex < diagnosticSteps.length) {
            var step = diagnosticSteps[progressIndex];
            $('.progress-bar').css('width', step.progress + '%');
            $('#progress-message').text('Checking ' + step.label + '...');
            progressIndex++;
        }
    }, 800);{/literal}
    
    $.ajax({
        url: 'clientarea.php?action=productdetails&id=' + serviceId + '&modop=custom&a=zeeway&action=run_diagnostics',
        method: 'POST',
        data: { service_id: serviceId },
        dataType: 'json',
        success: function(data) {
            clearInterval(progressInterval);
            $('.progress-bar').css('width', '100%');
            $('#progress-message').text('Diagnostic complete!');
            
            setTimeout(function() {
                $('#diagnostic-progress').hide();
                
                if (data.success) {
                    currentDiagnosticRunId = data.run_id;
                    displayDiagnosticResults(data.results, data.overall_status);
                    $('#diagnostic-results').show();
                } else {
                    $('#diagnostic-results').html('<div class="alert alert-danger">Diagnostic failed: ' + data.error + '</div>').show();
                }
            }, 1000);
        },
        error: function() {
            clearInterval(progressInterval);
            $('#diagnostic-progress').hide();
            $('#diagnostic-results').html('<div class="alert alert-danger">Diagnostic request failed. Please try again.</div>').show();
        }
    });
}

function displayDiagnosticResults(results, overallStatus) {
    var html = '<div class="diagnostic-results-container">';
    
    // Overall status header
    var statusClass = overallStatus === 'success' ? 'success' : (overallStatus === 'warning' ? 'warning' : 'danger');
    var statusIcon = overallStatus === 'success' ? 'check-circle' : (overallStatus === 'warning' ? 'exclamation-triangle' : 'times-circle');
    
    html += '<div class="alert alert-' + statusClass + ' text-center">';
    html += '<h4><i class="fa fa-' + statusIcon + '"></i> Overall Health: ' + overallStatus.toUpperCase() + '</h4>';
    html += '</div>';
    
    // Action buttons
    html += '<div class="text-center" style="margin-bottom: 20px;">';
    html += '<button type="button" class="btn btn-primary" onclick="createTicketFromResults()"><i class="fa fa-ticket"></i> Create Support Ticket</button> ';
    html += '<button type="button" class="btn btn-info" onclick="shareResults()"><i class="fa fa-share"></i> Share Results</button>';
    html += '</div>';
    
    // Individual check results
    html += '<div class="panel-group" id="results-accordion">';
    
    var checkIndex = 0;
    $.each(results, function(checkName, result) {
        var panelClass = result.status === 'success' ? 'panel-success' : 
                        (result.status === 'warning' ? 'panel-warning' : 
                        (result.status === 'error' ? 'panel-danger' : 'panel-info'));
        
        var iconClass = result.status === 'success' ? 'fa-check-circle' : 
                       (result.status === 'warning' ? 'fa-exclamation-triangle' : 
                       (result.status === 'error' ? 'fa-times-circle' : 'fa-info-circle'));
        
        html += '<div class="panel ' + panelClass + '">';
        html += '<div class="panel-heading">';
        html += '<h5 class="panel-title">';
        html += '<a data-toggle="collapse" data-parent="#results-accordion" href="#result-collapse' + checkIndex + '">';
        html += '<i class="fa ' + iconClass + '"></i> ' + result.name;
        html += '<span class="pull-right"><i class="fa fa-chevron-down"></i></span>';
        html += '</a></h5></div>';
        
        html += '<div id="result-collapse' + checkIndex + '" class="panel-collapse collapse">';
        html += '<div class="panel-body">';
        html += '<p><strong>Status:</strong> ' + result.message + '</p>';
        
        if (result.data && Object.keys(result.data).length > 0) {
            html += '<h6>Technical Details:</h6>';
            html += '<div class="table-responsive">';
            html += '<table class="table table-condensed">';
            $.each(result.data, function(key, value) {
                html += '<tr><td><strong>' + key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase()) + ':</strong></td><td>';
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
            });
            html += '</table></div>';
        }
        
        html += '</div></div></div>';
        checkIndex++;
    });
    
    html += '</div></div>';
    
    $('#diagnostic-results').html(html);
}

function viewHistoricalDiagnostic(runId) {
    $('#modal-diagnostic-content').html('<div class="text-center"><i class="fa fa-spinner fa-spin"></i> Loading diagnostic results...</div>');
    $('#modal-create-ticket-btn').hide();
    $('#diagnosticModal').modal('show');
    
    $.get('clientarea.php?action=productdetails&id=' + serviceId + '&modop=custom&a=zeeway&action=ajax&method=get_diagnostic_details&run_id=' + runId, function(data) {
        if (data.success) {
            currentDiagnosticRunId = runId;
            var html = generateModalDiagnosticHTML(data.run.results, data.run.overall_status);
            $('#modal-diagnostic-content').html(html);
            $('#modal-create-ticket-btn').show();
        } else {
            $('#modal-diagnostic-content').html('<div class="alert alert-danger">Failed to load diagnostic results</div>');
        }
    });
}

function generateModalDiagnosticHTML(results, overallStatus) {
    var html = '<div class="diagnostic-modal-results">';
    
    var statusClass = overallStatus === 'success' ? 'success' : (overallStatus === 'warning' ? 'warning' : 'danger');
    html += '<div class="alert alert-' + statusClass + '">';
    html += '<strong>Overall Status: ' + overallStatus.toUpperCase() + '</strong>';
    html += '</div>';
    
    $.each(results, function(checkName, result) {
        var statusIcon = result.status === 'success' ? 'check' : 
                        (result.status === 'warning' ? 'exclamation-triangle' : 
                        (result.status === 'error' ? 'times' : 'info'));
        
        html += '<div class="well well-sm">';
        html += '<h6><i class="fa fa-' + statusIcon + '"></i> ' + result.name + '</h6>';
        html += '<p>' + result.message + '</p>';
        html += '</div>';
    });
    
    html += '</div>';
    return html;
}

function createTicketFromResults() {
    if (!currentDiagnosticRunId) {
        alert('No diagnostic results available');
        return;
    }
    
    createTicketFromDiagnostic(currentDiagnosticRunId);
}

function createTicketFromModal() {
    if (!currentDiagnosticRunId) {
        alert('No diagnostic run selected');
        return;
    }
    
    $('#diagnosticModal').modal('hide');
    createTicketFromDiagnostic(currentDiagnosticRunId);
}

function createTicketFromDiagnostic(runId) {
    var subject = prompt('Enter support ticket subject:', 'WordPress Hosting Issue - Service ' + serviceId);
    if (!subject) return;
    
    showLoading('Creating support ticket with diagnostic report...');
    
    $.post('clientarea.php?action=productdetails&id=' + serviceId + '&modop=custom&a=zeeway&action=ajax&method=create_support_ticket', {
        run_id: runId,
        subject: subject
    }, function(data) {
        hideLoading();
        if (data.success) {
            alert('Support ticket #' + data.ticket_id + ' created successfully with diagnostic report attached!');
            window.open('supporttickets.php?action=view&id=' + data.ticket_id, '_blank');
        } else {
            alert('Failed to create ticket: ' + data.error);
        }
    }).fail(function() {
        hideLoading();
        alert('Failed to create support ticket. Please try again.');
    });
}

function createGeneralTicket() {
    window.location.href = 'submitticket.php?step=2&deptid=1';
}

function accessPanel() {
    showLoading('Generating panel access...');
    
    $.post('clientarea.php?action=productdetails&id=' + serviceId + '&modop=custom&a=zeeway&action=ajax&method=generate_panel_sso', {
        service_id: serviceId
    }, function(data) {
        hideLoading();
        if (data.success) {
            window.open(data.sso_url, '_blank');
        } else {
            alert('Failed to access panel: ' + data.error);
        }
    }).fail(function() {
        hideLoading();
        alert('Panel access failed. Please try again.');
    });
}

function refreshBackupStatus() {
    showLoading('Checking backup status...');
    
    $.get('clientarea.php?action=productdetails&id=' + serviceId + '&modop=custom&a=zeeway&action=ajax&method=refresh_backup_status&service_id=' + serviceId, function(data) {
        hideLoading();
        if (data.success) {
            alert('Backup status updated successfully!');
            location.reload();
        } else {
            alert('Failed to refresh backup status: ' + data.error);
        }
    }).fail(function() {
        hideLoading();
        alert('Backup status check failed. Please try again.');
    });
}

function shareResults() {
    if (!currentDiagnosticRunId) {
        alert('No diagnostic results to share');
        return;
    }
    
    var shareUrl = window.location.origin + '/clientarea.php?action=productdetails&id=' + serviceId + '&modop=custom&a=zeeway&action=diagnostics&share=' + currentDiagnosticRunId;
    
    if (navigator.share) {
        navigator.share({
            title: 'WordPress Hosting Diagnostic Report',
            url: shareUrl
        });
    } else {
        // Fallback - copy to clipboard
        navigator.clipboard.writeText(shareUrl).then(function() {
            alert('Diagnostic report URL copied to clipboard!');
        });
    }
}

function showLoading(message) {
    if (!$('#loading-overlay').length) {
        $('body').append('<div id="loading-overlay" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; display: flex; align-items: center; justify-content: center;"><div style="background: white; padding: 20px; border-radius: 5px;"><i class="fa fa-spinner fa-spin"></i> ' + message + '</div></div>');
    }
}

function hideLoading() {
    $('#loading-overlay').remove();
}
{/literal}
</script>
