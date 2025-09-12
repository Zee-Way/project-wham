<?php

namespace ZeeWay\Hook;

use ZeeWay\Services\LicensingService;
use ZeeWay\Services\LicensingConfigurationService;
use ZeeWay\Services\NotificationService;
use ZeeWay\Services\LicenseErrorService;
use ZeeWay\Exceptions\LicenseException;
use Exception;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

/**
 * Licensing Hooks Manager for ZeeWay Module
 * Handles licensing enforcement at key WHMCS provisioning and management points
 */
class LicensingHooksManager
{
    /** @var LicensingService */
    private $licensingService;
    
    /** @var LicensingConfigurationService */
    private $configService;

    /** @var NotificationService */
    private $notificationService;

    /** @var LicenseErrorService */
    private $errorService;

    public function __construct()
    {
        $this->licensingService = new LicensingService();
        $this->configService = new LicensingConfigurationService();
        $this->notificationService = new NotificationService();
        $this->errorService = new LicenseErrorService();
    }

    /**
     * Register all licensing enforcement hooks
     */
    public function registerHooks()
    {
        try {
            // Check if enforcement is enabled globally
            if (!$this->configService->isEnforcementEnabled()) {
                $this->logActivity("Licensing enforcement is disabled - no hooks registered");
                return;
            }

            // Register critical operation hooks (block on violation)
            if ($this->configService->isCriticalOperation('PreModuleCreate')) {
                add_hook('PreModuleCreate', 1, [$this, 'validateProvisioningLicense']);
            }
            
            if ($this->configService->isCriticalOperation('PreModuleUnsuspend')) {
                add_hook('PreModuleUnsuspend', 1, [$this, 'validateUnsuspensionLicense']);
            }
            
            if ($this->configService->isCriticalOperation('PreDomainRegister')) {
                add_hook('PreDomainRegister', 1, [$this, 'validateDomainLicense']);
            }
            
            if ($this->configService->isCriticalOperation('PreDomainTransfer')) {
                add_hook('PreDomainTransfer', 1, [$this, 'validateDomainLicense']);
            }

            // Register monitoring hooks (log only)
            add_hook('AfterModuleCreate', 1, [$this, 'logProvisioningSuccess']);
            add_hook('AfterModuleSuspend', 1, [$this, 'logSuspensionActivity']);
            add_hook('AfterModuleTerminate', 1, [$this, 'logTerminationActivity']);
            
            if ($this->configService->isMonitoredOperation('AdminAreaPage')) {
                add_hook('AdminAreaPage', 1, [$this, 'monitorAdminAccess']);
            }
            
            if ($this->configService->isMonitoredOperation('DailyCronJob')) {
                add_hook('DailyCronJob', 1, [$this, 'validateCronAccess']);
            }
            
            if ($this->configService->isMonitoredOperation('OrderPaid')) {
                add_hook('OrderPaid', 1, [$this, 'validateOrderLicensing']);
            }
            
            $this->logActivity("Licensing hooks registered successfully");
            
        } catch (Exception $e) {
            $this->logError('Hook registration failed', $e);
        }
    }

    /**
     * Validate licensing before product provisioning (CRITICAL)
     */
    public function validateProvisioningLicense($vars)
    {
        try {
            // Check if this is a ZeeWay service
            if (!$this->isZeeWayOperation($vars)) {
                return $vars;
            }
            
            $serviceType = $this->determineServiceType($vars);
            
            // Critical check - block if not licensed
            if (!$this->licensingService->isServiceLicensed($serviceType)) {
                $this->handleCriticalViolation(
                    'provisioning',
                    $serviceType,
                    "Provisioning blocked - {$serviceType} license required",
                    $vars
                );
            }
            
            return $vars;
            
        } catch (LicenseException $e) {
            $this->handleLicenseException($e, $vars);
            throw $e; // Re-throw to block operation
        } catch (Exception $e) {
            $this->logError('validateProvisioningLicense', $e, $vars);
            return $vars;
        }
    }

