<div class="health-monitoring-dashboard">
    <div class="page-header">
        <h2><i class="fa fa-heartbeat"></i> System Health & SLA Monitoring</h2>
        <div class="header-actions">
            <button type="button" class="btn btn-primary" onclick="runHealthChecks()">
                <i class="fa fa-play-circle"></i> Run Health Checks
            </button>
            <a href="?action=health_settings" class="btn btn-default">
                <i class="fa fa-cog"></i> Settings
            </a>
        </div>
    </div>
    
    <!-- System Overview -->
    <div class="row">
        <div class="col-md-3">
            <div class="panel panel-{if $system_metrics.health_score >= 90}success{elseif $system_metrics.health_score >= 70}warning{else}danger{/if}">
                <div class="panel-body text-center">
                    <h3 class="health-score">{$system_metrics.health_score}%</h3>
                    <p>Overall Health Score</p>
                    <div class="health-indicator">
                        <i class="fa fa-{if $system_metrics.health_score >= 90}check-circle{elseif $system_metrics.health_score >= 70}exclamation-triangle{else}times-circle{/if} fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="panel panel-info">
                <div class="panel-body text-center">
                    <h3>{$system_metrics.overall_uptime}%</h3>
                    <p>24h Uptime</p>
                    <small class="text-muted">{$system_metrics.total_checks_24h} checks</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="panel panel-default">
                <div class="panel-body text-center">
                    <h3>{$system_metrics.active_check_types}</h3>
                    <p>Active Monitors</p>
                    <small class="text-muted">LB API, SSO, WordPress</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="panel panel-{if $maintenance_status.active}warning{else}default{/if}">
                <div class="panel-body text-center">
                    <h3>
                        {if $maintenance_status.active}
                            <i class="fa fa-wrench"></i> Active
                        {else}
                            <i class="fa fa-check"></i> Normal
                        {/if}
                    </h3>
                    <p>Maintenance Mode</p>
                    {if $maintenance_status.active}
                        <small class="text-muted">{$maintenance_status.duration_remaining}h remaining</small>
                    {else}
                        <a href="?action=health_maintenance" class="btn btn-xs btn-warning">Schedule</a>
                    {/if}
                </div>
            </div>
        </div>
    </div>
    
    <!-- Health Check Status Cards -->
    <div class="row">
        {foreach $health_summary as $check_type => $summary}
        <div class="col-md-4">
            <div class="panel panel-{if $summary.latest && $summary.latest->status == 'ok'}success{elseif $summary.latest && $summary.latest->status == 'warn'}warning{else}danger{/if}">
                <div class="panel-heading">
                    <h4 class="panel-title">
                        <i class="fa fa-{if $check_type == 'lb_api'}cloud{elseif $check_type == 'panel_sso'}key{else}wordpress{/if}"></i>
                        {if $check_type == 'lb_api'}LogicBoxes API{elseif $check_type == 'panel_sso'}Panel SSO{else}WordPress Health{/if}
                    </h4>
                    <div class="panel-actions">
                        <span class="status-badge {if $summary.latest}status-{$summary.latest->status}{else}status-unknown{/if}">
                            {if $summary.latest}{$summary.latest->status|ucfirst}{else}Unknown{/if}
                        </span>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="health-metrics">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="metric">
                                    <h6>Uptime (24h)</h6>
                                    <span class="metric-value">{$summary.uptime_24h}%</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="metric">
                                    <h6>Avg Latency</h6>
                                    <span class="metric-value">
                                        {if $summary.stats_24h && $summary.stats_24h->avg_latency}
                                            {$summary.stats_24h->avg_latency|round}ms
                                        {else}
                                            N/A
                                        {/if}
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        {if $summary.latest}
                        <div class="latest-check mt-3">
                            <small class="text-muted">
                                <strong>Last Check:</strong> {$summary.latest->checked_at|date_format:"%M %j, %Y %H:%i"}
                                {if $summary.latest->latency_ms}
                                    | <strong>Latency:</strong> {$summary.latest->latency_ms}ms
                                {/if}
                            </small>
                            {if $summary.latest->error_message}
                            <div class="error-message">
                                <small class="text-danger">{$summary.latest->error_message}</small>
                            </div>
                            {/if}
                        </div>
                        {/if}
                        
                        <!-- Sparkline Container -->
                        <div class="sparkline-container mt-3">
                            <h6>14-Day Trend</h6>
                            <div class="sparkline" data-type="{$check_type}" id="sparkline-{$check_type}">
                                <div class="sparkline-loading">Loading...</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="panel-footer">
                    <div class="row">
                        <div class="col-md-6">
                            <small class="text-muted">
                                {if $summary.stats_24h}
                                    {$summary.stats_24h->total_checks} checks today
                                {else}
                                    No recent checks
                                {/if}
                            </small>
                        </div>
                        <div class="col-md-6 text-right">
                            <button type="button" class="btn btn-xs btn-default" onclick="runSingleCheck('{$check_type}')">
                                <i class="fa fa-refresh"></i> Test Now
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        {/foreach}
    </div>
    
    <!-- Recent Alerts and Activity -->
    <div class="row">
        <div class="col-md-8">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4 class="panel-title">
                        <i class="fa fa-bell"></i> Recent Health Alerts
                    </h4>
                    <div class="panel-actions">
                        <a href="?action=health_alerts_history" class="btn btn-xs btn-default">View All</a>
                    </div>
                </div>
                <div class="panel-body">
                    {if $recent_alerts}
                    <div class="table-responsive">
                        <table class="table table-striped table-condensed">
                            <thead>
                                <tr>
                                    <th>Time</th>
                                    <th>Check Type</th>
                                    <th>Alert Type</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                {foreach $recent_alerts as $alert}
                                <tr>
                                    <td>{$alert.created_at|date_format:"%M %j %H:%i"}</td>
                                    <td>
                                        <span class="label label-default">{$alert.check_type|ucfirst}</span>
                                    </td>
                                    <td>{$alert.alert_type}</td>
                                    <td>
                                        <span class="label label-{if $alert.resolved}success{else}warning{/if}">
                                            {if $alert.resolved}Resolved{else}Active{/if}
                                        </span>
                                    </td>
                                </tr>
                                {/foreach}
                            </tbody>
                        </table>
                    </div>
                    {else}
                    <div class="text-center text-muted">
                        <i class="fa fa-check-circle fa-3x"></i>
                        <h5>No Recent Alerts</h5>
                        <p>System is operating normally with no recent health alerts.</p>
                    </div>
                    {/if}
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h4 class="panel-title">
                        <i class="fa fa-info-circle"></i> Quick Actions
                    </h4>
                </div>
                <div class="panel-body">
                    <div class="btn-group-vertical btn-block">
                        <button type="button" class="btn btn-primary" onclick="runHealthChecks()">
                            <i class="fa fa-play"></i> Run All Health Checks
                        </button>
                        <a href="?action=health_settings" class="btn btn-default">
                            <i class="fa fa-cog"></i> Configure Thresholds
                        </a>
                        <a href="?action=health_maintenance" class="btn btn-warning">
                            <i class="fa fa-wrench"></i> Maintenance Window
                        </a>
                        <a href="?action=health_alerts_history" class="btn btn-info">
                            <i class="fa fa-history"></i> Alerts History
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Health Tips -->
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4 class="panel-title">
                        <i class="fa fa-lightbulb"></i> Health Tips
                    </h4>
                </div>
                <div class="panel-body">
                    <div class="health-tips">
                        <div class="tip">
                            <i class="fa fa-clock-o text-info"></i>
                            <span>Health checks run automatically every hour</span>
                        </div>
                        <div class="tip">
                            <i class="fa fa-bell text-warning"></i>
                            <span>Alerts trigger after 3 consecutive failures</span>
                        </div>
                        <div class="tip">
                            <i class="fa fa-wrench text-muted"></i>
                            <span>Use maintenance windows to suppress alerts</span>
                        </div>
                        <div class="tip">
                            <i class="fa fa-line-chart text-success"></i>
                            <span>Monitor trends with 14-day sparklines</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript for Health Dashboard -->
