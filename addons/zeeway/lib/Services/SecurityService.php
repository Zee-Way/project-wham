<?php

namespace ZeeWay\Services;

use ZeeWay\Compat\WhmcsHelper;
use Exception;

/**
 * Security Service for input validation, CSRF protection, and security logging
 */
class SecurityService
{
    private $whmcsHelper;
    
    public function __construct()
    {
        $this->whmcsHelper = WhmcsHelper::getInstance();
    }

    /**
     * Generate CSRF token
     */
    public function generateCsrfToken()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $token = hash('sha256', uniqid() . time() . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        $_SESSION['zeeway_csrf_token'] = $token;
        $_SESSION['zeeway_csrf_time'] = time();
        
        return $token;
    }

    /**
     * Validate CSRF token
     */
    public function validateCsrfToken($token, $maxAge = 3600)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Check if token exists in session
        if (!isset($_SESSION['zeeway_csrf_token'])) {
            return false;
        }
        
        // Check token expiry
        if (isset($_SESSION['zeeway_csrf_time'])) {
            if ((time() - $_SESSION['zeeway_csrf_time']) > $maxAge) {
                unset($_SESSION['zeeway_csrf_token']);
                unset($_SESSION['zeeway_csrf_time']);
                return false;
            }
        }
        
        // Compare tokens
        return hash_equals($_SESSION['zeeway_csrf_token'], $token);
    }

    /**
     * Validate required CSRF token or throw exception
     */
    public function requireValidCsrfToken($token = null)
    {
        if ($token === null) {
            $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
        }
        
        if (!$this->validateCsrfToken($token)) {
            $this->logSecurityEvent('csrf_token_invalid', [
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
                'token_provided' => !empty($token)
            ]);
            
            throw new Exception('Invalid or expired security token. Please refresh the page and try again.');
        }
        
        return true;
    }

    /**
     * Sanitize input data
     */
    public function sanitizeInput($data, $type = 'string')
    {
        if (is_array($data)) {
            return array_map(function($item) use ($type) {
                return $this->sanitizeInput($item, $type);
            }, $data);
        }
        
        switch ($type) {
            case 'int':
            case 'integer':
                return filter_var($data, FILTER_SANITIZE_NUMBER_INT);
                
            case 'float':
            case 'decimal':
                return filter_var($data, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
                
            case 'email':
                return filter_var($data, FILTER_SANITIZE_EMAIL);
                
            case 'url':
                return filter_var($data, FILTER_SANITIZE_URL);
                
            case 'html':
                return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
                
            case 'string':
            default:
                return filter_var($data, FILTER_SANITIZE_STRING);
        }
    }

    /**
     * Validate input data
     */
    public function validateInput($data, $rules)
    {
        $errors = [];
        
        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;
            
            foreach ($fieldRules as $rule => $params) {
                switch ($rule) {
                    case 'required':
                        if ($params && empty($value)) {
                            $errors[$field][] = "Field {$field} is required";
                        }
                        break;
                        
                    case 'min_length':
                        if (!empty($value) && strlen($value) < $params) {
                            $errors[$field][] = "Field {$field} must be at least {$params} characters";
                        }
                        break;
                        
                    case 'max_length':
                        if (!empty($value) && strlen($value) > $params) {
                            $errors[$field][] = "Field {$field} must be no more than {$params} characters";
                        }
                        break;
                        
                    case 'email':
                        if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                            $errors[$field][] = "Field {$field} must be a valid email address";
                        }
                        break;
                        
                    case 'numeric':
                        if (!empty($value) && !is_numeric($value)) {
                            $errors[$field][] = "Field {$field} must be numeric";
                        }
                        break;
                        
                    case 'in':
                        if (!empty($value) && !in_array($value, $params)) {
                            $errors[$field][] = "Field {$field} must be one of: " . implode(', ', $params);
                        }
                        break;
                        
                    case 'regex':
                        if (!empty($value) && !preg_match($params, $value)) {
                            $errors[$field][] = "Field {$field} format is invalid";
                        }
                        break;
                }
            }
        }
        
        return $errors;
    }

    /**
     * Rate limiting check
     */
    public function checkRateLimit($identifier, $maxAttempts = 5, $timeWindow = 300)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $key = "zeeway_rate_limit_{$identifier}";
        $now = time();
        
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = [];
        }
        
        // Clean old attempts
        $_SESSION[$key] = array_filter($_SESSION[$key], function($timestamp) use ($now, $timeWindow) {
            return ($now - $timestamp) <= $timeWindow;
        });
        
        // Check if limit exceeded
        if (count($_SESSION[$key]) >= $maxAttempts) {
            $this->logSecurityEvent('rate_limit_exceeded', [
                'identifier' => $identifier,
                'attempts' => count($_SESSION[$key]),
                'max_attempts' => $maxAttempts,
                'time_window' => $timeWindow
            ]);
            
            return false;
        }
        
        // Add current attempt
        $_SESSION[$key][] = $now;
        
        return true;
    }

    /**
     * Check if IP is whitelisted
     */
    public function isIpWhitelisted($ip = null)
    {
        if ($ip === null) {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        }
        
        // Get whitelist from settings
        $settingsService = new SettingsService();
        $whitelist = $settingsService->getSetting('security_ip_whitelist', '');
        
        if (empty($whitelist)) {
            return true; // No whitelist configured
        }
        
        $whitelistedIps = array_map('trim', explode(',', $whitelist));
        
        foreach ($whitelistedIps as $whitelistedIp) {
            if ($this->ipMatches($ip, $whitelistedIp)) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Check if IP matches pattern (supports CIDR)
     */
    private function ipMatches($ip, $pattern)
    {
        if ($ip === $pattern) {
            return true;
        }
        
        // Support CIDR notation
        if (strpos($pattern, '/') !== false) {
            list($subnet, $mask) = explode('/', $pattern);
            return (ip2long($ip) & ~((1 << (32 - $mask)) - 1)) === ip2long($subnet);
        }
        
        return false;
    }

    /**
     * Log security events
     */
    public function logSecurityEvent($event, $context = [])
    {
        $logData = [
            'event' => $event,
            'timestamp' => date('Y-m-d H:i:s'),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'admin_id' => $_SESSION['adminid'] ?? null,
            'context' => $context
        ];
        
        $logMessage = sprintf(
            'ZeeWay Security Event: %s from %s (Admin: %s) - %s',
            $event,
            $logData['ip'],
            $logData['admin_id'] ?? 'none',
            json_encode($context)
        );
        
        $this->whmcsHelper->logActivity($logMessage, $logData['admin_id'] ?? 0);
        
        // Also log to PHP error log for critical events
        if (in_array($event, ['csrf_token_invalid', 'rate_limit_exceeded', 'access_denied'])) {
            error_log($logMessage);
        }
    }

    /**
     * Generate secure random string
     */
    public function generateSecureRandom($length = 32)
    {
        if (function_exists('random_bytes')) {
            return bin2hex(random_bytes($length / 2));
        }
        
        if (function_exists('openssl_random_pseudo_bytes')) {
            return bin2hex(openssl_random_pseudo_bytes($length / 2));
        }
        
        // Fallback
        return substr(str_shuffle(str_repeat('0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ', ceil($length/62))), 0, $length);
    }

    /**
     * Hash password securely
     */
    public function hashPassword($password)
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    /**
     * Verify password
     */
    public function verifyPassword($password, $hash)
    {
        return password_verify($password, $hash);
    }

    /**
     * Clean expired CSRF tokens and rate limit data
     */
    public function cleanupSessions()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $now = time();
        
        // Clean expired CSRF tokens
        if (isset($_SESSION['zeeway_csrf_time']) && ($now - $_SESSION['zeeway_csrf_time']) > 3600) {
            unset($_SESSION['zeeway_csrf_token']);
            unset($_SESSION['zeeway_csrf_time']);
        }
        
        // Clean expired rate limit data
        foreach ($_SESSION as $key => $value) {
            if (strpos($key, 'zeeway_rate_limit_') === 0 && is_array($value)) {
                $_SESSION[$key] = array_filter($value, function($timestamp) use ($now) {
                    return ($now - $timestamp) <= 300; // 5 minutes
                });
                
                if (empty($_SESSION[$key])) {
                    unset($_SESSION[$key]);
                }
            }
        }
    }
}
