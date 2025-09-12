{* ZeeWay Licensing Dashboard Overview Template *}

<div class="zeeway-dashboard">
    <div class="page-header">
        <h1>
            <i class="fas fa-shield-alt"></i>
            ZeeWay Licensing Dashboard
            <small>Real-time license monitoring and management</small>
        </h1>
    </div>

    {if $error}
        <div class="alert alert-danger" role="alert">
            <i class="fas fa-exclamation-triangle"></i>
            <strong>Error:</strong> {$error}
        </div>
    {/if}

    {* Quick Stats Bar *}
    <div class="row dashboard-stats">
        <div class="col-md-3">
            <div class="stat-box stat-success">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-number">{$quick_stats.total_services|default:0}</div>
                    <div class="stat-label">Total Services</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-box stat-primary">
                <div class="stat-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-number">{$quick_stats.healthy_percentage|default:0}%</div>
                    <div class="stat-label">Healthy Services</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-box stat-warning">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-number">{$quick_stats.services_in_grace|default:0}</div>
                    <div class="stat-label">Grace Period</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-box stat-danger">
                <div class="stat-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-number">{$quick_stats.critical_issues|default:0}</div>
                    <div class="stat-label">Critical Issues</div>
                </div>
            </div>
        </div>
    </div>

    {* Dashboard Widgets Grid *}
    <div class="row dashboard-widgets">
        <div class="col-md-6">
            {* Status Summary Widget *}
            <div class="widget-container" id="status-summary-widget">
                <div class="widget-header">
                    <h3>
                        <i class="fas fa-tachometer-alt"></i>
                        License Status Summary
                    </h3>
                    <div class="widget-controls">
                        <button class="btn btn-sm btn-default refresh-widget" data-widget="status-summary">
                            <i class="fas fa-sync-alt"></i>
                        </button>
                        <button class="btn btn-sm btn-default minimize-widget">
                            <i class="fas fa-minus"></i>
                        </button>
                    </div>
                </div>
                <div class="widget-content">
                    {include file="admin/dashboard/widgets/status_summary.tpl"}
                </div>
            </div>
        </div>

        <div class="col-md-6">
            {* Critical Alerts Widget *}
            <div class="widget-container" id="critical-alerts-widget">
                <div class="widget-header">
                    <h3>
                        <i class="fas fa-exclamation-circle"></i>
                        Critical Alerts
                    </h3>
                    <div class="widget-controls">
                        <button class="btn btn-sm btn-default refresh-widget" data-widget="critical-alerts">
                            <i class="fas fa-sync-alt"></i>
                        </button>
                        <button class="btn btn-sm btn-default minimize-widget">
                            <i class="fas fa-minus"></i>
                        </button>
                    </div>
                </div>
                <div class="widget-content">
                    {include file="admin/dashboard/widgets/critical_alerts.tpl"}
                </div>
            </div>
        </div>
    </div>

    <div class="row dashboard-widgets">
        <div class="col-md-8">
            {* Recent Validations Widget *}
            <div class="widget-container" id="recent-validations-widget">
                <div class="widget-header">
                    <h3>
                        <i class="fas fa-history"></i>
                        Recent Validations
                    </h3>
                    <div class="widget-controls">
                        <button class="btn btn-sm btn-default refresh-widget" data-widget="recent-validations">
                            <i class="fas fa-sync-alt"></i>
                        </button>
                        <button class="btn btn-sm btn-default minimize-widget">
                            <i class="fas fa-minus"></i>
                        </button>
                    </div>
                </div>
                <div class="widget-content">
                    {include file="admin/dashboard/widgets/recent_validations.tpl"}
                </div>
            </div>
        </div>

        <div class="col-md-4">
            {* Performance Metrics Widget *}
            <div class="widget-container" id="performance-metrics-widget">
                <div class="widget-header">
                    <h3>
                        <i class="fas fa-chart-bar"></i>
                        Performance
                    </h3>
                    <div class="widget-controls">
                        <button class="btn btn-sm btn-default refresh-widget" data-widget="performance-metrics">
                            <i class="fas fa-sync-alt"></i>
                        </button>
                        <button class="btn btn-sm btn-default minimize-widget">
                            <i class="fas fa-minus"></i>
                        </button>
                    </div>
                </div>
                <div class="widget-content">
                    {include file="admin/dashboard/widgets/performance_metrics.tpl"}
                </div>
            </div>
        </div>
    </div>

    <div class="row dashboard-widgets">
        <div class="col-md-6">
            {* Quick Actions Widget *}
            <div class="widget-container" id="quick-actions-widget">
                <div class="widget-header">
                    <h3>
                        <i class="fas fa-bolt"></i>
                        Quick Actions
                    </h3>
                </div>
                <div class="widget-content">
                    {include file="admin/dashboard/widgets/quick_actions.tpl"}
                </div>
            </div>
        </div>

        <div class="col-md-6">
            {* Server Information Widget *}
            <div class="widget-container" id="server-info-widget">
                <div class="widget-header">
                    <h3>
                        <i class="fas fa-server"></i>
                        System Information
                    </h3>
                    <div class="widget-controls">
                        <button class="btn btn-sm btn-default refresh-widget" data-widget="server-info">
                            <i class="fas fa-sync-alt"></i>
                        </button>
                        <button class="btn btn-sm btn-default minimize-widget">
                            <i class="fas fa-minus"></i>
                        </button>
                    </div>
                </div>
                <div class="widget-content">
                    {include file="admin/dashboard/widgets/server_info.tpl"}
                </div>
            </div>
        </div>
    </div>

    {* Auto-refresh indicator *}
    <div class="dashboard-status">
        <div class="auto-refresh-indicator">
            <i class="fas fa-circle text-success"></i>
            <span>Auto-refresh enabled</span>
            <small class="text-muted">(every 30 seconds)</small>
        </div>
        <div class="last-updated">
            Last updated: <span id="last-updated-time">{$smarty.now|date_format:"%Y-%m-%d %H:%M:%S"}</span>
        </div>
    </div>
