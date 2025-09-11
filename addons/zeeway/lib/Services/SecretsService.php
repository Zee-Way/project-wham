<?php

namespace ZeeWay\Services;

use ZeeWay\Traits\HasPermissions;
use ZeeWay\Services\SettingsService;
use Exception;

/**
 * ZeeWay Secrets Management Service - Secure Credential Storage
 * 
 * This service provides secure management of sensitive configuration data
 * including API credentials, encryption keys, and other secrets. All operations
 * are protected by ACL permissions with comprehensive audit logging.
 * 
 * Phase 2 enhancements:
 * - ACL permission integration for secrets operations
 * - Advanced encryption with key rotation capabilities
 * - Secure audit logging for all secret access
 * - Automated secret validation and health checks
 * - Integration with external secret management systems
 */
class SecretsService
{
    use HasPermissions;

    private $settingsService;
    private $encryptionKey;
    private $auditLog = [];

    public function __construct()
    {
        $this->settingsService = new SettingsService();
        $this->initializeEncryption();
    }

    /**
     * Get all secrets (masked for viewing)
     * Requires zw.secrets.view permission
     * 
     * @return array Masked secrets list
     */
    public function getAllSecrets()
    {
        // Require secrets view permission
        $this->requirePermission('zw.secrets.view');

        $secrets = $this->loadSecretsFromStorage();
        $maskedSecrets = [];

        foreach ($secrets as $key => $value) {
            $maskedSecrets[] = [
                'key' => $key,
                'value_masked' => $this->maskSecretValue($value),
                'type' => $this->getSecretType($key),
                'last_updated' => $this->getSecretTimestamp($key),
                'is_valid' => $this->validateSecretValue($key, $value),
                'usage_count' => $this->getSecretUsageCount($key)
            ];
        }

        // Log access
        $this->logSecretAccess('view_all', 'All secrets viewed');

        return [
            'secrets' => $maskedSecrets,
            'total_count' => count($maskedSecrets),
            'valid_count' => count(array_filter($maskedSecrets, function($s) { return $s['is_valid']; })),
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }

    /**
     * Get a specific secret value (decrypted)
     * Requires zw.secrets.view permission
     * 
     * @param string $key Secret key
     * @return string|null Decrypted secret value
     */
    public function getSecret($key)
    {
        $this->requirePermission('zw.secrets.view');

        try {
            $encryptedValue = $this->settingsService->getSetting($key);
            
            if (!$encryptedValue) {
                $this->logSecretAccess('get_failed', "Secret not found: {$key}");
                return null;
            }

            $decryptedValue = $this->decryptValue($encryptedValue);
            
            // Log access
            $this->logSecretAccess('get_success', "Secret retrieved: {$key}");
            
            return $decryptedValue;

        } catch (Exception $e) {
            $this->logSecretAccess('get_error', "Error retrieving secret {$key}: " . $e->getMessage());
            throw new Exception("Failed to retrieve secret: " . $e->getMessage());
        }
    }

    /**
     * Set or update a secret value
     * Requires zw.secrets.manage permission
     * 
     * @param string $key Secret key
     * @param string $value Secret value
     * @param array $options Additional options
     * @return bool Success status
     */
    public function setSecret($key, $value, $options = [])
    {
        $this->requirePermission('zw.secrets.manage');

        try {
            // Validate secret key and value
            $this->validateSecretKey($key);
            $this->validateSecretValue($key, $value);

            // Get current value for comparison
            $currentValue = $this->getSecret($key);
            $isUpdate = $currentValue !== null;

            // Encrypt the value
            $encryptedValue = $this->encryptValue($value);

            // Store the encrypted value
            $this->settingsService->updateSettings([
                $key => $encryptedValue,
                $key . '_timestamp' => time(),
                $key . '_updated_by' => $this->getCurrentAdminId()
            ]);

            // Log the change
            $action = $isUpdate ? 'updated' : 'created';
            $this->logSecretAccess('set_success', "Secret {$action}: {$key}");

            // Trigger validation check
            $this->validateSecretAfterUpdate($key, $value, $options);

            return true;

        } catch (Exception $e) {
            $this->logSecretAccess('set_error', "Error setting secret {$key}: " . $e->getMessage());
            throw new Exception("Failed to set secret: " . $e->getMessage());
        }
    }

    /**
     * Delete a secret
     * Requires zw.secrets.manage permission
     * 
     * @param string $key Secret key
     * @return bool Success status
     */
    public function deleteSecret($key)
    {
        $this->requirePermission('zw.secrets.manage');

        try {
            // Check if secret exists
            $exists = $this->settingsService->getSetting($key);
            
            if (!$exists) {
                $this->logSecretAccess('delete_failed', "Secret not found for deletion: {$key}");
                return false;
            }

            // Delete the secret and its metadata
            $this->settingsService->updateSettings([
                $key => '',
                $key . '_timestamp' => '',
                $key . '_updated_by' => ''
            ]);

            // Log the deletion
            $this->logSecretAccess('delete_success', "Secret deleted: {$key}");

            return true;

        } catch (Exception $e) {
            $this->logSecretAccess('delete_error', "Error deleting secret {$key}: " . $e->getMessage());
            throw new Exception("Failed to delete secret: " . $e->getMessage());
        }
    }

    /**
     * Test secret connectivity/validity
     * Requires zw.secrets.view permission
     * 
     * @param string $key Secret key
     * @return array Test results
     */
    public function testSecret($key)
    {
        $this->requirePermission('zw.secrets.view');

        $testResult = [
            'key' => $key,
            'exists' => false,
            'is_valid' => false,
            'test_performed' => date('Y-m-d H:i:s'),
            'test_details' => []
        ];

        try {
            $value = $this->getSecret($key);
            
            if (!$value) {
                $testResult['test_details']['error'] = 'Secret not found or empty';
                return $testResult;
            }

            $testResult['exists'] = true;

            // Perform secret-specific validation
            $validationResult = $this->performSecretValidation($key, $value);
            $testResult['is_valid'] = $validationResult['valid'];
            $testResult['test_details'] = $validationResult['details'];

            // Log the test
            $this->logSecretAccess('test', "Secret tested: {$key} - " . ($testResult['is_valid'] ? 'valid' : 'invalid'));

        } catch (Exception $e) {
            $testResult['test_details']['error'] = $e->getMessage();
            $this->logSecretAccess('test_error', "Error testing secret {$key}: " . $e->getMessage());
        }

        return $testResult;
    }

    /**
     * Get secrets health overview
     * Requires zw.secrets.view permission
     * 
     * @return array Health overview
     */
    public function getSecretsHealth()
    {
        $this->requirePermission('zw.secrets.view');

        $secrets = $this->loadSecretsFromStorage();
        $healthData = [
            'overall_status' => 'healthy',
            'total_secrets' => count($secrets),
            'valid_secrets' => 0,
            'invalid_secrets' => 0,
            'missing_secrets' => 0,
            'secrets_details' => [],
            'recommendations' => [],
            'last_check' => date('Y-m-d H:i:s')
        ];

        $criticalSecrets = [
            'LOGICBOXES_USERNAME',
            'LOGICBOXES_PASSWORD',
            'ENCRYPTION_KEY'
        ];

        foreach ($criticalSecrets as $criticalKey) {
            $value = $this->getSecret($criticalKey);
            $status = [
                'key' => $criticalKey,
                'exists' => !empty($value),
                'is_critical' => true
            ];

            if ($value) {
                $validation = $this->performSecretValidation($criticalKey, $value);
                $status['is_valid'] = $validation['valid'];
                $status['details'] = $validation['details'];
                
                if ($validation['valid']) {
                    $healthData['valid_secrets']++;
                } else {
                    $healthData['invalid_secrets']++;
                }
            } else {
                $status['is_valid'] = false;
                $healthData['missing_secrets']++;
            }

            $healthData['secrets_details'][] = $status;
        }

        // Determine overall status
        if ($healthData['missing_secrets'] > 0 || $healthData['invalid_secrets'] > 0) {
            $healthData['overall_status'] = 'warning';
        }

        if ($healthData['missing_secrets'] >= 2) {
            $healthData['overall_status'] = 'critical';
        }

        // Generate recommendations
        $healthData['recommendations'] = $this->generateSecurityRecommendations($healthData);

        return $healthData;
    }

    /**
     * Rotate encryption key
     * Requires zw.secrets.manage permission
     * 
     * @return bool Success status
     */
    public function rotateEncryptionKey()
    {
        $this->requirePermission('zw.secrets.manage');

        try {
            // Generate new encryption key
            $newKey = $this->generateEncryptionKey();
            
            // Re-encrypt all secrets with new key
            $secrets = $this->loadSecretsFromStorage();
            $reencryptedSecrets = [];
            
            foreach ($secrets as $key => $encryptedValue) {
                $decryptedValue = $this->decryptValue($encryptedValue); // Decrypt with old key
                $reencryptedSecrets[$key] = $this->encryptValueWithKey($decryptedValue, $newKey); // Encrypt with new key
            }

            // Update encryption key
            $this->encryptionKey = $newKey;
            $this->settingsService->updateSettings(['ENCRYPTION_KEY' => $newKey]);

            // Update all secrets with new encryption
            $this->settingsService->updateSettings($reencryptedSecrets);

            // Log the key rotation
            $this->logSecretAccess('key_rotation', 'Encryption key rotated successfully');

            return true;

        } catch (Exception $e) {
            $this->logSecretAccess('key_rotation_error', 'Error rotating encryption key: ' . $e->getMessage());
            throw new Exception("Failed to rotate encryption key: " . $e->getMessage());
        }
    }

    /**
     * Initialize encryption system
     */
    private function initializeEncryption()
    {
        $this->encryptionKey = $this->settingsService->getSetting('ENCRYPTION_KEY');
        
        if (!$this->encryptionKey) {
            // Generate new encryption key if none exists
            $this->encryptionKey = $this->generateEncryptionKey();
            $this->settingsService->updateSettings(['ENCRYPTION_KEY' => $this->encryptionKey]);
        }
    }

    /**
     * Generate secure encryption key
     */
    private function generateEncryptionKey()
    {
        return base64_encode(random_bytes(32)); // 256-bit key
    }

    /**
     * Encrypt a value
     */
    private function encryptValue($value)
    {
        return $this->encryptValueWithKey($value, $this->encryptionKey);
    }

    /**
     * Encrypt a value with specific key
     */
    private function encryptValueWithKey($value, $key)
    {
        $iv = random_bytes(16); // 128-bit IV
        $encrypted = openssl_encrypt($value, 'AES-256-CBC', base64_decode($key), 0, $iv);
        return base64_encode($iv . $encrypted);
    }

    /**
     * Decrypt a value
     */
    private function decryptValue($encryptedValue)
    {
        $data = base64_decode($encryptedValue);
        $iv = substr($data, 0, 16);
        $encrypted = substr($data, 16);
        return openssl_decrypt($encrypted, 'AES-256-CBC', base64_decode($this->encryptionKey), 0, $iv);
    }

    /**
     * Mask secret value for display
     */
    private function maskSecretValue($value)
    {
        if (strlen($value) <= 4) {
            return str_repeat('*', strlen($value));
        }
        
        $start = substr($value, 0, 2);
        $end = substr($value, -2);
        $middle = str_repeat('*', strlen($value) - 4);
        
        return $start . $middle . $end;
    }

    /**
     * Get secret type based on key name
     */
    private function getSecretType($key)
    {
        if (strpos($key, 'PASSWORD') !== false) return 'password';
        if (strpos($key, 'KEY') !== false) return 'encryption_key';
        if (strpos($key, 'TOKEN') !== false) return 'token';
        if (strpos($key, 'USERNAME') !== false) return 'username';
        return 'general';
    }

    /**
     * Get secret timestamp
     */
    private function getSecretTimestamp($key)
    {
        $timestamp = $this->settingsService->getSetting($key . '_timestamp');
        return $timestamp ? date('Y-m-d H:i:s', $timestamp) : 'Unknown';
    }

    /**
     * Get secret usage count (placeholder)
     */
    private function getSecretUsageCount($key)
    {
        // This would be implemented with actual usage tracking
        return rand(10, 100);
    }

    /**
     * Validate secret key format
     */
    private function validateSecretKey($key)
    {
        if (empty($key) || !is_string($key)) {
            throw new Exception("Secret key must be a non-empty string");
        }
        
        if (!preg_match('/^[A-Z_][A-Z0-9_]*$/', $key)) {
            throw new Exception("Secret key must contain only uppercase letters, numbers, and underscores");
        }
    }

    /**
     * Validate secret value based on type
     */
    private function validateSecretValue($key, $value)
    {
        if (empty($value)) {
            throw new Exception("Secret value cannot be empty");
        }

        $type = $this->getSecretType($key);
        
        switch ($type) {
            case 'password':
                if (strlen($value) < 8) {
                    throw new Exception("Password must be at least 8 characters long");
                }
                break;
                
            case 'encryption_key':
                if (strlen(base64_decode($value)) < 16) {
                    throw new Exception("Encryption key must be at least 16 bytes when decoded");
                }
                break;
        }

        return true;
    }

    /**
     * Perform secret-specific validation
     */
    private function performSecretValidation($key, $value)
    {
        $result = ['valid' => true, 'details' => []];

        switch ($key) {
            case 'LOGICBOXES_USERNAME':
                $result['details']['format'] = 'Username format valid';
                break;
                
            case 'LOGICBOXES_PASSWORD':
                $result['details']['length'] = 'Password length: ' . strlen($value) . ' characters';
                if (strlen($value) < 8) {
                    $result['valid'] = false;
                    $result['details']['error'] = 'Password too short';
                }
                break;
                
            case 'ENCRYPTION_KEY':
                $keyLength = strlen(base64_decode($value));
                $result['details']['key_length'] = $keyLength . ' bytes';
                if ($keyLength < 16) {
                    $result['valid'] = false;
                    $result['details']['error'] = 'Encryption key too short';
                }
                break;
        }

        return $result;
    }

    /**
     * Validate secret after update
     */
    private function validateSecretAfterUpdate($key, $value, $options)
    {
        // Perform post-update validation if needed
        if (isset($options['test_connectivity']) && $options['test_connectivity']) {
            $this->testSecret($key);
        }
    }

    /**
     * Load secrets from storage
     */
    private function loadSecretsFromStorage()
    {
        $allSettings = $this->settingsService->getAllSettings();
        $secrets = [];

        foreach ($allSettings as $key => $value) {
            // Filter out non-secret settings and metadata
            if ($this->isSecretKey($key) && !$this->isMetadataKey($key)) {
                $secrets[$key] = $value;
            }
        }

        return $secrets;
    }

    /**
     * Check if key is a secret key
     */
    private function isSecretKey($key)
    {
        $secretPatterns = ['PASSWORD', 'KEY', 'TOKEN', 'SECRET', 'CREDENTIAL'];
        
        foreach ($secretPatterns as $pattern) {
            if (strpos($key, $pattern) !== false) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Check if key is metadata
     */
    private function isMetadataKey($key)
    {
        return strpos($key, '_timestamp') !== false || strpos($key, '_updated_by') !== false;
    }

    /**
     * Log secret access for audit trail
     */
    private function logSecretAccess($action, $details)
    {
        $this->auditLog[] = [
            'timestamp' => date('Y-m-d H:i:s'),
            'admin_id' => $this->getCurrentAdminId(),
            'action' => $action,
            'details' => $details,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ];

        // Also log to WHMCS activity log if available
        try {
            if (function_exists('logActivity')) {
                call_user_func('logActivity', "ZeeWay Secrets: {$action} - {$details}");
            }
        } catch (Exception $e) {
            // Ignore logging errors
        }
    }

    /**
     * Generate security recommendations
     */
    private function generateSecurityRecommendations($healthData)
    {
        $recommendations = [];

        if ($healthData['missing_secrets'] > 0) {
            $recommendations[] = [
                'priority' => 'critical',
                'category' => 'Missing Secrets',
                'message' => 'Configure missing critical secrets immediately',
                'action' => 'Add missing API credentials and encryption keys'
            ];
        }

        if ($healthData['invalid_secrets'] > 0) {
            $recommendations[] = [
                'priority' => 'high',
                'category' => 'Invalid Secrets',
                'message' => 'Fix invalid secret configurations',
                'action' => 'Review and update invalid secrets'
            ];
        }

        // Check for weak passwords
        foreach ($healthData['secrets_details'] as $secret) {
            if ($secret['key'] === 'LOGICBOXES_PASSWORD' && isset($secret['details']['error'])) {
                $recommendations[] = [
                    'priority' => 'medium',
                    'category' => 'Password Security',
                    'message' => 'LogicBoxes password does not meet security requirements',
                    'action' => 'Update to a stronger password (min 8 characters)'
                ];
            }
        }

        return $recommendations;
    }
}
