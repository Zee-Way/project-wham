<link rel="stylesheet" href="{$cssPath}">
<script src="{$jsPath}"></script>

<div class="zeeway-admin">
    <!-- Navigation Breadcrumb -->
    <nav aria-label="breadcrumb" style="margin-bottom: 20px;">
        <ol class="breadcrumb">
            <li class="breadcrumb-item">
                <a href="addonmodules.php?module=zeeway&action=dashboard">
                    <i class="fa fa-dashboard"></i> Zee-Way Dashboard
                </a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">
                <i class="fa fa-heartbeat"></i> Health Monitoring
            </li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-md-12">
            <h3>Health Monitoring</h3>
            
            {if $smarty.session.zeeway_success}
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    {$smarty.session.zeeway_success}
                </div>
            {/if}
            
            <div class="alert alert-info">
                <i class="fa fa-info-circle"></i> Health checks monitor LogicBoxes API connectivity and panel SSO functionality.
                <strong>Thresholds:</strong> OK &lt; 800ms, Warning 800-2000ms, Failed &gt; 2000ms or errors.
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-8">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>Current Health Status</h4>
                    <div class="pull-right">
                        <button type="button" class="btn btn-primary btn-sm" onclick="runHealthChecks()">
                            <i class="fa fa-refresh"></i> Run All Checks
                        </button>
                        <a href="addonmodules.php?module=zeeway&action=sla-thresholds" class="btn btn-info btn-sm">
                            <i class="fa fa-cogs"></i> SLA Thresholds
                        </a>
                    </div>
                    <div class="clearfix"></div>
                </div>
                <div class="panel-body">
                    {if $accounts|@count > 0}
                        {foreach $accounts as $account}
                            <div class="health-account-section">
                                <h5>
                                    {$account->label} 
                                    {if $account->is_default}
                                        <span class="label label-primary">Default</span>
                                    {/if}
                                </h5>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="health-check-card">
                                            <h6>LogicBoxes API</h6>
                                            <div id="lb-api-status-{$account->id}" class="health-status">
                                                <i class="fa fa-spinner fa-spin"></i> Loading...
                                            </div>
                                            <button type="button" class="btn btn-xs btn-default" onclick="runSingleCheck({$account->id}, 'lb_api')">
                                                Test Now
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="health-check-card">
                                            <h6>Panel SSO</h6>
                                            <div id="panel-sso-status-{$account->id}" class="health-status">
                                                <i class="fa fa-spinner fa-spin"></i> Loading...
                                            </div>
                                            <button type="button" class="btn btn-xs btn-default" onclick="runSingleCheck({$account->id}, 'panel_sso')">
                                                Test Now
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="health-history">
                                    <h6>14-Day Health Trend</h6>
                                    <canvas id="health-chart-{$account->id}" width="400" height="100"></canvas>
                                </div>
                            </div>
                            
                            {if !$smarty.foreach.accounts.last}<hr>{/if}
                        {/foreach}
                    {else}
                        <div class="alert alert-warning">
                            <i class="fa fa-exclamation-triangle"></i> No LogicBoxes accounts configured. 
                            <a href="addonmodules.php?module=zeeway&action=accounts">Add an account</a> to enable health monitoring.
                        </div>
                    {/if}
                </div>
            </div>
            
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>Recent Health Events</h4>
                </div>
                <div class="panel-body">
                    <div id="recent-events">
                        Loading recent events...
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>Alert Configuration</h4>
                </div>
                <div class="panel-body">
                    <form method="post" action="">
                        <input type="hidden" name="subaction" value="update_thresholds">
                        
                        <div class="form-group">
                            <label>OK Threshold (ms)</label>
                            <input type="number" name="ok_threshold" class="form-control" value="800" min="1">
                            <small class="text-muted">Response times below this are considered healthy</small>
                        </div>
                        
                        <div class="form-group">
                            <label>Warning Threshold (ms)</label>
                            <input type="number" name="warn_threshold" class="form-control" value="2000" min="1">
                            <small class="text-muted">Response times above this trigger warnings</small>
                        </div>
                        
                        <div class="form-group">
                            <label>Consecutive Failures for Alert</label>
                            <input type="number" name="failure_threshold" class="form-control" value="3" min="1" max="10">
                            <small class="text-muted">Number of consecutive failures before creating alerts</small>
                        </div>
                        
                        <div class="form-group">
                            <div class="checkbox">
                                <label>
                                    <input type="checkbox" name="email_alerts" checked> Send email alerts
                                </label>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <div class="checkbox">
                                <label>
                                    <input type="checkbox" name="ticket_alerts" checked> Create support tickets
                                </label>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Webhook URL (Optional)</label>
                            <input type="url" name="webhook_url" class="form-control" placeholder="https://hooks.slack.com/services/YOUR/WEBHOOK/URL">
                            <small class="text-muted">Receive alerts via webhook</small>
                        </div>
                        
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-save"></i> Update Settings
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h4>Health Check Types</h4>
                </div>
                <div class="panel-body">
                    <dl>
                        <dt>LogicBoxes API</dt>
                        <dd>Tests authentication and connectivity to the LogicBoxes API endpoint</dd>
                        
                        <dt>Panel SSO</dt>
                        <dd>Verifies that SSO tokens can be generated for client panel access</dd>
                    </dl>
                    
                    <p><strong>Status Indicators:</strong></p>
                    <ul>
                        <li><span class="label label-success">OK</span> - All systems operational</li>
                        <li><span class="label label-warning">WARNING</span> - Slow response or minor issues</li>
                        <li><span class="label label-danger">FAILED</span> - Service unavailable or errors</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.health-account-section {
    margin-bottom: 30px;
}