</div>

{* Dashboard JavaScript *}
{$jsConfig}
<script src="{$module_url}/assets/js/admin/dashboard.js?v={$smarty.now}"></script>
<script>
// Initialize dashboard with validation-focused functionality
$(document).ready(function() {
    if (typeof ZeeWayDashboard !== 'undefined') {
        window.zeewayDashboard = ZeeWayDashboard;
        ZeeWayDashboard.init();
    }
});
</script>

{* Dashboard Styles *}
<style>
.zeeway-dashboard {
    margin: 20px 0;
}

.dashboard-stats {
    margin-bottom: 30px;
}

.stat-box {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 20px;
    display: flex;
    align-items: center;
    margin-bottom: 15px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
}

.stat-box:hover {
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
    transform: translateY(-1px);
}

.stat-icon {
    font-size: 2.5rem;
    margin-right: 20px;
    opacity: 0.8;
}

.stat-success .stat-icon { color: #5cb85c; }
.stat-primary .stat-icon { color: #337ab7; }
.stat-warning .stat-icon { color: #f0ad4e; }
.stat-danger .stat-icon { color: #d9534f; }

.stat-content {
    flex: 1;
}

.stat-number {
    font-size: 2.2rem;
    font-weight: bold;
    line-height: 1;
    margin-bottom: 5px;
}

.stat-label {
    color: #666;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.widget-container {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 4px;
    margin-bottom: 20px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.widget-header {
    background: #f8f9fa;
    border-bottom: 1px solid #ddd;
    padding: 15px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.widget-header h3 {
    margin: 0;
    font-size: 1.1rem;
    color: #333;
}

.widget-header h3 i {
    margin-right: 8px;
    color: #666;
}

.widget-controls {
    display: flex;
    gap: 5px;
}

.widget-content {
    padding: 20px;
    min-height: 200px;
}

.dashboard-status {
    background: #f8f9fa;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 15px 20px;
    margin-top: 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.auto-refresh-indicator {
    display: flex;
    align-items: center;
    gap: 8px;
}

.last-updated {
    color: #666;
    font-size: 0.9rem;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .dashboard-stats .col-md-3 {
        margin-bottom: 15px;
    }
    
    .stat-box {
        flex-direction: column;
        text-align: center;
    }
    
    .stat-icon {
        margin-right: 0;
        margin-bottom: 10px;
    }
    
    .dashboard-status {
        flex-direction: column;
        gap: 10px;
        text-align: center;
    }
}

/* Widget animations */
.widget-container.refreshing .widget-content {
    opacity: 0.6;
    position: relative;
}

.widget-container.refreshing .widget-content::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 20px;
    height: 20px;
    margin: -10px 0 0 -10px;
    border: 2px solid #ccc;
    border-top-color: #337ab7;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}
</style>
