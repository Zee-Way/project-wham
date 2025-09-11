<?php

namespace ZeeWay\Services;

use ZeeWay\Models\HealthCheck;
use ZeeWay\Models\Account;
use ZeeWay\Api\LogicBoxes;

class HealthMonitor
{
    private $thresholds = [
        'ok' => 800,     // < 800ms
        'warn' => 2000,  // 800-2000ms
        'fail' => 2000   // > 2000ms or error
    ];
    
    public function runHealthChecks($accountId = null)
    {
        $accounts = $accountId ? [Account::find($accountId)] : Account::all();
        $results = [];
        
        foreach ($accounts as $account) {
            $results[$account->id] = [
                'lb_api' => $this->checkLogicBoxesApi($account),
                'panel_sso' => $this->checkPanelSSO($account)
            ];
        }
        
        return $results;
    }
    
    private function checkLogicBoxesApi($account)
    {
        $startTime = microtime(true);
        
        try {
            $api = new LogicBoxes($account->getApiKey(), $account->reseller_id);
            $result = $api->testConnection();
            
            $latency = round((microtime(true) - $startTime) * 1000);
            $status = $this->determineStatus($latency, $result['success']);
            
            $check = HealthCheck::recordCheck(
                'lb_api',
                $account->id,
                $status,
                $latency,
                $result['message']
            );
            
            // Check if we need to alert
            if ($status === 'fail') {
                $this->handleFailureAlert('lb_api', $account, $latency, $result['message']);
            }
            
            return [
                'status' => $status,
                'latency_ms' => $latency,
                'message' => $result['message'],
                'success' => $result['success']
            ];
            
        } catch (Exception $e) {
            $latency = round((microtime(true) - $startTime) * 1000);
            
            HealthCheck::recordCheck(
                'lb_api',
                $account->id,
                'fail',
                $latency,
                'Exception: ' . $e->getMessage()
            );
            
            $this->handleFailureAlert('lb_api', $account, $latency, $e->getMessage());
            
            return [
                'status' => 'fail',
                'latency_ms' => $latency,
                'message' => $e->getMessage(),
                'success' => false
            ];
        }
    }
    
    private function checkPanelSSO($account)
    {
        $startTime = microtime(true);
        
        try {
            $api = new LogicBoxes($account->getApiKey(), $account->reseller_id);
            
            // Try to generate an SSO token for a test order (if available)
            $testOrderId = $this->getTestOrderId($account);
            if (!$testOrderId) {
                return [
                    'status' => 'warn',
                    'latency_ms' => 0,
                    'message' => 'No test order available for SSO check',
                    'success' => false
                ];
            }
            
            $ssoResult = $api->generateSSOToken($testOrderId);
            $latency = round((microtime(true) - $startTime) * 1000);
            
            $success = isset($ssoResult['sso_url']) || isset($ssoResult['token']);
            $status = $this->determineStatus($latency, $success);
            
            HealthCheck::recordCheck(
                'panel_sso',
                $account->id,
                $status,
                $latency,
                $success ? 'SSO token generated successfully' : 'Failed to generate SSO token'
            );
            
            if ($status === 'fail') {
                $this->handleFailureAlert('panel_sso', $account, $latency, 'SSO token generation failed');
            }
            
            return [
                'status' => $status,
                'latency_ms' => $latency,
                'message' => $success ? 'SSO working' : 'SSO failed',
                'success' => $success
            ];
            
        } catch (Exception $e) {
            $latency = round((microtime(true) - $startTime) * 1000);
            
            HealthCheck::recordCheck(
                'panel_sso',
                $account->id,
                'fail',
                $latency,
                'Exception: ' . $e->getMessage()
            );
            
            $this->handleFailureAlert('panel_sso', $account, $latency, $e->getMessage());
            
            return [
                'status' => 'fail',
                'latency_ms' => $latency,
                'message' => $e->getMessage(),
                'success' => false
            ];
        }
    }
    
    private function determineStatus($latency, $success)
    {
        if (!$success) {
            return 'fail';
        }
        
        if ($latency < $this->thresholds['ok']) {
            return 'ok';
        } elseif ($latency < $this->thresholds['warn']) {
            return 'warn';
        } else {
            return 'fail';
        }
    }
    
    private function getTestOrderId($account)
    {
        // Get a sample active WordPress hosting order for testing
        $order = \WHMCS\Database\Capsule::table('tblhosting as h')
            ->join('tblcustomfieldsvalues as cfv', 'h.id', '=', 'cfv.relid')
            ->join('tblcustomfields as cf', 'cfv.fieldid', '=', 'cf.id')
            ->where('h.domainstatus', 'Active')
            ->where('h.server', 'LIKE', '%' . $account->reseller_id . '%')
            ->where('cf.fieldname', 'LB Order ID')
            ->value('cfv.value');
        
        return $order;
    }
    
