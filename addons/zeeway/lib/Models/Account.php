<?php

namespace ZeeWay\Models;

use WHMCS\Database\Capsule;
use Exception;

class Account extends \WHMCS\Model\AbstractModel
{
    protected $table = 'mod_zw_lb_accounts';
    
    protected $fillable = [
        'label',
        'reseller_id',
        'api_key_secret_id',
        'egress_ip',
        'last_ip_check_at',
        'is_default'
    ];
    
    protected $dates = [
        'last_ip_check_at',
        'created_at',
        'updated_at'
    ];
    
    public function secret()
    {
        return $this->belongsTo('ZeeWay\Models\Secret', 'api_key_secret_id');
    }
    
    public function priceRules()
    {
        return $this->hasMany('ZeeWay\Models\PriceRule', 'account_id');
    }
    
    public function healthChecks()
    {
        return $this->hasMany('ZeeWay\Models\HealthCheck', 'account_id');
    }
    
    public static function getDefault()
    {
        return static::where('is_default', 1)->first();
    }
    
    public function setAsDefault()
    {
        // Remove default from all others
        static::where('is_default', 1)->update(['is_default' => 0]);
        
        // Set this as default
        $this->is_default = 1;
        $this->save();
    }
    
    public function getApiKey()
    {
        if ($this->secret) {
            return $this->secret->getDecryptedValue();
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
            logActivity('ZeeWay IP Check Failed: ' . $e->getMessage());
            return false;
        }
    }
}
