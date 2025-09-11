<?php

namespace ZeeWay\Api;

use Exception;

/**
 * API Router for ZeeWay REST endpoints
 * 
 * Routes API requests to appropriate controllers
 */
class ApiRouter
{
    private $routes = [];
    private $basePath;
    
    public function __construct($basePath = '/api/v1')
    {
        $this->basePath = $basePath;
        $this->registerRoutes();
    }
    
    /**
     * Register all API routes
     */
    private function registerRoutes()
    {
        // Accounts API
        $this->register('GET', '/accounts', 'AccountsApiController', 'index');
        $this->register('POST', '/accounts', 'AccountsApiController', 'create');
        $this->register('GET', '/accounts/{id}', 'AccountsApiController', 'show');
        $this->register('PUT', '/accounts/{id}', 'AccountsApiController', 'update');
        $this->register('DELETE', '/accounts/{id}', 'AccountsApiController', 'delete');
        $this->register('POST', '/accounts/{id}/test', 'AccountsApiController', 'testConnection');
        $this->register('PUT', '/accounts/{id}/egress-ip', 'AccountsApiController', 'updateEgressIP');
        $this->register('GET', '/accounts/by-group/{group}', 'AccountsApiController', 'getByProductGroup');
        $this->register('GET', '/accounts/connectivity-stats', 'AccountsApiController', 'getConnectivityStats');
        
        // Pricing API
        $this->register('GET', '/pricing/rules', 'PricingApiController', 'getRules');
        $this->register('POST', '/pricing/rules', 'PricingApiController', 'createRule');
        $this->register('GET', '/pricing/rules/{id}', 'PricingApiController', 'getRule');
        $this->register('PUT', '/pricing/rules/{id}', 'PricingApiController', 'updateRule');
        $this->register('DELETE', '/pricing/rules/{id}', 'PricingApiController', 'deleteRule');
        $this->register('POST', '/pricing/simulate', 'PricingApiController', 'simulate');
        $this->register('POST', '/pricing/apply', 'PricingApiController', 'apply');
        $this->register('GET', '/pricing/audit', 'PricingApiController', 'getAuditLog');
        $this->register('GET', '/pricing/export/{simulation_id}', 'PricingApiController', 'exportSimulation');
        
        // Health Monitoring API
        $this->register('GET', '/health/checks', 'HealthApiController', 'getChecks');
        $this->register('POST', '/health/checks', 'HealthApiController', 'runCheck');
        $this->register('GET', '/health/summary', 'HealthApiController', 'getSummary');
        $this->register('GET', '/health/sla', 'HealthApiController', 'getSlaStatus');
        
        // WordPress API
        $this->register('GET', '/wordpress/connections', 'WordPressApiController', 'getConnections');
        $this->register('POST', '/wordpress/connections', 'WordPressApiController', 'createConnection');
        $this->register('GET', '/wordpress/connections/{id}', 'WordPressApiController', 'getConnection');
        $this->register('PUT', '/wordpress/connections/{id}', 'WordPressApiController', 'updateConnection');
        $this->register('DELETE', '/wordpress/connections/{id}', 'WordPressApiController', 'deleteConnection');
        $this->register('GET', '/wordpress/connections/{id}/metrics', 'WordPressApiController', 'getMetrics');
        $this->register('GET', '/wordpress/connections/{id}/events', 'WordPressApiController', 'getEvents');
        
        // Backup API
        $this->register('GET', '/backups/status', 'BackupApiController', 'getStatus');
        $this->register('POST', '/backups/check', 'BackupApiController', 'checkStatus');
        $this->register('GET', '/backups/providers', 'BackupApiController', 'getProviders');
        
        // Snippets API
        $this->register('GET', '/snippets', 'SnippetsApiController', 'index');
        $this->register('POST', '/snippets', 'SnippetsApiController', 'create');
        $this->register('GET', '/snippets/{id}', 'SnippetsApiController', 'show');
        $this->register('PUT', '/snippets/{id}', 'SnippetsApiController', 'update');
        $this->register('DELETE', '/snippets/{id}', 'SnippetsApiController', 'delete');
        $this->register('POST', '/snippets/{id}/render', 'SnippetsApiController', 'render');
        
        // Secrets API
        $this->register('GET', '/secrets', 'SecretsApiController', 'index');
        $this->register('POST', '/secrets', 'SecretsApiController', 'create');
        $this->register('GET', '/secrets/{id}', 'SecretsApiController', 'show');
        $this->register('PUT', '/secrets/{id}', 'SecretsApiController', 'update');
        $this->register('DELETE', '/secrets/{id}', 'SecretsApiController', 'delete');
        $this->register('POST', '/secrets/{id}/rotate', 'SecretsApiController', 'rotate');
        
        // Settings API
        $this->register('GET', '/settings', 'SettingsApiController', 'index');
        $this->register('PUT', '/settings', 'SettingsApiController', 'update');
        $this->register('GET', '/settings/{category}', 'SettingsApiController', 'getCategory');
        
        // ACL API
        $this->register('GET', '/acl/permissions', 'AclApiController', 'getPermissions');
        $this->register('GET', '/acl/roles', 'AclApiController', 'getRoles');
        $this->register('POST', '/acl/grant', 'AclApiController', 'grantPermission');
        $this->register('POST', '/acl/revoke', 'AclApiController', 'revokePermission');
        $this->register('GET', '/acl/audit', 'AclApiController', 'getAuditLog');
        
        // API Documentation
        $this->register('GET', '/docs', 'ApiDocsController', 'getDocumentation');
        $this->register('GET', '/', 'ApiDocsController', 'getDocumentation'); // Default route
    }
    
