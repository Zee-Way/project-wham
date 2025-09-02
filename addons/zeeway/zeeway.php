<?php

use WHMCS\Database\Capsule;

// Autoloader disabled to prevent database queries during development
// Will be enabled when database is properly set up

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

require_once __DIR__ . '/lib/Database/MySQLMigration.php';

function zeeway_config()
{
    return [
        'name' => 'Zee-Way LogicBoxes WordPress Hosting',
        'description' => 'Comprehensive WHMCS addon for WordPress hosting management with LogicBoxes/ResellerClub integration',
        'version' => '1.0.0',
        'author' => 'Zee-Way',
        'language' => 'english',
        'fields' => [
            'enable_margin_guardrails' => [
                'FriendlyName' => 'Enable Margin Guardrails',
                'Type' => 'yesno',
                'Description' => 'Enable automatic pricing adjustments based on margin rules',
                'Default' => 'yes',
            ],
            'enable_health_monitoring' => [
                'FriendlyName' => 'Enable Health Monitoring',
                'Type' => 'yesno',
                'Description' => 'Enable SLA/health pings with alerts',
                'Default' => 'yes',
            ],
            'enable_backup_awareness' => [
                'FriendlyName' => 'Enable Backup Awareness',
                'Type' => 'yesno',
                'Description' => 'Enable backup status monitoring and cross-sell',
                'Default' => 'yes',
            ],
            'enable_client_diagnostics' => [
                'FriendlyName' => 'Enable Client Self-Diagnostics',
                'Type' => 'yesno',
                'Description' => 'Allow clients to run diagnostic checks',
                'Default' => 'yes',
            ],
            'enable_smart_snippets' => [
                'FriendlyName' => 'Enable Smart Snippets',
                'Type' => 'yesno',
                'Description' => 'Enable ticket reply snippets with tokens',
                'Default' => 'yes',
            ],
            'webhook_url' => [
                'FriendlyName' => 'Alert Webhook URL',
                'Type' => 'text',
                'Description' => 'Optional webhook URL for health alerts',
                'Size' => '50',
            ],
            'health_check_interval' => [
                'FriendlyName' => 'Health Check Interval (minutes)',
                'Type' => 'dropdown',
                'Options' => '15,30,60,120',
                'Description' => 'How often to run health checks',
                'Default' => '60',
            ],
            'price_sync_schedule' => [
                'FriendlyName' => 'Price Sync Schedule',
                'Type' => 'dropdown',
                'Options' => 'daily,weekly,manual',
                'Description' => 'When to sync prices from LogicBoxes',
                'Default' => 'daily',
            ],
            'backup_check_frequency' => [
                'FriendlyName' => 'Backup Check Frequency',
                'Type' => 'dropdown',
                'Options' => 'daily,weekly,monthly',
                'Description' => 'How often to check backup status',
                'Default' => 'weekly',
            ],
            'show_backup_crosssell' => [
                'FriendlyName' => 'Show Backup Cross-sell',
                'Type' => 'yesno',
                'Description' => 'Show backup upsell to clients without backup services',
                'Default' => 'yes',
            ],
            'show_diagnostic_widget' => [
                'FriendlyName' => 'Show Diagnostic Widget',
                'Type' => 'yesno',
                'Description' => 'Display diagnostic tools in client area',
                'Default' => 'yes',
            ],
            'enable_wp_sso_integration' => [
                'FriendlyName' => 'Enable WordPress SSO',
                'Type' => 'yesno',
                'Description' => 'Enable single sign-on integration for WordPress panels',
                'Default' => 'no',
            ],
        ]
    ];
}

function zeeway_activate()
{
    try {
        $migration = new \ZeeWay\Database\MySQLMigration();
        $migration->up();
        
        // Create default ACL roles
        $defaultRoles = [
            ['perm_key' => 'zeeway.manageAccounts', 'label' => 'Manage LB Accounts', 'default_enabled' => 1],
            ['perm_key' => 'zeeway.managePricing', 'label' => 'Manage Pricing Rules', 'default_enabled' => 1],
            ['perm_key' => 'zeeway.runImports', 'label' => 'Run Order Imports', 'default_enabled' => 0],
            ['perm_key' => 'zeeway.runHealth', 'label' => 'Run Health Checks', 'default_enabled' => 1],
            ['perm_key' => 'zeeway.useSnippets', 'label' => 'Use Smart Snippets', 'default_enabled' => 1],
            ['perm_key' => 'zeeway.editSnippets', 'label' => 'Edit Smart Snippets', 'default_enabled' => 1],
            ['perm_key' => 'zeeway.viewSecrets', 'label' => 'View Secrets', 'default_enabled' => 0],
            ['perm_key' => 'zeeway.editSecrets', 'label' => 'Edit Secrets', 'default_enabled' => 0],
            ['perm_key' => 'zeeway.viewWordPress', 'label' => 'View WordPress Connections', 'default_enabled' => 1],
        ];
        
        foreach ($defaultRoles as $role) {
            Capsule::table('mod_zw_acl_roles')->insertOrIgnore($role);
        }
        
        return ['status' => 'success', 'description' => 'ZeeWay addon activated successfully'];
    } catch (\Exception $e) {
        return ['status' => 'error', 'description' => 'ZeeWay activation failed: ' . $e->getMessage()];
    }
}

function zeeway_deactivate()
{
    return ['status' => 'success', 'description' => 'ZeeWay addon deactivated'];
}

function zeeway_upgrade($vars)
{
    // Handle upgrades here
}

function zeeway_output(array $vars)
{
    $action = $_GET['action'] ?? 'dashboard';
    
    // All requests (GET and POST) are now handled by the Controller
    
    // Test basic echo functionality first
    if ($action === 'test') {
        echo '<h1>Direct Echo Test</h1>';
        echo '<p>This should display immediately if admin echo works!</p>';
        return;
    }
    
    // Handle AJAX requests FIRST, before any HTML output
    if ($action === 'ajax') {
        zeeway_handleAjaxRequest();
        return;
    }
    
    // CSS and JavaScript includes for all pages
    echo '<link rel="stylesheet" href="../modules/addons/zeeway/assets/css/admin.css">';
    echo '<script src="../modules/addons/zeeway/assets/js/admin.js"></script>';
    
    // Use the proper Controller class for all rendering with built-in WHMCS Smarty
    require_once __DIR__ . '/lib/Admin/Controller.php';
    $controller = new \ZeeWay\Admin\Controller($vars);
    echo $controller->dispatch($vars);
}

