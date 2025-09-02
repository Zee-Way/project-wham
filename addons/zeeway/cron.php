<?php

use ZeeWay\Services\MarginGuardrails;
use ZeeWay\Services\HealthMonitor;
use ZeeWay\Services\BackupService;
use ZeeWay\Services\SecretService;
use ZeeWay\Models\PriceCache;
use ZeeWay\Models\HealthCheck;
use ZeeWay\Models\DiagnoseRun;
use WHMCS\Database\Capsule;

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

// Initialize WHMCS environment for cron execution
require_once __DIR__ . '/../../../init.php';

// Ensure we have access to WHMCS functions
if (!function_exists('logActivity')) {
    function logActivity($description, $userid = null, $adminid = null) {
        try {
            if (class_exists('\WHMCS\Activity\Activity')) {
                return \WHMCS\Activity\Activity::add($description, $userid, $adminid);
            } elseif (function_exists('full_query')) {
                // Fallback to direct database insert for WHMCS < 7.0
                $userid = (int)$userid;
                $adminid = (int)$adminid;
                $description = mysql_real_escape_string($description);
                $query = "INSERT INTO tblactivitylog (date, description, user, admin) VALUES (NOW(), '$description', '$userid', '$adminid')";
                return full_query($query);
            }
        } catch (Exception $e) {
            error_log("ZeeWay logActivity error: " . $e->getMessage());
        }
        
        // Final fallback to error log
        error_log("ZeeWay Activity: $description");
        return false;
    }
}

// Helper function to check if ZeeWay config is enabled
if (!function_exists('isZeeWayConfigEnabled')) {
    function isZeeWayConfigEnabled($configKey) {
        try {
            $result = Capsule::table('tbladdonmodules')
                            ->where('module', 'zeeway')
                            ->where('setting', $configKey)
                            ->where('value', '1')
                            ->first();
            return !empty($result);
        } catch (Exception $e) {
            error_log("ZeeWay config check error: " . $e->getMessage());
            return false;
        }
    }
}

/**
 * ZeeWay Daily Cron Job Runner
 * Called by hook system at 02:00 daily
 */
function runZeeWayDailyCron()
{
    logActivity('ZeeWay Daily Cron: Starting execution');
    
    try {
        // Price synchronization (if enabled)
        if (isZeeWayConfigEnabled('enable_margin_guardrails')) {
            runPriceSyncCron();
        }
        
        // Secret rotation reminders
        runSecretRotationCron();
        
        // Cleanup old data
        runDataCleanupCron();
        
        logActivity('ZeeWay Daily Cron: Completed successfully');
        
    } catch (Exception $e) {
        logActivity('ZeeWay Daily Cron Error: ' . $e->getMessage());
    }
}

/**
 * ZeeWay Hourly Cron Job Runner
 * Should be called every hour via WHMCS cron or system cron
 */
function runZeeWayHourlyCron()
{
    logActivity('ZeeWay Hourly Cron: Starting execution');
    
    try {
        // Health monitoring (if enabled)
        if (isZeeWayConfigEnabled('enable_health_monitoring')) {
            runHealthChecksCron();
        }
        
        logActivity('ZeeWay Hourly Cron: Completed successfully');
        
    } catch (Exception $e) {
        logActivity('ZeeWay Hourly Cron Error: ' . $e->getMessage());
    }
}

/**
 * ZeeWay Weekly Cron Job Runner
 * Should be called weekly via WHMCS cron or system cron
 */
function runZeeWayWeeklyCron()
{
    logActivity('ZeeWay Weekly Cron: Starting execution');
    
    try {
        // Backup awareness checks (if enabled)
        if (isZeeWayConfigEnabled('enable_backup_awareness')) {
            runBackupProbesCron();
        }
        
        logActivity('ZeeWay Weekly Cron: Completed successfully');
        
    } catch (Exception $e) {
        logActivity('ZeeWay Weekly Cron Error: ' . $e->getMessage());
    }
}

/**
 * Price Synchronization Cron
 * Fetch latest prices and apply margin guardrails
 */
