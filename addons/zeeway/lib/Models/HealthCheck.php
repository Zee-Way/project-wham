<?php

namespace ZeeWay\Models;

use WHMCS\Database\Capsule;
use ZeeWay\Models\AbstractModel;

class HealthCheck extends AbstractModel
{
    protected static $table = 'mod_zw_health_checks';
    
    // Health check statuses
    const STATUS_OK = 'ok';
    const STATUS_WARN = 'warn';
    const STATUS_FAIL = 'fail';
    
    // Health check types
    const TYPE_LB_API = 'lb_api';
    const TYPE_PANEL_SSO = 'panel_sso';
    const TYPE_WORDPRESS = 'wordpress';
    
    protected $fillable = [
        'check_type',
        'account_id',
        'status',
        'latency_ms',
        'message',
        'details',
        'error_message',
        'checked_at'
    ];
    
    protected $dates = [
        'checked_at'
    ];
    
    public function account()
    {
        return $this->belongsTo('ZeeWay\Models\Account', 'account_id');
    }
    
    public static function recordCheck($checkType, $accountId, $status, $latencyMs = null, $message = null)
    {
        return static::create([
            'check_type' => $checkType,
            'account_id' => $accountId,
            'status' => $status,
            'latency_ms' => $latencyMs,
            'message' => $message,
            'checked_at' => now()
        ]);
    }
    
    public static function getLatestStatus($checkType, $accountId)
    {
        return static::where('check_type', $checkType)
                    ->where('account_id', $accountId)
                    ->orderBy('checked_at', 'desc')
                    ->first();
    }
    
    public static function getHealthSummary($accountId, $days = 14)
    {
        return static::where('account_id', $accountId)
                    ->where('checked_at', '>', date('Y-m-d H:i:s', strtotime("-{$days} days")))
                    ->selectRaw('check_type, status, COUNT(*) as count, AVG(latency_ms) as avg_latency')
                    ->groupBy('check_type', 'status')
                    ->get();
    }
    
    public function isHealthy()
    {
        return $this->status === 'ok';
    }
    
    public function isWarning()
    {
        return $this->status === 'warn';
    }
    
    public function isFailed()
    {
        return $this->status === 'fail';
    }
    
    public static function getFailureStreaks($accountId, $checkType)
    {
        $recentChecks = static::where('account_id', $accountId)
                             ->where('check_type', $checkType)
                             ->orderBy('checked_at', 'desc')
                             ->limit(10)
                             ->get();
        
        $consecutiveFailures = 0;
        foreach ($recentChecks as $check) {
            if ($check->status === 'fail') {
                $consecutiveFailures++;
            } else {
                break;
            }
        }
        
        return $consecutiveFailures;
    }
    
    public static function shouldAlert($accountId, $checkType, $threshold = 3)
    {
        return static::getFailureStreaks($accountId, $checkType) >= $threshold;
    }
    
    public static function cleanup($days = 30)
    {
        return static::where('checked_at', '<', date('Y-m-d H:i:s', strtotime("-{$days} days")))->delete();
    }
    
    /**
     * Get sparkline data for health visualization
     */
    public static function getSparklineData($checkType, $accountId = null, $days = 14)
    {
        $query = static::selectRaw('
            DATE(checked_at) as check_date,
            AVG(latency_ms) as avg_latency,
            COUNT(*) as total_checks,
            SUM(CASE WHEN status = "ok" THEN 1 ELSE 0 END) as ok_count,
            SUM(CASE WHEN status = "warn" THEN 1 ELSE 0 END) as warn_count,
            SUM(CASE WHEN status = "fail" THEN 1 ELSE 0 END) as fail_count
        ')
        ->where('check_type', $checkType)
        ->where('checked_at', '>=', date('Y-m-d', strtotime("-{$days} days")))
        ->groupBy('check_date')
        ->orderBy('check_date');
        
        if ($accountId) {
            $query->where('account_id', $accountId);
        }
        
        return $query->get();
    }
    
    /**
     * Get health summary across all check types
     */
    public static function getComprehensiveHealthSummary($accountId = null)
    {
        $checkTypes = [self::TYPE_LB_API, self::TYPE_PANEL_SSO, self::TYPE_WORDPRESS];
        $summary = [];
        
        foreach ($checkTypes as $type) {
            $query = static::where('check_type', $type);
            
            if ($accountId) {
                $query->where('account_id', $accountId);
            }
            
            // Get latest check
            $latest = clone $query;
            $latest = $latest->orderBy('checked_at', 'desc')->first();
            
            // Get 24h statistics
            $stats = clone $query;
            $stats = $stats->where('checked_at', '>=', date('Y-m-d H:i:s', strtotime('-24 hours')))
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
            
            $summary[$type] = [
                'latest' => $latest,
                'stats_24h' => $stats,
                'uptime_24h' => $uptime
            ];
        }
        
        return $summary;
    }
    
    /**
     * Check for consecutive failures within time window
     */
    public static function getConsecutiveFailures($checkType, $accountId = null, $minutes = 60)
    {
        $query = static::where('check_type', $checkType)
                      ->where('status', 'fail')
                      ->where('checked_at', '>=', date('Y-m-d H:i:s', strtotime("-{$minutes} minutes")))
                      ->orderBy('checked_at', 'desc');
        
        if ($accountId) {
            $query->where('account_id', $accountId);
        }
        
        $failures = $query->get();
        
        if ($failures->isEmpty()) {
            return 0;
        }
        
        // Count consecutive failures from most recent
        $consecutiveCount = 0;
        $lastSuccessTime = static::where('check_type', $checkType)
                                ->whereIn('status', ['ok', 'warn'])
                                ->where('checked_at', '>=', date('Y-m-d H:i:s', strtotime("-{$minutes} minutes")))
                                ->when($accountId, function($q) use ($accountId) {
                                    return $q->where('account_id', $accountId);
                                })
                                ->orderBy('checked_at', 'desc')
                                ->value('checked_at');
        
        foreach ($failures as $failure) {
            if (!$lastSuccessTime || $failure->checked_at > $lastSuccessTime) {
                $consecutiveCount++;
            }
        }
        
        return $consecutiveCount;
    }
    
    /**
     * Get health trends by hour
     */
    public static function getHealthTrends($checkType, $accountId = null, $hours = 24)
    {
        $query = static::selectRaw('
            HOUR(checked_at) as check_hour,
            AVG(latency_ms) as avg_latency,
            COUNT(*) as total_checks,
            SUM(CASE WHEN status = "fail" THEN 1 ELSE 0 END) as failures
        ')
        ->where('check_type', $checkType)
        ->where('checked_at', '>=', date('Y-m-d H:i:s', strtotime("-{$hours} hours")))
        ->groupBy('check_hour')
        ->orderBy('check_hour');
        
        if ($accountId) {
            $query->where('account_id', $accountId);
        }
        
        return $query->get();
    }
    
    /**
     * Enhanced alert checking with configurable thresholds
     */
    public static function shouldTriggerAlert($checkType, $accountId = null, $failureThreshold = 3, $timeWindowMinutes = 60)
    {
        $consecutiveFailures = static::getConsecutiveFailures($checkType, $accountId, $timeWindowMinutes);
        return $consecutiveFailures >= $failureThreshold;
    }
}
