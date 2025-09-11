<?php

namespace ZeeWay\Api;

use ZeeWay\Api\Exception\LogicBoxesException;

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
            $response = $this->makeRequest('resellers/details.json');
            
            $latency = (microtime(true) - $startTime) * 1000;
            
            if (isset($response['status']) && $response['status'] === 'SUCCESS') {
                return [
                    'success' => true,
                    'latency_ms' => round($latency),
                    'message' => sprintf(
                        'Connection successful for %s (Reseller #%s)', 
                        $response['resellerdetails']['company'] ?? 'Unknown',
                        $response['resellerdetails']['resellerid'] ?? $this->resellerId
                    )
                ];
            }
            
            return [
                'success' => false,
                'latency_ms' => round($latency),
                'message' => $response['message'] ?? 'Invalid response from LogicBoxes API'
            ];
        } catch (\Exception $e) {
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
        $params = array_merge([
            'auth-userid' => $this->resellerId,
            'api-key' => $this->apiKey
        ], $params);
        
        $curl = curl_init();
        
        // Build URL for both GET and POST requests
        $fullUrl = $url . '?' . http_build_query($params);
        
        $curlOptions = [
            CURLOPT_URL => $fullUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'ZeeWay-WHMCS/' . (defined('ZEEWAY_VERSION') ? ZEEWAY_VERSION : '1.0'),
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Connection: close'
            ]
        ];
        
        if ($method === 'POST') {
            $curlOptions[CURLOPT_POST] = true;
        }
        
        curl_setopt_array($curl, $curlOptions);
        
        $startTime = microtime(true);
        $response = curl_exec($curl);
        $endTime = microtime(true);
        
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        $curlInfo = curl_getinfo($curl);
        
        curl_close($curl);
        
        // Log API request (if logging is enabled)
        if (function_exists('logActivity')) {
            logActivity(sprintf(
                'LogicBoxes API Request: [%s] %s (%.2fms, HTTP %d)',
                $method,
                $endpoint,
                ($endTime - $startTime) * 1000,
                $httpCode
            ));
        }
        
        if ($error) {
            throw LogicBoxesException::fromCurlError($error, $endpoint);
        }
        
        if ($httpCode >= 400) {
            throw LogicBoxesException::fromHttpError($httpCode, $response, $endpoint);
        }
        
        $data = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new LogicBoxesException(
                sprintf('Invalid JSON response: %s', json_last_error_msg()),
                0,
                'JSON_ERROR',
                substr($response, 0, 100),
                $endpoint
            );
        }
        
        // Check for API-level errors
        if (isset($data['status']) && $data['status'] === 'ERROR') {
            throw LogicBoxesException::fromApiResponse($data, $endpoint, $httpCode);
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
