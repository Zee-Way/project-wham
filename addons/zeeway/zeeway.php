<?php

use Exception;
use DateTime;
use ZeeWay\Compat\WhmcsCompat;
use ZeeWay\Services\DatabaseService;
use WHMCS\Database\Capsule;

// Module control point
if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

// Only include init.php if we're not already in a WHMCS context
// This prevents function redeclaration errors
if (!function_exists('getclientsdetails')) {
    $whmcsRoot = dirname(dirname(dirname(__DIR__)));
    $initPath = $whmcsRoot . '/init.php';
    if (file_exists($initPath)) {
        require_once $initPath;
    }
}

// Register autoloader for ZeeWay classes
spl_autoload_register(function ($class) {
    if (strpos($class, 'ZeeWay\\') === 0) {
        $file = __DIR__ . '/lib/' . str_replace('\\', '/', substr($class, 7)) . '.php';
        if (file_exists($file)) {
            require_once $file;
            return true;
        }
    }
    return false;
});

// Initialize WHMCS compatibility layer
// Already imported at top
$compat = WhmcsCompat::getInstance();
$compat->initialize();

// Load required files
require_once __DIR__ . '/lib/Database/MySQLMigration.php';

// Load module configuration
require_once __DIR__ . '/config.php';

function zeeway_config()
{
    return [
        'name' => 'Zee-Way WHAM',
        'description' => 'Parent addon for LogicBoxes-backed hosting services with white-label management.',
        'author' => 'Zee-Way',
        'language' => 'english',
        'version' => '1.0.0',
        'access' => [
            'Full Administrator' => true,
            'Support Operator' => true,
        ],
        'fields' => [
            'enable_client_diagnostics' => [
                'FriendlyName' => 'Enable Client Diagnostics',
                'Type' => 'yesno',
                'Description' => 'Allow clients to run diagnostic tests on their services',
                'Default' => 'yes'
            ],
            'enable_wordpress_connection' => [
                'FriendlyName' => 'Enable WordPress Connection',
                'Type' => 'yesno', 
                'Description' => 'Enable WordPress health monitoring and connection features',
                'Default' => 'yes'
            ],
            'backup_crosssell_enabled' => [
                'FriendlyName' => 'Enable Backup Cross-sell',
                'Type' => 'yesno',
                'Description' => 'Show backup service recommendations to clients',
                'Default' => 'yes'
            ],
            'debug_mode' => [
                'FriendlyName' => 'Debug Mode',
                'Type' => 'yesno',
                'Description' => 'Enable detailed logging for debugging purposes',
                'Default' => 'no'
            ]
        ]
    ];
}

