<div class="zeeway-client">
    <div class="row">
        <div class="col-md-12">
            <h3>WordPress Hosting Management</h3>
            
            {if $smarty.session.zeeway_success}
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    {$smarty.session.zeeway_success}
                </div>
            {/if}
        </div>
    </div>
    
    {if $services|@count > 0}
        <div class="row">
            {foreach $services as $service}
                <div class="col-md-6 col-lg-4">
                    <div class="panel panel-default service-panel">
                        <div class="panel-heading">
                            <h4>
                                {$service->domain}
                                <span class="pull-right">
                                    {if $service->domainstatus == 'Active'}
                                        <span class="label label-success">Active</span>
                                    {elseif $service->domainstatus == 'Suspended'}
                                        <span class="label label-warning">Suspended</span>
                                    {else}
                                        <span class="label label-default">{$service->domainstatus}</span>
                                    {/if}
                                </span>
                            </h4>
                            <small class="text-muted">{$service->product_name}</small>
                        </div>
                        <div class="panel-body">
                            <!-- Service Info -->
                            <dl class="dl-horizontal">
                                <dt>Service ID:</dt>
                                <dd>{$service->id}</dd>
                                <dt>Next Due:</dt>
                                <dd>{$service->nextduedate}</dd>
                            </dl>
                            
                            <!-- WordPress Connection Status -->
                            {if isset($wpConnections[$service->id])}
                                {assign var="wpConn" value=$wpConnections[$service->id]}
                                <div class="wordpress-status">
                                    <strong>WordPress:</strong>
                                    {if $wpConn && $wpConn->isConnected()}
                                        <span class="label label-success">Connected</span>
                                        {if isset($wpHealthData[$service->id])}
                                            {assign var="health" value=$wpHealthData[$service->id]}
                                            <small>
                                                (Score: {$health.security_score}/100
                                                {if $health.total_updates > 0}, {$health.total_updates} updates{/if})
                                            </small>
                                        {/if}
                                    {elseif $wpConn && $wpConn->needsAuth()}
                                        <span class="label label-warning">Needs Auth</span>
                                    {else}
                                        <span class="label label-default">Not Connected</span>
                                    {/if}
                                </div>
                            {else}
                                <div class="wordpress-status">
                                    <strong>WordPress:</strong>
                                    <span class="label label-default">Not Connected</span>
                                </div>
                            {/if}
                            
                            <!-- Backup Status -->
                            {if isset($backupStatuses[$service->id])}
                                {assign var="backup" value=$backupStatuses[$service->id]}
                                <div class="backup-status">
                                    <strong>Backup Status:</strong>
                                    {if $backup && $backup->has_backup}
                                        <span class="label label-success">Protected</span>
                                        {if $backup->provider == 'codeguard'}
                                            <small>(CodeGuard)</small>
                                        {elseif $backup->provider == 'native'}
                                            <small>(Native)</small>
                                        {/if}
                                    {else}
                                        <span class="label label-danger">Not Protected</span>
                                    {/if}
                                </div>
                            {else}
                                <div class="backup-status">
                                    <strong>Backup Status:</strong>
                                    <span class="label label-default">Unknown</span>
                                </div>
                            {/if}
                            
                            <!-- Actions -->
                            <div class="service-actions" style="margin-top: 15px;">
                                <a href="clientarea.php?action=productdetails&id={$service->id}" class="btn btn-primary btn-sm">
                                    <i class="fa fa-cog"></i> Manage
                                </a>
                                
                                {if $clientDiagnosticsEnabled}
                                    <button type="button" class="btn btn-info btn-sm" onclick="runDiagnostics({$service->id})">
                                        <i class="fa fa-stethoscope"></i> Diagnose
                                    </button>
                                {/if}
                                
                                <!-- WordPress Connection -->
                                <a href="clientarea.php?action=productdetails&id={$service->id}&modop=custom&a=zeeway&action=wordpress&service_id={$service->id}" class="btn btn-info btn-sm">
                                    <i class="fab fa-wordpress"></i> WordPress
                                </a>
                                
                                <!-- SSO to Panel -->
                                <button type="button" class="btn btn-success btn-sm" onclick="openPanel({$service->id})">
                                    <i class="fa fa-external-link"></i> Panel
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            {/foreach}
        </div>
        
        <!-- Cross-sell Opportunities -->
        {if $crossSellOpportunities|@count > 0}
            <div class="row">
                <div class="col-md-12">
                    <h4>Recommended Upgrades</h4>
                </div>
                {foreach $crossSellOpportunities as $serviceId => $widget}
                    <div class="col-md-6">
                        <div class="panel panel-warning backup-crosssell">
                            <div class="panel-heading">
                                <h5>{$widget.title}</h5>
                            </div>
                            <div class="panel-body">
                                <p>{$widget.message}</p>
                                <p><strong>Domain:</strong> {$widget.domain}</p>
                                
                                {if $widget.products|@count > 0}
                                    <div class="suggested-products">
                                        <strong>Recommended:</strong>
                                        <ul>
                                            {foreach $widget.products as $product}
                                                <li>{$product->name}</li>
                                            {/foreach}
                                        </ul>
                                    </div>
                                {/if}
                                
                                <a href="clientarea.php?action=productdetails&id={$serviceId}&modop=custom&a=zeeway&action=backup_crosssell" 
                                   class="btn btn-warning btn-sm">
                                    {$widget.cta_text}
                                </a>
                            </div>
                        </div>
                    </div>
                {/foreach}
            </div>
        {/if}
        
        <!-- Recent Diagnostics -->
        {if $recentDiagnostics|@count > 0}
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-default">
                        <div class="panel-heading">
                            <h4>Recent Diagnostic Reports</h4>
                        </div>
                        <div class="panel-body">
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Service</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {foreach $recentDiagnostics as $serviceId => $diagnostics}
                                            {foreach $diagnostics as $diagnostic}
                                                <tr>
                                                    <td>
                                                        {foreach $services as $service}
                                                            {if $service->id == $serviceId}
                                                                {$service->domain}
                                                            {/if}
                                                        {/foreach}
                                                    </td>
                                                    <td>{$diagnostic->created_at->format('M j, Y H:i')}</td>
                                                    <td>
                                                        {assign var="status" value=$diagnostic->getOverallStatus()}
                                                        {if $status == 'success'}
                                                            <span class="label label-success">Healthy</span>
                                                        {elseif $status == 'warning'}
                                                            <span class="label label-warning">Issues Found</span>
                                                        {else}
                                                            <span class="label label-danger">Problems</span>
                                                        {/if}
                                                    </td>
                                                    <td>
                                                        <button type="button" class="btn btn-xs btn-info" onclick="viewDiagnostic({$diagnostic->id})">
                                                            <i class="fa fa-eye"></i> View
                                                        </button>
                                                    </td>
                                                </tr>
                                            {/foreach}
                                        {/foreach}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        {/if}
        
    {else}
        <div class="row">
            <div class="col-md-12">
                <div class="alert alert-info text-center">
                    <h4><i class="fa fa-info-circle"></i> No WordPress Hosting Services</h4>
                    <p>You don't have any active WordPress hosting services yet.</p>
                    <a href="cart.php" class="btn btn-primary">
                        <i class="fa fa-shopping-cart"></i> Order WordPress Hosting
                    </a>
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
                <div id="diagnostic-content">
                    <div class="text-center">
                        <i class="fa fa-spinner fa-spin fa-2x"></i>
                        <p>Running diagnostics...</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="button" id="create-ticket-btn" class="btn btn-primary" onclick="createSupportTicket()" style="display: none;">
                    <i class="fa fa-ticket"></i> Create Support Ticket
                </button>
            </div>
        </div>
    </div>
