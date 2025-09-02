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
                <i class="fa fa-cog"></i> Settings
            </li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-md-12">
            <h3>Zee-Way Settings</h3>
            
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
    
    <div class="row">
        <div class="col-md-8">
            <form method="post" action="">
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4>Feature Configuration</h4>
                    </div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="control-label">
                                        <input type="checkbox" name="enable_margin_guardrails" value="yes" 
                                               {if $settings.enable_margin_guardrails == 'yes'}checked{/if}>
                                        Enable Margin Guardrails
                                    </label>
                                    <p class="help-block">Enable automatic pricing adjustments based on margin rules</p>
                                </div>
                                
                                <div class="form-group">
                                    <label class="control-label">
                                        <input type="checkbox" name="enable_health_monitoring" value="yes"
                                               {if $settings.enable_health_monitoring == 'yes'}checked{/if}>
                                        Enable Health Monitoring
                                    </label>
                                    <p class="help-block">Enable SLA/health pings with alerts</p>
                                </div>
                                
                                <div class="form-group">
                                    <label class="control-label">
                                        <input type="checkbox" name="enable_backup_awareness" value="yes"
                                               {if $settings.enable_backup_awareness == 'yes'}checked{/if}>
                                        Enable Backup Awareness
                                    </label>
                                    <p class="help-block">Enable backup status monitoring and cross-sell</p>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="control-label">
                                        <input type="checkbox" name="enable_client_diagnostics" value="yes"
                                               {if $settings.enable_client_diagnostics == 'yes'}checked{/if}>
                                        Enable Client Self-Diagnostics
                                    </label>
                                    <p class="help-block">Allow clients to run diagnostic checks</p>
                                </div>
                                
                                <div class="form-group">
                                    <label class="control-label">
                                        <input type="checkbox" name="enable_smart_snippets" value="yes"
                                               {if $settings.enable_smart_snippets == 'yes'}checked{/if}>
                                        Enable Smart Snippets
                                    </label>
                                    <p class="help-block">Enable ticket reply snippets with tokens</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4>Alert & Monitoring Settings</h4>
                    </div>
                    <div class="panel-body">
                        <div class="form-group">
                            <label>Alert Webhook URL</label>
                            <input type="url" name="webhook_url" class="form-control" 
                                   value="{$settings.webhook_url|default:''}" 
                                   placeholder="https://hooks.slack.com/services/YOUR/WEBHOOK/URL">
                            <p class="help-block">Optional webhook URL for health alerts</p>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Health Check Interval (minutes)</label>
                                    <select name="health_check_interval" class="form-control">
                                        <option value="15" {if $settings.health_check_interval == '15'}selected{/if}>15 minutes</option>
                                        <option value="30" {if $settings.health_check_interval == '30'}selected{/if}>30 minutes</option>
                                        <option value="60" {if $settings.health_check_interval == '60' || !$settings.health_check_interval}selected{/if}>60 minutes</option>
                                        <option value="120" {if $settings.health_check_interval == '120'}selected{/if}>120 minutes</option>
                                    </select>
                                    <p class="help-block">How often to run health checks</p>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Price Sync Schedule</label>
                                    <select name="price_sync_schedule" class="form-control">
                                        <option value="daily" {if $settings.price_sync_schedule == 'daily' || !$settings.price_sync_schedule}selected{/if}>Daily</option>
                                        <option value="weekly" {if $settings.price_sync_schedule == 'weekly'}selected{/if}>Weekly</option>
                                        <option value="manual" {if $settings.price_sync_schedule == 'manual'}selected{/if}>Manual</option>
                                    </select>
                                    <p class="help-block">When to sync prices from LogicBoxes</p>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Backup Check Frequency</label>
                                    <select name="backup_check_frequency" class="form-control">
                                        <option value="daily" {if $settings.backup_check_frequency == 'daily'}selected{/if}>Daily</option>
                                        <option value="weekly" {if $settings.backup_check_frequency == 'weekly' || !$settings.backup_check_frequency}selected{/if}>Weekly</option>
                                        <option value="monthly" {if $settings.backup_check_frequency == 'monthly'}selected{/if}>Monthly</option>
                                    </select>
                                    <p class="help-block">How often to check backup status</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4>Client Area Settings</h4>
                    </div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="control-label">
                                        <input type="checkbox" name="show_backup_crosssell" value="yes"
                                               {if $settings.show_backup_crosssell == 'yes'}checked{/if}>
                                        Show Backup Cross-sell
                                    </label>
                                    <p class="help-block">Show backup upsell to clients without backup services</p>
                                </div>
                                
                                <div class="form-group">
                                    <label class="control-label">
                                        <input type="checkbox" name="show_diagnostic_widget" value="yes"
                                               {if $settings.show_diagnostic_widget == 'yes'}checked{/if}>
                                        Show Diagnostic Widget
                                    </label>
                                    <p class="help-block">Display diagnostic tools in client area</p>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="control-label">
                                        <input type="checkbox" name="enable_wp_sso_integration" value="yes"
                                               {if $settings.enable_wp_sso_integration == 'yes'}checked{/if}>
                                        Enable WordPress SSO
                                    </label>
                                    <p class="help-block">Enable single sign-on integration for WordPress panels</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="text-right">
                    <button type="submit" class="btn btn-success btn-lg">
                        <i class="fa fa-save"></i> Save Settings
                    </button>
                </div>
            </form>
        </div>
        
        <div class="col-md-4">
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h4>System Status</h4>
                </div>
                <div class="panel-body">
                    <dl>
                        <dt>Zee-Way Version</dt>
                        <dd>1.0.0</dd>
                        
                        <dt>LogicBoxes Accounts</dt>
                        <dd id="lb-accounts-count">Loading...</dd>
                        
                        <dt>Active Price Rules</dt>
                        <dd id="price-rules-count">Loading...</dd>
                        
                        <dt>Health Checks (24h)</dt>
                        <dd id="health-checks-count">Loading...</dd>
                        
                        <dt>Last Cron Run</dt>
                        <dd id="last-cron-run">Loading...</dd>
                    </dl>
                    
                    <button type="button" class="btn btn-primary btn-sm btn-block" onclick="runSystemCheck()">
                        <i class="fa fa-refresh"></i> Run System Check
                    </button>
                </div>
            </div>
            
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>Quick Actions</h4>
                </div>
                <div class="panel-body">
                    <button type="button" class="btn btn-warning btn-sm btn-block" onclick="clearCaches()">
                        <i class="fa fa-trash"></i> Clear All Caches
                    </button>
                    <button type="button" class="btn btn-info btn-sm btn-block" onclick="regenerateKeys()">
                        <i class="fa fa-key"></i> Regenerate Security Keys
                    </button>
                    <button type="button" class="btn btn-default btn-sm btn-block" onclick="exportSettings()">
                        <i class="fa fa-download"></i> Export Settings
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
{literal}
$(document).ready(function() {
    loadSystemStatus();
});

