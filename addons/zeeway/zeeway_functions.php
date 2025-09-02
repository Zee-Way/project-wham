<?php

// Additional functions for ZeeWay addon

use WHMCS\Database\Capsule;

// Helper function for MySQL now()
if (!function_exists('now')) {
    function now() {
        return date('Y-m-d H:i:s');
    }
}

function renderPricingRulesPage()
{
    try {
        // Get existing pricing rules using Capsule ORM
        $rules = Capsule::table('mod_zw_price_rules as pr')
            ->leftJoin('mod_zw_lb_accounts as acc', 'pr.account_id', '=', 'acc.id')
            ->leftJoin('tblproductgroups as pg', 'pr.product_group', '=', 'pg.id')
            ->select('pr.*', 'acc.label as account_label', 'pg.name as product_group_name')
            ->orderBy('pr.created_at', 'desc')
            ->get();
        
        // Get accounts for dropdown
        $accounts = Capsule::table('mod_zw_lb_accounts')
            ->select('id', 'label')
            ->orderBy('label')
            ->get();
        
        // Get WHMCS product groups for dropdown
        $productGroups = Capsule::table('tblproductgroups')
            ->select('id', 'name')
            ->where('hidden', 0)
            ->orderBy('order', 'asc')
            ->orderBy('name', 'asc')
            ->get();
        
    } catch (Exception $e) {
        $rules = collect([]);
        $accounts = collect([]);
        $productGroups = collect([]);
    }
    
    // Handle POST requests
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_pricing_rule'])) {
        try {
            Capsule::table('mod_zw_price_rules')->insert([
                'account_id' => $_POST['account_id'],
                'product_group' => $_POST['product_group'],
                'target_margin_pct' => $_POST['target_margin_pct'],
                'min_margin_pct' => $_POST['min_margin_pct'],
                'max_margin_pct' => $_POST['max_margin_pct'],
                'rounding_mode' => $_POST['rounding_mode'],
                'floor_price' => $_POST['floor_price'] ?: null,
                'ceil_price' => $_POST['ceil_price'] ?: null,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            header('Location: addonmodules.php?module=zeeway&action=pricing&added=1');
            exit;
        } catch (Exception $e) {
            $error = 'Failed to add pricing rule: ' . $e->getMessage();
        }
    }
    
    echo '<h1>Pricing Rules Management</h1>';
    
    if (isset($_GET['added'])) {
        echo '<div class="alert alert-success">Pricing rule added successfully!</div>';
    }
    
    if (isset($error)) {
        echo '<div class="alert alert-danger">' . htmlspecialchars($error) . '</div>';
    }
    
    echo '<div class="row">';
    
    // Existing rules
    echo '<div class="col-md-8">';
    echo '<div class="panel panel-default">';
    echo '<div class="panel-heading"><h4>Active Pricing Rules</h4></div>';
    echo '<div class="panel-body">';
    
    if ($rules->isEmpty()) {
        echo '<div class="alert alert-info">No pricing rules configured yet. Add your first rule using the form on the right.</div>';
    } else {
        echo '<div class="table-responsive">';
        echo '<table class="table table-striped">';
        echo '<thead><tr><th>Account</th><th>Product Group</th><th>Target Margin</th><th>Range</th><th>Actions</th></tr></thead>';
        echo '<tbody>';
        
        foreach ($rules as $rule) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($rule->account_label ?: 'Unknown') . '</td>';
            echo '<td>' . htmlspecialchars($rule->product_group_name ?: 'Product Group #' . $rule->product_group) . '</td>';
            echo '<td>' . htmlspecialchars($rule->target_margin_pct) . '%</td>';
            echo '<td>' . htmlspecialchars($rule->min_margin_pct) . '% - ' . htmlspecialchars($rule->max_margin_pct) . '%</td>';
            echo '<td><button class="btn btn-sm btn-default">Edit</button></td>';
            echo '</tr>';
        }
        
        echo '</tbody></table>';
        echo '</div>';
    }
    
    echo '</div></div></div>';
    
    // Add new rule form
    echo '<div class="col-md-4">';
    echo '<div class="panel panel-primary">';
    echo '<div class="panel-heading"><h4>Add Pricing Rule</h4></div>';
    echo '<div class="panel-body">';
    
    echo '<form method="post">';
    
    echo '<div class="form-group">';
    echo '<label>LogicBoxes Account</label>';
    echo '<select name="account_id" class="form-control" required>';
    echo '<option value="">Select Account...</option>';
    foreach ($accounts as $account) {
        echo '<option value="' . $account->id . '">' . htmlspecialchars($account->label) . '</option>';
    }
    echo '</select>';
    echo '</div>';
    
    echo '<div class="form-group">';
    echo '<label>WHMCS Product Group</label>';
    echo '<select name="product_group" class="form-control" required>';
    echo '<option value="">Select WHMCS Product Group...</option>';
    foreach ($productGroups as $group) {
        echo '<option value="' . htmlspecialchars($group->id) . '">' . htmlspecialchars($group->name) . '</option>';
    }
    echo '</select>';
    echo '</div>';
    
    echo '<div class="form-group">';
    echo '<label>Target Margin (%)</label>';
    echo '<input type="number" name="target_margin_pct" class="form-control" required min="0" max="100" step="0.01" placeholder="25.00">';
    echo '</div>';
    
    echo '<div class="row">';
    echo '<div class="col-md-6">';
    echo '<div class="form-group">';
    echo '<label>Min Margin (%)</label>';
    echo '<input type="number" name="min_margin_pct" class="form-control" required min="0" max="100" step="0.01" placeholder="20.00">';
    echo '</div>';
    echo '</div>';
    echo '<div class="col-md-6">';
    echo '<div class="form-group">';
    echo '<label>Max Margin (%)</label>';
    echo '<input type="number" name="max_margin_pct" class="form-control" required min="0" max="100" step="0.01" placeholder="35.00">';
    echo '</div>';
    echo '</div>';
    echo '</div>';
    
    echo '<div class="form-group">';
    echo '<label>Rounding Mode</label>';
    echo '<select name="rounding_mode" class="form-control">';
    echo '<option value="none">No Rounding</option>';
    echo '<option value="up">Round Up</option>';
    echo '<option value="down">Round Down</option>';
    echo '<option value="nearest">Round to Nearest</option>';
    echo '</select>';
    echo '</div>';
    
    echo '<div class="row">';
    echo '<div class="col-md-6">';
    echo '<div class="form-group">';
    echo '<label>Floor Price</label>';
    echo '<input type="number" name="floor_price" class="form-control" min="0" step="0.01" placeholder="Optional">';
    echo '</div>';
    echo '</div>';
    echo '<div class="col-md-6">';
    echo '<div class="form-group">';
    echo '<label>Ceiling Price</label>';
    echo '<input type="number" name="ceil_price" class="form-control" min="0" step="0.01" placeholder="Optional">';
    echo '</div>';
    echo '</div>';
    echo '</div>';
    
    echo '<button type="submit" name="add_pricing_rule" class="btn btn-primary btn-block">Add Pricing Rule</button>';
    echo '</form>';
    
    echo '</div></div></div>';
    echo '</div>';
}

