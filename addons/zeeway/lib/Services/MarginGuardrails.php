<?php

namespace ZeeWay\Services;

use ZeeWay\Models\PriceRule;
use ZeeWay\Models\PriceCache;
use ZeeWay\Models\PriceAudit;
use ZeeWay\Models\Account;
use ZeeWay\Api\LogicBoxes;
use WHMCS\Database\Capsule;

class MarginGuardrails
{
    public function fetchAndCachePrices($accountId = null)
    {
        $accounts = $accountId ? [Account::find($accountId)] : Account::all();
        $results = [];
        
        foreach ($accounts as $account) {
            $results[$account->id] = $this->fetchPricesForAccount($account);
        }
        
        return $results;
    }
    
    private function fetchPricesForAccount($account)
    {
        try {
            $api = new LogicBoxes($account->getApiKey(), $account->reseller_id);
            $plans = $api->getWordPressPlans();
            
            if (!isset($plans['plans'])) {
                return ['error' => 'No plans returned from API'];
            }
            
            $cached = 0;
            foreach ($plans['plans'] as $plan) {
                $planCode = $plan['code'];
                $terms = [1, 12, 24, 36]; // months
                
                foreach ($terms as $months) {
                    try {
                        $pricing = $api->getPlanPricing($planCode, $months);
                        if (isset($pricing['price'])) {
                            PriceCache::updatePrice(
                                $account->id,
                                $planCode,
                                $months,
                                $pricing['price'],
                                $pricing['currency'] ?? 'USD'
                            );
                            $cached++;
                        }
                    } catch (Exception $e) {
                        logActivity('ZeeWay Price Fetch Error: ' . $e->getMessage());
                    }
                }
            }
            
            return ['cached' => $cached];
        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }
    
    public function simulatePriceUpdates($ruleId = null)
    {
        $rules = $ruleId ? [PriceRule::find($ruleId)] : PriceRule::where('enabled', 1)->get();
        $simulations = [];
        
        foreach ($rules as $rule) {
            $simulations[$rule->id] = $this->simulateRuleApplication($rule);
        }
        
        return $simulations;
    }
    
    private function simulateRuleApplication($rule)
    {
        $results = [];
        
        // Get WHMCS products that match this rule's product group
        $products = $this->getMatchingProducts($rule->product_group);
        
        foreach ($products as $product) {
            $currentPricing = $this->getCurrentWHMCSPricing($product->id);
            $costPrices = $this->getCostPrices($rule->account_id, $product);
            
            foreach ($costPrices as $term => $costPrice) {
                if (!$costPrice) continue;
                
                $currentPrice = $currentPricing[$term] ?? 0;
                $simulation = $rule->simulatePrice($costPrice->cost_price, $currentPrice);
                
                $results[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'term' => $term,
                    'simulation' => $simulation,
                    'rule_id' => $rule->id
                ];
                
                // Log simulation
                PriceAudit::logPriceChange(
                    $product->id,
                    $currentPrice,
                    $simulation['new_price'],
                    $rule->id,
                    true // simulated
                );
            }
        }
        
        return $results;
    }
    
    public function applyPriceUpdates($ruleId = null, $dryRun = false)
    {
        $rules = $ruleId ? [PriceRule::find($ruleId)] : PriceRule::where('enabled', 1)->get();
        $applied = [];
        
        foreach ($rules as $rule) {
            $applied[$rule->id] = $this->applyRuleUpdates($rule, $dryRun);
        }
        
        return $applied;
    }
    
    private function applyRuleUpdates($rule, $dryRun = false)
    {
        $results = [];
        $products = $this->getMatchingProducts($rule->product_group);
        
        foreach ($products as $product) {
            $currentPricing = $this->getCurrentWHMCSPricing($product->id);
            $costPrices = $this->getCostPrices($rule->account_id, $product);
            
            foreach ($costPrices as $term => $costPrice) {
                if (!$costPrice) continue;
                
                $currentPrice = $currentPricing[$term] ?? 0;
                $newPrice = $rule->calculatePrice($costPrice->cost_price);
                
                // Validate margin
                $validation = $rule->validateMargin($costPrice->cost_price, $newPrice);
                if (!$validation['valid']) {
                    $results[] = [
                        'product_id' => $product->id,
                        'term' => $term,
                        'status' => 'skipped',
                        'reason' => 'Margin out of bounds: ' . round($validation['margin'], 2) . '%'
                    ];
                    continue;
                }
                
                if (!$dryRun && $newPrice != $currentPrice) {
                    $this->updateWHMCSPrice($product->id, $term, $newPrice);
                    
                    PriceAudit::logPriceChange(
                        $product->id,
                        $currentPrice,
                        $newPrice,
                        $rule->id,
                        false // not simulated
                    );
                }
                
                $results[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'term' => $term,
                    'old_price' => $currentPrice,
                    'new_price' => $newPrice,
                    'margin' => round($validation['margin'], 2),
                    'status' => $dryRun ? 'would_update' : 'updated'
                ];
            }
        }
        
        return $results;
    }
    
    private function getMatchingProducts($productGroup)
    {
        // Match products by group/category
        return Capsule::table('tblproducts')
                     ->where('servertype', 'zeewaywordpress')
                     ->orWhere('productgroup', $productGroup)
                     ->get();
    }
    
    private function getCurrentWHMCSPricing($productId)
    {
        $pricing = Capsule::table('tblpricing')
                         ->where('relid', $productId)
                         ->where('type', 'product')
                         ->first();
        
        if (!$pricing) {
            return [];
        }
        
        return [
            'monthly' => $pricing->monthly,
            'quarterly' => $pricing->quarterly,
            'semiannually' => $pricing->semiannually,
            'annually' => $pricing->annually,
            'biennially' => $pricing->biennially,
            'triennially' => $pricing->triennially
        ];
    }
    
    private function getCostPrices($accountId, $product)
    {
        // Map WHMCS terms to months
        $termMap = [
            'monthly' => 1,
            'quarterly' => 3,
            'semiannually' => 6,
            'annually' => 12,
            'biennially' => 24,
            'triennially' => 36
        ];
        
        $costs = [];
        foreach ($termMap as $term => $months) {
            $costs[$term] = PriceCache::getCachedPrice($accountId, $product->configoption1, $months);
        }
        
        return $costs;
    }
    
    private function updateWHMCSPrice($productId, $term, $newPrice)
    {
        $pricing = Capsule::table('tblpricing')
                         ->where('relid', $productId)
                         ->where('type', 'product')
                         ->first();
        
        if ($pricing) {
            Capsule::table('tblpricing')
                   ->where('id', $pricing->id)
                   ->update([$term => $newPrice]);
        } else {
            // Create new pricing record
            Capsule::table('tblpricing')->insert([
                'type' => 'product',
                'currency' => 1, // Default currency
                'relid' => $productId,
                $term => $newPrice
            ]);
        }
    }
    
    public function validateRuleConfiguration($ruleData)
    {
        $errors = [];
        
        if ($ruleData['min_margin_pct'] >= $ruleData['max_margin_pct']) {
            $errors[] = 'Minimum margin must be less than maximum margin';
        }
        
        if ($ruleData['target_margin_pct'] < $ruleData['min_margin_pct'] || 
            $ruleData['target_margin_pct'] > $ruleData['max_margin_pct']) {
            $errors[] = 'Target margin must be between minimum and maximum margins';
        }
        
        if (isset($ruleData['floor_price']) && isset($ruleData['ceil_price'])) {
            if ($ruleData['floor_price'] >= $ruleData['ceil_price']) {
                $errors[] = 'Floor price must be less than ceiling price';
            }
        }
        
        return $errors;
    }
}
