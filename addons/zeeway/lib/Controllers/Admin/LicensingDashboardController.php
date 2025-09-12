<?php

namespace Zeeway\Controllers\Admin;

use Zeeway\Services\LicenseStatusService;
use Zeeway\Services\NotificationService;
use Zeeway\Services\LicenseErrorService;
use Zeeway\Models\License;
use WHMCS\Database\Capsule as DatabaseCapsule;
use Exception;

/**
 * Licensing Dashboard Controller
 * 
 * Main controller for the ZeeWay licensing admin dashboard.
 * Provides comprehensive licensing overview, management, and monitoring.
 */
class LicensingDashboardController
{
    private LicenseStatusService $statusService;
    private NotificationService $notificationService;
    private LicenseErrorService $errorService;
    
    // Dashboard pages
    private array $pages = [
        'overview' => 'Dashboard Overview',
        'licenses' => 'License Management', 
        'reports' => 'Reports & Analytics',
        'diagnostics' => 'Diagnostics & Tools',
        'settings' => 'Configuration'
    ];

    public function __construct()
    {
        $this->statusService = new LicenseStatusService();
        $this->notificationService = new NotificationService();
        $this->errorService = new LicenseErrorService();
    }

    /**
     * Main dashboard overview page
     */
    public function showOverview(): array
    {
        try {
            // Get comprehensive status overview
            $overview = $this->statusService->getStatusOverview();
            $stats = $this->statusService->getDashboardStats();
            $critical = $this->statusService->getCriticalIssues();
            $recent = $this->statusService->getRecentValidations(5);
            $performance = $this->statusService->getPerformanceMetrics();

            // Add any pending notifications
            $notifications = $this->notificationService->getAllNotifications(10);

            // Check for urgent issues and add notifications
            if ($overview['critical'] > 0) {
                $this->notificationService->addLicenseNotification(
                    'critical_issues',
                    'critical',
                    "Critical licensing issues detected: {$overview['critical']} services need immediate attention"
                );
            }

            if ($overview['in_grace'] > 0) {
                $this->notificationService->addLicenseNotification(
                    'grace_period',
                    'warning',
                    "Grace period warning: {$overview['in_grace']} services in grace period"
                );
            }

            return [
                'page' => 'overview',
                'title' => 'ZeeWay Licensing Dashboard',
                'overview' => $overview,
                'stats' => $stats,
                'critical_issues' => $critical,
                'recent_validations' => $recent,
                'performance' => $performance,
                'notifications' => $notifications,
                'notifications_html' => $this->renderNotificationsHTML($notifications),
                'status_indicators' => $this->generateStatusIndicators($overview),
                'quick_actions' => $this->getQuickActions(),
                'last_updated' => date('Y-m-d H:i:s')
            ];

        } catch (Exception $e) {
            $this->notificationService->addNotification(
                'Error loading dashboard: ' . $e->getMessage(),
                'error'
            );

            return [
                'page' => 'overview',
                'title' => 'ZeeWay Licensing Dashboard - Error',
                'error' => $e->getMessage(),
                'notifications_html' => $this->renderNotificationsHTML()
            ];
        }
    }

    /**
     * License management page
     */
    public function showLicenseManagement(): array
    {
        try {
            $licenses = $this->getAllLicensesWithStatus();
            $serverInfo = $this->getServerInfo();

            return [
                'page' => 'licenses',
                'title' => 'License Management',
                'licenses' => $licenses,
                'server_info' => $serverInfo,
                'validation_actions' => $this->getValidationActions(),
                'notifications_html' => $this->renderNotificationsHTML()
            ];

        } catch (Exception $e) {
            return [
                'page' => 'licenses',
                'error' => $e->getMessage(),
                'notifications_html' => $this->renderNotificationsHTML()
            ];
        }
    }

