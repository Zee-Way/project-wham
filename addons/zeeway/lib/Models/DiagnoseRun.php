<?php

namespace ZeeWay\Models;

use WHMCS\Database\Capsule;
use ZeeWay\Models\AbstractModel;

class DiagnoseRun extends AbstractModel
{
    protected static $table = 'mod_zw_diagnose_runs';
    
    protected $fillable = [
        'service_id',
        'client_id',
        'ran_by',
        'result_json',
        'created_at'
    ];
    
    protected $dates = [
        'created_at'
    ];
    
    protected $casts = [
        'result_json' => 'array'
    ];
    
    public function service()
    {
        return $this->belongsTo('WHMCS\Service\Service', 'service_id');
    }
    
    public function client()
    {
        return $this->belongsTo('WHMCS\User\Client', 'client_id');
    }
    
    public static function createRun($serviceId, $clientId, $ranBy, $results)
    {
        return static::create([
            'service_id' => $serviceId,
            'client_id' => $clientId,
            'ran_by' => $ranBy,
            'result_json' => $results,
            'created_at' => now()
        ]);
    }
    
    public function getResults()
    {
        return $this->result_json;
    }
    
    public function hasErrors()
    {
        $results = $this->getResults();
        if (!is_array($results)) {
            return false;
        }
        
        foreach ($results as $check) {
            if (isset($check['status']) && $check['status'] === 'error') {
                return true;
            }
        }
        
        return false;
    }
    
    public function hasWarnings()
    {
        $results = $this->getResults();
        if (!is_array($results)) {
            return false;
        }
        
        foreach ($results as $check) {
            if (isset($check['status']) && $check['status'] === 'warning') {
                return true;
            }
        }
        
        return false;
    }
    
    public function getOverallStatus()
    {
        if ($this->hasErrors()) {
            return 'error';
        } elseif ($this->hasWarnings()) {
            return 'warning';
        } else {
            return 'success';
        }
    }
    
    public static function getLatestForService($serviceId, $limit = 5)
    {
        return static::where('service_id', $serviceId)
                    ->orderBy('created_at', 'desc')
                    ->limit($limit)
                    ->get();
    }
    
    public static function cleanup($days = 30)
    {
        return static::where('created_at', '<', date('Y-m-d H:i:s', strtotime("-{$days} days")))->delete();
    }
}
