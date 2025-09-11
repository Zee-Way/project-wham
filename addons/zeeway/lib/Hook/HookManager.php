<?php

namespace ZeeWay\Hook;

use Exception;
use WHMCS\Database\Capsule;
use ZeeWay\Services\CronService;
use ZeeWay\Compat\WhmcsCompat;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

/**
 * Hook Manager Class for ZeeWay Module
 * Handles registration and execution of WHMCS hooks
 */
class HookManager 
{
    /** @var string Hook name for daily cron jobs */
    private const HOOK_DAILY_CRON = 'DailyCronJob';
    
    /** @var string Hook name for regular health checks */
    private const HOOK_REGULAR_CRON = 'AfterCronJob';
    
    /** @var HookManager Singleton instance */
    protected static $instance = null;

class HookManager
{
    protected static $instance = null;

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function initialize()
    {
        try {
            // Initialize WHMCS compatibility layer
            $compat = WhmcsCompat::getInstance();
            $compat->initialize();

            // Register hooks only if system is ready
            if (function_exists('add_hook')) {
                $this->registerCronHooks();
            } else {
                error_log('ZeeWay Error: WHMCS hook system not available');
            }
        } catch (Exception $e) {
            error_log('ZeeWay Error: Failed to initialize hooks: ' . $e->getMessage());
        }
    }

    protected function registerCronHooks()
    {
        global $add_hook;
        if (!function_exists('add_hook') && isset($add_hook)) {
            function add_hook() {
                global $add_hook;
                return call_user_func_array($add_hook, func_get_args());
            }
        }

        // Register hooks
        add_hook(self::HOOK_DAILY_CRON, 1, [$this, 'handleDailyCronJobs']);
        add_hook(self::HOOK_REGULAR_CRON, 1, [$this, 'handleHealthChecks']);
    }

    /**
     * Handle daily cron jobs
     * 
     * @param array $vars WHMCS hook variables
     */
    public function handleDailyCronJobs($vars) 
    {
        try {
            // Initialize services
            $cronService = new CronService();
            
            // Run core maintenance tasks
            $cronService->executePriceSync();
            $cronService->cleanupOldData();
            $cronService->checkSecretRotation();
            
            $this->logCronStatus('daily', true);
            
            // Log successful completion
            if (function_exists('logActivity')) {
                logActivity('ZeeWay Daily Cron: Completed successfully');
            }
            
        } catch (Exception $e) {
            if (function_exists('logActivity')) {
                logActivity('ZeeWay Daily Cron Error: ' . $e->getMessage());
            }
            $this->logCronStatus('daily', false, $e->getMessage());
        }
    }

    /**
     * Log cron job status using WHMCS capsule
     * 
     * @param string $task Task identifier
     * @param bool $success Whether task completed successfully
     * @param string|null $error Error message if task failed
     */
    protected function logCronStatus($task, $success, $error = null)
    {
        try {
            $data = [
                'task' => $task,
                'success' => $success ? 1 : 0,
                'error' => $error,
                'created_at' => date('Y-m-d H:i:s')
            ];

            if (class_exists('WHMCS\Database\Capsule')) {
                Capsule::table('mod_zw_cron_log')->insert($data);
            } else {
                error_log('ZeeWay Error: WHMCS Capsule not available');
            }
        } catch (Exception $e) {
            error_log('Failed to log cron status: ' . $e->getMessage());
        }
    }

    /**
     * Handle health check cron jobs
     * 
     * @param array $vars WHMCS hook variables
     */
    public function handleHealthChecks($vars)
    {
        if (!class_exists('WHMCS\Database\Capsule')) {
            error_log('ZeeWay Error: WHMCS Capsule not available for health checks');
            return;
        }

        try {
            // Only run if last check was more than 15 minutes ago
            $lastCheck = Capsule::table('mod_zw_cron_status')
                ->where('task', 'health_check')
                ->value('last_run');
                
            if (!$lastCheck || strtotime($lastCheck) < strtotime('-15 minutes')) {
                // Run WordPress connection probes
                $cronService = new CronService();
                $cronService->probeWordPressConnections();
                
                // Update status
                Capsule::table('mod_zw_cron_status')
                    ->updateOrInsert(
                        ['task' => 'health_check'],
                        [
                            'last_run' => date('Y-m-d H:i:s'),
                            'status' => 'success'
                        ]
                    );
                
                // Log successful completion
                if (function_exists('logActivity')) {
                    logActivity('ZeeWay Health Check: Completed successfully');
                }
            }
        } catch (Exception $e) {
            if (function_exists('logActivity')) {
                logActivity('ZeeWay Health Check Error: ' . $e->getMessage());
            }
            
            try {
                Capsule::table('mod_zw_cron_status')
                    ->updateOrInsert(
                        ['task' => 'health_check'],
                        [
                            'last_run' => date('Y-m-d H:i:s'),
                            'status' => 'error',
                            'error' => $e->getMessage()
                        ]
                    );
            } catch (Exception $dbError) {
                error_log('Failed to update health check status: ' . $dbError->getMessage());
            }
        }
    }
}
