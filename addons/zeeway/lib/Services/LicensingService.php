<?php

namespace ZeeWay\Services;

use ZeeWay\Models\License;
use ZeeWay\Models\AclRole;

/**
 * LicensingService - Manages Zee-Way license validation and enforcement
 */
class LicensingService
{
    const VALIDATION_ENDPOINT = 'https://www.zee-way.com/licensecheck.php';

    /**
     * Check if license bypass is active
     */
    private function isDevelopmentBypassActive()
    {
        $bypassFile = dirname(__DIR__, 2) . '/.zeeway_license_bypass';
        
        if (!file_exists($bypassFile)) {
            return false;
        }
        
        $content = trim(file_get_contents($bypassFile));
        $today = date('Y-m-d');
        
        // File must contain today's date for security
        if ($content !== $today) {
            return false;
        }
        
        // Log bypass activation
        if (function_exists('logActivity')) {
            logActivity("ZeeWay License Bypass: License bypass active for " . ($_SERVER['HTTP_HOST'] ?? 'CLI'));
        }
        
        return true;
    }

    /**
     * Check if the parent WHAM module is licensed
     */
    public function isWhamLicensed()
    {
        if ($this->isDevelopmentBypassActive()) {
            return true;
        }
        
        return License::isWhamLicenseValid();
    }

    /**
     * Check if a specific service type is licensed
     */
    public function isServiceLicensed($serviceType)
    {
        if ($this->isDevelopmentBypassActive()) {
            return true;
        }
        
        return License::isServiceLicensed($serviceType);
    }

    /**
     * Validate all licenses that need checking
     */
    public function validatePendingLicenses()
    {
        // If bypass is active, return empty results (no validation needed)
        if ($this->isDevelopmentBypassActive()) {
            return [];
        }
        
        $licenses = License::getLicensesNeedingValidation();
        $results = [];
        
        foreach ($licenses as $license) {
            $result = $license->validateWithZeeWay();
            $results[] = [
                'service_type' => $license->service_type,
                'license_code' => $license->license_code,
                'result' => $result
            ];
        }
        
        return $results;
    }

    /**
     * Force validation of a specific service license
     */
    public function validateServiceLicense($serviceType)
    {
        AclRole::requirePermission('zeeway.manageLicenses');
        
        // If bypass is active, return success without validation
        if ($this->isDevelopmentBypassActive()) {
            return [
                'success' => true,
                'message' => 'License bypass active - validation skipped',
                'status' => 'bypass'
            ];
        }
        
        $license = License::getOrCreate($serviceType);
        return $license->validateWithZeeWay();
    }

    /**
     * Check if license bypass is currently active (public method for admin interface)
     */
    public function isLicenseBypassActive()
    {
        return $this->isDevelopmentBypassActive();
    }

    /**
     * Get licensing status for admin dashboard
     */
    public function getLicenseStatusForAdmin()
    {
        AclRole::requirePermission('zeeway.viewLicenses');
        
        return License::getLicenseStatusSummary();
    }

    /**
     * Check if licenses are properly configured for operation
     */
    public function validateConfiguration()
    {
        $issues = [];
        
        // WHAM license is required for all operations
        if (!$this->isWhamLicensed()) {
            $issues[] = 'Parent WHAM license is not valid - all functionality disabled';
        }
        
        // Check service-specific licenses
        $serviceTypes = ['wp', 'dedicated', 'vps', 'domain'];
        foreach ($serviceTypes as $serviceType) {
            if (!$this->isServiceLicensed($serviceType)) {
                $issues[] = "Service '{$serviceType}' is not licensed";
            }
        }
        
        return $issues;
    }

    /**
     * Get license enforcement message for unlicensed features
     */
    public function getLicenseEnforcementMessage($serviceType)
    {
        $licenseCode = License::LICENSE_CODES[$serviceType] ?? 'ZW-' . strtoupper($serviceType);
        
        return "This feature requires a valid {$licenseCode} license. " .
               "Please contact Zee-Way to obtain licensing for your server IP address.";
    }

    /**
     * Generate licensing report for support purposes
     */
    public function generateLicensingReport()
    {
        AclRole::requirePermission('zeeway.viewLicenses');
        
        $summary = $this->getLicenseStatusForAdmin();
        
        $report = [
            'server_ip' => $this->getCurrentServerIP(),
            'validation_endpoint' => self::VALIDATION_ENDPOINT,
            'check_time' => date('Y-m-d H:i:s'),
            'licenses' => $summary,
            'configuration_issues' => $this->validateConfiguration()
        ];
        
        return $report;
    }

