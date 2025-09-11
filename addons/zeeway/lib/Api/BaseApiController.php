<?php

namespace ZeeWay\Api;

use ZeeWay\Services\AclService;
use Exception;

/**
 * Base API Controller for ZeeWay REST API
 * 
 * Handles authentication, authorization, and standard response formatting
 */
abstract class BaseApiController
{
    protected $adminId;
    protected $isAuthenticated = false;
    protected $requestData = [];
    protected $method;
    protected $endpoint;
    
    public function __construct()
    {
        $this->method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $this->endpoint = $_GET['endpoint'] ?? '';
        $this->requestData = $this->parseRequestData();
        $this->authenticate();
    }
    
    /**
     * Parse request data from various sources
     */
    private function parseRequestData()
    {
        $data = [];
        
        // Parse JSON request body
        if ($this->method === 'POST' || $this->method === 'PUT' || $this->method === 'PATCH') {
            $input = file_get_contents('php://input');
            $jsonData = json_decode($input, true);
            if ($jsonData) {
                $data = array_merge($data, $jsonData);
            }
            
            // Also include POST data
            $data = array_merge($data, $_POST);
        }
        
        // Include GET parameters
        $data = array_merge($data, $_GET);
        
        return $data;
    }
    
    /**
     * Authenticate the API request
     */
    private function authenticate()
    {
        // Check if admin is logged into WHMCS
        if (!isset($_SESSION['adminid']) || empty($_SESSION['adminid'])) {
            $this->isAuthenticated = false;
            return;
        }
        
        $this->adminId = $_SESSION['adminid'];
        $this->isAuthenticated = true;
    }
    
    /**
     * Check if current admin has required permission
     */
    protected function requirePermission($permission)
    {
        if (!$this->isAuthenticated) {
            throw new Exception('Authentication required', 401);
        }
        
        try {
            \ZeeWay\Models\AclRole::requirePermission($permission);
        } catch (Exception $e) {
            throw new Exception('Permission denied: ' . $permission, 403);
        }
    }
    
    /**
     * Standard success response
     */
    protected function success($data = null, $message = null)
    {
        return $this->response([
            'success' => true,
            'message' => $message,
            'data' => $data
        ]);
    }
    
    /**
     * Standard error response
     */
    protected function error($message, $code = 400, $data = null)
    {
        http_response_code($code);
        return $this->response([
            'success' => false,
            'error' => $message,
            'data' => $data
        ]);
    }
    
    /**
     * Format and output response
     */
    protected function response($data)
    {
        header('Content-Type: application/json');
        echo json_encode($data, JSON_PRETTY_PRINT);
        exit;
    }
    
    /**
     * Validate required parameters
     */
    protected function validateRequired($fields)
    {
        $missing = [];
        foreach ($fields as $field) {
            if (!isset($this->requestData[$field]) || empty($this->requestData[$field])) {
                $missing[] = $field;
            }
        }
        
        if (!empty($missing)) {
            throw new Exception('Missing required fields: ' . implode(', ', $missing), 400);
        }
    }
    
    /**
     * Get request parameter with default value
     */
    protected function getParam($key, $default = null)
    {
        return $this->requestData[$key] ?? $default;
    }
    
    /**
     * Log API access for audit purposes
     */
    protected function logApiAccess($action, $resource = null)
    {
        if (function_exists('logActivity')) {
            $message = "ZeeWay API: {$this->method} {$this->endpoint}";
            if ($action) $message .= " - {$action}";
            if ($resource) $message .= " ({$resource})";
            $message .= " by admin {$this->adminId}";
            
            logActivity($message, 0);
        }
    }
    
    /**
     * Main dispatch method - must be implemented by subclasses
     */
    abstract public function dispatch();
    
    /**
     * Handle the API request with error handling
     */
    public function handle()
    {
        try {
            return $this->dispatch();
        } catch (Exception $e) {
            $this->logApiAccess('ERROR', $e->getMessage());
            return $this->error($e->getMessage(), $e->getCode() ?: 500);
        }
    }
}
