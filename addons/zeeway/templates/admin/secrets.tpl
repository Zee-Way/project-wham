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
                <i class="fa fa-lock"></i> Secrets Vault
            </li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-md-12">
            <h3>Secrets Vault</h3>
            
            {* Display success message if set *}
            {if $smarty.session.zeeway_success|default:''}
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    {$smarty.session.zeeway_success|escape}
                </div>
            {/if}
            
            {* Display error message if set *}
            {if $smarty.session.zeeway_error|default:''}
                <div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    {$smarty.session.zeeway_error|escape}
                </div>
            {/if}
            
            {* Display secrets rotation warning if needed *}
            {assign var="rotationCount" value=$secretsNeedingRotation|@count|default:0}
            {if $rotationCount > 0}
                <div class="alert alert-warning">
                    <i class="fa fa-exclamation-triangle"></i> 
                    <strong>{$rotationCount} secret{if $rotationCount != 1}s{/if} need{if $rotationCount == 1}s{/if} rotation!</strong>
                    <a href="#rotation-reminders" class="alert-link">View details</a>
                </div>
            {/if}
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-8">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>Stored Secrets</h4>
                    <div class="pull-right">
                        <button type="button" class="btn btn-success btn-sm" onclick="checkRotationReminders()">
                            <i class="fa fa-refresh"></i> Check Rotation Status
                        </button>
                    </div>
                    <div class="clearfix"></div>
                </div>
                <div class="panel-body">
                    {* Display secrets table if secrets exist *}
                    {assign var="hasSecrets" value=$secrets|@count > 0}
                    {if $hasSecrets}
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Secret Name</th>
                                        <th>Value</th>
                                        <th>Last Rotated</th>
                                        <th>Rotation Interval</th>
                                        <th>Next Rotation</th>
                                        <th>Usage</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {* Iterate through secrets with security measures *}
                                    {foreach $secrets as $secret}
                                        {assign var="needsRotation" value=$secret->needsRotation()}
                                        {assign var="secretId" value=$secret->id|intval}
                                        <tr {if $needsRotation}class="warning"{/if}>
                                            <td><strong>{$secret->name|escape}</strong></td>
                                            <td>
                                                {* Use data attributes instead of IDs for better security *}
                                                <span class="secret-masked" data-secret-id="{$secretId}">
                                                    {$secret->getMaskedValue(4)|escape}
                                                </span>
                                                <button type="button" 
                                                        class="btn btn-xs btn-link" 
                                                        data-secret-id="{$secretId}"
                                                        data-action="reveal">
                                                    <i class="fa fa-eye"></i> Reveal
                                                </button>
                                            </td>
                                            <td>
                                                {if $secret->last_rotated_at}
                                                    <time datetime="{$secret->last_rotated_at|escape}">
                                                        {$secret->last_rotated_at|escape}
                                                    </time>
                                                {else}
                                                    <span class="text-danger">Never</span>
                                                {/if}
                                            </td>
                                            <td>{$secret->rotation_days|intval} days</td>
                                            <td>
                                                {* Calculate and display rotation status *}
                                                {assign var="daysUntil" value=$secret->getDaysUntilRotation()|intval}
                                                {if $daysUntil < 0}
                                                    <span class="text-danger">Overdue by {$daysUntil|abs} days</span>
                                                {elseif $daysUntil <= 7}
                                                    <span class="text-warning">In {$daysUntil} days</span>
                                                {else}
                                                    <span class="text-muted">In {$daysUntil} days</span>
                                                {/if}
                                            </td>
                                            <td>
                                                <span class="badge">{$secret->accounts()|@count} accounts</span>
                                                <button type="button" class="btn btn-xs btn-link" onclick="viewUsage({$secret->id})">
                                                    <i class="fa fa-list"></i> Details
                                                </button>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button type="button" class="btn btn-warning" onclick="rotateSecret({$secret->id})" 
                                                            {if $secret->needsRotation()}title="Rotation needed!"{/if}>
                                                        <i class="fa fa-refresh"></i> Rotate
                                                    </button>
                                                    <button type="button" class="btn btn-default" onclick="editSecret({$secret->id})">
                                                        <i class="fa fa-edit"></i> Edit
                                                    </button>
                                                    <button type="button" class="btn btn-danger" onclick="deleteSecret({$secret->id})">
                                                        <i class="fa fa-trash"></i> Delete
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    {/foreach}
                                </tbody>
                            </table>
                        </div>
                    {else}
                        <div class="alert alert-info">
                            <i class="fa fa-info-circle"></i> No secrets stored yet. Create your first secret to enable secure API key management.
                        </div>
                    {/if}
                </div>
            </div>
            
            {if $secretsNeedingRotation|@count > 0}
                <div class="panel panel-warning" id="rotation-reminders">
                    <div class="panel-heading">
                        <h4>Rotation Reminders</h4>
                    </div>
                    <div class="panel-body">
                        <p>The following secrets need to be rotated:</p>
                        <ul>
                            {foreach $secretsNeedingRotation as $secret}
                                <li>
                                    <strong>{$secret->name}</strong> - 
                                    {if $secret->last_rotated_at}
                                        Last rotated {$secret->last_rotated_at->diffForHumans()}
                                    {else}
                                        Never rotated
                                    {/if}
                                    <button type="button" class="btn btn-xs btn-warning" onclick="rotateSecret({$secret->id})">
                                        Rotate Now
                                    </button>
                                </li>
                            {/foreach}
                        </ul>
                    </div>
                </div>
            {/if}
        </div>
        
        <div class="col-md-4">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>Create New Secret</h4>
                </div>
                <div class="panel-body">
                    <form method="post" action="">
                        <input type="hidden" name="subaction" value="create">
                        
                        <div class="form-group">
                            <label>Secret Name</label>
                            <input type="text" name="name" class="form-control" required placeholder="e.g., Production API Key">
                        </div>
                        
                        <div class="form-group">
                            <label>Secret Value</label>
                            <div class="input-group">
                                <input type="password" name="value" class="form-control" required id="new-secret-value">
                                <span class="input-group-btn">
                                    <button type="button" class="btn btn-default" onclick="togglePasswordVisibility('new-secret-value')">
                                        <i class="fa fa-eye"></i>
                                    </button>
                                </span>
                            </div>
                            <div id="strength-indicator" class="progress" style="margin-top: 5px; display: none;">
                                <div class="progress-bar" role="progressbar" style="width: 0%"></div>
                            </div>
                            <small class="text-muted">This will be encrypted before storage</small>
                        </div>
                        
                        <div class="form-group">
                            <label>Rotation Interval (days)</label>
                            <select name="rotation_days" class="form-control">
                                <option value="30">30 days</option>
                                <option value="60">60 days</option>
                                <option value="90" selected>90 days</option>
                                <option value="180">180 days</option>
                                <option value="365">1 year</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-plus"></i> Create Secret
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h4>Security Features</h4>
                </div>
                <div class="panel-body">
                    <ul>
                        <li><strong>Encryption:</strong> All secrets are encrypted using WHMCS SafeStorage</li>
                        <li><strong>Access Logging:</strong> Every secret access is logged with admin details</li>
                        <li><strong>Rotation Reminders:</strong> Automated notifications when secrets need rotation</li>
                        <li><strong>Reveal-Once:</strong> Secrets can only be revealed by authorized admins</li>
                        <li><strong>Usage Tracking:</strong> See which accounts are using each secret</li>
                    </ul>
                </div>
            </div>
            
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>Quick Actions</h4>
                </div>
                <div class="panel-body">
                    <button type="button" class="btn btn-info btn-sm btn-block" onclick="generateRotationReport()">
                        <i class="fa fa-file-text"></i> Generate Rotation Report
                    </button>
                    <button type="button" class="btn btn-warning btn-sm btn-block" onclick="exportSecrets()">
                        <i class="fa fa-download"></i> Export Secret Metadata
                    </button>
                    <button type="button" class="btn btn-default btn-sm btn-block" onclick="viewAuditLog()">
                        <i class="fa fa-history"></i> View Access Audit Log
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Reveal Secret Modal -->
<div class="modal fade" id="revealModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Reveal Secret</h4>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <i class="fa fa-exclamation-triangle"></i> 
                    <strong>Security Notice:</strong> This action will be logged in the audit trail.
                </div>
                
                <div class="form-group">
                    <label>Reason for accessing this secret (optional):</label>
                    <input type="text" id="reveal-reason" class="form-control" placeholder="e.g., Troubleshooting API connection">
                </div>
                
                <div id="revealed-secret" style="display: none;">
                    <label>Secret Value:</label>
                    <div class="well well-sm">
                        <code id="secret-value" style="font-size: 14px; word-break: break-all;"></code>
                        <button type="button" class="btn btn-xs btn-default pull-right" onclick="copySecretToClipboard()">
                            <i class="fa fa-copy"></i> Copy
                        </button>
                        <div class="clearfix"></div>
                    </div>
                    <small class="text-muted">This secret will be hidden again when you close this modal.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" id="reveal-btn" class="btn btn-warning" onclick="doRevealSecret()">Reveal Secret</button>
            </div>
        </div>
    </div>
