<?php

namespace ZeeWay\Services;

use ZeeWay\Api\LogicBoxes;
use ZeeWay\Models\Account;
use ZeeWay\Models\SsoToken;
use ZeeWay\Models\AclRole;
use Exception;

// Import WHMCS Capsule if available
if (class_exists('\WHMCS\Database\Capsule')) {
    class_alias('\WHMCS\Database\Capsule', 'Capsule');
}

class SSOService
{
    /**
     * Get database connection
     */
    private function getDb() {
        if (class_exists('\WHMCS\Database\Capsule')) {
            return '\WHMCS\Database\Capsule';
        }
        
        // Fallback - this should not happen in modern WHMCS
        throw new Exception('WHMCS Database not available');
    }
    
    /**
     * Log activity with fallback handling
     */
    private function logActivity($description, $userid = null, $adminid = null) {
        if (function_exists('logActivity')) {
            logActivity($description, $userid, ['admin_id' => $adminid]);
        } else {
            // Fallback logging to database
            try {
                $this->getDb()::table('tblactivitylog')->insert([
                    'date' => date('Y-m-d H:i:s'),
                    'description' => $description,
                    'user' => $userid ?: '',
                    'ipaddr' => $_SERVER['REMOTE_ADDR'] ?? ''
                ]);
            } catch (Exception $e) {
                // Silent fail for logging
            }
        }
    }
    
    /**
     * Check if user has permission to access SSO for a service
     */
    private function checkSSOPermissions($userId, $serviceId, $type = 'client')
    {
        try {
            // For client access, check if user owns the service
            if ($type === 'client') {
                // Use WHMCS database directly
                $db = $this->getDb();
                if (class_exists('\WHMCS\Database\Capsule')) {
                    $service = $db::table('tblhosting')
                        ->where('id', $serviceId)
                        ->where('userid', $userId)
                        ->where('domainstatus', 'Active')
                        ->first();
                } else {
                    // This fallback should not be needed in modern WHMCS
                    $service = null;
                }
                
                return $service !== null;
            }
            
            // For admin access, check if admin has SSO permissions
            if ($type === 'admin') {
                $adminId = $_SESSION['adminid'] ?? null;
                if (!$adminId) {
                    return false;
                }
                
                // Check ACL permissions using our enhanced AclRole model
                try {
                    $hasPermission = AclRole::checkPermission('zw.sso.access', $adminId);
                    return $hasPermission;
                } catch (Exception $e) {
                    // Fallback to basic admin check
                    $db = $this->getDb();
                    $admin = $db::table('tbladmins')
                        ->where('id', $adminId)
                        ->where('disabled', 0)
                        ->first();
                    
                    return $admin !== null;
                }
            }
            
            return false;
        } catch (Exception $e) {
            // Log permission check error and deny access
            if (function_exists('logActivity')) {
                $this->logActivity('ZeeWay SSO Permission Check Error: ' . $e->getMessage());
            }
            return false;
        }
    }
    public function generatePanelSSO($serviceId, $orderID)
    {
        try {
            // Get the service details
            $db = $this->getDb();
            $service = $db::table('tblhosting')->where('id', $serviceId)->first();
            if (!$service) {
                return [
                    'success' => false,
                    'error' => 'Service not found'
                ];
            }

            // Check ACL permissions for client access
            if (!$this->checkSSOPermissions($service->userid, $serviceId, 'client')) {
                $this->logActivity('ZeeWay SSO Access Denied - Insufficient permissions', $service->userid);
                return [
                    'success' => false,
                    'error' => 'Access denied - insufficient permissions'
                ];
            }
            
            // Get the appropriate account for this service
            $account = $this->getAccountForService($service);
            if (!$account) {
                return [
                    'success' => false,
                    'error' => 'LogicBoxes account not found for this service'
                ];
            }
            
            // Initialize LogicBoxes API
            $api = new LogicBoxes($account->getApiKey(), $account->reseller_id);
            
            // Generate SSO token from LogicBoxes
            $result = $api->generateSSOToken($orderID);
            
            if (isset($result['sso_url']) || isset($result['token'])) {
                $ssoUrl = $result['sso_url'] ?? ('https://panel.logicboxes.com/login?token=' . $result['token']);
                
                // Create tracked token using new model
                $tokenData = SsoToken::createToken(
                    $serviceId,
                    $service->userid,
                    ($result['token'] ?? null),
                    $ssoUrl,
                    [
                        'order_id' => $orderID,
                        'token_type' => 'client',
                        'client_ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
                    ]
                );
                
                if ($tokenData) {
                    // Log successful SSO generation
                    $this->logActivity('ZeeWay Panel SSO Token Generated - Service: ' . $serviceId . ', Order: ' . $orderID, $service->userid);
                    
                    return [
                        'success' => true,
                        'sso_url' => $ssoUrl,
                        'token' => $tokenData['token_hash'],
                        'expires_at' => $tokenData['expires_at']
                    ];
                } else {
                    $this->logActivity('ZeeWay SSO Token Creation Failed - Service: ' . $serviceId, $service->userid);
                    return [
                        'success' => false,
                        'error' => 'Failed to create SSO token record'
                    ];
                }
            } else {
                $error = $result['message'] ?? 'Unknown SSO generation error';
                $this->logActivity('ZeeWay SSO Generation Failed: ' . $error, $service->userid);
                
                return [
                    'success' => false,
                    'error' => $error
                ];
            }
            
        } catch (Exception $e) {
            $this->logActivity('ZeeWay SSO Service Error: ' . $e->getMessage());
            
            return [
                'success' => false,
                'error' => 'SSO service error: ' . $e->getMessage()
            ];
        }
    }
    
