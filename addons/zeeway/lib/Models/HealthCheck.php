<?php

namespace ZeeWay\Models;

use WHMCS\Database\Capsule;
use ZeeWay\Models\AbstractModel;

class HealthCheck extends AbstractModel
{
    protected static $table = 'mod_zw_health_checks';
    
    protected $fillable = [
        'check_type',
        'account_id',
        'status',
        'latency_ms',
        'message',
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
}