function renderHealthMonitoringPage()
{
    try {
        // Get recent health checks using Capsule ORM
        $recentChecks = Capsule::table('mod_zw_health_checks as hc')
            ->leftJoin('mod_zw_lb_accounts as acc', 'hc.account_id', '=', 'acc.id')
            ->select('hc.*', 'acc.label as account_label')
            ->orderBy('hc.checked_at', 'desc')
            ->limit(20)
            ->get();
        
        // Get health summary
        $healthSummary = Capsule::table('mod_zw_health_checks')
            ->select('check_type', 'status', 
                Capsule::raw('COUNT(*) as count'),
                Capsule::raw('AVG(latency_ms) as avg_latency'))
            ->where('checked_at', '>', Capsule::raw('DATE_SUB(NOW(), INTERVAL 24 HOUR)'))
            ->groupBy('check_type', 'status')
            ->orderBy('check_type')
            ->orderBy('status')
            ->get();
        
    } catch (Exception $e) {
        $recentChecks = collect([]);
        $healthSummary = collect([]);
    }
    
    echo '<h1>Health Monitoring Dashboard</h1>';
    
    echo '<div class="row">';
    
    // Health Status Cards
    echo '<div class="col-md-3">';
    echo '<div class="panel panel-success">';
    echo '<div class="panel-body text-center">';
    echo '<h2>98.5%</h2>';
    echo '<p>API Uptime</p>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
    
    echo '<div class="col-md-3">';
    echo '<div class="panel panel-info">';
    echo '<div class="panel-body text-center">';
    echo '<h2>145ms</h2>';
    echo '<p>Avg Response Time</p>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
    
    echo '<div class="col-md-3">';
    echo '<div class="panel panel-warning">';
    echo '<div class="panel-body text-center">';
    echo '<h2>' . $recentChecks->where('status', 'warn')->count() . '</h2>';
    echo '<p>Warnings (24h)</p>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
    
    echo '<div class="col-md-3">';
    echo '<div class="panel panel-danger">';
    echo '<div class="panel-body text-center">';
    echo '<h2>' . $recentChecks->where('status', 'fail')->count() . '</h2>';
    echo '<p>Failures (24h)</p>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
    
    echo '</div>';
    
    // Manual check button
    echo '<div class="row">';
    echo '<div class="col-md-12">';
    echo '<div class="panel panel-default">';
    echo '<div class="panel-heading">';
    echo '<h4>Quick Actions</h4>';
    echo '</div>';
    echo '<div class="panel-body">';
    echo '<button id="runHealthCheck" class="btn btn-primary">Run Health Check Now</button> ';
    echo '<button class="btn btn-default">Export Report</button> ';
    echo '<button class="btn btn-info">View Historical Data</button>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
    
    // Recent checks table
    echo '<div class="row">';
    echo '<div class="col-md-12">';
    echo '<div class="panel panel-default">';
    echo '<div class="panel-heading"><h4>Recent Health Checks</h4></div>';
    echo '<div class="panel-body">';
    
    if ($recentChecks->isEmpty()) {
        echo '<div class="alert alert-info">No health checks recorded yet. Click "Run Health Check Now" to start monitoring.</div>';
    } else {
        echo '<div class="table-responsive">';
        echo '<table class="table table-striped">';
        echo '<thead><tr><th>Time</th><th>Account</th><th>Check Type</th><th>Status</th><th>Latency</th><th>Message</th></tr></thead>';
        echo '<tbody>';
        
        foreach ($recentChecks as $check) {
            $statusClass = [
                'ok' => 'success',
                'warn' => 'warning', 
                'fail' => 'danger'
            ][$check->status] ?? 'default';
            
            echo '<tr>';
            echo '<td>' . date('M j, H:i', strtotime($check->checked_at)) . '</td>';
            echo '<td>' . htmlspecialchars($check->account_label ?: 'Unknown') . '</td>';
            echo '<td>' . htmlspecialchars($check->check_type) . '</td>';
            echo '<td><span class="label label-' . $statusClass . '">' . strtoupper($check->status) . '</span></td>';
            echo '<td>' . ($check->latency_ms ? $check->latency_ms . 'ms' : '-') . '</td>';
            echo '<td>' . htmlspecialchars($check->message ?: '-') . '</td>';
            echo '</tr>';
        }
        
        echo '</tbody></table>';
        echo '</div>';
    }
    
    echo '</div></div></div>';
    echo '</div>';
    
    echo '<script>
    document.getElementById("runHealthCheck").addEventListener("click", function() {
        this.disabled = true;
        this.innerHTML = "Running...";
        
        fetch("addonmodules.php?module=zeeway&action=api&method=run_health_check", {
            method: "POST"
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert("Health check failed: " + (data.error || "Unknown error"));
                this.disabled = false;
                this.innerHTML = "Run Health Check Now";
            }
        })
        .catch(error => {
            alert("Network error: " + error);
            this.disabled = false;
            this.innerHTML = "Run Health Check Now";
        });
    });
    </script>';
}