    /**
     * Handle AJAX requests for dashboard updates
     */
    public function handleAjaxRequest(): void
    {
        $action = $_GET['action'] ?? '';
        
        header('Content-Type: application/json');

        try {
            switch ($action) {
                case 'refresh_status':
                    echo json_encode($this->getRefreshData());
                    break;

                case 'validate_license':
                    $serviceType = $_POST['service_type'] ?? '';
                    echo json_encode($this->validateSingleLicense($serviceType));
                    break;

                case 'validate_all':
                    echo json_encode($this->validateAllLicenses());
                    break;

                case 'get_license_details':
                    $serviceType = $_GET['service_type'] ?? '';
                    echo json_encode($this->getLicenseDetails($serviceType));
                    break;

                case 'dismiss_notification':
                    $notificationId = $_POST['notification_id'] ?? '';
                    echo json_encode($this->dismissNotification($notificationId));
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['error' => 'Invalid action']);
            }

        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * Generate status indicators for dashboard
     */
    private function generateStatusIndicators(array $overview): array
    {
        $indicators = [
            'overall' => [
                'status' => $overview['overall_status'],
                'label' => $this->getStatusLabel($overview['overall_status']),
                'color' => $this->getStatusColor($overview['overall_status']),
                'icon' => $this->getStatusIcon($overview['overall_status'])
            ],
            'breakdown' => [
                'healthy' => [
                    'count' => $overview['healthy'],
                    'percentage' => $overview['total_services'] > 0 
                        ? round(($overview['healthy'] / $overview['total_services']) * 100, 1)
                        : 0,
                    'color' => 'success'
                ],
                'warning' => [
                    'count' => $overview['warning'],
                    'percentage' => $overview['total_services'] > 0 
                        ? round(($overview['warning'] / $overview['total_services']) * 100, 1)
                        : 0,
                    'color' => 'warning'
                ],
                'critical' => [
                    'count' => $overview['critical'],
                    'percentage' => $overview['total_services'] > 0 
                        ? round(($overview['critical'] / $overview['total_services']) * 100, 1)
                        : 0,
                    'color' => 'danger'
                ]
            ]
        ];

        return $indicators;
    }

    /**
     * Get quick actions for dashboard
     */
    private function getQuickActions(): array
    {
        return [
            'validate_all' => [
                'label' => 'Validate All Licenses',
                'action' => 'validate_all',
                'icon' => 'fa-sync',
                'class' => 'btn-primary',
                'confirm' => 'Are you sure you want to validate all licenses?'
            ],
            'refresh_status' => [
                'label' => 'Refresh Status',
                'action' => 'refresh_status',
                'icon' => 'fa-refresh',
                'class' => 'btn-secondary',
                'confirm' => false
            ],
            'view_reports' => [
                'label' => 'View Reports',
                'action' => 'redirect',
                'url' => 'addonmodules.php?module=zeeway&page=reports',
                'icon' => 'fa-chart-bar',
                'class' => 'btn-info',
                'confirm' => false
            ],
            'contact_support' => [
                'label' => 'Contact Support',
                'action' => 'redirect',
                'url' => 'mailto:support@zeeway.com',
                'icon' => 'fa-envelope',
                'class' => 'btn-outline-primary',
                'confirm' => false
            ]
        ];
    }

    /**
     * Get all licenses with detailed status
     */
    private function getAllLicensesWithStatus(): array
    {
        $licenses = [];
        
        try {
            $licenseRecords = DatabaseCapsule::table('mod_zw_licenses')->get();
            
            foreach ($licenseRecords as $record) {
                $license = (object) $record;
                $status = $this->statusService->getLicenseStatus($license);
                
                $licenses[] = [
                    'id' => $license->id,
                    'service_type' => $license->service_type,
                    'license_code' => $license->license_code,
                    'server_ip' => $license->server_ip,
                    'status' => $status,
                    'last_validated' => $license->last_validated_at,
                    'validation_failures' => $license->validation_failures,
                    'actions' => $this->getLicenseActions($license, $status)
                ];
            }

        } catch (Exception $e) {
            $this->notificationService->addNotification(
                'Error loading licenses: ' . $e->getMessage(),
                'error'
            );
        }

        return $licenses;
    }

    /**
     * Get server information for display
     */
    private function getServerInfo(): array
    {
        return [
            'server_ip' => $_SERVER['SERVER_ADDR'] ?? 'Unknown',
            'external_ip' => $this->getExternalIP(),
            'hostname' => $_SERVER['SERVER_NAME'] ?? 'Unknown',
            'php_version' => PHP_VERSION,
            'whmcs_version' => $this->getWhmcsVersion(),
            'addon_version' => '1.0.0', // Would come from config
            'license_endpoint' => License::VALIDATION_ENDPOINT
        ];
    }

    /**
     * Get validation actions for licenses
     */
    private function getValidationActions(): array
    {
        return [
            'validate_single' => 'Validate Individual License',
            'validate_all' => 'Validate All Licenses',
            'force_refresh' => 'Force Refresh Status',
            'clear_cache' => 'Clear Validation Cache',
            'test_connection' => 'Test Connection to Zee-Way',
            'download_logs' => 'Download Validation Logs'
        ];
    }

    /**
     * Get license-specific actions
     */
    private function getLicenseActions($license, array $status): array
    {
        $actions = [
            'validate' => [
                'label' => 'Validate Now',
                'action' => 'validate_license',
                'class' => 'btn-sm btn-primary',
                'icon' => 'fa-sync'
            ],
            'details' => [
                'label' => 'View Details',
                'action' => 'view_details',
                'class' => 'btn-sm btn-info',
                'icon' => 'fa-info-circle'
            ]
        ];

        // Add conditional actions based on status
        if ($status['needs_attention']) {
            $actions['support'] = [
                'label' => 'Contact Support',
                'action' => 'contact_support',
                'class' => 'btn-sm btn-warning',
                'icon' => 'fa-envelope'
            ];
        }

        if ($status['status'] === LicenseStatusService::STATUS_CRITICAL) {
            $actions['urgent'] = [
                'label' => 'Urgent Action',
                'action' => 'urgent_action',
                'class' => 'btn-sm btn-danger',
                'icon' => 'fa-exclamation-triangle'
            ];
        }

        return $actions;
    }

    /**
     * AJAX action handlers
     */
    private function getRefreshData(): array
    {
        $overview = $this->statusService->getStatusOverview();
        $stats = $this->statusService->getDashboardStats();
        
        return [
            'success' => true,
            'overview' => $overview,
            'stats' => $stats,
            'timestamp' => date('Y-m-d H:i:s'),
            'status_indicators' => $this->generateStatusIndicators($overview)
        ];
    }

    private function validateSingleLicense(string $serviceType): array
    {
        try {
            $license = License::forServiceType($serviceType);
            
            if (!$license) {
                return [
                    'success' => false,
                    'message' => 'License not found for service type: ' . $serviceType
                ];
            }

            $result = $license->validateWithZeeWay();
            
            $this->notificationService->addLicenseNotification(
                "validation_{$serviceType}",
                $result ? 'success' : 'error',
                "License validation " . ($result ? 'successful' : 'failed') . " for {$serviceType}"
            );

            return [
                'success' => $result,
                'message' => $result ? 'License validated successfully' : 'License validation failed',
                'service_type' => $serviceType,
                'timestamp' => date('Y-m-d H:i:s')
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error validating license: ' . $e->getMessage(),
                'service_type' => $serviceType
            ];
        }
    }

    private function validateAllLicenses(): array
    {
        $results = $this->statusService->validateAllLicenses();
        
        $successful = array_filter($results, function($r) { return $r['success']; });
        $failed = array_filter($results, function($r) { return !$r['success']; });

        $this->notificationService->addLicenseNotification(
            'bulk_validation',
            count($failed) > 0 ? 'warning' : 'success',
            "Bulk validation complete: " . count($successful) . " successful, " . count($failed) . " failed"
        );

        return [
            'success' => true,
            'total' => count($results),
            'successful' => count($successful),
            'failed' => count($failed),
            'results' => $results,
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }

    private function getLicenseDetails(string $serviceType): array
    {
        try {
            $license = License::forServiceType($serviceType);
            
            if (!$license) {
                return [
                    'success' => false,
                    'message' => 'License not found'
                ];
            }

            $status = $this->statusService->getLicenseStatus($license);
            $validationHistory = $this->statusService->getRecentValidations(10);

            return [
                'success' => true,
                'license' => [
                    'service_type' => $license->service_type,
                    'license_code' => $license->license_code,
                    'server_ip' => $license->server_ip,
                    'status' => $license->status,
                    'last_validated' => $license->last_validated_at,
                    'validation_failures' => $license->validation_failures,
                    'created_at' => $license->created_at,
                    'updated_at' => $license->updated_at
                ],
                'status' => $status,
                'validation_history' => $validationHistory
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error getting license details: ' . $e->getMessage()
            ];
        }
    }

    private function dismissNotification(string $notificationId): array
    {
        try {
            // Implementation would depend on NotificationService having dismiss functionality
            return [
                'success' => true,
                'message' => 'Notification dismissed'
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error dismissing notification: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Helper methods
     */
    private function getStatusLabel(string $status): string
    {
        switch ($status) {
            case LicenseStatusService::STATUS_HEALTHY: return 'All Systems Operational';
            case LicenseStatusService::STATUS_WARNING: return 'Some Issues Detected';
            case LicenseStatusService::STATUS_CRITICAL: return 'Critical Issues';
            default: return 'Status Unknown';
        }
    }

    private function getStatusColor(string $status): string
    {
        switch ($status) {
            case LicenseStatusService::STATUS_HEALTHY: return 'success';
            case LicenseStatusService::STATUS_WARNING: return 'warning';
            case LicenseStatusService::STATUS_CRITICAL: return 'danger';
            default: return 'secondary';
        }
    }

    private function getStatusIcon(string $status): string
    {
        switch ($status) {
            case LicenseStatusService::STATUS_HEALTHY: return 'fa-check-circle';
            case LicenseStatusService::STATUS_WARNING: return 'fa-exclamation-triangle';
            case LicenseStatusService::STATUS_CRITICAL: return 'fa-times-circle';
            default: return 'fa-question-circle';
        }
    }

    private function getExternalIP(): string
    {
        try {
            $ip = file_get_contents('https://api.ipify.org');
            return $ip ?: ($_SERVER['SERVER_ADDR'] ?? 'Unknown');
        } catch (Exception $e) {
            return $_SERVER['SERVER_ADDR'] ?? 'Unknown';
        }
    }

    private function getWhmcsVersion(): string
    {
        try {
            // WHMCS version detection
            if (defined('WHMCS_VERSION')) {
                return WHMCS_VERSION;
            }
            return 'Unknown';
        } catch (Exception $e) {
            return 'Unknown';
        }
    }

    /**
     * Render notifications HTML helper
     */
    private function renderNotificationsHTML(?array $notifications = null): string
    {
        if ($notifications === null) {
            $notifications = $this->notificationService->getAllNotifications(10);
        }

        $html = '';
        foreach ($notifications as $notification) {
            $html .= $this->notificationService->renderNotificationHTML($notification);
        }

        return $html;
    }
}