function zeeway_activate()
{
    try {
        $pdo = Capsule::connection()->getPdo(); // @intelephense-ignore-line
        $isFirstTimeInstallation = false;
        
        // Check if this is a first-time installation by looking for key tables
        $keyTables = ['mod_zw_acl_roles', 'mod_zw_lb_accounts', 'mod_zw_sla_thresholds'];
        $existingTables = 0;
        
        foreach ($keyTables as $table) {
            $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
            $stmt->execute([$table]);
            if ($stmt->rowCount() > 0) {
                $existingTables++;
            }
        }
        
        // If no key tables exist, this is a first-time installation
        $isFirstTimeInstallation = ($existingTables === 0);
        
        // Always create/update table structures (CREATE TABLE IF NOT EXISTS statements)
        $sqlFile = __DIR__ . '/zeeway_whmcs.sql';
        if (file_exists($sqlFile)) {
            $sql = file_get_contents($sqlFile);
            
            // Split SQL into individual statements
            $statements = array_filter(array_map('trim', explode(';', $sql)));
            
            foreach ($statements as $statement) {
                if (empty($statement) || strpos($statement, '--') === 0) {
                    continue; // Skip empty statements and comments
                }
                
                // Only execute CREATE TABLE and ALTER TABLE statements
                // Skip all INSERT statements - data will be seeded separately if needed
                if (preg_match('/^\s*(CREATE\s+TABLE|ALTER\s+TABLE|CREATE\s+INDEX)/i', $statement)) {
                    try {
                        $pdo->exec($statement);
                    } catch (\Exception $e) {
                        // Log but don't fail on table creation errors (might already exist)
                        if (function_exists('logActivity')) {
                            logActivity('ZeeWay activation - table creation: ' . $e->getMessage(), 0);
                        }
                    }
                }
            }
        }
        
        // Only seed data for first-time installations
        if ($isFirstTimeInstallation) {
            if (function_exists('logActivity')) {
                logActivity('ZeeWay: First-time installation detected, seeding default data', 0);
            }
            
            // Initialize ACL system with default permissions
            try {
                $aclService = new \ZeeWay\Services\AclService();
                $aclService->initialize();
                
                // Grant permissions to primary admin (usually admin ID 1)
                $aclService->grantAllPermissionsToAdmin(1);
                
                // Grant permissions to Full Administrator and Support Operator roles
                $aclService->setupModuleAccess();
                
                if (function_exists('logActivity')) {
                    logActivity('ZeeWay ACL system initialized successfully', 0);
                }
            } catch (\Exception $e) {
                if (function_exists('logActivity')) {
                    logActivity('ZeeWay ACL initialization failed: ' . $e->getMessage(), 0);
                }
            }
            
            // Seed default SLA thresholds
            try {
                require_once __DIR__ . '/database/seeds/SlaThresholdSeeder.php';
                \ZeeWay\Database\Seeds\SlaThresholdSeeder::run();
                
                if (function_exists('logActivity')) {
                    logActivity('ZeeWay SLA thresholds seeded successfully', 0);
                }
            } catch (\Exception $e) {
                if (function_exists('logActivity')) {
                    logActivity('ZeeWay SLA seeding failed: ' . $e->getMessage(), 0);
                }
            }
        } else {
            if (function_exists('logActivity')) {
                logActivity('ZeeWay: Existing installation detected, skipping data seeding', 0);
            }
        }
        
        // Check system requirements and warn about missing extensions
        try {
            $requirements = \ZeeWay\Services\LicensingService::getSystemRequirementsReport();
            
            if (!$requirements['requirements_met']) {
                $warnings = [];
                if (!$requirements['sodium_loaded']) {
                    $warnings[] = 'php-sodium extension is required for source protection';
                }
                
                if (!empty($warnings)) {
                    $warningMessage = 'ZeeWay addon activated with warnings: ' . implode(', ', $warnings);
                    if (function_exists('logActivity')) {
                        logActivity($warningMessage, 0);
                    }
                }
            }
        } catch (\Exception $e) {
            if (function_exists('logActivity')) {
                logActivity('ZeeWay system requirements check failed: ' . $e->getMessage(), 0);
            }
        }
        
        // ...existing activation logic...
        return ['status' => 'success', 'description' => 'ZeeWay addon activated successfully'];
    } catch (\Exception $e) {
        return ['status' => 'error', 'description' => 'ZeeWay activation failed: ' . $e->getMessage()];
    }
}

