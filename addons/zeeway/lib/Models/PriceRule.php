<?php

namespace ZeeWay\Models;

use WHMCS\Database\Capsule;

class PriceRule extends AbstractModel
{
    protected static $table = 'mod_zw_price_rules';
    
    protected $fillable = [
        'account_id',
        'product_group',
        'target_margin_pct',
        'min_margin_pct',
        'max_margin_pct',
        'rounding_mode',
        'floor_price',
        'ceil_price',
        'enabled'
    ];
    
    public function account()
    {
        return $this->belongsTo('ZeeWay\Models\Account', 'account_id');
    }
    
    public function priceAudits()
    {
        return $this->hasMany('ZeeWay\Models\PriceAudit', 'rule_id');
    }
    
    public function calculatePrice($costPrice)
    {
        // Apply target margin
        $candidate = $costPrice * (1 + $this->target_margin_pct / 100);
        
        // Apply rounding
        $candidate = $this->applyRounding($candidate);
        
        // Apply floor and ceiling
        if ($this->floor_price && $candidate < $this->floor_price) {
            $candidate = $this->floor_price;
        }
        if ($this->ceil_price && $candidate > $this->ceil_price) {
            $candidate = $this->ceil_price;
        }
        
        return $candidate;
    }
    
    private function applyRounding($price)
    {
        switch ($this->rounding_mode) {
            case 'up':
                return ceil($price);
            case 'down':
                return floor($price);
            case 'nearest':
                return round($price);
            default:
                return $price;
        }
    }
    
    public function validateMargin($costPrice, $sellingPrice)
    {
        $actualMargin = (($sellingPrice - $costPrice) / $costPrice) * 100;
        
        return [
            'margin' => $actualMargin,
            'valid' => $actualMargin >= $this->min_margin_pct && $actualMargin <= $this->max_margin_pct
        ];
    }
    
    public function simulatePrice($costPrice, $currentPrice)
    {
        $newPrice = $this->calculatePrice($costPrice);
        $validation = $this->validateMargin($costPrice, $newPrice);
        
        return [
            'current_price' => $currentPrice,
            'new_price' => $newPrice,
            'cost_price' => $costPrice,
            'price_change' => $newPrice - $currentPrice,
            'margin' => $validation['margin'],
            'margin_valid' => $validation['valid']
        ];
    }
}
