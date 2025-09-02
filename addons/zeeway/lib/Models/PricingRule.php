<?php

namespace ZeeWay\Models;

use ZeeWay\Database\Connection;

class PricingRule
{
    private $db;
    
    public function __construct()
    {
        $this->db = Connection::getInstance();
    }
    
    public function create($data)
    {
        $sql = "INSERT INTO mod_zw_price_rules 
                (account_id, product_type, rule_name, rule_type, margin_percentage, 
                 fixed_markup, minimum_price, maximum_price, conditions, priority) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $params = [
            $data['account_id'],
            $data['product_type'],
            $data['rule_name'],
            $data['rule_type'] ?? 'margin_percentage',
            $data['margin_percentage'] ?? null,
            $data['fixed_markup'] ?? null,
            $data['minimum_price'] ?? null,
            $data['maximum_price'] ?? null,
            isset($data['conditions']) ? json_encode($data['conditions']) : null,
            $data['priority'] ?? 100
        ];
        
        $this->db->execute($sql, $params);
        return $this->db->lastInsertId();
    }
    
    public function getAll()
    {
        $sql = "SELECT pr.*, acc.label as account_label 
                FROM mod_zw_price_rules pr
                JOIN mod_zw_lb_accounts acc ON pr.account_id = acc.id
                WHERE pr.is_active = true
                ORDER BY pr.priority ASC, pr.created_at DESC";
        
        return $this->db->fetchAll($sql);
    }
    
    public function getByAccountId($accountId)
    {
        $sql = "SELECT * FROM mod_zw_price_rules 
                WHERE account_id = ? AND is_active = true
                ORDER BY priority ASC";
        
        return $this->db->fetchAll($sql, [$accountId]);
    }
    
    public function getById($id)
    {
        $sql = "SELECT * FROM mod_zw_price_rules WHERE id = ?";
        return $this->db->fetch($sql, [$id]);
    }
    
    public function update($id, $data)
    {
        $setParts = [];
        $params = [];
        
        foreach ($data as $key => $value) {
            if ($key === 'conditions' && is_array($value)) {
                $setParts[] = "conditions = ?";
                $params[] = json_encode($value);
            } else {
                $setParts[] = "{$key} = ?";
                $params[] = $value;
            }
        }
        
        $setParts[] = "updated_at = CURRENT_TIMESTAMP";
        $params[] = $id;
        
        $sql = "UPDATE mod_zw_price_rules SET " . implode(', ', $setParts) . " WHERE id = ?";
        return $this->db->execute($sql, $params);
    }
    
    public function delete($id)
    {
        // Soft delete by setting is_active to false
        $sql = "UPDATE mod_zw_price_rules SET is_active = false, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
        return $this->db->execute($sql, [$id]);
    }
    
    public function calculatePrice($costPrice, $ruleId)
    {
        $rule = $this->getById($ruleId);
        if (!$rule) {
            return $costPrice;
        }
        
        $calculatedPrice = $costPrice;
        
        switch ($rule->rule_type) {
            case 'margin_percentage':
                if ($rule->margin_percentage) {
                    $calculatedPrice = $costPrice * (1 + ($rule->margin_percentage / 100));
                }
                break;
                
            case 'fixed_markup':
                if ($rule->fixed_markup) {
                    $calculatedPrice = $costPrice + $rule->fixed_markup;
                }
                break;
                
            case 'cost_plus':
                // Cost plus percentage margin
                if ($rule->margin_percentage) {
                    $calculatedPrice = $costPrice * (1 + ($rule->margin_percentage / 100));
                }
                break;
        }
        
        // Apply minimum and maximum price constraints
        if ($rule->minimum_price && $calculatedPrice < $rule->minimum_price) {
            $calculatedPrice = $rule->minimum_price;
        }
        
        if ($rule->maximum_price && $calculatedPrice > $rule->maximum_price) {
            $calculatedPrice = $rule->maximum_price;
        }
        
        return round($calculatedPrice, 2);
    }
    
    public function getApplicableRule($productType, $accountId, $conditions = [])
    {
        $sql = "SELECT * FROM mod_zw_price_rules 
                WHERE account_id = ? AND product_type = ? AND is_active = true
                ORDER BY priority ASC
                LIMIT 1";
        
        return $this->db->fetch($sql, [$accountId, $productType]);
    }
    
    public function getStatistics()
    {
        $sql = "SELECT 
                    COUNT(*) as total_rules,
                    COUNT(CASE WHEN is_active = true THEN 1 END) as active_rules,
                    COUNT(DISTINCT account_id) as accounts_with_rules,
                    COUNT(DISTINCT product_type) as product_types_covered
                FROM mod_zw_price_rules";
        
        return $this->db->fetch($sql);
    }
}