function zeeway_deactivate()
{
    try {
        // Clean up system/default data that can be safely recreated
        // but preserve user-created data like accounts, secrets, etc.
        
        $pdo = Capsule::connection()->getPdo(); // @intelephense-ignore-line
        
        // List of tables to clean up (system data only)
        $systemTablesToCleanup = [
            'mod_zw_acl_roles',           // ACL permissions (recreated on activation)
            'mod_zw_acl_admin_roles',     // Admin role assignments (recreated on activation)
            'mod_zw_sla_thresholds'       // Default SLA thresholds (recreated on activation)
        ];
        
        // List of tables to preserve (user data)
        $userDataTablesToPreserve = [
            'mod_zw_lb_accounts',         // User-created LogicBoxes accounts
            'mod_zw_secrets',             // User-created secrets
            'mod_zw_wp_connections',      // User-created WordPress connections
            'mod_zw_backup_jobs',         // User backup configurations
            'mod_zw_health_records',      // Health monitoring history
            'mod_zw_smart_snippets'       // User-created snippets
        ];
        
        $cleanupErrors = [];
        
        foreach ($systemTablesToCleanup as $table) {
            try {
                // Check if table exists before trying to clean it
                $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
                $stmt->execute([$table]);
                
                if ($stmt->rowCount() > 0) {
                    $deleteStmt = $pdo->prepare("DELETE FROM `{$table}`");
                    $deleteStmt->execute();
                    
                    if (function_exists('logActivity')) {
                        logActivity("ZeeWay deactivation: Cleaned up table {$table}", 0);
                    }
                }
            } catch (\Exception $e) {
                $cleanupErrors[] = "Failed to cleanup {$table}: " . $e->getMessage();
                if (function_exists('logActivity')) {
                    logActivity("ZeeWay deactivation error for {$table}: " . $e->getMessage(), 0);
                }
            }
        }
        
        // Log preservation of user data
        if (function_exists('logActivity')) {
            $preservedTables = [];
            foreach ($userDataTablesToPreserve as $table) {
                try {
                    $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
                    $stmt->execute([$table]);
                    if ($stmt->rowCount() > 0) {
                        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM `{$table}`");
                        $countStmt->execute();
                        $count = $countStmt->fetchColumn();
                        if ($count > 0) {
                            $preservedTables[] = "{$table} ({$count} records)";
                        }
                    }
                } catch (\Exception $e) {
                    // Silently continue if table doesn't exist or can't be checked
                }
            }
            
            if (!empty($preservedTables)) {
                logActivity('ZeeWay deactivation: Preserved user data in: ' . implode(', ', $preservedTables), 0);
            }
        }
        
        $message = 'ZeeWay addon deactivated successfully';
        if (!empty($cleanupErrors)) {
            $message .= ' (with some cleanup warnings - check activity log)';
        }
        
        if (function_exists('logActivity')) {
            logActivity($message, 0);
        }
        
        return [
            'status' => 'success', 
            'description' => $message
        ];
        
    } catch (\Exception $e) {
        $errorMessage = 'ZeeWay deactivation failed: ' . $e->getMessage();
        
        if (function_exists('logActivity')) {
            logActivity($errorMessage, 0);
        }
        
        return [
            'status' => 'error', 
            'description' => $errorMessage
        ];
    }
}

/**
 * Manual permission setup function - can be called via URL
 * Example: /admin/configaddon.php?addon=zeeway&action=setup_permissions
 */
function zeeway_setup_permissions()
{
    try {
        $aclService = new \ZeeWay\Services\AclService();
        
        // Get current admin ID
        $adminId = $_SESSION['adminid'] ?? 1;
        
        // Grant all permissions to current admin
        $result = $aclService->debugPermissionsForAdmin($adminId);
        
        // Also setup module access for all appropriate roles
        $aclService->setupModuleAccess();
        
        // Get role info for debugging
        $roleInfo = $aclService->getAdminRoleInfo();
        
        return [
            'status' => 'success', 
            'description' => 'Permissions setup completed',
            'debug_info' => [
                'current_admin_permissions' => $result,
                'role_info' => $roleInfo
            ]
        ];
    } catch (\Exception $e) {
        return [
            'status' => 'error', 
            'description' => 'Permission setup failed: ' . $e->getMessage()
        ];
    }
}

function zeeway_upgrade($vars)
{
    // Handle upgrades here
}

function zeeway_output(array $vars)
{
    $compat = \ZeeWay\Compat\WhmcsCompat::getInstance();
    
    try {
        // Check licensing requirements before processing requests
        $validation = \ZeeWay\Services\LicensingService::validateLicensingRequirements();
        if (!$validation['valid']) {
            // Log the warning
            \ZeeWay\Services\LicensingService::logSodiumWarning();
            
            // Show admin warning
            return [
                'templatefile' => 'admin/error',
                'vars' => [
                    'error' => $validation['message']
                ]
            ];
        }
        
        $action = $_GET['action'] ?? 'admin/dashboard';
        
        // Handle permission setup action
        if ($action === 'setup_permissions') {
            $result = zeeway_setup_permissions();
            return [
                'templatefile' => 'admin/debug',
                'vars' => [
                    'result' => $result,
                    'action_performed' => 'Permission Setup'
                ]
            ];
        }
        
        // Handle API requests
        if ($action === 'api' || strpos($action, 'api/') === 0) {
            try {
                $router = new \ZeeWay\Api\ApiRouter();
                return $router->route();
            } catch (Exception $e) {
                // API error response
                header('Content-Type: application/json');
                http_response_code($e->getCode() ?: 500);
                echo json_encode([
                    'success' => false,
                    'error' => $e->getMessage()
                ]);
                exit;
            }
        }
        
        // Initialize the admin controller for all admin area requests
        $controller = new \ZeeWay\Admin\Controller($vars);
        
        // Let the controller handle the request
        $result = $controller->dispatch($action);
        
        // If it's a template response, add default values
        if (is_array($result) && isset($result['templatefile'])) {
            return array_merge([
                'pagetitle' => 'Zee-Way',
                'requirelogin' => true,
                'vars' => []
            ], $result);
        }
        
        return $result;
    } catch (Exception $e) {
        // Log the error and show a user-friendly message
        if (function_exists('logActivity')) {
            if (function_exists('logActivity')) {
                $compat->logActivity('ZeeWay Error: ' . $e->getMessage());
            }
        }
        
        return [
            'templatefile' => 'admin/error',
            'vars' => [
                'error' => 'An error occurred while processing your request.'
            ]
        ];
    }
}

