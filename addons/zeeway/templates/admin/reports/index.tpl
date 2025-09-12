{* Reports Dashboard Template *}

<div class="zeeway-reports">
    {* Page Header *}
    <div class="zeeway-reports-page">
<body class="zeeway-reports-page">

<!-- Page Header -->
<div class="zeeway-page-header">
        <div class="header-content">
            <h1>
                <i class="fas fa-chart-line"></i> Validation Reports & Analytics
            </h1>
            <p class="header-description">
                Comprehensive validation reports and analytics for your ZeeWay license validation system.
            </p>
        </div>
        <div class="header-actions">
            <div class="btn-group">
                <button type="button" class="btn btn-primary dropdown-toggle" data-toggle="dropdown">
                    <i class="fas fa-download"></i> Export Reports <span class="caret"></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-right">
                    <li><a href="#" data-export="validation-pdf"><i class="fas fa-file-pdf"></i> Validation Report (PDF)</a></li>
                    <li><a href="#" data-export="performance-excel"><i class="fas fa-file-excel"></i> Performance Report (Excel)</a></li>
                    <li><a href="#" data-export="validation-csv"><i class="fas fa-file-csv"></i> Validation Data (CSV)</a></li>
                    <li role="separator" class="divider"></li>
                    <li><a href="#" data-export="all-data"><i class="fas fa-database"></i> Complete Data Export</a></li>
                </ul>
            </div>
            <button class="btn btn-info" id="scheduleReports">
                <i class="fas fa-clock"></i> Schedule Reports
            </button>
        </div>
    </div>

    {* Report Period Selector *}
    <div class="period-selector">
        <div class="period-form">
            <div class="form-group">
                <label for="reportPeriod">Report Period:</label>
                <select id="reportPeriod" class="form-control">
                    <option value="today">Today</option>
                    <option value="yesterday">Yesterday</option>
                    <option value="week" selected>This Week</option>
                    <option value="month">This Month</option>
                    <option value="quarter">This Quarter</option>
                    <option value="year">This Year</option>
                    <option value="custom">Custom Range</option>
                </select>
            </div>
            
            <div class="form-group custom-range" style="display: none;">
                <label>Custom Date Range:</label>
                <div class="input-group">
                    <input type="date" id="startDate" class="form-control">
                    <span class="input-group-addon">to</span>
                    <input type="date" id="endDate" class="form-control">
                </div>
            </div>
            
            <div class="form-group">
                <button class="btn btn-primary" id="generateReports">
                    <i class="fas fa-chart-bar"></i> Generate Reports
                </button>
            </div>
        </div>
    </div>

    {* Summary Cards *}
    <div class="summary-cards">
        <div class="row">
            <div class="col-md-3">
                <div class="summary-card revenue">
                    <div class="card-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="card-content">
                        <div class="card-value">{$summary.total_validations|number_format}</div>
                        <div class="card-label">Total Validations</div>
                        <div class="card-change {if $summary.validations_change >= 0}positive{else}negative{/if}">
                            <i class="fas fa-arrow-{if $summary.validations_change >= 0}up{else}down{/if}"></i>
                            {$summary.validations_change|abs}% vs last period
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="summary-card success-rate">
                    <div class="card-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="card-content">
                        <div class="card-value">{$summary.success_rate|number_format:1}%</div>
                        <div class="card-label">Success Rate</div>
                        <div class="card-change {if $summary.success_rate_change >= 0}positive{else}negative{/if}">
                            <i class="fas fa-arrow-{if $summary.success_rate_change >= 0}up{else}down{/if}"></i>
                            {$summary.success_rate_change|abs}% vs last period
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="summary-card failed-validations">
                    <div class="card-icon">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="card-content">
                        <div class="card-value">{$summary.failed_validations|number_format}</div>
                        <div class="card-label">Failed Validations</div>
                        <div class="card-change {if $summary.failed_validations_change <= 0}positive{else}negative{/if}">
                            <i class="fas fa-arrow-{if $summary.failed_validations_change <= 0}down{else}up{/if}"></i>
                            {$summary.failed_validations_change|abs}% vs last period
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="summary-card performance">
                    <div class="card-icon">
                        <i class="fas fa-tachometer-alt"></i>
                    </div>
                    <div class="card-content">
                        <div class="card-value">{$summary.avg_response_time}ms</div>
                        <div class="card-label">Avg Response</div>
                        <div class="card-change {if $summary.performance_change <= 0}positive{else}negative{/if}">
                            <i class="fas fa-arrow-{if $summary.performance_change <= 0}down{else}up{/if}"></i>
                            {$summary.performance_change|abs}% vs last period
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {* Main Reports Grid *}
    <div class="reports-grid">
        <div class="row">
            {* Revenue Trends Chart *}
            <div class="col-md-8">
                <div class="report-card">
                    <div class="card-header">
                        <h3><i class="fas fa-chart-line"></i> Revenue Trends</h3>
                        <div class="card-actions">
                            <div class="btn-group btn-group-xs">
                                <button class="btn btn-default active" data-period="daily">Daily</button>
                                <button class="btn btn-default" data-period="weekly">Weekly</button>
                                <button class="btn btn-default" data-period="monthly">Monthly</button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="revenueChart" width="800" height="300"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            {* Service Type Distribution *}
            <div class="col-md-4">
                <div class="report-card">
                    <div class="card-header">
                        <h3><i class="fas fa-chart-pie"></i> Service Distribution</h3>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="serviceDistributionChart" width="400" height="300"></canvas>
                        </div>
                        <div class="service-legend">
                            {foreach $service_distribution as $service}
                                <div class="legend-item">
                                    <span class="legend-color" style="background-color: {$service.color}"></span>
                                    <span class="legend-label">{$service.name}</span>
                                    <span class="legend-value">{$service.percentage}%</span>
                                </div>
                            {/foreach}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            {* License Status Overview *}
            <div class="col-md-6">
                <div class="report-card">
                    <div class="card-header">
                        <h3><i class="fas fa-chart-bar"></i> License Status Overview</h3>
                    </div>
                    <div class="card-body">
                        <div class="status-overview">
                            {foreach $license_status_data as $status}
                                <div class="status-row">
                                    <div class="status-info">
                                        <span class="status-icon status-{$status.key}">
                                            {if $status.key == 'active'}
                                                <i class="fas fa-check-circle"></i>
                                            {elseif $status.key == 'suspended'}
                                                <i class="fas fa-pause-circle"></i>
                                            {elseif $status.key == 'expired'}
                                                <i class="fas fa-times-circle"></i>
                                            {else}
                                                <i class="fas fa-clock"></i>
                                            {/if}
                                        </span>
                                        <span class="status-label">{$status.label}</span>
                                    </div>
                                    <div class="status-metrics">
                                        <div class="status-count">{$status.count}</div>
                                        <div class="status-percentage">{$status.percentage}%</div>
                                    </div>
                                    <div class="status-bar">
                                        <div class="progress">
                                            <div class="progress-bar status-{$status.key}" 
                                                 style="width: {$status.percentage}%"></div>
                                        </div>
                                    </div>
                                </div>
                            {/foreach}
                        </div>
                    </div>
                </div>
            </div>

            {* Performance Metrics *}
            <div class="col-md-6">
                <div class="report-card">
                    <div class="card-header">
                        <h3><i class="fas fa-tachometer-alt"></i> Performance Metrics</h3>
                    </div>
                    <div class="card-body">
                        <div class="performance-grid">
                            <div class="metric-item">
                                <div class="metric-icon">
                                    <i class="fas fa-check-double"></i>
                                </div>
                                <div class="metric-content">
                                    <div class="metric-value">{$performance.success_rate}%</div>
                                    <div class="metric-label">Success Rate</div>
                                    <div class="metric-trend {if $performance.success_rate_trend >= 0}positive{else}negative{/if}">
                                        {$performance.success_rate_trend|abs}% change
                                    </div>
                                </div>
                            </div>
                            
                            <div class="metric-item">
                                <div class="metric-icon">
                                    <i class="fas fa-clock"></i>
                                </div>
                                <div class="metric-content">
                                    <div class="metric-value">{$performance.avg_response_time}ms</div>
                                    <div class="metric-label">Avg Response Time</div>
                                    <div class="metric-trend {if $performance.response_time_trend <= 0}positive{else}negative{/if}">
                                        {$performance.response_time_trend|abs}ms change
                                    </div>
                                </div>
                            </div>
                            
                            <div class="metric-item">
                                <div class="metric-icon">
                                    <i class="fas fa-server"></i>
                                </div>
                                <div class="metric-content">
                                    <div class="metric-value">{$performance.server_uptime}%</div>
                                    <div class="metric-label">Server Uptime</div>
                                    <div class="metric-trend {if $performance.uptime_trend >= 0}positive{else}negative{/if}">
                                        {$performance.uptime_trend|abs}% change
                                    </div>
                                </div>
                            </div>
                            
                            <div class="metric-item">
                                <div class="metric-icon">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </div>
                                <div class="metric-content">
                                    <div class="metric-value">{$performance.error_rate}%</div>
                                    <div class="metric-label">Error Rate</div>
                                    <div class="metric-trend {if $performance.error_rate_trend <= 0}positive{else}negative{/if}">
                                        {$performance.error_rate_trend|abs}% change
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            {* Top Clients Table *}
            <div class="col-md-12">
                <div class="report-card">
                    <div class="card-header">
                        <h3><i class="fas fa-users"></i> Top Clients by License Count</h3>
                        <div class="card-actions">
                            <a href="addonmodules.php?module=zeeway&page=reports&type=clients" 
                               class="btn btn-xs btn-default">
                                <i class="fas fa-external-link-alt"></i> Full Report
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Client</th>
                                        <th>Active Licenses</th>
                                        <th>Total Revenue</th>
                                        <th>Success Rate</th>
                                        <th>Last Activity</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {foreach $top_clients as $client}
                                        <tr>
                                            <td>
                                                <div class="client-info">
                                                    <a href="clientssummary.php?userid={$client.id}" 
                                                       class="client-name" target="_blank">
                                                        {$client.name}
                                                    </a>
                                                    <div class="client-email">{$client.email}</div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="license-count">{$client.license_count}</span>
                                            </td>
                                            <td>
                                                <span class="revenue-amount">${$client.total_revenue|number_format:2}</span>
                                            </td>
                                            <td>
                                                <span class="success-rate {if $client.success_rate >= 95}text-success{elseif $client.success_rate >= 85}text-warning{else}text-danger{/if}">
                                                    {$client.success_rate}%
                                                </span>
                                            </td>
                                            <td>
                                                <span class="last-activity">{$client.last_activity|date_format:"%Y-%m-%d"}</span>
                                            </td>
                                            <td>
                                                <a href="addonmodules.php?module=zeeway&page=licenses&client_id={$client.id}" 
                                                   class="btn btn-xs btn-info" title="View Client Licenses">
                                                    <i class="fas fa-eye"></i>
                                                </a>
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
    </div>

    {* Quick Report Links *}
    <div class="quick-reports">
        <h3><i class="fas fa-bolt"></i> Quick Reports</h3>
        <div class="report-links">
            <a href="addonmodules.php?module=zeeway&page=reports&type=usage" class="report-link">
                <i class="fas fa-chart-area"></i>
                <span>Usage Reports</span>
            </a>
            <a href="addonmodules.php?module=zeeway&page=reports&type=revenue" class="report-link">
                <i class="fas fa-dollar-sign"></i>
                <span>Revenue Analysis</span>
            </a>
            <a href="addonmodules.php?module=zeeway&page=reports&type=performance" class="report-link">
                <i class="fas fa-tachometer-alt"></i>
                <span>Performance Reports</span>
            </a>
            <a href="addonmodules.php?module=zeeway&page=reports&type=clients" class="report-link">
                <i class="fas fa-users"></i>
                <span>Client Analysis</span>
            </a>
            <a href="addonmodules.php?module=zeeway&page=reports&type=servers" class="report-link">
                <i class="fas fa-server"></i>
                <span>Server Reports</span>
            </a>
            <a href="addonmodules.php?module=zeeway&page=reports&type=audit" class="report-link">
                <i class="fas fa-clipboard-list"></i>
                <span>Audit Logs</span>
            </a>
        </div>
    </div>
</div>

{* Include Chart.js and custom reports JavaScript *}
{$jsConfig}
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/moment@2.29.4/moment.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/daterangepicker@3.1.0/daterangepicker.min.js"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/daterangepicker@3.1.0/daterangepicker.css">
<link href="modules/addons/zeeway/assets/css/admin.css" rel="stylesheet">
<script src="modules/addons/zeeway/assets/js/admin/reports.js"></script>
