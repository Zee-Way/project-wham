<?php

namespace ZeeWay\Models;

use WHMCS\Database\Capsule;

class BackupStatus extends AbstractModel
{
    protected static $table = 'mod_zw_backups_status';
    
    protected $fillable = [
        'service_id',
        'domain',
        'has_backup',
        'provider',
        'last_snapshot_at',
        'last_checked_at',
        'details'
    ];
    
    protected $dates = [
        'last_snapshot_at',
        'last_checked_at',
        'created_at',
        'updated_at'
    ];
    
    public function service()
    {
        return $this->belongsTo('WHMCS\Service\Service', 'service_id');
    }
    
    public static function updateStatus($serviceId, $domain, $hasBackup, $provider = 'none', $details = null)
    {
        return static::updateOrCreate(
            ['service_id' => $serviceId],
            [
                'domain' => $domain,
                'has_backup' => $hasBackup ? 1 : 0,
                'provider' => $provider,
                'last_checked_at' => now(),
                'details' => $details
            ]
        );
    }
    
    public function updateSnapshot($snapshotTime = null)
    {
        $this->last_snapshot_at = $snapshotTime ?: now();
        $this->save();
    }
    
    public function needsBackup()
    {
        return !$this->has_backup;
    }
    
    public function isStale($hours = 24)
    {
        return !$this->last_checked_at || $this->last_checked_at < date('Y-m-d H:i:s', strtotime("-{$hours} hours"));
    }
    
    public static function getServicesNeedingBackup()
    {
        return static::where('has_backup', 0)->get();
    }
    
    public static function getStaleChecks($hours = 24)
    {
        return static::where(function($query) use ($hours) {
            $query->whereNull('last_checked_at')
                  ->orWhere('last_checked_at', '<', date('Y-m-d H:i:s', strtotime("-{$hours} hours")));
        })->get();
    }
    
    public function getBackupAge()
    {
        if (!$this->last_snapshot_at) {
            return null;
        }
        
        return floor((time() - strtotime($this->last_snapshot_at)) / 3600);
    }
    
    public function hasRecentBackup($hours = 24)
    {
        if (!$this->has_backup || !$this->last_snapshot_at) {
            return false;
        }
        
        return $this->last_snapshot_at > date('Y-m-d H:i:s', strtotime("-{$hours} hours"));
    }
}