.health-check-card {
    border: 1px solid #ddd;
    padding: 15px;
    border-radius: 4px;
    margin-bottom: 15px;
    text-align: center;
}

.health-status {
    margin: 10px 0;
    font-size: 14px;
}

.health-status .label {
    font-size: 12px;
}

.health-history {
    margin-top: 20px;
}

.status-ok { color: #5cb85c; }
.status-warn { color: #f0ad4e; }
.status-fail { color: #d9534f; }
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
{literal}
$(document).ready(function() {
    loadCurrentStatus();
    loadRecentEvents();
    loadHealthCharts();
});

function loadCurrentStatus() {
{/literal}
    {foreach $accounts as $account}
        {literal}loadAccountStatus({/literal}{$account->id}{literal});{/literal}
    {/foreach}
{literal}
}

function loadAccountStatus(accountId) {
    $.get('addonmodules.php?module=zeeway&action=ajax&method=get_health_status&account_id=' + accountId, function(data) {
        if (data.success) {
            updateStatusDisplay(accountId, 'lb_api', data.lb_api);
            updateStatusDisplay(accountId, 'panel_sso', data.panel_sso);
        }
    });
}

function updateStatusDisplay(accountId, checkType, status) {
    var elementId = checkType.replace('_', '-') + '-status-' + accountId;
    var element = $('#' + elementId);
    
    var statusClass = 'status-' + status.status;
    var labelClass = status.status === 'ok' ? 'success' : (status.status === 'warn' ? 'warning' : 'danger');
    
    var html = '<span class="label label-' + labelClass + '">' + status.status.toUpperCase() + '</span><br>';
    html += '<small class="' + statusClass + '">';
    html += status.latency_ms ? status.latency_ms + 'ms' : '';
    html += status.message ? ' - ' + status.message : '';
    html += '</small>';
    
    element.html(html);
}

function runHealthChecks() {
    if (confirm('Run health checks for all accounts?')) {
        showLoading('Running health checks...');
        
        $.post('', {
            subaction: 'run_checks'
        }, function(response) {
            hideLoading();
            loadCurrentStatus();
            loadRecentEvents();
        }).fail(function() {
            hideLoading();
            alert('Health check failed. Please try again.');
        });
    }
}

function runSingleCheck(accountId, checkType) {
    var button = event.target;
    button.disabled = true;
    button.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Testing...';
    
    $.post('', {
        subaction: 'run_checks',
        account_id: accountId,
        check_type: checkType
    }, function(response) {
        button.disabled = false;
        button.innerHTML = 'Test Now';
        loadAccountStatus(accountId);
    }).fail(function() {
        button.disabled = false;
        button.innerHTML = 'Test Now';
        alert('Health check failed. Please try again.');
    });
}

function loadRecentEvents() {
    $.get('addonmodules.php?module=zeeway&action=ajax&method=get_recent_events', function(data) {
        $('#recent-events').html(data);
    }).fail(function() {
        $('#recent-events').html('<div class="alert alert-warning">Failed to load recent events</div>');
    });
}

{/literal}
function loadHealthCharts() {
    {foreach $accounts as $account}
        loadHealthChart({$account->id});
    {/foreach}
}
{literal}

function loadHealthChart(accountId) {
    $.get('addonmodules.php?module=zeeway&action=ajax&method=get_health_history&account_id=' + accountId, function(data) {
        if (data.success) {
            renderHealthChart(accountId, data.history);
        }
    });
}

function renderHealthChart(accountId, historyData) {
    var ctx = document.getElementById('health-chart-' + accountId).getContext('2d');
    
    var chart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: historyData.labels,
            datasets: [{
                label: 'API Response Time',
                data: historyData.api_times,
                borderColor: '#5cb85c',
                backgroundColor: 'rgba(92, 184, 92, 0.1)',
                fill: true
            }, {
                label: 'SSO Response Time',
                data: historyData.sso_times,
                borderColor: '#5bc0de',
                backgroundColor: 'rgba(91, 192, 222, 0.1)',
                fill: true
            }]
        },
        options: {
            responsive: true,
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
                    display: true,
                    position: 'bottom'
                }
            }
        }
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
