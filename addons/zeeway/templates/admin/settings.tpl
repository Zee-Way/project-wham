<link rel="stylesheet" href="{$cssPath}">
<script src="{$jsPath}"></script>

<div class="zeeway-admin">
    <!-- Navigation Breadcrumb -->
    <nav aria-label="breadcrumb" style="margin-bottom: 20px;">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="addonmodules.php?module=zeeway&action=dashboard"><i class="fa fa-dashboard"></i> Zee-Way Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page"><i class="fa fa-cog"></i> Settings</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-md-12">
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
        <div class="col-lg-8 col-md-7">
            <form method="post" action="addonmodules.php?module=zeeway&action=settings" class="zeeway-settings-form">
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4>Configuration</h4>
                    </div>
                    <div class="panel-body">
                        <div class="form-group">
                            <label for="enable_margin_guardrails">
                                <input type="checkbox" name="enable_margin_guardrails" id="enable_margin_guardrails" value="yes" {if $settings.enable_margin_guardrails eq 'yes'}checked{/if}>
                                <strong>Margin Guardrails</strong>
                                <span class="text-muted">&mdash; Prevents pricing errors by enforcing minimum/maximum margins.</span>
                            </label>
                        </div>
                        <div class="form-group">
                            <label for="enable_health_monitoring">
                                <input type="checkbox" name="enable_health_monitoring" id="enable_health_monitoring" value="yes" {if $settings.enable_health_monitoring eq 'yes'}checked{/if}>
                                <strong>Health Monitoring</strong>
                                <span class="text-muted">&mdash; Monitors system health and alerts for issues.</span>
                            </label>
                        </div>
                        <div class="form-group">
                            <label for="enable_backup_awareness">
                                <input type="checkbox" name="enable_backup_awareness" id="enable_backup_awareness" value="yes" {if $settings.enable_backup_awareness eq 'yes'}checked{/if}>
                                <strong>Backup Awareness</strong>
                                <span class="text-muted">&mdash; Tracks backup status and notifies if backups are missing.</span>
                            </label>
                        </div>
                        <div class="form-group">
                            <label for="enable_client_diagnostics">
                                <input type="checkbox" name="enable_client_diagnostics" id="enable_client_diagnostics" value="yes" {if $settings.enable_client_diagnostics eq 'yes'}checked{/if}>
                                <strong>Client Diagnostics</strong>
                                <span class="text-muted">&mdash; Allows clients to run diagnostic checks on their services.</span>
                            </label>
                        </div>
                        <div class="form-group">
                            <label for="enable_smart_snippets">
                                <input type="checkbox" name="enable_smart_snippets" id="enable_smart_snippets" value="yes" {if $settings.enable_smart_snippets eq 'yes'}checked{/if}>
                                <strong>Smart Snippets</strong>
                                <span class="text-muted">&mdash; Enables reusable code/content snippets for admins and clients.</span>
                            </label>
                        </div>
                        <div class="form-group">
                            <label for="webhook_url"><strong>Webhook URL</strong>
                                <span class="text-muted">&mdash; Enter a URL to receive system event notifications.</span>
                            </label>
                            <input type="text" class="form-control" name="webhook_url" id="webhook_url" value="{$settings.webhook_url}">
                        </div>
                        <div class="form-group">
                            <label for="health_check_interval"><strong>Health Check Interval</strong>
                                <span class="text-muted">&mdash; How often (in minutes) to run health checks.</span>
                            </label>
                            <select class="form-control" name="health_check_interval" id="health_check_interval">
                                <option value="15" {if $settings.health_check_interval eq '15'}selected{/if}>15</option>
                                <option value="30" {if $settings.health_check_interval eq '30'}selected{/if}>30</option>
                                <option value="60" {if $settings.health_check_interval eq '60'}selected{/if}>60</option>
                                <option value="120" {if $settings.health_check_interval eq '120'}selected{/if}>120</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="price_sync_schedule"><strong>Price Sync Schedule</strong>
                                <span class="text-muted">&mdash; How often to sync prices from providers.</span>
                            </label>
                            <select class="form-control" name="price_sync_schedule" id="price_sync_schedule">
                                <option value="hourly" {if $settings.price_sync_schedule eq 'hourly'}selected{/if}>Hourly</option>
                                <option value="daily" {if $settings.price_sync_schedule eq 'daily'}selected{/if}>Daily</option>
                                <option value="weekly" {if $settings.price_sync_schedule eq 'weekly'}selected{/if}>Weekly</option>
                                <option value="monthly" {if $settings.price_sync_schedule eq 'monthly'}selected{/if}>Monthly</option>
                                <option value="manual" {if $settings.price_sync_schedule eq 'manual'}selected{/if}>Manual</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="backup_check_frequency"><strong>Backup Check Frequency</strong>
                                <span class="text-muted">&mdash; How often to check for backups.</span>
                            </label>
                            <select class="form-control" name="backup_check_frequency" id="backup_check_frequency">
                                <option value="daily" {if $settings.backup_check_frequency eq 'daily'}selected{/if}>Daily</option>
                                <option value="weekly" {if $settings.backup_check_frequency eq 'weekly'}selected{/if}>Weekly</option>
                                <option value="monthly" {if $settings.backup_check_frequency eq 'monthly'}selected{/if}>Monthly</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="show_backup_crosssell">
                                <input type="checkbox" name="show_backup_crosssell" id="show_backup_crosssell" value="yes" {if $settings.show_backup_crosssell eq 'yes'}checked{/if}>
                                <strong>Show Backup Cross-sell Widget</strong>
                                <span class="text-muted">&mdash; Display backup offers to clients.</span>
                            </label>
                        </div>
                        <div class="form-group">
                            <label for="show_diagnostic_widget">
                                <input type="checkbox" name="show_diagnostic_widget" id="show_diagnostic_widget" value="yes" {if $settings.show_diagnostic_widget eq 'yes'}checked{/if}>
                                <strong>Show Diagnostic Widget</strong>
                                <span class="text-muted">&mdash; Display diagnostics widget in client area.</span>
                            </label>
                        </div>
                        <div class="form-group">
                            <label for="enable_wp_sso_integration">
                                <input type="checkbox" name="enable_wp_sso_integration" id="enable_wp_sso_integration" value="yes" {if $settings.enable_wp_sso_integration eq 'yes'}checked{/if}>
                                <strong>WP SSO Integration</strong>
                                <span class="text-muted">&mdash; Enable WordPress Single Sign-On for clients.</span>
                            </label>
                        </div>
                        <button type="submit" class="btn btn-success btn-block">Save Settings</button>
                    </div>
                </div>
            </form>
        </div>
        <div class="col-lg-4 col-md-5">
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h4>System Status</h4>
                </div>
                <div class="panel-body">
                    <dl class="dl-horizontal">
                        <dt>Accounts</dt>
                        <dd id="lb-accounts-count">Loading...</dd>
                        <dt>Price Rules</dt>
                        <dd id="price-rules-count">Loading...</dd>
                        <dt>Health Checks</dt>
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
    <!-- Only one set of settings panels and fields should remain here. Remove duplicates and placeholders. -->
                        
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