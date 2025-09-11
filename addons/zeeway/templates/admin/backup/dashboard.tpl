<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-shield-alt"></i> Backup Management Dashboard
                </h3>
            </div>
            <div class="panel-body">
                
                <!-- Alert Messages -->
                {if $alerts}
                <div class="backup-alerts">
                    {foreach $alerts as $alert}
                    <div class="alert alert-{$alert.type} alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        <div class="row">
                            <div class="col-md-1">
                                <i class="fa {$alert.icon} fa-2x"></i>
                            </div>
                            <div class="col-md-11">
                                <h5>{$alert.title}</h5>
                                <p>{$alert.message}</p>
                                <small class="text-muted"><strong>Action:</strong> {$alert.action}</small>
                            </div>
                        </div>
                    </div>
                    {/foreach}
                </div>
                {/if}

                <!-- Statistics Overview -->
                <div class="backup-stats-overview">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="info-box">
                                <span class="info-box-icon bg-blue">
                                    <i class="fa fa-server"></i>
                                </span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Total Services</span>
                                    <span class="info-box-number">{$stats.total_services}</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="info-box">
                                <span class="info-box-icon bg-green">
                                    <i class="fa fa-shield-alt"></i>
                                </span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Protected</span>
                                    <span class="info-box-number">{$stats.services_with_backup}</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="info-box">
                                <span class="info-box-icon bg-red">
                                    <i class="fa fa-exclamation-triangle"></i>
                                </span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Unprotected</span>
                                    <span class="info-box-number">{$stats.services_without_backup}</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="info-box">
                                <span class="info-box-icon bg-yellow">
                                    <i class="fa fa-clock"></i>
                                </span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Stale Checks</span>
                                    <span class="info-box-number">{$stats.stale_checks}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="backup-actions" style="margin: 20px 0;">
                    <div class="btn-group">
                        {if $can_manage}
                        <button type="button" class="btn btn-primary" onclick="zeewayProbeAllBackups()">
                            <i class="fa fa-sync"></i> Probe All Backups
                        </button>
                        <button type="button" class="btn btn-info" onclick="zeewayViewCrossSell()">
                            <i class="fa fa-chart-line"></i> Cross-sell Opportunities
                        </button>
                        <button type="button" class="btn btn-warning" onclick="zeewaySendReminders()">
                            <i class="fa fa-envelope"></i> Send Reminders
                        </button>
                        {/if}
                        <button type="button" class="btn btn-success" onclick="zeewayGenerateReport()">
                            <i class="fa fa-file-export"></i> Generate Report
                        </button>
                    </div>
                </div>

                <!-- Provider Distribution -->
                {if $stats.backup_providers}
                <div class="row">
                    <div class="col-md-6">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h4>Backup Provider Distribution</h4>
                            </div>
                            <div class="panel-body">
                                {foreach $stats.backup_providers as $provider => $count}
                                <div class="progress-group">
                                    <span class="progress-text">{$provider|ucfirst}</span>
                                    <span class="float-right"><b>{$count}</b> services</span>
                                    <div class="progress">
                                        <div class="progress-bar" style="width: {($count / $stats.total_services * 100)|round}%"></div>
                                    </div>
                                </div>
                                {/foreach}
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h4>Backup Protection Coverage</h4>
                            </div>
                            <div class="panel-body text-center">
                                {assign var="coverage" value=($stats.services_with_backup / $stats.total_services * 100)|round}
                                <div class="progress progress-lg">
                                    <div class="progress-bar {if $coverage >= 80}bg-success{elseif $coverage >= 60}bg-warning{else}bg-danger{/if}" 
                                         style="width: {$coverage}%">
                                        {$coverage}%
                                    </div>
                                </div>
                                <p class="text-muted">
                                    {$stats.services_with_backup} out of {$stats.total_services} services protected
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                {/if}

                <!-- Cross-sell Opportunities -->
                {if $opportunities}
                <div class="panel panel-info">
                    <div class="panel-heading">
                        <h4>Top Cross-sell Opportunities</h4>
                    </div>
                    <div class="panel-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Client</th>
                                        <th>Domain</th>
                                        <th>Last Checked</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {foreach $opportunities|array_slice:0:10 as $opportunity}
                                    <tr>
                                        <td>{$opportunity.client_name}</td>
                                        <td>{$opportunity.domain}</td>
                                        <td>{$opportunity.last_checked|date_format:"%M %j, %Y"}</td>
                                        <td>
                                            <button class="btn btn-xs btn-primary" 
                                                    onclick="zeewayContactClient({$opportunity.client_id})">
                                                Contact Client
                                            </button>
                                        </td>
                                    </tr>
                                    {/foreach}
                                </tbody>
                            </table>
                        </div>
                        {if count($opportunities) > 10}
                        <p class="text-center">
                            <a href="?action=backup_cross_sell" class="btn btn-info">
                                View All {count($opportunities)} Opportunities
                            </a>
                        </p>
                        {/if}
                    </div>
                </div>
                {/if}

                <!-- Recommendations -->
                {if $recommendations}
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4>Recommendations</h4>
                    </div>
                    <div class="panel-body">
                        {foreach $recommendations as $rec}
                        <div class="recommendation-item {$rec.type}">
                            <div class="row">
                                <div class="col-md-1">
                                    <i class="fa {if $rec.type == 'urgent'}fa-exclamation-triangle text-danger{elseif $rec.type == 'warning'}fa-exclamation-circle text-warning{elseif $rec.type == 'opportunity'}fa-dollar-sign text-info{else}fa-wrench text-muted{/if} fa-lg"></i>
                                </div>
                                <div class="col-md-11">
                                    <h6>{$rec.title}</h6>
                                    <p>{$rec.description}</p>
                                    <small class="text-muted"><strong>Recommended Action:</strong> {$rec.action}</small>
                                </div>
                            </div>
                        </div>
                        <hr>
                        {/foreach}
                    </div>
                </div>
                {/if}

            </div>
        </div>
    </div>
