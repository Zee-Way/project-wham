<link rel="stylesheet" href="{$cssPath}">
<script src="{$jsPath}"></script>

<div class="wordpress-connection-card">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="fab fa-wordpress-simple text-primary"></i>
                WordPress Connection
            </h5>
            {assign var="connectionStatus" value="secondary"}
            {assign var="statusText" value="Not Connected"}
            {if $wp_connection}
                {if $wp_connection->isConnected()}
                    {assign var="connectionStatus" value="success"}
                    {assign var="statusText" value="Connected"}
                {elseif $wp_connection->needsAuth()}
                    {assign var="connectionStatus" value="warning"}
                    {assign var="statusText" value="Needs Authentication"}
                {/if}
            {/if}
            <span class="badge badge-{$connectionStatus}">{$statusText}</span>
        </div>
        
        <div class="card-body">
            {if $wp_connection && $wp_connection->isConnected()}
                <!-- Connected State -->
                <div class="connection-status">
                    <div class="row">
                        <div class="col-md-8">
                            <h6><i class="fas fa-globe"></i> {$wp_connection->site_url}</h6>
                            <p class="text-muted mb-2">
                                <small>
                                    {* Display connection type *}
                                    {assign var="authType" value=$wp_connection->auth_type|default:'plugin'}
                                    {assign var="authTypeText" value=$authType == 'app_pass' ? 'Application Password' : 'Connector Plugin'}
                                    Connected via {$authTypeText|escape}
                                    • Last seen: {$wp_connection->getLastSeenAgo()|escape}
                                </small>
                            </p>
                            
                            {if $wp_health}
                                <div class="health-summary mt-3">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="health-metric">
                                                {assign var="healthClass" value="text-danger"}
                                                {if $wp_health.status == 'healthy'}
                                                    {assign var="healthClass" value="text-success"}
                                                {elseif $wp_health.status == 'warning'}
                                                    {assign var="healthClass" value="text-warning"}
                                                {/if}
                                                <div class="metric-value {$healthClass}">
                                                    {$wp_health.security_score}/100
                                                </div>
                                                <div class="metric-label">Security Score</div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="health-metric">
                                                {* Display update status with color coding *}
                                {assign var="updateClass" value=$wp_health.total_updates == 0 ? 'text-success' : 'text-warning'}
                                <div class="metric-value {$updateClass}">
                                    {$wp_health.total_updates|intval}
                                </div>
                                <div class="metric-label">Updates Pending</div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="health-metric">
                                                <div class="metric-value {if $wp_health.vulnerabilities == 0}text-success{else}text-danger{/if}">
                                                    {$wp_health.vulnerabilities}
                                                </div>
                                                <div class="metric-label">Vulnerabilities</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            {/if}
                        </div>
                        
                        <div class="col-md-4 text-right">
                            <button type="button" class="btn btn-outline-primary btn-sm mb-2" onclick="testWordPressConnection()">
                                <i class="fas fa-sync-alt"></i> Test Connection
                            </button>
                            <br>
                            <button type="button" class="btn btn-outline-secondary btn-sm mb-2" onclick="refreshWordPressMetrics()">
                                <i class="fas fa-chart-line"></i> Refresh Metrics
                            </button>
                            <br>
                            <button type="button" class="btn btn-outline-danger btn-sm" onclick="disconnectWordPress()">
                                <i class="fas fa-unlink"></i> Disconnect
                            </button>
                        </div>
                    </div>
                </div>
                
                {if $wp_health && $wp_health.recommendations}
                    <div class="recommendations mt-4">
                        <h6><i class="fas fa-lightbulb"></i> Recommendations</h6>
                        {foreach $wp_health.recommendations as $rec}
                            {assign var="alertType" value="info"}
                            {if $rec.priority == 'critical'}
                                {assign var="alertType" value="danger"}
                            {elseif $rec.priority == 'high'}
                                {assign var="alertType" value="warning"}
                            {/if}
                            <div class="alert alert-{$alertType} alert-sm">
                                <strong>{$rec.title}</strong><br>
                                <small>{$rec.message}</small><br>
                                <em>{$rec.action}</em>
                            </div>
                        {/foreach}
                    </div>
                {/if}
                
            {elseif $wp_connection && $wp_connection->needsAuth()}
                <!-- Needs Re-authentication -->
                <div class="alert alert-warning">
                    <h6><i class="fas fa-exclamation-triangle"></i> Authentication Required</h6>
                    <p>Your WordPress connection has lost authentication. Please reconnect to restore access.</p>
                    <button type="button" class="btn btn-warning btn-sm" onclick="showConnectModal()">
                        <i class="fas fa-link"></i> Reconnect WordPress
                    </button>
                </div>
                
            {else}
                <!-- Not Connected -->
                <div class="text-center py-4">
                    <i class="fab fa-wordpress fa-3x text-muted mb-3"></i>
                    <h6>Connect Your WordPress Site</h6>
                    <p class="text-muted">Monitor your WordPress site's health, security, and performance directly from your hosting control panel.</p>
                    
                    <div class="connection-benefits mb-4">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="benefit-item">
                                    <i class="fas fa-shield-alt text-primary"></i>
                                    <h6>Security Monitoring</h6>
                                    <small>Track vulnerabilities and security updates</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="benefit-item">
                                    <i class="fas fa-tachometer-alt text-success"></i>
                                    <h6>Performance Insights</h6>
                                    <small>Monitor caching and optimization</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="benefit-item">
                                    <i class="fas fa-sync-alt text-info"></i>
                                    <h6>Update Tracking</h6>
                                    <small>Stay informed about available updates</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <button type="button" class="btn btn-primary" onclick="showConnectModal()">
                        <i class="fas fa-link"></i> Connect WordPress Site
                    </button>
                </div>
            {/if}
        </div>
    </div>
