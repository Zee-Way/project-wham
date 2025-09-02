<?php

namespace ZeeWay\Models;

use WHMCS\Database\Capsule;

class PriceAudit extends AbstractModel
{
    protected static $table = 'mod_zw_price_audit';
    
    protected $fillable = [
        'whmcs_product_id',
        'old_price',
        'new_price',
        'rule_id',
        'simulated',
        'changed_by',
        'changed_at'
    ];
    
    protected $dates = [
        'changed_at'
    ];
    
    public function rule()
    {
        return $this->belongsTo('ZeeWay\Models\PriceRule', 'rule_id');
    }
    
    public function admin()
    {
        return $this->belongsTo('WHMCS\User\Admin', 'changed_by');
    }
    
    public static function logPriceChange($productId, $oldPrice, $newPrice, $ruleId = null, $simulated = false, $adminId = null)
    {
        return static::create([
            'whmcs_product_id' => $productId,
            'old_price' => $oldPrice,
            'new_price' => $newPrice,
            'rule_id' => $ruleId,
            'simulated' => $simulated ? 1 : 0,
            'changed_by' => $adminId ?: $_SESSION['adminid'],
            'changed_at' => now()
        ]);
    }
    
    public function getPriceChange()
    {
        return $this->new_price - $this->old_price;
    }
    
    public function getPriceChangePercent()
    {
        if ($this->old_price == 0) {
            return 0;
        }
        
        return (($this->new_price - $this->old_price) / $this->old_price) * 100;
    }
    
    public static function getRecentChanges($days = 30)
    {
        return static::where('changed_at', '>', date('Y-m-d H:i:s', strtotime("-{$days} days")))
                    ->where('simulated', 0)
                    ->orderBy('changed_at', 'desc')
                    ->get();
    }
}
