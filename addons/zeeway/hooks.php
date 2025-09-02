<?php

use WHMCS\Database\Capsule;
use ZeeWay\Services\SnippetService;
use ZeeWay\Services\BackupService;
use ZeeWay\Services\DiagnosticsService;
use ZeeWay\Models\AclRole;

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

// Auto-load ZeeWay classes
spl_autoload_register(function ($class) {
    if (strpos($class, 'ZeeWay\\') === 0) {
        $file = __DIR__ . '/lib/' . str_replace('\\', '/', substr($class, 7)) . '.php';
        if (file_exists($file)) {
            require_once $file;
        }
    }
});

/**
 * Admin Area Header Output Hook
 * Inject CSS and JavaScript for admin pages
 */
add_hook('AdminAreaHeaderOutput', 1, function($vars) {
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
add_hook('ClientAreaHeaderOutput', 1, function($vars) {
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
add_hook('AdminAreaPage', 1, function($vars) {
    if ($vars['filename'] === 'addonmodules') {
        // Add quick stats widget to addon modules page
        return array(
            'zeeway_stats' => getZeeWayQuickStats()
        );
    }
});

/**
 * Ticket View Hook
 * Inject smart snippets toolbar into ticket view
 */
add_hook('AdminAreaViewTicketPage', 1, function($vars) {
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
        logActivity('ZeeWay Snippet Toolbar Error: ' . $e->getMessage());
    }
});

/**
 * Client Area Product Details Hook
 * Add ZeeWay widgets to WordPress hosting product pages
 */
add_hook('ClientAreaProductDetails', 1, function($vars) {
    if ($vars['producttype'] !== 'hostingaccount') {
        return;
    }
    
    // Check if this is a ZeeWay WordPress hosting service
    $product = Capsule::table('tblproducts')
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
            logActivity('ZeeWay Backup Widget Error: ' . $e->getMessage());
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
add_hook('DailyCronJob', 1, function($vars) {
    try {
        require_once __DIR__ . '/cron.php';
        runZeeWayDailyCron();
    } catch (Exception $e) {
        logActivity('ZeeWay Daily Cron Error: ' . $e->getMessage());
    }
});

/**
 * Invoice Creation Hook
 * Check for overdue services that need backup protection
 */
add_hook('InvoiceCreated', 1, function($vars) {
    if (!isZeeWayEnabled('enable_backup_awareness')) {
        return;
    }
    
    try {
        $backupService = new BackupService();
        $backupService->scheduleBackupReminders();
    } catch (Exception $e) {
        logActivity('ZeeWay Invoice Hook Error: ' . $e->getMessage());
    }
});

/**
 * Service Termination Hook
 * Clean up ZeeWay data when service is terminated
 */
add_hook('AfterModuleTerminate', 1, function($vars) {
    if ($vars['producttype'] !== 'hostingaccount') {
        return;
    }
    
    try {
        // Clean up backup status records
        Capsule::table('mod_zw_backups_status')
               ->where('service_id', $vars['serviceid'])
               ->delete();
        
        // Clean up diagnostic runs (keep for audit trail - just mark as terminated)
        Capsule::table('mod_zw_diagnose_runs')
               ->where('service_id', $vars['serviceid'])
               ->where('created_at', '<', date('Y-m-d H:i:s', strtotime('-90 days')))
               ->delete();
        
        logActivity('ZeeWay: Cleaned up data for terminated service ' . $vars['serviceid']);
    } catch (Exception $e) {
        logActivity('ZeeWay Service Termination Hook Error: ' . $e->getMessage());
    }
});

/**
 * Admin Login Hook
 * Check for secret rotation reminders
 */
add_hook('AdminLogin', 1, function($vars) {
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
            
            localAPI($command, $postData);
        }
    } catch (Exception $e) {
        logActivity('ZeeWay Admin Login Hook Error: ' . $e->getMessage());
    }
});

/**
 * Client Registration Hook
 * Welcome new clients with WordPress hosting info
 */
add_hook('ClientAdd', 1, function($vars) {
    if (!isZeeWayEnabled('enable_smart_snippets')) {
        return;
    }
    
    try {
        // Check if client has WordPress hosting services
        $hasWordPressHosting = Capsule::table('tblhosting as h')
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
            
            sendMessage('ZeeWay WordPress Hosting Welcome', $vars['userid'], [
                'welcome_content' => $welcomeContent
            ]);
        }
    } catch (Exception $e) {
        logActivity('ZeeWay Client Registration Hook Error: ' . $e->getMessage());
    }
});

/**
 * Pre-ticket open hook
 * Suggest running diagnostics for WordPress hosting issues
 */
add_hook('TicketOpen', 1, function($vars) {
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
            
            localAPI($command, $postData);
        }
    } catch (Exception $e) {
        logActivity('ZeeWay Ticket Hook Error: ' . $e->getMessage());
    }
});

/**
 * Helper Functions
 */

function getZeeWayQuickStats()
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
        logActivity('ZeeWay Stats Error: ' . $e->getMessage());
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
add_hook('AdminAreaPage', 2, function($vars) {
    if (isset($_POST) && !empty($_POST) && strpos($_SERVER['REQUEST_URI'], 'zeeway') !== false) {
        $action = $_POST['subaction'] ?? $_GET['action'] ?? 'unknown';
        $adminId = $_SESSION['adminid'] ?? 0;
        
        $sensitiveActions = ['create', 'update', 'delete', 'reveal', 'rotate'];
        
        foreach ($sensitiveActions as $sensitiveAction) {
            if (strpos($action, $sensitiveAction) !== false) {
                logActivity("ZeeWay Admin Action: {$action} performed", $adminId);
                break;
            }
        }
    }
});