function runPriceSyncCron()
{
    logActivity('ZeeWay Price Sync: Starting');
    
    try {
        $guardrails = new MarginGuardrails();
        
        // Fetch fresh prices from LogicBoxes
        $fetchResults = $guardrails->fetchAndCachePrices();
        $totalCached = 0;
        
        foreach ($fetchResults as $accountId => $result) {
            if (isset($result['cached'])) {
                $totalCached += $result['cached'];
            }
        }
        
        logActivity("ZeeWay Price Sync: Cached {$totalCached} price entries");
        
        // Apply pricing rules (dry run first)
        $applyResults = $guardrails->applyPriceUpdates(null, false);
        $totalUpdated = 0;
        $totalErrors = 0;
        
        foreach ($applyResults as $ruleId => $results) {
            foreach ($results as $result) {
                if ($result['status'] === 'updated') {
                    $totalUpdated++;
                } elseif ($result['status'] === 'skipped') {
                    $totalErrors++;
                }
            }
        }
        
        logActivity("ZeeWay Price Sync: Updated {$totalUpdated} prices, {$totalErrors} skipped");
        
    } catch (Exception $e) {
        logActivity('ZeeWay Price Sync Error: ' . $e->getMessage());
    }
}

/**
 * Health Checks Cron
 * Monitor LogicBoxes API and panel SSO health
 */
function runHealthChecksCron()
{
    try {
        $monitor = new HealthMonitor();
        $results = $monitor->runHealthChecks();
        
        $totalChecks = 0;
        $failedChecks = 0;
        
        foreach ($results as $accountId => $accountResults) {
            foreach ($accountResults as $checkType => $result) {
                $totalChecks++;
                if (!$result['success']) {
                    $failedChecks++;
                }
            }
        }
        
        logActivity("ZeeWay Health Checks: {$totalChecks} checks completed, {$failedChecks} failed");
        
    } catch (Exception $e) {
        logActivity('ZeeWay Health Checks Error: ' . $e->getMessage());
    }
}

/**
 * Backup Probes Cron
 * Check backup status for all services
 */
function runBackupProbesCron()
{
    logActivity('ZeeWay Backup Probes: Starting');
    
    try {
        $backupService = new BackupService();
        $results = $backupService->probeBackupStatus();
        
        $totalChecked = count($results);
        $needingBackup = 0;
        
        foreach ($results as $serviceId => $result) {
            if (isset($result['provider']) && $result['provider'] === 'none') {
                $needingBackup++;
            }
        }
        
        logActivity("ZeeWay Backup Probes: {$totalChecked} services checked, {$needingBackup} need backup");
        
        // Send reminders for services needing backup
        if ($needingBackup > 0) {
            $remindersSent = $backupService->scheduleBackupReminders();
            logActivity("ZeeWay Backup Reminders: Sent " . count($remindersSent) . " reminders");
        }
        
    } catch (Exception $e) {
        logActivity('ZeeWay Backup Probes Error: ' . $e->getMessage());
    }
}

/**
 * Secret Rotation Reminders Cron
 * Check for secrets that need rotation and send reminders
 */
function runSecretRotationCron()
{
    logActivity('ZeeWay Secret Rotation: Starting checks');
    
    try {
        $secretService = new SecretService();
        $result = $secretService->checkRotationReminders();
        
        if ($result['count'] > 0) {
            logActivity("ZeeWay Secret Rotation: {$result['count']} secrets need rotation");
        } else {
            logActivity('ZeeWay Secret Rotation: All secrets up to date');
        }
        
    } catch (Exception $e) {
        logActivity('ZeeWay Secret Rotation Error: ' . $e->getMessage());
    }
}

/**
 * Data Cleanup Cron
 * Remove old data to keep database clean
 */
function runDataCleanupCron()
{
    logActivity('ZeeWay Data Cleanup: Starting');
    
    try {
        $cleaned = 0;
        
        // Clean old price cache entries (older than 7 days)
        $cleaned += PriceCache::cleanupOld(7);
        
        // Clean old health check records (older than 30 days)
        $cleaned += HealthCheck::cleanup(30);
        
        // Clean old diagnostic runs (older than 30 days)
        $cleaned += DiagnoseRun::cleanup(30);
        
        logActivity("ZeeWay Data Cleanup: Removed {$cleaned} old records");
        
    } catch (Exception $e) {
        logActivity('ZeeWay Data Cleanup Error: ' . $e->getMessage());
    }
}

/**
 * Manual Cron Trigger Functions
 * These can be called directly for testing or manual execution
 */

function zeeway_cron_price_sync()
{
    if (!isZeeWayConfigEnabled('enable_margin_guardrails')) {
        return ['error' => 'Margin guardrails are disabled'];
    }
    
    try {
        runPriceSyncCron();
        return ['success' => true, 'message' => 'Price sync completed'];
    } catch (Exception $e) {
        return ['error' => $e->getMessage()];
    }
}

function zeeway_cron_health_check()
{
    if (!isZeeWayConfigEnabled('enable_health_monitoring')) {
        return ['error' => 'Health monitoring is disabled'];
    }
    
    try {
        runHealthChecksCron();
        return ['success' => true, 'message' => 'Health checks completed'];
    } catch (Exception $e) {
        return ['error' => $e->getMessage()];
    }
}