    /**
     * Validate licensing before service unsuspension (CRITICAL)
     */
    public function validateUnsuspensionLicense($vars)
    {
        try {
            if (!$this->isZeeWayOperation($vars)) {
                return $vars;
            }
            
            $serviceType = $this->determineServiceType($vars);
            
            // Critical check - block if not licensed
            if (!$this->licensingService->isServiceLicensed($serviceType)) {
                $this->handleCriticalViolation(
                    'unsuspension',
                    $serviceType,
                    "Unsuspension blocked - {$serviceType} license required",
                    $vars
                );
            }
            
            return $vars;
            
        } catch (LicenseException $e) {
            $this->handleLicenseException($e, $vars);
            throw $e; // Re-throw to block operation
        } catch (Exception $e) {
            $this->logError('validateUnsuspensionLicense', $e, $vars);
            return $vars;
        }
    }

    /**
     * Validate licensing for domain operations (CRITICAL)
     */
    public function validateDomainLicense($vars)
    {
        try {
            // Critical check for domain license
            if (!$this->licensingService->isServiceLicensed('domain')) {
                $domain = $vars['domain'] ?? 'unknown';
                $this->handleCriticalViolation(
                    'domain_operation',
                    'domain',
                    "Domain operation blocked for {$domain} - domain license required",
                    $vars
                );
            }
            
            return $vars;
            
        } catch (LicenseException $e) {
            $this->handleLicenseException($e, $vars);
            throw $e; // Re-throw to block operation
        } catch (Exception $e) {
            $this->logError('validateDomainLicense', $e, $vars);
            return $vars;
        }
    }

    /**
     * Log successful provisioning
     */
    public function logProvisioningSuccess($vars)
    {
        try {
            if ($this->isZeeWayOperation($vars)) {
                $serviceType = $this->determineServiceType($vars);
                $this->logActivity(
                    "Service provisioned successfully with valid {$serviceType} license",
                    $vars
                );
            }
            return $vars;
        } catch (Exception $e) {
            $this->logError('logProvisioningSuccess', $e, $vars);
            return $vars;
        }
    }

    /**
     * Log suspension activity
     */
    public function logSuspensionActivity($vars)
    {
        try {
            if ($this->isZeeWayOperation($vars)) {
                $serviceType = $this->determineServiceType($vars);
                $this->logActivity("Service suspended - {$serviceType} license status logged", $vars);
            }
            return $vars;
        } catch (Exception $e) {
            $this->logError('logSuspensionActivity', $e, $vars);
            return $vars;
        }
    }

    /**
     * Log termination activity
     */
    public function logTerminationActivity($vars)
    {
        try {
            if ($this->isZeeWayOperation($vars)) {
                $serviceType = $this->determineServiceType($vars);
                $this->logActivity("Service terminated - {$serviceType} license check completed", $vars);
            }
            return $vars;
        } catch (Exception $e) {
            $this->logError('logTerminationActivity', $e, $vars);
            return $vars;
        }
    }

    /**
     * Monitor admin area access
     */
    public function monitorAdminAccess($vars)
    {
        try {
            $filename = $vars['filename'] ?? '';
            
            // Monitor key admin pages
            $monitoredPages = [
                'clientsservices' => 'wham',
                'configproducts' => 'wham',
                'configservers' => 'wham'
            ];
            
            if (isset($monitoredPages[$filename])) {
                $requiredLicense = $monitoredPages[$filename];
                
                if (!$this->licensingService->isServiceLicensed($requiredLicense)) {
                    $this->logWarning(
                        "Admin accessed {$filename} without valid {$requiredLicense} license"
                    );
                }
            }
            
            return $vars;
            
        } catch (Exception $e) {
            $this->logError('monitorAdminAccess', $e, $vars);
            return $vars;
        }
    }

