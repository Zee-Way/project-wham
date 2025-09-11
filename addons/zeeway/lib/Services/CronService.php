<?php

namespace ZeeWay\Services;

use ZeeWay\Models\Account;
use ZeeWay\Models\WpConnection;
use ZeeWay\Models\WpMetrics;
use ZeeWay\Models\WpEvents;
use ZeeWay\Models\PriceCache;
use ZeeWay\Models\DiagnoseRun;
use ZeeWay\Models\HealthCheck;
use ZeeWay\Database\DB;
use ZeeWay\Services\MarginGuardrails;
use ZeeWay\Services\WordPressService;
use ZeeWay\Services\BackupService;
use ZeeWay\Services\ClientDiagnosticsService;
use ZeeWay\Services\SecretService;

use Exception;
use DateTime;
use DateInterval;

/**
 * Handles all cron job tasks for the ZeeWay module
 */
class CronService 
{
    /**
     * Log execution of a cron job
     */
    private static function logCronExecution($task, $success, $error = null)
    {
        if ($success) {
            logActivity("ZeeWay: Task $task completed successfully");
        } else {
            logActivity("ZeeWay Error: Task $task failed - $error");
        }
    }

    /**
     * Run price synchronization task
     */
    public static function executePriceSync()
    {
        try {
            $guardrails = new MarginGuardrails();
            
            // Execute price sync steps
            $fetchResults = $guardrails->fetchAndCachePrices();
            $priceChanges = $guardrails->simulatePriceUpdates();
            $applyResults = $guardrails->applyPriceUpdates();
            
            // Track stats
            $stats = [
                'cached' => count($fetchResults),
                'changes' => count($priceChanges),
                'applied' => count($applyResults)
            ];
            
            self::logCronExecution('price_sync', true);
            return ['success' => true] + $stats;
            
        } catch (Exception $e) {
            self::logCronExecution('price_sync', false, $e->getMessage());
            throw $e;
        }
    }

    /**
     * Run WordPress health checks
     */
    public static function probeWordPressConnections()
    {
        try {
            $results = [];
            $connections = DB::all('mod_zw_wp_connections', ['status' => 'connected']);
            
            foreach ($connections as $conn) {
                try {
                    // Services
                    $wp = new WordPressService($conn['id']);
                    $backup = new BackupService($conn['id']);
                    $diag = new ClientDiagnosticsService($conn['id']);
                    
                    // Run checks
                    $metrics = $wp->fetchMetricsFromWordPress();
                    $backupStatus = $backup->probeBackupStatus($conn['id']);
                    $healthStatus = $diag->runDiagnostics($conn['id'], null, 'cron');
                    
                    // Save results
                    DB::transaction(function() use ($conn, $metrics, $backupStatus, $healthStatus) {
                        WpMetrics::create($metrics);
                        
                        if ($backupStatus['changed']) {
                            DB::update('mod_zw_backup_status', 
                                ['connection_id' => $conn['id']], 
                                $backupStatus['data']
                            );
                        }
                        
                        if ($healthStatus) {
                            HealthCheck::create([
                                'connection_id' => $conn['id'],
                                'data' => json_encode($healthStatus)
                            ]);
                        }
                    });
                    
                    $results[] = [
                        'connection_id' => $conn['id'],
                        'status' => 'success'
                    ];
                    
                } catch (Exception $e) {
                    WpEvents::create([
                        'connection_id' => $conn['id'],
                        'type' => 'error',
                        'message' => $e->getMessage()
                    ]);
                    
                    $results[] = [
                        'connection_id' => $conn['id'],
                        'status' => 'error',
                        'error' => $e->getMessage()
                    ];
                }
            }
            
            self::logCronExecution('wp_probe', true);
            return $results;
            
        } catch (Exception $e) {
            self::logCronExecution('wp_probe', false, $e->getMessage());
            throw $e;
        }
    }

    /**
     * Clean up old data based on retention periods
     */
    public static function cleanupOldData()
    {
        try {
            $results = [];
            $now = new DateTime();
            
            // Delete old data using date intervals
            $metrics = $now->modify('-30 days')->format('Y-m-d H:i:s');
            $events = $now->modify('-90 days')->format('Y-m-d H:i:s');
            $prices = $now->modify('-7 days')->format('Y-m-d H:i:s');
            $diagnostics = $now->modify('-14 days')->format('Y-m-d H:i:s');
            
            // Execute cleanups
            $results['metrics'] = DB::delete('mod_zw_wp_metrics', 
                ['created_at' => ['<', $metrics]]
            );
            
            $results['events'] = DB::delete('mod_zw_wp_events',
                ['created_at' => ['<', $events]]
            );
            
            $results['prices'] = DB::delete('mod_zw_price_cache',
                ['created_at' => ['<', $prices]]
            );
            
            $results['diagnostics'] = DB::delete('mod_zw_diagnose_runs',
                ['created_at' => ['<', $diagnostics]]
            );
            
            self::logCronExecution('cleanup', true);
            return ['success' => true] + $results;
            
        } catch (Exception $e) {
            self::logCronExecution('cleanup', false, $e->getMessage());
            throw $e;
        }
    }

    /**
     * Check for secrets that need rotation
     */
    public static function checkSecretRotation()
    {
        try {
            $secretService = new SecretService();
            $results = $secretService->checkSecrets();
            
            foreach ($results as $result) {
                if ($result['needs_rotation']) {
                    logActivity(sprintf(
                        'ZeeWay Secret Rotation Alert: Secret %d is %d days old',
                        $result['secret_id'],
                        $result['age_days']
                    ));
                }
            }
            
            self::logCronExecution('secret_rotation', true);
            return ['success' => true, 'checked' => count($results)];
            
        } catch (Exception $e) {
            self::logCronExecution('secret_rotation', false, $e->getMessage());
            throw $e;
        }
    }
}