<?php

namespace ZeeWay\Models;

use WHMCS\Database\Capsule;
use ZeeWay\Models\Secret;
use ZeeWay\Models\PriceRule;
use ZeeWay\Models\HealthCheck;
use ZeeWay\Compat\WhmcsCompat;
use DateTime;
use Exception;

class Account extends AbstractModel
{
    protected static $table = 'mod_zw_lb_accounts';
    
    protected $fillable = [
        'label',
        'reseller_id',
        'api_key_secret_id',
        'is_default',
        'status',
        'egress_ip',
        'service_types'
    ];
    
    public static function findOrFail($id)
    {
        $model = static::find($id);
        if (!$model) {
            throw new Exception('Account not found');
        }
        return $model;
    }
    
    /**
     * Save changes to database
     */
    public function save()
    {
        // Only use fillable attributes for insert/update
        $data = [];
        foreach ($this->fillable as $field) {
            if (isset($this->attributes[$field])) {
                $data[$field] = $this->attributes[$field];
            }
        }
        $table = static::$table;
        if (isset($this->attributes['id'])) {
            $data['updated_at'] = (new DateTime())->format('Y-m-d H:i:s');
            return Capsule::table($table)
                ->where('id', $this->attributes['id'])
                ->update($data);
        } else {
            if (!isset($this->attributes['created_at'])) {
                $data['created_at'] = (new DateTime())->format('Y-m-d H:i:s');
            } else {
                $data['created_at'] = $this->attributes['created_at'];
            }
            $data['updated_at'] = (new DateTime())->format('Y-m-d H:i:s');
            return Capsule::table($table)->insert($data);
        }
    }
    
    /**
     * Get all active accounts
     */
    public static function fetchAll()
    {
        try {
            // Try direct Capsule query first
            $db = \WHMCS\Database\Capsule::connection();
            $records = $db->table('mod_zw_lb_accounts')
                ->where('status', '!=', 'deleted')
                ->get();
            
            error_log('ZeeWay Account Debug: Direct query found ' . count($records) . ' records');
            
            // Convert stdClass objects to arrays and map column names for template compatibility
            return array_map(function($record) {
                $account = (array)$record;
                
                // Map database column names to template expected names
                $account['name'] = $account['label']; // template expects 'name'
                $account['is_test_mode'] = false; // default value, could be determined by reseller_id or other logic
                
                error_log('ZeeWay Account Debug: Processing account - ID: ' . $account['id'] . ', Label: ' . $account['label']);
                
                return $account;
            }, (array)$records);
            
        } catch (Exception $e) {
            error_log('ZeeWay Account Debug: Direct query failed, trying AbstractModel query: ' . $e->getMessage());
            
            // Fallback to parent class query method
            try {
                $records = static::query()
                    ->where('status', '!=', 'deleted')
                    ->get();
                
                error_log('ZeeWay Account Debug: AbstractModel query found ' . count($records) . ' records');
                
                // Convert stdClass objects to arrays and map column names for template compatibility
                return array_map(function($record) {
                    $account = (array)$record;
                    
                    // Map database column names to template expected names
                    $account['name'] = $account['label']; // template expects 'name'
                    $account['is_test_mode'] = false; // default value, could be determined by reseller_id or other logic
                    
                    return $account;
                }, (array)$records);
                
            } catch (Exception $e2) {
                error_log('ZeeWay Account Debug: Both query methods failed: ' . $e2->getMessage());
                return [];
            }
        }
    }
    
    /**
     * Get account status
     */
    public function getStatusAttribute()
    {
        if (!isset($this->data['api_key_secret_id'])) {
            return 'unconfigured';
        }
        if (isset($this->data['last_ip_check_at'])) {
            $lastCheck = DateTime::createFromFormat('Y-m-d H:i:s', $this->data['last_ip_check_at']);
            $dayOld = (new DateTime())->modify('-1 day');
            if ($lastCheck < $dayOld) {
                return 'stale';
            }
        }
        return 'active';
    }
    