</div>

<!-- Rotate Secret Modal -->
<div class="modal fade" id="rotateModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Rotate Secret</h4>
            </div>
            <form method="post" action="">
                <input type="hidden" name="subaction" value="rotate">
                <input type="hidden" name="secret_id" id="rotate-secret-id">
                
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i> 
                        Rotating a secret will replace its current value with a new one. Make sure to update any systems using this secret.
                    </div>
                    
                    <div class="form-group">
                        <label>New Secret Value</label>
                        <div class="input-group">
                            <input type="password" name="new_value" class="form-control" required id="rotate-secret-value">
                            <span class="input-group-btn">
                                <button type="button" class="btn btn-default" onclick="togglePasswordVisibility('rotate-secret-value')">
                                    <i class="fa fa-eye"></i>
                                </button>
                            </span>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Rotate Secret</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Usage Details Modal -->
<div class="modal fade" id="usageModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Secret Usage Details</h4>
            </div>
            <div class="modal-body">
                <div id="usage-content">
                    Loading usage details...
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
{literal}
var currentSecretId = null;

function revealSecret(secretId) {
    currentSecretId = secretId;
    $('#revealed-secret').hide();
    $('#reveal-reason').val('');
    $('#revealModal').modal('show');
}

function doRevealSecret() {
    var reason = $('#reveal-reason').val();
    
    $.post('addonmodules.php?module=zeeway&action=ajax&method=reveal_secret', {
        secret_id: currentSecretId,
        reason: reason
    }, function(data) {
        if (data.success) {
            $('#secret-value').text(data.value);
            $('#revealed-secret').show();
            $('#reveal-btn').hide();
        } else {
            alert('Failed to reveal secret: ' + data.error);
        }
    }).fail(function() {
        alert('Failed to reveal secret. Please try again.');
    });
}