<script>
$(document).ready(function() {
    // Load sparklines for each check type
    loadAllSparklines();
    
    // Auto-refresh dashboard every 5 minutes
    setInterval(function() {
        location.reload();
    }, 300000);
});

function loadAllSparklines() {
    {foreach $health_summary as $check_type => $summary}
    loadSparkline('{$check_type}');
    {/foreach}
}

function loadSparkline(checkType) {
    $.ajax({
        url: '?action=health_sparkline_data',
        data: { type: checkType, days: 14 },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                renderSparkline(checkType, response.data);
            } else {
                $('#sparkline-' + checkType).html('<small class="text-muted">No data available</small>');
            }
        },
        error: function() {
            $('#sparkline-' + checkType).html('<small class="text-danger">Failed to load</small>');
        }
    });
}

function renderSparkline(checkType, data) {
    var container = $('#sparkline-' + checkType);
    var values = data.map(function(item) {
        return item.ok_count / (item.total_checks || 1) * 100;
    });
    
    if (values.length === 0) {
        container.html('<small class="text-muted">No data available</small>');
        return;
    }
    
    // Simple sparkline rendering
    var sparklineHtml = '<div class="sparkline-mini" style="height: 30px; display: flex; align-items: end;">';
    values.forEach(function(value, index) {
        var height = Math.max(2, (value / 100) * 25);
        var color = value >= 95 ? '#5cb85c' : value >= 80 ? '#f0ad4e' : '#d9534f';
        sparklineHtml += '<div style="width: ' + (100 / values.length) + '%; height: ' + height + 'px; background-color: ' + color + '; margin-right: 1px;"></div>';
    });
    sparklineHtml += '</div>';
    sparklineHtml += '<small class="text-muted">' + values.length + ' days</small>';
    
    container.html(sparklineHtml);
}

