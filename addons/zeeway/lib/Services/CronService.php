<?php

namespace ZeeWay\Services;

use ZeeWay\Models\WpConnection;
use ZeeWay\Models\WpMetrics;
use ZeeWay\Models\WpEvents;

class CronService
{
    /**
     * Run all WordPress connection probes
     */
    public static function probeWordPressConnections()
    {
        $connections = WpConnection::where('status', WpConnection::STATUS_CONNECTED)->get();
        $results = [];
        
        foreach ($connections as $connection) {
            try {
                $wpService = new WordPressService($connection);
                $metrics = $wpService->fetchAndUpdateMetrics();
                
                $results[] = [
                    'connection_id' => $connection->id,
                    'service_id' => $connection->service_id,
                    'status' => 'success',
                    'metrics_updated' => $metrics !== null
                ];
                
            } catch (\Exception $e) {
                $results[] = [
                    'connection_id' => $connection->id,
                    'service_id' => $connection->service_id,
                    'status' => 'error',
                    'error' => $e->getMessage()
                ];
                
                // Log connection error event
                WpEvents::logConnectionLost($connection->id, $e->getMessage());
            }
        }
        
        return [
            'processed' => count($connections),
            'results' => $results,
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }
    
    /**
     * Cleanup old WordPress events
     */
    public static function cleanupWordPressEvents($daysToKeep = 30)
    {
        $connections = WpConnection::all();
        $totalCleaned = 0;
        
        foreach ($connections as $connection) {
            $cleaned = WpEvents::cleanup($connection->id, $daysToKeep);
            $totalCleaned += $cleaned;
        }
        
        return [
            'connections_processed' => count($connections),
            'events_cleaned' => $totalCleaned,
            'days_kept' => $daysToKeep
        ];
    }
    
    /**
     * Generate health alerts for WordPress connections
     */
    public static function generateWordPressAlerts()
    {
        $connections = WpConnection::where('status', WpConnection::STATUS_CONNECTED)->get();
        $alerts = [];
        
        foreach ($connections as $connection) {
            $metrics = $connection->latestMetrics();
            if (!$metrics) {
                continue;
            }
            
            // Check for critical security issues
            if ($metrics->vuln_count_high > 0) {
                $alerts[] = [
                    'type' => 'security_critical',
                    'connection_id' => $connection->id,
                    'service_id' => $connection->service_id,
                    'site_url' => $connection->site_url,
                    'message' => $metrics->vuln_count_high . ' high-severity vulnerabilities detected',
                    'priority' => 'high'
                ];
            }
            
            // Check for WordPress core updates
            if ($metrics->updates_core > 0) {
                $alerts[] = [
                    'type' => 'core_updates',
                    'connection_id' => $connection->id,
                    'service_id' => $connection->service_id,
                    'site_url' => $connection->site_url,
                    'message' => 'WordPress core updates available',
                    'priority' => 'medium'
                ];
            }
            
            // Check for SSL certificate expiration
            if ($metrics->tls_days_left !== null && $metrics->tls_days_left < 30) {
                $priority = $metrics->tls_days_left < 7 ? 'high' : 'medium';
                
                $alerts[] = [
                    'type' => 'ssl_expiring',
                    'connection_id' => $connection->id,
                    'service_id' => $connection->service_id,
                    'site_url' => $connection->site_url,
                    'message' => 'SSL certificate expires in ' . $metrics->tls_days_left . ' days',
                    'priority' => $priority
                ];
            }
            
            // Check for cron issues
            if ($metrics->isCronOverdue()) {
                $alerts[] = [
                    'type' => 'cron_issues',
                    'connection_id' => $connection->id,
                    'service_id' => $connection->service_id,
                    'site_url' => $connection->site_url,
                    'message' => 'WordPress cron not running properly',
                    'priority' => 'medium'
                ];
            }
        }
        
        return [
            'connections_checked' => count($connections),
            'alerts_generated' => count($alerts),
            'alerts' => $alerts
        ];
    }
    
    /**
     * Update WordPress connection health scores
     */
    public static function updateWordPressHealthScores()
    {
        $connections = WpConnection::where('status', WpConnection::STATUS_CONNECTED)->get();
        $updated = 0;
        
        foreach ($connections as $connection) {
            $metrics = $connection->latestMetrics();
            if ($metrics) {
                // The health score is calculated dynamically in the WpMetrics model
                // We could store it in a cache table for faster access if needed
                $updated++;
            }
        }
        
        return [
            'connections_processed' => count($connections),
            'scores_updated' => $updated
        ];
    }
    
    /**
     * Send digest emails for WordPress health issues
     */
    public static function sendWordPressDigest()
    {
        $alerts = static::generateWordPressAlerts();
        
        if (empty($alerts['alerts'])) {
            return [
                'emails_sent' => 0,
                'message' => 'No alerts to send'
            ];
        }
        
        // Group alerts by priority
        $highPriorityAlerts = array_filter($alerts['alerts'], function($alert) {
            return $alert['priority'] === 'high';
        });
        
        $mediumPriorityAlerts = array_filter($alerts['alerts'], function($alert) {
            return $alert['priority'] === 'medium';
        });
        
        // Send email to administrators (this would integrate with WHMCS email system)
        $emailsSent = 0;
        
        if (!empty($highPriorityAlerts)) {
            // Send immediate alert for high priority issues
            $emailsSent += static::sendAlertEmail('high', $highPriorityAlerts);
        }
        
        if (!empty($mediumPriorityAlerts)) {
            // Send daily digest for medium priority issues
            $emailsSent += static::sendAlertEmail('medium', $mediumPriorityAlerts);
        }
        
        return [
            'emails_sent' => $emailsSent,
            'high_priority_alerts' => count($highPriorityAlerts),
            'medium_priority_alerts' => count($mediumPriorityAlerts)
        ];
    }
    
    /**
     * Send alert email (would integrate with WHMCS email system)
     */
    private static function sendAlertEmail($priority, $alerts)
    {
        // In a real implementation, this would use WHMCS email templates
        // and send to configured admin email addresses
        
        $subject = 'WordPress Health Alert - ' . ucfirst($priority) . ' Priority';
        $emailBody = static::buildAlertEmailBody($priority, $alerts);
        
        // This would use WHMCS localAPI to send emails
        try {
            // Example of how to send email in WHMCS:
            /*
            $result = localAPI('SendEmail', [
                'messagename' => 'zeeway_wordpress_alert',
                'id' => 0, // Admin email
                'customsubject' => $subject,
                'custommessage' => $emailBody
            ]);
            */
            
            // For demo purposes, just log the email
            error_log("WordPress Alert Email: $subject\n$emailBody");
            
            return 1; // Number of emails sent
            
        } catch (\Exception $e) {
            error_log("Failed to send WordPress alert email: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Build alert email body
     */
    private static function buildAlertEmailBody($priority, $alerts)
    {
        $body = "WordPress Health Alert - " . ucfirst($priority) . " Priority\n\n";
        $body .= "The following WordPress sites require attention:\n\n";
        
        foreach ($alerts as $alert) {
            $body .= "Site: {$alert['site_url']}\n";
            $body .= "Service ID: {$alert['service_id']}\n";
            $body .= "Issue: {$alert['message']}\n";
            $body .= "Type: {$alert['type']}\n\n";
        }
        
        $body .= "Please review these issues in the ZeeWay admin panel.\n";
        $body .= "Timestamp: " . date('Y-m-d H:i:s') . "\n";
        
        return $body;
    }
}