function rotateSecret(secretId) {
    $('#rotate-secret-id').val(secretId);
    $('#rotateModal').modal('show');
}

function editSecret(secretId) {
    // Implement edit functionality
    alert('Edit functionality would be implemented here');
}

function deleteSecret(secretId) {
    if (confirm('Are you sure you want to delete this secret? This action cannot be undone and may break systems using this secret.')) {
        var form = $('<form>').attr('method', 'post').append(
            $('<input type="hidden" name="subaction" value="delete">')
        ).append(
            $('<input type="hidden" name="secret_id">').val(secretId)
        );
        $('body').append(form);
        form.submit();
    }
}

function viewUsage(secretId) {
    $('#usage-content').html('Loading usage details...');
    $('#usageModal').modal('show');
    
    $.get('addonmodules.php?module=zeeway&action=ajax&method=get_secret_usage&secret_id=' + secretId, function(data) {
        if (data.success) {
            var html = '<h5>' + data.secret_name + '</h5>';
            html += '<p><strong>Total Accounts Using:</strong> ' + data.total_accounts + '</p>';
            
            if (data.accounts.length > 0) {
                html += '<table class="table table-sm"><thead><tr><th>Account</th><th>Reseller ID</th><th>Default</th></tr></thead><tbody>';
                $.each(data.accounts, function(i, account) {
                    html += '<tr><td>' + account.label + '</td><td>' + account.reseller_id + '</td><td>' + (account.is_default ? 'Yes' : 'No') + '</td></tr>';
                });
                html += '</tbody></table>';
            } else {
                html += '<p class="text-muted">No accounts are currently using this secret.</p>';
            }
            
            if (data.last_accessed) {
                html += '<p><small class="text-muted">Last accessed: ' + data.last_accessed + '</small></p>';
            }
            
            $('#usage-content').html(html);
        } else {
            $('#usage-content').html('<div class="alert alert-danger">Failed to load usage details</div>');
        }
    });
}