    /**
     * Get the default account
     */
    public static function getDefault()
    {
        $record = Capsule::table(static::$table)
            ->where('is_default', 1)
            ->first();
        return $record ? new static((array)$record) : null;
    }
    
    /**
     * Set this account as the default
     */
    public function setAsDefault()
    {
        Capsule::connection()->transaction(function() {
            // Remove default from all others
            Capsule::table(static::$table)
                ->where('is_default', 1)
                ->update(['is_default' => 0]);
            // Set this as default
            $this->attributes['is_default'] = 1;
            $this->save();
        });
        return $this;
    }
    
    /**
     * Get related secret record
     */
    public function getSecret()
    {
        if (!isset($this->attributes['api_key_secret_id'])) {
            return null;
        }
        $record = Capsule::table('mod_zw_secrets')
            ->where('id', $this->attributes['api_key_secret_id'])
            ->first();
        return $record ? new Secret((array)$record) : null;
    }
    
    /**
     * Get related price rules
     */
    public function getPriceRules()
    {
        if (!isset($this->attributes['id'])) {
            return [];
        }
        $records = Capsule::table('mod_zw_lb_price_rules')
            ->where('account_id', $this->attributes['id'])
            ->get();
        return array_map(function($record) {
            return new PriceRule((array)$record);
        }, (array)$records);
    }
    
    /**
     * Get related health checks
     */
    public function getHealthChecks()
    {
        if (!isset($this->attributes['id'])) {
            return [];
        }
        $records = Capsule::table('mod_zw_lb_health_checks')
            ->where('account_id', $this->attributes['id'])
            ->get();
        return array_map(function($record) {
            return new HealthCheck((array)$record);
        }, (array)$records);
    }
    
    public function getApiKey()
    {
        $secret = $this->getSecret();
        if ($secret) {
            return $secret->getDecryptedValue();
        }
        return null;
    }
    
    public function testConnection()
    {
        $apiKey = $this->getApiKey();
        if (!$apiKey) {
            return ['success' => false, 'message' => 'No API key configured'];
        }
        
        try {
            $api = new \ZeeWay\Api\LogicBoxes($apiKey, $this->reseller_id);
            $result = $api->testConnection();
            return $result;
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    public function checkEgressIP()
    {
        try {
            // Get current public IP
            $ip = file_get_contents('https://api.ipify.org');
            $this->egress_ip = trim($ip);
            $this->last_ip_check_at = now();
            $this->save();
            
            return $this->egress_ip;
        } catch (Exception $e) {
            \logActivity('ZeeWay IP Check Failed: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get supported service types as array
     */
    public function getServiceTypes()
    {
        if (empty($this->attributes['service_types'])) {
            return [];
        }
        
        $decoded = json_decode($this->attributes['service_types'], true);
        return is_array($decoded) ? $decoded : [];
    }
    
    /**
     * Check if account supports a specific service type
     */
    public function supportsServiceType($serviceType)
    {
        $supportedTypes = $this->getServiceTypes();
        return in_array($serviceType, $supportedTypes);
    }
    
    /**
     * Add service type support
     */
    public function addServiceType($serviceType)
    {
        $supportedTypes = $this->getServiceTypes();
        if (!in_array($serviceType, $supportedTypes)) {
            $supportedTypes[] = $serviceType;
            $this->attributes['service_types'] = json_encode($supportedTypes);
            $this->save();
        }
        return $this;
    }
    
    /**
     * Remove service type support
     */
    public function removeServiceType($serviceType)
    {
        $supportedTypes = $this->getServiceTypes();
        $filtered = array_filter($supportedTypes, function($type) use ($serviceType) {
            return $type !== $serviceType;
        });
        
        $this->attributes['service_types'] = json_encode(array_values($filtered));
        $this->save();
        return $this;
    }
    
    /**
     * Set all supported service types
     */
    public function setServiceTypes(array $serviceTypes)
    {
        $this->attributes['service_types'] = json_encode($serviceTypes);
        $this->save();
        return $this;
    }
}
