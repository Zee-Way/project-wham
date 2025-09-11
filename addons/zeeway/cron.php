    <?php declare(strict_types=1);
/**
 * ZeeWay Module Cron Jobs
 *
 * @package    WHMCS
 * @author     ZeeWay Development Team
 * @copyright  Copyright (c) ZeeWay 2025
 */

namespace ZeeWay;

use Exception;
use WHMCS\Database\Capsule;
use ZeeWay\Services\{
    MarginGuardrails,
    HealthMonitor,
    BackupService,
    SecretService,
    CronService
};
use ZeeWay\Models\{
    PriceCache,
    HealthCheck,
    DiagnoseRun
};

// WHMCS initialization
if (!defined('WHMCS')) {
    define('WHMCS', true);
}
if (!defined('ROOTDIR')) {
    define('ROOTDIR', dirname(dirname(dirname(__DIR__))));
}

// Required WHMCS files
require_once ROOTDIR . '/init.php';
require_once ROOTDIR . '/includes/functions.php';
require_once ROOTDIR . '/includes/clientfunctions.php';

/**
 * Ensure WHMCS functions are available
 */
if (!function_exists('logActivity')) {
    function logActivity($description, $userid = null, $adminid = null) {
        try {
            if (class_exists('WHMCS\Database\Capsule')) {
                Capsule::table('tblactivitylog')->insert([
                    'date' => date('Y-m-d H:i:s'),
                    'description' => $description,
                    'user' => $userid,
                    'admin' => $adminid
                ]);
            }
        } catch (Exception $e) {
            error_log("ZeeWay logActivity error: " . $e->getMessage());
            error_log("ZeeWay Activity: $description");
        }
        return true;
    }
}

/**
 * Check if a ZeeWay configuration setting is enabled
 */
function isZeeWayConfigEnabled($configKey) {
    try {
        return Capsule::table('tbladdonmodules')
            ->where('module', 'zeeway')
            ->where('setting', $configKey)
            ->where('value', '1')
            ->exists();
    } catch (Exception $e) {
        error_log("ZeeWay config check error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get the last run time of a cron job
 */
function getCronLastRun($jobType) {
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
 * Execute ZeeWay cron tasks
 *
 * @param string|null $task Task to execute (hourly|daily|weekly|secrets)
 * @return bool Success status
 */
function executeZeeWayCron($task = null) {
    try {
        if (!$task) {
            echo "Usage: php cron.php [hourly|daily|weekly|secrets]\n";
            return false;
        }

        logActivity("ZeeWay Cron: Starting $task tasks");

        switch ($task) {
            case 'hourly':
                // Run hourly tasks
                if (isZeeWayConfigEnabled('enable_health_monitoring')) {
                    CronService::probeWordPressConnections();
                    CronService::checkHealthMetrics();
                }
                break;
                
            case 'daily':
                // Run daily maintenance
                if (isZeeWayConfigEnabled('enable_margin_guardrails')) {
                    CronService::executePriceSync();
                }
                CronService::cleanupOldData();
                CronService::checkSecretRotation();
                break;
                
            case 'weekly':
                // Run weekly maintenance
                CronService::auditPricingRules();
                CronService::cleanupOldLogs();
                if (isZeeWayConfigEnabled('enable_backup_awareness')) {
                    $backupService = new BackupService();
                    $backupService->probeBackupStatus();
                }
                break;
                
            case 'secrets':
                // Rotate secrets
                SecretService::rotateExpiredSecrets();
                break;
                
            default:
                echo "Invalid task: $task\n";
                echo "Usage: php cron.php [hourly|daily|weekly|secrets]\n";
                return false;
        }
        
        logActivity("ZeeWay Cron: $task tasks completed successfully");
        echo "ZeeWay cron job completed successfully\n";
        return true;
        
    } catch (Exception $e) {
        $error = "ZeeWay Cron Error: " . $e->getMessage();
        error_log($error);
        logActivity($error);
        echo "Error: " . $e->getMessage() . "\n";
        return false;
    }
}

// Execute if running as script
if (php_sapi_name() === 'cli') {
    global $argv;
    exit(executeZeeWayCron($argv[1] ?? null) ? 0 : 1);
}