</div>

<script>
{literal}
var currentDiagnosticRunId = null;

function runDiagnostics(serviceId) {
    $('#diagnostic-content').html('<div class="text-center"><i class="fa fa-spinner fa-spin fa-2x"></i><p>Running diagnostics...</p></div>');
    $('#create-ticket-btn').hide();
    $('#diagnosticModal').modal('show');
    
    $.post('clientarea.php?action=productdetails&id=' + serviceId + '&modop=custom&a=zeeway&action=run_diagnostics', {
        service_id: serviceId
    }, function(data) {
        if (data.success) {
            currentDiagnosticRunId = data.run_id;
            displayDiagnosticResults(data.results, data.overall_status);
            $('#create-ticket-btn').show();
        } else {
            $('#diagnostic-content').html('<div class="alert alert-danger">Diagnostic failed: ' + data.error + '</div>');
        }
    }).fail(function() {
        $('#diagnostic-content').html('<div class="alert alert-danger">Diagnostic request failed. Please try again.</div>');
    });
}

function viewDiagnostic(runId) {
    $('#diagnostic-content').html('<div class="text-center"><i class="fa fa-spinner fa-spin"></i> Loading...</div>');
    $('#diagnosticModal').modal('show');
    
    $.get('clientarea.php?action=productdetails&modop=custom&a=zeeway&action=ajax&method=get_diagnostic_details&run_id=' + runId, function(data) {
        if (data.success) {
            currentDiagnosticRunId = runId;
            displayDiagnosticResults(data.run.results, data.run.overall_status);
            $('#create-ticket-btn').show();
        } else {
            $('#diagnostic-content').html('<div class="alert alert-danger">Failed to load diagnostic results</div>');
        }
    });
}