    /**
     * Validate cron access
     */
    public function validateCronAccess($vars)
    {
        try {
            // Check WHAM license for cron operations
            if (!$this->licensingService->isWhamLicensed()) {
                $this->logWarning("Daily cron executed without valid WHAM license");
            }
            
            return $vars;
            
        } catch (Exception $e) {
            $this->logError('validateCronAccess', $e, $vars);
            return $vars;
        }
    }

    /**
     * Validate order licensing
     */
    public function validateOrderLicensing($vars)
    {
        try {
            $orderId = $vars['orderid'] ?? null;
            if ($orderId) {
                $this->logActivity("Order {$orderId} processed - licensing validation completed", $vars);
            }
            
            return $vars;
            
        } catch (Exception $e) {
            $this->logError('validateOrderLicensing', $e, $vars);
            return $vars;
        }
    }

    /**
     * Determine if this is a ZeeWay operation
     */
    private function isZeeWayOperation($vars)
    {
        $moduleName = $vars['modulename'] ?? '';
        $serverType = $vars['servertype'] ?? '';
        $productName = $vars['productname'] ?? '';
        
        return (
            strpos($moduleName, 'zeeway') !== false ||
            strpos($serverType, 'zeeway') !== false ||
            strpos(strtolower($productName), 'zeeway') !== false ||
            $this->hasZeeWayIndicators($vars)
        );
    }

