<?php
/**
 * ZeeWay Notification Service
 * 
 * Handles admin notifications, alerts, and messaging for licensing and system events
 *
 * @package    ZeeWay
 * @author     ZeeWay Development Team
 * @copyright  Copyright (c) ZeeWay 2025
 */

namespace ZeeWay\Services;

use ZeeWay\Models\AclRole;
use Exception;
use DateTime;

class NotificationService
{
    const NOTIFICATION_TYPES = [
        'license_invalid' => 'License Invalid',
        'license_grace' => 'License Grace Period',
        'license_warning' => 'License Warning',
        'system_error' => 'System Error',
        'validation_failed' => 'Validation Failed',
        'maintenance' => 'Maintenance Required',
        'info' => 'Information'
    ];

    const SEVERITY_LEVELS = [
        'critical' => 1,
        'high' => 2,
        'medium' => 3,
        'low' => 4,
        'info' => 5
    ];

    private $sessionKey = 'zeeway_admin_notifications';

    /**
     * Add notification to admin session
     */
    public function addNotification($type, $message, $severity = 'medium', $context = [])
    {
        if (!isset($_SESSION)) {
            session_start();
        }

        if (!isset($_SESSION[$this->sessionKey])) {
            $_SESSION[$this->sessionKey] = [];
        }

        $notification = [
            'id' => uniqid('zw_notif_'),
            'type' => $type,
            'message' => $message,
            'severity' => $severity,
            'context' => $context,
            'timestamp' => (new DateTime())->format('Y-m-d H:i:s'),
            'read' => false
        ];

        $_SESSION[$this->sessionKey][] = $notification;

        // Log critical notifications
        if ($severity === 'critical' || $severity === 'high') {
            $this->logNotification($notification);
        }

        return $notification['id'];
    }

    /**
     * Get all unread notifications for current admin
     */
    public function getUnreadNotifications()
    {
        if (!isset($_SESSION[$this->sessionKey])) {
            return [];
        }

        return array_filter($_SESSION[$this->sessionKey], function($notification) {
            return !$notification['read'];
        });
    }

    /**
     * Get all notifications (read and unread)
     */
    public function getAllNotifications($limit = 50)
    {
        if (!isset($_SESSION[$this->sessionKey])) {
            return [];
        }

        $notifications = $_SESSION[$this->sessionKey];
        
        // Sort by timestamp (newest first)
        usort($notifications, function($a, $b) {
            return strtotime($b['timestamp']) - strtotime($a['timestamp']);
        });

        return array_slice($notifications, 0, $limit);
    }

    /**
     * Mark notification as read
     */
    public function markAsRead($notificationId)
    {
        if (!isset($_SESSION[$this->sessionKey])) {
            return false;
        }

        foreach ($_SESSION[$this->sessionKey] as &$notification) {
            if ($notification['id'] === $notificationId) {
                $notification['read'] = true;
                return true;
            }
        }

        return false;
    }

    /**
     * Mark all notifications as read
     */
    public function markAllAsRead()
    {
        if (!isset($_SESSION[$this->sessionKey])) {
            return 0;
        }

        $count = 0;
        foreach ($_SESSION[$this->sessionKey] as &$notification) {
            if (!$notification['read']) {
                $notification['read'] = true;
                $count++;
            }
        }

        return $count;
    }

    /**
     * Clear old notifications (older than 7 days)
     */
    public function clearOldNotifications()
    {
        if (!isset($_SESSION[$this->sessionKey])) {
            return 0;
        }

        $cutoffDate = (new DateTime())->modify('-7 days');
        $originalCount = count($_SESSION[$this->sessionKey]);

        $_SESSION[$this->sessionKey] = array_filter($_SESSION[$this->sessionKey], function($notification) use ($cutoffDate) {
            $notificationDate = new DateTime($notification['timestamp']);
            return $notificationDate > $cutoffDate;
        });

        return $originalCount - count($_SESSION[$this->sessionKey]);
    }

    /**
     * Add licensing-specific notifications
     */
    public function addLicenseNotification($serviceType, $status, $message, $context = [])
    {
        $type = 'license_warning';
        $severity = 'medium';

        switch ($status) {
            case 'invalid':
                $type = 'license_invalid';
                $severity = 'critical';
                break;
            case 'grace':
                $type = 'license_grace';
                $severity = 'high';
                break;
            case 'warning':
                $type = 'license_warning';
                $severity = 'medium';
                break;
        }

        $fullMessage = "Service '{$serviceType}': {$message}";
        $context['service_type'] = $serviceType;
        $context['license_status'] = $status;

        return $this->addNotification($type, $fullMessage, $severity, $context);
    }

    /**
     * Add system error notification
     */
    public function addSystemError($component, $error, $context = [])
    {
        $message = "System Error in {$component}: {$error}";
        $context['component'] = $component;
        $context['error'] = $error;

        return $this->addNotification('system_error', $message, 'high', $context);
    }

