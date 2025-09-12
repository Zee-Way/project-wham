<?php
/**
 * ZeeWay Addon Module - Hook Registration
 *
 * @package    WHMCS
 * @author     ZeeWay Development Team
 * @copyright  Copyright (c) ZeeWay 2025
 */

namespace ZeeWay\Hooks {

    use ZeeWay\Services\MarginGuardrails;
    use ZeeWay\Services\HealthMonitor;
    use ZeeWay\Services\PermissionService;
    use ZeeWay\Services\LicenseService;
    use ZeeWay\Services\SnippetService;
    use ZeeWay\Services\DiagnosticService;
    use ZeeWay\Services\SecretService;
    use ZeeWay\Services\BackupService;
    use ZeeWay\Services\CronService;
    use ZeeWay\Helpers\PathHelper;
    use ZeeWay\Controllers\Controller as AdminController;
    use ZeeWay\Services\HookManager;

    // WHMCS Initialization
    if (!defined('WHMCS')) {
        die('This file cannot be accessed directly');
    }
    
    if (!defined('ROOTDIR')) {
        define('ROOTDIR', dirname(dirname(dirname(__DIR__))));
    }
    
    // Load WHMCS core files conditionally to prevent redeclaration errors
    if (file_exists(ROOTDIR . '/vendor/autoload.php')) {
        require_once ROOTDIR . '/vendor/autoload.php';
    }
    
    // Only include init.php if we're not already in a WHMCS context
    if (!function_exists('getclientsdetails')) {
        if (file_exists(ROOTDIR . '/init.php')) {
            require_once ROOTDIR . '/init.php';
        }
    }
    
    // Include function files conditionally
    if (!function_exists('logActivity') && file_exists(ROOTDIR . '/includes/functions.php')) {
        require_once ROOTDIR . '/includes/functions.php';
    }
    if (!function_exists('checkPermission') && file_exists(ROOTDIR . '/includes/adminfunctions.php')) {
        require_once ROOTDIR . '/includes/adminfunctions.php';
    }
    if (!function_exists('encrypt') && file_exists(ROOTDIR . '/includes/clientfunctions.php')) {
        require_once ROOTDIR . '/includes/clientfunctions.php';
    }
    
    // Import ZeeWay components
    require_once __DIR__ . '/lib/Compat/WhmcsCompat.php';
    require_once __DIR__ . '/lib/Services/DatabaseService.php';
    require_once __DIR__ . '/lib/Services/PermissionService.php';
    require_once __DIR__ . '/lib/Services/LicenseService.php';
    require_once __DIR__ . '/lib/Services/HealthService.php';
    require_once __DIR__ . '/lib/Helpers/PathHelper.php';
    require_once __DIR__ . '/lib/Hook/LicensingHooksManager.php';
    require_once __DIR__ . '/lib/Hook/ClientAreaHooksManager.php';
    
    // Class imports
    use ZeeWay\Hook\HookManager as HookManagerNew;
    use ZeeWay\Hook\LicensingHooksManager;
    use ZeeWay\Hook\ClientAreaHooksManager;
    use ZeeWay\Compat\WhmcsCompat;
    use ZeeWay\Services\DatabaseService;
    use ZeeWay\Services\HealthService;
    use ZeeWay\Services\ClientDiagnosticsService;
    use ZeeWay\Models\Account;
    use ZeeWay\Models\PriceRule;
    use ZeeWay\Models\HealthCheck;
    use WHMCS\Database\Capsule;
    use Exception;

    // Initialize core components
    $compat = WhmcsCompat::getInstance();
    $compat->initialize();
    
    // Initialize database service
    $db = DatabaseService::getInstance();

    // Helper functions in ZeeWay namespace
    function runZeeWayDailyCron() {
        global $compat;
        
        // Run margin rules processing
        try {
            $marginService = new MarginGuardrails();
            $marginService->applyPriceUpdates();
        } catch (Exception $e) {
            $compat->logActivity('ZeeWay Margin Rules Error: ' . $e->getMessage());
        }
        
        // Process backup monitoring
        try {
            $backupService = new BackupService();
            $backupService->checkBackups();
        } catch (Exception $e) {
            $compat->logActivity('ZeeWay Backup Monitor Error: ' . $e->getMessage());
        }
        
        // Process health checks
        try {
            $healthService = new HealthMonitor();
            $healthService->processChecks();
        } catch (Exception $e) {
            $compat->logActivity('ZeeWay Health Monitor Error: ' . $e->getMessage());
        }
    }

    function getZeeWayQuickStats() {
        global $compat;
        
        try {
            $stats = [
                'accounts' => Account::query()->count(),
                'active_rules' => PriceRule::query()->where('enabled', 1)->count(),
                'health_issues' => HealthCheck::query()->where('status', 'fail')
                                                      ->where('checked_at', '>', date('Y-m-d H:i:s', strtotime('-24 hours')))
                                                      ->count(),
                'secrets_needing_rotation' => \ZeeWay\Models\Secret::getSecretsNeedingRotation()->count()
            ];
            
            return $stats;
        } catch (Exception $e) {
            $compat->logActivity('ZeeWay Stats Error: ' . $e->getMessage());
            return [];
        }
    }