</div>

<!-- WordPress Connection Modal -->
<div class="modal fade" id="wpConnectModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fab fa-wordpress-simple"></i> Connect WordPress Site
                </h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            
            <div class="modal-body">
                <div class="nav nav-tabs" role="tablist">
                    <a class="nav-item nav-link active" data-toggle="tab" href="#app-password-tab" role="tab">
                        <i class="fas fa-key"></i> Application Password
                    </a>
                    <a class="nav-item nav-link" data-toggle="tab" href="#connector-tab" role="tab">
                        <i class="fas fa-plug"></i> Connector Plugin
                    </a>
                </div>
                
                <div class="tab-content mt-3">
                    <!-- Application Password Tab -->
                    <div class="tab-pane fade show active" id="app-password-tab" role="tabpanel">
                        <form id="app-password-form">
                            <div class="form-group">
                                <label>WordPress Site URL</label>
                                <input type="url" class="form-control" name="site_url" placeholder="https://mydomain.com" required>
                                <small class="form-text text-muted">Enter your WordPress site's full URL</small>
                            </div>
                            
                            <div class="form-group">
                                <label>WordPress Username</label>
                                <input type="text" class="form-control" name="username" required>
                                <small class="form-text text-muted">Your WordPress admin username</small>
                            </div>
                            
                            <div class="form-group">
                                <label>Application Password</label>
                                <input type="password" class="form-control" name="app_password" required>
                                <small class="form-text text-muted">
                                    <a href="#" onclick="showAppPasswordHelp()">How to create an application password</a>
                                </small>
                            </div>
                            
                            <div class="alert alert-info">
                                <strong>Secure Connection:</strong> Your credentials are encrypted and stored securely. 
                                We never store your actual WordPress password.
                            </div>
                        </form>
                    </div>
                    
                    <!-- Connector Plugin Tab -->
                    <div class="tab-pane fade" id="connector-tab" role="tabpanel">
                        <form id="connector-form">
                            <div class="form-group">
                                <label>WordPress Site URL</label>
                                <input type="url" class="form-control" name="site_url" placeholder="https://mydomain.com" required>
                            </div>
                            
                            <div class="connector-steps">
                                <div class="step-item">
                                    <div class="step-number">1</div>
                                    <div class="step-content">
                                        <h6>Install Connector Plugin</h6>
                                        <p>Install the Zee-Way Connector plugin on your WordPress site.</p>
                                        <a href="#" class="btn btn-sm btn-outline-primary">Download Plugin</a>
                                    </div>
                                </div>
                                
                                <div class="step-item">
                                    <div class="step-number">2</div>
                                    <div class="step-content">
                                        <h6>Generate Connection Key</h6>
                                        <p>Click below to generate a one-time connection key.</p>
                                        <button type="button" class="btn btn-sm btn-primary" onclick="generateConnectionKey()">
                                            Generate Key
                                        </button>
                                        <div id="connection-key" class="mt-2" style="display: none;">
                                            <div class="input-group">
                                                <input type="text" class="form-control" id="one-time-key" readonly>
                                                <div class="input-group-append">
                                                    <button class="btn btn-outline-secondary" onclick="copyConnectionKey()">
                                                        <i class="fas fa-copy"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="step-item">
                                    <div class="step-number">3</div>
                                    <div class="step-content">
                                        <h6>Complete Connection</h6>
                                        <p>Paste the key into your WordPress plugin and click "Connect" there.</p>
                                        <p class="text-success" id="connector-success" style="display: none;">
                                            <i class="fas fa-check-circle"></i> Connection established successfully!
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="connectWordPressSite()">
                    <i class="fas fa-link"></i> Connect Site
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.health-metric {
    text-align: center;
    padding: 10px;
}

