<?php

namespace ZeeWay\Hook;

use ZeeWay\Services\LicensingService;
use ZeeWay\Exceptions\LicenseException;
use Exception;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

/**
 * Licensing Hooks Class for ZeeWay Module
 * Handles licensing enforcement at key WHMCS provisioning and management points
 */
class LicensingHooks
{
    /** @var LicensingService */
    private $licensingService;
    
    /** @var array Service type mappings for different product groups */
    private $serviceTypeMappings = [
        'wordpress' => 'wp',
        'dedicated' => 'dedicated', 
        'vps' => 'vps',
        'cloud' => 'vps',
        'shared' => 'shared',
        'hosting' => 'shared',
        'domain' => 'domain',
        'ssl' => 'domain'
    ];

    public function __construct()
    {
        $this->licensingService = new LicensingService();
    }

    /**
     * Register all licensing enforcement hooks
     */
    public function registerHooks()
    {
        // Product provisioning hooks
        add_hook('AfterModuleCreate', 1, [$this, 'enforceProvisioningLicense']);
        add_hook('PreModuleCreate', 1, [$this, 'validateProvisioningLicense']);
        
        // Service management hooks
        add_hook('AfterModuleSuspend', 1, [$this, 'enforceSuspensionLicense']);
        add_hook('AfterModuleUnsuspend', 1, [$this, 'enforceUnsuspensionLicense']);
        add_hook('AfterModuleTerminate', 1, [$this, 'enforceTerminationLicense']);
        
        // Order and invoice hooks
        add_hook('OrderPaid', 1, [$this, 'validateOrderLicense']);
        add_hook('InvoiceCreated', 1, [$this, 'validateInvoiceLicense']);
        
        // Admin area hooks
        add_hook('AdminAreaPage', 1, [$this, 'enforceAdminAreaLicense']);
        add_hook('AdminProductConfigFields', 1, [$this, 'validateProductConfigLicense']);
        
        // Client area hooks  
        add_hook('ClientAreaPage', 1, [$this, 'enforceClientAreaLicense']);
        add_hook('ClientAreaProductDetails', 1, [$this, 'validateProductAccessLicense']);
        
        // Cron and background task hooks
        add_hook('DailyCronJob', 1, [$this, 'validateCronLicense']);
        add_hook('AfterCronJob', 1, [$this, 'validateBackgroundTaskLicense']);
        
        // Domain management hooks
        add_hook('DomainRegistration', 1, [$this, 'validateDomainLicense']);
        add_hook('DomainTransfer', 1, [$this, 'validateDomainLicense']);
        add_hook('DomainRenewal', 1, [$this, 'validateDomainLicense']);
        
        // Ticket system hooks
        add_hook('TicketOpen', 1, [$this, 'validateTicketLicense']);
        add_hook('TicketReply', 1, [$this, 'validateTicketLicense']);
    }

    /**
     * Enforce licensing before product provisioning
     */
    public function validateProvisioningLicense($vars)
    {
        try {
            $serviceType = $this->determineServiceType($vars);
            
            // Skip if this is not a ZeeWay-managed service
            if (!$this->isZeeWayService($vars)) {
                return $vars;
            }
            
            // Check if service type is licensed
            if (!$this->licensingService->isServiceLicensed($serviceType)) {
                $this->handleLicenseViolation(
                    'provisioning',
                    $serviceType,
                    "Cannot provision {$serviceType} service - license required",
                    $vars
                );
            }
            
            return $vars;
            
        } catch (Exception $e) {
            $this->logLicenseError('validateProvisioningLicense', $e, $vars);
            return $vars;
        }
    }

    /**
     * Log successful provisioning with license check
     */
    public function enforceProvisioningLicense($vars)
    {
        try {
            $serviceType = $this->determineServiceType($vars);
            
            if ($this->isZeeWayService($vars)) {
                $this->logLicenseActivity(
                    "Service provisioned with valid {$serviceType} license",
                    $vars
                );
            }
            
            return $vars;
            
        } catch (Exception $e) {
            $this->logLicenseError('enforceProvisioningLicense', $e, $vars);
            return $vars;
        }
    }