    private function handleFailureAlert($checkType, $account, $latency, $message)
    {
        // Check if this is a consecutive failure that warrants an alert
        $consecutiveFailures = HealthCheck::getFailureStreaks($account->id, $checkType);
        
        if (!HealthCheck::shouldAlert($account->id, $checkType)) {
            return; // Not enough consecutive failures yet
        }
        
        // Create a support ticket
        $this->createAlertTicket($checkType, $account, $latency, $message, $consecutiveFailures);
        
        // Send email alert
        $this->sendEmailAlert($checkType, $account, $latency, $message, $consecutiveFailures);
        
        // Send webhook if configured
        $this->sendWebhookAlert($checkType, $account, $latency, $message, $consecutiveFailures);
    }
    
    private function createAlertTicket($checkType, $account, $latency, $message, $consecutiveFailures)
    {
        $subject = 'ZeeWay Health Alert: ' . ucfirst($checkType) . ' Failed';
        $ticketMessage = "Health check failure detected:\n\n";
        $ticketMessage .= "Check Type: " . $checkType . "\n";
        $ticketMessage .= "Account: " . $account->label . " (ID: " . $account->id . ")\n";
        $ticketMessage .= "Consecutive Failures: " . $consecutiveFailures . "\n";
        $ticketMessage .= "Latency: " . $latency . "ms\n";
        $ticketMessage .= "Error: " . $message . "\n\n";
        $ticketMessage .= "Please investigate this issue immediately.";
        
        // Create ticket using WHMCS API
        $command = 'OpenTicket';
        $postData = [
            'deptid' => 1, // Support department
            'subject' => $subject,
            'message' => $ticketMessage,
            'priority' => 'High',
            'clientid' => 1, // Admin client
            'name' => 'ZeeWay Health Monitor',
            'email' => 'admin@' . $_SERVER['HTTP_HOST']
        ];
        
        try {
            $results = localAPI($command, $postData);
            if ($results['result'] === 'success') {
                logActivity('ZeeWay Health Alert ticket created: ' . $results['id']);
            }
        } catch (Exception $e) {
            logActivity('ZeeWay Failed to create alert ticket: ' . $e->getMessage());
        }
    }
    
    private function sendEmailAlert($checkType, $account, $latency, $message, $consecutiveFailures)
    {
        $adminEmails = $this->getAdminEmails();
        
        foreach ($adminEmails as $email) {
            $emailData = [
                'check_type' => $checkType,
                'account_label' => $account->label,
                'account_id' => $account->id,
                'consecutive_failures' => $consecutiveFailures,
                'latency_ms' => $latency,
                'error_message' => $message,
                'timestamp' => date('Y-m-d H:i:s')
            ];
            
            // Send using WHMCS email system
            sendAdminMessage('ZeeWay Health Alert', $emailData, $email);
        }
    }
    
    private function sendWebhookAlert($checkType, $account, $latency, $message, $consecutiveFailures)
    {
        $webhookUrl = \WHMCS\Database\Capsule::table('tbladdonmodules')
            ->where('module', 'zeeway')
            ->where('setting', 'webhook_url')
            ->value('value');
        
        if (!$webhookUrl) {
            return;
        }
        
        $payload = [
            'event' => 'health_alert',
            'check_type' => $checkType,
            'account' => [
                'id' => $account->id,
                'label' => $account->label,
                'reseller_id' => $account->reseller_id
            ],
            'alert' => [
                'consecutive_failures' => $consecutiveFailures,
                'latency_ms' => $latency,
                'message' => $message,
                'timestamp' => time()
            ]
        ];
        
        try {
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => $webhookUrl,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'User-Agent: ZeeWay-WHMCS-Health-Monitor/1.0'
                ],
                CURLOPT_TIMEOUT => 10,
                CURLOPT_RETURNTRANSFER => true
            ]);
            
            $response = curl_exec($curl);
            $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);
            
            if ($httpCode >= 200 && $httpCode < 300) {
                logActivity('ZeeWay Health Alert webhook sent successfully');
            } else {
                logActivity('ZeeWay Health Alert webhook failed with HTTP ' . $httpCode);
            }
        } catch (Exception $e) {
            logActivity('ZeeWay Health Alert webhook error: ' . $e->getMessage());
        }
    }
    
    private function getAdminEmails()
    {
        return \WHMCS\Database\Capsule::table('tbladmins')
                                      ->where('disabled', 0)
                                      ->pluck('email')
                                      ->toArray();
    }
    
    public function getHealthSummary($accountId, $days = 14)
    {
        return HealthCheck::getHealthSummary($accountId, $days);
    }
    
    public function getHealthHistory($accountId, $checkType, $days = 14)
    {
        return HealthCheck::where('account_id', $accountId)
                         ->where('check_type', $checkType)
                         ->where('checked_at', '>', date('Y-m-d H:i:s', strtotime("-{$days} days")))
                         ->orderBy('checked_at', 'desc')
                         ->get();
    }
    
    public function setThresholds($ok, $warn, $fail)
    {
        $this->thresholds = [
            'ok' => $ok,
            'warn' => $warn,
            'fail' => $fail
        ];
    }
    
    public function getThresholds()
    {
        return $this->thresholds;
    }
}
