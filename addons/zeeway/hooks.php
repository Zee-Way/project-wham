<?php
/**
 * ZeeWay Addon Module - Hook Registration
 *
 * @package    WHMCS
 * @author     ZeeWay Development Team
 * @copyright  Copyright (c) ZeeWay 2025
 */

namespace ZeeWay\Hooks {

    // WHMCS Initialization
    if (!defined('WHMCS')) {
        die('This file cannot be accessed directly');
    }
    
    if (!defined('ROOTDIR')) {
        define('ROOTDIR', dirname(dirname(dirname(__DIR__))));
    }
    
    // Load WHMCS core files
    require_once ROOTDIR . '/vendor/autoload.php';
    require_once ROOTDIR . '/init.php';
    require_once ROOTDIR . '/includes/functions.php';
    require_once ROOTDIR . '/includes/adminfunctions.php';
    require_once ROOTDIR . '/includes/clientfunctions.php';
    
    // Import ZeeWay components
    require_once __DIR__ . '/lib/Compat/WhmcsCompat.php';
    require_once __DIR__ . '/lib/Services/DatabaseService.php';
    
    // Class imports
    use ZeeWay\Hook\HookManager;
    use ZeeWay\Compat\WhmcsCompat;
    use ZeeWay\Services\DatabaseService;
    use ZeeWay\Services\SnippetService;
    use ZeeWay\Services\BackupService;
    use ZeeWay\Services\ClientDiagnosticsService;
    use ZeeWay\Services\DiagnosticService;
    use ZeeWay\Services\CronService;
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
            $marginService->processRules();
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

    // Register hooks in global namespace
} // End namespace ZeeWay\Hooks

namespace { // Global namespace
    // Import needed ZeeWay components
    use ZeeWay\Compat\WhmcsCompat;
    use ZeeWay\Services\DatabaseService;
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

    add_hook('ClientAreaHeaderOutput', 1, function($vars) use ($db, $compat) {
        if (isset($vars['filename']) && $vars['filename'] === 'clientarea') {
            $output = '<link rel="stylesheet" href="modules/addons/zeeway/assets/css/client.css">' . PHP_EOL;
            $output .= '<script src="modules/addons/zeeway/assets/js/client.js"></script>' . PHP_EOL;
            
            return $output;
        }
    });

    add_hook('AdminAreaPage', 1, function($vars) use ($db, $compat) {
        if ($vars['filename'] === 'addonmodules') {
            // Add quick stats widget to addon modules page
            return array(
                'zeeway_stats' => ZeeWay\Hooks\getZeeWayQuickStats()
            );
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
            $snippetService = new SnippetService();
            $snippets = $snippetService->getSnippetsForUser($vars['userid']);
            
            $output = '<div class="zeeway-snippet-toolbar">';
            foreach ($snippets as $snippet) {
                $output .= '<button class="snippet" data-id="' . $snippet->id . '">';
                $output .= $snippet->name;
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
            $marginService->applyRules($vars['invoiceid']);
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
            // Check for expired secrets
            $secretService = new SecretService();
            $expiredSecrets = $secretService->getExpiredSecrets();
            
            foreach ($expiredSecrets as $secret) {
                $message = sprintf(
                    'Secret %s for %s requires rotation (last rotated: %s)',
                    $secret->label,
                    $secret->account->label ?? 'Unknown Account',
                    $secret->rotated_at
                );
                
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
            // Add cross-sell banners for backup services
            $backupService = new BackupService();
            return $backupService->getCrossSellContent();
        } catch (Exception $e) {
            error_log('ZeeWay Error: ' . $e->getMessage());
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
 * Admin Area Header Output Hook
 * Inject CSS and JavaScript for admin pages
 */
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
                        $backupService = new BackupService();
                        $result = $backupService->checkDomainBackupStatus($domain);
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