    /**
     * Enforce licensing for service suspension operations
     */
    public function enforceSuspensionLicense($vars)
    {
        try {
            $serviceType = $this->determineServiceType($vars);
            
            if ($this->isZeeWayService($vars)) {
                if (!$this->licensingService->isServiceLicensed($serviceType)) {
                    $this->logLicenseWarning(
                        "Service suspended without valid {$serviceType} license",
                        $vars
                    );
                } else {
                    $this->logLicenseActivity(
                        "Service suspended with valid {$serviceType} license",
                        $vars
                    );
                }
            }
            
            return $vars;
            
        } catch (Exception $e) {
            $this->logLicenseError('enforceSuspensionLicense', $e, $vars);
            return $vars;
        }
    }

    /**
     * Enforce licensing for service unsuspension operations
     */
    public function enforceUnsuspensionLicense($vars)
    {
        try {
            $serviceType = $this->determineServiceType($vars);
            
            if ($this->isZeeWayService($vars)) {
                if (!$this->licensingService->isServiceLicensed($serviceType)) {
                    $this->handleLicenseViolation(
                        'unsuspension',
                        $serviceType,
                        "Cannot unsuspend {$serviceType} service - license required",
                        $vars
                    );
                } else {
                    $this->logLicenseActivity(
                        "Service unsuspended with valid {$serviceType} license",
                        $vars
                    );
                }
            }
            
            return $vars;
            
        } catch (Exception $e) {
            $this->logLicenseError('enforceUnsuspensionLicense', $e, $vars);
            return $vars;
        }
    }

    /**
     * Enforce licensing for service termination operations
     */
    public function enforceTerminationLicense($vars)
    {
        try {
            $serviceType = $this->determineServiceType($vars);
            
            if ($this->isZeeWayService($vars)) {
                $this->logLicenseActivity(
                    "Service terminated - {$serviceType} license check completed",
                    $vars
                );
            }
            
            return $vars;
            
        } catch (Exception $e) {
            $this->logLicenseError('enforceTerminationLicense', $e, $vars);
            return $vars;
        }
    }

    /**
     * Validate licensing for paid orders
     */
    public function validateOrderLicense($vars)
    {
        try {
            // Check if order contains ZeeWay services
            $orderId = $vars['orderid'] ?? null;
            if (!$orderId) {
                return $vars;
            }
            
            $zeeWayServices = $this->getZeeWayServicesInOrder($orderId);
            
            foreach ($zeeWayServices as $service) {
                $serviceType = $this->mapProductToServiceType($service);
                
                if (!$this->licensingService->isServiceLicensed($serviceType)) {
                    $this->logLicenseWarning(
                        "Order {$orderId} contains unlicensed {$serviceType} service",
                        array_merge($vars, ['service_type' => $serviceType])
                    );
                }
            }
            
            return $vars;
            
        } catch (Exception $e) {
            $this->logLicenseError('validateOrderLicense', $e, $vars);
            return $vars;
        }
    }

    /**
     * Validate licensing for invoice creation
     */
    public function validateInvoiceLicense($vars)
    {
        try {
            $invoiceId = $vars['invoiceid'] ?? null;
            if (!$invoiceId) {
                return $vars;
            }
            
            // Check if invoice contains ZeeWay services
            $zeeWayServices = $this->getZeeWayServicesInInvoice($invoiceId);
            
            foreach ($zeeWayServices as $service) {
                $serviceType = $this->mapProductToServiceType($service);
                
                if (!$this->licensingService->isServiceLicensed($serviceType)) {
                    $this->logLicenseWarning(
                        "Invoice {$invoiceId} contains unlicensed {$serviceType} service",
                        array_merge($vars, ['service_type' => $serviceType])
                    );
                }
            }
            
            return $vars;
            
        } catch (Exception $e) {
            $this->logLicenseError('validateInvoiceLicense', $e, $vars);
            return $vars;
        }
    }

    /**
     * Enforce licensing in admin area pages
     */
    public function enforceAdminAreaLicense($vars)
    {
        try {
            $filename = $vars['filename'] ?? '';
            
            // Check specific admin pages that require licensing
            $licensedPages = [
                'clientsservices' => 'wham',
                'configproducts' => 'wham', 
                'configservers' => 'wham',
                'clientshosting' => 'wham'
            ];
            
            if (isset($licensedPages[$filename])) {
                $requiredLicense = $licensedPages[$filename];
                
                if (!$this->licensingService->isServiceLicensed($requiredLicense)) {
                    $this->addAdminWarning(
                        "ZeeWay: {$requiredLicense} license required for this functionality"
                    );
                }
            }
            
            return $vars;
            
        } catch (Exception $e) {
            $this->logLicenseError('enforceAdminAreaLicense', $e, $vars);
            return $vars;
        }
    }