function zeeway_cron_backup_probe()
{
    if (!isZeeWayConfigEnabled('enable_backup_awareness')) {
        return ['error' => 'Backup awareness is disabled'];
    }
    
    try {
        runBackupProbesCron();
        return ['success' => true, 'message' => 'Backup probes completed'];
    } catch (Exception $e) {
        return ['error' => $e->getMessage()];
    }
}

function zeeway_cron_secret_rotation()
{
    try {
        runSecretRotationCron();
        return ['success' => true, 'message' => 'Secret rotation checks completed'];
    } catch (Exception $e) {
        return ['error' => $e->getMessage()];
    }
}

/**
 * Cron Status Check
 * Verify that cron jobs are running as expected
 */
function zeeway_check_cron_status()
{
    $status = [
        'price_sync' => [
            'name' => 'Price Synchronization',
            'frequency' => 'Daily at 02:00',
            'last_run' => getCronLastRun('price_sync'),
            'status' => 'unknown'
        ],
        'health_check' => [
            'name' => 'Health Monitoring', 
            'frequency' => 'Hourly',
            'last_run' => getCronLastRun('health_check'),
            'status' => 'unknown'
        ],
        'backup_probe' => [
            'name' => 'Backup Status Check',
            'frequency' => 'Weekly (Sunday 03:00)',
            'last_run' => getCronLastRun('backup_probe'),
            'status' => 'unknown'
        ],
        'secret_rotation' => [
            'name' => 'Secret Rotation Reminders',
            'frequency' => 'Daily at 09:00',
            'last_run' => getCronLastRun('secret_rotation'),
            'status' => 'unknown'
        ]
    ];
    
    // Determine status based on last run times
    $now = time();
    foreach ($status as $job => &$info) {
        if (!$info['last_run']) {
            $info['status'] = 'never_run';
        } else {
            $lastRun = strtotime($info['last_run']);
            $hoursSince = ($now - $lastRun) / 3600;
            
            switch ($job) {
                case 'price_sync':
                case 'secret_rotation':
                    $info['status'] = $hoursSince > 30 ? 'overdue' : 'ok';
                    break;
                case 'health_check':
                    $info['status'] = $hoursSince > 2 ? 'overdue' : 'ok';
                    break;
                case 'backup_probe':
                    $info['status'] = $hoursSince > 168 ? 'overdue' : 'ok'; // 1 week
                    break;
            }
        }
    }
    
    return $status;
}

/**
 * Helper Functions
 */

function getCronLastRun($jobType)
{
    try {
        $logEntry = Capsule::table('tblactivitylog')
                          ->where('description', 'like', "ZeeWay {$jobType}%")
                          ->orderBy('date', 'desc')
                          ->first();
        
        return $logEntry ? $logEntry->date : null;
    } catch (Exception $e) {
        return null;
    }
}

/**
 * System Cron Integration
 * Add these to your system crontab for optimal performance:
 * 
 * # ZeeWay Hourly Health Checks
 * 0 * * * * /usr/local/bin/php -q /path/to/whmcs/modules/addons/zeeway/cron.php hourly
 * 
 * # ZeeWay Daily Price Sync and Maintenance
 * 0 2 * * * /usr/local/bin/php -q /path/to/whmcs/modules/addons/zeeway/cron.php daily
 * 
 * # ZeeWay Weekly Backup Probes
 * 0 3 * * 0 /usr/local/bin/php -q /path/to/whmcs/modules/addons/zeeway/cron.php weekly
 * 
 * # ZeeWay Secret Rotation Reminders
 * 0 9 * * * /usr/local/bin/php -q /path/to/whmcs/modules/addons/zeeway/cron.php secrets
 */

// Command line execution support
if (php_sapi_name() === 'cli' && isset($argv[1])) {
    define('WHMCS', true);
    
    // Include WHMCS configuration
    $whmcsPath = dirname(dirname(dirname(__DIR__)));
    require_once $whmcsPath . '/configuration.php';
    require_once $whmcsPath . '/includes/functions.php';
    require_once $whmcsPath . '/includes/clientfunctions.php';
    
    switch ($argv[1]) {
        case 'hourly':
            runZeeWayHourlyCron();
            break;
        case 'daily':
            runZeeWayDailyCron();
            break;
        case 'weekly':
            runZeeWayWeeklyCron();
            break;
        case 'secrets':
            runSecretRotationCron();
            break;
        default:
            echo "Usage: php cron.php [hourly|daily|weekly|secrets]\n";
            exit(1);
    }
    
    echo "ZeeWay cron job completed successfully\n";
}