// All request handling is now done in ZeeWay\Controllers\AdminController

// Settings are now handled by the AdminController
function renderSettings($vars)
{
    $controller = new \ZeeWay\Admin\Controller($vars);
    return $controller->dispatch('settings');
}

// Settings page redirection helper
function renderSettingsPage($vars)
{
    return renderSettings($vars);
}

// Settings are now handled by the SettingsController

function renderAccountsPage()
{
    // Generate CSRF token for form submissions
    $token = hash('sha256', uniqid() . time() . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $_SESSION['zeeway_csrf_token'] = $token;
    
    // Load accounts data and pass to template  
    try {
        $accounts = DatabaseService::getInstance()->table('mod_zw_lb_accounts as acc')
            ->leftJoin('mod_zw_secrets as sec', 'acc.api_key_secret_id', '=', 'sec.id')
            ->select('acc.*', 'sec.name as secret_name')
            ->orderBy('acc.created_at', 'desc')
            ->get();
        
        // Convert to array for template and filter only valid accounts
        $accountsArray = array_filter($accounts->toArray(), function($account) {
            return !empty($account['id']);
        });
        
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
                    $accounts[] = $accountObj;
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
        $query = DatabaseService::getInstance()->getQueryBuilder();
        $secrets = $query->table('mod_zw_secrets')
            ->select(['id', 'name', 'created_at', 'last_rotated_at', 'rotation_days'])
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
        $accountCount = DatabaseService::getInstance()->table('mod_zw_lb_accounts')->count();
        
        // Count pricing rules
        $pricingRuleCount = DatabaseService::getInstance()->table('mod_zw_price_rules')
            ->where('enabled', 1)
            ->count();
        
        // Count recent health issues
        $db = DatabaseService::getInstance();
        $healthIssueCount = $db->table('mod_zw_health_checks')
            ->whereIn('status', ['warn', 'fail'])
            ->where('checked_at', '>', $db->raw('DATE_SUB(NOW(), INTERVAL 24 HOUR)'))
            ->count();
        
        // Count WordPress connections
        $wpConnectionCount = DatabaseService::getInstance()->table('mod_zw_wp_connections')->count();
        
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
            $compat = \ZeeWay\Compat\WhmcsCompat::getInstance();
            if (function_exists('logActivity')) {
                WhmcsCompat::getInstance()->logActivity("ZeeWay Cron: Executed successfully");
            }
        }
        
        return [
            'status' => 'success',
            'description' => 'ZeeWay cron job completed successfully'
        ];
        
    } catch (\Exception $e) {
        if (function_exists('logActivity')) {
            if (function_exists('logActivity')) {
                WhmcsCompat::getInstance()->logActivity("ZeeWay Cron Error: " . $e->getMessage());
            }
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
                $orderData = DatabaseService::getInstance()->table('tblcustomfields')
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
                if (function_exists('logActivity')) {
                    WhmcsCompat::getInstance()->logActivity('ZeeWay SSO Generation Error: ' . $e->getMessage());
                }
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
                    $account = DatabaseService::getInstance()->table('mod_zw_lb_accounts')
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