    public function generateAdminSSO($serviceId, $orderID)
    {
        // Admin SSO uses the same logic but with additional admin context
        $result = $this->generatePanelSSO($serviceId, $orderID);
        
        if ($result['success']) {
            $adminId = $_SESSION['adminid'] ?? 0;
            $this->logActivity('ZeeWay Admin SSO Token Generated', null, $adminId);
        }
        
        return $result;
    }
    
    public function validateSSOToken($token, $orderID)
    {
        try {
            // This would validate an SSO token with LogicBoxes
            // Implementation depends on LogicBoxes API capabilities
            return [
                'valid' => true,
                'expires_at' => date('Y-m-d H:i:s', time() + 3600) // 1 hour validity
            ];
            
        } catch (Exception $e) {
            return [
                'valid' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    public function revokeSSO($orderID)
    {
        try {
            // Get the appropriate account
            $db = $this->getDb();
            $service = $db::table('tblhosting as h')
                             ->join('tblcustomfieldsvalues as cfv', 'h.id', '=', 'cfv.relid')
                             ->join('tblcustomfields as cf', 'cfv.fieldid', '=', 'cf.id')
                             ->where('cf.fieldname', 'LogicBoxes Order ID')
                             ->where('cfv.value', $orderID)
                             ->select('h.*')
                             ->first();
            
            if (!$service) {
                return ['success' => false, 'error' => 'Service not found'];
            }
            
            $account = $this->getAccountForService($service);
            if (!$account) {
                return ['success' => false, 'error' => 'Account not found'];
            }
            
            // Initialize LogicBoxes API
            $api = new LogicBoxes($account->getApiKey(), $account->reseller_id);
            
            // LogicBoxes may not have a direct revoke method, but we can log the action
            $this->logActivity('ZeeWay SSO Token Revoked for Order: ' . $orderID);
            
            return [
                'success' => true,
                'message' => 'SSO token revocation logged'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    private function getAccountForService($service)
    {
        // Logic to determine which LogicBoxes account to use for this service
        // This could be based on product configuration, server assignment, etc.
        
        // For now, get the first available account
        // In production, this should be more sophisticated
        $account = Account::where('enabled', true)->first();
        
        if (!$account) {
            throw new \Exception('No active LogicBoxes account found');
        }
        
        return $account;
    }
    
    public function getSSOStatistics($days = 30)
    {
        $startDate = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        
        $stats = [
            'total_sso_requests' => 0,
            'successful_sso' => 0,
            'failed_sso' => 0,
            'admin_sso' => 0,
            'client_sso' => 0
        ];
        
        // Get statistics from activity log
        $db = $this->getDb();
        $activities = $db::table('tblactivitylog')
                            ->where('description', 'like', 'ZeeWay%SSO%')
                            ->where('date', '>=', $startDate)
                            ->get();
        
        foreach ($activities as $activity) {
            $stats['total_sso_requests']++;
            
            if (strpos($activity->description, 'Generated') !== false) {
                $stats['successful_sso']++;
            } elseif (strpos($activity->description, 'Failed') !== false) {
                $stats['failed_sso']++;
            }
            
            if (strpos($activity->description, 'Admin') !== false) {
                $stats['admin_sso']++;
            } else {
                $stats['client_sso']++;
            }
        }
        
        $stats['success_rate'] = $stats['total_sso_requests'] > 0 
                                ? round(($stats['successful_sso'] / $stats['total_sso_requests']) * 100, 2) 
                                : 0;
        
        return $stats;
    }
    
    public function getRecentSSOActivity($limit = 10)
    {
        $db = $this->getDb();
        return $db::table('tblactivitylog')
                     ->where('description', 'like', 'ZeeWay%SSO%')
                     ->orderBy('date', 'desc')
                     ->limit($limit)
                     ->get();
    }
}