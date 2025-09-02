<?php

namespace ZeeWay\Api;

class LogicBoxes
{
    private $apiKey;
    private $resellerId;
    private $baseUrl;
    private $timeout;
    private $rateLimiter;
    
    // Rate limiting configuration
    private static $rateLimit = 10; // requests per minute
    private static $rateLimitWindow = 60; // seconds
    
    public function __construct($apiKey, $resellerId, $sandbox = false)
    {
        $this->apiKey = $apiKey;
        $this->resellerId = $resellerId;
        $this->baseUrl = $sandbox 
            ? 'https://test.httpapi.com/api/' 
            : 'https://httpapi.com/api/';
        $this->timeout = 30;
        $this->initRateLimiter();
    }
    
    /**
     * Initialize rate limiter for API requests
     */
    private function initRateLimiter()
    {
        $this->rateLimiter = [
            'requests' => [],
            'account_id' => $this->resellerId
        ];
    }
    
    /**
     * Check if request is within rate limit
     */
    private function checkRateLimit()
    {
        $now = time();
        $windowStart = $now - self::$rateLimitWindow;
        
        // Clean old requests outside window
        $this->rateLimiter['requests'] = array_filter(
            $this->rateLimiter['requests'],
            function($timestamp) use ($windowStart) {
                return $timestamp > $windowStart;
            }
        );
        
        // Check if we're at the limit
        if (count($this->rateLimiter['requests']) >= self::$rateLimit) {
            $oldestRequest = min($this->rateLimiter['requests']);
            $waitTime = ($oldestRequest + self::$rateLimitWindow) - $now;
            
            if ($waitTime > 0) {
                throw new \Exception("API rate limit exceeded. Please wait {$waitTime} seconds before trying again.");
            }
        }
        
        // Add current request
        $this->rateLimiter['requests'][] = $now;
        return true;
    }
    
    public function testConnection()
    {
        $startTime = microtime(true);
        
        try {
            $response = $this->makeRequest('resellers/details.json', [
                'reseller-id' => $this->resellerId
            ]);
            
            $latency = (microtime(true) - $startTime) * 1000;
            
            if (isset($response['resellerstatus']) && $response['resellerstatus'] === 'Active') {
                return [
                    'success' => true,
                    'latency_ms' => round($latency),
                    'message' => 'Connection successful for '.$response['company'].' (Reseller #'.$response['resellerid'].')'
                ];
            } else {
                return [
                    'success' => false,
                    'latency_ms' => round($latency),
                    //'message' => $response['message'] ?? 'Unknown error'
                    'message' => json_encode($response)
                ];
            }
        } catch (Exception $e) {
            $latency = (microtime(true) - $startTime) * 1000;
            return [
                'success' => false,
                'latency_ms' => round($latency),
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function getWordPressPlans()
    {
        return $this->makeRequest('products/wordpress-hosting/plans.json');
    }
    
    public function getPlanPricing($planCode, $months)
    {
        return $this->makeRequest('products/wordpress-hosting/plan-pricing.json', [
            'plan-code' => $planCode,
            'months' => $months
        ]);
    }
    
    public function createWordPressAccount($params)
    {
        $data = [
            'domain-name' => $params['domain'],
            'plan-code' => $params['plan'],
            'months' => $params['period'],
            'customer-id' => $params['customer_id'],
            'wp-login' => $params['wp_username'],
            'wp-password' => $params['wp_password']
        ];
        
        return $this->makeRequest('products/wordpress-hosting/add.json', $data, 'POST');
    }
    
    public function suspendWordPressAccount($orderID)
    {
        return $this->makeRequest('products/wordpress-hosting/suspend.json', [
            'order-id' => $orderID
        ], 'POST');
    }
    
    public function unsuspendWordPressAccount($orderID)
    {
        return $this->makeRequest('products/wordpress-hosting/unsuspend.json', [
            'order-id' => $orderID
        ], 'POST');
    }
    
    public function deleteWordPressAccount($orderID)
    {
        return $this->makeRequest('products/wordpress-hosting/delete.json', [
            'order-id' => $orderID
        ], 'POST');
    }
    
    public function getWordPressAccountDetails($orderID)
    {
        return $this->makeRequest('products/wordpress-hosting/details.json', [
            'order-id' => $orderID
        ]);
    }
    
    public function upgradeWordPressAccount($orderID, $newPlanCode)
    {
        return $this->makeRequest('products/wordpress-hosting/upgrade.json', [
            'order-id' => $orderID,
            'plan-code' => $newPlanCode
        ], 'POST');
    }
    
    public function generateSSOToken($orderID)
    {
        return $this->makeRequest('products/wordpress-hosting/sso-token.json', [
            'order-id' => $orderID
        ]);
    }
    
    public function getBackupStatus($orderID)
    {
        return $this->makeRequest('products/wordpress-hosting/backup-status.json', [
            'order-id' => $orderID
        ]);
    }
    
    public function importExistingOrders($page = 1, $pageSize = 100)
    {
        return $this->makeRequest('products/wordpress-hosting/search.json', [
            'page-no' => $page,
            'no-of-records' => $pageSize,
            'reseller-id' => $this->resellerId
        ]);
    }
    
    private function makeRequest($endpoint, $params = [], $method = 'GET')
    {
        // Check rate limiting before making request
        $this->checkRateLimit();
        
        $url = $this->baseUrl . $endpoint;
        
        // Add authentication parameters
        $params['auth-userid'] = $this->resellerId;
        $params['api-key'] = $this->apiKey;
        $params['auth-password'] = $this->apiKey; // LB uses same key for both
        
        $curl = curl_init();
        
        $curlOptions = [
            CURLOPT_URL => $method === 'GET' ? $url . '?' . http_build_query($params) : $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_USERAGENT => 'ZeeWay WHMCS Addon/1.0'
        ];
        
        if ($method === 'POST') {
            $curlOptions[CURLOPT_POST] = true;
            $curlOptions[CURLOPT_POSTFIELDS] = http_build_query($params);
        }
        
        curl_setopt_array($curl, $curlOptions);
        
        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        
        curl_close($curl);
        
        if ($error) {
            throw new \Exception('cURL Error: ' . $error);
        }
        
        if ($httpCode >= 400) {
            throw new \Exception('HTTP Error: ' . $httpCode);
        }
        
        $data = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception('Invalid JSON response: ' . json_last_error_msg());
        }
        
        return $data;
    }
    
    public function setApiKey($apiKey)
    {
        $this->apiKey = $apiKey;
    }
    
    public function setResellerId($resellerId)
    {
        $this->resellerId = $resellerId;
    }
    
    public function setTimeout($timeout)
    {
        $this->timeout = $timeout;
    }
}
