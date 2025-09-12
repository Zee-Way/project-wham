<?php
/**
 * Admin Licensing Status Widget Controller
 * 
 * Displays licensing status and notifications in the admin dashboard
 *
 * @package    ZeeWay
 * @author     ZeeWay Development Team
 * @copyright  Copyright (c) ZeeWay 2025
 */

namespace ZeeWay\Controllers\Admin;

use ZeeWay\Services\LicensingService;
use ZeeWay\Services\NotificationService;
use ZeeWay\Services\TemplateService;
use ZeeWay\Models\License;
use ZeeWay\Models\AclRole;
use Exception;

class LicensingWidgetController
{
    private $licensingService;
    private $notificationService;
    private $templateService;

    public function __construct()
    {
        $this->licensingService = new LicensingService();
        $this->notificationService = new NotificationService();
        $this->templateService = new TemplateService();
    }

    /**
     * Render the licensing status widget for admin dashboard
     */
    public function renderWidget()
    {
        try {
            // Check permissions - use simplified check for now
            // TODO: Implement proper AclRole::hasPermission method
            $hasPermission = true; // Placeholder - implement actual permission check
            
            if (!$hasPermission) {
                return $this->renderNoPermissionWidget();
            }

            // Get licensing status
            $licenseStatus = $this->getLicenseStatusSummary();
            
            // Get recent notifications
            $notifications = $this->notificationService->getUnreadNotifications();
            $notificationCounts = $this->notificationService->getNotificationCounts();
            
            // Check for critical issues
            $criticalIssues = $this->getCriticalIssues($licenseStatus, $notifications);
            
            // Prepare widget data
            $widgetData = [
                'license_status' => $licenseStatus,
                'notifications' => array_slice($notifications, 0, 5), // Show only first 5
                'notification_counts' => $notificationCounts,
                'critical_issues' => $criticalIssues,
                'widget_title' => 'ZeeWay Licensing Status',
                'show_details_link' => true,
                'details_url' => 'addonmodules.php?module=zeeway&page=licensing',
                'has_critical' => count($criticalIssues) > 0,
                'last_update' => date('Y-m-d H:i:s')
            ];

            // TODO: Implement actual template rendering
            return $this->renderWidgetHTML($widgetData);

        } catch (Exception $e) {
            return $this->renderErrorWidget($e);
        }
    }

    /**
     * Render compact notification badge for admin header
     */
    public function renderNotificationBadge()
    {
        try {
            $counts = $this->notificationService->getNotificationCounts();
            
            if ($counts['total'] === 0) {
                return '';
            }

            $badgeClass = 'badge-info';
            if ($counts['critical'] > 0) {
                $badgeClass = 'badge-danger';
            } elseif ($counts['high'] > 0) {
                $badgeClass = 'badge-warning';
            }

            $badgeData = [
                'total_count' => $counts['total'],
                'critical_count' => $counts['critical'],
                'badge_class' => $badgeClass,
                'notification_url' => 'addonmodules.php?module=zeeway&page=licensing&tab=notifications'
            ];

            // TODO: Implement actual template rendering
            return $this->renderNotificationBadgeHTML($badgeData);

        } catch (Exception $e) {
            return '';
        }
    }

    /**
     * Get comprehensive license status summary
     */
    private function getLicenseStatusSummary()
    {
        $licenses = License::getLicenseStatusSummary();
        $summary = [
            'total_services' => count($licenses),
            'valid_licenses' => 0,
            'grace_period' => 0,
            'invalid_licenses' => 0,
            'never_validated' => 0,
            'services' => [],
            'overall_status' => 'unknown'
        ];

        foreach ($licenses as $license) {
            $serviceData = [
                'service_type' => $license['service_type'],
                'status' => $license['status'],
                'is_valid' => $license['is_valid'],
                'last_validated' => $license['last_validated'],
                'grace_expires' => $license['grace_expires'],
                'status_class' => $this->getStatusClass($license['status']),
                'status_text' => $this->getStatusText($license['status'])
            ];

            $summary['services'][] = $serviceData;

            // Count by status
            if ($license['is_valid']) {
                $summary['valid_licenses']++;
            } elseif ($license['status'] === 'grace') {
                $summary['grace_period']++;
            } else {
                $summary['invalid_licenses']++;
            }

            if (empty($license['last_validated'])) {
                $summary['never_validated']++;
            }
        }

        // Determine overall status
        if ($summary['invalid_licenses'] > 0) {
            $summary['overall_status'] = 'critical';
        } elseif ($summary['grace_period'] > 0) {
            $summary['overall_status'] = 'warning';
        } elseif ($summary['valid_licenses'] > 0) {
            $summary['overall_status'] = 'good';
        }

        return $summary;
    }

