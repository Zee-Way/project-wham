<link rel="stylesheet" href="{$cssPath}">
<script src="{$jsPath}"></script>

<script>
{literal}
// CSRF Token for form submissions  
var csrfToken = '{/literal}{$token|default:"no-token"}{literal}';

// Prevent WHMCS from injecting automatic tokens
if (typeof window.whmcsTokenInjection !== 'undefined') {
    window.whmcsTokenInjection = false;
}
{/literal}
</script>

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
                <i class="fa fa-server"></i> 
            </li>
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
        <div class="col-md-8">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <div class="row">
                        <div class="col-md-6">
                            <h4>
                                Existing Accounts 
                                <span class="badge">{$accounts|@count}</span>
                                <i class="fa fa-question-circle text-muted" data-toggle="tooltip" 
                                   title="LB/RC accounts are used to connect to different reseller environments. You need at least one account to provision WordPress hosting services."
                                   style="cursor: help; margin-left: 5px;"></i>
                            </h4>
                        </div>
                        <div class="col-md-6 text-right">
                            <div class="btn-group">
                                <input type="text" id="account-search" class="form-control input-sm" 
                                       placeholder="Search accounts..." style="width: 150px; display: inline-block;">
                                <button type="button" class="btn btn-sm btn-default" onclick="exportAccounts()">
                                    <i class="fa fa-download"></i> Export CSV
                                </button>
                                <button type="button" class="btn btn-sm btn-info" onclick="ZeeWayAdmin.showContextualHelp()" 
                                        data-toggle="tooltip" title="Press F1 or click here for interactive help and guided tour">
                                    <i class="fa fa-question-circle"></i> Help
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="panel-body">
                    {if count($accounts) gt 0}
                        <!-- Bulk Actions Bar -->
                        <div class="bulk-actions" id="bulk-actions" style="display: none; margin-bottom: 15px;">
                            <div class="alert alert-info">
                                <span id="selected-count">0</span> accounts selected
                                <div class="btn-group pull-right">
                                    <button type="button" class="btn btn-sm btn-warning" onclick="bulkTestAccounts()">
                                        <i class="fa fa-plug"></i> Test Selected
                                    </button>
                                    <button type="button" class="btn btn-sm btn-info" onclick="bulkCheckIPs()">
                                        <i class="fa fa-refresh"></i> Check IPs
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger" onclick="bulkDeleteAccounts()" 
                                            data-confirm="Are you sure you want to delete the selected accounts? This action cannot be undone.">
                                        <i class="fa fa-trash"></i> Delete Selected
                                    </button>
                                </div>
                                <div class="clearfix"></div>
                            </div>
                        </div>
                        
                        <!-- <div class="table-responsive min-vh-250"> -->
                            <table class="table table-striped" id="accounts-table">
                                <thead>
                                    <tr>
                                        <th width="30">
                                            <input type="checkbox" id="select-all-accounts" 
                                                   onchange="toggleAllAccounts(this)">
                                        </th>
                                        <th>Label <i class="fa fa-sort" onclick="sortTable('accounts-table', 1)" style="cursor: pointer; opacity: 0.5;"></i></th>
                                        <th>Reseller ID</th>
                                        <th>Default</th>
                                        <th>Last IP Check</th>
                                        <th width="200">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {foreach $accounts as $account}
                                        <tr data-account-id="{$account.id}">
                                            <td>
                                                <input type="checkbox" name="selected_accounts[]" 
                                                       value="{$account.id}" class="account-checkbox"
                                                       onchange="updateBulkActions()">
                                            </td>
                                            <td>
                                                <strong>{$account.name}</strong>
                                                {if $account.is_test_mode}
                                                    <span class="label label-warning">Test Mode</span>
                                                {/if}
                                            </td>
                                            <td>{$account.reseller_id}</td>
                                            <td>
                                                {if $account.is_default}
                                                    <span class="label label-primary">Default</span>
                                                {/if}
                                            </td>
                                            <td>
                                                {if $account.last_ip_check_at}
                                                    {$account.last_ip_check_at}
                                                {else}
                                                    <span class="text-muted">Never</span>
                                                {/if}
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <button type="button" class="btn btn-sm btn-default" onclick="editAccount({$account.id})" 
                                                            data-toggle="tooltip" title="Edit account settings">
                                                        <i class="fa fa-edit"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-success" onclick="testAccount({$account.id})" 
                                                            data-toggle="tooltip" title="Test API connection">
                                                        <i class="fa fa-plug"></i>
                                                    </button>
                                                    <div class="btn-group" role="group">
                                                        <button type="button" class="btn btn-sm btn-default dropdown-toggle" 
                                                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                                                                title="More actions">
                                                            <i class="fa fa-ellipsis-h"></i> <span class="caret"></span>
                                                        </button>
                                                        <ul class="dropdown-menu dropdown-menu-right">
                                                            {if !$account.is_default}
                                                                <li>
                                                                    <a href="javascript:void(0)" onclick="setDefault({$account.id})">
                                                                        <i class="fa fa-star"></i> Set as Default
                                                                    </a>
                                                                </li>
                                                            {/if}
                                                            <li>
                                                                <a href="javascript:void(0)" onclick="deleteAccount({$account.id})" 
                                                                   style="color: #d9534f;">
                                                                    <i class="fa fa-trash"></i> Delete Account
                                                                </a>
                                                            </li>
                                                        </ul>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    {/foreach}
                                </tbody>
                            </table>
                        <!-- </div> -->
                    {else}
                        <div class="alert alert-info">
                            <i class="fa fa-info-circle"></i> No LB/RC accounts configured yet.
                        </div>
                    {/if}
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>
                        Add New Account
                        <i class="fa fa-question-circle text-muted" data-toggle="tooltip" 
                           title="Connect your LB/RC reseller account to provision WordPress hosting services. All credentials are encrypted using WHMCS SafeStorage."
                           style="cursor: help; font-size: 14px; margin-left: 5px;"></i>
                    </h4>
                </div>
                <div class="panel-body">
                    <form method="post" action="" id="add-account-form">
                        <input type="hidden" name="subaction" value="create">
                        <input type="hidden" name="token" value="{$token}">
                        
                        <div class="form-group">
                            <label>
                                Account Label *
                                <i class="fa fa-question-circle text-muted" data-toggle="tooltip" 
                                   title="A friendly name to identify this account (e.g., 'Production', 'Test Environment'). This is only used for display purposes."
                                   style="cursor: help;"></i>
                            </label>
                            <input type="text" name="label" class="form-control" required 
                                   placeholder="Production Account" maxlength="100"
                                   data-validation="required" data-validation-error-msg="Account label is required">
                            <div class="help-block">
                                <small class="text-muted">Choose a descriptive name to easily identify this account</small>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>
                                Reseller ID *
                                <i class="fa fa-question-circle text-muted" data-toggle="tooltip" 
                                   title="Your numeric LB/RC reseller ID. Find this in your LB/RC control panel under Account Settings."
                                   style="cursor: help;"></i>
                            </label>
                            <input type="text" name="reseller_id" class="form-control" required 
                                   placeholder="12345" pattern="[0-9]+" maxlength="20"
                                   data-validation="required numeric" data-validation-error-msg="Valid reseller ID is required">
                            <div class="help-block">
                                <small class="text-muted">
                                    <strong>Where to find:</strong> LB/RC Control Panel → Account Settings → Reseller ID
                                </small>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>
                                API Key *
                                <i class="fa fa-question-circle text-muted" data-toggle="tooltip" 
                                   title="Your LB/RC API key. This is encrypted and stored securely using WHMCS SafeStorage. Never shared or logged."
                                   style="cursor: help;"></i>
                            </label>
                            <div class="input-group">
                                <input type="password" name="api_key" class="form-control" required 
                                       placeholder="Your LB/RC API Key" id="api-key-input"
                                       data-validation="required" data-validation-error-msg="API key is required"
                                       autocomplete="new-password">
                                <span class="input-group-btn">
                                    <button type="button" class="btn btn-default" onclick="togglePasswordVisibility('api-key-input', this)">
                                        <i class="fa fa-eye"></i>
                                    </button>
                                </span>
                            </div>
                            <div class="help-block">
                                <small class="text-muted">
                                    <i class="fa fa-shield text-success"></i> Encrypted with WHMCS SafeStorage
                                    <br><strong>Where to find:</strong> LB/RC Control Panel → Settings → API
                                </small>
                            </div>
                        </div>
                        
                        <div class="checkbox">
                            <label>
                                <input type="checkbox" name="test_mode" value="1">
                                <strong>Test Mode</strong>
                                <i class="fa fa-question-circle text-muted" data-toggle="tooltip" 
                                   title="Enable this for sandbox/demo LB/RC accounts. Test mode accounts are clearly labeled and can't be set as default."
                                   style="cursor: help;"></i>
                            </label>
                            <div class="help-block">
                                <small class="text-muted">Use this for sandbox or demo environments</small>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-success btn-block" id="add-account-btn">
                            <i class="fa fa-plus"></i> Add Account
                            <span class="loading-spinner" style="display: none;">
                                <i class="fa fa-spinner fa-spin"></i>
                            </span>
                        </button>
                        
                        <div class="help-block text-center" style="margin-top: 10px;">
                            <small class="text-muted">
                                <i class="fa fa-lightbulb-o"></i> 
                                <strong>Quick Setup Tip:</strong> After adding an account, click "Check IP" to automatically verify your server's IP is allowlisted.
                            </small>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h4>IP Allowlist Information</h4>
                </div>
                <div class="panel-body">
                    <p><strong>Current Server IP:</strong></p>
                    <p>Add this IP to your LB/RC account allowlist:</p>
                    <div class="well well-sm">
                        <code id="server-ip">Loading...</code>
                        <button type="button" class="btn btn-xs btn-default pull-right" onclick="copyToClipboard('#server-ip')">
                            <i class="fa fa-copy"></i> Copy
                        </button>
                    </div>
                    <small class="text-muted">
                        This IP is automatically checked and updated when you use the "Check IP" button.
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Account Modal -->
<div class="modal fade" id="editAccountModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Edit Account</h4>
            </div>
            <form method="post" action="">
                <input type="hidden" name="subaction" value="update">
                <input type="hidden" name="account_id" id="edit-account-id">
                <input type="hidden" name="token" value="{$token}">
                
                <div class="modal-body">
                    <div class="form-group">
                        <label>Account Label</label>
                        <input type="text" name="label" id="edit-label" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Reseller ID</label>
                        <input type="text" name="reseller_id" id="edit-reseller-id" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>API Key</label>
                        <input type="password" name="api_key" class="form-control" placeholder="Leave blank to keep current key" autocomplete="current-password">
                        <small class="text-muted">Only enter a new key if you want to change it.</small>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
{literal}
// Load current server IP
$(document).ready(function() {
    $('#server-ip').text('Detecting...');
    
    $.get('addonmodules.php?module=zeeway&action=ajax&method=get_server_ip')
        .done(function(response) {
            if (response.success) {
                var ipText = response.ip;
                if (response.method === 'local_development') {
                    ipText += ' (Local Dev)';
                } else if (response.method === 'server_environment') {
                    ipText += ' (Server Env)';
                }
                $('#server-ip').text(ipText);
                
                // Show note if available
                if (response.note) {
                    $('#server-ip').attr('title', response.note);
                }
            } else {
                var errorText = 'Unable to detect';
                if (response.error) {
                    errorText += ': ' + response.error;
                }
                $('#server-ip').text(errorText);
                
                // Show detailed help if available
                var helpText = '';
                if (response.help) {
                    helpText += response.help + '\n\n';
                }
                if (response.suggestions && response.suggestions.length > 0) {
                    helpText += 'Suggestions:\n• ' + response.suggestions.join('\n• ');
                }
                if (helpText) {
                    $('#server-ip').attr('title', helpText);
                }
                
                // Log debug info to console for troubleshooting
                if (response.debug || response.config) {
                    console.log('Server IP Detection Debug Info:', {
                        debug: response.debug,
                        config: response.config
                    });
                }
            }
        })
        .fail(function(xhr, status, error) {
            $('#server-ip').text('Connection failed');
            console.error('Server IP detection failed:', status, error);
        });
});

