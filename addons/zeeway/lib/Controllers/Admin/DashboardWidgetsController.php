<?php

namespace Zeeway\Controllers\Admin;

use Zeeway\Services\LicenseStatusService;
use Zeeway\Services\NotificationService;
use Exception;

/**
 * Dashboard Widgets Controller
 * 
 * Manages modular dashboard widgets for the ZeeWay licensing system.
 * Provides individual widget rendering and data management.
 */
class DashboardWidgetsController
{
    private LicenseStatusService $statusService;
    private NotificationService $notificationService;
    
    // Available widgets
    private array $availableWidgets = [
        'status_summary' => 'License Status Summary',
        'critical_alerts' => 'Critical Alerts',
        'recent_validations' => 'Recent Validations',
        'performance_metrics' => 'Performance Metrics',
        'quick_actions' => 'Quick Actions',
        'server_info' => 'Server Information'
    ];

    public function __construct()
    {
        $this->statusService = new LicenseStatusService();
        $this->notificationService = new NotificationService();
    }

    /**
     * Render a specific widget
     */
    public function renderWidget(string $widgetType): array
    {
        try {
            switch ($widgetType) {
                case 'status_summary':
                    return $this->renderStatusSummaryWidget();
                    
                case 'critical_alerts':
                    return $this->renderCriticalAlertsWidget();
                    
                case 'recent_validations':
                    return $this->renderRecentValidationsWidget();
                    
                case 'performance_metrics':
                    return $this->renderPerformanceMetricsWidget();
                    
                case 'quick_actions':
                    return $this->renderQuickActionsWidget();
                    
                case 'server_info':
                    return $this->renderServerInfoWidget();
                    
                default:
                    throw new Exception("Unknown widget type: {$widgetType}");
            }

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'widget_type' => $widgetType
            ];
        }
    }

    /**
     * Get all available widgets with their data
     */
    public function getAllWidgets(): array
    {
        $widgets = [];
        
        foreach (array_keys($this->availableWidgets) as $widgetType) {
            $widgets[$widgetType] = $this->renderWidget($widgetType);
        }
        
        return $widgets;
    }

    /**
     * Handle AJAX widget requests
     */
    public function handleAjaxRequest(): void
    {
        $widgetType = $_GET['widget'] ?? '';
        $action = $_GET['action'] ?? 'render';
        
        header('Content-Type: application/json');

        try {
            switch ($action) {
                case 'render':
                    echo json_encode($this->renderWidget($widgetType));
                    break;
                    
                case 'refresh':
                    echo json_encode($this->refreshWidget($widgetType));
                    break;
                    
                case 'configure':
                    echo json_encode($this->configureWidget($widgetType, $_POST));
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
     * Status Summary Widget
     */
    private function renderStatusSummaryWidget(): array
    {
        $overview = $this->statusService->getStatusOverview();
        $stats = $this->statusService->getDashboardStats();
        
        return [
            'success' => true,
            'widget_type' => 'status_summary',
            'title' => 'License Status Summary',
            'data' => [
                'total_services' => $overview['total_services'],
                'healthy' => $overview['healthy'],
                'warning' => $overview['warning'], 
                'critical' => $overview['critical'],
                'in_grace' => $overview['in_grace'],
                'overall_status' => $overview['overall_status'],
                'healthy_percentage' => $stats['healthy_percentage'],
                'last_updated' => $overview['last_updated']
            ],
            'html' => $this->generateStatusSummaryHTML($overview, $stats),
            'refresh_interval' => 30 // seconds
        ];
    }

    /**
     * Critical Alerts Widget
     */
    private function renderCriticalAlertsWidget(): array
    {
        $critical = $this->statusService->getCriticalIssues();
        
        return [
            'success' => true,
            'widget_type' => 'critical_alerts',
            'title' => 'Critical Alerts',
            'data' => [
                'total_issues' => count($critical),
                'issues' => $critical
            ],
            'html' => $this->generateCriticalAlertsHTML($critical),
            'refresh_interval' => 15 // More frequent for critical items
        ];
    }

    /**
     * Recent Validations Widget
     */
    private function renderRecentValidationsWidget(): array
    {
        $validations = $this->statusService->getRecentValidations(5);
        
        return [
            'success' => true,
            'widget_type' => 'recent_validations',
            'title' => 'Recent Validations',
            'data' => [
                'validations' => $validations,
                'total_count' => count($validations)
            ],
            'html' => $this->generateRecentValidationsHTML($validations),
            'refresh_interval' => 60
        ];
    }

    /**
     * Performance Metrics Widget
     */
    private function renderPerformanceMetricsWidget(): array
    {
        $metrics = $this->statusService->getPerformanceMetrics();
        
        return [
            'success' => true,
            'widget_type' => 'performance_metrics',
            'title' => 'Performance Metrics',
            'data' => $metrics,
            'html' => $this->generatePerformanceMetricsHTML($metrics),
            'refresh_interval' => 120
        ];
    }

    /**
     * Quick Actions Widget
     */
    private function renderQuickActionsWidget(): array
    {
        $actions = [
            'validate_all' => [
                'label' => 'Validate All',
                'icon' => 'fa-sync',
                'class' => 'btn-primary btn-sm',
                'action' => 'validate_all'
            ],
            'refresh_status' => [
                'label' => 'Refresh',
                'icon' => 'fa-refresh',
                'class' => 'btn-secondary btn-sm',
                'action' => 'refresh_status'
            ],
            'contact_support' => [
                'label' => 'Support',
                'icon' => 'fa-envelope',
                'class' => 'btn-info btn-sm',
                'action' => 'contact_support'
            ]
        ];
        
        return [
            'success' => true,
            'widget_type' => 'quick_actions',
            'title' => 'Quick Actions',
            'data' => ['actions' => $actions],
            'html' => $this->generateQuickActionsHTML($actions),
            'refresh_interval' => 0 // Static content
        ];
    }

    /**
     * Server Information Widget
     */
    private function renderServerInfoWidget(): array
    {
        $serverInfo = [
            'server_ip' => $_SERVER['SERVER_ADDR'] ?? 'Unknown',
            'hostname' => $_SERVER['SERVER_NAME'] ?? 'Unknown',
            'php_version' => PHP_VERSION,
            'memory_usage' => round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB',
            'memory_limit' => ini_get('memory_limit'),
            'uptime' => $this->getServerUptime()
        ];
        
        return [
            'success' => true,
            'widget_type' => 'server_info',
            'title' => 'Server Information',
            'data' => $serverInfo,
            'html' => $this->generateServerInfoHTML($serverInfo),
            'refresh_interval' => 300 // 5 minutes
        ];
    }

    /**
     * HTML Generation Methods
     */
    private function generateStatusSummaryHTML(array $overview, array $stats): string
    {
        $html = '<div class="zeeway-status-summary-widget">';
        
        // Overall status indicator
        $statusClass = $this->getStatusCSSClass($overview['overall_status']);
        $html .= '<div class="overall-status ' . $statusClass . '">';
        $html .= '<i class="' . $this->getStatusIcon($overview['overall_status']) . '"></i>';
        $html .= '<span>' . $this->getStatusLabel($overview['overall_status']) . '</span>';
        $html .= '</div>';
        
        // Service breakdown
        $html .= '<div class="service-breakdown">';
        $html .= '<div class="stat-item healthy">';
        $html .= '<span class="count">' . $overview['healthy'] . '</span>';
        $html .= '<span class="label">Healthy</span>';
        $html .= '</div>';
        
        $html .= '<div class="stat-item warning">';
        $html .= '<span class="count">' . $overview['warning'] . '</span>';
        $html .= '<span class="label">Warning</span>';
        $html .= '</div>';
        
        $html .= '<div class="stat-item critical">';
        $html .= '<span class="count">' . $overview['critical'] . '</span>';
        $html .= '<span class="label">Critical</span>';
        $html .= '</div>';
        $html .= '</div>';
        
        // Percentage indicator
        $html .= '<div class="health-percentage">';
        $html .= '<div class="progress">';
        $html .= '<div class="progress-bar bg-success" style="width: ' . $stats['healthy_percentage'] . '%"></div>';
        $html .= '</div>';
        $html .= '<span class="percentage-text">' . $stats['healthy_percentage'] . '% Healthy</span>';
        $html .= '</div>';
        
        $html .= '</div>';
        return $html;
    }

    private function generateCriticalAlertsHTML(array $critical): string
    {
        $html = '<div class="zeeway-critical-alerts-widget">';
        
        if (empty($critical)) {
            $html .= '<div class="no-alerts">';
            $html .= '<i class="fa fa-check-circle text-success"></i>';
            $html .= '<span>No critical issues detected</span>';
            $html .= '</div>';
        } else {
            $html .= '<div class="alerts-list">';
            foreach ($critical as $issue) {
                $priorityClass = $this->getPriorityClass($issue['priority']);
                $html .= '<div class="alert-item ' . $priorityClass . '">';
                $html .= '<div class="alert-icon">';
                $html .= '<i class="fa fa-exclamation-triangle"></i>';
                $html .= '</div>';
                $html .= '<div class="alert-content">';
                $html .= '<div class="service-type">' . htmlspecialchars($issue['service_type']) . '</div>';
                $html .= '<div class="message">' . htmlspecialchars($issue['message']) . '</div>';
                if ($issue['hours_remaining']) {
                    $html .= '<div class="time-remaining text-danger">';
                    $html .= 'Time remaining: ' . $issue['hours_remaining'] . ' hours';
                    $html .= '</div>';
                }
                $html .= '</div>';
                $html .= '</div>';
            }
            $html .= '</div>';
        }
        
        $html .= '</div>';
        return $html;
    }

    private function generateRecentValidationsHTML(array $validations): string
    {
        $html = '<div class="zeeway-recent-validations-widget">';
        
        if (empty($validations)) {
            $html .= '<div class="no-validations">No recent validations</div>';
        } else {
            $html .= '<div class="validations-list">';
            foreach ($validations as $validation) {
                $statusIcon = $validation['success'] ? 'fa-check text-success' : 'fa-times text-danger';
                $html .= '<div class="validation-item">';
                $html .= '<div class="validation-icon">';
                $html .= '<i class="fa ' . $statusIcon . '"></i>';
                $html .= '</div>';
                $html .= '<div class="validation-details">';
                $html .= '<div class="service-type">' . htmlspecialchars($validation['service_type']) . '</div>';
                $html .= '<div class="timestamp">' . date('M j, H:i', strtotime($validation['validated_at'])) . '</div>';
                if ($validation['response_time']) {
                    $html .= '<div class="response-time">' . round($validation['response_time'], 3) . 's</div>';
                }
                $html .= '</div>';
                $html .= '</div>';
            }
            $html .= '</div>';
        }
        
        $html .= '</div>';
        return $html;
    }

    private function generatePerformanceMetricsHTML(array $metrics): string
    {
        $html = '<div class="zeeway-performance-metrics-widget">';
        
        $html .= '<div class="metrics-grid">';
        
        $html .= '<div class="metric-item">';
        $html .= '<div class="metric-value">' . round($metrics['average_response_time'], 3) . 's</div>';
        $html .= '<div class="metric-label">Avg Response</div>';
        $html .= '</div>';
        
        $html .= '<div class="metric-item">';
        $html .= '<div class="metric-value">' . $metrics['success_rate'] . '%</div>';
        $html .= '<div class="metric-label">Success Rate</div>';
        $html .= '</div>';
        
        $html .= '<div class="metric-item">';
        $html .= '<div class="metric-value">' . $metrics['validations_today'] . '</div>';
        $html .= '<div class="metric-label">Today</div>';
        $html .= '</div>';
        
        $html .= '<div class="metric-item">';
        $html .= '<div class="metric-value">' . $metrics['total_validations'] . '</div>';
        $html .= '<div class="metric-label">Total</div>';
        $html .= '</div>';
        
        $html .= '</div>';
        $html .= '</div>';
        
        return $html;
    }

    private function generateQuickActionsHTML(array $actions): string
    {
        $html = '<div class="zeeway-quick-actions-widget">';
        $html .= '<div class="actions-grid">';
        
        foreach ($actions as $action) {
            $html .= '<button class="quick-action-btn ' . $action['class'] . '" ';
            $html .= 'data-action="' . $action['action'] . '">';
            $html .= '<i class="fa ' . $action['icon'] . '"></i>';
            $html .= '<span>' . htmlspecialchars($action['label']) . '</span>';
            $html .= '</button>';
        }
        
        $html .= '</div>';
        $html .= '</div>';
        
        return $html;
    }

    private function generateServerInfoHTML(array $serverInfo): string
    {
        $html = '<div class="zeeway-server-info-widget">';
        $html .= '<div class="server-details">';
        
        foreach ($serverInfo as $key => $value) {
            $label = ucwords(str_replace('_', ' ', $key));
            $html .= '<div class="server-detail-item">';
            $html .= '<span class="detail-label">' . htmlspecialchars($label) . ':</span>';
            $html .= '<span class="detail-value">' . htmlspecialchars($value) . '</span>';
            $html .= '</div>';
        }
        
        $html .= '</div>';
        $html .= '</div>';
        
        return $html;
    }

    /**
     * Widget management methods
     */
    private function refreshWidget(string $widgetType): array
    {
        return $this->renderWidget($widgetType);
    }

    private function configureWidget(string $widgetType, array $config): array
    {
        // Widget configuration would be implemented here
        return [
            'success' => true,
            'widget_type' => $widgetType,
            'message' => 'Widget configuration updated'
        ];
    }

    /**
     * Helper methods
     */
    private function getStatusCSSClass(string $status): string
    {
        switch ($status) {
            case LicenseStatusService::STATUS_HEALTHY: return 'status-healthy';
            case LicenseStatusService::STATUS_WARNING: return 'status-warning';
            case LicenseStatusService::STATUS_CRITICAL: return 'status-critical';
            default: return 'status-unknown';
        }
    }

    private function getStatusIcon(string $status): string
    {
        switch ($status) {
            case LicenseStatusService::STATUS_HEALTHY: return 'fa fa-check-circle';
            case LicenseStatusService::STATUS_WARNING: return 'fa fa-exclamation-triangle';
            case LicenseStatusService::STATUS_CRITICAL: return 'fa fa-times-circle';
            default: return 'fa fa-question-circle';
        }
    }

    private function getStatusLabel(string $status): string
    {
        switch ($status) {
            case LicenseStatusService::STATUS_HEALTHY: return 'All Systems Operational';
            case LicenseStatusService::STATUS_WARNING: return 'Issues Detected';
            case LicenseStatusService::STATUS_CRITICAL: return 'Critical Issues';
            default: return 'Status Unknown';
        }
    }

    private function getPriorityClass(int $priority): string
    {
        switch ($priority) {
            case 3: return 'priority-critical';
            case 2: return 'priority-warning';
            case 1: return 'priority-info';
            default: return 'priority-low';
        }
    }

    private function getServerUptime(): string
    {
        try {
            if (function_exists('shell_exec') && !in_array('shell_exec', explode(',', ini_get('disable_functions')))) {
                $uptime = shell_exec('uptime');
                if ($uptime) {
                    return trim($uptime);
                }
            }
            return 'Unknown';
        } catch (Exception $e) {
            return 'Unknown';
        }
    }
}
