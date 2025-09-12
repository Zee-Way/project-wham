<?php

namespace ZeeWay\Services;

use Exception;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

/**
 * Licensing Configuration Service
 * Manages licensing enforcement settings and policies
 */
class LicensingConfigurationService
{
    /** @var array Default configuration */
    private $defaultConfig = [
        'enforcement_enabled' => true,
        'critical_operations' => [
            'PreModuleCreate' => true,
            'PreModuleUnsuspend' => true,
            'PreDomainRegister' => true,
            'PreDomainTransfer' => true
        ],
        'monitoring_operations' => [
            'AdminAreaPage' => true,
            'DailyCronJob' => true,
            'OrderPaid' => true
        ],
        'grace_period_hours' => 72,
        'block_on_violation' => true,
        'log_all_operations' => true,
        'admin_warnings' => true
    ];

    /** @var array Current configuration */
    private $config;

    public function __construct()
    {
        $this->loadConfiguration();
    }

    /**
     * Check if licensing enforcement is enabled
     */
    public function isEnforcementEnabled()
    {
        return $this->config['enforcement_enabled'] ?? true;
    }

    /**
     * Check if operation should be enforced critically (blocked)
     */
    public function isCriticalOperation($operation)
    {
        return $this->config['critical_operations'][$operation] ?? false;
    }

    /**
     * Check if operation should be monitored (logged)
     */
    public function isMonitoredOperation($operation)
    {
        return $this->config['monitoring_operations'][$operation] ?? false;
    }

    /**
     * Check if violations should block operations
     */
    public function shouldBlockOnViolation()
    {
        return $this->config['block_on_violation'] ?? true;
    }

    /**
     * Check if all operations should be logged
     */
    public function shouldLogAllOperations()
    {
        return $this->config['log_all_operations'] ?? true;
    }

    /**
     * Check if admin warnings should be shown
     */
    public function shouldShowAdminWarnings()
    {
        return $this->config['admin_warnings'] ?? true;
    }

    /**
     * Get grace period in hours
     */
    public function getGracePeriodHours()
    {
        return $this->config['grace_period_hours'] ?? 72;
    }

    /**
     * Get operation priority (critical, monitoring, disabled)
     */
    public function getOperationPriority($operation)
    {
        if ($this->isCriticalOperation($operation)) {
            return 'critical';
        }
        if ($this->isMonitoredOperation($operation)) {
            return 'monitoring';
        }
        return 'disabled';
    }

    /**
     * Update configuration
     */
    public function updateConfiguration(array $newConfig)
    {
        $this->config = array_merge($this->config, $newConfig);
        $this->saveConfiguration();
    }

    /**
     * Reset to default configuration
     */
    public function resetToDefaults()
    {
        $this->config = $this->defaultConfig;
        $this->saveConfiguration();
    }

    /**
     * Get current configuration
     */
    public function getConfiguration()
    {
        return $this->config;
    }

    /**
     * Get available hook operations
     */
    public function getAvailableOperations()
    {
        return [
            'critical' => [
                'PreModuleCreate' => 'Product Provisioning',
                'PreModuleUnsuspend' => 'Service Unsuspension',
                'PreDomainRegister' => 'Domain Registration',
                'PreDomainTransfer' => 'Domain Transfer'
            ],
            'monitoring' => [
                'AfterModuleCreate' => 'Post-Provisioning',
                'AfterModuleSuspend' => 'Post-Suspension',
                'AfterModuleTerminate' => 'Post-Termination',
                'AdminAreaPage' => 'Admin Area Access',
                'DailyCronJob' => 'Daily Tasks',
                'OrderPaid' => 'Order Processing'
            ]
        ];
    }

    /**
     * Enable licensing enforcement
     */
    public function enableEnforcement()
    {
        $this->config['enforcement_enabled'] = true;
        $this->saveConfiguration();
        
        if (function_exists('logActivity')) {
            logActivity('ZeeWay License: Enforcement enabled');
        }
    }

