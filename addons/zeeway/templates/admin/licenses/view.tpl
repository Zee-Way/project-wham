{* License Details View Template *}

<div class="zeeway-license-details">
    {* Page Header *}
    <div class="page-header">
        <div class="header-content">
            <h1>
                <i class="fas fa-key"></i> License Details
            </h1>
            <p class="header-description">
                Comprehensive view of license: <code>{$license.license_code}</code>
            </p>
        </div>
        <div class="header-actions">
            <a href="addonmodules.php?module=zeeway&page=licenses" class="btn btn-default">
                <i class="fas fa-arrow-left"></i> Back to Licenses
            </a>
            <a href="addonmodules.php?module=zeeway&page=licenses&action=edit&id={$license.id}" 
               class="btn btn-primary">
                <i class="fas fa-edit"></i> Edit License
            </a>
            <div class="btn-group">
                <button type="button" class="btn btn-info dropdown-toggle" data-toggle="dropdown">
                    <i class="fas fa-cogs"></i> Actions <span class="caret"></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-right">
                    <li><a href="#" id="validateLicense"><i class="fas fa-check"></i> Validate Now</a></li>
                    <li><a href="#" id="renewLicense"><i class="fas fa-calendar-plus"></i> Renew License</a></li>
                    <li><a href="#" id="duplicateLicense"><i class="fas fa-copy"></i> Duplicate</a></li>
                    <li role="separator" class="divider"></li>
                    {if $license.status == 'active'}
                        <li><a href="#" id="suspendLicense"><i class="fas fa-pause"></i> Suspend</a></li>
                    {elseif $license.status == 'suspended'}
                        <li><a href="#" id="activateLicense"><i class="fas fa-play"></i> Activate</a></li>
                    {/if}
                    <li role="separator" class="divider"></li>
                    <li><a href="#" id="deleteLicense" class="text-danger"><i class="fas fa-trash"></i> Delete</a></li>
                </ul>
            </div>
        </div>
    </div>

    {* Status Alert *}
    {if $license.status == 'expired'}
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle"></i>
            <strong>License Expired:</strong> This license expired on {$license.expires_at|date_format:"%B %d, %Y at %H:%M"}.
        </div>
    {elseif $license.status == 'suspended'}
        <div class="alert alert-warning">
            <i class="fas fa-pause-circle"></i>
            <strong>License Suspended:</strong> This license is currently suspended and not functional.
        </div>
    {elseif $license.expires_soon}
        <div class="alert alert-warning">
            <i class="fas fa-clock"></i>
            <strong>Expiring Soon:</strong> This license will expire in {$license.expires_in}.
        </div>
    {/if}

    <div class="details-container">
        <div class="row">
            {* Left Column - Primary Information *}
            <div class="col-md-8">
                {* Basic Information Card *}
                <div class="info-card">
                    <div class="card-header">
                        <h3><i class="fas fa-info-circle"></i> Basic Information</h3>
                    </div>
                    <div class="card-body">
                        <div class="info-grid">
                            <div class="info-item">
                                <label>License Code:</label>
                                <div class="info-value">
                                    <code class="license-code">{$license.license_code}</code>
                                    <button class="btn btn-xs btn-default copy-btn" 
                                            data-clipboard-text="{$license.license_code}" 
                                            title="Copy to clipboard">
                                        <i class="fas fa-copy"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="info-item">
                                <label>Service Type:</label>
                                <div class="info-value">
                                    <span class="service-type">{$license.service_type}</span>
                                    {if $license.service_version}
                                        <span class="service-version">v{$license.service_version}</span>
                                    {/if}
                                </div>
                            </div>
                            
                            <div class="info-item">
                                <label>Status:</label>
                                <div class="info-value">
                                    <span class="status-badge status-{$license.status}">
                                        {if $license.status == 'active'}
                                            <i class="fas fa-check-circle"></i> Active
                                        {elseif $license.status == 'suspended'}
                                            <i class="fas fa-pause-circle"></i> Suspended
                                        {elseif $license.status == 'expired'}
                                            <i class="fas fa-times-circle"></i> Expired
                                        {elseif $license.status == 'pending'}
                                            <i class="fas fa-clock"></i> Pending
                                        {/if}
                                    </span>
                                </div>
                            </div>
                            
                            <div class="info-item">
                                <label>Client:</label>
                                <div class="info-value">
                                    <a href="clientssummary.php?userid={$license.client_id}" 
                                       class="client-link" target="_blank">
                                        {$license.client_name}
                                    </a>
                                    <div class="client-email">{$license.client_email}</div>
                                </div>
                            </div>
                            
                            <div class="info-item">
                                <label>Created:</label>
                                <div class="info-value">
                                    {$license.created_at|date_format:"%B %d, %Y at %H:%M"}
                                    <div class="time-ago">({$license.created_ago})</div>
                                </div>
                            </div>
                            
                            <div class="info-item">
                                <label>Expires:</label>
                                <div class="info-value">
                                    {if $license.expires_at}
                                        {$license.expires_at|date_format:"%B %d, %Y at %H:%M"}
                                        <div class="expiry-countdown {if $license.expires_soon}expiring-soon{/if}">
                                            ({$license.expires_in})
                                        </div>
                                    {else}
                                        <span class="text-muted">Never (Permanent)</span>
                                    {/if}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {* Server Configuration Card *}
                <div class="info-card">
                    <div class="card-header">
                        <h3><i class="fas fa-server"></i> Server Configuration</h3>
                    </div>
                    <div class="card-body">
                        <div class="info-grid">
                            <div class="info-item">
                                <label>Server IP:</label>
                                <div class="info-value">
                                    <code class="server-ip">{$license.server_ip}</code>
                                    <button class="btn btn-xs btn-info ping-server" 
                                            data-ip="{$license.server_ip}" title="Ping Server">
                                        <i class="fas fa-satellite-dish"></i>
                                    </button>
                                </div>
                            </div>
                            
                            {if $license.server_hostname}
                                <div class="info-item">
                                    <label>Hostname:</label>
                                    <div class="info-value">
                                        <code>{$license.server_hostname}</code>
                                    </div>
                                </div>
                            {/if}
                            
                            <div class="info-item">
                                <label>Max Domains:</label>
                                <div class="info-value">
                                    {if $license.max_domains}
                                        {$license.max_domains}
                                    {else}
                                        <span class="text-muted">Unlimited</span>
                                    {/if}
                                </div>
                            </div>
                            
                            <div class="info-item">
                                <label>Max Subdomains:</label>
                                <div class="info-value">
                                    {if $license.max_subdomains}
                                        {$license.max_subdomains}
                                    {else}
                                        <span class="text-muted">Unlimited</span>
                                    {/if}
                                </div>
                            </div>
                        </div>
                        
                        {if $license.allowed_domains}
                            <div class="allowed-domains">
                                <label>Allowed Domains:</label>
                                <div class="domains-list">
                                    {foreach $license.allowed_domains_array as $domain}
                                        <span class="domain-badge">{$domain}</span>
                                    {/foreach}
                                </div>
                            </div>
                        {/if}
                    </div>
                </div>

                {* Validation History Card *}
                <div class="info-card">
                    <div class="card-header">
                        <h3><i class="fas fa-history"></i> Recent Validation History</h3>
                        <div class="card-actions">
                            <button class="btn btn-xs btn-primary" id="refreshValidations">
                                <i class="fas fa-sync"></i> Refresh
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        {if $validation_history && count($validation_history) > 0}
                            <div class="validations-list">
                                {foreach $validation_history as $validation}
                                    <div class="validation-item status-{$validation.status}">
                                        <div class="validation-status">
                                            {if $validation.status == 'success'}
                                                <i class="fas fa-check-circle text-success"></i>
                                            {else}
                                                <i class="fas fa-times-circle text-danger"></i>
                                            {/if}
                                        </div>
                                        <div class="validation-details">
                                            <div class="validation-time">
                                                {$validation.validated_at|date_format:"%Y-%m-%d %H:%M:%S"}
                                            </div>
                                            <div class="validation-meta">
                                                Response: {$validation.response_time}ms
                                                {if $validation.server_response}
                                                    | {$validation.server_response}
                                                {/if}
                                            </div>
                                            {if $validation.error_message}
                                                <div class="validation-error">
                                                    {$validation.error_message}
                                                </div>
                                            {/if}
                                        </div>
                                    </div>
                                {/foreach}
                            </div>
                            <div class="view-more">
                                <a href="addonmodules.php?module=zeeway&page=validation-history&license_id={$license.id}">
                                    View Full History <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        {else}
                            <div class="no-validations">
                                <i class="fas fa-clock fa-2x text-muted"></i>
                                <p>No validation history available for this license.</p>
                                <button class="btn btn-primary btn-sm" id="validateNow">
                                    <i class="fas fa-check"></i> Run Validation Now
                                </button>
                            </div>
                        {/if}
                    </div>
                </div>
            </div>

            {* Right Column - Quick Stats and Actions *}
            <div class="col-md-4">
                {* Quick Stats Card *}
                <div class="stats-card">
                    <div class="card-header">
                        <h3><i class="fas fa-chart-bar"></i> Quick Stats</h3>
                    </div>
                    <div class="card-body">
                        <div class="stats-list">
                            <div class="stat-item">
                                <div class="stat-icon">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                                <div class="stat-content">
                                    <div class="stat-value">{$license_stats.total_validations|default:0}</div>
                                    <div class="stat-label">Total Validations</div>
                                </div>
                            </div>
                            
                            <div class="stat-item">
                                <div class="stat-icon">
                                    <i class="fas fa-percentage"></i>
                                </div>
                                <div class="stat-content">
                                    <div class="stat-value">{$license_stats.success_rate|default:0}%</div>
                                    <div class="stat-label">Success Rate</div>
                                </div>
                            </div>
                            
                            <div class="stat-item">
                                <div class="stat-icon">
                                    <i class="fas fa-tachometer-alt"></i>
                                </div>
                                <div class="stat-content">
                                    <div class="stat-value">{$license_stats.avg_response_time|default:0}ms</div>
                                    <div class="stat-label">Avg Response</div>
                                </div>
                            </div>
                            
                            <div class="stat-item">
                                <div class="stat-icon">
                                    <i class="fas fa-clock"></i>
                                </div>
                                <div class="stat-content">
                                    <div class="stat-value">
                                        {if $license_stats.last_validation}
                                            {$license_stats.last_validation|date_format:"%m/%d %H:%M"}
                                        {else}
                                            Never
                                        {/if}
                                    </div>
                                    <div class="stat-label">Last Validation</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {* License Flags Card *}
                <div class="flags-card">
                    <div class="card-header">
                        <h3><i class="fas fa-flag"></i> License Flags</h3>
                    </div>
                    <div class="card-body">
                        <div class="flags-list">
                            <div class="flag-item {if $license.is_trial}active{/if}">
                                <i class="fas fa-flask"></i>
                                <span>Trial License</span>
                            </div>
                            
                            <div class="flag-item {if $license.auto_renew}active{/if}">
                                <i class="fas fa-sync-alt"></i>
                                <span>Auto Renewal</span>
                            </div>
                            
                            <div class="flag-item {if $license.validation_frequency == 'daily'}active{/if}">
                                <i class="fas fa-calendar-day"></i>
                                <span>Daily Validation</span>
                            </div>
                            
                            <div class="flag-item {if $license.notification_enabled}active{/if}">
                                <i class="fas fa-bell"></i>
                                <span>Notifications</span>
                            </div>
                        </div>
                    </div>
                </div>

                {* Quick Actions Card *}
                <div class="actions-card">
                    <div class="card-header">
                        <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                    </div>
                    <div class="card-body">
                        <div class="action-buttons">
                            <button class="btn btn-success btn-block" id="validateLicenseBtn">
                                <i class="fas fa-check"></i> Validate License
                            </button>
                            
                            <button class="btn btn-info btn-block" id="renewLicenseBtn">
                                <i class="fas fa-calendar-plus"></i> Renew License
                            </button>
                            
                            <button class="btn btn-warning btn-block" id="suspendLicenseBtn">
                                <i class="fas fa-pause"></i> 
                                {if $license.status == 'suspended'}Unsuspend{else}Suspend{/if} License
                            </button>
                            
                            <button class="btn btn-default btn-block" id="duplicateLicenseBtn">
                                <i class="fas fa-copy"></i> Duplicate License
                            </button>
                        </div>
                    </div>
                </div>

                {* Internal Notes Card *}
                {if $license.notes}
                    <div class="notes-card">
                        <div class="card-header">
                            <h3><i class="fas fa-sticky-note"></i> Internal Notes</h3>
                        </div>
                        <div class="card-body">
                            <div class="notes-content">
                                {$license.notes|nl2br}
                            </div>
                        </div>
                    </div>
                {/if}
            </div>
        </div>
    </div>
</div>

{* Include details CSS and JavaScript *}
<link href="modules/addons/zeeway/assets/css/license-details.css" rel="stylesheet">
<script src="modules/addons/zeeway/assets/js/license-details.js"></script>