    /**
     * Add validation failure notification
     */
    public function addValidationFailure($serviceType, $reason, $context = [])
    {
        $message = "License validation failed for {$serviceType}: {$reason}";
        $context['service_type'] = $serviceType;
        $context['failure_reason'] = $reason;

        return $this->addNotification('validation_failed', $message, 'high', $context);
    }

    /**
     * Convenience methods for common notification types
     */
    public function addSuccess($message, $context = [])
    {
        return $this->addNotification('info', $message, 'info', $context);
    }

    public function addError($message, $context = [])
    {
        return $this->addNotification('system_error', $message, 'critical', $context);
    }

    public function addWarning($message, $context = [])
    {
        return $this->addNotification('license_warning', $message, 'medium', $context);
    }

    public function addInfo($message, $context = [])
    {
        return $this->addNotification('info', $message, 'info', $context);
    }

    /**
     * Get notification count by severity
     */
    public function getNotificationCounts()
    {
        $notifications = $this->getUnreadNotifications();
        $counts = [
            'total' => count($notifications),
            'critical' => 0,
            'high' => 0,
            'medium' => 0,
            'low' => 0,
            'info' => 0
        ];

        foreach ($notifications as $notification) {
            $severity = $notification['severity'] ?? 'info';
            if (isset($counts[$severity])) {
                $counts[$severity]++;
            }
        }

        return $counts;
    }

    /**
     * Generate HTML for notification display
     */
    public function renderNotificationHTML($notification)
    {
        $type = $notification['type'] ?? 'info';
        $severity = $notification['severity'] ?? 'medium';
        $message = htmlspecialchars($notification['message'] ?? '');
        $timestamp = $notification['timestamp'] ?? '';

        $iconClass = $this->getNotificationIcon($type);
        $alertClass = $this->getSeverityClass($severity);

        $html = '<div class="notification-item ' . $alertClass . '" data-id="' . $notification['id'] . '">';
        $html .= '<div class="notification-content">';
        $html .= '<i class="fa ' . $iconClass . '"></i>';
        $html .= '<div class="notification-text">';
        $html .= '<strong>' . (self::NOTIFICATION_TYPES[$type] ?? 'Notification') . '</strong>';
        $html .= '<p>' . $message . '</p>';
        $html .= '<small class="text-muted">' . $this->formatTimestamp($timestamp) . '</small>';
        $html .= '</div>';
        $html .= '</div>';

        // Add action buttons for certain notification types
        if (in_array($type, ['license_invalid', 'license_grace', 'validation_failed'])) {
            $html .= '<div class="notification-actions">';
            $html .= '<button type="button" class="btn btn-sm btn-primary" onclick="openLicensingDashboard()">View Licenses</button>';
            $html .= '<button type="button" class="btn btn-sm btn-default" onclick="contactSupport()">Contact Support</button>';
            $html .= '</div>';
        }

        $html .= '</div>';

        return $html;
    }

    /**
     * Get appropriate icon for notification type
     */
    private function getNotificationIcon($type)
    {
        $icons = [
            'license_invalid' => 'fa-exclamation-triangle',
            'license_grace' => 'fa-clock-o',
            'license_warning' => 'fa-warning',
            'system_error' => 'fa-exclamation-circle',
            'validation_failed' => 'fa-times-circle',
            'maintenance' => 'fa-wrench',
            'info' => 'fa-info-circle'
        ];

        return $icons[$type] ?? 'fa-bell';
    }

    /**
     * Get CSS class for severity level
     */
    private function getSeverityClass($severity)
    {
        $classes = [
            'critical' => 'notification-critical',
            'high' => 'notification-high',
            'medium' => 'notification-medium',
            'low' => 'notification-low',
            'info' => 'notification-info'
        ];

        return $classes[$severity] ?? 'notification-info';
    }

    /**
     * Format timestamp for display
     */
    private function formatTimestamp($timestamp)
    {
        try {
            $date = new DateTime($timestamp);
            $now = new DateTime();
            $diff = $now->diff($date);

            if ($diff->days > 0) {
                return $diff->days . ' day' . ($diff->days > 1 ? 's' : '') . ' ago';
            } elseif ($diff->h > 0) {
                return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
            } elseif ($diff->i > 0) {
                return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
            } else {
                return 'Just now';
            }
        } catch (Exception $e) {
            return $timestamp;
        }
    }

    /**
     * Log notification to WHMCS activity log
     */
    private function logNotification($notification)
    {
        if (function_exists('logActivity')) {
            $logMessage = "ZeeWay Notification ({$notification['severity']}): {$notification['message']}";
            logActivity($logMessage);
        }
    }

    /**
     * Clear all notifications
     */
    public function clearAllNotifications()
    {
        if (isset($_SESSION[$this->sessionKey])) {
            $count = count($_SESSION[$this->sessionKey]);
            unset($_SESSION[$this->sessionKey]);
            return $count;
        }
        return 0;
    }
}