.health-metric .metric-value {
    font-size: 1.5rem;
    font-weight: bold;
}

.health-metric .metric-label {
    font-size: 0.8rem;
    color: #6c757d;
    text-transform: uppercase;
}

.benefit-item {
    text-align: center;
    padding: 15px;
}

.benefit-item i {
    font-size: 2rem;
    margin-bottom: 10px;
}

.benefit-item h6 {
    margin-bottom: 5px;
}

.connector-steps .step-item {
    display: flex;
    margin-bottom: 20px;
}

.connector-steps .step-number {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: #007bff;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    margin-right: 15px;
    flex-shrink: 0;
}

.connector-steps .step-content {
    flex: 1;
}
</style>

<script>
{literal}
function showConnectModal() {
    $('#wpConnectModal').modal('show');
}

function showAppPasswordHelp() {
    alert('To create an application password:\n\n1. Log into your WordPress admin\n2. Go to Users → Your Profile\n3. Scroll down to "Application Passwords"\n4. Enter "Zee-Way WHMCS" as the name\n5. Click "Add New Application Password"\n6. Copy the generated password (it will only be shown once)');
}

function generateConnectionKey() {
    // Generate a random key
    var key = Math.random().toString(36).substring(2, 15) + Math.random().toString(36).substring(2, 15);
    $('#one-time-key').val(key);
    $('#connection-key').show();
}

function copyConnectionKey() {
    var keyField = document.getElementById('one-time-key');
    keyField.select();
    document.execCommand('copy');
    alert('Connection key copied to clipboard!');
}

function connectWordPressSite() {
    var activeTab = $('.nav-tabs .nav-link.active').attr('href');
    
    if (activeTab === '#app-password-tab') {
        connectWithAppPassword();
    } else {
        connectWithConnector();
    }
}

function connectWithAppPassword() {
    var formData = $('#app-password-form').serialize();
    
    $.ajax({
        url: 'clientarea.php?action=productdetails&id={$serviceid}&modop=custom&a=connect_wordpress_app',
        type: 'POST',
        data: formData,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                $('#wpConnectModal').modal('hide');
                location.reload();
            } else {
                alert('Connection failed: ' + response.error);
            }
        },
        error: function() {
            alert('Connection failed. Please try again.');
        }
    });
}

function connectWithConnector() {
    var siteUrl = $('#connector-form input[name="site_url"]').val();
    var oneTimeKey = $('#one-time-key').val();
    
    if (!siteUrl || !oneTimeKey) {
        alert('Please complete all steps first.');
        return;
    }
    
    $.ajax({
        url: 'clientarea.php?action=productdetails&id={$serviceid}&modop=custom&a=connect_wordpress_connector',
        type: 'POST',
        data: {
            site_url: siteUrl,
            one_time_key: oneTimeKey
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                $('#connector-success').show();
                setTimeout(function() {
                    $('#wpConnectModal').modal('hide');
                    location.reload();
                }, 2000);
            } else {
                alert('Connection failed: ' + response.error);
            }
        },
        error: function() {
            alert('Connection failed. Please try again.');
        }
    });
}

function testWordPressConnection() {
    $.ajax({
        url: 'clientarea.php?action=productdetails&id={$serviceid}&modop=custom&a=test_wordpress_connection',
        type: 'POST',
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                alert('Connection test successful!');
            } else {
                alert('Connection test failed: ' + response.message);
            }
        }
    });
}

function refreshWordPressMetrics() {
    $.ajax({
        url: 'clientarea.php?action=productdetails&id={/literal}{$serviceid}{literal}&modop=custom&a=refresh_wordpress_metrics',
        type: 'POST',
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                alert('Metrics refreshed successfully!');
                location.reload();
            } else {
                alert('Failed to refresh metrics: ' + response.error);
            }
        }
    });
}

function disconnectWordPress() {
    if (confirm('Are you sure you want to disconnect your WordPress site? This will remove all metrics and monitoring.')) {
        $.ajax({
            url: 'clientarea.php?action=productdetails&id={/literal}{$serviceid}{literal}&modop=custom&a=disconnect_wordpress',
            type: 'POST',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    alert('WordPress site disconnected successfully.');
                    location.reload();
                } else {
                    alert('Failed to disconnect: ' + response.error);
                }
            }
        });
    }
}
{/literal}
</script>