    /**
     * Validate licensing for product configuration access
     */
    public function validateProductConfigLicense($vars)
    {
        try {
            $productType = $vars['producttype'] ?? '';
            $productName = $vars['name'] ?? '';
            
            // Check if this is a ZeeWay product
            if ($this->isZeeWayProduct($productType, $productName)) {
                $serviceType = $this->mapProductToServiceType([
                    'type' => $productType,
                    'name' => $productName
                ]);
                
                if (!$this->licensingService->isServiceLicensed($serviceType)) {
                    $this->addAdminWarning(
                        "ZeeWay: {$serviceType} license required for this product configuration"
                    );
                }
            }
            
            return $vars;
            
        } catch (Exception $e) {
            $this->logLicenseError('validateProductConfigLicense', $e, $vars);
            return $vars;
        }
    }

    /**
     * Enforce licensing in client area pages
     */
    public function enforceClientAreaLicense($vars)
    {
        try {
            $filename = $vars['filename'] ?? '';
            
            // Check if client area page requires licensing
            $licensedPages = [
                'clientarea' => 'wham',
                'cart' => 'wham'
            ];
            
            if (isset($licensedPages[$filename])) {
                $requiredLicense = $licensedPages[$filename];
                
                if (!$this->licensingService->isServiceLicensed($requiredLicense)) {
                    // For client area, we log but don't block access
                    $this->logLicenseWarning(
                        "Client accessed {$filename} without valid {$requiredLicense} license",
                        $vars
                    );
                }
            }
            
            return $vars;
            
        } catch (Exception $e) {
            $this->logLicenseError('enforceClientAreaLicense', $e, $vars);
            return $vars;
        }
    }

    /**
     * Validate licensing for product details access
     */
    public function validateProductAccessLicense($vars)
    {
        try {
            $serviceid = $vars['serviceid'] ?? null;
            if (!$serviceid) {
                return $vars;
            }
            
            $service = $this->getServiceDetails($serviceid);
            if ($this->isZeeWayService(['serviceid' => $serviceid])) {
                $serviceType = $this->determineServiceType(['serviceid' => $serviceid]);
                
                if (!$this->licensingService->isServiceLicensed($serviceType)) {
                    $this->logLicenseWarning(
                        "Client accessed unlicensed {$serviceType} service details",
                        array_merge($vars, ['service_type' => $serviceType])
                    );
                }
            }
            
            return $vars;
            
        } catch (Exception $e) {
            $this->logLicenseError('validateProductAccessLicense', $e, $vars);
            return $vars;
        }
    }

    /**
     * Validate licensing for cron jobs
     */
    public function validateCronLicense($vars)
    {
        try {
            // Validate WHAM license for cron operations
            if (!$this->licensingService->isWhamLicensed()) {
                $this->logLicenseWarning(
                    "Daily cron executed without valid WHAM license",
                    $vars
                );
            }
            
            return $vars;
            
        } catch (Exception $e) {
            $this->logLicenseError('validateCronLicense', $e, $vars);
            return $vars;
        }
    }

    /**
     * Validate licensing for background tasks
     */
    public function validateBackgroundTaskLicense($vars)
    {
        try {
            // Validate WHAM license for background operations
            if (!$this->licensingService->isWhamLicensed()) {
                $this->logLicenseWarning(
                    "Background task executed without valid WHAM license",
                    $vars
                );
            }
            
            return $vars;
            
        } catch (Exception $e) {
            $this->logLicenseError('validateBackgroundTaskLicense', $e, $vars);
            return $vars;
        }
    }

    /**
     * Validate licensing for domain operations
     */
    public function validateDomainLicense($vars)
    {
        try {
            $domainId = $vars['domainid'] ?? null;
            $domain = $vars['domain'] ?? '';
            
            // Check if domain service is licensed
            if (!$this->licensingService->isServiceLicensed('domain')) {
                $this->handleLicenseViolation(
                    'domain_operation',
                    'domain',
                    "Domain operation blocked - domain license required for {$domain}",
                    $vars
                );
            }
            
            return $vars;
            
        } catch (Exception $e) {
            $this->logLicenseError('validateDomainLicense', $e, $vars);
            return $vars;
        }
    }

