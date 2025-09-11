<link rel="stylesheet" href="{$cssPath}">
<script src="{$jsPath}"></script>

<div class="zeeway-admin">
    <div class="row">
        <div class="col-md-12">
            <h3>Zee-Way Dashboard</h3>
            
            {* Display success message if set *}
            {if $smarty.session.zeeway_success|default:''}
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    {$smarty.session.zeeway_success|escape}
                </div>
            {/if}
            
            {* System Requirements Check *}
            {if isset($requirements) and not $requirements.requirements_met}
                <div class="alert alert-warning alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4><i class="fas fa-exclamation-triangle"></i> System Requirements Issue</h4>
                    <p>Some system requirements are not met. This may affect addon functionality.</p>
                    <a href="addonmodules.php?module=zeeway&action=system_requirements" class="btn btn-warning btn-sm">
                        <i class="fas fa-cogs"></i> View Details
                    </a>
                </div>
            {/if}
        </div>
    </div>
    
    <div class="row">
        {* LogicBoxes Accounts Stats *}
        <div class="col-md-3">
            <div class="panel panel-primary">
                <div class="panel-body text-center">
                    <h2>{$stats.accounts_count|intval}</h2>
                    <p>LogicBoxes Accounts</p>
                    <a href="addonmodules.php?module=zeeway&action=accounts" class="btn btn-primary btn-sm">
                        <i class="fa fa-users"></i> Manage
                    </a>
                </div>
            </div>
        </div>
        
        {* Pricing Rules Stats *}
        <div class="col-md-3">
            <div class="panel panel-success">
                <div class="panel-body text-center">
                    <h2>{$stats.active_rules|intval}</h2>
                    <p>Active Price Rules</p>
                    <a href="addonmodules.php?module=zeeway&action=pricing" class="btn btn-success btn-sm">
                        <i class="fa fa-cog"></i> Configure
                    </a>
                </div>
            </div>
        </div>
        
        {* Health Issues Stats *}
        {assign var="healthIssues" value=$stats.recent_health_issues|intval}
        {if $healthIssues > 0}
            {assign var="healthClass" value="danger"}
        {else}
            {assign var="healthClass" value="info"}
        {/if}
        <div class="col-md-3">
            <div class="panel panel-{$healthClass}">
                <div class="panel-body text-center">
                    <h2>{$healthIssues}</h2>
                    <p>Health Issues (24h)</p>
                    <a href="addonmodules.php?module=zeeway&action=health" class="btn btn-{$healthClass} btn-sm">
                        <i class="fa fa-heartbeat"></i> Monitor
                    </a>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="panel panel-warning">
                <div class="panel-body text-center">
                    <h2>{$stats.snippets_count}</h2>
                    <p>Smart Snippets</p>
                    <a href="addonmodules.php?module=zeeway&action=snippets" class="btn btn-warning btn-sm">Manage</a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-6">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>Quick Actions</h4>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-6">
                            <button type="button" class="btn btn-primary btn-block" onclick="runHealthChecks()">
                                <i class="fa fa-heartbeat"></i> Run Health Checks
                            </button>
                        </div>
                        <div class="col-md-6">
                            <button type="button" class="btn btn-success btn-block" onclick="fetchPrices()">
                                <i class="fa fa-download"></i> Fetch Latest Prices
                            </button>
                        </div>
                    </div>
                    <div class="row" style="margin-top: 10px;">
                        <div class="col-md-6">
                            <button type="button" class="btn btn-warning btn-block" onclick="checkBackups()">
                                <i class="fa fa-shield"></i> Check Backup Status
                            </button>
                        </div>
                        <div class="col-md-6">
                            <button type="button" class="btn btn-info btn-block" onclick="checkSecrets()">
                                <i class="fa fa-key"></i> Check Secret Rotations
                            </button>
                        </div>
                    </div>
                    <div class="row" style="margin-top: 10px;">
                        <div class="col-md-12">
                            <a href="addonmodules.php?module=zeeway&action=permissions" class="btn btn-warning btn-block">
                                <i class="fa fa-lock"></i> Manage Admin Permissions
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>System Health Overview</h4>
                </div>
                <div class="panel-body">
                    <canvas id="healthOverviewChart" width="400" height="200"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>Recent Activity</h4>
                    <div class="pull-right">
                        <small>Last 24 hours</small>
                    </div>
                    <div class="clearfix"></div>
                </div>
                <div class="panel-body">
                    <div id="recent-activity">
                        Loading recent activity...
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <h1>Dashboard Template Loaded</h1>
    <pre>{$stats|@print_r}</pre>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
{literal}
$(document).ready(function() {
    loadRecentActivity();
    loadHealthOverview();
});