function loadSystemStatus() {
    $.get('addonmodules.php?module=zeeway&action=ajax&method=get_system_status', function(data) {
        if (data.success) {
            $('#lb-accounts-count').text(data.accounts_count + ' configured');
            $('#price-rules-count').text(data.active_rules + ' active');
            $('#health-checks-count').text(data.health_checks_count + ' checks');
            $('#last-cron-run').text(data.last_cron_run || 'Never');
        } else {
            $('.panel-info dd').text('Error loading');
        }
    });
}

function runSystemCheck() {
    showLoading('Running system check...');
    
    $.post('addonmodules.php?module=zeeway&action=ajax&method=run_system_check', function(data) {
        hideLoading();
        if (data.success) {
            alert('System check completed successfully!');
            loadSystemStatus();
        } else {
            alert('System check failed: ' + data.error);
        }
    });
}

function clearCaches() {
    if (confirm('Clear all Zee-Way caches? This will force fresh data retrieval.')) {
        $.post('addonmodules.php?module=zeeway&action=ajax&method=clear_caches', function(data) {
            if (data.success) {
                alert('Caches cleared successfully!');
            } else {
                alert('Failed to clear caches: ' + data.error);
            }
        });
    }
}

function regenerateKeys() {
    if (confirm('Regenerate security keys? This may affect existing encrypted data.')) {
        $.post('addonmodules.php?module=zeeway&action=ajax&method=regenerate_keys', function(data) {
            if (data.success) {
                alert('Security keys regenerated successfully!');
            } else {
                alert('Failed to regenerate keys: ' + data.error);
            }
        });
    }
}

function exportSettings() {
    window.open('addonmodules.php?module=zeeway&action=ajax&method=export_settings', '_blank');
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