function editAccount(accountId) {
    // Load account data via AJAX and populate the modal
    $.get('addonmodules.php?module=zeeway&action=ajax&subaction=get_account&account_id=' + accountId)
        .done(function(response) {
            if (response.success) {
                $('#edit-account-id').val(accountId);
                $('#edit-label').val(response.account.label);
                $('#edit-reseller-id').val(response.account.reseller_id);
                $('#editAccountModal').modal('show');
            } else {
                alert('Failed to load account data: ' + response.error);
            }
        })
        .fail(function() {
            // Fallback: show modal with current data from the table row
            var row = $('tr[data-account-id="' + accountId + '"]');
            var label = row.find('td:nth-child(2) strong').text();
            var resellerId = row.find('td:nth-child(3)').text();
            
            $('#edit-account-id').val(accountId);
            $('#edit-label').val(label);
            $('#edit-reseller-id').val(resellerId);
            $('#editAccountModal').modal('show');
        });
}

function testAccount(accountId) {
    if (confirm('Test connection to this LB/RC account?')) {
        var form = $('<form>').attr('method', 'post').attr('action', 'addonmodules.php?module=zeeway&action=accounts').append(
            $('<input type="hidden" name="token">').val(csrfToken)
        ).append(
            $('<input type="hidden" name="subaction" value="test">')
        ).append(
            $('<input type="hidden" name="account_id">').val(accountId)
        );
        $('body').append(form);
        form.submit();
    }
}

