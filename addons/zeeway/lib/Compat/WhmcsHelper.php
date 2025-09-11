<?php

namespace ZeeWay\Compat;

use Exception;

/**
 * Helper class to safely handle WHMCS functions and classes
 */
class WhmcsHelper
{
    private static $instance = null;
    private $encryption = null;
    
    private function __construct()
    {
        try {
            WhmcsCompat::getInstance()->initialize();
            if (class_exists('\WHMCS\Security\Encryption')) {
                $this->encryption = new \WHMCS\Security\Encryption();
            }
        } catch (Exception $e) {
            error_log('Failed to initialize WHMCS helper: ' . $e->getMessage());
        }
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Safely handle encryption
     */
    public function encrypt($value)
    {
        try {
            if ($this->encryption) {
                return $this->encryption->encrypt($value);
            }
            if (function_exists('\encrypt')) {
                return \encrypt($value);
            }
            return $value;
        } catch (Exception $e) {
            error_log('Encryption failed: ' . $e->getMessage());
            return $value;
        }
    }

    /**
     * Safely handle decryption
     */
    public function decrypt($value)
    {
        try {
            if ($this->encryption) {
                return $this->encryption->decrypt($value);
            }
            if (function_exists('\decrypt')) {
                return \decrypt($value);
            }
            return $value;
        } catch (Exception $e) {
            error_log('Decryption failed: ' . $e->getMessage());
            return $value;
        }
    }

    /**
     * Safely handle activity logging
     */
    public function logActivity($message, $userid = 0)
    {
        try {
            if (function_exists('\logActivity')) {
                \logActivity($message, $userid);
            } else {
                error_log($message);
            }
        } catch (Exception $e) {
            error_log('Failed to log activity: ' . $e->getMessage());
        }
    }
}