    function isZeeWayEnabled($setting) {
        try {
            $value = Capsule::table('tbladdonmodules')
                ->where('module', 'zeeway')
                ->where('setting', $setting)
                ->value('value');
                
            return $value === 'on' || $value === '1' || $value === 'yes';
        } catch (Exception $e) {
            return false;
        }
    }

    // Initialize licensing hooks (Phase 3: WHMCS Hooks Integration)
    try {
        $licensingHooks = new LicensingHooksManager();
        $licensingHooks->registerHooks();
    } catch (Exception $e) {
        if (function_exists('logActivity')) {
            logActivity("ZeeWay License Hooks Error: " . $e->getMessage());
        }
    }

    // Initialize client area hooks (Phase 4: Error Handling & UX)
    try {
        $clientAreaHooks = new ClientAreaHooksManager();
        $clientAreaHooks->register();
    } catch (Exception $e) {
        if (function_exists('logActivity')) {
            logActivity("ZeeWay Client Area Hooks Error: " . $e->getMessage());
        }
    }

    // Register hooks in global namespace
} // End namespace ZeeWay\Hooks

namespace { // Global namespace
    // Import needed ZeeWay components
    use ZeeWay\Compat\WhmcsCompat;
    use ZeeWay\Services\DatabaseService;
    use ZeeWay\Services\SnippetService;
    use ZeeWay\Services\DiagnosticService;
    use ZeeWay\Services\MarginGuardrails;
    use ZeeWay\Services\SecretService;
    use ZeeWay\Services\BackupService;
    use ZeeWay\Services\CronService;
    use ZeeWay\Hook\HookManager;
    use ZeeWay\Helpers\PathHelper;
    use WHMCS\Database\Capsule;

    // Get instances
    $compat = WhmcsCompat::getInstance();
    $db = DatabaseService::getInstance();

    // Register hooks
    add_hook('AdminAreaHeaderOutput', 1, function($vars) use ($db, $compat) {
        if (strpos($_SERVER['REQUEST_URI'], 'addonmodules.php') !== false && 
            isset($_GET['module']) && $_GET['module'] === 'zeeway') {
            
            $output = '<link rel="stylesheet" href="../modules/addons/zeeway/assets/css/admin.css">' . PHP_EOL;
            $output .= '<script src="../modules/addons/zeeway/assets/js/admin.js"></script>' . PHP_EOL;
            
            return $output;
        }
    });

/**
 * Client Area Header Output Hook
 * Inject CSS for client area components (if needed)
 */
add_hook('ClientAreaHeaderOutput', 1, function($vars) use ($db, $compat) {
    // Only inject styles if ZeeWay client components are present
    if (isset($_GET['zeeway']) || strpos($_SERVER['REQUEST_URI'], 'zeeway') !== false) {
        return '<link rel="stylesheet" href="./modules/addons/zeeway/assets/css/client.css">' . PHP_EOL;
    }
});

/**
 * Admin Area Page Hook
 * Handle AJAX requests and page-specific functionality
 */
add_hook('AdminAreaPage', 1, function($vars) use ($db, $compat) {
    // Handle ZeeWay admin page functionality
    if (strpos($_SERVER['REQUEST_URI'], 'addonmodules.php') !== false && 
        isset($_GET['module']) && $_GET['module'] === 'zeeway') {
        
        // Check permissions
        if (!\ZeeWay\Services\PermissionService::hasPermission('zeeway.admin_access')) {
            return;
        }
        
        // Handle AJAX requests
        if (isset($_GET['action']) && $_GET['action'] === 'ajax') {
            $handler = new \ZeeWay\Controllers\AdminController();
            echo $handler->dispatch();
            exit;
        }
    }
});    /**
 * Admin Area Client Summary Hook  
 * Add ZeeWay license information to client summary
 */
add_hook('AdminAreaClientSummaryPage', 1, function($vars) {
    if (!\ZeeWay\Services\PermissionService::hasPermission('zeeway.license_view')) {
        return '';
    }
    
    try {
        $clientId = $vars['userid'];
        $licenseService = \ZeeWay\Services\LicenseService::getInstance();
        
        // Get client's ZeeWay services
        $services = $licenseService->getClientServices($clientId);
        
        if (!empty($services)) {
            $customAdminPath = PathHelper::getAdminPath();
            $adminUrl = $customAdminPath . '/addonmodules.php?module=zeeway';
            
            $output = '<div class="panel panel-default">';
            $output .= '<div class="panel-heading">ZeeWay License Services</div>';
            $output .= '<div class="panel-body">';
            $output .= '<div class="row">';
            
            foreach ($services as $service) {
                $statusClass = $service['status'] === 'Active' ? 'label-success' : 'label-warning';
                $output .= '<div class="col-md-6">';
                $output .= '<strong>' . htmlspecialchars($service['domain']) . '</strong><br>';
                $output .= '<span class="label ' . $statusClass . '">' . $service['status'] . '</span> ';
                $output .= '<small>Expires: ' . date('M j, Y', strtotime($service['expires_at'])) . '</small>';
                $output .= '</div>';
            }
            
            $output .= '</div>';
            $output .= '<div class="text-center" style="margin-top: 10px;">';
            $output .= '<a href="' . $adminUrl . '&action=client&id=' . $clientId . '" class="btn btn-sm btn-info">';
            $output .= 'View ZeeWay Details</a>';
            $output .= '</div>';
            $output .= '</div></div>';
            
            return $output;
        }
    } catch (Exception $e) {
        error_log('ZeeWay Client Summary Hook Error: ' . $e->getMessage());
    }
    
    return '';
});

/**
 * Admin Area Security Hook
 * Log sensitive ZeeWay admin actions
 */
add_hook('AdminAreaPage', 2, function($vars) use ($compat) {
    if (isset($_POST) && !empty($_POST) && strpos($_SERVER['REQUEST_URI'], 'zeeway') !== false) {
        $action = $_POST['subaction'] ?? $_GET['action'] ?? 'unknown';
        $adminId = $_SESSION['adminid'] ?? 0;
        
        $sensitiveActions = ['create', 'update', 'delete', 'reveal', 'rotate', 'settings', 'cache_clear'];
        
        foreach ($sensitiveActions as $sensitiveAction) {
            if (strpos($action, $sensitiveAction) !== false) {
                $compat->logActivity("ZeeWay Admin Action: {$action} performed", $adminId);
                break;
            }
        }
    }
});

