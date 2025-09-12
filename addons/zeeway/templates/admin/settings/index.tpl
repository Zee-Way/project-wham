{* Settings Configuration Template *}

<div class="zeeway-settings">
    {* Page Header *}
    <div class="zeeway-settings-page">
<body class="zeeway-settings-page">

<!-- Page Header -->
<div class="zeeway-page-header">
        <div class="header-content">
            <h1>
                <i class="fas fa-cogs"></i> Module Settings
            </h1>
            <p class="header-description">
                Configure ZeeWay licensing system settings and parameters.
            </p>
        </div>
        <div class="header-actions">
            <button class="btn btn-info" id="testConnection">
                <i class="fas fa-satellite-dish"></i> Test Connection
            </button>
            <button class="btn btn-warning" id="resetToDefaults">
                <i class="fas fa-undo"></i> Reset to Defaults
            </button>
        </div>
    </div>

    {* Success/Error Messages *}
    {if $success_message}
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> {$success_message}
        </div>
    {/if}

    {if $errors}
        <div class="alert alert-danger">
            <h4><i class="fas fa-exclamation-triangle"></i> Please correct the following errors:</h4>
            <ul class="mb-0">
                {foreach $errors as $error}
                    <li>{$error}</li>
                {/foreach}
            </ul>
        </div>
    {/if}

    <form method="post" action="" id="settingsForm">
        <input type="hidden" name="action" value="save_settings">
        <input type="hidden" name="csrf_token" value="{$csrf_token}">

        {* Settings Tabs *}
        <div class="settings-tabs">
            <ul class="nav nav-tabs" role="tablist">
                <li role="presentation" class="active">
                    <a href="#general" aria-controls="general" role="tab" data-toggle="tab">
                        <i class="fas fa-cog"></i> General
                    </a>
                </li>
                <li role="presentation">
                    <a href="#api" aria-controls="api" role="tab" data-toggle="tab">
                        <i class="fas fa-plug"></i> API Configuration
                    </a>
                </li>
                <li role="presentation">
                    <a href="#validation" aria-controls="validation" role="tab" data-toggle="tab">
                        <i class="fas fa-check-double"></i> Validation
                    </a>
                </li>
                <li role="presentation">
                    <a href="#notifications" aria-controls="notifications" role="tab" data-toggle="tab">
                        <i class="fas fa-bell"></i> Notifications
                    </a>
                </li>
                <li role="presentation">
                    <a href="#security" aria-controls="security" role="tab" data-toggle="tab">
                        <i class="fas fa-shield-alt"></i> Security
                    </a>
                </li>
                <li role="presentation">
                    <a href="#advanced" aria-controls="advanced" role="tab" data-toggle="tab">
                        <i class="fas fa-wrench"></i> Advanced
                    </a>
                </li>
            </ul>

            <div class="tab-content">
                {* General Settings Tab *}
                <div role="tabpanel" class="tab-pane active" id="general">
                    <div class="settings-section">
                        <h3><i class="fas fa-info-circle"></i> Basic Configuration</h3>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="module_enabled">Module Status</label>
                                    <div class="checkbox">
                                        <label>
                                            <input type="checkbox" name="module_enabled" id="module_enabled" 
                                                   value="1" {if $settings.module_enabled}checked{/if}>
                                            Enable ZeeWay licensing system
                                        </label>
                                    </div>
                                    <small class="help-block">
                                        When disabled, all license validations will be bypassed.
                                    </small>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="debug_mode">Debug Mode</label>
                                    <div class="checkbox">
                                        <label>
                                            <input type="checkbox" name="debug_mode" id="debug_mode" 
                                                   value="1" {if $settings.debug_mode}checked{/if}>
                                            Enable debug logging
                                        </label>
                                    </div>
                                    <small class="help-block">
                                        Enable detailed logging for troubleshooting.
                                    </small>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="license_server_url">License Server URL</label>
                                    <input type="url" name="license_server_url" id="license_server_url" 
                                           class="form-control" value="{$settings.license_server_url|default:''}" 
                                           placeholder="https://license.zeeway.com">
                                    <small class="help-block">
                                        Primary license validation server URL.
                                    </small>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="fallback_server_url">Fallback Server URL</label>
                                    <input type="url" name="fallback_server_url" id="fallback_server_url" 
                                           class="form-control" value="{$settings.fallback_server_url|default:''}" 
                                           placeholder="https://backup.zeeway.com">
                                    <small class="help-block">
                                        Backup server for high availability.
                                    </small>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="default_service_type">Default Service Type</label>
                                    <select name="default_service_type" id="default_service_type" class="form-control">
                                        <option value="">Select default...</option>
                                        {foreach $service_types as $type}
                                            <option value="{$type.type}" 
                                                    {if $settings.default_service_type == $type.type}selected{/if}>
                                                {$type.name}
                                            </option>
                                        {/foreach}
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="default_license_period">Default License Period (Days)</label>
                                    <input type="number" name="default_license_period" id="default_license_period" 
                                           class="form-control" value="{$settings.default_license_period|default:365}" 
                                           min="1" max="3650">
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="trial_period_days">Trial Period (Days)</label>
                                    <input type="number" name="trial_period_days" id="trial_period_days" 
                                           class="form-control" value="{$settings.trial_period_days|default:30}" 
                                           min="1" max="365">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {* API Configuration Tab *}
                <div role="tabpanel" class="tab-pane" id="api">
                    <div class="settings-section">
                        <h3><i class="fas fa-key"></i> API Authentication</h3>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="api_key">API Key</label>
                                    <div class="input-group">
                                        <input type="password" name="api_key" id="api_key" 
                                               class="form-control" value="{$settings.api_key|default:''}" 
                                               placeholder="Enter your ZeeWay API key">
                                        <span class="input-group-btn">
                                            <button class="btn btn-default" type="button" id="toggleApiKey">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </span>
                                    </div>
                                    <small class="help-block">
                                        Your unique API key from ZeeWay licensing server.
                                    </small>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="api_secret">API Secret</label>
                                    <div class="input-group">
                                        <input type="password" name="api_secret" id="api_secret" 
                                               class="form-control" value="{$settings.api_secret|default:''}" 
                                               placeholder="Enter your API secret">
                                        <span class="input-group-btn">
                                            <button class="btn btn-default" type="button" id="toggleApiSecret">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </span>
                                    </div>
                                    <small class="help-block">
                                        API secret for secure authentication.
                                    </small>
                                </div>
                            </div>
                        </div>

                        <h3><i class="fas fa-clock"></i> Connection Settings</h3>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="connection_timeout">Connection Timeout (seconds)</label>
                                    <input type="number" name="connection_timeout" id="connection_timeout" 
                                           class="form-control" value="{$settings.connection_timeout|default:30}" 
                                           min="5" max="300">
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="read_timeout">Read Timeout (seconds)</label>
                                    <input type="number" name="read_timeout" id="read_timeout" 
                                           class="form-control" value="{$settings.read_timeout|default:60}" 
                                           min="10" max="600">
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="max_retries">Maximum Retries</label>
                                    <input type="number" name="max_retries" id="max_retries" 
                                           class="form-control" value="{$settings.max_retries|default:3}" 
                                           min="0" max="10">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {* Validation Settings Tab *}
                <div role="tabpanel" class="tab-pane" id="validation">
                    <div class="settings-section">
                        <h3><i class="fas fa-check-double"></i> Validation Configuration</h3>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="auto_validation_enabled">Automatic Validation</label>
                                    <div class="checkbox">
                                        <label>
                                            <input type="checkbox" name="auto_validation_enabled" id="auto_validation_enabled" 
                                                   value="1" {if $settings.auto_validation_enabled}checked{/if}>
                                            Enable automatic license validation
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="validation_frequency">Validation Frequency</label>
                                    <select name="validation_frequency" id="validation_frequency" class="form-control">
                                        <option value="hourly" {if $settings.validation_frequency == 'hourly'}selected{/if}>Hourly</option>
                                        <option value="daily" {if $settings.validation_frequency == 'daily'}selected{/if}>Daily</option>
                                        <option value="weekly" {if $settings.validation_frequency == 'weekly'}selected{/if}>Weekly</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="validation_cache_duration">Cache Duration (minutes)</label>
                                    <input type="number" name="validation_cache_duration" id="validation_cache_duration" 
                                           class="form-control" value="{$settings.validation_cache_duration|default:60}" 
                                           min="5" max="1440">
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="grace_period_hours">Grace Period (hours)</label>
                                    <input type="number" name="grace_period_hours" id="grace_period_hours" 
                                           class="form-control" value="{$settings.grace_period_hours|default:24}" 
                                           min="0" max="168">
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="max_failed_attempts">Max Failed Attempts</label>
                                    <input type="number" name="max_failed_attempts" id="max_failed_attempts" 
                                           class="form-control" value="{$settings.max_failed_attempts|default:5}" 
                                           min="1" max="50">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {* Notifications Tab *}
                <div role="tabpanel" class="tab-pane" id="notifications">
                    <div class="settings-section">
                        <h3><i class="fas fa-envelope"></i> Email Notifications</h3>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="notifications_enabled">Enable Notifications</label>
                                    <div class="checkbox">
                                        <label>
                                            <input type="checkbox" name="notifications_enabled" id="notifications_enabled" 
                                                   value="1" {if $settings.notifications_enabled}checked{/if}>
                                            Send email notifications
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="admin_email">Admin Email</label>
                                    <input type="email" name="admin_email" id="admin_email" 
                                           class="form-control" value="{$settings.admin_email|default:''}" 
                                           placeholder="admin@yourdomain.com">
                                </div>
                            </div>
                        </div>

                        <h4>Notification Events</h4>
                        <div class="notification-events">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="checkbox">
                                        <label>
                                            <input type="checkbox" name="notify_license_created" value="1" 
                                                   {if $settings.notify_license_created}checked{/if}>
                                            License created
                                        </label>
                                    </div>
                                    
                                    <div class="checkbox">
                                        <label>
                                            <input type="checkbox" name="notify_license_expired" value="1" 
                                                   {if $settings.notify_license_expired}checked{/if}>
                                            License expired
                                        </label>
                                    </div>
                                    
                                    <div class="checkbox">
                                        <label>
                                            <input type="checkbox" name="notify_license_suspended" value="1" 
                                                   {if $settings.notify_license_suspended}checked{/if}>
                                            License suspended
                                        </label>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="checkbox">
                                        <label>
                                            <input type="checkbox" name="notify_validation_failed" value="1" 
                                                   {if $settings.notify_validation_failed}checked{/if}>
                                            Validation failed
                                        </label>
                                    </div>
                                    
                                    <div class="checkbox">
                                        <label>
                                            <input type="checkbox" name="notify_server_down" value="1" 
                                                   {if $settings.notify_server_down}checked{/if}>
                                            Server down
                                        </label>
                                    </div>
                                    
                                    <div class="checkbox">
                                        <label>
                                            <input type="checkbox" name="notify_quota_exceeded" value="1" 
                                                   {if $settings.notify_quota_exceeded}checked{/if}>
                                            Quota exceeded
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {* Security Tab *}
                <div role="tabpanel" class="tab-pane" id="security">
                    <div class="settings-section">
                        <h3><i class="fas fa-shield-alt"></i> Security Settings</h3>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="ip_whitelist_enabled">IP Whitelist</label>
                                    <div class="checkbox">
                                        <label>
                                            <input type="checkbox" name="ip_whitelist_enabled" id="ip_whitelist_enabled" 
                                                   value="1" {if $settings.ip_whitelist_enabled}checked{/if}>
                                            Enable IP address whitelisting
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="rate_limiting_enabled">Rate Limiting</label>
                                    <div class="checkbox">
                                        <label>
                                            <input type="checkbox" name="rate_limiting_enabled" id="rate_limiting_enabled" 
                                                   value="1" {if $settings.rate_limiting_enabled}checked{/if}>
                                            Enable API rate limiting
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="allowed_ips">Allowed IP Addresses</label>
                                    <textarea name="allowed_ips" id="allowed_ips" class="form-control" rows="4" 
                                              placeholder="192.168.1.1&#10;10.0.0.0/8&#10;172.16.0.0/12">{$settings.allowed_ips|default:''}</textarea>
                                    <small class="help-block">
                                        One IP address or CIDR range per line. Leave empty to allow all IPs.
                                    </small>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="rate_limit_requests">Rate Limit (requests/minute)</label>
                                    <input type="number" name="rate_limit_requests" id="rate_limit_requests" 
                                           class="form-control" value="{$settings.rate_limit_requests|default:60}" 
                                           min="1" max="1000">
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="encryption_enabled">Data Encryption</label>
                                    <div class="checkbox">
                                        <label>
                                            <input type="checkbox" name="encryption_enabled" value="1" 
                                                   {if $settings.encryption_enabled}checked{/if}>
                                            Encrypt sensitive data
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="audit_logging">Audit Logging</label>
                                    <div class="checkbox">
                                        <label>
                                            <input type="checkbox" name="audit_logging" value="1" 
                                                   {if $settings.audit_logging}checked{/if}>
                                            Enable audit logging
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {* Advanced Tab *}
                <div role="tabpanel" class="tab-pane" id="advanced">
                    <div class="settings-section">
                        <h3><i class="fas fa-database"></i> Database Settings</h3>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="cleanup_interval_days">Cleanup Interval (days)</label>
                                    <input type="number" name="cleanup_interval_days" id="cleanup_interval_days" 
                                           class="form-control" value="{$settings.cleanup_interval_days|default:30}" 
                                           min="1" max="365">
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="log_retention_days">Log Retention (days)</label>
                                    <input type="number" name="log_retention_days" id="log_retention_days" 
                                           class="form-control" value="{$settings.log_retention_days|default:90}" 
                                           min="7" max="365">
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="backup_enabled">Auto Backup</label>
                                    <div class="checkbox">
                                        <label>
                                            <input type="checkbox" name="backup_enabled" value="1" 
                                                   {if $settings.backup_enabled}checked{/if}>
                                            Enable automatic backups
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <h3><i class="fas fa-code"></i> Custom Configuration</h3>
                        
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="custom_config">Custom Configuration JSON</label>
                                    <textarea name="custom_config" id="custom_config" class="form-control" rows="8" 
                                              placeholder='{ "custom_setting": "value" }'>{$settings.custom_config|default:''}</textarea>
                                    <small class="help-block">
                                        Advanced custom configuration in JSON format. Use with caution.
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {* Form Actions *}
        <div class="form-actions">
            <button type="submit" class="btn btn-primary btn-lg">
                <i class="fas fa-save"></i> Save Settings
            </button>
            <button type="button" class="btn btn-info" id="testSettings">
                <i class="fas fa-vial"></i> Test Configuration
            </button>
            <button type="button" class="btn btn-default" id="exportSettings">
                <i class="fas fa-download"></i> Export Settings
            </button>
            <button type="button" class="btn btn-warning" id="importSettings">
                <i class="fas fa-upload"></i> Import Settings
            </button>
        </div>
    </form>
