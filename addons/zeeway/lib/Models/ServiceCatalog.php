<?php

namespace ZeeWay\Models;

use WHMCS\Database\Capsule;
use DateTime;
use Exception;

/**
 * ServiceCatalog Model - Manages cached LogicBoxes service plans
 */
class ServiceCatalog extends AbstractModel
{
    protected static $table = 'mod_zw_service_catalog';
    
    protected $fillable = [
        'account_id',
        'service_type',
        'plan_id',
        'plan_name',
        'plan_description',
        'plan_attributes',
        'pricing_data',
        'is_enabled',
        'last_synced_at'
    ];

    // Service types
    const SERVICE_TYPE_WP = 'wp';
    const SERVICE_TYPE_DEDICATED = 'dedicated';
    const SERVICE_TYPE_VPS = 'vps';
    const SERVICE_TYPE_DOMAIN = 'domain';

    /**
     * Get all enabled plans for a service type
     */
    public static function getEnabledPlans($serviceType, $accountId = null)
    {
        $query = Capsule::table(static::$table)
            ->where('service_type', $serviceType)
            ->where('is_enabled', 1);
            
        if ($accountId) {
            $query->where('account_id', $accountId);
        }
        
        $records = $query->orderBy('plan_name')->get();
        return array_map(function($record) {
            return new static((array)$record);
        }, (array)$records);
    }

    /**
     * Get plan by service type and plan ID
     */
    public static function findByPlanId($serviceType, $planId, $accountId = null)
    {
        $query = Capsule::table(static::$table)
            ->where('service_type', $serviceType)
            ->where('plan_id', $planId);
            
        if ($accountId) {
            $query->where('account_id', $accountId);
        }
        
        $record = $query->first();
        return $record ? new static((array)$record) : null;
    }

    /**
     * Get all plans for a service type (enabled and disabled)
     */
    public static function getAllPlans($serviceType, $accountId = null)
    {
        $query = Capsule::table(static::$table)
            ->where('service_type', $serviceType);
            
        if ($accountId) {
            $query->where('account_id', $accountId);
        }
        
        $records = $query->orderBy('plan_name')->get();
        return array_map(function($record) {
            return new static((array)$record);
        }, (array)$records);
    }

    /**
     * Clear all cached plans for a service type and account
     */
    public static function clearCache($serviceType, $accountId)
    {
        return Capsule::table(static::$table)
            ->where('service_type', $serviceType)
            ->where('account_id', $accountId)
            ->delete();
    }

    /**
     * Bulk insert/update plans from LogicBoxes API response
     */
    public static function updateFromApiData($serviceType, $accountId, $plansData)
    {
        // Clear existing cache first
        self::clearCache($serviceType, $accountId);
        
        $insertData = [];
        $timestamp = (new DateTime())->format('Y-m-d H:i:s');
        
        foreach ($plansData as $plan) {
            $insertData[] = [
                'account_id' => $accountId,
                'service_type' => $serviceType,
                'plan_id' => $plan['id'] ?? $plan['plan_id'],
                'plan_name' => $plan['name'] ?? $plan['plan_name'],
                'plan_description' => $plan['description'] ?? '',
                'plan_attributes' => json_encode($plan['attributes'] ?? $plan),
                'pricing_data' => json_encode($plan['pricing'] ?? []),
                'is_enabled' => 1, // Default to enabled, admin can disable
                'last_synced_at' => $timestamp,
                'created_at' => $timestamp,
                'updated_at' => $timestamp
            ];
        }
        
        if (!empty($insertData)) {
            Capsule::table(static::$table)->insert($insertData);
        }
        
        return count($insertData);
    }

    /**
     * Get parsed plan attributes as array
     */
    public function getPlanAttributes()
    {
        if (empty($this->attributes['plan_attributes'])) {
            return [];
        }
        
        $decoded = json_decode($this->attributes['plan_attributes'], true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Get parsed pricing data as array
     */
    public function getPricingData()
    {
        if (empty($this->attributes['pricing_data'])) {
            return [];
        }
        
        $decoded = json_decode($this->attributes['pricing_data'], true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Check if plan attributes contain specific key/value
     */
    public function hasAttribute($key, $value = null)
    {
        $attributes = $this->getPlanAttributes();
        
        if (!array_key_exists($key, $attributes)) {
            return false;
        }
        
        if ($value === null) {
            return true; // Just check if key exists
        }
        
        return $attributes[$key] === $value;
    }

    /**
     * Get a specific attribute value
     */
    public function getAttribute($key, $default = null)
    {
        $attributes = $this->getPlanAttributes();
        return $attributes[$key] ?? $default;
    }

    /**
     * Get related LogicBoxes account
     */
    public function getAccount()
    {
        if (!isset($this->attributes['account_id'])) {
            return null;
        }
        
        $record = Capsule::table('mod_zw_lb_accounts')
            ->where('id', $this->attributes['account_id'])
            ->first();
        return $record ? new Account((array)$record) : null;
    }

    /**
     * Enable/disable this plan
     */
    public function setEnabled($enabled = true)
    {
        $this->attributes['is_enabled'] = $enabled ? 1 : 0;
        $this->save();
        return $this;
    }

    /**
     * Get plans that haven't been synced recently
     */
    public static function getStaleCache($serviceType = null, $hoursThreshold = 24)
    {
        $threshold = (new DateTime())->modify('-' . $hoursThreshold . ' hours')->format('Y-m-d H:i:s');
        
        $query = Capsule::table(static::$table)
            ->where(function($query) use ($threshold) {
                $query->whereNull('last_synced_at')
                      ->orWhere('last_synced_at', '<', $threshold);
            });
            
        if ($serviceType) {
            $query->where('service_type', $serviceType);
        }
        
        $records = $query->get();
        return array_map(function($record) {
            return new static((array)$record);
        }, (array)$records);
    }

    /**
     * Get sync statistics for admin dashboard
     */
    public static function getSyncStats()
    {
        $stats = [];
        $serviceTypes = [self::SERVICE_TYPE_WP, self::SERVICE_TYPE_DEDICATED, self::SERVICE_TYPE_VPS, self::SERVICE_TYPE_DOMAIN];
        
        foreach ($serviceTypes as $serviceType) {
            $total = Capsule::table(static::$table)->where('service_type', $serviceType)->count();
            $enabled = Capsule::table(static::$table)->where('service_type', $serviceType)->where('is_enabled', 1)->count();
            $lastSync = Capsule::table(static::$table)
                ->where('service_type', $serviceType)
                ->max('last_synced_at');
                
            $stats[$serviceType] = [
                'total_plans' => $total,
                'enabled_plans' => $enabled,
                'last_sync' => $lastSync
            ];
        }
        
        return $stats;
    }
}
