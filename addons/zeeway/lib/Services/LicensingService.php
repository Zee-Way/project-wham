<?php

namespace ZeeWay\Services;

use WHMCS\Database\Capsule as DatabaseCapsule;

/**
 * Licensing and Extension Validation Service
 * 
 * Handles runtime checks for required PHP extensions and licensing features.
 */
class LicensingService
{
    /**
     * Check if sodium extension is loaded
     */
    public static function isSodiumAvailable(): bool
    {
        return extension_loaded('sodium');
    }

    /**
     * Check if licensing features are enabled
     * 
     * Note: Source protection is always enabled in distributed versions.
     * This is not a user-configurable option.
     */
    public static function isLicensingEnabled(): bool
    {
        // Source protection is built-in when modules are distributed
        // This is not configurable by end users
        return true;
    }

    /**
     * Validate that sodium is available when licensing features are enabled
     * 
     * @return array{valid: bool, message: string}
     */
    public static function validateLicensingRequirements(): array
    {
        if (!self::isSodiumAvailable()) {
            return [
                'valid' => false,
                'message' => 'The php-sodium extension is required for source protection but is not loaded. Please install the php-sodium (libsodium) extension to use this addon.'
            ];
        }

        return [
            'valid' => true,
            'message' => 'All licensing requirements satisfied: php-sodium extension is loaded.'
        ];
    }

    /**
     * Get a detailed system requirements report
     */
    public static function getSystemRequirementsReport(): array
    {
        $report = [
            'php_version' => PHP_VERSION,
            'php_version_valid' => version_compare(PHP_VERSION, '7.4.0', '>='),
            'sodium_loaded' => self::isSodiumAvailable(),
            'licensing_enabled' => true, // Always enabled in distributed versions
            'licensing_valid' => self::isSodiumAvailable(),
            'requirements_met' => true
        ];

        // Overall validation
        $report['requirements_met'] = $report['php_version_valid'] && $report['sodium_loaded'];

        return $report;
    }

    /**
     * Log a warning about missing sodium extension
     */
    public static function logSodiumWarning(): void
    {
        $message = 'ZeeWay addon: php-sodium extension is required for source protection but not found. ' .
                  'Please install the php-sodium extension to use this addon.';
        
        if (function_exists('logActivity')) {
            \logActivity($message, 0);
        }
        
        error_log($message);
    }
}