    /**
     * Validate licensing for ticket operations
     */
    public function validateTicketLicense($vars)
    {
        try {
            // Check if WHAM license is valid for ticket operations
            if (!$this->licensingService->isWhamLicensed()) {
                $this->logLicenseWarning(
                    "Ticket operation performed without valid WHAM license",
                    $vars
                );
            }
            
            return $vars;
            
        } catch (Exception $e) {
            $this->logLicenseError('validateTicketLicense', $e, $vars);
            return $vars;
        }
    }

    /**
     * Determine service type from hook variables
     */
    private function determineServiceType($vars)
    {
        // Check for service ID first
        if (isset($vars['serviceid'])) {
            $service = $this->getServiceDetails($vars['serviceid']);
            return $this->mapProductToServiceType($service);
        }
        
        // Check for product information
        if (isset($vars['producttype'])) {
            return $this->mapProductTypeToService($vars['producttype']);
        }
        
        // Check for module name
        if (isset($vars['modulename'])) {
            return $this->mapModuleToServiceType($vars['modulename']);
        }
        
        // Default to WHAM if unclear
        return 'wham';
    }

    /**
     * Check if service is managed by ZeeWay
     */
    private function isZeeWayService($vars)
    {
        // Check for ZeeWay module or server type
        $moduleName = $vars['modulename'] ?? '';
        $serverType = $vars['servertype'] ?? '';
        
        return (
            strpos($moduleName, 'zeeway') !== false ||
            strpos($serverType, 'zeeway') !== false ||
            isset($vars['serviceid']) && $this->isZeeWayServiceId($vars['serviceid'])
        );
    }

