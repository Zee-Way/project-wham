<div class="maintenance-window">
    <div class="page-header">
        <h2><i class="fa fa-wrench"></i> Maintenance Window Management</h2>
        <p class="lead">Schedule and manage maintenance windows to suppress health alerts</p>
    </div>
    
    <div class="row">
        <div class="col-md-8">
            
            <!-- Current Maintenance Status -->
            <div class="panel panel-{if $maintenance_status.active}warning{else}default{/if}">
                <div class="panel-heading">
                    <h4 class="panel-title">
                        <i class="fa fa-{if $maintenance_status.active}exclamation-triangle{else}check-circle{/if}"></i>
                        Current Status
                    </h4>
                </div>
                <div class="panel-body">
                    {if $maintenance_status.active}
                        <div class="maintenance-active">
                            <div class="alert alert-warning">
                                <h5><i class="fa fa-wrench"></i> Maintenance Window Active</h5>
                                <p>System is currently in maintenance mode. Health alerts are suppressed.</p>
                                
                                <div class="maintenance-details">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <strong>Started:</strong> {$maintenance_status.start_time|date_format:"%M %j, %Y %H:%i"}
                                        </div>
                                        <div class="col-md-6">
                                            <strong>Ends:</strong> {$maintenance_status.end_time|date_format:"%M %j, %Y %H:%i"}
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-12">
                                            <strong>Remaining:</strong> 
                                            <span class="time-remaining">{$maintenance_status.duration_remaining} hours</span>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="maintenance-actions mt-3">
                                    <form method="POST" action="?action=health_maintenance" style="display: inline;">
                                        <input type="hidden" name="csrf_token" value="{$csrf_token}">
                                        <input type="hidden" name="window_action" value="stop">
                                        <button type="submit" class="btn btn-danger" onclick="return confirm('Stop maintenance window early?')">
                                            <i class="fa fa-stop"></i> End Maintenance Window
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    {else}
                        <div class="maintenance-inactive">
                            <div class="alert alert-success">
                                <h5><i class="fa fa-check-circle"></i> Normal Operation</h5>
                                <p>No maintenance window is currently active. Health monitoring and alerting are fully operational.</p>
                            </div>
                        </div>
                    {/if}
                </div>
            </div>
            
            <!-- Schedule New Maintenance Window -->
            {if !$maintenance_status.active}
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h4 class="panel-title">
                        <i class="fa fa-calendar"></i> Schedule Maintenance Window
                    </h4>
                </div>
                <div class="panel-body">
                    <form method="POST" action="?action=health_maintenance">
                        <input type="hidden" name="csrf_token" value="{$csrf_token}">
                        <input type="hidden" name="window_action" value="start">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="start_time">Start Time</label>
                                    <input type="datetime-local" class="form-control" id="start_time" name="start_time" 
                                           value="{date('Y-m-d\TH:i')}" required>
                                    <small class="help-block">When the maintenance window should begin</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="duration_hours">Duration (Hours)</label>
                                    <select class="form-control" id="duration_hours" name="duration_hours" required>
                                        <option value="1">1 hour</option>
                                        <option value="2" selected>2 hours</option>
                                        <option value="4">4 hours</option>
                                        <option value="8">8 hours</option>
                                        <option value="12">12 hours</option>
                                        <option value="24">24 hours</option>
                                    </select>
                                    <small class="help-block">How long the maintenance window should last</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="maintenance_reason">Reason (Optional)</label>
                            <textarea class="form-control" id="maintenance_reason" name="maintenance_reason" 
                                      rows="2" placeholder="Describe the maintenance activity..."></textarea>
                            <small class="help-block">Optional description for logging purposes</small>
                        </div>
                        
                        <div class="checkbox">
                            <label>
                                <input type="checkbox" name="notify_team" value="1" checked>
                                <strong>Notify team members</strong> about the scheduled maintenance window
                            </label>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fa fa-info-circle"></i>
                            <strong>During Maintenance:</strong>
                            <ul class="mb-0">
                                <li>Health checks will continue to run normally</li>
                                <li>Alert notifications will be suppressed</li>
                                <li>No support tickets will be created for failures</li>
                                <li>The window will automatically expire after the specified duration</li>
                            </ul>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-calendar-plus"></i> Schedule Maintenance Window
                            </button>
                            <a href="?action=health_dashboard" class="btn btn-default">
                                <i class="fa fa-arrow-left"></i> Back to Dashboard
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            {/if}
            
            <!-- Recent Maintenance History -->
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4 class="panel-title">
                        <i class="fa fa-history"></i> Recent Maintenance History
                    </h4>
                </div>
                <div class="panel-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Start Time</th>
                                    <th>Duration</th>
                                    <th>Status</th>
                                    <th>Reason</th>
                                    <th>Created By</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Placeholder for maintenance history -->
                                <tr>
                                    <td colspan="5" class="text-center text-muted">
                                        <i class="fa fa-clock-o"></i> No recent maintenance windows
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
        </div>
        
        <div class="col-md-4">
            
            <!-- Quick Actions -->
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h4 class="panel-title">
                        <i class="fa fa-bolt"></i> Quick Actions
                    </h4>
                </div>
                <div class="panel-body">
                    {if $maintenance_status.active}
                        <div class="btn-group-vertical btn-block">
                            <form method="POST" action="?action=health_maintenance" style="width: 100%;">
                                <input type="hidden" name="csrf_token" value="{$csrf_token}">
                                <input type="hidden" name="window_action" value="stop">
                                <button type="submit" class="btn btn-danger btn-block" 
                                        onclick="return confirm('Stop maintenance window early?')">
                                    <i class="fa fa-stop"></i> End Maintenance Now
                                </button>
                            </form>
                            <a href="?action=health_dashboard" class="btn btn-default btn-block">
                                <i class="fa fa-dashboard"></i> View Dashboard
                            </a>
                        </div>
                    {else}
                        <div class="btn-group-vertical btn-block">
                            <button type="button" class="btn btn-warning btn-block" onclick="quickMaintenance(1)">
                                <i class="fa fa-clock-o"></i> 1 Hour Maintenance
                            </button>
                            <button type="button" class="btn btn-warning btn-block" onclick="quickMaintenance(2)">
                                <i class="fa fa-clock-o"></i> 2 Hour Maintenance
                            </button>
                            <button type="button" class="btn btn-warning btn-block" onclick="quickMaintenance(4)">
                                <i class="fa fa-clock-o"></i> 4 Hour Maintenance
                            </button>
                            <hr>
                            <a href="?action=health_dashboard" class="btn btn-default btn-block">
                                <i class="fa fa-dashboard"></i> View Dashboard
                            </a>
                        </div>
                    {/if}
                </div>
            </div>
            
            <!-- Maintenance Guidelines -->
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4 class="panel-title">
                        <i class="fa fa-book"></i> Maintenance Guidelines
                    </h4>
                </div>
                <div class="panel-body">
                    <div class="guidelines">
                        <div class="guideline">
                            <i class="fa fa-check-circle text-success"></i>
                            <span>Schedule maintenance during low-traffic periods</span>
                        </div>
                        <div class="guideline">
                            <i class="fa fa-clock-o text-info"></i>
                            <span>Plan for adequate duration to complete work</span>
                        </div>
                        <div class="guideline">
                            <i class="fa fa-bell text-warning"></i>
                            <span>Notify team members in advance when possible</span>
                        </div>
                        <div class="guideline">
                            <i class="fa fa-shield text-primary"></i>
                            <span>Monitor critical services manually during maintenance</span>
                        </div>
                        <div class="guideline">
                            <i class="fa fa-history text-muted"></i>
                            <span>Document maintenance activities for future reference</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Current System Status -->
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4 class="panel-title">
                        <i class="fa fa-heartbeat"></i> Current System Status
                    </h4>
                </div>
                <div class="panel-body">
                    <div class="system-status">
                        <div class="status-item">
                            <i class="fa fa-cloud text-success"></i>
                            <span>LogicBoxes API</span>
                            <span class="status-indicator">
                                <span class="label label-success">Online</span>
                            </span>
                        </div>
                        <div class="status-item">
                            <i class="fa fa-key text-success"></i>
                            <span>Panel SSO</span>
                            <span class="status-indicator">
                                <span class="label label-success">Online</span>
                            </span>
                        </div>
                        <div class="status-item">
                            <i class="fa fa-wordpress text-success"></i>
                            <span>WordPress Health</span>
                            <span class="status-indicator">
                                <span class="label label-success">Online</span>
                            </span>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="text-center">
                        <small class="text-muted">
                            Last updated: {date('M j, Y H:i')}
                        </small>
                    </div>
                </div>
            </div>
            
        </div>
    </div>