function runHealthChecks() {
    showLoading('Running health checks...');
    
    $.post('addonmodules.php?module=zeeway&action=ajax&method=run_all_health_checks', function(data) {
        hideLoading();
        if (data.success) {
            alert('Health checks completed successfully!');
            loadHealthOverview();
        } else {
            alert('Health checks failed: ' + data.error);
        }
    });
}

function fetchPrices() {
    showLoading('Fetching latest prices from LogicBoxes...');
    
    $.post('addonmodules.php?module=zeeway&action=ajax&method=fetch_all_prices', function(data) {
        hideLoading();
        if (data.success) {
            alert('Price fetch completed! Updated ' + data.updated_count + ' price entries.');
        } else {
            alert('Price fetch failed: ' + data.error);
        }
    });
}

function checkBackups() {
    showLoading('Checking backup status for all services...');
    
    $.post('addonmodules.php?module=zeeway&action=ajax&method=check_all_backups', function(data) {
        hideLoading();
        if (data.success) {
            alert('Backup check completed! Found ' + data.needs_backup + ' services needing backup protection.');
        } else {
            alert('Backup check failed: ' + data.error);
        }
    });
}

function checkSecrets() {
    showLoading('Checking secret rotation status...');
    
    $.post('addonmodules.php?module=zeeway&action=ajax&method=check_secret_rotations', function(data) {
        hideLoading();
        if (data.success) {
            if (data.needs_rotation > 0) {
                alert('Found ' + data.needs_rotation + ' secrets that need rotation. Check the Secrets section for details.');
            } else {
                alert('All secrets are up to date!');
            }
        } else {
            alert('Secret check failed: ' + data.error);
        }
    });
}

function loadRecentActivity() {
    $.get('addonmodules.php?module=zeeway&action=ajax&method=get_recent_activity', function(data) {
        if (data.success) {
            var html = '';
            if (data.activities.length > 0) {
                html = '<div class="table-responsive"><table class="table table-sm">';
                html += '<thead><tr><th>Time</th><th>Activity</th><th>Admin</th><th>Status</th></tr></thead><tbody>';
                
                $.each(data.activities, function(i, activity) {
                    var statusClass = activity.status === 'success' ? 'success' : (activity.status === 'warning' ? 'warning' : 'danger');
                    html += '<tr>';
                    html += '<td>' + activity.time + '</td>';
                    html += '<td>' + activity.description + '</td>';
                    html += '<td>' + activity.admin + '</td>';
                    html += '<td><span class="label label-' + statusClass + '">' + activity.status + '</span></td>';
                    html += '</tr>';
                });
                
                html += '</tbody></table></div>';
            } else {
                html = '<p class="text-muted">No recent activity found.</p>';
            }
            
            $('#recent-activity').html(html);
        } else {
            $('#recent-activity').html('<div class="alert alert-warning">Failed to load recent activity</div>');
        }
    });
}

function loadHealthOverview() {
    $.get('addonmodules.php?module=zeeway&action=ajax&method=get_health_overview', function(data) {
        if (data.success) {
            renderHealthChart(data.chart_data);
        }
    });
}

function renderHealthChart(chartData) {
    var ctx = document.getElementById('healthOverviewChart').getContext('2d');
    
    var chart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Healthy', 'Warning', 'Failed'],
            datasets: [{
                data: [chartData.healthy, chartData.warning, chartData.failed],
                backgroundColor: ['#5cb85c', '#f0ad4e', '#d9534f'],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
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
