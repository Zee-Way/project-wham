<?php

namespace ZeeWay\Cron;

use ZeeWay\Services\HealthService;
use ZeeWay\Models\SlaThreshold;
use ZeeWay\Models\SlaMetric;
use ZeeWay\Models\SlaViolation;
use ZeeWay\Models\HealthCheck;
use Exception;

class SlaMonitoringCron
{
    private $healthService;
    
    public function __construct()
    {
        $this->healthService = new HealthService();
    }
    
    /**
     * Main cron execution - run every hour
     */
    public function execute()
    {
        try {
            echo "Starting SLA Monitoring Cron at " . date('Y-m-d H:i:s') . "\n";
            
            // Generate hourly metrics for the previous hour
            $this->generateHourlyMetrics();
            
            // Check for SLA violations
            $this->checkSlaViolations();
            
            // Cleanup old data
            $this->cleanupOldData();
            
            echo "SLA Monitoring Cron completed successfully\n";
            
        } catch (Exception $e) {
            echo "SLA Monitoring Cron failed: " . $e->getMessage() . "\n";
            error_log("SLA Monitoring Cron failed: " . $e->getMessage());
        }
    }
    
    /**
     * Generate hourly SLA metrics for all check types
     */
    private function generateHourlyMetrics()
    {
        echo "Generating hourly SLA metrics...\n";
        
        $checkTypes = ['lb_api', 'panel_sso', 'wordpress'];
        $now = new \DateTime();
        $hourStart = $now->sub(new \DateInterval('PT1H'))->format('Y-m-d H:00:00');
        $hourEnd = (new \DateTime($hourStart))->add(new \DateInterval('PT1H'))->format('Y-m-d H:00:00');
        
        foreach ($checkTypes as $checkType) {
            echo "  Processing {$checkType}...\n";
            
            // Get distinct account IDs for this check type
            $accounts = HealthCheck::where('check_type', $checkType)
                                   ->where('checked_at', '>=', $hourStart)
                                   ->where('checked_at', '<', $hourEnd)
                                   ->select('account_id')
                                   ->distinct()
                                   ->get();
            
            foreach ($accounts as $account) {
                try {
                    $metrics = $this->healthService->generateSlaMetrics(
                        $checkType,
                        $account->account_id,
                        $hourStart,
                        $hourEnd,
                        SlaMetric::PERIOD_HOURLY
                    );
                    
                    echo "    Generated " . count($metrics) . " metrics for account {$account->account_id}\n";
                    
                } catch (Exception $e) {
                    echo "    Failed to generate metrics for account {$account->account_id}: " . $e->getMessage() . "\n";
                }
            }
            
            // Also generate global metrics (account_id = null)
            try {
                $metrics = $this->healthService->generateSlaMetrics(
                    $checkType,
                    null,
                    $hourStart,
                    $hourEnd,
                    SlaMetric::PERIOD_HOURLY
                );
                
                echo "    Generated " . count($metrics) . " global metrics for {$checkType}\n";
                
            } catch (Exception $e) {
                echo "    Failed to generate global metrics for {$checkType}: " . $e->getMessage() . "\n";
            }
        }
    }
    
    /**
     * Check for ongoing SLA violations
     */
    private function checkSlaViolations()
    {
        echo "Checking for SLA violations...\n";
        
        $checkTypes = ['lb_api', 'panel_sso', 'wordpress'];
        $violationCount = 0;
        
        foreach ($checkTypes as $checkType) {
            $thresholds = SlaThreshold::where('check_type', $checkType)
                                     ->where('enabled', true)
                                     ->get();
            
            foreach ($thresholds as $threshold) {
                // Get recent health checks for this threshold
                $recentChecks = HealthCheck::where('check_type', $checkType)
                                           ->where('account_id', $threshold->account_id)
                                           ->where('checked_at', '>=', date('Y-m-d H:i:s', strtotime('-5 minutes')))
                                           ->orderBy('checked_at', 'desc')
                                           ->limit(3)
                                           ->get();
                
                foreach ($recentChecks as $check) {
                    if ($check->status === 'fail' || $check->latency_ms > $threshold->critical_threshold) {
                        // This would be handled in the main health check process
                        // but we can double-check here for any missed violations
                        $violationCount++;
                    }
                }
            }
        }
        
        echo "  Checked SLA violations, found {$violationCount} potential issues\n";
    }
    
    /**
     * Clean up old SLA data
     */
    private function cleanupOldData()
    {
        echo "Cleaning up old SLA data...\n";
        
        try {
            // Keep hourly metrics for 30 days
            $hourlyCleanupDate = date('Y-m-d H:i:s', strtotime('-30 days'));
            $deletedHourly = SlaMetric::where('period_type', SlaMetric::PERIOD_HOURLY)
                                     ->where('created_at', '<', $hourlyCleanupDate)
                                     ->delete();
            
            // Keep daily metrics for 1 year
            $dailyCleanupDate = date('Y-m-d H:i:s', strtotime('-1 year'));
            $deletedDaily = SlaMetric::where('period_type', SlaMetric::PERIOD_DAILY)
                                    ->where('created_at', '<', $dailyCleanupDate)
                                    ->delete();
            
            // Keep resolved violations for 90 days
            $violationCleanupDate = date('Y-m-d H:i:s', strtotime('-90 days'));
            $deletedViolations = SlaViolation::where('status', 'resolved')
                                                           ->where('resolved_at', '<', $violationCleanupDate)
                                                           ->delete();
            
            echo "  Cleaned up {$deletedHourly} hourly metrics, {$deletedDaily} daily metrics, {$deletedViolations} old violations\n";
            
        } catch (Exception $e) {
            echo "  Cleanup failed: " . $e->getMessage() . "\n";
        }
    }
    
    /**
     * Generate daily SLA reports (run once per day)
     */
    public function generateDailyReports()
    {
        echo "Generating daily SLA reports...\n";
        
        $checkTypes = ['lb_api', 'panel_sso', 'wordpress'];
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $dayStart = $yesterday . ' 00:00:00';
        $dayEnd = $yesterday . ' 23:59:59';
        
        foreach ($checkTypes as $checkType) {
            echo "  Processing daily report for {$checkType}...\n";
            
            // Get distinct account IDs
            $accounts = HealthCheck::where('check_type', $checkType)
                                   ->where('checked_at', '>=', $dayStart)
                                   ->where('checked_at', '<=', $dayEnd)
                                   ->select('account_id')
                                   ->distinct()
                                   ->get();
            
            foreach ($accounts as $account) {
                try {
                    $metrics = $this->healthService->generateSlaMetrics(
                        $checkType,
                        $account->account_id,
                        $dayStart,
                        $dayEnd,
                        SlaMetric::PERIOD_DAILY
                    );
                    
                } catch (Exception $e) {
                    echo "    Failed to generate daily metrics for account {$account->account_id}: " . $e->getMessage() . "\n";
                }
            }
            
            // Generate global daily metrics
            try {
                $metrics = $this->healthService->generateSlaMetrics(
                    $checkType,
                    null,
                    $dayStart,
                    $dayEnd,
                    SlaMetric::PERIOD_DAILY
                );
                
            } catch (Exception $e) {
                echo "    Failed to generate global daily metrics for {$checkType}: " . $e->getMessage() . "\n";
            }
        }
        
        echo "Daily SLA reports generated\n";
    }
}