</div>

<script>
function quickMaintenance(hours) {
    if (confirm('Start a ' + hours + ' hour maintenance window immediately?')) {
        var form = $('<form method="POST" action="?action=health_maintenance">')
            .append('<input type="hidden" name="csrf_token" value="{$csrf_token}">')
            .append('<input type="hidden" name="window_action" value="start">')
            .append('<input type="hidden" name="start_time" value="' + new Date().toISOString().slice(0, 16) + '">')
            .append('<input type="hidden" name="duration_hours" value="' + hours + '">')
            .append('<input type="hidden" name="maintenance_reason" value="Quick maintenance window (' + hours + 'h)")');
        
        $('body').append(form);
        form.submit();
    }
}

{if $maintenance_status.active}
// Update remaining time countdown
setInterval(function() {
    // This would update the remaining time display
    // Implementation would calculate remaining time from server data
}, 60000); // Update every minute
{/if}
</script>

<style>
.maintenance-window .page-header {
    padding-bottom: 20px;
    margin-bottom: 30px;
    border-bottom: 1px solid #eee;
}

.maintenance-details {
    margin-top: 15px;
}

.maintenance-details .row {
    margin-bottom: 8px;
}

.maintenance-actions {
    margin-top: 15px;
    padding-top: 15px;
    border-top: 1px solid #ddd;
}

.time-remaining {
    font-weight: bold;
    color: #f0ad4e;
}

.form-actions {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}

.guidelines {
    display: flex;
    flex-direction: column;
}

.guideline {
    display: flex;
    align-items: flex-start;
    margin-bottom: 12px;
    font-size: 13px;
}

.guideline i {
    margin-right: 8px;
    margin-top: 2px;
    width: 16px;
    flex-shrink: 0;
}

.system-status .status-item {
    display: flex;
    align-items: center;
    padding: 8px 0;
    border-bottom: 1px solid #f5f5f5;
}

.system-status .status-item:last-child {
    border-bottom: none;
}

.system-status .status-item i {
    margin-right: 10px;
    width: 20px;
}

.system-status .status-item span:first-of-type {
    flex-grow: 1;
}

.status-indicator {
    margin-left: auto;
}

@media (max-width: 768px) {
    .maintenance-window .col-md-4 {
        margin-top: 30px;
    }
    
    .btn-group-vertical .btn {
        margin-bottom: 5px;
    }
    
    .system-status .status-item {
        flex-wrap: wrap;
    }
}
</style>
