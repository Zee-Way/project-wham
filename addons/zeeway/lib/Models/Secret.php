<?php

namespace ZeeWay\Models;

use WHMCS\Database\Capsule;
use WHMCS\Security\Encryption;
use WHMCS\Config\Setting;
use Exception;

class Secret extends \WHMCS\Model\AbstractModel
{
    protected $table = 'mod_zw_secrets';
    
    protected $fillable = [
        'name',
        'value_encrypted',
        'last_rotated_at',
        'rotation_days'
    ];
    
    protected $dates = [
        'last_rotated_at',
        'created_at',
        'updated_at'
    ];
    
    public function accounts()
    {
        return $this->hasMany('ZeeWay\Models\Account', 'api_key_secret_id');
    }
    
    public function setValueAttribute($value)
    {
        // Use WHMCS SafeStorage for secure encryption
        $this->attributes['value_encrypted'] = encrypt($value);
    }
    
    public function getDecryptedValue()
    {
        try {
            // Use WHMCS SafeStorage for secure decryption
            return decrypt($this->value_encrypted);
        } catch (Exception $e) {
            logActivity('ZeeWay Secret Decryption Failed: ' . $e->getMessage());
            return null;
        }
    }
    
    public static function createSecret($name, $value, $rotationDays = 90)
    {
        return static::create([
            'name' => $name,
            'value_encrypted' => encrypt($value), // WHMCS SafeStorage
            'last_rotated_at' => now(),
            'rotation_days' => $rotationDays
        ]);
    }
    
    public function updateValue($newValue)
    {
        // Use WHMCS SafeStorage for secure encryption
        $this->value_encrypted = encrypt($newValue);
        $this->last_rotated_at = now();
        $this->save();
        
        logActivity('ZeeWay Secret Rotated: ' . $this->name, $_SESSION['adminid'] ?? 0);
    }
    
    public function needsRotation()
    {
        if (!$this->last_rotated_at) {
            return true;
        }
        
        return $this->last_rotated_at < date('Y-m-d H:i:s', strtotime("-{$this->rotation_days} days"));
    }
    
    public function getDaysUntilRotation()
    {
        if (!$this->last_rotated_at) {
            return 0;
        }
        
        $rotationDate = $this->last_rotated_at->addDays($this->rotation_days);
        return floor((strtotime($rotationDate) - time()) / 86400);
    }
    
    public static function getSecretsNeedingRotation()
    {
        return static::whereRaw('DATE_ADD(last_rotated_at, INTERVAL rotation_days DAY) <= NOW()')
                    ->orWhereNull('last_rotated_at')
                    ->get();
    }
    
    public function getMaskedValue($showLength = 4)
    {
        $value = $this->getDecryptedValue();
        if (!$value) {
            return '****';
        }
        
        if (strlen($value) <= $showLength) {
            return str_repeat('*', strlen($value));
        }
        
        return substr($value, 0, $showLength) . str_repeat('*', strlen($value) - $showLength);
    }
    
    public function canBeRevealed($adminId = null)
    {
        return \ZeeWay\Models\AclRole::checkPermission('zeeway.viewSecrets', $adminId);
    }
    
    public function logAccess($adminId = null)
    {
        $adminId = $adminId ?: ($_SESSION['adminid'] ?? 0);
        logActivity('ZeeWay Secret Accessed: ' . $this->name, $adminId);
    }
}
