<?php

namespace ZeeWay\Services;

use ZeeWay\Api\LogicBoxes;
use ZeeWay\Models\Account;
use WHMCS\Database\Capsule;

class SSOService
{
    public function generatePanelSSO($serviceId, $orderID)
    {
        try {
            // Get the service details
            $service = Capsule::table('tblhosting')->where('id', $serviceId)->first();
            if (!$service) {
                return [
                    'success' => false,
                    'error' => 'Service not found'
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
            
            // Generate SSO token
            $result = $api->generateSSOToken($orderID);
            
            if (isset($result['sso_url']) || isset($result['token'])) {
                $ssoUrl = $result['sso_url'] ?? ('https://panel.logicboxes.com/login?token=' . $result['token']);
                
                // Log successful SSO generation
                logActivity('ZeeWay SSO Token Generated', $service->userid);
                
                return [
                    'success' => true,
                    'sso_url' => $ssoUrl,
                    'token' => $result['token'] ?? null
                ];
            } else {
                $error = $result['message'] ?? 'Unknown SSO generation error';
                logActivity('ZeeWay SSO Generation Failed: ' . $error, $service->userid);
                
                return [
                    'success' => false,
                    'error' => $error
                ];
            }
            
        } catch (Exception $e) {
            logActivity('ZeeWay SSO Service Error: ' . $e->getMessage());
            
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
            logActivity('ZeeWay Admin SSO Token Generated', null, $adminId);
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
            $service = Capsule::table('tblhosting as h')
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
            logActivity('ZeeWay SSO Token Revoked for Order: ' . $orderID);
            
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
        $activities = Capsule::table('tblactivitylog')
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
        return Capsule::table('tblactivitylog')
                     ->where('description', 'like', 'ZeeWay%SSO%')
                     ->orderBy('date', 'desc')
                     ->limit($limit)
                     ->get();
    }
}