    /**
     * Get critical issues that need immediate attention
     */
    private function getCriticalIssues($licenseStatus, $notifications)
    {
        $issues = [];

        // Check for invalid licenses
        if ($licenseStatus['invalid_licenses'] > 0) {
            $issues[] = [
                'type' => 'invalid_licenses',
                'severity' => 'critical',
                'title' => 'Invalid Licenses Detected',
                'message' => "{$licenseStatus['invalid_licenses']} service(s) have invalid licenses",
                'action' => 'Review and validate licenses immediately',
                'action_url' => 'addonmodules.php?module=zeeway&page=licensing&action=validate_all'
            ];
        }

        // Check for grace period licenses
        if ($licenseStatus['grace_period'] > 0) {
            $issues[] = [
                'type' => 'grace_period',
                'severity' => 'high',
                'title' => 'Licenses in Grace Period',
                'message' => "{$licenseStatus['grace_period']} service(s) are in grace period",
                'action' => 'Resolve licensing issues before grace period expires',
                'action_url' => 'addonmodules.php?module=zeeway&page=licensing&filter=grace'
            ];
        }

        // Check for never validated licenses
        if ($licenseStatus['never_validated'] > 0) {
            $issues[] = [
                'type' => 'never_validated',
                'severity' => 'medium',
                'title' => 'Unvalidated Licenses',
                'message' => "{$licenseStatus['never_validated']} service(s) have never been validated",
                'action' => 'Run initial license validation',
                'action_url' => 'addonmodules.php?module=zeeway&page=licensing&action=validate_all'
            ];
        }

        // Add critical notifications as issues
        foreach ($notifications as $notification) {
            if ($notification['severity'] === 'critical') {
                $issues[] = [
                    'type' => 'notification',
                    'severity' => 'critical',
                    'title' => $notification['type'],
                    'message' => $notification['message'],
                    'action' => 'View notification details',
                    'action_url' => 'addonmodules.php?module=zeeway&page=licensing&tab=notifications'
                ];
            }
        }

        return $issues;
    }

    /**
     * Get CSS class for license status
     */
    private function getStatusClass($status)
    {
        $classes = [
            'valid' => 'success',
            'grace' => 'warning', 
            'invalid' => 'danger',
            'unknown' => 'default'
        ];

        return $classes[$status] ?? 'default';
    }

    /**
     * Get human-readable status text
     */
    private function getStatusText($status)
    {
        $texts = [
            'valid' => 'Valid',
            'grace' => 'Grace Period',
            'invalid' => 'Invalid',
            'unknown' => 'Unknown'
        ];

        return $texts[$status] ?? 'Unknown';
    }

    /**
     * Render no permission widget
     */
    private function renderNoPermissionWidget()
    {
        return '<div class="alert alert-info">
            <i class="fa fa-info-circle"></i>
            <strong>ZeeWay Licensing</strong><br>
            You do not have permission to view licensing information.
        </div>';
    }

    /**
     * Render error widget
     */
    private function renderErrorWidget($error)
    {
        return '<div class="alert alert-danger">
            <i class="fa fa-exclamation-circle"></i>
            <strong>ZeeWay Licensing Error</strong><br>
            ' . htmlspecialchars($error->getMessage()) . '
        </div>';
    }

    /**
     * AJAX endpoint for refreshing widget data
     */
    public function refreshWidget()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            return;
        }

        try {
            $widgetHtml = $this->renderWidget();
            
            echo json_encode([
                'success' => true,
                'html' => $widgetHtml,
                'timestamp' => date('Y-m-d H:i:s')
            ]);

        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Render widget HTML directly (temporary implementation)
     */
    private function renderWidgetHTML(array $data): string
    {
        $html = '<div class="zeeway-licensing-widget">';
        $html .= '<h4>Licensing Status</h4>';
        
        if (!empty($data['criticalIssues'])) {
            $html .= '<div class="alert alert-danger">';
            $html .= '<strong>Critical Issues:</strong><br>';
            foreach ($data['criticalIssues'] as $issue) {
                $html .= '• ' . htmlspecialchars($issue) . '<br>';
            }
            $html .= '</div>';
        }
        
        $html .= '<div class="row">';
        $html .= '<div class="col-md-6">';
        $html .= '<p><strong>Licensed Services:</strong> ' . count($data['licensedServices']) . '</p>';
        $html .= '<p><strong>Unlicensed Services:</strong> ' . count($data['unlicensedServices']) . '</p>';
        $html .= '</div>';
        $html .= '<div class="col-md-6">';
        $html .= '<p><strong>Expiring Soon:</strong> ' . count($data['expiringSoon']) . '</p>';
        $html .= '<p><strong>Last Check:</strong> ' . date('M j, Y g:i A', $data['lastLicenseCheck']) . '</p>';
        $html .= '</div>';
        $html .= '</div>';
        $html .= '</div>';
        
        return $html;
    }

    /**
     * Render notification badge HTML directly (temporary implementation)
     */
    private function renderNotificationBadgeHTML(array $data): string
    {
        if ($data['totalCount'] === 0) {
            return '';
        }
        
        $badgeClass = 'badge-secondary';
        if ($data['criticalCount'] > 0) {
            $badgeClass = 'badge-danger';
        } elseif ($data['warningCount'] > 0) {
            $badgeClass = 'badge-warning';
        } elseif ($data['errorCount'] > 0) {
            $badgeClass = 'badge-danger';
        }
        
        $html = '<span class="badge ' . $badgeClass . ' zeeway-notification-badge" ';
        $html .= 'title="' . htmlspecialchars($data['title']) . '">';
        $html .= $data['totalCount'];
        $html .= '</span>';
        
        return $html;
    }
}