function checkIP(accountId) {
    if (confirm('Check and update egress IP for this account?')) {
        var form = $('<form>').attr('method', 'post').attr('action', 'addonmodules.php?module=zeeway&action=accounts').append(
            $('<input type="hidden" name="token">').val(csrfToken)
        ).append(
            $('<input type="hidden" name="subaction" value="check_ip">')
        ).append(
            $('<input type="hidden" name="account_id">').val(accountId)
        );
        $('body').append(form);
        form.submit();
    }
}

function setDefault(accountId) {
    if (confirm('Set this as the default LB/RC account?')) {
        var form = $('<form>').attr('method', 'post').attr('action', 'addonmodules.php?module=zeeway&action=accounts').append(
            $('<input type="hidden" name="token">').val(csrfToken)
        ).append(
            $('<input type="hidden" name="subaction" value="set_default">')
        ).append(
            $('<input type="hidden" name="account_id">').val(accountId)
        );
        $('body').append(form);
        form.submit();
    }
}

function deleteAccount(accountId) {
    if (confirm('Are you sure you want to delete this account? This action cannot be undone.')) {
        var form = $('<form>').attr('method', 'post').attr('action', 'addonmodules.php?module=zeeway&action=accounts').append(
            $('<input type="hidden" name="token">').val(csrfToken)
        ).append(
            $('<input type="hidden" name="subaction" value="delete">')
        ).append(
            $('<input type="hidden" name="account_id">').val(accountId)
        );
        $('body').append(form);
        form.submit();
    }
}

