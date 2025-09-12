{* System Diagnostics Template *}

<div class="zeeway-diagnostics">
<div class="zeeway-diagnostics-page">
<body class="zeeway-diagnostics-page">

    {* Page Header *}
    <div class="page-header">
        <div class="header-content">
            <h1>
                <i class="fas fa-stethoscope"></i> System Diagnostics
            </h1>
            <p class="header-description">
                Comprehensive system health checks and diagnostic tools for the ZeeWay licensing system.
            </p>
        </div>
        <div class="header-actions">
            <button class="btn btn-primary" id="runFullDiagnostics">
                <i class="fas fa-play"></i> Run Full Diagnostics
            </button>
            <button class="btn btn-info" id="exportDiagnostics">
                <i class="fas fa-download"></i> Export Report
            </button>
            <button class="btn btn-success" id="refreshDiagnostics">
                <i class="fas fa-sync"></i> Refresh
            </button>
        </div>
    </div>

    {* System Status Overview *}
    <div class="status-overview">
        <div class="row">
            <div class="col-md-3">
                <div class="status-card overall {$system_status.overall.status}">
                    <div class="status-icon">
                        <i class="fas fa-{if $system_status.overall.status == 'healthy'}check-circle{elseif $system_status.overall.status == 'warning'}exclamation-triangle{else}times-circle{/if}"></i>
                    </div>
                    <div class="status-content">
                        <div class="status-title">Overall Health</div>
                        <div class="status-value">{$system_status.overall.label}</div>
                        <div class="status-score">{$system_status.overall.score}/100</div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="status-card database {$system_status.database.status}">
                    <div class="status-icon">
                        <i class="fas fa-database"></i>
                    </div>
                    <div class="status-content">
                        <div class="status-title">Database</div>
                        <div class="status-value">{$system_status.database.label}</div>
                        <div class="status-detail">{$system_status.database.response_time}ms</div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="status-card api {$system_status.api.status}">
                    <div class="status-icon">
                        <i class="fas fa-plug"></i>
                    </div>
                    <div class="status-content">
                        <div class="status-title">API Connection</div>
                        <div class="status-value">{$system_status.api.label}</div>
                        <div class="status-detail">{$system_status.api.response_time}ms</div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="status-card licensing {$system_status.licensing.status}">
                    <div class="status-icon">
                        <i class="fas fa-key"></i>
                    </div>
                    <div class="status-content">
                        <div class="status-title">License Service</div>
                        <div class="status-value">{$system_status.licensing.label}</div>
                        <div class="status-detail">{$system_status.licensing.active_licenses} active</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {* Diagnostic Sections *}
    <div class="diagnostics-container">
        <div class="row">
            {* Left Column - System Checks *}
            <div class="col-md-8">
                {* System Requirements Check *}
                <div class="diagnostic-card">
                    <div class="card-header">
                        <h3><i class="fas fa-server"></i> System Requirements</h3>
                        <div class="card-actions">
                            <button class="btn btn-xs btn-primary refresh-section" data-section="requirements">
                                <i class="fas fa-sync"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="requirements-list">
                            {foreach $requirements_check as $requirement}
                                <div class="requirement-item status-{$requirement.status}">
                                    <div class="requirement-icon">
                                        <i class="fas fa-{if $requirement.status == 'pass'}check{elseif $requirement.status == 'warning'}exclamation-triangle{else}times{/if}"></i>
                                    </div>
                                    <div class="requirement-content">
                                        <div class="requirement-name">{$requirement.name}</div>
                                        <div class="requirement-details">
                                            <span class="current-value">Current: {$requirement.current}</span>
                                            <span class="required-value">Required: {$requirement.required}</span>
                                        </div>
                                        {if $requirement.message}
                                            <div class="requirement-message">{$requirement.message}</div>
                                        {/if}
                                    </div>
                                </div>
                            {/foreach}
                        </div>
                    </div>
                </div>

                {* Database Health Check *}
                <div class="diagnostic-card">
                    <div class="card-header">
                        <h3><i class="fas fa-database"></i> Database Health</h3>
                        <div class="card-actions">
                            <button class="btn btn-xs btn-primary refresh-section" data-section="database">
                                <i class="fas fa-sync"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="database-metrics">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="metric-item">
                                        <label>Connection Status:</label>
                                        <span class="metric-value status-{$database_health.connection.status}">
                                            {$database_health.connection.label}
                                        </span>
                                    </div>
                                    
                                    <div class="metric-item">
                                        <label>Query Performance:</label>
                                        <span class="metric-value">
                                            {$database_health.query_time}ms avg
                                        </span>
                                    </div>
                                    
                                    <div class="metric-item">
                                        <label>Table Count:</label>
                                        <span class="metric-value">
                                            {$database_health.table_count} tables
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="metric-item">
                                        <label>Total Records:</label>
                                        <span class="metric-value">
                                            {$database_health.total_records|number_format}
                                        </span>
                                    </div>
                                    
                                    <div class="metric-item">
                                        <label>Database Size:</label>
                                        <span class="metric-value">
                                            {$database_health.size_mb}MB
                                        </span>
                                    </div>
                                    
                                    <div class="metric-item">
                                        <label>Last Backup:</label>
                                        <span class="metric-value">
                                            {if $database_health.last_backup}
                                                {$database_health.last_backup|date_format:"%Y-%m-%d %H:%M"}
                                            {else}
                                                Never
                                            {/if}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        {if $database_health.issues}
                            <div class="database-issues">
                                <h4>Issues Found:</h4>
                                <ul>
                                    {foreach $database_health.issues as $issue}
                                        <li class="issue-{$issue.severity}">{$issue.message}</li>
                                    {/foreach}
                                </ul>
                            </div>
                        {/if}
                    </div>
                </div>

                {* API Connectivity Check *}
                <div class="diagnostic-card">
                    <div class="card-header">
                        <h3><i class="fas fa-plug"></i> API Connectivity</h3>
                        <div class="card-actions">
                            <button class="btn btn-xs btn-primary refresh-section" data-section="api">
                                <i class="fas fa-sync"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="api-tests">
                            {foreach $api_connectivity as $endpoint}
                                <div class="api-test status-{$endpoint.status}">
                                    <div class="test-header">
                                        <div class="test-name">{$endpoint.name}</div>
                                        <div class="test-status">
                                            <i class="fas fa-{if $endpoint.status == 'success'}check{else}times{/if}"></i>
                                            {$endpoint.status_label}
                                        </div>
                                    </div>
                                    <div class="test-details">
                                        <div class="test-url">{$endpoint.url}</div>
                                        <div class="test-metrics">
                                            <span>Response: {$endpoint.response_time}ms</span>
                                            <span>Status: {$endpoint.http_status}</span>
                                            {if $endpoint.ssl_valid !== null}
                                                <span>SSL: {if $endpoint.ssl_valid}Valid{else}Invalid{/if}</span>
                                            {/if}
                                        </div>
                                        {if $endpoint.error}
                                            <div class="test-error">{$endpoint.error}</div>
                                        {/if}
                                    </div>
                                </div>
                            {/foreach}
                        </div>
                    </div>
                </div>

                {* License Validation Test *}
                <div class="diagnostic-card">
                    <div class="card-header">
                        <h3><i class="fas fa-key"></i> License Validation Test</h3>
                        <div class="card-actions">
                            <button class="btn btn-xs btn-primary refresh-section" data-section="validation">
                                <i class="fas fa-sync"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="validation-tests">
                            {if $validation_test.test_licenses}
                                {foreach $validation_test.test_licenses as $test}
                                    <div class="validation-result status-{$test.status}">
                                        <div class="result-header">
                                            <span class="license-code">{$test.license_code}</span>
                                            <span class="result-status">
                                                <i class="fas fa-{if $test.status == 'success'}check{else}times{/if}"></i>
                                                {$test.status_label}
                                            </span>
                                        </div>
                                        <div class="result-details">
                                            Response Time: {$test.response_time}ms |
                                            Server: {$test.server_ip} |
                                            Validation: {$test.validation_time|date_format:"%H:%M:%S"}
                                        </div>
                                        {if $test.error}
                                            <div class="result-error">{$test.error}</div>
                                        {/if}
                                    </div>
                                {/foreach}
                            {else}
                                <div class="no-test-licenses">
                                    <p>No test licenses available. Create some licenses to test validation.</p>
                                </div>
                            {/if}
                        </div>
                    </div>
                </div>
            </div>

            {* Right Column - Quick Actions and Info *}
            <div class="col-md-4">
                {* Quick Actions *}
                <div class="diagnostic-card">
                    <div class="card-header">
                        <h3><i class="fas fa-tools"></i> Quick Actions</h3>
                    </div>
                    <div class="card-body">
                        <div class="action-buttons">
                            <button class="btn btn-success btn-block" id="repairDatabase">
                                <i class="fas fa-wrench"></i> Repair Database
                            </button>
                            
                            <button class="btn btn-info btn-block" id="clearCache">
                                <i class="fas fa-broom"></i> Clear Cache
                            </button>
                            
                            <button class="btn btn-warning btn-block" id="resetConnections">
                                <i class="fas fa-plug"></i> Reset Connections
                            </button>
                            
                            <button class="btn btn-primary btn-block" id="testAllLicenses">
                                <i class="fas fa-check-double"></i> Test All Licenses
                            </button>
                            
                            <button class="btn btn-default btn-block" id="generateReport">
                                <i class="fas fa-file-alt"></i> Generate Report
                            </button>
                        </div>
                    </div>
                </div>

                {* System Information *}
                <div class="diagnostic-card">
                    <div class="card-header">
                        <h3><i class="fas fa-info-circle"></i> System Information</h3>
                    </div>
                    <div class="card-body">
                        <div class="system-info">
                            <div class="info-item">
                                <label>PHP Version:</label>
                                <span>{$system_info.php_version}</span>
                            </div>
                            
                            <div class="info-item">
                                <label>WHMCS Version:</label>
                                <span>{$system_info.whmcs_version}</span>
                            </div>
                            
                            <div class="info-item">
                                <label>Module Version:</label>
                                <span>{$system_info.module_version}</span>
                            </div>
                            
                            <div class="info-item">
                                <label>Server OS:</label>
                                <span>{$system_info.server_os}</span>
                            </div>
                            
                            <div class="info-item">
                                <label>Memory Usage:</label>
                                <span>{$system_info.memory_usage}MB / {$system_info.memory_limit}MB</span>
                            </div>
                            
                            <div class="info-item">
                                <label>Disk Space:</label>
                                <span>{$system_info.disk_usage}% used</span>
                            </div>
                            
                            <div class="info-item">
                                <label>Uptime:</label>
                                <span>{$system_info.uptime}</span>
                            </div>
                        </div>
                    </div>
                </div>

                {* Recent Logs *}
                <div class="diagnostic-card">
                    <div class="card-header">
                        <h3><i class="fas fa-list"></i> Recent Logs</h3>
                        <div class="card-actions">
                            <a href="addonmodules.php?module=zeeway&page=logs" class="btn btn-xs btn-default">
                                View All
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="recent-logs">
                            {if $recent_logs}
                                {foreach $recent_logs as $log}
                                    <div class="log-entry level-{$log.level}">
                                        <div class="log-time">{$log.created_at|date_format:"%H:%M:%S"}</div>
                                        <div class="log-level">{$log.level}</div>
                                        <div class="log-message">{$log.message|truncate:60}</div>
                                    </div>
                                {/foreach}
                            {else}
                                <div class="no-logs">
                                    <p>No recent log entries.</p>
                                </div>
                            {/if}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{* Test Progress Modal *}
