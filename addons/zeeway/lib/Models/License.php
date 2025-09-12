<?php

namespace ZeeWay\Models;

use WHMCS\Database\Capsule;
use DateTime;
use Exception;

/**
 * License Model - Manages IP-based license validation with Zee-Way licensing server
 */
class License extends AbstractModel
{
    protected static $table = 'mod_zw_licenses';
    
    protected $fillable = [
        'service_type',
        'license_code',
        'bound_ip',
        'status',
        'last_validated_at',
        'next_check_at', 
        'grace_expires_at',
        'validation_failures',
        'last_validation_response'
    ];

    // License statuses
    const STATUS_VALID = 'valid';
    const STATUS_GRACE = 'grace';
    const STATUS_EXPIRED = 'expired';
    const STATUS_INVALID = 'invalid';
    const STATUS_SUSPENDED = 'suspended';

    // Grace period in hours
    const GRACE_PERIOD_HOURS = 72;
    
    // Max validation failures before marking invalid
    const MAX_VALIDATION_FAILURES = 5;
    
    // Zee-Way license validation endpoint
    const VALIDATION_ENDPOINT = 'https://www.zee-way.com/licensecheck.php';

    // Service type to license code mapping
    const LICENSE_CODES = [
        'wham' => 'ZW-WHAM',           // Parent module license
        'wp' => 'ZW-WORDPRESS',       // WordPress hosting
        'dedicated' => 'ZW-DEDICATED', // Dedicated servers
        'vps' => 'ZW-VPS',            // Cloud VPS (if different from dedicated)
        'shared' => 'ZW-SHARED',      // Shared hosting
        'domain' => 'ZW-DOMAIN'       // Domain registration
    ];

    /**
     * Get license for specific service type
     */
    public static function forServiceType($serviceType)
    {
        $record = Capsule::table(static::$table)
            ->where('service_type', $serviceType)
            ->first();
        return $record ? new static((array)$record) : null;
    }

    /**
     * Get or create license record for service type
     */
    public static function getOrCreate($serviceType)
    {
        $license = self::forServiceType($serviceType);
        
        if (!$license) {
            $licenseCode = self::LICENSE_CODES[$serviceType] ?? 'ZW-' . strtoupper($serviceType);
            
            $license = new static([
                'service_type' => $serviceType,
                'license_code' => $licenseCode,
                'bound_ip' => self::getCurrentServerIP(),
                'status' => self::STATUS_INVALID
            ]);
            $license->save();
        }
        
        return $license;
    }

    /**
     * Check if license is currently valid (valid status or in grace period)
     */
    public function isValid()
    {
        $now = new DateTime();
        
        if ($this->attributes['status'] === self::STATUS_VALID) {
            return true;
        }
        
        if ($this->attributes['status'] === self::STATUS_GRACE) {
            $graceExpires = DateTime::createFromFormat('Y-m-d H:i:s', $this->attributes['grace_expires_at']);
            return $graceExpires && $now <= $graceExpires;
        }
        
        return false;
    }

    /**
     * Check if license needs validation (based on time intervals)
     */
    public function needsValidation()
    {
        if (empty($this->attributes['last_validated_at'])) {
            return true;
        }
        
        $lastValidated = DateTime::createFromFormat('Y-m-d H:i:s', $this->attributes['last_validated_at']);
        $now = new DateTime();
        
        // Check every 24 hours for valid licenses, every hour for grace/invalid
        $checkInterval = ($this->attributes['status'] === self::STATUS_VALID) ? 24 : 1;
        $nextCheck = clone $lastValidated;
        $nextCheck->modify('+' . $checkInterval . ' hours');
        
        return $now >= $nextCheck;
    }

    /**
     * Validate license with Zee-Way licensing server
     */
    public function validateWithZeeWay()
    {
        try {
            $currentIP = self::getCurrentServerIP();
            
            // Update bound IP if changed
            if ($this->attributes['bound_ip'] !== $currentIP) {
                $this->attributes['bound_ip'] = $currentIP;
            }
            
            // Prepare request data
            $requestData = [
                'ip' => $currentIP,
                'check_license' => $this->attributes['license_code'],
                'service_type' => $this->attributes['service_type']
            ];
            
            // Make HTTP request to Zee-Way licensing server
            $response = $this->makeHttpRequest(self::VALIDATION_ENDPOINT, $requestData);
            
            if ($response === false) {
                return $this->handleValidationFailure('Failed to connect to licensing server');
            }
            
            $responseData = json_decode($response, true);
            $this->attributes['last_validation_response'] = $response;
            
            if (!$responseData) {
                return $this->handleValidationFailure('Invalid response from licensing server');
            }
            
            // Check if our license is in the returned licenses array
            $licenses = $responseData['licenses'] ?? [];
            $licenseFound = in_array($this->attributes['license_code'], $licenses);
            
            if ($licenseFound) {
                return $this->markValidationSuccess();
            } else {
                return $this->handleValidationFailure('License not found for this IP address');
            }
            
        } catch (Exception $e) {
            return $this->handleValidationFailure('Validation error: ' . $e->getMessage());
        }
    }

