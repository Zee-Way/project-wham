<?php

namespace ZeeWay\Models;

use Exception;
use WHMCS\Database\Capsule;
use ZeeWay\Compat\WhmcsHelper;

class Secret extends AbstractModel
{
    protected static $table = 'mod_zw_secrets';
    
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
        // Return array of Account objects using Capsule
        $rows = Capsule::table('mod_zw_lb_accounts')->where('api_key_secret_id', $this->id)->get();
        return array_map(function($row) {
            return new \ZeeWay\Models\Account((array)$row);
        }, (array)$rows);
    }
    
    public function setValueAttribute($value)
    {
        $this->attributes['value_encrypted'] = WhmcsHelper::getInstance()->encrypt($value);
    }
    
    public function getDecryptedValue()
    {
        try {
            $decrypted = WhmcsHelper::getInstance()->decrypt($this->value_encrypted);
            if ($decrypted === null || $decrypted === $this->value_encrypted) {
                WhmcsHelper::getInstance()->logActivity('ZeeWay Secret Decryption Failed: Value may be corrupted', 0);
                return null;
            }
            return $decrypted;
        } catch (Exception $e) {
            WhmcsHelper::getInstance()->logActivity('ZeeWay Secret Decryption Failed: ' . $e->getMessage(), 0);
            return null;
        }
    }
    
    public static function createSecret($name, $value, $rotationDays = 90)
    {
        // Check if a secret with this name already exists
        try {
            $existing = Capsule::table(static::$table)->where('name', $name)->first();
        } catch (\Exception $e) {
            WhmcsHelper::getInstance()->logActivity('ZeeWay Secret DB Error (lookup): ' . $e->getMessage(), 0);
            throw $e;
        }
        if ($existing) {
            try {
                // Update existing secret with new value
                $secret = new static((array)$existing);
                $secret->updateValue($value);
                $secret->rotation_days = $rotationDays;
                $secret->save();
                WhmcsHelper::getInstance()->logActivity('ZeeWay Secret Updated: ' . $secret->name, $_SESSION['adminid'] ?? 0);
                return $secret;
            } catch (\Exception $e) {
                WhmcsHelper::getInstance()->logActivity('ZeeWay Secret Update Error: ' . $e->getMessage(), 0);
                throw $e;
            }
        }
        // Create new secret using WHMCS helper
        try {
            $encrypted = WhmcsHelper::getInstance()->encrypt($value);
        } catch (\Exception $e) {
            WhmcsHelper::getInstance()->logActivity('ZeeWay Secret Encryption Error: ' . $e->getMessage(), 0);
            throw $e;
        }
        if ($encrypted === null || $encrypted === '') {
            WhmcsHelper::getInstance()->logActivity('ZeeWay Secret Encryption Failed: Value is null/empty', 0);
            throw new Exception('Secret encryption failed');
        }
        $now = date('Y-m-d H:i:s');
        $data = [
            'name' => $name,
            'value_encrypted' => $encrypted,
            'last_rotated_at' => $now,
            'rotation_days' => $rotationDays,
            'created_at' => $now,
            'updated_at' => $now
        ];
        $attempt = 0;
        $baseName = $name;
        while (true) {
            try {
                $id = Capsule::table(static::$table)->insertGetId($data);
                $secret = new static((array)Capsule::table(static::$table)->find($id));
                $secret->id = $id;
                WhmcsHelper::getInstance()->logActivity('ZeeWay Secret Created: ' . $secret->name . ' (ID: ' . $id . ')', $_SESSION['adminid'] ?? 0);
                return $secret;
            } catch (\Exception $e) {
                // Duplicate name error (unique constraint violation)
                if (strpos($e->getMessage(), 'Duplicate entry') !== false || strpos($e->getMessage(), 'UNIQUE') !== false) {
                    $attempt++;
                    $name = $baseName . ' ' . $attempt;
                    $data['name'] = $name;
                    WhmcsHelper::getInstance()->logActivity('ZeeWay Secret Duplicate Name: ' . $name . ' (attempt ' . $attempt . ')', 0);
                    continue;
                }
                WhmcsHelper::getInstance()->logActivity('ZeeWay Secret Insert Error: ' . $e->getMessage(), 0);
                throw $e;
            }
        }
    }
    
    public function updateValue($newValue)
    {
        $this->setAttribute('value_encrypted', WhmcsHelper::getInstance()->encrypt($newValue));
        $this->setAttribute('last_rotated_at', date('Y-m-d H:i:s'));
        $this->save();
        
        WhmcsHelper::getInstance()->logActivity('ZeeWay Secret Rotated: ' . $this->name, $_SESSION['adminid'] ?? 0);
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
        // Convert last_rotated_at to timestamp and add rotation_days
        $rotationDate = strtotime($this->last_rotated_at) + ($this->rotation_days * 86400);
        return floor(($rotationDate - time()) / 86400);
    }
    
    /**
     * Get secrets that need rotation
     * @return \ZeeWay\Support\Collection
     */
    public static function getSecretsNeedingRotation()
    {
        $now = date('Y-m-d H:i:s');
        $rows = Capsule::table(static::$table)
            ->whereRaw('DATE_ADD(last_rotated_at, INTERVAL rotation_days DAY) <= ?', [$now])
            ->orWhereNull('last_rotated_at')
            ->get();
        $items = array_map(function($row) {
            return new static((array)$row);
        }, (array)$rows);
        
        return new \ZeeWay\Support\Collection($items);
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
        WhmcsHelper::getInstance()->logActivity('ZeeWay Secret Accessed: ' . $this->name, $adminId);
    }
}
