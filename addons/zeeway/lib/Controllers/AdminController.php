<?php

namespace ZeeWay\Controllers;

use ZeeWay\Services\TemplateService;
use ZeeWay\Services\SecurityService;
use ZeeWay\Services\AclService;
use ZeeWay\Services\SettingsService;
use ZeeWay\Services\DiagnosticService;
use ZeeWay\Database\DatabaseService;
use ZeeWay\Models\User;
use Exception;

class AdminController
{
    protected $vars;
    private $templateService;
    private $securityService;
    private $aclService;

    public function __construct($vars = [])
    {
        $this->vars = $vars;
        $this->templateService = TemplateService::admin();
        $this->securityService = new SecurityService();
        $this->aclService = new AclService();
    }

    public function dispatch()
    {
        try {
            // Security checks
            $this->performSecurityChecks();
            
            $action = $_GET['action'] ?? 'dashboard';
            $method = $action . 'Action';
            
            if (!method_exists($this, $method)) {
                $method = 'dashboardAction';
            }
            
            return $this->$method();
            
        } catch (Exception $e) {
            error_log('ZeeWay Admin Controller Error: ' . $e->getMessage());
            return $this->templateService->renderError('An error occurred: ' . $e->getMessage());
        }
    }

    /**
     * Perform security checks
     */
    private function performSecurityChecks()
    {
        // Rate limiting
        $identifier = ($_SESSION['adminid'] ?? 'unknown') . '_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        if (!$this->securityService->checkRateLimit($identifier, 10, 60)) {
            throw new Exception('Rate limit exceeded. Please try again later.');
        }

        // CSRF protection for POST requests
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->securityService->requireValidCsrfToken();
        }
    }

    /**
     * Check if current user has permission
     */
    private function requirePermission($permission)
    {
        $user = User::current();
        if (!$user || !$user->hasPermission($permission)) {
            $this->securityService->logSecurityEvent('permission_denied', [
                'permission' => $permission,
                'admin_id' => $user ? $user->id : null
            ]);
            throw new Exception('Access denied. Required permission: ' . $permission);
        }
    }

    protected function dashboardAction()
    {
        $this->requirePermission('zeeway.view_dashboard');

        $vars = [
            'stats' => $this->getDashboardStats(),
            'recent_activities' => $this->getRecentActivities(),
            'quick_actions' => $this->getQuickActions()
        ];

        return $this->templateService->renderAdmin('dashboard', $vars, 'ZeeWay Dashboard');
    }

    protected function settingsAction()
    {
        $this->requirePermission('zeeway.manage_settings');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            return $this->processSettingsUpdate();
        }

        $settingsService = new SettingsService();
        $vars = [
            'settings' => $settingsService->getAllSettings()
        ];

        return $this->templateService->renderAdmin('settings', $vars, 'ZeeWay Settings');
    }

    /**
     * Process settings update
     */
    private function processSettingsUpdate()
    {
        try {
            $settingsService = new SettingsService();
            $settings = $_POST['settings'] ?? [];
            
            // Validate and sanitize settings
            $sanitizedSettings = [];
            foreach ($settings as $key => $value) {
                $sanitizedSettings[$key] = $this->securityService->sanitizeInput($value);
            }
            
            $settingsService->updateSettings($sanitizedSettings);
            
            $this->securityService->logSecurityEvent('settings_updated', [
                'admin_id' => $_SESSION['adminid'] ?? null,
                'settings_count' => count($sanitizedSettings)
            ]);
            
            return $this->templateService->renderAdmin('settings', [
                'settings' => $settingsService->getAllSettings(),
                'success_message' => 'Settings updated successfully'
            ], 'ZeeWay Settings');
            
        } catch (Exception $e) {
            return $this->templateService->renderAdmin('settings', [
                'settings' => (new SettingsService())->getAllSettings(),
                'error_message' => 'Failed to update settings: ' . $e->getMessage()
            ], 'ZeeWay Settings');
        }
    }

    /**
     * Get dashboard statistics
     */
    protected function getDashboardStats()
    {
        try {
            $db = DatabaseService::getInstance();
            $diagnosticService = new DiagnosticService();
            $quickHealth = $diagnosticService->getQuickHealthCheck();
            
            return [
                'accountCount' => $db->table('mod_zw_lb_accounts')->count(),
                'pricingRuleCount' => $db->table('mod_zw_price_rules')
                    ->where('enabled', 1)
                    ->count(),
                'healthStatus' => $quickHealth['overall_status'] ?? 'unknown',
                'healthIssueCount' => count(array_filter($quickHealth['checks'] ?? [], function($check) {
                    return in_array($check['status'], ['warning', 'error']);
                })),
                'wpConnectionCount' => $db->table('mod_zw_wp_connections')->count()
            ];
        } catch (Exception $e) {
            error_log('ZeeWay Dashboard Stats Error: ' . $e->getMessage());
            return [
                'accountCount' => 0,
                'pricingRuleCount' => 0,
                'healthStatus' => 'error',
                'healthIssueCount' => 0,
                'wpConnectionCount' => 0
            ];
        }
    }

    /**
     * Get recent activities
     */
    private function getRecentActivities()
    {
        try {
            $db = DatabaseService::getInstance();
            return $db->table('tblactivitylog')
                ->where('description', 'like', 'ZeeWay%')
                ->orderBy('date', 'desc')
                ->limit(10)
                ->get();
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Get quick actions for dashboard
     */
    private function getQuickActions()
    {
        $user = User::current();
        $actions = [];
        
        if ($user && $user->hasPermission('zeeway.manage_accounts')) {
            $actions[] = [
                'title' => 'Add Account',
                'url' => 'addonmodules.php?module=zeeway&action=accounts&subaction=add',
                'icon' => 'fa-plus',
                'class' => 'btn-primary'
            ];
        }
        
        if ($user && $user->hasPermission('zeeway.view_diagnostics')) {
            $actions[] = [
                'title' => 'Run Diagnostics',
                'url' => 'addonmodules.php?module=zeeway&action=diagnostics&subaction=run',
                'icon' => 'fa-heartbeat',
                'class' => 'btn-info'
            ];
        }
        
        return $actions;
    }

    /**
     * Handle AJAX requests
     */
    protected function ajaxAction()
    {
        $this->requirePermission('zeeway.admin_access');
        
        header('Content-Type: application/json');
        
        try {
            $subaction = $_GET['subaction'] ?? $_POST['subaction'] ?? '';
            
            switch ($subaction) {
                case 'get_stats':
                    return json_encode([
                        'success' => true,
                        'data' => $this->getDashboardStats()
                    ]);
                    
                case 'validate_settings':
                    $settings = $_POST['settings'] ?? [];
                    // TODO: Implement settings validation
                    return json_encode([
                        'success' => true,
                        'valid' => true
                    ]);
                    
                default:
                    return json_encode([
                        'success' => false,
                        'error' => 'Unknown AJAX action: ' . $subaction
                    ]);
            }
            
        } catch (Exception $e) {
            return json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
}
