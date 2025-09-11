<div class="alerts-history">
    <div class="page-header">
        <h2><i class="fa fa-bell-o"></i> Health Alerts History</h2>
        <p class="lead">View and manage historical health alerts and notifications</p>
    </div>
    
    <!-- Alert Summary -->
    <div class="row alert-summary">
        <div class="col-md-3">
            <div class="panel panel-primary">
                <div class="panel-body text-center">
                    <i class="fa fa-bell fa-2x text-primary"></i>
                    <h3 class="mt-2">{$alert_stats.total|default:0}</h3>
                    <p class="text-muted">Total Alerts</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="panel panel-danger">
                <div class="panel-body text-center">
                    <i class="fa fa-exclamation-triangle fa-2x text-danger"></i>
                    <h3 class="mt-2">{$alert_stats.critical|default:0}</h3>
                    <p class="text-muted">Critical Alerts</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="panel panel-warning">
                <div class="panel-body text-center">
                    <i class="fa fa-exclamation-circle fa-2x text-warning"></i>
                    <h3 class="mt-2">{$alert_stats.warnings|default:0}</h3>
                    <p class="text-muted">Warnings</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="panel panel-success">
                <div class="panel-body text-center">
                    <i class="fa fa-check-circle fa-2x text-success"></i>
                    <h3 class="mt-2">{$alert_stats.resolved|default:0}</h3>
                    <p class="text-muted">Resolved</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Filters and Actions -->
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <div class="row">
                        <div class="col-md-6">
                            <h4 class="panel-title">
                                <i class="fa fa-filter"></i> Alert Filters
                            </h4>
                        </div>
                        <div class="col-md-6 text-right">
                            <div class="btn-group" role="group">
                                <button type="button" class="btn btn-sm btn-danger" onclick="markAllRead()">
                                    <i class="fa fa-eye"></i> Mark All Read
                                </button>
                                <button type="button" class="btn btn-sm btn-warning" onclick="exportAlerts()">
                                    <i class="fa fa-download"></i> Export
                                </button>
                                <button type="button" class="btn btn-sm btn-default" onclick="refreshAlerts()">
                                    <i class="fa fa-refresh"></i> Refresh
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="panel-body">
                    <form method="GET" action="?action=health_alerts" class="form-inline">
                        <div class="row">
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label class="sr-only" for="alert_status">Status</label>
                                    <select class="form-control" id="alert_status" name="status">
                                        <option value="">All Statuses</option>
                                        <option value="unread" {if $filters.status == 'unread'}selected{/if}>Unread</option>
                                        <option value="read" {if $filters.status == 'read'}selected{/if}>Read</option>
                                        <option value="resolved" {if $filters.status == 'resolved'}selected{/if}>Resolved</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label class="sr-only" for="alert_severity">Severity</label>
                                    <select class="form-control" id="alert_severity" name="severity">
                                        <option value="">All Severities</option>
                                        <option value="critical" {if $filters.severity == 'critical'}selected{/if}>Critical</option>
                                        <option value="warning" {if $filters.severity == 'warning'}selected{/if}>Warning</option>
                                        <option value="info" {if $filters.severity == 'info'}selected{/if}>Info</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label class="sr-only" for="alert_type">Type</label>
                                    <select class="form-control" id="alert_type" name="type">
                                        <option value="">All Types</option>
                                        <option value="lb_api" {if $filters.type == 'lb_api'}selected{/if}>LogicBoxes API</option>
                                        <option value="panel_sso" {if $filters.type == 'panel_sso'}selected{/if}>Panel SSO</option>
                                        <option value="wordpress" {if $filters.type == 'wordpress'}selected{/if}>WordPress</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label class="sr-only" for="date_range">Date Range</label>
                                    <select class="form-control" id="date_range" name="date_range">
                                        <option value="today" {if $filters.date_range == 'today'}selected{/if}>Today</option>
                                        <option value="yesterday" {if $filters.date_range == 'yesterday'}selected{/if}>Yesterday</option>
                                        <option value="week" {if $filters.date_range == 'week'}selected{/if}>Last Week</option>
                                        <option value="month" {if $filters.date_range == 'month' || !$filters.date_range}selected{/if}>Last Month</option>
                                        <option value="quarter" {if $filters.date_range == 'quarter'}selected{/if}>Last Quarter</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa fa-search"></i> Apply Filters
                                    </button>
                                    <a href="?action=health_alerts" class="btn btn-default">
                                        <i class="fa fa-times"></i> Clear
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Alert Timeline -->
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4 class="panel-title">
                        <i class="fa fa-timeline"></i> Alert Timeline
                        <span class="badge pull-right">{$alerts|@count} alerts</span>
                    </h4>
                </div>
                <div class="panel-body">
                    {if $alerts && count($alerts) > 0}
                        <div class="alert-timeline">
                            {foreach from=$alerts item=alert}
                                <div class="alert-item {$alert.severity} {if !$alert.is_read}unread{/if}" data-alert-id="{$alert.id}">
                                    <div class="alert-icon">
                                        {if $alert.severity == 'critical'}
                                            <i class="fa fa-exclamation-triangle text-danger"></i>
                                        {elseif $alert.severity == 'warning'}
                                            <i class="fa fa-exclamation-circle text-warning"></i>
                                        {else}
                                            <i class="fa fa-info-circle text-info"></i>
                                        {/if}
                                    </div>
                                    <div class="alert-content">
                                        <div class="alert-header">
                                            <div class="alert-title">
                                                <h5>
                                                    {$alert.title}
                                                    {if !$alert.is_read}
                                                        <span class="label label-primary">New</span>
                                                    {/if}
                                                    {if $alert.is_resolved}
                                                        <span class="label label-success">Resolved</span>
                                                    {/if}
                                                </h5>
                                            </div>
                                            <div class="alert-meta">
                                                <small class="text-muted">
                                                    <i class="fa fa-clock-o"></i> {$alert.created_at|date_format:"%M %j, %Y %H:%i"}
                                                    <i class="fa fa-tag"></i> {$alert.type|ucfirst}
                                                    {if $alert.check_count > 1}
                                                        <i class="fa fa-repeat"></i> {$alert.check_count} occurrences
                                                    {/if}
                                                </small>
                                            </div>
                                        </div>
                                        <div class="alert-message">
                                            <p>{$alert.message}</p>
                                            {if $alert.details}
                                                <div class="alert-details">
                                                    <a href="#" class="btn btn-xs btn-link" onclick="toggleDetails({$alert.id})">
                                                        <i class="fa fa-plus"></i> Show Details
                                                    </a>
                                                    <div class="details-content" id="details-{$alert.id}" style="display: none;">
                                                        <pre class="code-block">{$alert.details}</pre>
                                                    </div>
                                                </div>
                                            {/if}
                                        </div>
                                        <div class="alert-actions">
                                            {if !$alert.is_read}
                                                <button type="button" class="btn btn-xs btn-default" onclick="markAsRead({$alert.id})">
                                                    <i class="fa fa-eye"></i> Mark Read
                                                </button>
                                            {/if}
                                            {if !$alert.is_resolved}
                                                <button type="button" class="btn btn-xs btn-success" onclick="markAsResolved({$alert.id})">
                                                    <i class="fa fa-check"></i> Mark Resolved
                                                </button>
                                            {/if}
                                            <button type="button" class="btn btn-xs btn-info" onclick="viewHealthCheck('{$alert.type}')">
                                                <i class="fa fa-search"></i> View Health Check
                                            </button>
                                            {if $alert.ticket_id}
                                                <a href="/admin/supporttickets.php?action=view&id={$alert.ticket_id}" 
                                                   class="btn btn-xs btn-primary" target="_blank">
                                                    <i class="fa fa-ticket"></i> View Ticket #{$alert.ticket_id}
                                                </a>
                                            {/if}
                                        </div>
                                    </div>
                                    <div class="alert-time">
                                        <span class="time-ago" data-time="{$alert.created_at}">
                                            {$alert.created_at|date_format:"%H:%i"}
                                        </span>
                                    </div>
                                </div>
                            {/foreach}
                        </div>
                        
                        <!-- Pagination -->
                        {if $pagination.total_pages > 1}
                            <div class="text-center">
                                <nav>
                                    <ul class="pagination">
                                        {if $pagination.current_page > 1}
                                            <li>
                                                <a href="?action=health_alerts&page={$pagination.current_page - 1}{if $query_string}&{$query_string}{/if}">
                                                    <i class="fa fa-chevron-left"></i>
                                                </a>
                                            </li>
                                        {/if}
                                        
                                        {for $page=1 to $pagination.total_pages}
                                            {if $page == $pagination.current_page}
                                                <li class="active"><span>{$page}</span></li>
                                            {else}
                                                <li>
                                                    <a href="?action=health_alerts&page={$page}{if $query_string}&{$query_string}{/if}">
                                                        {$page}
                                                    </a>
                                                </li>
                                            {/if}
                                        {/for}
                                        
                                        {if $pagination.current_page < $pagination.total_pages}
                                            <li>
                                                <a href="?action=health_alerts&page={$pagination.current_page + 1}{if $query_string}&{$query_string}{/if}">
                                                    <i class="fa fa-chevron-right"></i>
                                                </a>
                                            </li>
                                        {/if}
                                    </ul>
                                </nav>
                            </div>
                        {/if}
                        
                    {else}
                        <div class="empty-state text-center">
                            <i class="fa fa-bell-slash fa-3x text-muted"></i>
                            <h4>No Alerts Found</h4>
                            <p class="text-muted">
                                {if $filters.status || $filters.severity || $filters.type}
                                    No alerts match your current filters. Try adjusting the criteria above.
                                {else}
                                    No health alerts have been generated yet. This is good news!
                                {/if}
                            </p>
                            <a href="?action=health_dashboard" class="btn btn-primary">
                                <i class="fa fa-dashboard"></i> View Health Dashboard
                            </a>
                        </div>
                    {/if}
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function markAsRead(alertId) {
    $.post('?action=health_alerts', {
        'alert_action': 'mark_read',
        'alert_id': alertId,
        'csrf_token': '{$csrf_token}'
    }, function(response) {
        if (response.success) {
            $('[data-alert-id="' + alertId + '"]').removeClass('unread');
            $('[data-alert-id="' + alertId + '"] .label-primary').remove();
            $('[data-alert-id="' + alertId + '"] .btn:contains("Mark Read")').remove();
            showNotification('Alert marked as read', 'success');
        } else {
            showNotification('Failed to mark alert as read', 'error');
        }
    });
}