<div class="modal fade" id="testProgressModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Running Diagnostics</h5>
            </div>
            <div class="modal-body">
                <div class="progress">
                    <div class="progress-bar progress-bar-striped active" role="progressbar" style="width: 0%">
                        <span class="sr-only">0% Complete</span>
                    </div>
                </div>
                <div class="test-status">
                    <p id="currentTest">Initializing diagnostics...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.zeeway-diagnostics {
    font-size: 0.9rem;
}

.status-overview {
    margin-bottom: 30px;
}

.status-card {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 6px;
    padding: 20px;
    text-align: center;
    border-left: 4px solid #ccc;
    transition: all 0.3s ease;
}

.status-card.healthy {
    border-left-color: #28a745;
}

.status-card.warning {
    border-left-color: #ffc107;
}

.status-card.critical {
    border-left-color: #dc3545;
}

.status-icon {
    font-size: 2rem;
    margin-bottom: 10px;
}

.status-card.healthy .status-icon {
    color: #28a745;
}

.status-card.warning .status-icon {
    color: #ffc107;
}

.status-card.critical .status-icon {
    color: #dc3545;
}

.status-title {
    font-weight: 600;
    margin-bottom: 5px;
}

.status-value {
    font-size: 1.1rem;
    font-weight: bold;
    margin-bottom: 5px;
}

