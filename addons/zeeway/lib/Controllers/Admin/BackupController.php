<?php

namespace ZeeWay\Controllers\Admin;

use ZeeWay\Services\BackupService;
use ZeeWay\Services\TemplateService;
use ZeeWay\Services\SecurityService;
use ZeeWay\Compat\WhmcsHelper;
use ZeeWay\Traits\HasPermissions;
use Exception;

class BackupController
{
    use HasPermissions;
    
    private $backupService;
    private $templateService;
    private $securityService;
    private $whmcsHelper;
    
    public function __construct()
    {
        $this->backupService = new BackupService();
        $this->templateService = new TemplateService();
        $this->securityService = new SecurityService();
        $this->whmcsHelper = WhmcsHelper::getInstance();
    }

    /**
     * Main backup management dashboard
     */
    public function index()
    {
        $this->requirePermission('zw.backups.view');
        
        try {
            // Security checks
            if (isset($_POST['csrf_token'])) {
                $this->securityService->validateCsrfToken($_POST['csrf_token']);
            }
            $this->securityService->checkRateLimit('backup_dashboard', 10, 60);
            
            // Get backup statistics and data
            $stats = $this->backupService->getBackupStatistics();
            $opportunities = $this->backupService->getCrossSellOpportunities();
            $report = $this->backupService->generateBackupReport();
            
            // Prepare template data
            $templateData = [
                'title' => 'Backup Management Dashboard',
                'stats' => $stats,
                'opportunities' => $opportunities,
                'recommendations' => $report['recommendations'],
                'csrf_token' => $this->securityService->generateCsrfToken(),
                'can_manage' => $this->hasPermission('zw.backups.manage'),
                'alerts' => $this->generateBackupAlerts($stats),
                'recent_activity' => $this->getRecentBackupActivity()
            ];
            
            return $this->templateService->renderAdmin('backup/dashboard', $templateData);
            
        } catch (Exception $e) {
            $this->whmcsHelper->logActivity('Backup dashboard error: ' . $e->getMessage());
            return $this->templateService->renderAdmin('backup/error', [
                'error' => 'Unable to load backup dashboard: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Probe all backup statuses
     */
    public function probeAll()
    {
        $this->requirePermission('zw.backups.manage');
        
        try {
            if (isset($_POST['csrf_token'])) {
                $this->securityService->validateCsrfToken($_POST['csrf_token']);
            }
            $this->securityService->checkRateLimit('backup_probe_all', 1, 300); // Once per 5 minutes
            
            $result = $this->backupService->probeBackupStatus();
            
            if (isset($_POST['ajax'])) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => "Backup probe completed. Processed {$result['processed']} services with {$result['failures']} failures.",
                    'data' => $result
                ]);
                exit;
            } else {
                // Redirect back to dashboard with success message
                header('Location: ' . $_SERVER['PHP_SELF'] . '?action=backup_dashboard&success=probe_completed');
                exit;
            }
            
        } catch (Exception $e) {
            $this->whmcsHelper->logActivity('Backup probe all failed: ' . $e->getMessage());
            
            if (isset($_POST['ajax'])) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => 'Backup probe failed: ' . $e->getMessage()
                ]);
                exit;
            } else {
                header('Location: ' . $_SERVER['PHP_SELF'] . '?action=backup_dashboard&error=probe_failed');
                exit;
            }
        }
    }

    /**
     * Probe specific service backup
     */
    public function probeService()
    {
        $this->requirePermission('zw.backups.manage');
        
        try {
            if (isset($_POST['csrf_token'])) {
                $this->securityService->validateCsrfToken($_POST['csrf_token']);
            }
            $this->securityService->checkRateLimit('backup_probe_service', 10, 60);
            
            $serviceId = $this->securityService->sanitizeInput($_POST['service_id'], 'int');
            
            if (!$serviceId) {
                throw new Exception('Invalid service ID');
            }
            
            $result = $this->backupService->triggerBackupProbe($serviceId);
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Backup status updated successfully',
                'data' => $result
            ]);
            exit;
            
        } catch (Exception $e) {
            $this->whmcsHelper->logActivity('Service backup probe failed: ' . $e->getMessage());
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Backup probe failed: ' . $e->getMessage()
            ]);
            exit;
        }
    }

    /**
     * View cross-sell opportunities
     */
    public function crossSell()
    {
        $this->requirePermission('zw.backups.view');
        
        try {
            $this->securityService->checkRateLimit('backup_cross_sell', 20, 60);
            
            $opportunities = $this->backupService->getCrossSellOpportunities();
            
            $templateData = [
                'title' => 'Backup Cross-sell Opportunities',
                'opportunities' => $opportunities,
                'total_revenue_potential' => $this->calculateRevenuePotential($opportunities),
                'csrf_token' => $this->securityService->generateCsrfToken(),
                'can_manage' => $this->hasPermission('zw.backups.manage')
            ];
            
            return $this->templateService->renderAdmin('backup/cross-sell', $templateData);
            
        } catch (Exception $e) {
            $this->whmcsHelper->logActivity('Backup cross-sell view error: ' . $e->getMessage());
            return $this->templateService->renderAdmin('backup/error', [
                'error' => 'Unable to load cross-sell opportunities: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Send backup reminders
     */
    public function sendReminders()
    {
        $this->requirePermission('zw.backups.manage');
        
        try {
            if (isset($_POST['csrf_token'])) {
                $this->securityService->validateCsrfToken($_POST['csrf_token']);
            }
            $this->securityService->checkRateLimit('backup_reminders', 2, 3600); // Twice per hour max
            
            $remindersSent = $this->backupService->scheduleBackupReminders();
            
            if (isset($_POST['ajax'])) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => 'Backup reminders sent to ' . count($remindersSent) . ' clients',
                    'data' => ['reminders_sent' => count($remindersSent)]
                ]);
                exit;
            } else {
                header('Location: ' . $_SERVER['PHP_SELF'] . '?action=backup_dashboard&success=reminders_sent');
                exit;
            }
            
        } catch (Exception $e) {
            $this->whmcsHelper->logActivity('Backup reminders failed: ' . $e->getMessage());
            
            if (isset($_POST['ajax'])) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => 'Failed to send reminders: ' . $e->getMessage()
                ]);
                exit;
            } else {
                header('Location: ' . $_SERVER['PHP_SELF'] . '?action=backup_dashboard&error=reminders_failed');
                exit;
            }
        }
    }

    /**
     * Generate backup report
     */
    public function generateReport()
    {
        $this->requirePermission('zw.backups.view');
        
        try {
            $this->securityService->checkRateLimit('backup_report', 5, 300);
            
            $format = $this->securityService->sanitizeInput($_GET['format'] ?? 'html', 'string');
            
            if ($format === 'json') {
                $report = $this->backupService->generateBackupReport('json');
                header('Content-Type: application/json');
                header('Content-Disposition: attachment; filename="backup-report-' . date('Y-m-d') . '.json"');
                echo $report;
                exit;
            } else {
                $report = $this->backupService->generateComprehensiveReport();
                $templateData = [
                    'title' => 'Backup Status Report',
                    'report' => $report,
                    'generated_at' => date('F j, Y g:i A'),
                    'csrf_token' => $this->securityService->generateCsrfToken()
                ];
                
                return $this->templateService->renderAdmin('backup/report', $templateData);
            }
            
        } catch (Exception $e) {
            $this->whmcsHelper->logActivity('Backup report generation failed: ' . $e->getMessage());
            return $this->templateService->renderAdmin('backup/error', [
                'error' => 'Unable to generate report: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get backup alerts for dashboard
     */
    private function generateBackupAlerts($stats)
    {
        $alerts = [];
        
        // Critical: Many unprotected services
        if ($stats['services_without_backup'] > 10) {
            $alerts[] = [
                'type' => 'danger',
                'title' => 'High Risk: Many Unprotected Services',
                'message' => "You have {$stats['services_without_backup']} services without backup protection. This represents significant data loss risk.",
                'action' => 'Review unprotected services and implement backup solutions immediately.',
                'icon' => 'fa-exclamation-triangle'
            ];
        }
        
        // Warning: Stale checks
        if ($stats['stale_checks'] > 5) {
            $alerts[] = [
                'type' => 'warning',
                'title' => 'Stale Backup Checks',
                'message' => "You have {$stats['stale_checks']} services with outdated backup status information.",
                'action' => 'Run a full backup probe to update all service statuses.',
                'icon' => 'fa-clock'
            ];
        }
        
        // Info: Revenue opportunity
        if ($stats['services_without_backup'] > 0) {
            $potential = $stats['services_without_backup'] * 15; // Estimate $15/month per backup
            $alerts[] = [
                'type' => 'info',
                'title' => 'Revenue Opportunity',
                'message' => "Backup cross-sell opportunities could generate approximately $" . number_format($potential, 2) . "/month in additional revenue.",
                'action' => 'Review cross-sell opportunities and contact clients.',
                'icon' => 'fa-dollar-sign'
            ];
        }
        
        // Success: Good backup coverage
        if ($stats['total_services'] > 0 && ($stats['services_with_backup'] / $stats['total_services']) > 0.8) {
            $coverage = round(($stats['services_with_backup'] / $stats['total_services']) * 100);
            $alerts[] = [
                'type' => 'success',
                'title' => 'Good Backup Coverage',
                'message' => "You have {$coverage}% backup coverage across your services. Great job protecting client data!",
                'action' => 'Continue monitoring and consider automating backup reminders.',
                'icon' => 'fa-check-circle'
            ];
        }
        
        return $alerts;
    }

    /**
     * Get recent backup activity
     */
    private function getRecentBackupActivity()
    {
        // This would typically query the activity log for backup-related activities
        // For now, return empty array - would be implemented with actual activity tracking
        return [];
    }

    /**
     * Calculate potential revenue from cross-sell opportunities
     */
    private function calculateRevenuePotential($opportunities)
    {
        // Estimate revenue potential based on available backup products and opportunities
        $basePrice = 15.00; // Average backup price per month
        $conversionRate = 0.3; // 30% estimated conversion rate
        
        $totalOpportunities = count($opportunities);
        $estimatedConversions = $totalOpportunities * $conversionRate;
        $monthlyRevenue = $estimatedConversions * $basePrice;
        $annualRevenue = $monthlyRevenue * 12;
        
        return [
            'total_opportunities' => $totalOpportunities,
            'estimated_conversions' => round($estimatedConversions),
            'monthly_revenue' => round($monthlyRevenue, 2),
            'annual_revenue' => round($annualRevenue, 2),
            'conversion_rate' => $conversionRate * 100
        ];
    }

    /**
     * AJAX endpoint for dashboard widget
     */
    public function dashboardWidget()
    {
        $this->requirePermission('zw.backups.view');
        
        try {
            $this->securityService->checkRateLimit('backup_widget', 30, 60);
            
            $widget = $this->backupService->getBackupDashboardWidget();
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'widget' => $widget
            ]);
            exit;
            
        } catch (Exception $e) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Failed to load backup widget: ' . $e->getMessage()
            ]);
            exit;
        }
    }
}