function markAsResolved(alertId) {
    if (confirm('Mark this alert as resolved? This action cannot be undone.')) {
        $.post('?action=health_alerts', {
            'alert_action': 'mark_resolved',
            'alert_id': alertId,
            'csrf_token': '{$csrf_token}'
        }, function(response) {
            if (response.success) {
                var alertItem = $('[data-alert-id="' + alertId + '"]');
                alertItem.find('.alert-title h5').append(' <span class="label label-success">Resolved</span>');
                alertItem.find('.btn:contains("Mark Resolved")').remove();
                showNotification('Alert marked as resolved', 'success');
            } else {
                showNotification('Failed to mark alert as resolved', 'error');
            }
        });
    }
}

function markAllRead() {
    if (confirm('Mark all visible alerts as read?')) {
        $.post('?action=health_alerts', {
            'alert_action': 'mark_all_read',
            'csrf_token': '{$csrf_token}'
        }, function(response) {
            if (response.success) {
                $('.alert-item.unread').removeClass('unread');
                $('.label-primary').remove();
                $('.btn:contains("Mark Read")').remove();
                showNotification('All alerts marked as read', 'success');
            } else {
                showNotification('Failed to mark alerts as read', 'error');
            }
        });
    }
}

function toggleDetails(alertId) {
    var detailsDiv = $('#details-' + alertId);
    var button = detailsDiv.prev('a');
    
    if (detailsDiv.is(':visible')) {
        detailsDiv.slideUp();
        button.html('<i class="fa fa-plus"></i> Show Details');
    } else {
        detailsDiv.slideDown();
        button.html('<i class="fa fa-minus"></i> Hide Details');
    }
}