    /**
     * Disable licensing enforcement  
     */
    public function disableEnforcement()
    {
        $this->config['enforcement_enabled'] = false;
        $this->saveConfiguration();
        
        if (function_exists('logActivity')) {
            logActivity('ZeeWay License: Enforcement disabled');
        }
    }

    /**
     * Enable critical operation enforcement
     */
    public function enableCriticalOperation($operation)
    {
        $this->config['critical_operations'][$operation] = true;
        $this->saveConfiguration();
        
        if (function_exists('logActivity')) {
            logActivity("ZeeWay License: Critical enforcement enabled for {$operation}");
        }
    }

    /**
     * Disable critical operation enforcement
     */
    public function disableCriticalOperation($operation)
    {
        $this->config['critical_operations'][$operation] = false;
        $this->saveConfiguration();
        
        if (function_exists('logActivity')) {
            logActivity("ZeeWay License: Critical enforcement disabled for {$operation}");
        }
    }

    /**
     * Load configuration from storage
     */
    private function loadConfiguration()
    {
        try {
            $configFile = dirname(__DIR__, 2) . '/config/licensing.json';
            
            if (file_exists($configFile)) {
                $configData = file_get_contents($configFile);
                $this->config = json_decode($configData, true) ?: $this->defaultConfig;
            } else {
                $this->config = $this->defaultConfig;
            }
            
            // Ensure all default keys exist
            $this->config = array_merge($this->defaultConfig, $this->config);
            
        } catch (Exception $e) {
            $this->config = $this->defaultConfig;
            
            if (function_exists('logActivity')) {
                logActivity('ZeeWay License Config: Load failed, using defaults - ' . $e->getMessage());
            }
        }
    }

    /**
     * Save configuration to storage
     */
    private function saveConfiguration()
    {
        try {
            $configDir = dirname(__DIR__, 2) . '/config';
            $configFile = $configDir . '/licensing.json';
            
            // Create config directory if it doesn't exist
            if (!is_dir($configDir)) {
                mkdir($configDir, 0755, true);
            }
            
            // Save configuration
            $configData = json_encode($this->config, JSON_PRETTY_PRINT);
            file_put_contents($configFile, $configData);
            
        } catch (Exception $e) {
            if (function_exists('logActivity')) {
                logActivity('ZeeWay License Config: Save failed - ' . $e->getMessage());
            }
        }
    }

    /**
     * Validate configuration structure
     */
    public function validateConfiguration(array $config)
    {
        $errors = [];
        
        // Check required keys
        $requiredKeys = ['enforcement_enabled', 'critical_operations', 'monitoring_operations'];
        foreach ($requiredKeys as $key) {
            if (!isset($config[$key])) {
                $errors[] = "Missing required key: {$key}";
            }
        }
        
        // Check boolean values
        $booleanKeys = ['enforcement_enabled', 'block_on_violation', 'log_all_operations', 'admin_warnings'];
        foreach ($booleanKeys as $key) {
            if (isset($config[$key]) && !is_bool($config[$key])) {
                $errors[] = "Key {$key} must be boolean";
            }
        }
        
        // Check numeric values
        if (isset($config['grace_period_hours']) && (!is_numeric($config['grace_period_hours']) || $config['grace_period_hours'] < 0)) {
            $errors[] = "grace_period_hours must be a positive number";
        }
        
        return $errors;
    }

    /**
     * Get configuration summary for display
     */
    public function getConfigurationSummary()
    {
        $criticalCount = count(array_filter($this->config['critical_operations']));
        $monitoringCount = count(array_filter($this->config['monitoring_operations']));
        
        return [
            'enforcement_status' => $this->config['enforcement_enabled'] ? 'Enabled' : 'Disabled',
            'critical_operations' => $criticalCount,
            'monitoring_operations' => $monitoringCount,
            'grace_period' => $this->config['grace_period_hours'] . ' hours',
            'block_violations' => $this->config['block_on_violation'] ? 'Yes' : 'No',
            'log_operations' => $this->config['log_all_operations'] ? 'Yes' : 'No'
        ];
    }
}
