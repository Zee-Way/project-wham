<?php

namespace ZeeWay\Services;

use ZeeWay\Models\PriceRule;
use ZeeWay\Models\PriceCache;
use ZeeWay\Models\PriceAudit;
use ZeeWay\Models\Account;
use ZeeWay\Api\LogicBoxes;
use ZeeWay\Exceptions\MarginGuardrailsException;
use \WHMCS\Database\Capsule;
use \Exception;

class MarginGuardrails 
{
    private $pricingService;

    public function __construct()
    {
        $this->pricingService = new PricingService();
    }
    public function fetchAndCachePrices($accountId = null)
    {
        $accounts = $accountId ? [Account::findOrFail($accountId)] : Account::fetchAll();
        $results = [];
        
        foreach ($accounts as $account) {
            $results[$account->id] = $this->fetchPricesForAccount($account);
        }
        
        return $results;
    }
    
    /**
     * Fetch and cache prices for a specific account
     * 
     * @param Account $account The account to fetch prices for
     * @return array Result containing number of cached prices or error details
     * @throws MarginGuardrailsException
     */
    private function fetchPricesForAccount($account)
    {
        try {
            $api = new LogicBoxes($account->getApiKey(), $account->reseller_id);
            
            // Attempt to connect and get plans
            try {
                $plans = $api->getWordPressPlans();
            } catch (Exception $e) {
                throw new MarginGuardrailsException(
                    'Failed to connect to LogicBoxes API: ' . $e->getMessage(),
                    MarginGuardrailsException::ERR_API_CONNECTION,
                    ['account_id' => $account->id]
                );
            }
            
            if (!isset($plans['plans']) || empty($plans['plans'])) {
                throw new MarginGuardrailsException(
                    'No plans returned from API',
                    MarginGuardrailsException::ERR_NO_PLANS,
                    ['account_id' => $account->id]
                );
            }
            
            $cached = 0;
            $errors = [];
            
            foreach ($plans['plans'] as $plan) {
                $planCode = $plan['code'];
                $terms = [1, 12, 24, 36]; // months
                
                foreach ($terms as $months) {
                    try {
                        $pricing = $api->getPlanPricing($planCode, $months);
                        
                        if (!isset($pricing['price']) || !is_numeric($pricing['price'])) {
                            $errors[] = [
                                'plan' => $planCode,
                                'term' => $months,
                                'error' => 'Invalid pricing data received'
                            ];
                            continue;
                        }
                        
                        try {
                            PriceCache::updatePrice(
                                $account->id,
                                $planCode,
                                $months,
                                $pricing['price'],
                                $pricing['currency'] ?? 'USD'
                            );
                            $cached++;
                        } catch (Exception $e) {
                            throw new MarginGuardrailsException(
                                'Failed to cache price: ' . $e->getMessage(),
                                MarginGuardrailsException::ERR_CACHE_UPDATE,
                                [
                                    'account_id' => $account->id,
                                    'plan' => $planCode,
                                    'term' => $months
                                ]
                            );
                        }
                    } catch (MarginGuardrailsException $e) {
                        // Re-throw MarginGuardrails exceptions
                        throw $e;
                    } catch (Exception $e) {
                        $errors[] = [
                            'plan' => $planCode,
                            'term' => $months,
                            'error' => $e->getMessage()
                        ];
                    }
                }
            }
            
            return [
                'cached' => $cached,
                'errors' => $errors
            ];
        } catch (MarginGuardrailsException $e) {
            // Re-throw our specific exceptions
            throw $e;
        } catch (Exception $e) {
            // Convert unknown exceptions to MarginGuardrailsException
            throw new MarginGuardrailsException(
                'Unexpected error while fetching prices: ' . $e->getMessage(),
                MarginGuardrailsException::ERR_API_CONNECTION,
                ['account_id' => $account->id]
            );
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
                $simulation = $this->pricingService->simulatePrice($costPrice->cost_price, $currentPrice, $rule);
                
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

        // Perform an audit-first, transactional apply per rule to ensure we can rollback on failure
        try {
            Capsule::beginTransaction();

            foreach ($products as $product) {
                $currentPricing = $this->getCurrentWHMCSPricing($product->id);
                $costPrices = $this->getCostPrices($rule->account_id, $product);

                foreach ($costPrices as $term => $costPrice) {
                    if (!$costPrice) {
                        continue;
                    }

                    $currentPrice = isset($currentPricing[$term]) ? $currentPricing[$term] : 0;
                    $simulation = $this->pricingService->simulatePrice($costPrice->cost_price, $currentPrice, $rule);
                    $newPrice = $simulation['new_price'];

                    if (!$simulation['within_bounds']) {
                        $results[] = [
                            'product_id' => $product->id,
                            'term' => $term,
                            'status' => 'skipped',
                            'reason' => 'Margin out of bounds: ' . round($simulation['new_margin'], 2) . '%'
                        ];
                        continue;
                    }

                    // Dry-run: record simulated audit entries only
                    if ($dryRun) {
                        PriceAudit::logPriceChange(
                            $product->id,
                            $currentPrice,
                            $newPrice,
                            $rule->id,
                            true // simulated
                        );

                        $results[] = [
                            'product_id' => $product->id,
                            'product_name' => $product->name,
                            'term' => $term,
                            'old_price' => $currentPrice,
                            'new_price' => $newPrice,
                            'margin' => round($simulation['new_margin'], 2),
                            'status' => 'would_update'
                        ];

                        continue;
                    }

                    // Audit-first: write audit row, then update pricing
                    PriceAudit::logPriceChange(
                        $product->id,
                        $currentPrice,
                        $newPrice,
                        $rule->id,
                        false // not simulated
                    );

                    // Update WHMCS pricing
                    $this->updateWHMCSPrice($product->id, $term, $newPrice);

                    $results[] = [
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'term' => $term,
                        'old_price' => $currentPrice,
                        'new_price' => $newPrice,
                        'margin' => round($simulation['new_margin'], 2),
                        'status' => 'updated'
                    ];
                }
            }

            Capsule::commit();
        } catch (Exception $e) {
            Capsule::rollBack();

            // Log the error and return failure entries per rule
            foreach ($products as $product) {
                $results[] = [
                    'product_id' => $product->id,
                    'status' => 'failed',
                    'reason' => 'Transaction failed: ' . $e->getMessage()
                ];
            }
        }

        return $results;
    }
    
    private function getMatchingProducts($productGroup)
    {
        // Match products by group/category
        return \WHMCS\Database\Capsule::table('tblproducts')
                     ->where('servertype', 'zeewaywordpress')
                     ->orWhere('productgroup', $productGroup)
                     ->get();
    }
    
    private function getCurrentWHMCSPricing($productId)
    {
        $pricing = \WHMCS\Database\Capsule::table('tblpricing')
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
        $pricing = \WHMCS\Database\Capsule::table('tblpricing')
                         ->where('relid', $productId)
                         ->where('type', 'product')
                         ->first();
        
        if ($pricing) {
            \WHMCS\Database\Capsule::table('tblpricing')
                   ->where('id', $pricing->id)
                   ->update([$term => $newPrice]);
        } else {
            // Create new pricing record
            \WHMCS\Database\Capsule::table('tblpricing')->insert([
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