</div>

{* Import Settings Modal *}
<div class="modal fade" id="importModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Import Settings</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="importFile">Settings File</label>
                    <input type="file" id="importFile" class="form-control" accept=".json">
                </div>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    Importing settings will overwrite current configuration. Make sure to backup first.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="confirmImport">Import</button>
            </div>
        </div>
    </div>
</div>

<style>
.zeeway-settings {
    font-size: 0.9rem;
}

.settings-tabs {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 6px;
    margin-bottom: 20px;
}

.nav-tabs {
    border-bottom: 1px solid #ddd;
    margin: 0;
}

.nav-tabs > li > a {
    border-radius: 0;
    border: none;
    border-bottom: 3px solid transparent;
    padding: 15px 20px;
}

.nav-tabs > li.active > a,
.nav-tabs > li.active > a:hover,
.nav-tabs > li.active > a:focus {
    border-bottom-color: #007bff;
    background-color: #fff;
}

.tab-content {
    padding: 20px;
}

.settings-section {
    margin-bottom: 30px;
}

.settings-section h3 {
    color: #333;
    margin-bottom: 15px;
    padding-bottom: 10px;
    border-bottom: 2px solid #f8f9fa;
}

.notification-events .checkbox {
    margin-bottom: 8px;
}

.form-actions {
    background: #f8f9fa;
    padding: 20px;
    border-top: 1px solid #ddd;
    text-align: center;
}

.form-actions .btn {
    margin: 0 5px;
}

/* Toggle buttons */
.input-group-btn .btn {
    border-left: none;
}

/* Loading state */
.btn.loading {
    opacity: 0.7;
    pointer-events: none;
}

/* Responsive */
@media (max-width: 768px) {
    .nav-tabs > li {
        display: block;
        width: 100%;
    }
    
    .nav-tabs > li > a {
        text-align: center;
    }
    
    .form-actions .btn {
        display: block;
        width: 100%;
        margin: 5px 0;
    }
}
</style>

{* Include settings JavaScript *}
{$jsConfig}
<link href="modules/addons/zeeway/assets/css/admin.css" rel="stylesheet">
<script src="modules/addons/zeeway/assets/js/admin/settings.js"></script>