function viewHealthCheck(type) {
    window.location.href = '?action=health_dashboard&highlight=' + type;
}

function exportAlerts() {
    window.location.href = '?action=health_alerts&export=csv';
}

function refreshAlerts() {
    window.location.reload();
}

function showNotification(message, type) {
    var alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
    var notification = $('<div class="alert ' + alertClass + ' alert-dismissible" role="alert">')
        .append('<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>')
        .append(message);
    
    $('.alerts-history').prepend(notification);
    
    setTimeout(function() {
        notification.fadeOut(function() {
            $(this).remove();
        });
    }, 3000);
}

// Update time-ago displays
setInterval(function() {
    $('.time-ago').each(function() {
        var time = $(this).data('time');
        // Update with relative time calculation
        // Implementation would calculate "5 minutes ago", etc.
    });
}, 60000);
</script>

<style>
.alerts-history .page-header {
    padding-bottom: 20px;
    margin-bottom: 30px;
    border-bottom: 1px solid #eee;
}

.alert-summary {
    margin-bottom: 30px;
}

.alert-summary .panel-body h3 {
    margin: 10px 0 5px 0;
    font-weight: bold;
}

.alert-timeline {
    position: relative;
}

.alert-timeline::before {
    content: '';
    position: absolute;
    left: 20px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: #ddd;
}