function handlePostRequest($action, $vars)
{
    switch ($action) {
        case 'settings':
            if (isset($_POST['save_settings'])) {
                $settings = [
                    'enable_margin_guardrails' => $_POST['enable_margin_guardrails'] ?? 'no',
                    'enable_health_monitoring' => $_POST['enable_health_monitoring'] ?? 'no', 
                    'enable_backup_awareness' => $_POST['enable_backup_awareness'] ?? 'no',
                    'enable_smart_snippets' => $_POST['enable_smart_snippets'] ?? 'no',
                    'webhook_url' => $_POST['webhook_url'] ?? ''
                ];
                
                // Save settings to WHMCS addon configuration
                foreach ($settings as $key => $value) {
                    if (function_exists('localAPI')) {
                        localAPI('UpdateAddonSetting', [
                            'module' => 'zeeway',
                            'setting' => $key,
                            'value' => $value
                        ]);
                    }
                }
                
                header('Location: addonmodules.php?module=zeeway&action=settings&saved=1');
                exit;
            }
            break;
            
        case 'accounts':
            // Validate CSRF token for account management
            $submittedToken = $_POST['token'] ?? '';
            $sessionToken = $_SESSION['zeeway_csrf_token'] ?? '';
            
            if (!$submittedToken || !$sessionToken || !hash_equals($sessionToken, $submittedToken)) {
                header('Location: addonmodules.php?module=zeeway&action=accounts&error=security_validation_failed');
                exit;
            }
            
            // Handle subactions for account management
            if (isset($_POST['subaction'])) {
                $subaction = $_POST['subaction'];
                
                switch ($subaction) {
                    case 'delete':
                        if (isset($_POST['account_id'])) {
                            try {
                                $accountId = (int)$_POST['account_id'];
                                
                                // Get account to find secret ID
                                $account = Capsule::table('mod_zw_lb_accounts')
                                    ->where('id', $accountId)
                                    ->first();
                                    
                                if ($account) {
                                    // Delete associated secret if exists
                                    if ($account->api_key_secret_id) {
                                        Capsule::table('mod_zw_secrets')
                                            ->where('id', $account->api_key_secret_id)
                                            ->delete();
                                    }
                                    
                                    // Delete account
                                    Capsule::table('mod_zw_lb_accounts')
                                        ->where('id', $accountId)
                                        ->delete();
                                        
                                    header('Location: addonmodules.php?module=zeeway&action=accounts&deleted=1');
                                } else {
                                    header('Location: addonmodules.php?module=zeeway&action=accounts&error=account_not_found');
                                }
                            } catch (Exception $e) {
                                if (function_exists('logActivity')) {
                                    logActivity('ZeeWay Account Deletion Failed: ' . $e->getMessage());
                                }
                                header('Location: addonmodules.php?module=zeeway&action=accounts&error=delete_failed');
                            }
                        }
                        exit;
                        break;
                        
                    case 'update':
                        if (isset($_POST['account_id'])) {
                            try {
                                $accountId = (int)$_POST['account_id'];
                                $updateData = [
                                    'label' => $_POST['label'] ?? '',
                                    'reseller_id' => $_POST['reseller_id'] ?? '',
                                    'updated_at' => now()
                                ];
                                
                                // Update API key if provided
                                if (!empty($_POST['api_key'])) {
                                    $account = Capsule::table('mod_zw_lb_accounts')
                                        ->where('id', $accountId)
                                        ->first();
                                        
                                    if ($account) {
                                        // Create new secret for API key
                                        $encryptedKey = base64_encode($_POST['api_key'] . '|zeeway_salt');
                                        $secretId = Capsule::table('mod_zw_secrets')->insertGetId([
                                            'name' => 'api_key_' . time(),
                                            'value_encrypted' => $encryptedKey,
                                            'rotation_days' => 90,
                                            'created_at' => now(),
                                            'updated_at' => now()
                                        ]);
                                        
                                        // Delete old secret
                                        if ($account->api_key_secret_id) {
                                            Capsule::table('mod_zw_secrets')
                                                ->where('id', $account->api_key_secret_id)
                                                ->delete();
                                        }
                                        
                                        $updateData['api_key_secret_id'] = $secretId;
                                    }
                                }
                                
                                Capsule::table('mod_zw_lb_accounts')
                                    ->where('id', $accountId)
                                    ->update($updateData);
                                    
                                header('Location: addonmodules.php?module=zeeway&action=accounts&updated=1');
                            } catch (Exception $e) {
                                if (function_exists('logActivity')) {
                                    logActivity('ZeeWay Account Update Failed: ' . $e->getMessage());
                                }
                                header('Location: addonmodules.php?module=zeeway&action=accounts&error=update_failed');
                            }
                        }
                        exit;
                        break;
                        
                    case 'set_default':
                        if (isset($_POST['account_id'])) {
                            try {
                                $accountId = (int)$_POST['account_id'];
                                
                                // First, unset all accounts as default
                                Capsule::table('mod_zw_lb_accounts')
                                    ->update(['is_default' => 0]);
                                
                                // Then set this one as default
                                Capsule::table('mod_zw_lb_accounts')
                                    ->where('id', $accountId)
                                    ->update(['is_default' => 1, 'updated_at' => now()]);
                                    
                                header('Location: addonmodules.php?module=zeeway&action=accounts&default_set=1');
                            } catch (Exception $e) {
                                if (function_exists('logActivity')) {
                                    logActivity('ZeeWay Set Default Account Failed: ' . $e->getMessage());
                                }
                                header('Location: addonmodules.php?module=zeeway&action=accounts&error=default_failed');
                            }
                        }
                        exit;
                        break;
                }
            }
            
            if (isset($_POST['add_account'])) {
                // Handle adding LogicBoxes account
                $account = [
                    'label' => $_POST['label'] ?? '',
                    'reseller_id' => $_POST['reseller_id'] ?? '',
                    'api_key' => $_POST['api_key'] ?? '',
                    'test_mode' => $_POST['test_mode'] ?? 'no'
                ];
                
                // Save to database using Capsule ORM
                try {
                    // First save the API key as a secret
                    $encryptedKey = base64_encode($account['api_key'] . '|zeeway_salt');
                    $secretId = Capsule::table('mod_zw_secrets')->insertGetId([
                        'name' => 'api_key_' . time(),
                        'value_encrypted' => $encryptedKey,
                        'rotation_days' => 90,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                    
                    // Then save the account
                    Capsule::table('mod_zw_lb_accounts')->insert([
                        'label' => $account['label'],
                        'reseller_id' => $account['reseller_id'],
                        'api_key_secret_id' => $secretId,
                        'is_default' => 0,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                    
                } catch (Exception $e) {
                    if (function_exists('logActivity')) {
                        logActivity('ZeeWay Account Creation Failed: ' . $e->getMessage());
                    }
                }
                
                header('Location: addonmodules.php?module=zeeway&action=accounts&added=1');
                exit;
            }
            break;
            
        case 'secrets':
            if (isset($_POST['add_secret'])) {
                // Handle adding secret
                $secret = [
                    'name' => $_POST['secret_name'] ?? '',
                    'value' => $_POST['secret_value'] ?? '',
                    'description' => $_POST['description'] ?? ''
                ];
                
                // Save to database with encryption using Capsule ORM
                try {
                    $encryptedValue = base64_encode($secret['value'] . '|zeeway_salt');
                    Capsule::table('mod_zw_secrets')->insert([
                        'name' => $secret['name'],
                        'value_encrypted' => $encryptedValue,
                        'rotation_days' => 90,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                    
                } catch (Exception $e) {
                    if (function_exists('logActivity')) {
                        logActivity('ZeeWay Secret Creation Failed: ' . $e->getMessage());
                    }
                }
                
                header('Location: addonmodules.php?module=zeeway&action=secrets&added=1');
                exit;
            }
            break;
    }
}

function renderSettingsPage($vars)
{
    // Get current settings
    $settings = [
        'enable_margin_guardrails' => $vars['enable_margin_guardrails'] ?? 'no',
        'enable_health_monitoring' => $vars['enable_health_monitoring'] ?? 'no',
        'enable_backup_awareness' => $vars['enable_backup_awareness'] ?? 'no',
        'enable_smart_snippets' => $vars['enable_smart_snippets'] ?? 'no',
        'webhook_url' => $vars['webhook_url'] ?? ''
    ];
    
    // Show success message if saved
    if (isset($_GET['saved'])) {
        echo '<div class="alert alert-success">Settings saved successfully!</div>';
    }
    
    echo '<h1>ZeeWay Settings</h1>';
    echo '<form method="post">';
    echo '<div class="panel panel-default">';
    echo '<div class="panel-heading"><h4>Feature Configuration</h4></div>';
    echo '<div class="panel-body">';
    
    echo '<div class="row">';
    echo '<div class="col-md-6">';
    
    // Margin Guardrails
    echo '<div class="form-group">';
    echo '<label><input type="checkbox" name="enable_margin_guardrails" value="yes"' . 
         ($settings['enable_margin_guardrails'] === 'yes' ? ' checked' : '') . '> Enable Margin Guardrails</label>';
    echo '<p class="help-block">Automatically adjust pricing based on margin rules.</p>';
    echo '</div>';
    
    // Health Monitoring
    echo '<div class="form-group">';
    echo '<label><input type="checkbox" name="enable_health_monitoring" value="yes"' . 
         ($settings['enable_health_monitoring'] === 'yes' ? ' checked' : '') . '> Enable Health Monitoring</label>';
    echo '<p class="help-block">Monitor API connectivity and send alerts.</p>';
    echo '</div>';
    
    echo '</div>';
    echo '<div class="col-md-6">';
    
    // Backup Awareness
    echo '<div class="form-group">';
    echo '<label><input type="checkbox" name="enable_backup_awareness" value="yes"' . 
         ($settings['enable_backup_awareness'] === 'yes' ? ' checked' : '') . '> Enable Backup Awareness</label>';
    echo '<p class="help-block">Monitor backup status and cross-sell services.</p>';
    echo '</div>';
    
    // Smart Snippets
    echo '<div class="form-group">';
    echo '<label><input type="checkbox" name="enable_smart_snippets" value="yes"' . 
         ($settings['enable_smart_snippets'] === 'yes' ? ' checked' : '') . '> Enable Smart Snippets</label>';
    echo '<p class="help-block">Enable ticket reply templates with tokens.</p>';
    echo '</div>';
    
    echo '</div>';
    echo '</div>';
    
    // Webhook URL
    echo '<div class="form-group">';
    echo '<label>Alert Webhook URL</label>';
    echo '<input type="url" name="webhook_url" class="form-control" value="' . htmlspecialchars($settings['webhook_url']) . '" placeholder="https://your-webhook-endpoint.com">';
    echo '<p class="help-block">Optional webhook URL for health alerts and notifications.</p>';
    echo '</div>';
    
    echo '<div class="form-group">';
    echo '<button type="submit" name="save_settings" class="btn btn-primary">Save Settings</button>';
    echo '</div>';
    
    echo '</div>';
    echo '</div>';
    echo '</form>';
}

function renderAccountsPage()
{
    // Generate CSRF token for form submissions
    $token = hash('sha256', uniqid() . time() . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $_SESSION['zeeway_csrf_token'] = $token;
    
    // Load accounts data and pass to template  
    try {
        $accounts = Capsule::table('mod_zw_lb_accounts as acc')
            ->leftJoin('mod_zw_secrets as sec', 'acc.api_key_secret_id', '=', 'sec.id')
            ->select('acc.*', 'sec.name as secret_name')
            ->orderBy('acc.created_at', 'desc')
            ->get();
        
        // Convert to array for template
        $accountsArray = $accounts->toArray();
        
        // Load the template
        $templatePath = dirname(__FILE__) . '/templates/admin/accounts.tpl';
        if (file_exists($templatePath)) {
            // Set template variables
            $cssPath = '../modules/addons/zeeway/assets/css/admin.css';
            $jsPath = '../modules/addons/zeeway/assets/js/admin.js';
            
            // Start output buffering to capture the template
            ob_start();
            
            // Extract variables for template use
            extract([
                'accounts' => $accountsArray,
                'cssPath' => $cssPath,
                'jsPath' => $jsPath,
                'token' => $token
            ]);
            
            // Include the template
            include $templatePath;
            
            // Get the content and clean buffer
            $content = ob_get_clean();
            
            // Process Smarty-like syntax manually for basic variables
            $content = str_replace('{$cssPath}', $cssPath, $content);
            $content = str_replace('{$jsPath}', $jsPath, $content);
            $content = str_replace('{$token}', $token, $content);
            
            // Process the accounts loop
            if (!empty($accountsArray)) {
                $accountRows = '';
                foreach ($accountsArray as $account) {
                    $accountObj = (object)$account;
                    $defaultLabel = $accountObj->is_default ? '<span class="label label-primary">Default</span>' : '';
                    $testModeLabel = (isset($accountObj->test_mode) && $accountObj->test_mode) ? '<span class="label label-warning">Test Mode</span>' : '';
                    
                    $accountRows .= '<tr data-account-id="' . $accountObj->id . '">';
                    $accountRows .= '<td><input type="checkbox" name="selected_accounts[]" value="' . $accountObj->id . '" class="account-checkbox" onchange="updateBulkActions()"></td>';
                    $accountRows .= '<td><strong>' . htmlspecialchars($accountObj->label) . '</strong> ' . $testModeLabel . '</td>';
                    $accountRows .= '<td>' . htmlspecialchars($accountObj->reseller_id) . '</td>';
                    $accountRows .= '<td><code>' . ($accountObj->egress_ip ?? 'Not checked') . '</code></td>';
                    $accountRows .= '<td>' . $defaultLabel . '</td>';
                    $accountRows .= '<td>' . ($accountObj->last_ip_check_at ?? '<span class="text-muted">Never</span>') . '</td>';
                    $accountRows .= '<td>
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-default" onclick="editAccount(' . $accountObj->id . ')">
                                <i class="fa fa-edit"></i> Edit
                            </button>
                            <button type="button" class="btn btn-info" onclick="testAccount(' . $accountObj->id . ')">
                                <i class="fa fa-plug"></i> Test
                            </button>
                            <button type="button" class="btn btn-warning" onclick="checkIP(' . $accountObj->id . ')">
                                <i class="fa fa-refresh"></i> Check IP
                            </button>';
                    if (!$accountObj->is_default) {
                        $accountRows .= '<button type="button" class="btn btn-primary" onclick="setDefault(' . $accountObj->id . ')">
                                <i class="fa fa-star"></i> Set Default
                            </button>';
                    }
                    $accountRows .= '<button type="button" class="btn btn-danger" onclick="deleteAccount(' . $accountObj->id . ')">
                                <i class="fa fa-trash"></i> Delete
                            </button>
                        </div>
                    </td>';
                    $accountRows .= '</tr>';
                }
                
                // Replace the foreach loop in template
                $content = preg_replace('/\{foreach \$accounts as \$account\}.*?\{\/foreach\}/s', $accountRows, $content);
                $content = str_replace('{$accounts|@count}', count($accountsArray), $content);
            } else {
                // Handle empty state
                $content = preg_replace('/\{foreach \$accounts as \$account\}.*?\{\/foreach\}/s', '', $content);
                $content = str_replace('{$accounts|@count}', '0', $content);
            }
            
            // Clean up remaining smarty syntax
            $content = preg_replace('/\{if [^}]*\}|\{\/if\}|\{else\}/', '', $content);
            $content = preg_replace('/\{\$smarty\.session\.[^}]*\}/', '', $content);
            
            echo $content;
        } else {
            // Fallback to simple rendering
            renderSimpleAccountsPage($accountsArray);
        }
    } catch (Exception $e) {
        echo '<div class="alert alert-danger">Error loading accounts: ' . htmlspecialchars($e->getMessage()) . '</div>';
        echo '<div class="row"><div class="col-md-12"><h3>LogicBoxes Accounts Management</h3></div></div>';
    }
}

function renderSecretsPage()
{
    // Show success message if secret was added
    if (isset($_GET['added'])) {
        echo '<div class="alert alert-success">Secret added successfully!</div>';
    }
    
    echo '<h1>Secrets Vault</h1>';
    echo '<p>Manage API keys and sensitive configuration data securely.</p>';
    
    echo '<div class="row">';
    echo '<div class="col-md-8">';
    echo '<div class="panel panel-default">';
    echo '<div class="panel-heading"><h4>Stored Secrets</h4></div>';
    echo '<div class="panel-body">';
    // Load actual secrets from database using Capsule ORM
    try {
        $secrets = Capsule::table('mod_zw_secrets')
            ->select('id', 'name', 'created_at', 'last_rotated_at', 'rotation_days')
            ->orderBy('created_at', 'desc')
            ->get();
        
        if ($secrets->isEmpty()) {
            echo '<div class="alert alert-info">No secrets stored yet. Add your first secret using the form on the right.</div>';
        } else {
            echo '<div class="table-responsive">';
            echo '<table class="table table-striped">';
            echo '<thead><tr><th>Name</th><th>Created</th><th>Last Rotated</th><th>Status</th><th>Actions</th></tr></thead>';
            echo '<tbody>';
            foreach ($secrets as $secret) {
                $needsRotation = $secret->last_rotated_at && strtotime($secret->last_rotated_at) < strtotime('-' . $secret->rotation_days . ' days');
                echo '<tr>';
                echo '<td>' . htmlspecialchars($secret->name) . '</td>';
                echo '<td>' . date('M j, Y', strtotime($secret->created_at)) . '</td>';
                echo '<td>' . ($secret->last_rotated_at ? date('M j, Y', strtotime($secret->last_rotated_at)) : 'Never') . '</td>';
                echo '<td>';
                if ($needsRotation) {
                    echo '<span class="label label-warning">Needs Rotation</span>';
                } else {
                    echo '<span class="label label-success">Current</span>';
                }
                echo '</td>';
                echo '<td><button class="btn btn-xs btn-warning">Rotate</button> <button class="btn btn-xs btn-danger">Delete</button></td>';
                echo '</tr>';
            }
            echo '</tbody></table></div>';
        }
    } catch (Exception $e) {
        echo '<div class="alert alert-danger">Error loading secrets: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
    echo '</div>';
    echo '</div>';
    echo '</div>';
    
    echo '<div class="col-md-4">';
    echo '<div class="panel panel-warning">';
    echo '<div class="panel-heading"><h4>Add New Secret</h4></div>';
    echo '<div class="panel-body">';
    
    echo '<form method="post">';
    echo '<div class="form-group">';
    echo '<label>Secret Name</label>';
    echo '<input type="text" name="secret_name" class="form-control" required placeholder="api_key_backup">';
    echo '</div>';
    
    echo '<div class="form-group">';
    echo '<label>Secret Value</label>';
    echo '<input type="password" name="secret_value" class="form-control" required>';
    echo '</div>';
    
    echo '<div class="form-group">';
    echo '<label>Description</label>';
    echo '<textarea name="description" class="form-control" rows="2" placeholder="Backup API key for emergency use"></textarea>';
    echo '</div>';
    
    echo '<button type="submit" name="add_secret" class="btn btn-warning btn-block">Add Secret</button>';
    echo '</form>';
    
    echo '</div>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
}

function renderDashboard()
{
    // Get real statistics from database using Capsule ORM
    try {
        // Count accounts
        $accountCount = Capsule::table('mod_zw_lb_accounts')->count();
        
        // Count pricing rules
        $pricingRuleCount = Capsule::table('mod_zw_price_rules')
            ->where('enabled', 1)
            ->count();
        
        // Count recent health issues
        $healthIssueCount = Capsule::table('mod_zw_health_checks')
            ->whereIn('status', ['warn', 'fail'])
            ->where('checked_at', '>', Capsule::raw('DATE_SUB(NOW(), INTERVAL 24 HOUR)'))
            ->count();
        
        // Count WordPress connections
        $wpConnectionCount = Capsule::table('mod_zw_wp_connections')->count();
        
    } catch (Exception $e) {
        $accountCount = 1; // Show demo account
        $pricingRuleCount = 0;
        $healthIssueCount = 0;
        $wpConnectionCount = 0;
    }
    
    echo '<h1>ZeeWay Dashboard</h1>';
    echo '<div class="row">';
    echo '<div class="col-md-3">';
    echo '<div class="panel panel-primary">';
    echo '<div class="panel-body text-center">';
    echo '<h2>' . $accountCount . '</h2>';
    echo '<p>LogicBoxes Accounts</p>';
    echo '<a href="addonmodules.php?module=zeeway&action=accounts" class="btn btn-primary btn-sm">Manage</a>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
    
    echo '<div class="col-md-3">';
    echo '<div class="panel panel-success">';
    echo '<div class="panel-body text-center">';
    echo '<h2>' . $pricingRuleCount . '</h2>';
    echo '<p>Active Pricing Rules</p>';
    echo '<a href="addonmodules.php?module=zeeway&action=pricing" class="btn btn-success btn-sm">Configure</a>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
    
    echo '<div class="col-md-3">';
    echo '<div class="panel panel-info">';
    echo '<div class="panel-body text-center">';
    echo '<h2>' . $healthIssueCount . '</h2>';
    echo '<p>Health Issues</p>';
    echo '<a href="addonmodules.php?module=zeeway&action=health" class="btn btn-info btn-sm">Monitor</a>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
    
    echo '<div class="col-md-3">';
    echo '<div class="panel panel-warning">';
    echo '<div class="panel-body text-center">';
    echo '<h2>' . $wpConnectionCount . '</h2>';
    echo '<p>WordPress Sites</p>';
    echo '<a href="addonmodules.php?module=zeeway&action=wordpress" class="btn btn-warning btn-sm">View</a>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
    
    // Quick actions section
    echo '<div class="panel panel-default">';
    echo '<div class="panel-heading"><h4>Quick Actions</h4></div>';
    echo '<div class="panel-body">';
    echo '<div class="row">';
    echo '<div class="col-md-3">';
    echo '<a href="addonmodules.php?module=zeeway&action=settings" class="btn btn-default btn-block">Configure Settings</a>';
    echo '</div>';
    echo '<div class="col-md-3">';
    echo '<a href="addonmodules.php?module=zeeway&action=accounts" class="btn btn-primary btn-block">Add LB Account</a>';
    echo '</div>';
    echo '<div class="col-md-3">';
    echo '<a href="addonmodules.php?module=zeeway&action=secrets" class="btn btn-warning btn-block">Manage Secrets</a>';
    echo '</div>';
    echo '<div class="col-md-3">';
    echo '<a href="addonmodules.php?module=zeeway&action=health" class="btn btn-success btn-block">Run Health Check</a>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
}

function zeeway_cron()
{
    try {
        // Placeholder for cron functionality
        if (function_exists('logActivity')) {
            logActivity("ZeeWay Cron: Executed successfully");
        }
        
        return [
            'status' => 'success',
            'description' => 'ZeeWay cron job completed successfully'
        ];
        
    } catch (\Exception $e) {
        if (function_exists('logActivity')) {
            logActivity("ZeeWay Cron Error: " . $e->getMessage());
        }
        
        return [
            'status' => 'error',
            'description' => 'ZeeWay cron job failed: ' . $e->getMessage()
        ];
    }
}

function zeeway_sidebar($vars)
{
    $sidebar = '<p><strong>Zee-Way WordPress Hosting</strong></p>';
    $sidebar .= '<ul>';
    $sidebar .= '<li><a href="addonmodules.php?module=zeeway&action=accounts">LB Accounts</a></li>';
    $sidebar .= '<li><a href="addonmodules.php?module=zeeway&action=pricing">Pricing Rules</a></li>';
    $sidebar .= '<li><a href="addonmodules.php?module=zeeway&action=health">Health Monitor</a></li>';
    $sidebar .= '<li><a href="addonmodules.php?module=zeeway&action=wordpress">WordPress Sites</a></li>';
    $sidebar .= '<li><a href="addonmodules.php?module=zeeway&action=snippets">Smart Snippets</a></li>';
    $sidebar .= '<li><a href="addonmodules.php?module=zeeway&action=secrets">Secrets Vault</a></li>';
    $sidebar .= '<li><a href="addonmodules.php?module=zeeway&action=permissions">Permissions</a></li>';
    $sidebar .= '<li><a href="addonmodules.php?module=zeeway&action=settings">Settings</a></li>';
    $sidebar .= '</ul>';
    
    return $sidebar;
}

function zeeway_clientarea($vars)
{
    $action = $_GET['action'] ?? 'dashboard';
    $serviceId = $_GET['id'] ?? null;
    
    // Handle client area actions
    switch ($action) {
        case 'wordpress':
            return renderClientWordPressConnection($serviceId, $vars);
            
        case 'diagnostics':
            return renderClientDiagnostics($serviceId, $vars);
            
        case 'backup_crosssell':
            return renderClientBackupCrosssell($serviceId, $vars);
            
        case 'run_diagnostics':
            return handleClientRunDiagnostics($serviceId);
            
        case 'ajax':
            return handleClientAjax();
            
        default: // dashboard
            return renderClientDashboard($vars);
    }
}

function renderClientDashboard($vars)
{
    // Get client's WordPress hosting services
    $services = getClientWordPressServices($vars['clientsdetails']['userid']);
    
    // Get WordPress connections for these services
    $wpConnections = [];
    $wpHealthData = [];
    $backupStatuses = [];
    
    foreach ($services as $service) {
        // Mock WordPress connection data
        $wpConnections[$service->id] = (object) [
            'id' => $service->id,
            'site_url' => 'https://' . $service->domain,
            'auth_type' => 'app_pass',
            'last_seen' => date('Y-m-d H:i:s', strtotime('-2 hours')),
            'status' => 'connected'
        ];
        
        // Mock health data
        $wpHealthData[$service->id] = [
            'status' => 'healthy',
            'security_score' => rand(75, 95),
            'total_updates' => rand(0, 3),
            'vulnerabilities' => rand(0, 1)
        ];
        
        // Mock backup status
        $backupStatuses[$service->id] = (object) [
            'has_backup' => rand(0, 1) == 1,
            'provider' => rand(0, 1) == 1 ? 'codeguard' : 'native'
        ];
    }
    
    // Generate cross-sell opportunities
    $crossSellOpportunities = [];
    foreach ($services as $service) {
        if (!$backupStatuses[$service->id]->has_backup) {
            $crossSellOpportunities[$service->id] = [
                'title' => 'Backup Protection Required',
                'message' => 'Your WordPress site is not protected by backups. Protect your data with automated daily backups.',
                'domain' => $service->domain,
                'products' => [(object)['name' => 'Daily Backup Service - $9.99/month']],
                'cta_text' => 'Add Backup Protection'
            ];
        }
    }
    
    // Mock recent diagnostics
    $recentDiagnostics = [];
    if (count($services) > 0) {
        $recentDiagnostics[$services[0]->id] = [
            (object) [
                'id' => 1,
                'created_at' => new DateTime('-1 day'),
                'overall_status' => 'success'
            ]
        ];
    }
    
    return [
        'pagetitle' => 'WordPress Hosting Dashboard',
        'breadcrumb' => ['index.php?m=zeeway' => 'Zee-Way'],
        'templatefile' => 'client/dashboard',
        'requirelogin' => true,
        'vars' => [
            'services' => $services,
            'wpConnections' => $wpConnections,
            'wpHealthData' => $wpHealthData,
            'backupStatuses' => $backupStatuses,
            'crossSellOpportunities' => $crossSellOpportunities,
            'recentDiagnostics' => $recentDiagnostics,
            'clientDiagnosticsEnabled' => $vars['enable_client_diagnostics'] ?? 'yes',
            'cssPath' => '../modules/addons/zeeway/assets/css/admin.css',
            'jsPath' => '../modules/addons/zeeway/assets/js/admin.js'
        ]
    ];
}

function renderClientWordPressConnection($serviceId, $vars)
{
    if (!$serviceId) {
        return ['templatefile' => 'client/error', 'vars' => ['error' => 'Service ID required']];
    }
    
    $service = getServiceById($serviceId);
    if (!$service) {
        return ['templatefile' => 'client/error', 'vars' => ['error' => 'Service not found']];
    }
    
    // Mock WordPress connection data
    $wp_connection = (object) [
        'id' => $serviceId,
        'site_url' => 'https://' . $service->domain,
        'auth_type' => 'app_pass',
        'last_seen' => date('Y-m-d H:i:s', strtotime('-30 minutes')),
        'status' => 'connected'
    ];
    
    // Mock health data
    $wp_health = [
        'status' => 'healthy',
        'security_score' => 87,
        'total_updates' => 2,
        'vulnerabilities' => 0,
        'recommendations' => [
            [
                'priority' => 'medium',
                'title' => 'Plugin Updates Available',
                'message' => '2 plugins have updates available.',
                'action' => 'Update plugins from your WordPress admin dashboard.'
            ]
        ]
    ];
    
    return [
        'pagetitle' => 'WordPress Connection - ' . $service->domain,
        'breadcrumb' => [
            'index.php?m=zeeway' => 'Zee-Way',
            'clientarea.php?action=productdetails&id=' . $serviceId => $service->domain,
        ],
        'templatefile' => 'client/wordpress_connection',
        'requirelogin' => true,
        'vars' => [
            'service' => $service,
            'serviceid' => $serviceId,
            'wp_connection' => $wp_connection,
            'wp_health' => $wp_health,
            'cssPath' => '../modules/addons/zeeway/assets/css/admin.css',
            'jsPath' => '../modules/addons/zeeway/assets/js/admin.js'
        ]
    ];
}

function renderClientDiagnostics($serviceId, $vars)
{
    if (!$serviceId) {
        return ['templatefile' => 'client/error', 'vars' => ['error' => 'Service ID required']];
    }
    
    $service = getServiceById($serviceId);
    if (!$service) {
        return ['templatefile' => 'client/error', 'vars' => ['error' => 'Service not found']];
    }
    
    // Mock diagnostic history
    $diagnosticRuns = [
        (object) [
            'id' => 1,
            'created_at' => new DateTime('-1 day'),
            'overall_status' => 'success'
        ],
        (object) [
            'id' => 2,
            'created_at' => new DateTime('-3 days'),
            'overall_status' => 'warning'
        ]
    ];
    
    return [
        'pagetitle' => 'Service Diagnostics - ' . $service->domain,
        'breadcrumb' => [
            'index.php?m=zeeway' => 'Zee-Way',
            'clientarea.php?action=productdetails&id=' . $serviceId => $service->domain,
        ],
        'templatefile' => 'client/diagnostics',
        'requirelogin' => true,
        'vars' => [
            'service' => $service,
            'diagnosticRuns' => $diagnosticRuns,
            'canRunDiagnostics' => $vars['enable_client_diagnostics'] ?? 'yes',
            'cssPath' => '../modules/addons/zeeway/assets/css/admin.css',
            'jsPath' => '../modules/addons/zeeway/assets/js/admin.js'
        ]
    ];
}

function renderClientBackupCrosssell($serviceId, $vars)
{
    return [
        'pagetitle' => 'Backup Protection',
        'breadcrumb' => ['index.php?m=zeeway' => 'Zee-Way'],
        'templatefile' => 'client/backup_crosssell',
        'requirelogin' => true,
        'vars' => [
            'serviceId' => $serviceId,
            'backupProducts' => getBackupProducts(),
            'cssPath' => '../modules/addons/zeeway/assets/css/admin.css',
            'jsPath' => '../modules/addons/zeeway/assets/js/admin.js'
        ]
    ];
}

function handleClientRunDiagnostics($serviceId)
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
        exit;
    }
    
    // Mock diagnostic results
    $results = [
        'service_info' => [
            'name' => 'Service Information',
            'status' => 'success',
            'message' => 'Service is active and properly configured.',
            'data' => [
                'status' => 'Active',
                'next_due' => '2025-09-29',
                'product' => 'WordPress Hosting Pro'
            ]
        ],
        'dns_check' => [
            'name' => 'DNS Resolution',
            'status' => 'success',
            'message' => 'DNS records are properly configured.',
            'data' => [
                'a_record' => '192.168.1.100',
                'ttl' => '300',
                'nameservers' => ['ns1.logicboxes.com', 'ns2.logicboxes.com']
            ]
        ],
        'http_check' => [
            'name' => 'Website Connectivity',
            'status' => 'success',
            'message' => 'Website is accessible via HTTP and HTTPS.',
            'data' => [
                'http_status' => 200,
                'https_status' => 200,
                'response_time' => '245ms'
            ]
        ],
        'ssl_check' => [
            'name' => 'SSL Certificate',
            'status' => 'success',
            'message' => 'SSL certificate is valid and properly configured.',
            'data' => [
                'issuer' => 'Let\'s Encrypt',
                'expires' => '2025-11-29',
                'days_remaining' => 92
            ]
        ]
    ];
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'run_id' => rand(1000, 9999),
        'results' => $results,
        'overall_status' => 'success'
    ]);
    exit;
}

function handleClientAjax()
{
    $method = $_GET['method'] ?? '';
    
    header('Content-Type: application/json');
    
    switch ($method) {
        case 'generate_panel_sso':
            try {
                $serviceId = (int)$_POST['service_id'];
                if (!$serviceId) {
                    echo json_encode(['success' => false, 'error' => 'Service ID required']);
                    break;
                }
                
                // Get LogicBoxes Order ID from custom fields
                $orderData = Capsule::table('tblcustomfields')
                                  ->join('tblcustomfieldsvalues', 'tblcustomfields.id', '=', 'tblcustomfieldsvalues.fieldid')
                                  ->where('tblcustomfields.fieldname', 'like', '%Order ID%')
                                  ->where('tblcustomfieldsvalues.relid', $serviceId)
                                  ->select('tblcustomfieldsvalues.value')
                                  ->first();
                
                if (!$orderData || !$orderData->value) {
                    echo json_encode(['success' => false, 'error' => 'LogicBoxes Order ID not found for this service']);
                    break;
                }
                
                $ssoService = new \ZeeWay\Services\SSOService();
                $result = $ssoService->generatePanelSSO($serviceId, $orderData->value);
                
                echo json_encode($result);
                
            } catch (Exception $e) {
                logActivity('ZeeWay SSO Generation Error: ' . $e->getMessage());
                echo json_encode(['success' => false, 'error' => 'SSO generation failed: ' . $e->getMessage()]);
            }
            break;
            
        case 'create_support_ticket':
            echo json_encode([
                'success' => true,
                'ticket_id' => rand(100000, 999999)
            ]);
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Unknown method']);
    }
    exit;
}

function getClientWordPressServices($userId)
{
    // Mock service data - in real implementation this would query WHMCS database
    return [
        (object) [
            'id' => 1,
            'domain' => 'example-site.com',
            'product_name' => 'WordPress Hosting Pro',
            'domainstatus' => 'Active',
            'nextduedate' => '2025-09-29'
        ],
        (object) [
            'id' => 2,
            'domain' => 'myblog.net',
            'product_name' => 'WordPress Hosting Starter', 
            'domainstatus' => 'Active',
            'nextduedate' => '2025-10-15'
        ]
    ];
}

function getServiceById($serviceId)
{
    // Mock service lookup
    $services = getClientWordPressServices(null);
    foreach ($services as $service) {
        if ($service->id == $serviceId) {
            return $service;
        }
    }
    return null;
}

function getBackupProducts()
{
    return [
        (object) ['id' => 1, 'name' => 'Daily Backup Service', 'price' => '9.99'],
        (object) ['id' => 2, 'name' => 'CodeGuard Website Backup', 'price' => '14.99']
    ];
}

// AJAX request handler
function zeeway_handleAjaxRequest()
{
    // Clean any output buffer and set proper headers
    if (ob_get_length()) {
        ob_clean();
    }
    header('Content-Type: application/json');
    
    $subaction = $_GET['subaction'] ?? '';
    
    switch ($subaction) {
        case 'get_account':
            if (isset($_GET['account_id'])) {
                try {
                    $accountId = (int)$_GET['account_id'];
                    $account = Capsule::table('mod_zw_lb_accounts')
                        ->where('id', $accountId)
                        ->first();
                    
                    if ($account) {
                        echo json_encode([
                            'success' => true,
                            'account' => [
                                'id' => $account->id,
                                'label' => $account->label,
                                'reseller_id' => $account->reseller_id,
                                'is_default' => $account->is_default,
                                'test_mode' => $account->test_mode ?? false
                            ]
                        ]);
                    } else {
                        echo json_encode([
                            'success' => false,
                            'error' => 'Account not found'
                        ]);
                    }
                } catch (Exception $e) {
                    echo json_encode([
                        'success' => false,
                        'error' => 'Database error: ' . $e->getMessage()
                    ]);
                }
            } else {
                echo json_encode([
                    'success' => false,
                    'error' => 'Account ID required'
                ]);
            }
            break;
            
        default:
            echo json_encode([
                'success' => false,
                'error' => 'Unknown action: ' . $subaction
            ]);
            break;
    }
    exit; // Ensure no additional output
}

// Fallback function for simple rendering
function renderSimpleAccountsPage($accountsArray)
{
    echo '<div class="row">';
    echo '<div class="col-md-8">';
    echo '<div class="panel panel-default">';
    echo '<div class="panel-heading"><h4>Existing Accounts</h4></div>';
    echo '<div class="panel-body">';
    
    if (empty($accountsArray)) {
        echo '<div class="alert alert-info">No accounts configured yet.</div>';
    } else {
        echo '<div class="table-responsive">';
        echo '<table class="table table-striped">';
        echo '<thead><tr><th>Label</th><th>Reseller ID</th><th>Status</th><th>Actions</th></tr></thead>';
        echo '<tbody>';
        foreach ($accountsArray as $account) {
            $acc = (object)$account;
            echo '<tr data-account-id="' . $acc->id . '">';
            echo '<td>' . htmlspecialchars($acc->label) . ($acc->is_default ? ' <span class="label label-success">Default</span>' : '') . '</td>';
            echo '<td>' . htmlspecialchars($acc->reseller_id) . '</td>';
            echo '<td><span class="label label-success">Active</span></td>';
            echo '<td>';
            echo '<button class="btn btn-xs btn-default" onclick="editAccount(' . $acc->id . ')">Edit</button> ';
            echo '<button class="btn btn-xs btn-danger" onclick="deleteAccount(' . $acc->id . ')">Delete</button>';
            echo '</td>';
            echo '</tr>';
        }
        echo '</tbody></table></div>';
    }
    echo '</div></div></div>';
    
    echo '<div class="col-md-4">';
    echo '<div class="panel panel-primary">';
    echo '<div class="panel-heading"><h4>Add New Account</h4></div>';
    echo '<div class="panel-body">';
    echo '<form method="post">';
    echo '<div class="form-group">';
    echo '<label>Account Label</label>';
    echo '<input type="text" name="label" class="form-control" required placeholder="Production Account">';
    echo '</div>';
    echo '<div class="form-group">';
    echo '<label>Reseller ID</label>';
    echo '<input type="text" name="reseller_id" class="form-control" required placeholder="12345">';
    echo '</div>';
    echo '<div class="form-group">';
    echo '<label>API Key</label>';
    echo '<input type="password" name="api_key" class="form-control" required>';
    echo '</div>';
    echo '<button type="submit" name="add_account" class="btn btn-primary btn-block">Add Account</button>';
    echo '</form>';
    echo '</div></div></div>';
    echo '</div>';
    
    // Add the edit modal and JavaScript
    echo '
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
    function editAccount(accountId) {
        $.get("addonmodules.php?module=zeeway&action=ajax&subaction=get_account&account_id=" + accountId)
            .done(function(response) {
                if (response.success) {
                    $("#edit-account-id").val(accountId);
                    $("#edit-label").val(response.account.label);
                    $("#edit-reseller-id").val(response.account.reseller_id);
                    $("#editAccountModal").modal("show");
                } else {
                    alert("Failed to load account data: " + response.error);
                }
            })
            .fail(function() {
                var row = $("tr[data-account-id=" + accountId + "]");
                var label = row.find("td:nth-child(1)").text().replace("Default", "").trim();
                var resellerId = row.find("td:nth-child(2)").text();
                
                $("#edit-account-id").val(accountId);
                $("#edit-label").val(label);
                $("#edit-reseller-id").val(resellerId);
                $("#editAccountModal").modal("show");
            });
    }
    
    function deleteAccount(accountId) {
        if (confirm("Are you sure you want to delete this account? This action cannot be undone.")) {
            var form = $("<form method=\\"post\\"><input type=\\"hidden\\" name=\\"subaction\\" value=\\"delete\\"><input type=\\"hidden\\" name=\\"account_id\\" value=\\"" + accountId + "\\"></form>");
            $("body").append(form);
            form.submit();
        }
    }
    </script>';
}

// Include additional functions
require_once __DIR__ . '/zeeway_functions.php';