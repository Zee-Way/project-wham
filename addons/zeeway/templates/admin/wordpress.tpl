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
                <i class="fa fa-wordpress"></i> WordPress Connections
            </li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-md-12">
            <h2>WordPress Connections</h2>
            
            {if $smarty.session.zeeway_success}
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    {$smarty.session.zeeway_success}
                </div>
            {/if}
            
            {if $smarty.session.zeeway_error}
                <div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    {$smarty.session.zeeway_error}
                </div>
            {/if}
        </div>
    </div>
    
    <!-- Summary Statistics -->
    <div class="row">
        <div class="col-md-3">
            <div class="panel panel-primary">
                <div class="panel-body text-center">
                    <h3>{$stats.total_connections}</h3>
                    <p>Total Connections</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="panel panel-success">
                <div class="panel-body text-center">
                    <h3>{$stats.connected}</h3>
                    <p>Connected Sites</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="panel panel-warning">
                <div class="panel-body text-center">
                    <h3>{$stats.sites_needing_updates}</h3>
                    <p>Sites Needing Updates</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="panel panel-danger">
                <div class="panel-body text-center">
                    <h3>{$stats.total_vulnerabilities}</h3>
                    <p>Total Vulnerabilities</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- WordPress Connections Table -->
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>WordPress Site Connections</h4>
                </div>
                <div class="panel-body">
                    {if $connections|@count > 0}
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Site URL</th>
                                        <th>Service</th>
                                        <th>Status</th>
                                        <th>Health Score</th>
                                        <th>Updates</th>
                                        <th>Vulnerabilities</th>
                                        <th>Last Seen</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {foreach $connections as $connection}
                                        <tr>
                                            <td>
                                                <a href="{$connection->site_url}" target="_blank">
                                                    {$connection->site_url}
                                                </a>
                                                <br>
                                                <small class="text-muted">
                                                    {if $connection->auth_type == 'app_pass'}
                                                        <i class="fa fa-key"></i> App Password
                                                    {else}
                                                        <i class="fa fa-plug"></i> Connector
                                                    {/if}
                                                </small>
                                            </td>
                                            <td>
                                                <strong>#{$connection->service_id}</strong>
                                                {if $connection->service}
                                                    <br><small>{$connection->service->domain}</small>
                                                {/if}
                                            </td>
                                            <td>
                                                {if $connection->isConnected()}
                                                    <span class="label label-success">Connected</span>
                                                {elseif $connection->needsAuth()}
                                                    <span class="label label-warning">Needs Auth</span>
                                                {else}
                                                    <span class="label label-danger">Revoked</span>
                                                {/if}
                                            </td>
                                            <td>
                                                {if $connection->latestMetrics}
                                                    {assign var="score" value=$connection->latestMetrics->getSecurityScore()}
                                                    <span class="health-score {if $score >= 80}text-success{elseif $score >= 60}text-warning{else}text-danger{/if}">
                                                        {$score}/100
                                                    </span>
                                                    <br>
                                                    <small class="{if $connection->latestMetrics->getHealthStatus() == 'healthy'}text-success{elseif $connection->latestMetrics->getHealthStatus() == 'warning'}text-warning{else}text-danger{/if}">
                                                        {$connection->latestMetrics->getHealthStatus()|capitalize}
                                                    </small>
                                                {else}
                                                    <span class="text-muted">No data</span>
                                                {/if}
                                            </td>
                                            <td>
                                                {if $connection->latestMetrics}
                                                    {assign var="totalUpdates" value=$connection->latestMetrics->getTotalUpdates()}
                                                    {if $totalUpdates > 0}
                                                        <span class="badge badge-warning">{$totalUpdates}</span>
                                                        <br>
                                                        <small class="text-muted">
                                                            {if $connection->latestMetrics->updates_core > 0}Core: {$connection->latestMetrics->updates_core}{/if}
                                                            {if $connection->latestMetrics->updates_plugins > 0}<br>Plugins: {$connection->latestMetrics->updates_plugins}{/if}
                                                            {if $connection->latestMetrics->updates_themes > 0}<br>Themes: {$connection->latestMetrics->updates_themes}{/if}
                                                        </small>
                                                    {else}
                                                        <span class="text-success">Up to date</span>
                                                    {/if}
                                                {else}
                                                    <span class="text-muted">-</span>
                                                {/if}
                                            </td>
                                            <td>
                                                {if $connection->latestMetrics}
                                                    {if $connection->latestMetrics->vuln_count_high > 0}
                                                        <span class="badge badge-danger">{$connection->latestMetrics->vuln_count_high}</span>
                                                        <br><small class="text-danger">High Priority</small>
                                                    {else}
                                                        <span class="text-success">None</span>
                                                    {/if}
                                                {else}
                                                    <span class="text-muted">-</span>
                                                {/if}
                                            </td>
                                            <td>
                                                {if $connection->last_seen_at}
                                                    {$connection->getLastSeenAgo()}
                                                    <br>
                                                    <small class="text-muted">{$connection->last_seen_at|date_format:"%m/%d %H:%M"}</small>
                                                {else}
                                                    <span class="text-muted">Never</span>
                                                {/if}
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-xs">
                                                    <button type="button" class="btn btn-info" onclick="showWordPressModal({$connection->id})" title="View Details">
                                                        <i class="fa fa-eye"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-primary" onclick="refreshWordPressConnection({$connection->id})" title="Refresh Metrics">
                                                        <i class="fa fa-refresh"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-warning" onclick="createWordPressTicket({$connection->id})" title="Create Ticket">
                                                        <i class="fa fa-ticket"></i>
                                                    </button>
                                                    <a href="clientarea.php?action=productdetails&id={$connection->service_id}" class="btn btn-default" title="View Service">
                                                        <i class="fa fa-external-link"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    {/foreach}
                                </tbody>
                            </table>
                        </div>
                    {else}
                        <div class="text-center">
                            <i class="fab fa-wordpress fa-3x text-muted"></i>
                            <h4>No WordPress Connections</h4>
                            <p class="text-muted">WordPress connections will appear here once clients connect their sites.</p>
                        </div>
                    {/if}
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent WordPress Events -->
    {if $connections|@count > 0}
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4>Recent WordPress Events</h4>
                    </div>
                    <div class="panel-body">
                        <div class="recent-events">
                            {assign var="hasEvents" value=false}
                            {foreach $connections as $connection}
                                {if $connection->events}
                                    {foreach $connection->events->take(5) as $event}
                                        {assign var="hasEvents" value=true}
                                        <div class="event-item">
                                            <div class="row">
                                                <div class="col-md-1">
                                                    <i class="fa {$event->getEventIcon()}"></i>
                                                </div>
                                                <div class="col-md-6">
                                                    <strong>{$connection->site_url}</strong><br>
                                                    <small>{$event->getFormattedMessage()}</small>
                                                </div>
                                                <div class="col-md-3">
                                                    <span class="badge {$event->getSeverityBadgeClass()}">{$event->severity|upper}</span>
                                                </div>
                                                <div class="col-md-2">
                                                    <small class="text-muted">{$event->created_at|date_format:"%m/%d %H:%M"}</small>
                                                </div>
                                            </div>
                                        </div>
                                    {/foreach}
                                {/if}
                            {/foreach}
                            
                            {if !$hasEvents}
                                <p class="text-muted text-center">No recent events</p>
                            {/if}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    {/if}