    add_hook('AdminAreaViewTicketPage', 1, function($vars) use ($db, $compat) {
        try {
            // If ticket involves WordPress hosting
            $product = Capsule::table('tblproducts')
                ->where('servertype', 'zeewaywordpress')
                ->first();

            if ($product && strpos($vars['subject'], 'WordPress') !== false) {
                $replyMessage = PHP_EOL . PHP_EOL;
                $replyMessage .= "Hello, I noticed this ticket is about WordPress hosting. ";
                $replyMessage .= "Have you tried using our diagnostic tools? ";
                $replyMessage .= "You can access the diagnostics tool by going to your service details and clicking 'Run Health Check'.";
                
                // Add internal note to ticket
                $command = 'AddTicketNote';
                $postData = array(
                    'ticketid' => $vars['ticketid'],
                    'message' => 'ZeeWay: Auto-suggestion sent to client regarding diagnostic tools.',
                    'adminid' => 1
                );
                
                $compat->localAPI($command, $postData);
            }
        } catch (Exception $e) {
            $compat->logActivity('ZeeWay Ticket Hook Error: ' . $e->getMessage());
        }
    });

    add_hook('ClientAreaProductDetails', 1, function($vars) use ($db, $compat) {
        try {
            // Add snippet toolbar
            $snippets = \ZeeWay\Models\Snippet::getEnabled();
            
            if ($snippets->isEmpty()) {
                return '';
            }
            
            $output = '<div class="zeeway-snippet-toolbar">';
            foreach ($snippets as $snippet) {
                $output .= '<button class="snippet" data-id="' . $snippet->id . '">';
                $output .= htmlspecialchars($snippet->label);
                $output .= '</button>';
            }
            $output .= '</div>';
            
            return $output;
        } catch (Exception $e) {
            $compat->logActivity('ZeeWay Snippet Toolbar Error: ' . $e->getMessage());
            return '';
        }
    });

    add_hook('DailyCronJob', 1, function($vars) use ($db, $compat) {
        try {
            ZeeWay\Hooks\runZeeWayDailyCron();
        } catch (Exception $e) {
            $compat->logActivity('ZeeWay Daily Cron Error: ' . $e->getMessage());
        }
    });

    add_hook('AfterCronJob', 1, function($vars) use ($db, $compat) {
        try {
            // Run health checks
            $healthService = new DiagnosticService();
            $results = $healthService->getQuickHealthCheck();
            
            if (!empty($results)) {
                $compat->logActivity('ZeeWay Health Check Success');
            }
        } catch (Exception $e) {
            $compat->logActivity('ZeeWay Health Check Error: ' . $e->getMessage());
        }
    });

    add_hook('InvoiceCreated', 1, function($vars) use ($db, $compat) {
        try {
            // Apply margin rules and adjust pricing
            $marginService = new MarginGuardrails();
            $marginService->applyPriceUpdates();
        } catch (Exception $e) {
            $compat->logActivity('ZeeWay Invoice Hook Error: ' . $e->getMessage());
        }
    });

    add_hook('AfterModuleTerminate', 1, function($vars) use ($db, $compat) {
        try {
            // Clean up ZeeWay data for terminated service
            if ($vars['module'] === 'zeewaywordpress') {
                $db->table('mod_zw_connections')
                   ->where('service_id', $vars['serviceid'])
                   ->delete();
                   
                $compat->logActivity('ZeeWay: Cleaned up data for terminated service ' . $vars['serviceid']);
            }
        } catch (Exception $e) {
            $compat->logActivity('ZeeWay Service Termination Hook Error: ' . $e->getMessage());
        }
    });

