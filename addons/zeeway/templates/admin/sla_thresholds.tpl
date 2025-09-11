<link rel="stylesheet" href="{$cssPath}">
<script src="{$jsPath}"></script>

<div class="row">
    <div class="col-md-12">
        <h2>SLA Thresholds Management</h2>
        <p class="text-muted">Configure service level agreement thresholds per client or globally.</p>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h4 class="panel-title">
                    <i class="fa fa-tachometer"></i> SLA Thresholds
                    <div class="pull-right">
                        <button type="button" class="btn btn-primary btn-sm" onclick="showCreateThresholdModal()">
                            <i class="fa fa-plus"></i> Add Threshold
                        </button>
                    </div>
                </h4>
            </div>
            <div class="panel-body">
                <!-- Filters -->
                <div class="row mb-3">
                    <div class="col-md-3">
                        <label>Filter by Account:</label>
                        <select id="accountFilter" class="form-control" onchange="filterThresholds()">
                            <option value="">All Accounts</option>
                            <option value="global">Global Only</option>
                            {foreach $accounts as $account}
                            <option value="{$account.id}">{$account.firstname} {$account.lastname} (#{$account.id})</option>
                            {/foreach}
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label>Filter by Check Type:</label>
                        <select id="checkTypeFilter" class="form-control" onchange="filterThresholds()">
                            <option value="">All Types</option>
                            <option value="lb_api">LogicBoxes API</option>
                            <option value="panel_sso">Panel SSO</option>
                            <option value="wordpress">WordPress</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label>Status:</label>
                        <select id="enabledFilter" class="form-control" onchange="filterThresholds()">
                            <option value="">All</option>
                            <option value="1">Enabled</option>
                            <option value="0">Disabled</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label>&nbsp;</label>
                        <button type="button" class="btn btn-info btn-block" onclick="loadThresholds()">
                            <i class="fa fa-refresh"></i> Refresh
                        </button>
                    </div>
                </div>

                <!-- Thresholds Table -->
                <div class="table-responsive">
                    <table class="table table-striped" id="thresholdsTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Account</th>
                                <th>Check Type</th>
                                <th>OK Threshold</th>
                                <th>Warning</th>
                                <th>Critical</th>
                                <th>Uptime %</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="thresholdsTableBody">
                            <tr>
                                <td colspan="10" class="text-center">
                                    <i class="fa fa-spinner fa-spin"></i> Loading thresholds...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Create/Edit Threshold Modal -->
<div class="modal fade" id="thresholdModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title" id="thresholdModalTitle">Add SLA Threshold</h4>
            </div>
            <form id="thresholdForm">
                <div class="modal-body">
                    <input type="hidden" id="thresholdId" name="id">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="thresholdName">Name *</label>
                                <input type="text" class="form-control" id="thresholdName" name="name" required>
                                <small class="help-block">Descriptive name for this threshold configuration</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="thresholdCheckType">Check Type *</label>
                                <select class="form-control" id="thresholdCheckType" name="check_type" required>
                                    <option value="">Select check type...</option>
                                    <option value="lb_api">LogicBoxes API</option>
                                    <option value="panel_sso">Panel SSO</option>
                                    <option value="wordpress">WordPress</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="thresholdAccount">Account (Optional)</label>
                                <select class="form-control" id="thresholdAccount" name="account_id">
                                    <option value="">Global (All Accounts)</option>
                                    {foreach $accounts as $account}
                                    <option value="{$account.id}">{$account.firstname} {$account.lastname} (#{$account.id})</option>
                                    {/foreach}
                                </select>
                                <small class="help-block">Leave empty for global threshold</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="thresholdEnabled">Status</label>
                                <select class="form-control" id="thresholdEnabled" name="enabled">
                                    <option value="1">Enabled</option>
                                    <option value="0">Disabled</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="thresholdDescription">Description</label>
                        <textarea class="form-control" id="thresholdDescription" name="description" rows="2"></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="thresholdOk">OK Threshold (ms) *</label>
                                <input type="number" class="form-control" id="thresholdOk" name="ok_threshold" required min="1">
                                <small class="help-block">Response time considered OK</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="thresholdWarning">Warning Threshold (ms) *</label>
                                <input type="number" class="form-control" id="thresholdWarning" name="warning_threshold" required min="1">
                                <small class="help-block">Response time considered warning</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="thresholdCritical">Critical Threshold (ms) *</label>
                                <input type="number" class="form-control" id="thresholdCritical" name="critical_threshold" required min="1">
                                <small class="help-block">Response time considered critical</small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="thresholdUptime">Uptime Threshold (%)</label>
                                <input type="number" class="form-control" id="thresholdUptime" name="uptime_threshold" min="0" max="100" step="0.01">
                                <small class="help-block">Minimum uptime percentage required</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="thresholdUnit">Metric Unit</label>
                                <select class="form-control" id="thresholdUnit" name="metric_unit">
                                    <option value="milliseconds">Milliseconds</option>
                                    <option value="percentage">Percentage</option>
                                    <option value="count">Count</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i>
                        <strong>Note:</strong> OK threshold must be less than Warning, and Warning must be less than Critical.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> Save Threshold
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Initialize when page loads
$(document).ready(function() {
    loadThresholds();
    setupFormValidation();
});

// Global variables
let currentThresholds = [];

// Load thresholds from API
function loadThresholds() {
    const accountFilter = $('#accountFilter').val();
    const checkTypeFilter = $('#checkTypeFilter').val();
    const enabledFilter = $('#enabledFilter').val();
    
    let url = 'addonmodules.php?module=zeeway&action=api/sla/thresholds';
    const params = new URLSearchParams();
    
    if (accountFilter && accountFilter !== 'global') {
        params.append('account_id', accountFilter);
    }
    if (checkTypeFilter) {
        params.append('check_type', checkTypeFilter);
    }
    
    if (params.toString()) {
        url += '&' + params.toString();
    }
    
    $.get(url)
        .done(function(response) {
            if (response.success) {
                currentThresholds = response.data || [];
                renderThresholdsTable();
            } else {
                showAlert('error', 'Failed to load thresholds: ' + (response.error || 'Unknown error'));
            }
        })
        .fail(function() {
            showAlert('error', 'Failed to load thresholds. Please try again.');
        });
}

// Render thresholds table
function renderThresholdsTable() {
    const tbody = $('#thresholdsTableBody');
    const enabledFilter = $('#enabledFilter').val();
    
    let filteredThresholds = currentThresholds;
    if (enabledFilter !== '') {
        filteredThresholds = currentThresholds.filter(t => t.enabled == enabledFilter);
    }
    
    if (filteredThresholds.length === 0) {
        tbody.html('<tr><td colspan="10" class="text-center text-muted">No thresholds found</td></tr>');
        return;
    }
    
    let html = '';
    filteredThresholds.forEach(threshold => {
        const accountName = threshold.account_id ? 
            `Account #${threshold.account_id}` : 
            '<span class="label label-default">Global</span>';
            
        const statusLabel = threshold.enabled ? 
            '<span class="label label-success">Enabled</span>' : 
            '<span class="label label-warning">Disabled</span>';
            
        html += `
            <tr>
                <td>${threshold.id}</td>
                <td>${escapeHtml(threshold.name)}</td>
                <td>${accountName}</td>
                <td><span class="label label-info">${threshold.check_type}</span></td>
                <td>${threshold.ok_threshold}ms</td>
                <td>${threshold.warning_threshold}ms</td>
                <td>${threshold.critical_threshold}ms</td>
                <td>${threshold.uptime_threshold || 'N/A'}</td>
                <td>${statusLabel}</td>
                <td>
                    <div class="btn-group btn-group-xs">
                        <button class="btn btn-default" onclick="editThreshold(${threshold.id})" title="Edit">
                            <i class="fa fa-edit"></i>
                        </button>
                        <button class="btn btn-${threshold.enabled ? 'warning' : 'success'}" 
                                onclick="toggleThreshold(${threshold.id}, ${!threshold.enabled})" 
                                title="${threshold.enabled ? 'Disable' : 'Enable'}">
                            <i class="fa fa-${threshold.enabled ? 'pause' : 'play'}"></i>
                        </button>
                        <button class="btn btn-danger" onclick="deleteThreshold(${threshold.id})" title="Delete">
                            <i class="fa fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    });
    
    tbody.html(html);
}

// Filter thresholds
function filterThresholds() {
    loadThresholds();
}

// Show create threshold modal
function showCreateThresholdModal() {
    $('#thresholdModalTitle').text('Add SLA Threshold');
    $('#thresholdForm')[0].reset();
    $('#thresholdId').val('');
    $('#thresholdModal').modal('show');
}

// Edit threshold
function editThreshold(id) {
    const threshold = currentThresholds.find(t => t.id == id);
    if (!threshold) return;
    
    $('#thresholdModalTitle').text('Edit SLA Threshold');
    $('#thresholdId').val(threshold.id);
    $('#thresholdName').val(threshold.name);
    $('#thresholdDescription').val(threshold.description || '');
    $('#thresholdCheckType').val(threshold.check_type);
    $('#thresholdAccount').val(threshold.account_id || '');
    $('#thresholdOk').val(threshold.ok_threshold);
    $('#thresholdWarning').val(threshold.warning_threshold);
    $('#thresholdCritical').val(threshold.critical_threshold);
    $('#thresholdUptime').val(threshold.uptime_threshold || '');
    $('#thresholdUnit').val(threshold.metric_unit || 'milliseconds');
    $('#thresholdEnabled').val(threshold.enabled ? '1' : '0');
    
    $('#thresholdModal').modal('show');
}

// Toggle threshold enabled status
function toggleThreshold(id, enabled) {
    const threshold = currentThresholds.find(t => t.id == id);
    if (!threshold) return;
    
    const data = Object.assign({}, threshold, { enabled: enabled });
    
    $.post('addonmodules.php?module=zeeway&action=api/sla/thresholds', data)
        .done(function(response) {
            if (response.success) {
                showAlert('success', `Threshold ${enabled ? 'enabled' : 'disabled'} successfully`);
                loadThresholds();
            } else {
                showAlert('error', 'Failed to update threshold: ' + (response.error || 'Unknown error'));
            }
        })
        .fail(function() {
            showAlert('error', 'Failed to update threshold. Please try again.');
        });
}

// Delete threshold
function deleteThreshold(id) {
    if (!confirm('Are you sure you want to delete this threshold? This action cannot be undone.')) {
        return;
    }
    
    $.ajax({
        url: 'addonmodules.php?module=zeeway&action=api/sla/thresholds/' + id,
        method: 'DELETE'
    })
    .done(function(response) {
        if (response.success) {
            showAlert('success', 'Threshold deleted successfully');
            loadThresholds();
        } else {
            showAlert('error', 'Failed to delete threshold: ' + (response.error || 'Unknown error'));
        }
    })
    .fail(function() {
        showAlert('error', 'Failed to delete threshold. Please try again.');
    });
}

// Setup form validation
function setupFormValidation() {
    $('#thresholdForm').on('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const data = {};
        for (let [key, value] of formData.entries()) {
            if (value !== '') {
                data[key] = value;
            }
        }
        
        // Validation
        const ok = parseInt(data.ok_threshold);
        const warning = parseInt(data.warning_threshold);
        const critical = parseInt(data.critical_threshold);
        
        if (ok >= warning || warning >= critical) {
            showAlert('error', 'Thresholds must be in ascending order: OK < Warning < Critical');
            return;
        }
        
        if (data.uptime_threshold && (data.uptime_threshold < 0 || data.uptime_threshold > 100)) {
            showAlert('error', 'Uptime threshold must be between 0 and 100');
            return;
        }
        
        // Convert enabled to boolean
        data.enabled = data.enabled === '1';
        
        // Save threshold
        $.post('addonmodules.php?module=zeeway&action=api/sla/thresholds', data)
            .done(function(response) {
                if (response.success) {
                    showAlert('success', 'Threshold saved successfully');
                    $('#thresholdModal').modal('hide');
                    loadThresholds();
                } else {
                    showAlert('error', 'Failed to save threshold: ' + (response.error || 'Unknown error'));
                }
            })
            .fail(function() {
                showAlert('error', 'Failed to save threshold. Please try again.');
            });
    });
}

// Utility functions
function showAlert(type, message) {
    const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
    const alertHtml = `
        <div class="alert ${alertClass} alert-dismissible" role="alert">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            ${escapeHtml(message)}
        </div>
    `;
    
    $('.row:first').after(alertHtml);
    
    // Auto-dismiss after 5 seconds
    setTimeout(function() {
        $('.alert').fadeOut();
    }, 5000);
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>
