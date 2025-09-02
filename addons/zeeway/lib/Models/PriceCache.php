<?php

namespace ZeeWay\Models;

use WHMCS\Database\Capsule;

class PriceCache extends AbstractModel
{
    protected static $table = 'mod_zw_price_cache';
    
    protected $fillable = [
        'account_id',
        'plan_code',
        'term_months',
        'cost_price',
        'currency',
        'fetched_at'
    ];
    
    protected $dates = [
        'fetched_at'
    ];
    
    public function account()
    {
        return $this->belongsTo('ZeeWay\Models\Account', 'account_id');
    }
    
    public static function getCachedPrice($accountId, $planCode, $termMonths)
    {
        return static::where('account_id', $accountId)
                    ->where('plan_code', $planCode)
                    ->where('term_months', $termMonths)
                    ->where('fetched_at', '>', date('Y-m-d H:i:s', strtotime('-24 hours')))
                    ->first();
    }
    
    public static function updatePrice($accountId, $planCode, $termMonths, $costPrice, $currency)
    {
        return static::updateOrCreate(
            [
                'account_id' => $accountId,
                'plan_code' => $planCode,
                'term_months' => $termMonths
            ],
            [
                'cost_price' => $costPrice,
                'currency' => $currency,
                'fetched_at' => now()
            ]
        );
    }
    
    public function isStale($hours = 24)
    {
        return $this->fetched_at < date('Y-m-d H:i:s', strtotime("-{$hours} hours"));
    }
    
    public static function cleanupOld($days = 7)
    {
        return static::where('fetched_at', '<', date('Y-m-d H:i:s', strtotime("-{$days} days")))->delete();
    }
}