    add_hook('AdminLogin', 1, function($vars) use ($db, $compat) {
        try {
            // Check for secrets needing rotation
            $secretService = new SecretService();
            $rotationCheck = $secretService->checkRotationReminders();
            
            if ($rotationCheck['count'] > 0) {
                $compat->logActivity('ZeeWay: ' . $rotationCheck['count'] . ' secret(s) need rotation. Reminders sent to admins.');
            }
        } catch (Exception $e) {
            $compat->logActivity('ZeeWay Admin Login Hook Error: ' . $e->getMessage());
        }
    });

    add_hook('ClientAdd', 1, function($vars) use ($db, $compat) {
        try {
            // Check if client has WordPress hosting products
            $product = Capsule::table('tblproducts')
                ->where('servertype', 'zeewaywordpress')
                ->first();
            
            if ($product) {
                // Send welcome email with WordPress hosting tips
                $snippetService = new SnippetService();
                $welcomeContent = $snippetService->renderSnippet('welcome', null, [
                    'client_name' => $vars['firstname'] . ' ' . $vars['lastname'],
                    'client_email' => $vars['email']
                ]);
                
                $compat->sendMessage('ZeeWay WordPress Hosting Welcome', $vars['userid'], [
                    'welcome_content' => $welcomeContent
                ]);
            }
        } catch (Exception $e) {
            $compat->logActivity('ZeeWay Client Registration Hook Error: ' . $e->getMessage());
        }
    });

    add_hook('TicketOpen', 1, function($vars) use ($db, $compat) {
        try {
            // If ticket involves WordPress hosting
            $product = Capsule::table('tblproducts')
                ->where('servertype', 'zeewaywordpress')
                ->first();

            if ($product && strpos($vars['subject'], 'WordPress') !== false) {
                $replyMessage = PHP_EOL . PHP_EOL;
                $replyMessage .= "Hello, I noticed this ticket is about WordPress hosting. ";
                $replyMessage .= "Have you tried using our diagnostic tools? ";
                $replyMessage .= "You can access the diagnostics tool by going to your service details and clicking 'Run Health Check'.";
                
                // Add internal note to ticket
                $command = 'AddTicketNote';
                $postData = array(
                    'ticketid' => $vars['ticketid'],
                    'message' => 'ZeeWay: Auto-suggestion sent to client regarding diagnostic tools.',
                    'adminid' => 1
                );
                
                $compat->localAPI($command, $postData);
            }
        } catch (Exception $e) {
            $compat->logActivity('ZeeWay Ticket Hook Error: ' . $e->getMessage());
        }
    });

    add_hook('ClientAreaPageCart', 1, function($vars) {
        try {
            // Only load backup service in appropriate context to avoid admin function loading
            if (defined('CLIENTAREA') && !defined('ADMINAREA')) {
                // Use a simpler approach for client area to avoid admin dependencies
                return [
                    'crosssell_html' => '<div class="alert alert-info">
                        <strong>Need backups?</strong> Protect your website with our automated backup solutions.
                        <a href="cart.php?gid=backups" class="btn btn-sm btn-primary">Learn More</a>
                    </div>'
                ];
            }
            return '';
        } catch (Exception $e) {
            error_log('ZeeWay Client Hook Error: ' . $e->getMessage());
            return '';
        }
    });