</div>

{include file="./wordpress_modal.tpl"}

<style>
.health-score {
    font-size: 1.2em;
    font-weight: bold;
}

.event-item {
    padding: 10px 0;
    border-bottom: 1px solid #eee;
}

.event-item:last-child {
    border-bottom: none;
}

.badge-danger {
    background-color: #d9534f;
}

.badge-warning {
    background-color: #f0ad4e;
}

.badge-info {
    background-color: #5bc0de;
}
</style>

<script>
{literal}
// These functions are defined in wordpress_modal.tpl, but we can add quick actions here

function refreshWordPressConnection(connectionId) {
    $.ajax({
        url: 'addonmodules.php?module=zeeway&action=refresh_wp_connection',
        type: 'POST',
        data: { connection_id: connectionId },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert('Failed to refresh: ' + response.error);
            }
        }
    });
}

function createWordPressTicket(connectionId) {
    var subject = prompt('Enter ticket subject:', 'WordPress Site Issues');
    if (!subject) return;
    
    $.ajax({
        url: 'addonmodules.php?module=zeeway&action=create_wp_ticket',
        type: 'POST',
        data: { 
            connection_id: connectionId,
            subject: subject
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                alert('Support ticket created: #' + response.ticket_id);
            } else {
                alert('Failed to create ticket: ' + response.error);
            }
        }
    });
}
{/literal}
</script>