<?php

namespace ZeeWay\Models;

use ZeeWay\Models\AbstractModel;

class SlaMetric extends AbstractModel
{
    protected static $table = 'mod_zw_sla_metrics';
    
    protected $fillable = [
        'account_id',
        'check_type',
        'metric_name',
        'metric_value',
        'period_start',
        'period_end',
        'period_type',
        'sample_count',
        'metadata'
    ];
    
    protected $casts = [
        'metric_value' => 'float',
        'sample_count' => 'integer',
        'metadata' => 'array'
    ];
    
    protected $dates = [
        'period_start',
        'period_end'
    ];
    
    // Period types
    const PERIOD_HOURLY = 'hourly';
    const PERIOD_DAILY = 'daily';
    const PERIOD_WEEKLY = 'weekly';
    const PERIOD_MONTHLY = 'monthly';
    
    // Metric types
    const METRIC_UPTIME = 'uptime';
    const METRIC_LATENCY_AVG = 'latency_avg';
    const METRIC_LATENCY_P95 = 'latency_p95';
    const METRIC_LATENCY_P99 = 'latency_p99';
    const METRIC_ERROR_RATE = 'error_rate';
    const METRIC_AVAILABILITY = 'availability';
    const METRIC_SUCCESS_RATE = 'success_rate';
    
    public function account()
    {
        return $this->belongsTo('ZeeWay\Models\Account', 'account_id');
    }
    
    /**
     * Calculate uptime percentage for period
     */
    public static function calculateUptime($checkType, $accountId, $periodStart, $periodEnd)
    {
        $totalChecks = HealthCheck::where('check_type', $checkType)
                                  ->where('account_id', $accountId)
                                  ->where('checked_at', '>=', $periodStart)
                                  ->where('checked_at', '<=', $periodEnd)
                                  ->count();
        
        if ($totalChecks === 0) {
            return 0;
        }
        
        $successfulChecks = HealthCheck::where('check_type', $checkType)
                                       ->where('account_id', $accountId)
                                       ->where('checked_at', '>=', $periodStart)
                                       ->where('checked_at', '<=', $periodEnd)
                                       ->whereIn('status', ['ok', 'warn'])
                                       ->count();
        
        return round(($successfulChecks / $totalChecks) * 100, 3);
    }
    
    /**
     * Calculate average latency for period
     */
    public static function calculateAverageLatency($checkType, $accountId, $periodStart, $periodEnd)
    {
        return HealthCheck::where('check_type', $checkType)
                          ->where('account_id', $accountId)
                          ->where('checked_at', '>=', $periodStart)
                          ->where('checked_at', '<=', $periodEnd)
                          ->avg('latency_ms') ?: 0;
    }
    
    /**
     * Calculate percentile latency for period
     */
    public static function calculatePercentileLatency($checkType, $accountId, $periodStart, $periodEnd, $percentile = 95)
    {
        $latencies = HealthCheck::where('check_type', $checkType)
                                ->where('account_id', $accountId)
                                ->where('checked_at', '>=', $periodStart)
                                ->where('checked_at', '<=', $periodEnd)
                                ->whereNotNull('latency_ms')
                                ->pluck('latency_ms')
                                ->sort()
                                ->values();
        
        if ($latencies->isEmpty()) {
            return 0;
        }
        
        $index = ceil(($percentile / 100) * $latencies->count()) - 1;
        return $latencies->get($index, 0);
    }
    
    /**
     * Calculate error rate for period
     */
    public static function calculateErrorRate($checkType, $accountId, $periodStart, $periodEnd)
    {
        $totalChecks = HealthCheck::where('check_type', $checkType)
                                  ->where('account_id', $accountId)
                                  ->where('checked_at', '>=', $periodStart)
                                  ->where('checked_at', '<=', $periodEnd)
                                  ->count();
        
        if ($totalChecks === 0) {
            return 0;
        }
        
        $failedChecks = HealthCheck::where('check_type', $checkType)
                                   ->where('account_id', $accountId)
                                   ->where('checked_at', '>=', $periodStart)
                                   ->where('checked_at', '<=', $periodEnd)
                                   ->where('status', 'fail')
                                   ->count();
        
        return round(($failedChecks / $totalChecks) * 100, 3);
    }
    
    /**
     * Generate metrics for specific period
     */
    public static function generateMetricsForPeriod($checkType, $accountId, $periodStart, $periodEnd, $periodType)
    {
        $metrics = [];
        
        // Calculate uptime
        $uptime = self::calculateUptime($checkType, $accountId, $periodStart, $periodEnd);
        $metrics[] = [
            'account_id' => $accountId,
            'check_type' => $checkType,
            'metric_name' => self::METRIC_UPTIME,
            'metric_value' => $uptime,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'period_type' => $periodType,
            'sample_count' => HealthCheck::where('check_type', $checkType)
                                         ->where('account_id', $accountId)
                                         ->where('checked_at', '>=', $periodStart)
                                         ->where('checked_at', '<=', $periodEnd)
                                         ->count()
        ];
        
        // Calculate average latency
        $avgLatency = self::calculateAverageLatency($checkType, $accountId, $periodStart, $periodEnd);
        $metrics[] = [
            'account_id' => $accountId,
            'check_type' => $checkType,
            'metric_name' => self::METRIC_LATENCY_AVG,
            'metric_value' => round($avgLatency, 2),
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'period_type' => $periodType,
            'sample_count' => HealthCheck::where('check_type', $checkType)
                                         ->where('account_id', $accountId)
                                         ->where('checked_at', '>=', $periodStart)
                                         ->where('checked_at', '<=', $periodEnd)
                                         ->whereNotNull('latency_ms')
                                         ->count()
        ];
        
        // Calculate P95 latency
        $p95Latency = self::calculatePercentileLatency($checkType, $accountId, $periodStart, $periodEnd, 95);
        $metrics[] = [
            'account_id' => $accountId,
            'check_type' => $checkType,
            'metric_name' => self::METRIC_LATENCY_P95,
            'metric_value' => $p95Latency,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'period_type' => $periodType,
            'sample_count' => HealthCheck::where('check_type', $checkType)
                                         ->where('account_id', $accountId)
                                         ->where('checked_at', '>=', $periodStart)
                                         ->where('checked_at', '<=', $periodEnd)
                                         ->whereNotNull('latency_ms')
                                         ->count()
        ];
        
        // Calculate error rate
        $errorRate = self::calculateErrorRate($checkType, $accountId, $periodStart, $periodEnd);
        $metrics[] = [
            'account_id' => $accountId,
            'check_type' => $checkType,
            'metric_name' => self::METRIC_ERROR_RATE,
            'metric_value' => $errorRate,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'period_type' => $periodType,
            'sample_count' => HealthCheck::where('check_type', $checkType)
                                         ->where('account_id', $accountId)
                                         ->where('checked_at', '>=', $periodStart)
                                         ->where('checked_at', '<=', $periodEnd)
                                         ->count()
        ];
        
        return $metrics;
    }
    
    /**
     * Store metrics in database
     */
    public static function storeMetrics($metrics)
    {
        foreach ($metrics as $metric) {
            // Check if metric already exists for this period
            $existing = self::where('account_id', $metric['account_id'])
                           ->where('check_type', $metric['check_type'])
                           ->where('metric_name', $metric['metric_name'])
                           ->where('period_start', $metric['period_start'])
                           ->where('period_end', $metric['period_end'])
                           ->first();
            
            if ($existing) {
                $existing->update($metric);
            } else {
                self::create($metric);
            }
        }
    }
}
