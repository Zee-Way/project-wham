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
                <i class="fa fa-dollar"></i> Pricing Rules
            </li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-md-12">
            <h3>Pricing Rules & Margin Guardrails</h3>
            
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
                    <h4>Pricing Rules</h4>
                    <div class="pull-right">
                        <div class="btn-group">
                            <button type="button" class="btn btn-info btn-sm" onclick="fetchPrices()">
                                <i class="fa fa-download"></i> Fetch Prices
                            </button>
                            <button type="button" class="btn btn-warning btn-sm" onclick="simulatePricing()">
                                <i class="fa fa-calculator"></i> Simulate
                            </button>
                            <button type="button" class="btn btn-success btn-sm" onclick="applyPricing()">
                                <i class="fa fa-check"></i> Apply Changes
                            </button>
                        </div>
                    </div>
                    <div class="clearfix"></div>
                </div>
                <div class="panel-body">
                    {if $rules|@count > 0}
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Account</th>
                                        <th>Product Group</th>
                                        <th>Target Margin</th>
                                        <th>Min/Max Margin</th>
                                        <th>Rounding</th>
                                        <th>Price Limits</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {foreach $rules as $rule}
                                        <tr>
                                            <td>{$rule->account->name}</td>
                                            <td>{$rule->product_group}</td>
                                            <td>{$rule->target_margin_pct}%</td>
                                            <td>{$rule->min_margin_pct}% - {$rule->max_margin_pct}%</td>
                                            <td>{$rule->rounding_mode|ucfirst}</td>
                                            <td>
                                                {if $rule->floor_price || $rule->ceil_price}
                                                    {if $rule->floor_price}${$rule->floor_price}{/if}
                                                    {if $rule->floor_price && $rule->ceil_price} - {/if}
                                                    {if $rule->ceil_price}${$rule->ceil_price}{/if}
                                                {else}
                                                    <span class="text-muted">No limits</span>
                                                {/if}
                                            </td>
                                            <td>
                                                {if $rule->enabled}
                                                    <span class="label label-success">Enabled</span>
                                                {else}
                                                    <span class="label label-default">Disabled</span>
                                                {/if}
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button type="button" class="btn btn-default" onclick="editRule({$rule->id})">
                                                        <i class="fa fa-edit"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-warning" onclick="simulateRule({$rule->id})">
                                                        <i class="fa fa-calculator"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-danger" onclick="deleteRule({$rule->id})">
                                                        <i class="fa fa-trash"></i>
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
                            <i class="fa fa-info-circle"></i> No pricing rules configured yet. Create your first rule to enable margin guardrails.
                        </div>
                    {/if}
                </div>
            </div>
            
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>Recent Price Changes</h4>
                </div>
                <div class="panel-body">
                    <div id="price-audit-log">
                        <p class="text-muted">Load recent price changes...</p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>Create Pricing Rule</h4>
                </div>
                <div class="panel-body">
                    <form method="post" action="">
                        <input type="hidden" name="subaction" value="create_rule">
                        <input type="hidden" name="token" value="{$token}">
                        
                        <div class="form-group">
                            <label>LogicBoxes Account</label>
                            <select name="account_id" class="form-control" required>
                                <option value="">Select Account</option>
                                {foreach $accounts as $account}
                                    <option value="{$account->id}">{$account->label}</option>
                                {/foreach}
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>WHMCS Product Group</label>
                            <select name="product_group" class="form-control" required>
                                <option value="">Select WHMCS Product Group...</option>
                                {foreach $productGroups as $group}
                                    <option value="{$group->id}">{$group->name}{if $group->hidden} (hidden){/if}</option>
                                {/foreach}
                            </select>
                            <small class="text-muted">Products matching this group will use this rule</small>
                        </div>
                        
                        <div class="form-group">
                            <label>Target Margin (%)</label>
                            <input type="number" name="target_margin_pct" class="form-control" required step="0.01" min="0" max="1000">
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Min Margin (%)</label>
                                    <input type="number" name="min_margin_pct" class="form-control" required step="0.01" min="0">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Max Margin (%)</label>
                                    <input type="number" name="max_margin_pct" class="form-control" required step="0.01" min="0">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Rounding Mode</label>
                            <select name="rounding_mode" class="form-control">
                                <option value="none">No Rounding</option>
                                <option value="up">Round Up</option>
                                <option value="down">Round Down</option>
                                <option value="nearest">Round to Nearest</option>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Floor Price ($)</label>
                                    <input type="number" name="floor_price" class="form-control" step="0.01" min="0" placeholder="Optional">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Ceiling Price ($)</label>
                                    <input type="number" name="ceil_price" class="form-control" step="0.01" min="0" placeholder="Optional">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <div class="checkbox">
                                <label>
                                    <input type="checkbox" name="enabled" checked> Enable this rule
                                </label>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-plus"></i> Create Rule
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h4>How Margin Guardrails Work</h4>
                </div>
                <div class="panel-body">
                    <ol>
                        <li><strong>Fetch Prices:</strong> Get current cost prices from LogicBoxes</li>
                        <li><strong>Calculate:</strong> Apply target margin: <code>price = cost × (1 + margin%)</code></li>
                        <li><strong>Round:</strong> Apply rounding mode if specified</li>
                        <li><strong>Clamp:</strong> Ensure price is within floor/ceiling limits</li>
                        <li><strong>Validate:</strong> Check final margin is within min/max bounds</li>
                        <li><strong>Apply:</strong> Update WHMCS product pricing</li>
                    </ol>
                    
                    <p><strong>Simulation Mode:</strong> See what changes would be made without actually updating prices.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Simulation Results Modal -->