function displayDiagnosticResults(results, overallStatus) {
    var html = '<div class="diagnostic-results">';
    
    // Overall status
    var statusClass = overallStatus === 'success' ? 'success' : (overallStatus === 'warning' ? 'warning' : 'danger');
    html += '<div class="alert alert-' + statusClass + '">';
    html += '<h5><i class="fa fa-' + (overallStatus === 'success' ? 'check-circle' : (overallStatus === 'warning' ? 'exclamation-triangle' : 'times-circle')) + '"></i> ';
    html += 'Overall Status: ' + overallStatus.toUpperCase() + '</h5>';
    html += '</div>';
    
    // Individual checks
    html += '<div class="panel-group" id="diagnostic-accordion">';
    
    var checkIndex = 0;
    $.each(results, function(checkName, result) {
        var panelClass = result.status === 'success' ? 'panel-success' : (result.status === 'warning' ? 'panel-warning' : (result.status === 'error' ? 'panel-danger' : 'panel-info'));
        var iconClass = result.status === 'success' ? 'fa-check-circle' : (result.status === 'warning' ? 'fa-exclamation-triangle' : (result.status === 'error' ? 'fa-times-circle' : 'fa-info-circle'));
        
        html += '<div class="panel ' + panelClass + '">';
        html += '<div class="panel-heading">';
        html += '<h6 class="panel-title">';
        html += '<a data-toggle="collapse" data-parent="#diagnostic-accordion" href="#collapse' + checkIndex + '">';
        html += '<i class="fa ' + iconClass + '"></i> ' + result.name + ' ';
        html += '<span class="label label-' + (result.status === 'success' ? 'success' : (result.status === 'warning' ? 'warning' : (result.status === 'error' ? 'danger' : 'info'))) + '">';
        html += result.status.toUpperCase();
        html += '</span></a></h6></div>';
        
        html += '<div id="collapse' + checkIndex + '" class="panel-collapse collapse">';
        html += '<div class="panel-body">';
        html += '<p>' + result.message + '</p>';
        
        if (result.data && Object.keys(result.data).length > 0) {
            html += '<h6>Details:</h6><dl class="dl-horizontal">';
            $.each(result.data, function(key, value) {
                html += '<dt>' + key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase()) + ':</dt>';
                html += '<dd>';
                if (typeof value === 'object') {
                    html += JSON.stringify(value);
                } else {
                    html += value;
                }
                html += '</dd>';
            });
            html += '</dl>';
        }
        
        html += '</div></div></div>';
        checkIndex++;
    });
    
    html += '</div></div>';
    
    $('#diagnostic-content').html(html);
}

function createSupportTicket() {
    if (!currentDiagnosticRunId) {
        alert('No diagnostic run selected');
        return;
    }
    
    var subject = prompt('Enter support ticket subject:', 'WordPress Hosting Issue - Diagnostic Report');
    if (!subject) return;
    
    showLoading('Creating support ticket...');
    
    $.post('clientarea.php?action=productdetails&modop=custom&a=zeeway&action=ajax&method=create_support_ticket', {
        run_id: currentDiagnosticRunId,
        subject: subject
    }, function(data) {
        hideLoading();
        if (data.success) {
            alert('Support ticket #' + data.ticket_id + ' created successfully!');
            window.open('supporttickets.php?action=view&id=' + data.ticket_id, '_blank');
        } else {
            alert('Failed to create ticket: ' + data.error);
        }
    }).fail(function() {
        hideLoading();
        alert('Failed to create support ticket. Please try again.');
    });
}

function openPanel(serviceId) {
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
