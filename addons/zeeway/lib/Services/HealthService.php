<?php

namespace ZeeWay\Services;

use ZeeWay\Models\HealthCheck;
use ZeeWay\Models\SlaThreshold;
use ZeeWay\Models\SlaViolation;
use ZeeWay\Models\SlaMetric;
use ZeeWay\Database\DatabaseService;
use ZeeWay\Compat\WhmcsHelper;
use ZeeWay\Api\LogicBoxes;
use ZeeWay\Traits\HasPermissions;
use ZeeWay\Services\NotificationService;
use Exception;

class HealthService
{
    use HasPermissions;
    
    private $db;
    private $whmcsHelper;
    private $logicBoxes;
    private $notificationService;
    
    // Health check types
    const TYPE_LB_API = 'lb_api';
    const TYPE_PANEL_SSO = 'panel_sso';
    const TYPE_WORDPRESS = 'wordpress';
    
    // Health check statuses
    const STATUS_OK = 'ok';
    const STATUS_WARN = 'warn';
    const STATUS_FAIL = 'fail';
    
    // Default thresholds (ms)
    const THRESHOLD_OK = 800;
    const THRESHOLD_WARN = 2000;
    
    public function __construct()
    {
        $this->db = DatabaseService::getInstance();
        $this->whmcsHelper = WhmcsHelper::getInstance();
    }
    