    /**
     * Test connection to Zee-Way licensing server
     */
    public function testLicensingConnection()
    {
        AclRole::requirePermission('zeeway.manageLicenses');
        
        try {
            $testData = [
                'ip' => $this->getCurrentServerIP(),
                'test_connection' => 1
            ];
            
            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => 'Content-Type: application/x-www-form-urlencoded',
                    'content' => http_build_query($testData),
                    'timeout' => 10
                ]
            ]);
            
            $response = file_get_contents(self::VALIDATION_ENDPOINT, false, $context);
            
            if ($response === false) {
                return [
                    'success' => false,
                    'message' => 'Failed to connect to Zee-Way licensing server'
                ];
            }
            
            return [
                'success' => true,
                'message' => 'Successfully connected to Zee-Way licensing server',
                'response' => $response
            ];
            
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Connection test failed: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get current server IP address
     */
    private function getCurrentServerIP()
    {
        // Try multiple services to get external IP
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
            } catch (\Exception $e) {
                continue;
            }
        }
        
        // Fallback to server IP detection
        return $_SERVER['SERVER_ADDR'] ?? '127.0.0.1';
    }

    /**
     * Check if licensing enforcement should be bypassed
     */
    public function shouldBypassLicensing()
    {
        // Check if licensing bypass is enabled
        $bypassFile = dirname(dirname(dirname(__DIR__))) . '/.zeeway_license_bypass';
        
        if (file_exists($bypassFile)) {
            $content = trim(file_get_contents($bypassFile));
            
            // Only bypass if file contains current date (must be renewed daily)
            if ($content === date('Y-m-d')) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Enforce licensing for a service (call at start of critical operations)
     */
    public function enforceLicense($serviceType, $throwException = true)
    {
        // Check bypass first
        if ($this->shouldBypassLicensing()) {
            return true;
        }
        
        // Check if service is licensed
        if ($this->isServiceLicensed($serviceType)) {
            return true;
        }
        
        $message = $this->getLicenseEnforcementMessage($serviceType);
        
        if ($throwException) {
            throw new \Exception($message);
        }
        
        return false;
    }

    // Legacy compatibility methods (keep for backward compatibility)
    
    /**
     * @deprecated - kept for backward compatibility
     */
    public static function isSodiumAvailable(): bool
    {
        return extension_loaded('sodium');
    }

    /**
     * @deprecated - kept for backward compatibility  
     */
    public static function isLicensingEnabled(): bool
    {
        return true;
    }

    /**
     * @deprecated - kept for backward compatibility
     */
    public static function validateLicensingRequirements(): array
    {
        if (!self::isSodiumAvailable()) {
            return [
                'valid' => false,
                'message' => 'The php-sodium extension is required for encryption but is not loaded.'
            ];
        }

        return [
            'valid' => true,
            'message' => 'All licensing requirements are met.'
        ];
    }

    /**
     * Get system requirements report for addon activation
     */
    public static function getSystemRequirementsReport(): array
    {
        $requirements = [
            'requirements_met' => true,
            'sodium_loaded' => self::isSodiumAvailable(),
            'php_version' => PHP_VERSION,
            'php_version_supported' => version_compare(PHP_VERSION, '7.4.0', '>='),
            'issues' => []
        ];

        // Check sodium extension
        if (!$requirements['sodium_loaded']) {
            $requirements['requirements_met'] = false;
            $requirements['issues'][] = 'php-sodium extension is required for encryption but is not loaded';
        }

        // Check PHP version
        if (!$requirements['php_version_supported']) {
            $requirements['requirements_met'] = false;
            $requirements['issues'][] = 'PHP 7.4.0 or higher is required (current: ' . PHP_VERSION . ')';
        }

        // Check if WHMCS database is accessible
        try {
            if (class_exists('WHMCS\Database\Capsule')) {
                \WHMCS\Database\Capsule::connection()->getPdo();
                $requirements['database_accessible'] = true;
            } else {
                $requirements['database_accessible'] = false;
                $requirements['requirements_met'] = false;
                $requirements['issues'][] = 'WHMCS database connection not available';
            }
        } catch (\Exception $e) {
            $requirements['database_accessible'] = false;
            $requirements['requirements_met'] = false;
            $requirements['issues'][] = 'Database connection error: ' . $e->getMessage();
        }

        return $requirements;
    }
}