    /**
     * Check if service ID belongs to ZeeWay
     */
    private function isZeeWayServiceId($serviceId)
    {
        try {
            $result = \full_query("
                SELECT p.servertype, s.type, p.name 
                FROM tblhosting h
                JOIN tblproducts p ON h.packageid = p.id
                JOIN tblservers s ON h.server = s.id
                WHERE h.id = " . (int)$serviceId
            );
            
            if ($data = \mysql_fetch_assoc($result)) {
                return (
                    strpos($data['servertype'], 'zeeway') !== false ||
                    strpos($data['type'], 'zeeway') !== false ||
                    strpos(strtolower($data['name']), 'zeeway') !== false
                );
            }
            
            return false;
            
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Check if product is managed by ZeeWay
     */
    private function isZeeWayProduct($productType, $productName)
    {
        return (
            strpos($productType, 'zeeway') !== false ||
            strpos(strtolower($productName), 'zeeway') !== false
        );
    }

    /**
     * Map product to service type
     */
    private function mapProductToServiceType($service)
    {
        $productName = strtolower($service['name'] ?? '');
        $productType = strtolower($service['type'] ?? '');
        
        // Check product name for service type indicators
        foreach ($this->serviceTypeMappings as $keyword => $serviceType) {
            if (strpos($productName, $keyword) !== false || strpos($productType, $keyword) !== false) {
                return $serviceType;
            }
        }
        
        return 'wham'; // Default to WHAM
    }

    /**
     * Map product type to service type
     */
    private function mapProductTypeToService($productType)
    {
        $productType = strtolower($productType);
        
        foreach ($this->serviceTypeMappings as $keyword => $serviceType) {
            if (strpos($productType, $keyword) !== false) {
                return $serviceType;
            }
        }
        
        return 'wham';
    }

    /**
     * Map module name to service type
     */
    private function mapModuleToServiceType($moduleName)
    {
        $moduleName = strtolower($moduleName);
        
        if (strpos($moduleName, 'wordpress') !== false) return 'wp';
        if (strpos($moduleName, 'dedicated') !== false) return 'dedicated';
        if (strpos($moduleName, 'vps') !== false) return 'vps';
        if (strpos($moduleName, 'shared') !== false) return 'shared';
        if (strpos($moduleName, 'domain') !== false) return 'domain';
        
        return 'wham';
    }

    /**
     * Get service details from database
     */
    private function getServiceDetails($serviceId)
    {
        try {
            $service = Capsule::table('tblhosting')
                ->join('tblproducts', 'tblhosting.packageid', '=', 'tblproducts.id')
                ->where('tblhosting.id', $serviceId)
                ->select('tblproducts.name', 'tblproducts.type', 'tblproducts.servertype')
                ->first();
                
            return [
                'name' => $service->name ?? '',
                'type' => $service->type ?? '',
                'servertype' => $service->servertype ?? ''
            ];
            
        } catch (Exception $e) {
            return ['name' => '', 'type' => '', 'servertype' => ''];
        }
    }

    /**
     * Get ZeeWay services in order
     */
    private function getZeeWayServicesInOrder($orderId)
    {
        try {
            $services = Capsule::table('tblorders')
                ->join('tblorderitems', 'tblorders.id', '=', 'tblorderitems.orderid')
                ->join('tblproducts', 'tblorderitems.relid', '=', 'tblproducts.id')
                ->where('tblorders.id', $orderId)
                ->where('tblorderitems.type', 'hosting')
                ->select('tblproducts.name', 'tblproducts.type', 'tblproducts.servertype')
                ->get();
                
            return $services->filter(function($service) {
                return $this->isZeeWayProduct($service->type, $service->name);
            })->toArray();
            
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Get ZeeWay services in invoice
     */
    private function getZeeWayServicesInInvoice($invoiceId)
    {
        try {
            $services = Capsule::table('tblinvoiceitems')
                ->join('tblhosting', 'tblinvoiceitems.relid', '=', 'tblhosting.id')
                ->join('tblproducts', 'tblhosting.packageid', '=', 'tblproducts.id')
                ->where('tblinvoiceitems.invoiceid', $invoiceId)
                ->where('tblinvoiceitems.type', 'hosting')
                ->select('tblproducts.name', 'tblproducts.type', 'tblproducts.servertype')
                ->get();
                
            return $services->filter(function($service) {
                return $this->isZeeWayProduct($service->type, $service->name);
            })->toArray();
            
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Handle license violation with appropriate response
     */
    private function handleLicenseViolation($operation, $serviceType, $message, $vars)
    {
        // Log the violation
        $this->logLicenseViolation($operation, $serviceType, $message, $vars);
        
        // Check if bypass is active
        if ($this->licensingService->isLicenseBypassActive()) {
            $this->logLicenseActivity(
                "License violation bypassed for {$operation}: {$message}",
                $vars
            );
            return;
        }
        
        // For critical operations, throw exception
        $criticalOperations = ['provisioning', 'unsuspension', 'domain_operation'];
        if (in_array($operation, $criticalOperations)) {
            throw new LicenseException($message);
        }
        
        // For non-critical, just log warning
        $this->logLicenseWarning($message, $vars);
    }

    /**
     * Add warning message to admin area
     */
    private function addAdminWarning($message)
    {
        if (function_exists('logActivity')) {
            logActivity($message);
        }
        
        // Add to session for display in admin area
        if (!isset($_SESSION['zeeway_license_warnings'])) {
            $_SESSION['zeeway_license_warnings'] = [];
        }
        $_SESSION['zeeway_license_warnings'][] = $message;
    }

    /**
     * Log license activity
     */
    private function logLicenseActivity($message, $vars = [])
    {
        $logMessage = "ZeeWay License: {$message}";
        
        if (!empty($vars)) {
            $context = [];
            if (isset($vars['serviceid'])) $context[] = "ServiceID: {$vars['serviceid']}";
            if (isset($vars['userid'])) $context[] = "UserID: {$vars['userid']}";
            if (isset($vars['orderid'])) $context[] = "OrderID: {$vars['orderid']}";
            
            if (!empty($context)) {
                $logMessage .= " (" . implode(', ', $context) . ")";
            }
        }
        
        if (function_exists('logActivity')) {
            logActivity($logMessage);
        }
    }

    /**
     * Log license warning
     */
    private function logLicenseWarning($message, $vars = [])
    {
        $this->logLicenseActivity("WARNING: {$message}", $vars);
    }

    /**
     * Log license violation
     */
    private function logLicenseViolation($operation, $serviceType, $message, $vars = [])
    {
        $this->logLicenseActivity("VIOLATION: {$operation} - {$message}", $vars);
    }

    /**
     * Log license error
     */
    private function logLicenseError($method, Exception $e, $vars = [])
    {
        $this->logLicenseActivity(
            "ERROR in {$method}: " . $e->getMessage(),
            $vars
        );
    }
}