function copyToClipboard(element) {
    var text = $(element).text();
    navigator.clipboard.writeText(text).then(function() {
        alert('IP address copied to clipboard');
    });
}

// Show keyboard shortcuts helper
$(document).keydown(function(e) {
    if (e.shiftKey && e.which === 191) { // Shift + ? 
        e.preventDefault();
        $('#keyboard-shortcuts').toggleClass('visible');
    }
});

// Show shortcuts briefly on page load
$(document).ready(function() {
    // Add keyboard shortcuts helper to body
    var shortcutsHtml = '<div class="keyboard-shortcuts" id="keyboard-shortcuts">' +
                       '<strong>Keyboard Shortcuts:</strong><br>' +
                       '<kbd>Ctrl</kbd>+<kbd>E</kbd> Export Data • ' +
                       '<kbd>Ctrl</kbd>+<kbd>A</kbd> Select All • ' +
                       '<kbd>Esc</kbd> Clear Selection • ' +
                       '<kbd>Shift</kbd>+<kbd>?</kbd> Toggle Help' +
                       '</div>';
    $('body').append(shortcutsHtml);
    
    // Show briefly on load
    setTimeout(function() {
        $('#keyboard-shortcuts').addClass('visible');
        setTimeout(function() {
            $('#keyboard-shortcuts').removeClass('visible');
        }, 5000);
    }, 1000);
});
{/literal}
</script>