    /**
     * Register a route
     */
    private function register($method, $path, $controller, $action)
    {
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'controller' => $controller,
            'action' => $action,
            'pattern' => $this->pathToRegex($path)
        ];
    }
    
    /**
     * Convert path with parameters to regex pattern
     */
    private function pathToRegex($path)
    {
        // Convert {id} to named capture groups
        $pattern = preg_replace('/\{([^}]+)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }
    
    /**
     * Route the current request
     */
    public function route()
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $path = $this->getRequestPath();
        
        foreach ($this->routes as $route) {
            if ($route['method'] === $method && preg_match($route['pattern'], $path, $matches)) {
                // Extract path parameters
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                
                return $this->dispatch($route['controller'], $route['action'], $params);
            }
        }
        
        throw new Exception('Route not found', 404);
    }
    
    /**
     * Get the request path
     */
    private function getRequestPath()
    {
        $endpoint = $_GET['endpoint'] ?? '';
        
        // Remove API version prefix if present
        $endpoint = preg_replace('#^/?v1/?#', '', $endpoint);
        
        // Ensure leading slash
        if (!empty($endpoint) && $endpoint[0] !== '/') {
            $endpoint = '/' . $endpoint;
        }
        
        return $endpoint ?: '/';
    }
    
    /**
     * Dispatch to controller
     */
    private function dispatch($controllerName, $action, $params = [])
    {
        $controllerClass = "ZeeWay\\Api\\{$controllerName}";
        
        if (!class_exists($controllerClass)) {
            throw new Exception("Controller {$controllerName} not found", 500);
        }
        
        $controller = new $controllerClass();
        
        if (!method_exists($controller, $action)) {
            throw new Exception("Action {$action} not found in {$controllerName}", 500);
        }
        
        // Add path parameters to request data
        foreach ($params as $key => $value) {
            $_GET[$key] = $value;
        }
        
        return $controller->handle();
    }
    
    /**
     * Get all registered routes (for documentation)
     */
    public function getRoutes()
    {
        return array_map(function($route) {
            return [
                'method' => $route['method'],
                'path' => $route['path'],
                'controller' => $route['controller'],
                'action' => $route['action']
            ];
        }, $this->routes);
    }
}