function runHealthChecks() {
    var btn = $('button:contains("Run Health Checks")');
    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Running...');
    
    $.ajax({
        url: '?action=health_run_checks',
        method: 'POST',
        data: {
            ajax: 1,
            csrf_token: '{$csrf_token}'
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showAlert('success', 'Health checks completed successfully');
                setTimeout(function() {
                    location.reload();
                }, 2000);
            } else {
                showAlert('error', 'Health check failed: ' + response.message);
            }
        },
        error: function() {
            showAlert('error', 'Failed to run health checks');
        },
        complete: function() {
            btn.prop('disabled', false).html('<i class="fa fa-play-circle"></i> Run Health Checks');
        }
    });
}

function runSingleCheck(checkType) {
    var btn = $('button[onclick="runSingleCheck(\'' + checkType + '\')"]');
    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');
    
    $.ajax({
        url: '?action=health_run_checks',
        method: 'POST',
        data: {
            ajax: 1,
            check_type: checkType,
            csrf_token: '{$csrf_token}'
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showAlert('success', checkType.toUpperCase() + ' check completed');
                setTimeout(function() {
                    location.reload();
                }, 1500);
            } else {
                showAlert('error', 'Check failed: ' + response.message);
            }
        },
        error: function() {
            showAlert('error', 'Failed to run check');
        },
        complete: function() {
            btn.prop('disabled', false).html('<i class="fa fa-refresh"></i> Test Now');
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
.health-monitoring-dashboard .page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-bottom: 20px;
    margin-bottom: 30px;
    border-bottom: 1px solid #eee;
}

.health-score {
    margin: 0;
    font-size: 2.5em;
    font-weight: bold;
}

.health-indicator {
    margin-top: 10px;
}

.status-badge {
    font-size: 11px;
    padding: 2px 6px;
    border-radius: 3px;
}

.status-ok { background-color: #5cb85c; color: white; }
.status-warn { background-color: #f0ad4e; color: white; }
.status-fail { background-color: #d9534f; color: white; }
.status-unknown { background-color: #777; color: white; }

.panel-actions {
    float: right;
    margin-top: -5px;
}

.health-metrics .metric {
    text-align: center;
    margin-bottom: 10px;
}

.health-metrics .metric h6 {
    margin-bottom: 5px;
    color: #666;
    font-size: 11px;
    text-transform: uppercase;
}

.health-metrics .metric-value {
    font-weight: bold;
    font-size: 16px;
}

.sparkline-container {
    border-top: 1px solid #eee;
    padding-top: 10px;
}

.sparkline-container h6 {
    margin-bottom: 8px;
    font-size: 11px;
    color: #666;
    text-transform: uppercase;
}

.sparkline-loading {
    text-align: center;
    color: #999;
    font-size: 12px;
}

.health-tips .tip {
    display: flex;
    align-items: center;
    margin-bottom: 8px;
    font-size: 13px;
}

.health-tips .tip i {
    margin-right: 8px;
    width: 16px;
}

.error-message {
    margin-top: 5px;
    padding: 5px 8px;
    background-color: #f8f8f8;
    border-left: 3px solid #d9534f;
    border-radius: 0 3px 3px 0;
}

@media (max-width: 768px) {
    .health-monitoring-dashboard .page-header {
        flex-direction: column;
        align-items: stretch;
    }
    
    .header-actions {
        margin-top: 15px;
    }
    
    .btn-group-vertical .btn {
        margin-bottom: 5px;
    }
}
</style>