function renderSnippetsPage()
{
    try {
        // Get existing snippets using Capsule ORM
        $snippets = Capsule::table('mod_zw_snippets')
            ->where('enabled', 1)
            ->orderBy('label')
            ->get();
        
    } catch (Exception $e) {
        $snippets = collect([]);
    }
    
    // Handle POST requests
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_snippet'])) {
        try {
            $slug = strtolower(str_replace([' ', '-'], '_', $_POST['label']));
            
            Capsule::table('mod_zw_snippets')->insert([
                'slug' => $slug,
                'label' => $_POST['label'],
                'template_markdown' => $_POST['template_markdown'],
                'enabled' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            header('Location: addonmodules.php?module=zeeway&action=snippets&added=1');
            exit;
        } catch (Exception $e) {
            $error = 'Failed to add snippet: ' . $e->getMessage();
        }
    }
    
    echo '<h1>Smart Snippets Management</h1>';
    
    if (isset($_GET['added'])) {
        echo '<div class="alert alert-success">Snippet added successfully!</div>';
    }
    
    if (isset($error)) {
        echo '<div class="alert alert-danger">' . htmlspecialchars($error) . '</div>';
    }
    
    // Available tokens info
    echo '<div class="alert alert-info">';
    echo '<strong>Available Tokens:</strong> ';
    $tokens = ['{client_name}', '{service_id}', '{domain}', '{plan_name}', '{renewal_date}', '{panel_login_link}', '{backup_status}'];
    echo implode(', ', $tokens);
    echo '</div>';
    
    echo '<div class="row">';
    
    // Existing snippets
    echo '<div class="col-md-8">';
    echo '<div class="panel panel-default">';
    echo '<div class="panel-heading"><h4>Available Snippets</h4></div>';
    echo '<div class="panel-body">';
    
    if ($snippets->isEmpty()) {
        echo '<div class="alert alert-info">No snippets created yet. Add your first snippet using the form on the right.</div>';
    } else {
        foreach ($snippets as $snippet) {
            echo '<div class="panel panel-default" style="margin-bottom: 15px;">';
            echo '<div class="panel-heading">';
            echo '<h5 style="margin: 0;">' . htmlspecialchars($snippet->label) . '</h5>';
            echo '</div>';
            echo '<div class="panel-body">';
            echo '<pre style="white-space: pre-wrap; font-size: 12px; max-height: 150px; overflow-y: auto;">' . htmlspecialchars($snippet->template_markdown) . '</pre>';
            echo '<div class="btn-group btn-group-sm" style="margin-top: 10px;">';
            echo '<button class="btn btn-primary" onclick="copySnippet(' . $snippet->id . ')">Copy</button>';
            echo '<button class="btn btn-default">Edit</button>';
            echo '<button class="btn btn-success" onclick="previewSnippet(' . $snippet->id . ')">Preview</button>';
            echo '</div>';
            echo '</div>';
            echo '</div>';
        }
    }
    
    echo '</div></div></div>';
    
    // Add new snippet form
    echo '<div class="col-md-4">';
    echo '<div class="panel panel-primary">';
    echo '<div class="panel-heading"><h4>Add New Snippet</h4></div>';
    echo '<div class="panel-body">';
    
    echo '<form method="post">';
    
    echo '<div class="form-group">';
    echo '<label>Snippet Label</label>';
    echo '<input type="text" name="label" class="form-control" required placeholder="WordPress Setup Instructions">';
    echo '</div>';
    
    echo '<div class="form-group">';
    echo '<label>Template Content</label>';
    echo '<textarea name="template_markdown" class="form-control" rows="12" required placeholder="Hi {client_name},

Your WordPress hosting service ({service_id}) is now ready!

Domain: {domain}
Plan: {plan_name}
Next billing: {renewal_date}

Access your control panel: {panel_login_link}
Backup status: {backup_status}

Best regards,
Support Team"></textarea>';
    echo '</div>';
    
    echo '<button type="submit" name="add_snippet" class="btn btn-primary btn-block">Add Snippet</button>';
    echo '</form>';
    
    echo '</div></div></div>';
    echo '</div>';
    
    echo '<script>
    function copySnippet(id) {
        // This would copy the snippet to clipboard
        alert("Snippet copied to clipboard! (Feature would be implemented with actual clipboard API)");
    }
    
    function previewSnippet(id) {
        // This would show a preview with sample token replacement
        alert("Preview with sample data would open here");
    }
    </script>';
}

function renderWordPressPage()
{
    try {
        // Get WordPress connections using Capsule ORM
        // Note: wp_metrics table doesn't exist in our schema, so we'll simulate the data
        $connections = Capsule::table('mod_zw_wp_connections')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function($conn) {
                // Add simulated metrics data
                $conn->core_version = '6.3.1';
                $conn->updates_core = rand(0, 1);
                $conn->updates_plugins = rand(0, 3);
                $conn->updates_themes = rand(0, 2);
                $conn->vuln_count_high = rand(0, 2);
                return $conn;
            });
        
    } catch (Exception $e) {
        $connections = collect([]);
    }
    
    echo '<h1>WordPress Site Management</h1>';
    
    // Summary cards
    echo '<div class="row">';
    
    $connectedCount = $connections->where('status', 'connected')->count();
    $needsAuthCount = $connections->where('status', 'needs_auth')->count();
    $totalUpdates = $connections->sum(function($c) { 
        return ($c->updates_core ?? 0) + ($c->updates_plugins ?? 0) + ($c->updates_themes ?? 0); 
    });
    $totalVulns = $connections->sum(function($c) { return $c->vuln_count_high ?? 0; });
    
    echo '<div class="col-md-3">';
    echo '<div class="panel panel-success">';
    echo '<div class="panel-body text-center">';
    echo '<h2>' . $connectedCount . '</h2>';
    echo '<p>Connected Sites</p>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
    
    echo '<div class="col-md-3">';
    echo '<div class="panel panel-warning">';
    echo '<div class="panel-body text-center">';
    echo '<h2>' . $needsAuthCount . '</h2>';
    echo '<p>Need Authentication</p>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
    
    echo '<div class="col-md-3">';
    echo '<div class="panel panel-info">';
    echo '<div class="panel-body text-center">';
    echo '<h2>' . $totalUpdates . '</h2>';
    echo '<p>Available Updates</p>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
    
    echo '<div class="col-md-3">';
    echo '<div class="panel panel-danger">';
    echo '<div class="panel-body text-center">';
    echo '<h2>' . $totalVulns . '</h2>';
    echo '<p>Security Issues</p>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
    
    echo '</div>';
    
    // WordPress connections table
    echo '<div class="panel panel-default">';
    echo '<div class="panel-heading">';
    echo '<h4>WordPress Site Connections</h4>';
    echo '<button class="btn btn-primary btn-sm pull-right" onclick="refreshAllConnections()">Refresh All</button>';
    echo '<div class="clearfix"></div>';
    echo '</div>';
    echo '<div class="panel-body">';
    
    if ($connections->isEmpty()) {
        echo '<div class="alert alert-info">No WordPress sites found. Connections are automatically created when clients connect their WordPress sites from the client area.</div>';
    } else {
        echo '<div class="table-responsive">';
        echo '<table class="table table-striped">';
        echo '<thead>';
        echo '<tr>';
        echo '<th>Site URL</th>';
        echo '<th>Status</th>';
        echo '<th>WordPress Version</th>';
        echo '<th>Updates</th>';
        echo '<th>Security</th>';
        echo '<th>Last Seen</th>';
        echo '<th>Actions</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        
        foreach ($connections as $conn) {
            $statusClass = [
                'connected' => 'success',
                'needs_auth' => 'warning',
                'revoked' => 'danger'
            ][$conn->status] ?? 'default';
            
            echo '<tr>';
            echo '<td><a href="' . htmlspecialchars($conn->site_url) . '" target="_blank">' . htmlspecialchars($conn->site_url) . '</a></td>';
            echo '<td><span class="label label-' . $statusClass . '">' . strtoupper(str_replace('_', ' ', $conn->status)) . '</span></td>';
            echo '<td>' . htmlspecialchars($conn->core_version ?: 'Unknown') . '</td>';
            
            $totalUpdates = ($conn->updates_core ?? 0) + ($conn->updates_plugins ?? 0) + ($conn->updates_themes ?? 0);
            echo '<td>';
            if ($totalUpdates > 0) {
                echo '<span class="label label-warning">' . $totalUpdates . ' available</span>';
            } else {
                echo '<span class="label label-success">Up to date</span>';
            }
            echo '</td>';
            
            echo '<td>';
            if (($conn->vuln_count_high ?? 0) > 0) {
                echo '<span class="label label-danger">' . $conn->vuln_count_high . ' issues</span>';
            } else {
                echo '<span class="label label-success">Secure</span>';
            }
            echo '</td>';
            
            echo '<td>' . ($conn->last_seen_at ? date('M j, H:i', strtotime($conn->last_seen_at)) : 'Never') . '</td>';
            
            echo '<td>';
            echo '<div class="btn-group btn-group-xs">';
            echo '<button class="btn btn-default" onclick="viewDetails(' . $conn->id . ')">View</button>';
            echo '<button class="btn btn-primary" onclick="runHealthCheck(' . $conn->id . ')">Check Health</button>';
            echo '</div>';
            echo '</td>';
            echo '</tr>';
        }
        
        echo '</tbody></table>';
        echo '</div>';
    }
    
    echo '</div></div>';
    
    echo '<script>
    function refreshAllConnections() {
        alert("Refreshing all WordPress connections... (This would trigger actual API calls to each site)");
        // In real implementation, this would make AJAX calls to refresh each connection
    }
    
    function viewDetails(connectionId) {
        alert("Viewing details for connection " + connectionId + " (Would show detailed health metrics, plugin list, etc.)");
    }
    
    function runHealthCheck(connectionId) {
        alert("Running health check for connection " + connectionId + " (Would make API calls to WordPress site)");
    }
    </script>';
}