.status-detail,
.status-score {
    font-size: 0.8rem;
    color: #666;
}

.diagnostic-card {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 6px;
    margin-bottom: 20px;
}

.card-header {
    padding: 15px 20px;
    border-bottom: 1px solid #ddd;
    background: #f8f9fa;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.card-header h3 {
    margin: 0;
    font-size: 1rem;
    color: #333;
}

.card-body {
    padding: 20px;
}

.requirement-item,
.api-test,
.validation-result {
    display: flex;
    align-items: flex-start;
    padding: 12px 0;
    border-bottom: 1px solid #f0f0f0;
}

.requirement-item:last-child,
.api-test:last-child,
.validation-result:last-child {
    border-bottom: none;
}

.requirement-icon,
.test-status .fas {
    margin-right: 12px;
    font-size: 1.1rem;
    margin-top: 2px;
}

.status-pass .requirement-icon,
.status-success .test-status .fas {
    color: #28a745;
}

.status-warning .requirement-icon {
    color: #ffc107;
}

.status-fail .requirement-icon,
.status-error .test-status .fas {
    color: #dc3545;
}

.requirement-content,
.test-details {
    flex: 1;
}

.requirement-details,
.test-metrics {
    font-size: 0.8rem;
    color: #666;
    margin-top: 4px;
}