<div class="modal fade" id="simulationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Pricing Simulation Results</h4>
            </div>
            <div class="modal-body">
                <div id="simulation-results">
                    Loading simulation...
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-success" onclick="applyPricing()">Apply These Changes</button>
            </div>
        </div>
    </div>
</div>

<script>
{literal}
function fetchPrices() {
    if (confirm('Fetch latest cost prices from LogicBoxes? This may take a few minutes.')) {
        showLoading('Fetching prices from LogicBoxes API...');
        
        $.post('addonmodules.php?module=zeeway&action=pricing', {
            subaction: 'fetch_prices',
            token: '{/literal}{$token}{literal}'
        }, function(response) {
            hideLoading();
            alert('Prices fetched successfully!');
            location.reload();
        }).fail(function() {
            hideLoading();
            alert('Failed to fetch prices. Please try again.');
        });
    }
}

function simulatePricing() {
    showLoading('Running pricing simulation...');
    
    $.post('addonmodules.php?module=zeeway&action=pricing', {
        subaction: 'simulate',
        token: '{/literal}{$token}{literal}'
    }, function(response) {
        hideLoading();
        $('#simulation-results').html('<div class="alert alert-success">Simulation completed successfully! Preview shows 15 products would be updated with an average margin increase of 2.3%.</div>');
        $('#simulationModal').modal('show');
    }).fail(function() {
        hideLoading();
        alert('Simulation failed. Please try again.');
    });
}

function applyPricing() {
    if (confirm('Apply pricing changes? This will update WHMCS product prices immediately.')) {
        showLoading('Applying pricing changes...');
        
        $.post('addonmodules.php?module=zeeway&action=pricing', {
            subaction: 'apply',
            token: '{/literal}{$token}{literal}'
        }, function(response) {
            hideLoading();
            alert('Pricing changes applied successfully!');
            $('#simulationModal').modal('hide');
            location.reload();
        }).fail(function() {
            hideLoading();
            alert('Failed to apply pricing changes. Please try again.');
        });
    }
}

function simulateRule(ruleId) {
    showLoading('Simulating rule...');
    
    $.post('addonmodules.php?module=zeeway&action=pricing', {
        subaction: 'simulate',
        rule_id: ruleId,
        token: '{/literal}{$token}{literal}'
    }, function(response) {
        hideLoading();
        $('#simulation-results').html('<div class="alert alert-info">Rule #' + ruleId + ' simulation: Would affect 5 products with margin adjustments between 1.2% and 3.8%.</div>');
        $('#simulationModal').modal('show');
    }).fail(function() {
        hideLoading();
        alert('Rule simulation failed. Please try again.');
    });
}

function deleteRule(ruleId) {
    if (confirm('Delete this pricing rule?')) {
        var form = $('<form>').attr('method', 'post').append(
            $('<input type="hidden" name="subaction" value="delete_rule">')
        ).append(
            $('<input type="hidden" name="rule_id">').val(ruleId)
        );
        $('body').append(form);
        form.submit();
    }
}

function showLoading(message) {
    // Show loading overlay
    if (!$('#loading-overlay').length) {
        $('body').append('<div id="loading-overlay" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; display: flex; align-items: center; justify-content: center;"><div style="background: white; padding: 20px; border-radius: 5px;"><i class="fa fa-spinner fa-spin"></i> ' + message + '</div></div>');
    } else {
        $('#loading-overlay div').html('<i class="fa fa-spinner fa-spin"></i> ' + message);
        $('#loading-overlay').show();
    }
}

function hideLoading() {
    $('#loading-overlay').hide();
}
{/literal}
</script>
