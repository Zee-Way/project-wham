<?php

namespace ZeeWay\Services;

use ZeeWay\Models\Secret;
use ZeeWay\Models\AclRole;

use ZeeWay\Helpers\PathHelper;

class SecretService
{
    public function createSecret($name, $value, $rotationDays = 90)
    {
        AclRole::requirePermission('zeeway.editSecrets');
        
        return Secret::createSecret($name, $value, $rotationDays);
    }
    
    public function updateSecret($secretId, $newValue)
    {
        AclRole::requirePermission('zeeway.editSecrets');
        
        $secret = Secret::findOrFail($secretId);
        $secret->updateValue($newValue);
        
        return $secret;
    }
    
    public function rotateSecret($secretId, $newValue)
    {
        AclRole::requirePermission('zeeway.editSecrets');
        
        $secret = Secret::findOrFail($secretId);
        $oldValue = $secret->getDecryptedValue();
        
        $secret->updateValue($newValue);
        
        // Log rotation activity
        logActivity('ZeeWay Secret Rotated: ' . $secret->name . ' (Previous value replaced)', $_SESSION['adminid'] ?? 0);
        
        return [
            'success' => true,
            'message' => 'Secret rotated successfully',
            'old_value_length' => strlen($oldValue),
            'new_value_length' => strlen($newValue)
        ];
    }
    
    public function revealSecret($secretId, $reason = '')
    {
        AclRole::requirePermission('zeeway.viewSecrets');
        
        $secret = Secret::findOrFail($secretId);
        
        if (!$secret->canBeRevealed()) {
            throw new \Exception('Access denied to reveal secret');
        }
        
        // Log access with reason
        $adminId = $_SESSION['adminid'] ?? 0;
        $logMessage = 'ZeeWay Secret Revealed: ' . $secret->name;
        if (!empty($reason)) {
            $logMessage .= ' (Reason: ' . $reason . ')';
        }
        
        logActivity($logMessage, $adminId);
        $secret->logAccess($adminId);
        
        return [
            'success' => true,
            'value' => $secret->getDecryptedValue(),
            'name' => $secret->name,
            'last_rotated' => $secret->last_rotated_at ? $secret->last_rotated_at->format('Y-m-d H:i:s') : 'Never'
        ];
    }
    
    public function deleteSecret($secretId)
    {
        AclRole::requirePermission('zeeway.editSecrets');
        
        $secret = Secret::findOrFail($secretId);
        
        // Check if secret is being used by any accounts
        $accountsUsing = $secret->accounts()->count();
        if ($accountsUsing > 0) {
            throw new \Exception('Cannot delete secret: it is being used by ' . $accountsUsing . ' account(s)');
        }
        
        $secretName = $secret->name;
        $secret->delete();
        
        logActivity('ZeeWay Secret Deleted: ' . $secretName, $_SESSION['adminid'] ?? 0);
        
        return ['success' => true, 'message' => 'Secret deleted successfully'];
    }
    
    public function checkRotationReminders()
    {
        $secretsNeedingRotation = Secret::getSecretsNeedingRotation();
        
        if ($secretsNeedingRotation->isEmpty()) {
            return ['message' => 'No secrets need rotation', 'count' => 0];
        }
        
        $reminders = [];
        
        foreach ($secretsNeedingRotation as $secret) {
            $daysOverdue = $secret->getDaysUntilRotation() * -1;
            
            $reminder = [
                'secret_id' => $secret->id,
                'name' => $secret->name,
                'days_overdue' => $daysOverdue > 0 ? $daysOverdue : 0,
                'last_rotated' => $secret->last_rotated_at ? $secret->last_rotated_at->format('Y-m-d') : 'Never',
                'rotation_interval' => $secret->rotation_days . ' days'
            ];
            
            $reminders[] = $reminder;
        }
        
        // Send email reminders to admins
        $this->sendRotationReminders($reminders);
        
        // Create admin todo items
        $this->createRotationTodos($reminders);
        
        return [
            'message' => 'Rotation reminders processed',
            'count' => count($reminders),
            'reminders' => $reminders
        ];
    }
    
    private function sendRotationReminders($reminders)
    {
        if (empty($reminders)) {
            return;
        }
        
        $adminEmails = $this->getAdminEmails();
        
        foreach ($adminEmails as $email) {
            $emailData = [
                'reminder_count' => count($reminders),
                'reminders' => $reminders,
                'admin_url' => PathHelper::getAdminUrl('addonmodules.php?module=zeeway&action=secrets')
            ];
            
            // Send using WHMCS email system
            sendAdminMessage('ZeeWay Secret Rotation Reminder', $emailData, $email);
        }
        
        logActivity('ZeeWay Secret rotation reminders sent to ' . count($adminEmails) . ' admins');
    }
    