    /**
     * Run comprehensive health checks
     */
    public function runHealthChecks($accountId = null)
    {
        $this->requirePermission('zw.health.manage');
        
        $results = [];
        
        try {
            // Check if in maintenance window
            if ($this->isMaintenanceWindowActive()) {
                $this->whmcsHelper->logActivity('Health checks skipped - maintenance window active');
                return ['skipped' => true, 'reason' => 'maintenance_window'];
            }
            
            // Run LB API health check
            $results[self::TYPE_LB_API] = $this->checkLogicBoxesApi($accountId);
            
            // Run Panel SSO health check
            $results[self::TYPE_PANEL_SSO] = $this->checkPanelSSO($accountId);
            
            // Run WordPress health check if configured
            if ($this->isWordPressCheckEnabled()) {
                $results[self::TYPE_WORDPRESS] = $this->checkWordPressHealth($accountId);
            }
            
            // Process alerts if needed
            $this->processHealthAlerts($results, $accountId);
            
            return $results;
            
        } catch (Exception $e) {
            $this->whmcsHelper->logActivity('Health check failed: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Check LogicBoxes API health
     */
    private function checkLogicBoxesApi($accountId)
    {
        $startTime = microtime(true);
        
        try {
            // Simple API connectivity test
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://httpapi.com/api/ping.json');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            
            $latency = round((microtime(true) - $startTime) * 1000);
            
            if ($curlError || $httpCode >= 400) {
                $status = self::STATUS_FAIL;
                $errorMessage = $curlError ?: "HTTP {$httpCode}";
            } else {
                $status = $this->determineHealthStatus($latency, ['code' => $httpCode]);
                $errorMessage = null;
            }
            
            $details = [
                'endpoint' => 'httpapi.com',
                'response_code' => $httpCode
            ];
            
            $checkId = $this->recordHealthCheck(
                self::TYPE_LB_API,
                $accountId,
                $status,
                $latency,
                $details,
                $errorMessage
            );
            
            return [
                'check_id' => $checkId,
                'status' => $status,
                'latency' => $latency,
                'details' => $details
            ];
            
        } catch (Exception $e) {
            $latency = round((microtime(true) - $startTime) * 1000);
            
            $checkId = $this->recordHealthCheck(
                self::TYPE_LB_API,
                $accountId,
                self::STATUS_FAIL,
                $latency,
                ['endpoint' => 'httpapi.com'],
                $e->getMessage()
            );
            
            return [
                'check_id' => $checkId,
                'status' => self::STATUS_FAIL,
                'latency' => $latency,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Check Panel SSO health
     */
    private function checkPanelSSO($accountId)
    {
        $startTime = microtime(true);
        
        try {
            // Simple SSO endpoint test
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://cp.onlyfordemo.net/sso/');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            
            $latency = round((microtime(true) - $startTime) * 1000);
            
            if ($curlError || $httpCode >= 400) {
                $status = self::STATUS_FAIL;
                $errorMessage = $curlError ?: "HTTP {$httpCode}";
            } else {
                $status = $this->determineHealthStatus($latency, ['code' => $httpCode]);
                $errorMessage = null;
            }
            
            $details = [
                'sso_endpoint' => 'cp.onlyfordemo.net',
                'response_code' => $httpCode,
                'account_id' => $accountId
            ];
            
            $checkId = $this->recordHealthCheck(
                self::TYPE_PANEL_SSO,
                $accountId,
                $status,
                $latency,
                $details,
                $errorMessage
            );
            
            return [
                'check_id' => $checkId,
                'status' => $status,
                'latency' => $latency,
                'details' => $details
            ];
            
        } catch (Exception $e) {
            $latency = round((microtime(true) - $startTime) * 1000);
            
            $checkId = $this->recordHealthCheck(
                self::TYPE_PANEL_SSO,
                $accountId,
                self::STATUS_FAIL,
                $latency,
                ['account_id' => $accountId],
                $e->getMessage()
            );
            
            return [
                'check_id' => $checkId,
                'status' => self::STATUS_FAIL,
                'latency' => $latency,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Check WordPress health (if integrated)
     */
    private function checkWordPressHealth($accountId)
    {
        $startTime = microtime(true);
        
        try {
            // Get WordPress service details
            $service = $this->getWordPressService($accountId);
            if (!$service) {
                return ['skipped' => true, 'reason' => 'no_wordpress_service'];
            }
            
            // Test WordPress site connectivity
            $healthResult = $this->testWordPressSite($service);
            
            $latency = round((microtime(true) - $startTime) * 1000);
            $status = $this->determineHealthStatus($latency, $healthResult);
            
            $details = [
                'domain' => $service['domain'],
                'wp_version' => $healthResult['wp_version'] ?? null,
                'response_code' => $healthResult['response_code'] ?? null
            ];
            
            $checkId = $this->recordHealthCheck(
                self::TYPE_WORDPRESS,
                $accountId,
                $status,
                $latency,
                $details,
                $status === self::STATUS_FAIL ? ($healthResult['error'] ?? 'WordPress health check failed') : null
            );
            
            return [
                'check_id' => $checkId,
                'status' => $status,
                'latency' => $latency,
                'details' => $details
            ];
            
        } catch (Exception $e) {
            $latency = round((microtime(true) - $startTime) * 1000);
            
            $checkId = $this->recordHealthCheck(
                self::TYPE_WORDPRESS,
                $accountId,
                self::STATUS_FAIL,
                $latency,
                ['account_id' => $accountId],
                $e->getMessage()
            );
            
            return [
                'check_id' => $checkId,
                'status' => self::STATUS_FAIL,
                'latency' => $latency,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Record health check result
     */
    private function recordHealthCheck($type, $accountId, $status, $latency, $details = null, $errorMessage = null)
    {
        try {
            return $this->db->table('mod_zw_health_checks')->insertGetId([
                'check_type' => $type,
                'account_id' => $accountId,
                'status' => $status,
                'latency_ms' => $latency,
                'details' => $details ? json_encode($details) : null,
                'error_message' => $errorMessage,
                'checked_at' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
        } catch (Exception $e) {
            throw new Exception("Failed to record health check: " . $e->getMessage());
        }
    }
    
    /**
     * Determine health status based on latency and response
     */
    private function determineHealthStatus($latency, $response)
    {
        // Get thresholds from settings
        $okThreshold = $this->getSetting('health.threshold.ok', self::THRESHOLD_OK);
        $warnThreshold = $this->getSetting('health.threshold.warn', self::THRESHOLD_WARN);
        
        // Check for API errors first
        if (isset($response['error']) || (isset($response['code']) && $response['code'] >= 400)) {
            return self::STATUS_FAIL;
        }
        
        // Check latency thresholds
        if ($latency <= $okThreshold) {
            return self::STATUS_OK;
        } elseif ($latency <= $warnThreshold) {
            return self::STATUS_WARN;
        } else {
            return self::STATUS_FAIL;
        }
    }
    
    /**
     * Process health alerts based on check results
     */
    private function processHealthAlerts($results, $accountId)
    {
        foreach ($results as $checkType => $result) {
            if (isset($result['status']) && $result['status'] === self::STATUS_FAIL) {
                $this->checkAndTriggerAlert($checkType, $accountId);
            }
        }
    }
    
    /**
     * Check if alert should be triggered and send notifications
     */
    private function checkAndTriggerAlert($checkType, $accountId)
    {
        // Get alert configuration
        $failureThreshold = $this->getSetting('health.alert.failure_threshold', 3);
        $timeWindowMinutes = $this->getSetting('health.alert.time_window', 60);
        
        // Check consecutive failures
        $consecutiveFailures = $this->getConsecutiveFailures($checkType, $accountId, $timeWindowMinutes);
        
        if ($consecutiveFailures >= $failureThreshold) {
            // Check if alert was already sent recently to avoid spam
            if (!$this->wasAlertRecentlySent($checkType, $accountId)) {
                $this->sendHealthAlert($checkType, $accountId, $consecutiveFailures);
            }
        }
    }
    
    /**
     * Send health alert notifications
     */
    private function sendHealthAlert($checkType, $accountId, $failureCount)
    {
        try {
            $alertData = [
                'check_type' => $checkType,
                'account_id' => $accountId,
                'failure_count' => $failureCount,
                'timestamp' => date('Y-m-d H:i:s')
            ];
            
            // Create support ticket
            $ticketData = [
                'userid' => $accountId,
                'name' => 'Health Alert',
                'email' => 'health@example.com',
                'subject' => "Health Alert: {$checkType} failing",
                'message' => "Health check {$checkType} has failed {$failureCount} consecutive times.",
                'priority' => 'High',
                'status' => 'Open'
            ];
            
            $ticketId = $this->db->table('tbltickets')->insertGetId($ticketData);
            
            // Record alert sent
            $this->recordAlertSent($checkType, $accountId, $ticketId);
            
            $this->whmcsHelper->logActivity("Health alert triggered for {$checkType} - {$failureCount} consecutive failures");
            
        } catch (Exception $e) {
            $this->whmcsHelper->logActivity('Failed to send health alert: ' . $e->getMessage());
        }
    }

    /**
     * Send general alert (used by SLA system)
     */
    private function sendAlert($subject, $message, $accountId = null)
    {
        try {
            // Create support ticket
            $ticketData = [
                'userid' => $accountId ?: 0,
                'name' => 'ZeeWay System Alert',
                'email' => 'system@zeeway.com',
                'subject' => $subject,
                'message' => $message,
                'priority' => 'High',
                'status' => 'Open'
            ];
            
            $ticketId = $this->db->table('tbltickets')->insertGetId($ticketData);
            
            $this->whmcsHelper->logActivity("Alert sent: {$subject}");
            
            return $ticketId;
            
        } catch (Exception $e) {
            $this->whmcsHelper->logActivity('Failed to send alert: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get health summary for dashboard
     */
    public function getHealthSummary($accountId = null)
    {
        $this->requirePermission('zw.health.view');
        
        $types = [self::TYPE_LB_API, self::TYPE_PANEL_SSO, self::TYPE_WORDPRESS];
        $summary = [];
        
        foreach ($types as $type) {
            $summary[$type] = $this->getTypeHealthSummary($type, $accountId);
        }
        
        return $summary;
    }
    
    /**
     * Get health summary for specific check type
     */
    private function getTypeHealthSummary($type, $accountId)
    {
        try {
            // Get latest check
            $latest = $this->db->table('mod_zw_health_checks')
                ->where('check_type', $type)
                ->when($accountId, function($query) use ($accountId) {
                    return $query->where('account_id', $accountId);
                })
                ->orderBy('checked_at', 'desc')
                ->first();
            
            // Get 24h statistics
            $stats = $this->db->table('mod_zw_health_checks')
                ->where('check_type', $type)
                ->when($accountId, function($query) use ($accountId) {
                    return $query->where('account_id', $accountId);
                })
                ->where('checked_at', '>=', date('Y-m-d H:i:s', strtotime('-24 hours')))
                ->selectRaw('
                    AVG(latency_ms) as avg_latency,
                    COUNT(*) as total_checks,
                    SUM(CASE WHEN status = "ok" THEN 1 ELSE 0 END) as ok_count,
                    SUM(CASE WHEN status = "warn" THEN 1 ELSE 0 END) as warn_count,
                    SUM(CASE WHEN status = "fail" THEN 1 ELSE 0 END) as fail_count
                ')
                ->first();
            
            $uptime = $stats && $stats->total_checks > 0 ? 
                round(($stats->ok_count + $stats->warn_count) / $stats->total_checks * 100, 2) : 0;
            
            return [
                'latest' => $latest,
                'stats_24h' => $stats,
                'uptime_24h' => $uptime
            ];
            
        } catch (Exception $e) {
            throw new Exception("Failed to get health summary for {$type}: " . $e->getMessage());
        }
    }
    
    /**
     * Get sparkline data for health visualization
     */
    public function getSparklineData($checkType, $accountId = null, $days = 14)
    {
        $this->requirePermission('zw.health.view');
        
        try {
            return $this->db->table('mod_zw_health_checks')
                ->where('check_type', $checkType)
                ->when($accountId, function($query) use ($accountId) {
                    return $query->where('account_id', $accountId);
                })
                ->where('checked_at', '>=', date('Y-m-d', strtotime("-{$days} days")))
                ->selectRaw('
                    DATE(checked_at) as check_date,
                    AVG(latency_ms) as avg_latency,
                    COUNT(*) as total_checks,
                    SUM(CASE WHEN status = "ok" THEN 1 ELSE 0 END) as ok_count,
                    SUM(CASE WHEN status = "warn" THEN 1 ELSE 0 END) as warn_count,
                    SUM(CASE WHEN status = "fail" THEN 1 ELSE 0 END) as fail_count
                ')
                ->groupBy('check_date')
                ->orderBy('check_date')
                ->get();
            
        } catch (Exception $e) {
            throw new Exception("Failed to get sparkline data: " . $e->getMessage());
        }
    }
    
    /**
     * Get consecutive failures count
     */
    private function getConsecutiveFailures($checkType, $accountId, $minutes = 60)
    {
        try {
            // Get all recent failures
            $recentFailures = $this->db->table('mod_zw_health_checks')
                ->where('check_type', $checkType)
                ->when($accountId, function($query) use ($accountId) {
                    return $query->where('account_id', $accountId);
                })
                ->where('status', 'fail')
                ->where('checked_at', '>=', date('Y-m-d H:i:s', strtotime("-{$minutes} minutes")))
                ->orderBy('checked_at', 'desc')
                ->get();
            
            if ($recentFailures->isEmpty()) {
                return 0;
            }
            
            // Find most recent success
            $lastSuccess = $this->db->table('mod_zw_health_checks')
                ->where('check_type', $checkType)
                ->when($accountId, function($query) use ($accountId) {
                    return $query->where('account_id', $accountId);
                })
                ->whereIn('status', ['ok', 'warn'])
                ->where('checked_at', '>=', date('Y-m-d H:i:s', strtotime("-{$minutes} minutes")))
                ->orderBy('checked_at', 'desc')
                ->first();
            
            // Count failures since last success
            $consecutiveCount = 0;
            foreach ($recentFailures as $failure) {
                if (!$lastSuccess || $failure->checked_at > $lastSuccess->checked_at) {
                    $consecutiveCount++;
                }
            }
            
            return $consecutiveCount;
            
        } catch (Exception $e) {
            throw new Exception("Failed to check consecutive failures: " . $e->getMessage());
        }
    }
    
    /**
     * Check if maintenance window is active
     */
    private function isMaintenanceWindowActive()
    {
        $maintWindowStart = $this->getSetting('health.maintenance.start_time');
        $maintWindowDuration = $this->getSetting('health.maintenance.duration_hours', 0);
        
        if (!$maintWindowStart || $maintWindowDuration == 0) {
            return false;
        }
        
        $startTime = strtotime($maintWindowStart);
        $endTime = $startTime + ($maintWindowDuration * 3600);
        $currentTime = time();
        
        return $currentTime >= $startTime && $currentTime <= $endTime;
    }
    
    /**
     * Helper methods
     */
    private function isWordPressCheckEnabled()
    {
        return $this->getSetting('health.wordpress.enabled', false);
    }
    
    private function getSetting($key, $default = null)
    {
        // Use simple configuration lookup for now
        $configMap = [
            'health.threshold.ok' => 800,
            'health.threshold.warn' => 2000,
            'health.alert.failure_threshold' => 3,
            'health.alert.time_window' => 60,
            'health.wordpress.enabled' => false,
            'health.webhook.enabled' => false
        ];
        
        return $configMap[$key] ?? $default;
    }
    
    private function getWordPressService($accountId)
    {
        // Simplified WordPress service lookup
        return $this->db->table('tblhosting')
            ->join('tblproducts', 'tblhosting.packageid', '=', 'tblproducts.id')
            ->where('tblhosting.id', $accountId)
            ->where('tblproducts.name', 'like', '%wordpress%')
            ->select('tblhosting.*', 'tblproducts.name as productname')
            ->first();
    }
    
    private function testWordPressSite($service)
    {
        // Simple WordPress site health test
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://' . $service->domain);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_USERAGENT, 'ZeeWay Health Check');
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError) {
            return ['error' => $curlError];
        }
        
        return [
            'status' => $httpCode >= 200 && $httpCode < 400 ? 'ok' : 'fail',
            'response_code' => $httpCode,
            'wp_version' => $this->extractWpVersion($response)
        ];
    }
    
    private function extractWpVersion($html)
    {
        // Simple WordPress version detection
        if (preg_match('/wp-content\/themes|wp-includes/', $html)) {
            return 'detected';
        }
        return null;
    }
    
    private function wasAlertRecentlySent($checkType, $accountId)
    {
        // Check if alert was sent in last hour to prevent spam
        $recentAlert = $this->db->table('mod_zw_health_alerts')
            ->where('check_type', $checkType)
            ->where('account_id', $accountId)
            ->where('sent_at', '>=', date('Y-m-d H:i:s', strtotime('-1 hour')))
            ->first();
            
        return !empty($recentAlert);
    }
    
    private function recordAlertSent($checkType, $accountId, $ticketId)
    {
        // Record that alert was sent
        $this->db->table('mod_zw_health_alerts')->insert([
            'check_type' => $checkType,
            'account_id' => $accountId,
            'ticket_id' => $ticketId,
            'sent_at' => date('Y-m-d H:i:s'),
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }

    // ===========================================
    // Enhanced SLA Management Methods
    // ===========================================

    /**
     * Enhanced health status determination using SLA thresholds
     */
    private function determineSlaAwareHealthStatus($checkType, $accountId, $latency, $response)
    {
        // Get SLA thresholds for this check type and account
        $threshold = SlaThreshold::getActiveThreshold($checkType, $accountId);
        
        if (!$threshold) {
            // Fall back to legacy method if no SLA threshold defined
            return $this->determineHealthStatus($latency, $response);
        }
        
        // Check for API errors first
        if (isset($response['error']) || (isset($response['code']) && $response['code'] >= 400)) {
            $status = self::STATUS_FAIL;
            // Check for SLA violation
            $this->checkSlaViolation($threshold, $checkType, $accountId, $latency, $status);
            return $status;
        }
        
        // Determine status based on SLA thresholds
        $status = $threshold->checkThreshold($latency);
        
        // Check for SLA violation
        if ($status === self::STATUS_FAIL || $status === self::STATUS_WARN) {
            $this->checkSlaViolation($threshold, $checkType, $accountId, $latency, $status);
        }
        
        return $status;
    }

    /**
     * Check and record SLA violations
     */
    private function checkSlaViolation($threshold, $checkType, $accountId, $latency, $status)
    {
        // Only record violations for failed checks or if latency exceeds critical threshold
        if ($status !== self::STATUS_FAIL && $latency <= $threshold->warning_threshold) {
            return;
        }
        
        // Get the latest health check for context
        $healthCheck = HealthCheck::where('check_type', $checkType)
                                  ->where('account_id', $accountId)
                                  ->orderBy('checked_at', 'desc')
                                  ->first();
        
        // Check if there's already an active violation
        $activeViolation = SlaViolation::getActiveViolation($threshold->id, $accountId);
        
        if (!$activeViolation) {
            // Create new violation
            $severity = ($latency > $threshold->critical_threshold) ? 
                       SlaViolation::SEVERITY_CRITICAL : 
                       SlaViolation::SEVERITY_WARNING;
                       
            SlaViolation::create([
                'threshold_id' => $threshold->id,
                'account_id' => $accountId,
                'check_id' => $healthCheck ? $healthCheck->id : null,
                'metric_value' => $latency,
                'severity' => $severity,
                'status' => SlaViolation::STATUS_ACTIVE,
                'started_at' => date('Y-m-d H:i:s'),
                'details' => json_encode([
                    'check_type' => $checkType,
                    'latency_ms' => $latency,
                    'threshold_exceeded' => $threshold->critical_threshold,
                    'health_status' => $status
                ])
            ]);
            
            // Send SLA violation alert
            $this->sendSlaViolationAlert($checkType, $accountId, $threshold, $latency, $severity);
        } else {
            // Update existing violation with latest metric
            $activeViolation->update([
                'metric_value' => $latency,
                'check_id' => $healthCheck ? $healthCheck->id : null,
                'details' => json_encode(array_merge(
                    json_decode($activeViolation->details, true) ?: [],
                    [
                        'latest_latency_ms' => $latency,
                        'latest_check' => date('Y-m-d H:i:s')
                    ]
                ))
            ]);
        }
    }

    /**
     * Send SLA violation alert
     */
    private function sendSlaViolationAlert($checkType, $accountId, $threshold, $latency, $severity)
    {
        $severityText = ($severity === SlaViolation::SEVERITY_CRITICAL) ? 'CRITICAL' : 'WARNING';
        
        $message = "SLA {$severityText} VIOLATION DETECTED\n\n";
        $message .= "Check Type: " . strtoupper($checkType) . "\n";
        $message .= "Account ID: {$accountId}\n";
        $message .= "Current Latency: {$latency}ms\n";
        $message .= "SLA Threshold: {$threshold->critical_threshold}ms\n";
        $message .= "Detected At: " . date('Y-m-d H:i:s') . "\n\n";
        $message .= "This violation has been automatically logged and requires attention.";
        
        // Use existing alert infrastructure
        $this->sendAlert('SLA Violation: ' . strtoupper($checkType), $message, $accountId);
    }

    /**
     * Generate and store SLA metrics for a period
     */
    public function generateSlaMetrics($checkType, $accountId, $periodStart, $periodEnd, $periodType = SlaMetric::PERIOD_HOURLY)
    {
        $this->requirePermission('zw.health.manage');
        
        try {
            // Generate metrics for the period
            $metrics = SlaMetric::generateMetricsForPeriod($checkType, $accountId, $periodStart, $periodEnd, $periodType);
            
            // Store metrics in database
            SlaMetric::storeMetrics($metrics);
            
            // Check if metrics violate any SLA thresholds
            $this->checkMetricsForSlaViolations($metrics);
            
            return $metrics;
            
        } catch (Exception $e) {
            $this->whmcsHelper->logActivity('Failed to generate SLA metrics: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Check if generated metrics violate SLA thresholds
     */
    private function checkMetricsForSlaViolations($metrics)
    {
        foreach ($metrics as $metric) {
            $threshold = SlaThreshold::getActiveThreshold($metric['check_type'], $metric['account_id']);
            
            if (!$threshold) {
                continue;
            }
            
            // Check uptime SLA
            if ($metric['metric_name'] === SlaMetric::METRIC_UPTIME && $threshold->uptime_threshold) {
                if ($metric['metric_value'] < $threshold->uptime_threshold) {
                    $this->recordUptimeSlaViolation($threshold, $metric);
                }
            }
            
            // Check latency SLA
            if ($metric['metric_name'] === SlaMetric::METRIC_LATENCY_AVG && $threshold->critical_threshold) {
                if ($metric['metric_value'] > $threshold->critical_threshold) {
                    $this->recordLatencySlaViolation($threshold, $metric);
                }
            }
        }
    }

    /**
     * Record uptime SLA violation
     */
    private function recordUptimeSlaViolation($threshold, $metric)
    {
        $activeViolation = SlaViolation::getActiveViolation($threshold->id, $metric['account_id']);
        
        if (!$activeViolation) {
            SlaViolation::create([
                'threshold_id' => $threshold->id,
                'account_id' => $metric['account_id'],
                'metric_value' => $metric['metric_value'],
                'severity' => SlaViolation::SEVERITY_CRITICAL,
                'status' => SlaViolation::STATUS_ACTIVE,
                'started_at' => $metric['period_start'],
                'details' => json_encode([
                    'violation_type' => 'uptime',
                    'metric_name' => $metric['metric_name'],
                    'actual_uptime' => $metric['metric_value'],
                    'required_uptime' => $threshold->uptime_threshold,
                    'period_start' => $metric['period_start'],
                    'period_end' => $metric['period_end'],
                    'sample_count' => $metric['sample_count']
                ])
            ]);
        }
    }

    /**
     * Record latency SLA violation
     */
    private function recordLatencySlaViolation($threshold, $metric)
    {
        $activeViolation = SlaViolation::getActiveViolation($threshold->id, $metric['account_id']);
        
        if (!$activeViolation) {
            SlaViolation::create([
                'threshold_id' => $threshold->id,
                'account_id' => $metric['account_id'],
                'metric_value' => $metric['metric_value'],
                'severity' => SlaViolation::SEVERITY_WARNING,
                'status' => SlaViolation::STATUS_ACTIVE,
                'started_at' => $metric['period_start'],
                'details' => json_encode([
                    'violation_type' => 'latency',
                    'metric_name' => $metric['metric_name'],
                    'actual_latency' => $metric['metric_value'],
                    'threshold_latency' => $threshold->critical_threshold,
                    'period_start' => $metric['period_start'],
                    'period_end' => $metric['period_end'],
                    'sample_count' => $metric['sample_count']
                ])
            ]);
        }
    }

    /**
     * Get comprehensive SLA dashboard data
     */
    public function getSlaOverview($accountId = null)
    {
        $this->requirePermission('zw.health.view');
        
        $overview = [
            'uptime' => [],
            'latency' => [],
            'violations' => [],
            'metrics' => []
        ];
        
        $checkTypes = [self::TYPE_LB_API, self::TYPE_PANEL_SSO, self::TYPE_WORDPRESS];
        
        foreach ($checkTypes as $checkType) {
            // Get current uptime (last 24 hours)
            $dayStart = date('Y-m-d H:i:s', strtotime('-24 hours'));
            $dayEnd = date('Y-m-d H:i:s');
            
            $uptime = SlaMetric::calculateUptime($checkType, $accountId, $dayStart, $dayEnd);
            $avgLatency = SlaMetric::calculateAverageLatency($checkType, $accountId, $dayStart, $dayEnd);
            
            $overview['uptime'][$checkType] = $uptime;
            $overview['latency'][$checkType] = round($avgLatency, 2);
            
            // Get active violations
            $violations = SlaViolation::getActiveViolations($accountId)
                                     ->filter(function($violation) use ($checkType) {
                                         $details = json_decode($violation->details, true);
                                         return isset($details['check_type']) && $details['check_type'] === $checkType;
                                     });
            
            $overview['violations'][$checkType] = $violations->count();
        }
        
        // Get recent metrics trends
        $overview['metrics'] = $this->getRecentMetricsTrends($accountId);
        
        return $overview;
    }

    /**
     * Get recent metrics trends for dashboard
     */
    private function getRecentMetricsTrends($accountId, $hours = 24)
    {
        $since = date('Y-m-d H:i:s', strtotime("-{$hours} hours"));
        
        $trends = [];
        $checkTypes = [self::TYPE_LB_API, self::TYPE_PANEL_SSO, self::TYPE_WORDPRESS];
        
        foreach ($checkTypes as $checkType) {
            $metrics = SlaMetric::where('check_type', $checkType)
                                ->where('period_start', '>=', $since)
                                ->whereIn('metric_name', [SlaMetric::METRIC_UPTIME, SlaMetric::METRIC_LATENCY_AVG])
                                ->orderBy('period_start', 'asc')
                                ->get();
            
            if ($accountId) {
                $metrics = $metrics->where('account_id', $accountId);
            }
            
            $trends[$checkType] = [
                'uptime' => [],
                'latency' => []
            ];
            
            foreach ($metrics as $metric) {
                if ($metric->metric_name === SlaMetric::METRIC_UPTIME) {
                    $trends[$checkType]['uptime'][] = [
                        'time' => $metric->period_start,
                        'value' => $metric->metric_value
                    ];
                } elseif ($metric->metric_name === SlaMetric::METRIC_LATENCY_AVG) {
                    $trends[$checkType]['latency'][] = [
                        'time' => $metric->period_start,
                        'value' => $metric->metric_value
                    ];
                }
            }
        }
        
        return $trends;
    }
}