.alert-item {
    position: relative;
    display: flex;
    margin-bottom: 20px;
    padding: 15px;
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 4px;
    transition: all 0.2s;
}

.alert-item.unread {
    border-left: 4px solid #428bca;
    background-color: #f9f9f9;
}

.alert-item.critical {
    border-left-color: #d9534f;
}

.alert-item.warning {
    border-left-color: #f0ad4e;
}

.alert-item:hover {
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.alert-icon {
    width: 40px;
    flex-shrink: 0;
    text-align: center;
    padding-top: 5px;
}

.alert-content {
    flex-grow: 1;
    margin-left: 15px;
}

.alert-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 10px;
}

.alert-title h5 {
    margin: 0;
    font-size: 16px;
    font-weight: 600;
}

.alert-meta {
    text-align: right;
    white-space: nowrap;
}

.alert-meta i {
    margin: 0 3px 0 8px;
}

.alert-message {
    margin-bottom: 10px;
}

.alert-details {
    margin-top: 10px;
}

.details-content {
    margin-top: 8px;
    padding: 10px;
    background: #f8f8f8;
    border-radius: 3px;
}

.code-block {
    background: #f5f5f5;
    border: 1px solid #ddd;
    padding: 8px;
    border-radius: 3px;
    font-size: 12px;
    max-height: 200px;
    overflow-y: auto;
}

.alert-actions {
    margin-top: 10px;
}

.alert-actions .btn {
    margin-right: 5px;
    margin-bottom: 5px;
}

.alert-time {
    width: 60px;
    flex-shrink: 0;
    text-align: right;
    padding-top: 5px;
}

.time-ago {
    font-size: 12px;
    color: #999;
    font-weight: 500;
}

.empty-state {
    padding: 60px 20px;
}

.empty-state i {
    margin-bottom: 20px;
}

.empty-state h4 {
    margin-bottom: 10px;
}

@media (max-width: 768px) {
    .alert-item {
        flex-direction: column;
    }
    
    .alert-content {
        margin-left: 0;
        margin-top: 10px;
    }
    
    .alert-header {
        flex-direction: column;
    }
    
    .alert-meta {
        text-align: left;
        margin-top: 5px;
    }
    
    .alert-time {
        width: auto;
        text-align: left;
        margin-top: 10px;
    }
    
    .alert-timeline::before {
        display: none;
    }
}
</style>