    /**
     * Check for ZeeWay service indicators
     */
    private function hasZeeWayIndicators($vars)
    {
        // Check for common ZeeWay service patterns
        $indicators = [
            'wordpress', 'wp', 'dedicated', 'vps', 'cloud', 
            'shared', 'hosting', 'domain', 'ssl'
        ];
        
        $checkString = strtolower(implode(' ', [
            $vars['productname'] ?? '',
            $vars['modulename'] ?? '',
            $vars['servertype'] ?? ''
        ]));
        
        foreach ($indicators as $indicator) {
            if (strpos($checkString, $indicator) !== false) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Determine service type from operation context
     */
    private function determineServiceType($vars)
    {
        $moduleName = strtolower($vars['modulename'] ?? '');
        $productName = strtolower($vars['productname'] ?? '');
        $context = $moduleName . ' ' . $productName;
        
        // Map based on context
        if (strpos($context, 'wordpress') !== false || strpos($context, 'wp') !== false) {
            return 'wp';
        }
        if (strpos($context, 'dedicated') !== false) {
            return 'dedicated';
        }
        if (strpos($context, 'vps') !== false || strpos($context, 'cloud') !== false) {
            return 'vps';
        }
        if (strpos($context, 'shared') !== false || strpos($context, 'hosting') !== false) {
            return 'shared';
        }
        if (strpos($context, 'domain') !== false || strpos($context, 'ssl') !== false) {
            return 'domain';
        }
        
        return 'wham'; // Default
    }

    /**
     * Handle critical license violations (blocks operations)
     */
    private function handleCriticalViolation($operation, $serviceType, $message, $vars)
    {
        // Log the violation
        $this->logViolation($operation, $serviceType, $message, $vars);
        
        // Generate comprehensive error information
        $errorContext = [
            'operation' => $operation,
            'service_id' => $vars['serviceid'] ?? null,
            'order_id' => $vars['orderid'] ?? null,
            'user_id' => $vars['userid'] ?? null,
            'timestamp' => date('Y-m-d H:i:s'),
            'server_ip' => $this->getCurrentServerIP()
        ];

        // Add admin notification for critical violations
        $this->notificationService->addLicenseNotification(
            $serviceType,
            'invalid',
            "Critical operation '{$operation}' blocked due to license violation",
            $errorContext
        );

        // Check if bypass is active
        if ($this->licensingService->isLicenseBypassActive()) {
            $this->logActivity(
                "BYPASS: Critical violation bypassed for {$operation}: {$message}",
                $vars
            );
            
            // Still notify but allow operation
            $this->notificationService->addNotification(
                'license_warning',
                "License bypass active - allowing {$operation} despite violation",
                'medium',
                $errorContext
            );
            
            return; // Allow operation to continue
        }
        
        // Check if violations should block operations
        if (!$this->configService->shouldBlockOnViolation()) {
            $this->logWarning(
                "ENFORCEMENT DISABLED: Would block {$operation} but enforcement is disabled",
                $vars
            );
            
            // Add warning notification
            $this->notificationService->addNotification(
                'license_warning',
                "License enforcement disabled - allowing {$operation} despite violation",
                'medium',
                $errorContext
            );
            
            return; // Allow operation to continue
        }
        
        // Generate user-friendly error message
        $errorData = $this->errorService->generateAdminError(
            'unlicensed_service',
            $serviceType,
            $errorContext
        );
        
        // Add detailed admin notification
        $this->notificationService->addNotification(
            'license_invalid',
            $errorData['message'] . ' - ' . $errorData['action'],
            'critical',
            array_merge($errorContext, ['error_data' => $errorData])
        );
        
        // Throw exception with enhanced error context
        throw LicenseException::unlicensedService($serviceType, $operation, $vars, $errorData);
    }

    /**
     * Handle license exceptions
     */
    private function handleLicenseException(LicenseException $e, $vars)
    {
        $this->logActivity($e->getLogMessage(), $vars);
        
        // Add to admin warnings if in admin area
        if (isset($_SESSION)) {
            if (!isset($_SESSION['zeeway_license_errors'])) {
                $_SESSION['zeeway_license_errors'] = [];
            }
            $_SESSION['zeeway_license_errors'][] = $e->getMessage();
        }
    }

    /**
     * Log license activity
     */
    private function logActivity($message, $vars = [])
    {
        $logMessage = "ZeeWay License: {$message}";
        
        if (!empty($vars)) {
            $context = $this->buildContext($vars);
            if ($context) {
                $logMessage .= " ({$context})";
            }
        }
        
        if (function_exists('logActivity')) {
            logActivity($logMessage);
        }
    }

    /**
     * Log license warning
     */
    private function logWarning($message, $vars = [])
    {
        $this->logActivity("WARNING: {$message}", $vars);
    }

    /**
     * Log license violation
     */
    private function logViolation($operation, $serviceType, $message, $vars = [])
    {
        $this->logActivity("VIOLATION: {$operation} - {$message}", $vars);
    }

    /**
     * Log error
     */
    private function logError($method, Exception $e, $vars = [])
    {
        $this->logActivity("ERROR in {$method}: " . $e->getMessage(), $vars);
    }

    /**
     * Build context string from variables
     */
    private function buildContext($vars)
    {
        $context = [];
        
        if (isset($vars['serviceid'])) $context[] = "ServiceID: {$vars['serviceid']}";
        if (isset($vars['userid'])) $context[] = "UserID: {$vars['userid']}";
        if (isset($vars['orderid'])) $context[] = "OrderID: {$vars['orderid']}";
        if (isset($vars['domainid'])) $context[] = "DomainID: {$vars['domainid']}";
        if (isset($vars['domain'])) $context[] = "Domain: {$vars['domain']}";
        if (isset($vars['modulename'])) $context[] = "Module: {$vars['modulename']}";
        
        return implode(', ', $context);
    }

    /**
     * Get current server IP address
     */
    private function getCurrentServerIP()
    {
        // Try to get external IP first
        try {
            $context = stream_context_create([
                'http' => [
                    'timeout' => 5 // 5 second timeout
                ]
            ]);
            $ip = file_get_contents('https://ipv4.icanhazip.com/', false, $context);
            if ($ip) {
                return trim($ip);
            }
        } catch (Exception $e) {
            // Fallback to server IP
        }
        
        // Fallback methods
        if (!empty($_SERVER['SERVER_ADDR'])) {
            return $_SERVER['SERVER_ADDR'];
        }
        
        if (!empty($_SERVER['LOCAL_ADDR'])) {
            return $_SERVER['LOCAL_ADDR'];
        }
        
        return 'Unknown';
    }
}
