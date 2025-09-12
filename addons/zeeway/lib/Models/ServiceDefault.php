<?php

namespace ZeeWay\Models;

use WHMCS\Database\Capsule;
use Exception;

/**
 * ServiceDefault Model - Manages default LogicBoxes account per service type
 */
class ServiceDefault extends AbstractModel
{
    protected static $table = 'mod_zw_service_defaults';
    
    protected $fillable = [
        'service_type',
        'account_id',
        'is_active'
    ];

    // Service types
    const SERVICE_TYPE_WP = 'wp';
    const SERVICE_TYPE_DEDICATED = 'dedicated';
    const SERVICE_TYPE_VPS = 'vps';
    const SERVICE_TYPE_DOMAIN = 'domain';

    /**
     * Get default account for a service type
     */
    public static function getDefaultAccount($serviceType)
    {
        $record = Capsule::table(static::$table)
            ->where('service_type', $serviceType)
            ->where('is_active', 1)
            ->first();
            
        if (!$record) {
            return null;
        }
        
        // Get the associated account
        $accountRecord = Capsule::table('mod_zw_lb_accounts')
            ->where('id', $record->account_id)
            ->first();
            
        return $accountRecord ? new Account((array)$accountRecord) : null;
    }

    /**
     * Set default account for a service type
     */
    public static function setDefaultAccount($serviceType, $accountId)
    {
        // Validate account exists and supports this service type
        $account = Account::find($accountId);
        if (!$account) {
            throw new Exception("Account with ID {$accountId} not found");
        }
        
        // Check if account supports this service type
        if (!$account->supportsServiceType($serviceType)) {
            throw new Exception("Account does not support service type: {$serviceType}");
        }
        
        // Use transaction to ensure consistency
        return Capsule::connection()->transaction(function() use ($serviceType, $accountId) {
            // Deactivate existing default
            Capsule::table(static::$table)
                ->where('service_type', $serviceType)
                ->update(['is_active' => 0]);
            
            // Check if mapping already exists
            $existing = Capsule::table(static::$table)
                ->where('service_type', $serviceType)
                ->where('account_id', $accountId)
                ->first();
                
            if ($existing) {
                // Reactivate existing mapping
                Capsule::table(static::$table)
                    ->where('id', $existing->id)
                    ->update(['is_active' => 1]);
                return new static((array)$existing);
            } else {
                // Create new mapping
                $data = [
                    'service_type' => $serviceType,
                    'account_id' => $accountId,
                    'is_active' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ];
                
                $id = Capsule::table(static::$table)->insertGetId($data);
                $data['id'] = $id;
                return new static($data);
            }
        });
    }

    /**
     * Get all service defaults with their accounts
     */
    public static function getAllWithAccounts()
    {
        $records = Capsule::table(static::$table . ' as sd')
            ->join('mod_zw_lb_accounts as acc', 'sd.account_id', '=', 'acc.id')
            ->select([
                'sd.*',
                'acc.label as account_label',
                'acc.reseller_id',
                'acc.status as account_status'
            ])
            ->where('sd.is_active', 1)
            ->get();
            
        return array_map(function($record) {
            return (object)(array)$record;
        }, (array)$records);
    }

    /**
     * Get service types that don't have default accounts
     */
    public static function getMissingDefaults()
    {
        $allServiceTypes = [
            self::SERVICE_TYPE_WP,
            self::SERVICE_TYPE_DEDICATED,
            self::SERVICE_TYPE_VPS,
            self::SERVICE_TYPE_DOMAIN
        ];
        
        $configuredTypes = Capsule::table(static::$table)
            ->where('is_active', 1)
            ->pluck('service_type')
            ->toArray();
            
        return array_diff($allServiceTypes, $configuredTypes);
    }

    /**
     * Remove default for a service type
     */
    public static function removeDefault($serviceType)
    {
        return Capsule::table(static::$table)
            ->where('service_type', $serviceType)
            ->update(['is_active' => 0]);
    }

    /**
     * Get the LogicBoxes account for this default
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
     * Check if service type is valid
     */
    public static function isValidServiceType($serviceType)
    {
        $validTypes = [
            self::SERVICE_TYPE_WP,
            self::SERVICE_TYPE_DEDICATED,
            self::SERVICE_TYPE_VPS,
            self::SERVICE_TYPE_DOMAIN
        ];
        
        return in_array($serviceType, $validTypes);
    }

    /**
     * Get service type display names
     */
    public static function getServiceTypeLabels()
    {
        return [
            self::SERVICE_TYPE_WP => 'WordPress Hosting',
            self::SERVICE_TYPE_DEDICATED => 'Dedicated Servers',
            self::SERVICE_TYPE_VPS => 'Cloud VPS',
            self::SERVICE_TYPE_DOMAIN => 'Domain Registration'
        ];
    }

    /**
     * Get label for a service type
     */
    public static function getServiceTypeLabel($serviceType)
    {
        $labels = self::getServiceTypeLabels();
        return $labels[$serviceType] ?? ucfirst($serviceType);
    }

    /**
     * Validate that all service types have accounts that support them
     */
    public static function validateConfiguration()
    {
        $issues = [];
        $defaults = self::getAllWithAccounts();
        
        foreach ($defaults as $default) {
            $account = Account::find($default->account_id);
            if (!$account) {
                $issues[] = "Service {$default->service_type}: Account #{$default->account_id} not found";
                continue;
            }
            
            if (!$account->supportsServiceType($default->service_type)) {
                $issues[] = "Service {$default->service_type}: Account '{$account->label}' does not support this service type";
            }
        }
        
        $missing = self::getMissingDefaults();
        foreach ($missing as $serviceType) {
            $issues[] = "Service {$serviceType}: No default account configured";
        }
        
        return $issues;
    }
}
