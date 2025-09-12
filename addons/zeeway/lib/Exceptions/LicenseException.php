<?php

namespace ZeeWay\Exceptions;

use Exception;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

/**
 * License Exception Class
 * Thrown when licensing requirements are not met
 */
class LicenseException extends Exception
{
    /** @var string Service type that caused the violation */
    private $serviceType;
    
    /** @var string Operation that was blocked */
    private $operation;
    
    /** @var array Additional context data */
    private $context;

    /**
     * Create new license exception
     *
     * @param string $message Error message
     * @param string $serviceType Service type that caused violation
     * @param string $operation Operation that was blocked
     * @param array $context Additional context data
     * @param int $code Error code
     * @param Exception|null $previous Previous exception
     */
    public function __construct(
        $message = "License requirement not met",
        $serviceType = '',
        $operation = '',
        array $context = [],
        $code = 0,
        Exception $previous = null
    ) {
        parent::__construct($message, $code, $previous);
        
        $this->serviceType = $serviceType;
        $this->operation = $operation;
        $this->context = $context;
    }

    /**
     * Get service type that caused the violation
     *
     * @return string
     */
    public function getServiceType()
    {
        return $this->serviceType;
    }

    /**
     * Get operation that was blocked
     *
     * @return string
     */
    public function getOperation()
    {
        return $this->operation;
    }

    /**
     * Get additional context data
     *
     * @return array
     */
    public function getContext()
    {
        return $this->context;
    }

    /**
     * Get formatted error message for logging
     *
     * @return string
     */
    public function getLogMessage()
    {
        $message = "ZeeWay License Exception: {$this->getMessage()}";
        
        if ($this->serviceType) {
            $message .= " (Service: {$this->serviceType})";
        }
        
        if ($this->operation) {
            $message .= " (Operation: {$this->operation})";
        }
        
        if (!empty($this->context)) {
            $contextStr = [];
            foreach ($this->context as $key => $value) {
                $contextStr[] = "{$key}: {$value}";
            }
            $message .= " (Context: " . implode(', ', $contextStr) . ")";
        }
        
        return $message;
    }

    /**
     * Create exception for unlicensed service access
     *
     * @param string $serviceType
     * @param string $operation
     * @param array $context
     * @param array|null $errorData Enhanced error data from LicenseErrorService
     * @return static
     */
    public static function unlicensedService($serviceType, $operation = '', array $context = [], array $errorData = null)
    {
        // Use enhanced error message if available
        if ($errorData && isset($errorData['message'])) {
            $message = $errorData['message'];
            if (isset($errorData['action'])) {
                $message .= ' ' . $errorData['action'];
            }
        } else {
            $message = "Access denied: {$serviceType} service requires valid license";
            if ($operation) {
                $message .= " for {$operation} operation";
            }
        }
        
        // Add error data to context if provided
        if ($errorData) {
            $context['error_data'] = $errorData;
        }
        
        return new static($message, $serviceType, $operation, $context);
    }

    /**
     * Create exception for expired license
     *
     * @param string $serviceType
     * @param string $operation
     * @param array $context
     * @return static
     */
    public static function expiredLicense($serviceType, $operation = '', array $context = [])
    {
        $message = "Access denied: {$serviceType} license has expired";
        if ($operation) {
            $message .= " - cannot perform {$operation}";
        }
        
        return new static($message, $serviceType, $operation, $context);
    }

    /**
     * Create exception for invalid license
     *
     * @param string $serviceType
     * @param string $operation
     * @param array $context
     * @return static
     */
    public static function invalidLicense($serviceType, $operation = '', array $context = [])
    {
        $message = "Access denied: {$serviceType} license is invalid";
        if ($operation) {
            $message .= " - cannot perform {$operation}";
        }
        
        return new static($message, $serviceType, $operation, $context);
    }

    /**
     * Create exception for missing WHAM license
     *
     * @param string $operation
     * @param array $context
     * @return static
     */
    public static function missingWhamLicense($operation = '', array $context = [])
    {
        $message = "Access denied: WHAM parent module license required";
        if ($operation) {
            $message .= " for {$operation}";
        }
        
        return new static($message, 'wham', $operation, $context);
    }
}
