<?php

namespace ZeeWay\Controllers\Admin;

use ZeeWay\Services\HealthService;
use ZeeWay\Services\TemplateService;
use ZeeWay\Services\SecurityService;
use ZeeWay\Compat\WhmcsHelper;
use ZeeWay\Traits\HasPermissions;
use Exception;

class HealthController
{
    use HasPermissions;
    
    private $healthService;
    private $templateService;
    private $securityService;
    private $whmcsHelper;
    
    public function __construct()
    {
        $this->healthService = new HealthService();
        $this->templateService = new TemplateService();
        $this->securityService = new SecurityService();
        $this->whmcsHelper = WhmcsHelper::getInstance();
    }
    
    /**
     * Health monitoring dashboard
     */
    public function index()
    {
        $this->requirePermission('zw.health.view');
        
        try {
            // Get health summary for all check types
            $healthSummary = $this->healthService->getHealthSummary();
            
            // Get recent health alerts
            $recentAlerts = $this->getRecentHealthAlerts();
            
            // Get overall system health metrics
            $systemMetrics = $this->calculateSystemMetrics($healthSummary);
            
            // Get maintenance window status
            $maintenanceStatus = $this->getMaintenanceWindowStatus();
            
            $templateData = [
                'title' => 'Health Monitoring Dashboard',
                'health_summary' => $healthSummary,
                'recent_alerts' => $recentAlerts,
                'system_metrics' => $systemMetrics,
                'maintenance_status' => $maintenanceStatus,
                'csrf_token' => $this->securityService->generateCsrfToken(),
                'can_manage' => $this->hasPermission('zw.health.manage'),
                'page_title' => 'System Health & SLA Monitoring'
            ];
            
            return $this->templateService->renderAdmin('health/dashboard', $templateData);
            
        } catch (Exception $e) {
            $this->whmcsHelper->logActivity('Health dashboard error: ' . $e->getMessage());
            return $this->templateService->renderAdmin('health/error', [
                'error' => 'Unable to load health dashboard: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * Run manual health checks
     */
    public function runChecks()
    {
        $this->requirePermission('zw.health.manage');
        
        try {
            if (isset($_POST['csrf_token'])) {
                $this->securityService->validateCsrfToken($_POST['csrf_token']);
            }
            
            $this->securityService->checkRateLimit('health_check_manual', 3, 300); // 3 times per 5 minutes
            
            $accountId = isset($_POST['account_id']) ? 
                $this->securityService->sanitizeInput($_POST['account_id'], 'int') : null;
            
            $results = $this->healthService->runHealthChecks($accountId);
            
            if (isset($_POST['ajax'])) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => 'Health checks completed successfully',
                    'data' => $results
                ]);
                exit;
            } else {
                header('Location: ' . $_SERVER['PHP_SELF'] . '?action=health_dashboard&success=checks_completed');
                exit;
            }
            
        } catch (Exception $e) {
            $this->whmcsHelper->logActivity('Manual health check failed: ' . $e->getMessage());
            
            if (isset($_POST['ajax'])) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => 'Health check failed: ' . $e->getMessage()
                ]);
                exit;
            } else {
                header('Location: ' . $_SERVER['PHP_SELF'] . '?action=health_dashboard&error=checks_failed');
                exit;
            }
        }
    }
    
    /**
     * Health sparkline data (AJAX endpoint)
     */
    public function sparklineData()
    {
        $this->requirePermission('zw.health.view');
        
        try {
            $checkType = $this->securityService->sanitizeInput($_GET['type'] ?? '', 'string');
            $days = $this->securityService->sanitizeInput($_GET['days'] ?? 14, 'int');
            $accountId = isset($_GET['account_id']) ? 
                $this->securityService->sanitizeInput($_GET['account_id'], 'int') : null;
            
            if (!in_array($checkType, ['lb_api', 'panel_sso', 'wordpress'])) {
                throw new Exception('Invalid check type');
            }
            
            $sparklineData = $this->healthService->getSparklineData($checkType, $accountId, $days);
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'data' => $sparklineData
            ]);
            exit;
            
        } catch (Exception $e) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
            exit;
        }
    }
    
    /**
     * Health settings management
     */
    public function settings()
    {
        $this->requirePermission('zw.health.manage');
        
        try {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $this->securityService->validateCsrfToken($_POST['csrf_token']);
                $this->updateHealthSettings($_POST);
                
                header('Location: ' . $_SERVER['PHP_SELF'] . '?action=health_settings&success=settings_updated');
                exit;
            }
            
            $currentSettings = $this->getCurrentHealthSettings();
            
            $templateData = [
                'title' => 'Health Monitoring Settings',
                'settings' => $currentSettings,
                'csrf_token' => $this->securityService->generateCsrfToken(),
                'page_title' => 'Health & SLA Settings'
            ];
            
            return $this->templateService->renderAdmin('health/settings', $templateData);
            
        } catch (Exception $e) {
            $this->whmcsHelper->logActivity('Health settings error: ' . $e->getMessage());
            return $this->templateService->renderAdmin('health/error', [
                'error' => 'Unable to load health settings: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * Maintenance window management
     */
    public function maintenanceWindow()
    {
        $this->requirePermission('zw.health.manage');
        
        try {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $this->securityService->validateCsrfToken($_POST['csrf_token']);
                
                $action = $_POST['window_action'] ?? '';
                
                if ($action === 'start') {
                    $this->startMaintenanceWindow($_POST);
                } elseif ($action === 'stop') {
                    $this->stopMaintenanceWindow();
                }
                
                header('Location: ' . $_SERVER['PHP_SELF'] . '?action=health_dashboard&success=maintenance_updated');
                exit;
            }
            
            $maintenanceStatus = $this->getMaintenanceWindowStatus();
            
            $templateData = [
                'title' => 'Maintenance Window',
                'maintenance_status' => $maintenanceStatus,
                'csrf_token' => $this->securityService->generateCsrfToken(),
                'page_title' => 'Maintenance Window Management'
            ];
            
            return $this->templateService->renderAdmin('health/maintenance', $templateData);
            
        } catch (Exception $e) {
            $this->whmcsHelper->logActivity('Maintenance window error: ' . $e->getMessage());
            return $this->templateService->renderAdmin('health/error', [
                'error' => 'Unable to manage maintenance window: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * Health alerts history
     */
    public function alertsHistory()
    {
        $this->requirePermission('zw.health.view');
        
        try {
            $page = $this->securityService->sanitizeInput($_GET['page'] ?? 1, 'int');
            $perPage = 50;
            
            $alerts = $this->getHealthAlertsHistory($page, $perPage);
            $totalAlerts = $this->getTotalHealthAlerts();
            
            $templateData = [
                'title' => 'Health Alerts History',
                'alerts' => $alerts,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $totalAlerts,
                    'total_pages' => ceil($totalAlerts / $perPage)
                ],
                'csrf_token' => $this->securityService->generateCsrfToken(),
                'page_title' => 'Health Alerts History'
            ];
            
            return $this->templateService->renderAdmin('health/alerts', $templateData);
            
        } catch (Exception $e) {
            $this->whmcsHelper->logActivity('Health alerts history error: ' . $e->getMessage());
            return $this->templateService->renderAdmin('health/error', [
                'error' => 'Unable to load alerts history: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * Get recent health alerts for dashboard
     */
    private function getRecentHealthAlerts($limit = 10)
    {
        // Implementation to get recent alerts
        return [];
    }
    
    /**
     * Calculate overall system health metrics
     */
    private function calculateSystemMetrics($healthSummary)
    {
        $totalChecks = 0;
        $totalUptime = 0;
        $activeCheckTypes = 0;
        
        foreach ($healthSummary as $type => $summary) {
            if ($summary['stats_24h'] && $summary['stats_24h']->total_checks > 0) {
                $totalChecks += $summary['stats_24h']->total_checks;
                $totalUptime += $summary['uptime_24h'];
                $activeCheckTypes++;
            }
        }
        
        return [
            'overall_uptime' => $activeCheckTypes > 0 ? round($totalUptime / $activeCheckTypes, 2) : 0,
            'total_checks_24h' => $totalChecks,
            'active_check_types' => $activeCheckTypes,
            'health_score' => $this->calculateHealthScore($healthSummary)
        ];
    }
    
    /**
     * Calculate health score
     */
    private function calculateHealthScore($healthSummary)
    {
        $scores = [];
        
        foreach ($healthSummary as $type => $summary) {
            if ($summary['latest']) {
                switch ($summary['latest']->status) {
                    case 'ok':
                        $scores[] = 100;
                        break;
                    case 'warn':
                        $scores[] = 70;
                        break;
                    case 'fail':
                        $scores[] = 0;
                        break;
                }
            }
        }
        
        return !empty($scores) ? round(array_sum($scores) / count($scores)) : 0;
    }
    
    /**
     * Get maintenance window status
     */
    private function getMaintenanceWindowStatus()
    {
        // Simple implementation - can be enhanced
        return [
            'active' => false,
            'start_time' => null,
            'end_time' => null,
            'duration_remaining' => 0
        ];
    }
    
    /**
     * Get current health settings
     */
    private function getCurrentHealthSettings()
    {
        return [
            'threshold_ok' => 800,
            'threshold_warn' => 2000,
            'alert_failure_threshold' => 3,
            'alert_time_window' => 60,
            'wordpress_enabled' => false,
            'webhook_enabled' => false,
            'webhook_url' => '',
            'email_recipients' => 'admin@example.com'
        ];
    }
    
    /**
     * Update health settings
     */
    private function updateHealthSettings($data)
    {
        // Implementation to save settings
        $this->whmcsHelper->logActivity('Health settings updated');
    }
    
    /**
     * Start maintenance window
     */
    private function startMaintenanceWindow($data)
    {
        $duration = $this->securityService->sanitizeInput($data['duration_hours'] ?? 1, 'int');
        $this->whmcsHelper->logActivity("Maintenance window started for {$duration} hours");
    }
    
    /**
     * Stop maintenance window
     */
    private function stopMaintenanceWindow()
    {
        $this->whmcsHelper->logActivity('Maintenance window stopped');
    }
    
    /**
     * Get health alerts history
     */
    private function getHealthAlertsHistory($page, $perPage)
    {
        // Implementation to get paginated alerts
        return [];
    }
    
    /**
     * Get total health alerts count
     */
    private function getTotalHealthAlerts()
    {
        // Implementation to count total alerts
        return 0;
    }
}
