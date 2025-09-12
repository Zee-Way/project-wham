<?php

namespace ZeeWay\Controllers\Admin;

use ZeeWay\Services\LicensingService;
use ZeeWay\Services\TemplateService;
use ZeeWay\Services\SecurityService;
use ZeeWay\Compat\WhmcsHelper;
use ZeeWay\Traits\HasPermissions;
use ZeeWay\Models\License;
use Exception;

class LicensingController
{
    use HasPermissions;
    
    private $licensingService;
    private $templateService;
    private $securityService;
    private $whmcsHelper;
    
    public function __construct()
    {
        $this->licensingService = new LicensingService();
        $this->templateService = new TemplateService();
        $this->securityService = new SecurityService();
        $this->whmcsHelper = WhmcsHelper::getInstance();
    }
    
    /**
     * Main licensing dashboard
     */
    public function index()
    {
        $this->requirePermission('zeeway.viewLicenses');
        
        try {
            // Get licensing status summary
            $licenses = License::getLicenseStatusSummary();
            
            // Get server information
            $serverInfo = $this->getServerInformation();
            
            // Check if license bypass is active
            $bypassActive = $this->licensingService->isLicenseBypassActive();
            
            // Get validation statistics
            $validationStats = $this->getValidationStatistics($licenses);
            
            $templateData = [
                'title' => 'License Management',
                'licenses' => $licenses,
                'server_info' => $serverInfo,
                'bypass_active' => $bypassActive,
                'validation_stats' => $validationStats,
                'can_manage' => $this->hasPermission('zeeway.manageLicenses'),
                'validation_endpoint' => LicensingService::VALIDATION_ENDPOINT,
                'cssPath' => '../modules/addons/zeeway/assets/css/admin-licensing.css',
                'jsPath' => '../modules/addons/zeeway/assets/js/admin-licensing.js'
            ];
            
            return $this->templateService->render('admin/licensing/index', $templateData);
            
        } catch (Exception $e) {
            error_log('ZeeWay Licensing Controller Error: ' . $e->getMessage());
            return $this->templateService->renderError('Failed to load licensing dashboard: ' . $e->getMessage());
        }
    }
    
    /**
     * Handle AJAX validation requests
     */
    public function validateService()
    {
        $this->requirePermission('zeeway.manageLicenses');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonError('POST method required');
        }
        
        $serviceType = $_POST['service_type'] ?? null;
        
        if (!$serviceType) {
            return $this->jsonError('Service type required');
        }
        
        try {
            $result = $this->licensingService->validateServiceLicense($serviceType);
            
            // Get updated license information
            $license = License::forServiceType($serviceType);
            $licenseData = null;
            
            if ($license) {
                $licenseData = [
                    'service_type' => $license->service_type,
                    'license_code' => $license->license_code,
                    'status' => $license->status,
                    'is_valid' => $license->isValid(),
                    'last_validated' => $license->last_validated_at,
                    'grace_expires' => $license->grace_expires_at,
                    'validation_failures' => $license->validation_failures,
                    'bound_ip' => $license->bound_ip,
                    'last_validation_response' => $license->last_validation_response
                ];
            }
            
            return $this->jsonSuccess('Validation completed', [
                'validation_result' => $result,
                'license_data' => $licenseData
            ]);
            
        } catch (Exception $e) {
            return $this->jsonError('Validation failed: ' . $e->getMessage());
        }
    }
    
    /**
     * Validate all licenses
     */
    public function validateAll()
    {
        $this->requirePermission('zeeway.manageLicenses');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonError('POST method required');
        }
        
        try {
            $results = $this->licensingService->validatePendingLicenses();
            
            // Get updated licensing summary
            $licenses = License::getLicenseStatusSummary();
            
            return $this->jsonSuccess('All validations completed', [
                'validation_results' => $results,
                'updated_licenses' => $licenses
            ]);
            
        } catch (Exception $e) {
            return $this->jsonError('Validation failed: ' . $e->getMessage());
        }
    }
    
    /**
     * Get licensing configuration information
     */
    public function getConfiguration()
    {
        $this->requirePermission('zeeway.viewLicenses');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            return $this->jsonError('GET method required');
        }
        
        try {
            $config = [
                'server_ip' => $this->getCurrentServerIP(),
                'validation_endpoint' => LicensingService::VALIDATION_ENDPOINT,
                'bypass_active' => $this->licensingService->isLicenseBypassActive(),
                'environment' => $this->getEnvironmentInfo(),
                'licensing_status' => $this->licensingService->validateConfiguration()
            ];
            
            return $this->jsonSuccess('Configuration retrieved', $config);
            
        } catch (Exception $e) {
            return $this->jsonError('Failed to get configuration: ' . $e->getMessage());
        }
    }
    
    /**
     * Get server information for display
     */
    private function getServerInformation()
    {
        return [
            'server_ip' => $this->getCurrentServerIP(),
            'hostname' => gethostname(),
            'environment' => $this->getEnvironmentInfo(),
            'php_version' => PHP_VERSION,
            'server_time' => date('Y-m-d H:i:s T')
        ];
    }
    
    /**
     * Get current server IP address
     */
    private function getCurrentServerIP()
    {
        // Use same logic as License model
        $ipServices = [
            'https://api.ipify.org',
            'https://ipv4.icanhazip.com',
            'https://checkip.amazonaws.com'
        ];
        
        foreach ($ipServices as $service) {
            try {
                $context = stream_context_create([
                    'http' => [
                        'timeout' => 5,
                        'method' => 'GET'
                    ]
                ]);
                
                $ip = file_get_contents($service, false, $context);
                if ($ip && filter_var(trim($ip), FILTER_VALIDATE_IP)) {
                    return trim($ip);
                }
            } catch (Exception $e) {
                continue;
            }
        }
        
        return $_SERVER['SERVER_ADDR'] ?? '127.0.0.1';
    }
    
    /**
     * Detect environment information
     */
    private function getEnvironmentInfo()
    {
        $host = $_SERVER['HTTP_HOST'] ?? gethostname();
        
        $isDevelopment = (
            defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE ||
            strpos($host, 'localhost') !== false ||
            strpos($host, '127.0.0.1') !== false ||
            strpos($host, '.local') !== false ||
            strpos($host, '.dev') !== false ||
            strpos($host, '.test') !== false
        );
        
        return [
            'host' => $host,
            'is_development' => $isDevelopment,
            'type' => $isDevelopment ? 'Development' : 'Production'
        ];
    }
    
    /**
     * Calculate validation statistics
     */
    private function getValidationStatistics($licenses)
    {
        $stats = [
            'total' => count($licenses),
            'valid' => 0,
            'grace' => 0,
            'invalid' => 0,
            'never_validated' => 0,
            'needs_validation' => 0
        ];
        
        foreach ($licenses as $license) {
            if ($license['is_valid']) {
                $stats['valid']++;
            } elseif ($license['status'] === 'grace') {
                $stats['grace']++;
            } else {
                $stats['invalid']++;
            }
            
            if (empty($license['last_validated'])) {
                $stats['never_validated']++;
            }
        }
        
        return $stats;
    }
    
    /**
     * Return JSON success response
     */
    private function jsonSuccess($message, $data = [])
    {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data
        ]);
        exit;
    }
    
    /**
     * Return JSON error response
     */
    private function jsonError($message, $code = 400)
    {
        header('Content-Type: application/json');
        http_response_code($code);
        echo json_encode([
            'success' => false,
            'message' => $message
        ]);
        exit;
    }
}