.requirement-message,
.test-error,
.result-error {
    font-size: 0.8rem;
    color: #dc3545;
    margin-top: 4px;
    font-style: italic;
}

.metric-item {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid #f0f0f0;
}

.metric-item:last-child {
    border-bottom: none;
}

.metric-item label {
    font-weight: 600;
    margin: 0;
}

.action-buttons .btn {
    margin-bottom: 8px;
}

.system-info .info-item {
    display: flex;
    justify-content: space-between;
    padding: 6px 0;
    border-bottom: 1px solid #f0f0f0;
}

.system-info .info-item:last-child {
    border-bottom: none;
}

.system-info label {
    font-weight: 600;
    margin: 0;
}

.log-entry {
    display: flex;
    align-items: center;
    padding: 6px 0;
    border-bottom: 1px solid #f0f0f0;
    font-size: 0.8rem;
}

.log-entry:last-child {
    border-bottom: none;
}

.log-time {
    width: 60px;
    color: #666;
}

.log-level {
    width: 50px;
    font-weight: 600;
    text-transform: uppercase;
}

.log-message {
    flex: 1;
    margin-left: 10px;
}

.level-error .log-level {
    color: #dc3545;
}

.level-warning .log-level {
    color: #ffc107;
}

.level-info .log-level {
    color: #17a2b8;
}

/* Responsive */
@media (max-width: 768px) {
    .status-overview .col-md-3 {
        margin-bottom: 15px;
    }
    
    .requirement-item,
    .api-test {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .requirement-icon {
        margin-bottom: 8px;
    }
}
</style>

{* Include diagnostics JavaScript *}
{$jsConfig}
<link href="modules/addons/zeeway/assets/css/admin.css" rel="stylesheet">
<script src="modules/addons/zeeway/assets/js/admin/diagnostics.js"></script>