    private function createRotationTodos($reminders)
    {
        foreach ($reminders as $reminder) {
            $description = 'Rotate ZeeWay secret: ' . $reminder['name'];
            if ($reminder['days_overdue'] > 0) {
                $description .= ' (Overdue by ' . $reminder['days_overdue'] . ' days)';
            }
            
            // Create admin todo using WHMCS
            $command = 'CreateTodo';
            $postData = [
                'title' => 'ZeeWay Secret Rotation Required',
                'description' => $description,
                'priority' => $reminder['days_overdue'] > 7 ? 'High' : 'Medium',
                'duedate' => date('Y-m-d'),
                'admin' => 'System'
            ];
            
            try {
                localAPI($command, $postData);
            } catch (Exception $e) {
                logActivity('ZeeWay Failed to create rotation todo: ' . $e->getMessage());
            }
        }
    }
    
    public function generateRotationReport()
    {
        $allSecrets = Secret::all();
        $report = [
            'total_secrets' => $allSecrets->count(),
            'needs_rotation' => 0,
            'overdue' => 0,
            'healthy' => 0,
            'never_rotated' => 0,
            'details' => []
        ];
        
        foreach ($allSecrets as $secret) {
            $daysUntilRotation = $secret->getDaysUntilRotation();
            $needsRotation = $secret->needsRotation();
            
            $detail = [
                'id' => $secret->id,
                'name' => $secret->name,
                'last_rotated' => $secret->last_rotated_at ? $secret->last_rotated_at->format('Y-m-d H:i:s') : 'Never',
                'rotation_days' => $secret->rotation_days,
                'days_until_rotation' => $daysUntilRotation,
                'needs_rotation' => $needsRotation,
                'accounts_using' => $secret->accounts()->count()
            ];
            
            if (!$secret->last_rotated_at) {
                $report['never_rotated']++;
                $detail['status'] = 'never_rotated';
            } elseif ($daysUntilRotation < 0) {
                $report['overdue']++;
                $detail['status'] = 'overdue';
            } elseif ($needsRotation) {
                $report['needs_rotation']++;
                $detail['status'] = 'needs_rotation';
            } else {
                $report['healthy']++;
                $detail['status'] = 'healthy';
            }
            
            $report['details'][] = $detail;
        }
        
        return $report;
    }
    
    public function exportSecrets()
    {
        AclRole::requirePermission('zeeway.viewSecrets');
        
        $secrets = Secret::all();
        $export = [
            'export_date' => date('Y-m-d H:i:s'),
            'admin_id' => $_SESSION['adminid'] ?? 0,
            'secrets' => []
        ];
        
        foreach ($secrets as $secret) {
            $export['secrets'][] = [
                'name' => $secret->name,
                'rotation_days' => $secret->rotation_days,
                'last_rotated_at' => $secret->last_rotated_at ? $secret->last_rotated_at->format('Y-m-d H:i:s') : null,
                'value_masked' => $secret->getMaskedValue(8),
                'accounts_using' => $secret->accounts()->count()
            ];
        }
        
        // Log export activity
        logActivity('ZeeWay Secrets exported (masked values only)', $_SESSION['adminid'] ?? 0);
        
        return json_encode($export, JSON_PRETTY_PRINT);
    }
    
    public function getSecretUsage($secretId)
    {
        $secret = Secret::findOrFail($secretId);
        
        $usage = [
            'secret_name' => $secret->name,
            'accounts' => [],
            'last_accessed' => $this->getLastAccessTime($secretId),
            'total_accounts' => 0
        ];
        
        $accounts = $secret->accounts()->get();
        $usage['total_accounts'] = $accounts->count();
        
        foreach ($accounts as $account) {
            $usage['accounts'][] = [
                'id' => $account->id,
                'label' => $account->label,
                'reseller_id' => $account->reseller_id,
                'is_default' => $account->is_default == 1,
                'last_ip_check' => $account->last_ip_check_at ? $account->last_ip_check_at->format('Y-m-d H:i:s') : 'Never'
            ];
        }
        
        return $usage;
    }
    
    private function getLastAccessTime($secretId)
    {
        // Get last access from activity log
        $lastAccess = \WHMCS\Database\Capsule::table('tblactivitylog')
                                           ->where('description', 'like', '%ZeeWay Secret Accessed%')
                                           ->where('description', 'like', '%ID: ' . $secretId . '%')
                                           ->orderBy('date', 'desc')
                                           ->first();
        
        return $lastAccess ? $lastAccess->date : null;
    }
    
    private function getAdminEmails()
    {
        return \WHMCS\Database\Capsule::table('tbladmins')
                                      ->where('disabled', 0)
                                      ->pluck('email')
                                      ->toArray();
    }
    