    add_hook('AdminAreaPage', 2, function($vars) use ($compat) {
        if (isset($_POST) && !empty($_POST) && strpos($_SERVER['REQUEST_URI'], 'zeeway') !== false) {
            $action = $_POST['subaction'] ?? $_GET['action'] ?? 'unknown';
            $adminId = $_SESSION['adminid'] ?? 0;
            
            $sensitiveActions = ['create', 'update', 'delete', 'reveal', 'rotate'];
            
            foreach ($sensitiveActions as $sensitiveAction) {
                if (strpos($action, $sensitiveAction) !== false) {
                    $compat->logActivity("ZeeWay Admin Action: {$action} performed", $adminId);
                    break;
                }
            }
        }
    });

// Initialize compatibility layer and services
$compat = \ZeeWay\Compat\WhmcsCompat::getInstance();
$compat->initialize();

// Global database instance
global $db;
$db = \ZeeWay\Services\DatabaseService::getInstance();

// Initialize hooks
$hookManager = HookManager::getInstance();
try {
    $hookManager->initialize();
} catch (Exception $e) {
    error_log('ZeeWay Error: ' . $e->getMessage());
    return;
}

/**
 * Admin Area Menu Hook
 * Add ZeeWay license monitoring to admin sidebar menu
 */
add_hook('AdminAreaMenu', 1, function($vars) {
    if (!\ZeeWay\Services\PermissionService::hasPermission('zeeway.admin_access')) {
        return $vars;
    }
    
    $customAdminPath = \ZeeWay\Helpers\PathHelper::getAdminPath();
    $adminUrl = $customAdminPath . '/addonmodules.php?module=zeeway';
    
    return array_merge_recursive($vars, [
        'Add-ons' => [
            'ZeeWay License Monitor' => [
                'Dashboard' => $adminUrl . '&action=dashboard',
                'License Status' => $adminUrl . '&action=status',
                'System Health' => $adminUrl . '&action=health',
                'Reports' => $adminUrl . '&action=reports',
                'Settings' => $adminUrl . '&action=settings',
                'Diagnostics' => $adminUrl . '&action=diagnostics'
            ]
        ]
    ]);
});

/**
 * Admin Area Home Page Widgets Hook
 * Add ZeeWay license monitoring widgets to admin dashboard
 */
add_hook('AdminAreaHomePageWidgets', 1, function($vars) {
    if (!\ZeeWay\Services\PermissionService::hasPermission('zeeway.dashboard_widgets')) {
        return $vars;
    }
    
    try {
        $licenseService = \ZeeWay\Services\LicenseService::getInstance();
        $healthService = \ZeeWay\Services\HealthService::getInstance();
        
        // Get license status for quick overview
        $licenseStatus = $licenseService->validateLicense();
        $healthStatus = $healthService->getSystemHealth();
        
        $customAdminPath = \ZeeWay\Helpers\PathHelper::getAdminPath();
        $adminUrl = $customAdminPath . '/addonmodules.php?module=zeeway';
        
        // License Status Widget
        $statusColor = $licenseStatus['valid'] ? 'green' : 'red';
        $statusText = $licenseStatus['valid'] ? 'Valid' : 'Invalid';
        $statusIcon = $licenseStatus['valid'] ? 'fa-check-circle' : 'fa-exclamation-triangle';
        
        $widgets['ZeeWay License Status'] = [
            'title' => 'ZeeWay License Status',
            'content' => '
                <div class="widget-content-padded">
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="item-stat">
                                <div class="stat">
                                    <i class="fa ' . $statusIcon . ' fa-2x text-' . $statusColor . '"></i>
                                </div>
                                <div class="stat-text">
                                    <strong>' . $statusText . '</strong><br>
                                    License Status
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="item-stat">
                                <div class="stat">
                                    <span class="text-info" style="font-size: 24px; font-weight: bold;">' . 
                                    ($licenseStatus['expires_at'] ? date('M j', strtotime($licenseStatus['expires_at'])) : 'N/A') . 
                                    '</span>
                                </div>
                                <div class="stat-text">
                                    <strong>Expires</strong><br>
                                    License Expiry
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="widget-footer">
                        <a href="' . $adminUrl . '&action=status" class="btn btn-sm btn-primary">
                            View Details
                        </a>
                    </div>
                </div>
            ',
            'weight' => 110
        ];
        
        // System Health Widget
        $healthColor = $healthStatus['overall_health'] >= 80 ? 'green' : 
                      ($healthStatus['overall_health'] >= 60 ? 'orange' : 'red');
        
        $widgets['ZeeWay System Health'] = [
            'title' => 'ZeeWay System Health',
            'content' => '
                <div class="widget-content-padded">
                    <div class="progress" style="margin-bottom: 15px;">
                        <div class="progress-bar progress-bar-' . $healthColor . '" 
                             style="width: ' . $healthStatus['overall_health'] . '%">
                            ' . round($healthStatus['overall_health']) . '%
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-4 text-center">
                            <i class="fa fa-database fa-lg text-' . 
                            ($healthStatus['database_health'] >= 80 ? 'success' : 'warning') . '"></i><br>
                            <small>Database</small>
                        </div>
                        <div class="col-sm-4 text-center">
                            <i class="fa fa-server fa-lg text-' . 
                            ($healthStatus['api_health'] >= 80 ? 'success' : 'warning') . '"></i><br>
                            <small>API</small>
                        </div>
                        <div class="col-sm-4 text-center">
                            <i class="fa fa-shield fa-lg text-' . 
                            ($healthStatus['security_health'] >= 80 ? 'success' : 'warning') . '"></i><br>
                            <small>Security</small>
                        </div>
                    </div>
                    <div class="widget-footer">
                        <a href="' . $adminUrl . '&action=health" class="btn btn-sm btn-info">
                            View Health Report
                        </a>
                    </div>
                </div>
            ',
            'weight' => 120
        ];
        
        return array_merge($vars, $widgets);
        
    } catch (Exception $e) {
        error_log('ZeeWay Widget Error: ' . $e->getMessage());
        return $vars;
    }
});

/**
 * Admin Area Header Output Hook
 * Inject CSS and JavaScript for admin pages
 */
add_hook('AdminAreaHeaderOutput', 1, function($vars) use ($db, $compat) {
    if (strpos($_SERVER['REQUEST_URI'], 'addonmodules.php') !== false && 
        isset($_GET['module']) && $_GET['module'] === 'zeeway') {
        
        $pathHelper = \ZeeWay\Helpers\PathHelper::getInstance();
        $customAdminPath = $pathHelper->getAdminPath();
        $adminUrl = $pathHelper->getAdminUrl();
        
        $output = '<link rel="stylesheet" href="../modules/addons/zeeway/assets/css/admin.css">' . PHP_EOL;
        
        // Inject JavaScript configuration for dynamic admin paths
        $jsConfig = [
            'baseUrl' => $adminUrl,
            'adminPath' => $customAdminPath,
            'moduleUrl' => $adminUrl . '/addonmodules.php?module=zeeway',
            'ajaxUrl' => $adminUrl . '/addonmodules.php?module=zeeway&action=ajax',
            'assets' => [
                'css' => '../modules/addons/zeeway/assets/css/',
                'js' => '../modules/addons/zeeway/assets/js/',
                'images' => '../modules/addons/zeeway/assets/images/'
            ]
        ];
        
        $output .= '<script type="text/javascript">' . PHP_EOL;
        $output .= 'window.ZeeWayConfig = ' . json_encode($jsConfig) . ';' . PHP_EOL;
        $output .= '</script>' . PHP_EOL;
        
        // Load JavaScript files
        $output .= '<script src="../modules/addons/zeeway/assets/js/admin/dashboard.js"></script>' . PHP_EOL;
        $output .= '<script src="../modules/addons/zeeway/assets/js/admin/reports.js"></script>' . PHP_EOL;
        $output .= '<script src="../modules/addons/zeeway/assets/js/admin/settings.js"></script>' . PHP_EOL;
        $output .= '<script src="../modules/addons/zeeway/assets/js/admin/diagnostics.js"></script>' . PHP_EOL;
        
        return $output;
    }
    
    // Also inject minimal styles for dashboard widgets
    if (strpos($_SERVER['REQUEST_URI'], 'index.php') !== false || 
        strpos($_SERVER['REQUEST_URI'], '/admin/') !== false) {
        
        return '<style>
            .zeeway-widget-status { margin: 10px 0; }
            .zeeway-widget-status .item-stat { text-align: center; margin-bottom: 10px; }
            .zeeway-widget-status .stat { margin-bottom: 5px; }
            .zeeway-widget-status .stat-text { font-size: 12px; }
            .widget-footer { margin-top: 15px; text-align: center; }
        </style>' . PHP_EOL;
    }
});

/**
 * Client Area Header Output Hook
 * Inject CSS and JavaScript for client area
 */
add_hook('ClientAreaHeaderOutput', 1, function($vars) use ($db, $compat) {
    if (isset($_GET['modop']) && $_GET['modop'] === 'custom' && 
        isset($_GET['a']) && $_GET['a'] === 'zeeway') {
        
        $output = '<link rel="stylesheet" href="modules/addons/zeeway/assets/css/client.css">' . PHP_EOL;
        $output .= '<script src="modules/addons/zeeway/assets/js/client.js"></script>' . PHP_EOL;
        
        return $output;
    }
});

/**
 * Admin Area Page Hook
 * Add ZeeWay menu items and widgets to admin area
 */
add_hook('AdminAreaPage', 1, function($vars) use ($db, $compat) {
    if ($vars['filename'] === 'addonmodules') {
        // Add quick stats widget to addon modules page
        return array(
            'zeeway_stats' => getZeeWayQuickStats($compat)
        );
    }
});

/**
 * Ticket View Hook
 * Inject smart snippets toolbar into ticket view
 */
add_hook('AdminAreaViewTicketPage', 1, function($vars) use ($db, $compat) {
    if (!isZeeWayEnabled('enable_smart_snippets')) {
        return;
    }
    
    try {
        $snippetService = new SnippetService();
        $toolbar = $snippetService->injectSnippetToolbar();
        
        // Inject toolbar before reply form
        return array(
            'snippetToolbar' => $toolbar
        );
    } catch (Exception $e) {
        $compat->logActivity('ZeeWay Snippet Toolbar Error: ' . $e->getMessage());
    }
});

/**
 * Client Area Product Details Hook
 * Add ZeeWay widgets to WordPress hosting product pages
 */
add_hook('ClientAreaProductDetails', 1, function($vars) use ($db, $compat) {
    if ($vars['producttype'] !== 'hostingaccount') {
        return;
    }
    
    // Check if this is a ZeeWay WordPress hosting service
    $db = DatabaseService::getInstance();
    $product = $db->table('tblproducts')
                     ->where('id', $vars['packageid'])
                     ->where('servertype', 'zeewaywordpress')
                     ->first();
    
    if (!$product) {
        return;
    }
    
    $widgets = [];
    
    // Add backup awareness widget
    if (isZeeWayEnabled('enable_backup_awareness')) {
        try {
            $backupService = new BackupService();
            $widget = $backupService->generateBackupCrossSellWidget($vars['serviceid']);
            if ($widget) {
                $widgets['backupWidget'] = $widget;
            }
        } catch (Exception $e) {
            $compat->logActivity('ZeeWay Backup Widget Error: ' . $e->getMessage());
        }
    }
    
    // Add diagnostics widget
    if (isZeeWayEnabled('enable_client_diagnostics')) {
        $widgets['diagnosticsEnabled'] = true;
        $widgets['serviceId'] = $vars['serviceid'];
    }
    
    return $widgets;
});

/**
 * Daily Cron Job Hook
 * Run ZeeWay maintenance tasks
 */
add_hook('DailyCronJob', 1, function($vars) use ($db, $compat) {
    try {
        // Run core maintenance tasks
        CronService::executePriceSync();
        CronService::cleanupOldData();
        CronService::checkSecretRotation();

        // Run legacy cron tasks
        require_once __DIR__ . '/cron.php';
        runZeeWayDailyCron();
    } catch (Exception $e) {
        $compat->logActivity('ZeeWay Daily Cron Error: ' . $e->getMessage());
    }
});

/**
 * Regular Health Check Hook (every 15 minutes)
 */
add_hook('AfterCronJob', 1, function($vars) use ($db, $compat) {
    try {
        // Only run if last check was more than 15 minutes ago
        global $db;
        $lastCheck = $db->table('mod_zw_cron_status')
            ->where('task', 'health_check')
            ->value('last_run');
            
        if (!$lastCheck || strtotime($lastCheck) < strtotime('-15 minutes')) {
            // Run WordPress connection probes and health checks
            CronService::probeWordPressConnections();
            
            // Update last run time
            $db->table('mod_zw_cron_status')
                ->updateOrInsert(
                    ['task' => 'health_check'],
                    [
                        'last_run' => date('Y-m-d H:i:s'),
                        'status' => 'success'
                    ]
                );
        }
    } catch (Exception $e) {
        $compat->        $compat->logActivity('ZeeWay Health Check Success');
        
        // Log failure in status table
        $db->table('mod_zw_cron_status')
            ->updateOrInsert(
                ['task' => 'health_check'],
                [
                    'last_run' => date('Y-m-d H:i:s'),
                    'status' => 'error',
                    'error' => $e->getMessage()
                ]
            );
    }
});

/**
 * Invoice Creation Hook
 * Check for overdue services that need backup protection
 */
add_hook('InvoiceCreated', 1, function($vars) use ($db, $compat) {
    if (!isZeeWayEnabled('enable_backup_awareness')) {
        return;
    }
    
    try {
        $backupService = new BackupService();
        $backupService->scheduleBackupReminders();
    } catch (Exception $e) {
        $compat->logActivity('ZeeWay Invoice Hook Error: ' . $e->getMessage());
    }
});

/**
 * Service Termination Hook
 * Clean up ZeeWay data when service is terminated
 */
add_hook('AfterModuleTerminate', 1, function($vars) use ($db, $compat) {
    if ($vars['producttype'] !== 'hostingaccount') {
        return;
    }
    
    try {
        // Clean up backup status records
        $db->table('mod_zw_backups_status')
               ->where('service_id', $vars['serviceid'])
               ->delete();
        
        // Clean up diagnostic runs (keep for audit trail - just mark as terminated)
        $db->table('mod_zw_diagnose_runs')
               ->where('service_id', $vars['serviceid'])
               ->where('created_at', '<', date('Y-m-d H:i:s', strtotime('-90 days')))
               ->delete();
        
        $compat->logActivity('ZeeWay: Cleaned up data for terminated service ' . $vars['serviceid']);
    } catch (Exception $e) {
        $compat->logActivity('ZeeWay Service Termination Hook Error: ' . $e->getMessage());
    }
});

/**
 * Admin Login Hook
 * Check for secret rotation reminders
 */
add_hook('AdminLogin', 1, function($vars) use ($db, $compat) {
    try {
        $secretsNeedingRotation = \ZeeWay\Models\Secret::getSecretsNeedingRotation();
        if (!$secretsNeedingRotation->isEmpty()) {
            $count = $secretsNeedingRotation->count();
            $message = "ZeeWay: {$count} secret(s) need rotation. Please check the Secrets Vault.";
            
            // Add to admin todo list
            $command = 'CreateTodo';
            $postData = array(
                'title' => 'ZeeWay Secret Rotation Required',
                'description' => $message,
                'priority' => 'Medium',
                'duedate' => date('Y-m-d'),
                'admin' => $vars['adminname']
            );
            
            $compat->localAPI($command, $postData);
        }
    } catch (Exception $e) {
        $compat->logActivity('ZeeWay Admin Login Hook Error: ' . $e->getMessage());
    }
});

/**
 * Client Registration Hook
 * Welcome new clients with WordPress hosting info
 */
add_hook('ClientAdd', 1, function($vars) use ($db, $compat) {
    if (!isZeeWayEnabled('enable_smart_snippets')) {
        return;
    }
    
    try {
        // Check if client has WordPress hosting services
        $hasWordPressHosting = $db->table('tblhosting as h')
                                     ->join('tblproducts as p', 'h.packageid', '=', 'p.id')
                                     ->where('h.userid', $vars['userid'])
                                     ->where('p.servertype', 'zeewaywordpress')
                                     ->exists();
        
        if ($hasWordPressHosting) {
            // Send welcome email with WordPress hosting tips
            $snippetService = new SnippetService();
            $welcomeContent = $snippetService->renderSnippet('welcome', null, [
                'client_name' => $vars['firstname'] . ' ' . $vars['lastname'],
                'client_email' => $vars['email']
            ]);
            
            $compat->sendMessage('ZeeWay WordPress Hosting Welcome', $vars['userid'], [
                'welcome_content' => $welcomeContent
            ]);
        }
    } catch (Exception $e) {
        $compat->logActivity('ZeeWay Client Registration Hook Error: ' . $e->getMessage());
    }
});

/**
 * Pre-ticket open hook
 * Suggest running diagnostics for WordPress hosting issues
 */
add_hook('TicketOpen', 1, function($vars) use ($db, $compat) {
    if (!isZeeWayEnabled('enable_client_diagnostics')) {
        return;
    }
    
    try {
        // Check if ticket is related to hosting and mentions common issues
        $ticketSubject = strtolower($vars['subject']);
        $ticketMessage = strtolower($vars['message']);
        
        $hostingKeywords = ['website', 'hosting', 'wordpress', 'site', 'domain', 'ssl', 'email'];
        $issueKeywords = ['down', 'slow', 'error', 'not working', 'problem', 'issue'];
        
        $hasHostingKeyword = false;
        $hasIssueKeyword = false;
        
        foreach ($hostingKeywords as $keyword) {
            if (strpos($ticketSubject . ' ' . $ticketMessage, $keyword) !== false) {
                $hasHostingKeyword = true;
                break;
            }
        }
        
        foreach ($issueKeywords as $keyword) {
            if (strpos($ticketSubject . ' ' . $ticketMessage, $keyword) !== false) {
                $hasIssueKeyword = true;
                break;
            }
        }
        
        if ($hasHostingKeyword && $hasIssueKeyword) {
            // Add auto-reply suggesting diagnostics
            $replyMessage = "Thank you for contacting support. For faster troubleshooting of hosting-related issues, ";
            $replyMessage .= "please consider running the automated diagnostics tool available in your client area. ";
            $replyMessage .= "This can help identify common issues and provide detailed technical information for our support team.\n\n";
            $replyMessage .= "You can access the diagnostics tool by going to your service details and clicking 'Run Health Check'.";
            
            // Add internal note to ticket
            $command = 'AddTicketNote';
            $postData = array(
                'ticketid' => $vars['ticketid'],
                'message' => 'ZeeWay: Auto-suggestion sent to client regarding diagnostic tools.',
                'adminid' => 1
            );
            
            $compat->localAPI($command, $postData);
        }
    } catch (Exception $e) {
        $compat->logActivity('ZeeWay Ticket Hook Error: ' . $e->getMessage());
    }
});

/**
 * Helper Functions
 */

function getZeeWayQuickStats($compat)
{
    try {
        $stats = [
            'accounts' => \ZeeWay\Models\Account::count(),
            'active_rules' => \ZeeWay\Models\PriceRule::where('enabled', 1)->count(),
            'health_issues' => \ZeeWay\Models\HealthCheck::where('status', 'fail')
                                                          ->where('checked_at', '>', date('Y-m-d H:i:s', strtotime('-24 hours')))
                                                          ->count(),
            'secrets_needing_rotation' => \ZeeWay\Models\Secret::getSecretsNeedingRotation()->count()
        ];
        
        return $stats;
    } catch (Exception $e) {
        $compat->logActivity('ZeeWay Stats Error: ' . $e->getMessage());
        return [];
    }
}

function isZeeWayEnabled($setting)
{
    try {
        $value = Capsule::table('tbladdonmodules')
                       ->where('module', 'zeeway')
                       ->where('setting', $setting)
                       ->value('value');
        
        return $value === 'yes';
    } catch (Exception $e) {
        return false;
    }
}

/**
 * AJAX Handler for Frontend Requests
 */
add_hook('ClientAreaPageCart', 1, function($vars) {
    if (isset($_GET['zeeway_ajax'])) {
        header('Content-Type: application/json');
        
        try {
            $method = $_GET['method'] ?? '';
            
            switch ($method) {
                case 'check_domain_backup':
                    $domain = $_GET['domain'] ?? '';
                    if ($domain) {
                        // Simplified client-side backup check to avoid admin dependencies
                        $result = [
                            'status' => 'unknown',
                            'message' => 'Backup status check temporarily unavailable'
                        ];
                        echo json_encode(['success' => true, 'result' => $result]);
                    } else {
                        echo json_encode(['success' => false, 'error' => 'Domain required']);
                    }
                    break;
                    
                default:
                    echo json_encode(['success' => false, 'error' => 'Invalid method']);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        
        exit;
    }
});

/**
 * Security Enhancement Hook
 * Log sensitive admin actions
 */
add_hook('AdminAreaPage', 2, function($vars) use ($compat) {
    if (isset($_POST) && !empty($_POST) && strpos($_SERVER['REQUEST_URI'], 'zeeway') !== false) {
        $action = $_POST['subaction'] ?? $_GET['action'] ?? 'unknown';
        $adminId = $_SESSION['adminid'] ?? 0;
        
        $sensitiveActions = ['create', 'update', 'delete', 'reveal', 'rotate'];
        
        foreach ($sensitiveActions as $sensitiveAction) {
            if (strpos($action, $sensitiveAction) !== false) {
                $compat->logActivity("ZeeWay Admin Action: {$action} performed", $adminId);
                break;
            }
        }
    }
});

} // End global namespace
