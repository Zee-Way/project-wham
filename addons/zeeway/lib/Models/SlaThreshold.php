<?php

namespace ZeeWay\Models;

use ZeeWay\Models\AbstractModel;

class SlaThreshold extends AbstractModel
{
    protected static $table = 'mod_zw_sla_thresholds';
    
    protected $fillable = [
        'check_type',
        'metric_name',
        'target_value',
        'warning_threshold',
        'critical_threshold',
        'threshold_unit',
        'enabled',
        'description'
    ];
    
    protected $casts = [
        'target_value' => 'float',
        'warning_threshold' => 'float',
        'critical_threshold' => 'float',
        'enabled' => 'boolean'
    ];
    
    // Common threshold types
    const TYPE_UPTIME = 'uptime';
    const TYPE_LATENCY = 'latency';
    const TYPE_ERROR_RATE = 'error_rate';
    const TYPE_AVAILABILITY = 'availability';
    
    // Threshold units
    const UNIT_PERCENTAGE = 'percentage';
    const UNIT_MILLISECONDS = 'milliseconds';
    const UNIT_SECONDS = 'seconds';
    const UNIT_COUNT = 'count';
    
    public function healthChecks()
    {
        return $this->hasMany('ZeeWay\Models\HealthCheck', 'check_type', 'check_type');
    }
    
    public function violations()
    {
        return $this->hasMany('ZeeWay\Models\SlaViolation', 'threshold_id');
    }
    
    /**
     * Check if a value violates the threshold
     */
    public function isViolated($value)
    {
        if (!$this->enabled) {
            return false;
        }
        
        switch ($this->metric_name) {
            case self::TYPE_UPTIME:
            case self::TYPE_AVAILABILITY:
                return $value < $this->critical_threshold;
                
            case self::TYPE_LATENCY:
            case self::TYPE_ERROR_RATE:
                return $value > $this->critical_threshold;
                
            default:
                return false;
        }
    }
    
    /**
     * Check if a value is in warning range
     */
    public function isWarning($value)
    {
        if (!$this->enabled) {
            return false;
        }
        
        switch ($this->metric_name) {
            case self::TYPE_UPTIME:
            case self::TYPE_AVAILABILITY:
                return $value < $this->warning_threshold && $value >= $this->critical_threshold;
                
            case self::TYPE_LATENCY:
            case self::TYPE_ERROR_RATE:
                return $value > $this->warning_threshold && $value <= $this->critical_threshold;
                
            default:
                return false;
        }
    }
    
    /**
     * Get default SLA thresholds
     */
    public static function getDefaults()
    {
        return [
            [
                'check_type' => 'lb_api',
                'metric_name' => self::TYPE_UPTIME,
                'target_value' => 99.9,
                'warning_threshold' => 99.5,
                'critical_threshold' => 99.0,
                'threshold_unit' => self::UNIT_PERCENTAGE,
                'enabled' => true,
                'description' => 'LogicBoxes API uptime percentage'
            ],
            [
                'check_type' => 'lb_api',
                'metric_name' => self::TYPE_LATENCY,
                'target_value' => 500,
                'warning_threshold' => 800,
                'critical_threshold' => 2000,
                'threshold_unit' => self::UNIT_MILLISECONDS,
                'enabled' => true,
                'description' => 'LogicBoxes API response time'
            ],
            [
                'check_type' => 'panel_sso',
                'metric_name' => self::TYPE_UPTIME,
                'target_value' => 99.5,
                'warning_threshold' => 99.0,
                'critical_threshold' => 98.0,
                'threshold_unit' => self::UNIT_PERCENTAGE,
                'enabled' => true,
                'description' => 'Panel SSO availability'
            ],
            [
                'check_type' => 'panel_sso',
                'metric_name' => self::TYPE_LATENCY,
                'target_value' => 1000,
                'warning_threshold' => 1500,
                'critical_threshold' => 3000,
                'threshold_unit' => self::UNIT_MILLISECONDS,
                'enabled' => true,
                'description' => 'Panel SSO response time'
            ],
            [
                'check_type' => 'wordpress',
                'metric_name' => self::TYPE_UPTIME,
                'target_value' => 99.8,
                'warning_threshold' => 99.5,
                'critical_threshold' => 99.0,
                'threshold_unit' => self::UNIT_PERCENTAGE,
                'enabled' => true,
                'description' => 'WordPress site availability'
            ]
        ];
    }
    
    /**
     * Initialize default thresholds
     */
    public static function initializeDefaults()
    {
        $defaults = self::getDefaults();
        
        foreach ($defaults as $threshold) {
            $existing = self::where('check_type', $threshold['check_type'])
                          ->where('metric_name', $threshold['metric_name'])
                          ->first();
            
            if (!$existing) {
                self::create($threshold);
            }
        }
    }

    /**
     * Get active threshold for check type and account
     */
    public static function getActiveThreshold($checkType, $accountId = null)
    {
        $query = self::where('check_type', $checkType)
                    ->where('enabled', true);
        
        if ($accountId) {
            $query->where('account_id', $accountId);
        } else {
            $query->whereNull('account_id'); // Global thresholds
        }
        
        return $query->first();
    }
    
    /**
     * Check if metric value violates this threshold
     */
    public function checkThreshold($value)
    {
        if ($value <= $this->ok_threshold) {
            return 'ok';
        } elseif ($value <= $this->warning_threshold) {
            return 'warn';
        } else {
            return 'fail';
        }
    }
}