    /**
     * Mark successful validation
     */
    private function markValidationSuccess()
    {
        $this->attributes['status'] = self::STATUS_VALID;
        $this->attributes['last_validated_at'] = (new DateTime())->format('Y-m-d H:i:s');
        $this->attributes['validation_failures'] = 0;
        $this->attributes['grace_expires_at'] = null;
        
        // Set next check time (24 hours for valid licenses)
        $nextCheck = new DateTime();
        $nextCheck->modify('+24 hours');
        $this->attributes['next_check_at'] = $nextCheck->format('Y-m-d H:i:s');
        
        $this->save();
        
        return [
            'success' => true,
            'message' => 'License validated successfully',
            'status' => self::STATUS_VALID
        ];
    }

    /**
     * Handle validation failure
     */
    private function handleValidationFailure($message)
    {
        $failures = ($this->attributes['validation_failures'] ?? 0) + 1;
        $this->attributes['validation_failures'] = $failures;
        
        if ($failures >= self::MAX_VALIDATION_FAILURES) {
            $this->attributes['status'] = self::STATUS_INVALID;
            $this->attributes['grace_expires_at'] = null;
        } else if ($this->attributes['status'] === self::STATUS_VALID) {
            // Start grace period
            $this->attributes['status'] = self::STATUS_GRACE;
            $graceExpires = new DateTime();
            $graceExpires->modify('+' . self::GRACE_PERIOD_HOURS . ' hours');
            $this->attributes['grace_expires_at'] = $graceExpires->format('Y-m-d H:i:s');
        }
        
        // Set next check time (1 hour for failed validations)
        $nextCheck = new DateTime();
        $nextCheck->modify('+1 hour');
        $this->attributes['next_check_at'] = $nextCheck->format('Y-m-d H:i:s');
        
        $this->save();
        
        return [
            'success' => false,
            'message' => $message,
            'status' => $this->attributes['status'],
            'failures' => $failures
        ];
    }

    /**
     * Get current server IP address
     */
    private static function getCurrentServerIP()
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
            } catch (Exception $e) {
                continue;
            }
        }
        
        // Fallback to server IP detection
        return $_SERVER['SERVER_ADDR'] ?? '127.0.0.1';
    }

    /**
     * Make HTTP request to validation endpoint
     */
    private function makeHttpRequest($url, $data)
    {
        $postData = http_build_query($data);
        
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => 'Content-Type: application/x-www-form-urlencoded',
                'content' => $postData,
                'timeout' => 10
            ]
        ]);
        
        return file_get_contents($url, false, $context);
    }

    /**
     * Check if parent WHAM license is valid (required for all sub-modules)
     */
    public static function isWhamLicenseValid()
    {
        $whamLicense = self::getOrCreate('wham');
        
        // Always validate WHAM license if it needs checking
        if ($whamLicense->needsValidation()) {
            $whamLicense->validateWithZeeWay();
        }
        
        return $whamLicense->isValid();
    }

    /**
     * Check if specific service is licensed (requires both WHAM and service license)
     */
    public static function isServiceLicensed($serviceType)
    {
        // Skip WHAM check for WHAM itself
        if ($serviceType !== 'wham' && !self::isWhamLicenseValid()) {
            return false;
        }
        
        $serviceLicense = self::getOrCreate($serviceType);
        
        if ($serviceLicense->needsValidation()) {
            $serviceLicense->validateWithZeeWay();
        }
        
        return $serviceLicense->isValid();
    }

    /**
     * Get all licenses requiring validation
     */
    public static function getLicensesNeedingValidation()
    {
        $now = (new DateTime())->format('Y-m-d H:i:s');
        
        $records = Capsule::table(static::$table)
            ->where(function($query) use ($now) {
                $query->whereNull('next_check_at')
                      ->orWhere('next_check_at', '<=', $now);
            })
            ->get();
            
        return array_map(function($record) {
            return new static((array)$record);
        }, (array)$records);
    }

    /**
     * Get licensing status summary for admin dashboard
     */
    public static function getLicenseStatusSummary()
    {
        $summary = [];
        
        foreach (self::LICENSE_CODES as $serviceType => $licenseCode) {
            $license = self::getOrCreate($serviceType);
            
            $summary[$serviceType] = [
                'service_type' => $serviceType,
                'license_code' => $licenseCode,
                'status' => $license->attributes['status'],
                'is_valid' => $license->isValid(),
                'last_validated' => $license->attributes['last_validated_at'],
                'grace_expires' => $license->attributes['grace_expires_at'],
                'validation_failures' => $license->attributes['validation_failures'],
                'bound_ip' => $license->attributes['bound_ip']
            ];
        }
        
        return $summary;
    }

    /**
     * Convert model to array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'service_type' => $this->service_type,
            'license_code' => $this->license_code,
            'bound_ip' => $this->bound_ip,
            'server_ip' => $this->server_ip ?? $this->bound_ip,
            'status' => $this->status,
            'last_validated_at' => $this->last_validated_at,
            'next_check_at' => $this->next_check_at,
            'grace_expires_at' => $this->grace_expires_at,
            'grace_period_start' => $this->grace_period_start,
            'validation_failures' => $this->validation_failures,
            'last_validation_response' => $this->last_validation_response,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'is_valid' => $this->isValid(),
            'needs_attention' => $this->needsAttention()
        ];
    }

    /**
     * Check if license needs attention
     */
    public function needsAttention(): bool
    {
        return $this->status === self::STATUS_GRACE || 
               $this->validation_failures > 3 ||
               (isset($this->last_validated_at) && strtotime($this->last_validated_at) < strtotime('-48 hours'));
    }
}