</div>

<!-- JavaScript for Dashboard Actions -->
<script>
function zeewayProbeAllBackups() {
    if (!confirm('This will probe backup status for all services. This may take a few minutes. Continue?')) {
        return;
    }
    
    var btn = event.target;
    var originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Probing...';
    btn.disabled = true;
    
    $.post(window.location.href, {
        action: 'backup_probe_all',
        ajax: 1,
        csrf_token: '{$csrf_token}'
    })
    .done(function(response) {
        if (response.success) {
            zeewayShowNotification('success', response.message);
            setTimeout(function() { location.reload(); }, 2000);
        } else {
            zeewayShowNotification('error', response.message);
        }
    })
    .fail(function() {
        zeewayShowNotification('error', 'Request failed. Please try again.');
    })
    .always(function() {
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
}

function zeewayViewCrossSell() {
    window.location.href = '?action=backup_cross_sell';
}

function zeewaySendReminders() {
    if (!confirm('Send backup reminder emails to clients with unprotected services?')) {
        return;
    }
    
    var btn = event.target;
    var originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Sending...';
    btn.disabled = true;
    
    $.post(window.location.href, {
        action: 'backup_send_reminders',
        ajax: 1,
        csrf_token: '{$csrf_token}'
    })
    .done(function(response) {
        if (response.success) {
            zeewayShowNotification('success', response.message);
        } else {
            zeewayShowNotification('error', response.message);
        }
    })
    .fail(function() {
        zeewayShowNotification('error', 'Request failed. Please try again.');
    })
    .always(function() {
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
}

function zeewayGenerateReport() {
    window.open('?action=backup_report&format=json', '_blank');
}

function zeewayContactClient(clientId) {
    window.open('clients.php?action=edit&id=' + clientId, '_blank');
}

function zeewayShowNotification(type, message) {
    var alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
    var notification = $('<div class="alert ' + alertClass + ' alert-dismissible">' +
        '<button type="button" class="close" data-dismiss="alert">&times;</button>' +
        message + '</div>');
    
    $('.backup-alerts').prepend(notification);
    
    setTimeout(function() {
        notification.fadeOut();
    }, 5000);
}
</script>

<!-- Custom CSS for Backup Dashboard -->
<style>
.info-box {
    display: block;
    min-height: 90px;
    background: #fff;
    width: 100%;
    box-shadow: 0 1px 1px rgba(0,0,0,0.1);
    border-radius: 2px;
    margin-bottom: 15px;
}

.info-box-icon {
    border-top-left-radius: 2px;
    border-top-right-radius: 0;
    border-bottom-right-radius: 0;
    border-bottom-left-radius: 2px;
    display: block;
    float: left;
    height: 90px;
    width: 90px;
    text-align: center;
    font-size: 45px;
    line-height: 90px;
    background: rgba(0,0,0,0.2);
}

.info-box-content {
    padding: 5px 10px;
    margin-left: 90px;
}

.info-box-text {
    text-transform: uppercase;
    font-weight: bold;
    font-size: 13px;
}

.info-box-number {
    display: block;
    font-weight: bold;
    font-size: 18px;
}

.bg-blue { background-color: #337ab7 !important; color: white; }
.bg-green { background-color: #5cb85c !important; color: white; }
.bg-red { background-color: #d9534f !important; color: white; }
.bg-yellow { background-color: #f0ad4e !important; color: white; }

.progress-group {
    margin-bottom: 15px;
}

.recommendation-item {
    margin-bottom: 15px;
    padding: 10px;
    border-left: 4px solid #ddd;
}

.recommendation-item.urgent {
    border-left-color: #d9534f;
    background-color: #fcf2f2;
}

.recommendation-item.warning {
    border-left-color: #f0ad4e;
    background-color: #fdf9f0;
}

.recommendation-item.opportunity {
    border-left-color: #5bc0de;
    background-color: #f0f9ff;
}

.backup-alerts {
    margin-bottom: 20px;
}
</style>