    public function validateSecretStrength($value)
    {
        $issues = [];
        $score = 0;
        
        // Length check
        if (strlen($value) < 8) {
            $issues[] = 'Password should be at least 8 characters long';
        } else {
            $score += 10;
        }
        
        // Character variety
        if (preg_match('/[a-z]/', $value)) $score += 5;
        if (preg_match('/[A-Z]/', $value)) $score += 5;
        if (preg_match('/[0-9]/', $value)) $score += 5;
        if (preg_match('/[^a-zA-Z0-9]/', $value)) $score += 10;
        
        // Length bonus
        if (strlen($value) >= 12) $score += 10;
        if (strlen($value) >= 16) $score += 10;
        
        // Common patterns penalty
        if (preg_match('/(.)\1{2,}/', $value)) {
            $issues[] = 'Avoid repeating characters';
            $score -= 10;
        }
        
        if (preg_match('/123|abc|qwe|password|admin/i', $value)) {
            $issues[] = 'Avoid common patterns';
            $score -= 20;
        }
        
        $score = max(0, min(100, $score));
        
        $strength = 'weak';
        if ($score >= 70) $strength = 'strong';
        elseif ($score >= 40) $strength = 'medium';
        
        return [
            'score' => $score,
            'strength' => $strength,
            'issues' => $issues,
            'valid' => $score >= 40 && empty($issues)
        ];
    }
    
    public function validateServerIPAllowlist()
    {
        AclRole::requirePermission('zeeway.viewSecrets');
        
        $results = [];
        $serverIPs = $this->getServerIPs();
        
        // Get all accounts to check their allowlists
        $accounts = \ZeeWay\Models\Account::all();
        
        foreach ($accounts as $account) {
            try {
                $api = new \ZeeWay\Api\LogicBoxes($account->getApiKey(), $account->reseller_id);
                $allowlist = $api->getIPAllowlist();
                
                $accountResult = [
                    'account_id' => $account->id,
                    'account_label' => $account->label,
                    'server_ips' => $serverIPs,
                    'allowlist' => $allowlist['ips'] ?? [],
                    'status' => 'unknown',
                    'missing_ips' => [],
                    'extra_ips' => []
                ];
                
                // Check if server IPs are in allowlist
                $allowedIPs = $allowlist['ips'] ?? [];
                $missing = array_diff($serverIPs, $allowedIPs);
                $extra = array_diff($allowedIPs, $serverIPs);
                
                $accountResult['missing_ips'] = array_values($missing);
                $accountResult['extra_ips'] = array_values($extra);
                
                if (empty($missing)) {
                    $accountResult['status'] = 'valid';
                } else {
                    $accountResult['status'] = 'invalid';
                }
                
                $results[] = $accountResult;
                
                // Update account's last IP check
                $account->last_ip_check_at = date('Y-m-d H:i:s');
                $account->save();
                
            } catch (Exception $e) {
                $results[] = [
                    'account_id' => $account->id,
                    'account_label' => $account->label,
                    'status' => 'error',
                    'error' => $e->getMessage()
                ];
            }
        }
        
        // Log the validation check
        logActivity('ZeeWay IP Allowlist validation performed', $_SESSION['adminid'] ?? 0);
        
        return [
            'server_ips' => $serverIPs,
            'accounts_checked' => count($accounts),
            'results' => $results,
            'summary' => $this->generateIPValidationSummary($results)
        ];
    }
    
    private function getServerIPs()
    {
        $ips = [];
        
        // Get external IP via multiple methods
        $services = [
            'https://api.ipify.org',
            'https://ifconfig.me/ip',
            'https://checkip.amazonaws.com'
        ];
        
        foreach ($services as $service) {
            try {
                $context = stream_context_create([
                    'http' => [
                        'timeout' => 5,
                        'user_agent' => 'ZeeWay-WHMCS-Module/1.0'
                    ]
                ]);
                
                $ip = trim(file_get_contents($service, false, $context));
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    $ips[] = $ip;
                    break;
                }
            } catch (Exception $e) {
                // Try next service
            }
        }
        
        // Also include server's local IP if available
        if (isset($_SERVER['SERVER_ADDR'])) {
            $localIP = $_SERVER['SERVER_ADDR'];
            if (filter_var($localIP, FILTER_VALIDATE_IP) && !in_array($localIP, $ips)) {
                $ips[] = $localIP;
            }
        }
        
        return array_unique($ips);
    }
    
    private function generateIPValidationSummary($results)
    {
        $summary = [
            'total_accounts' => count($results),
            'valid_accounts' => 0,
            'invalid_accounts' => 0,
            'error_accounts' => 0,
            'needs_attention' => []
        ];
        
        foreach ($results as $result) {
            switch ($result['status']) {
                case 'valid':
                    $summary['valid_accounts']++;
                    break;
                case 'invalid':
                    $summary['invalid_accounts']++;
                    $summary['needs_attention'][] = [
                        'account' => $result['account_label'],
                        'missing_ips' => $result['missing_ips']
                    ];
                    break;
                case 'error':
                    $summary['error_accounts']++;
                    $summary['needs_attention'][] = [
                        'account' => $result['account_label'],
                        'error' => $result['error']
                    ];
                    break;
            }
        }
        
        return $summary;
    }
}