function checkRotationReminders() {
    showLoading('Checking rotation status...');
    
    $.post('addonmodules.php?module=zeeway&action=ajax&method=check_rotation_reminders', function(data) {
        hideLoading();
        if (data.success) {
            if (data.count > 0) {
                alert('Found ' + data.count + ' secrets needing rotation. Check your email for reminders.');
            } else {
                alert('All secrets are up to date!');
            }
            location.reload();
        } else {
            alert('Failed to check rotation status');
        }
    });
}

function generateRotationReport() {
    window.open('addonmodules.php?module=zeeway&action=ajax&method=generate_rotation_report', '_blank');
}

function exportSecrets() {
    window.open('addonmodules.php?module=zeeway&action=ajax&method=export_secrets', '_blank');
}

{literal}
function viewAuditLog() {
    window.open('configgeneral.php?action=activitylog&description=Zee-Way+Secret', '_blank');
}

function togglePasswordVisibility(inputId) {
    var input = $('#' + inputId);
    var icon = input.next().find('i');
    
    if (input.attr('type') === 'password') {
        input.attr('type', 'text');
        icon.removeClass('fa-eye').addClass('fa-eye-slash');
    } else {
        input.attr('type', 'password');
        icon.removeClass('fa-eye-slash').addClass('fa-eye');
    }
}

function copySecretToClipboard() {
    var text = $('#secret-value').text();
    navigator.clipboard.writeText(text).then(function() {
        alert('Secret copied to clipboard');
    });
}

function showLoading(message) {
    if (!$('#loading-overlay').length) {
{/literal}
        $('body').append('<div id="loading-overlay" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; display: flex; align-items: center; justify-content: center;"><div style="background: white; padding: 20px; border-radius: 5px;"><i class="fa fa-spinner fa-spin"></i> ' + message + '</div></div>');
    }
}

function hideLoading() {
    $('#loading-overlay').remove();
}

// Password strength indicator
$('#new-secret-value').on('input', function() {
    var value = $(this).val();
    if (value.length > 0) {
        $('#strength-indicator').show();
        
        // Simple strength calculation
        var score = 0;
        if (value.length >= 8) score += 25;
        if (/[a-z]/.test(value)) score += 15;
        if (/[A-Z]/.test(value)) score += 15;
        if (/[0-9]/.test(value)) score += 15;
        if (/[^a-zA-Z0-9]/.test(value)) score += 30;
        
        var barClass = score < 40 ? 'progress-bar-danger' : (score < 70 ? 'progress-bar-warning' : 'progress-bar-success');
        $('.progress-bar').removeClass('progress-bar-danger progress-bar-warning progress-bar-success')
                          .addClass(barClass)
                          .css('width', score + '%');
    } else {
        $('#strength-indicator').hide();
    }
});
{/literal}
</script>
