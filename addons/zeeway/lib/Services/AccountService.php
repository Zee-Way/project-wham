<?php

namespace ZeeWay\Services;

use WHMCS\Database\Capsule;
use Exception;

class AccountService
{
    public function listAccounts()
    {
        return Capsule::table('mod_zw_lb_accounts as acc')
            ->leftJoin('mod_zw_secrets as sec', 'acc.api_key_secret_id', '=', 'sec.id')
            ->select('acc.*', 'sec.name as secret_name')
            ->orderBy('acc.created_at', 'desc')
            ->get();
    }

    public function createAccount($data)
    {
        try {
            $secretService = new SecretService();
            $secret = $secretService->createSecret('api_key_' . time(), $data['api_key']);
            
            return Capsule::table('mod_zw_lb_accounts')->insert([
                'label' => $data['label'],
                'reseller_id' => $data['reseller_id'],
                'api_key_secret_id' => $secret->id,
                'is_default' => 0,
                'created_at' => now(),
                'updated_at' => now()
            ]);
        } catch (Exception $e) {
            if (function_exists('logActivity')) {
                logActivity('ZeeWay Account Creation Failed: ' . $e->getMessage());
            }
            throw $e;
        }
    }

    public function deleteAccount($accountId)
    {
        try {
            $account = Capsule::table('mod_zw_lb_accounts')
                ->where('id', $accountId)
                ->first();
                
            if (!$account) {
                throw new Exception('Account not found');
            }

            if ($account->api_key_secret_id) {
                Capsule::table('mod_zw_secrets')
                    ->where('id', $account->api_key_secret_id)
                    ->delete();
            }

            return Capsule::table('mod_zw_lb_accounts')
                ->where('id', $accountId)
                ->delete();
        } catch (Exception $e) {
            if (function_exists('logActivity')) {
                logActivity('ZeeWay Account Deletion Failed: ' . $e->getMessage());
            }
            throw $e;
        }
    }

    /**
     * Test connectivity to LogicBoxes API for account
     * 
     * @param int $accountId
     * @return array Test results
     */
    public function testConnectivity($accountId)
    {
        try {
            $account = Capsule::table('mod_zw_lb_accounts')
                ->where('id', $accountId)
                ->first();
                
            if (!$account) {
                throw new Exception('Account not found');
            }

            // Get API key from secrets
            $secretService = new SecretService();
            $apiKey = $secretService->getSecret($account->api_key_secret_id);
            
            if (!$apiKey) {
                throw new Exception('API key not found or decryption failed');
            }

            // Test API connectivity
            $startTime = microtime(true);
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://httpapi.com/api/domains/available.json');
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
                'auth-userid' => $account->reseller_id,
                'api-key' => $apiKey,
                'domain-name' => 'test-connectivity-' . time(),
                'tlds' => 'com'
            ]));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            
            $latency = round((microtime(true) - $startTime) * 1000);
            
            $success = !$curlError && $httpCode == 200;
            
            // Update last connectivity check
            Capsule::table('mod_zw_lb_accounts')
                ->where('id', $accountId)
                ->update([
                    'last_connectivity_check' => date('Y-m-d H:i:s'),
                    'connectivity_status' => $success ? 'ok' : 'failed',
                    'updated_at' => date('Y-m-d H:i:s')
                ]);

            return [
                'success' => $success,
                'latency' => $latency,
                'http_code' => $httpCode,
                'error' => $curlError,
                'response_preview' => substr($response, 0, 200),
                'timestamp' => date('Y-m-d H:i:s')
            ];
            
        } catch (Exception $e) {
            if (function_exists('logActivity')) {
                logActivity('ZeeWay Account Connectivity Test Failed: ' . $e->getMessage());
            }
            throw $e;
        }
    }

    /**
     * Update egress IP for account
     * 
     * @param int $accountId
     * @param string $ip
     * @return bool
     */
    public function updateEgressIP($accountId, $ip)
    {
        try {
            if (!filter_var($ip, FILTER_VALIDATE_IP)) {
                throw new Exception('Invalid IP address format');
            }

            $updated = Capsule::table('mod_zw_lb_accounts')
                ->where('id', $accountId)
                ->update([
                    'egress_ip' => $ip,
                    'egress_ip_updated_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ]);

            if (!$updated) {
                throw new Exception('Account not found or update failed');
            }

            // Log IP change for audit
            if (function_exists('logActivity')) {
                logActivity("ZeeWay Account {$accountId} egress IP updated to {$ip}");
            }

            return true;
            
        } catch (Exception $e) {
            if (function_exists('logActivity')) {
                logActivity('ZeeWay Egress IP Update Failed: ' . $e->getMessage());
            }
            throw $e;
        }
    }

    /**
     * Get accounts by product group/brand
     * 
     * @param string $productGroup
     * @return array
     */
    public function getAccountsByProductGroup($productGroup)
    {
        try {
            $query = Capsule::table('mod_zw_lb_accounts as acc')
                ->leftJoin('mod_zw_secrets as sec', 'acc.api_key_secret_id', '=', 'sec.id')
                ->select('acc.*', 'sec.name as secret_name');

            if ($productGroup && $productGroup !== 'all') {
                $query->where('acc.product_group', $productGroup);
            }

            return $query->orderBy('acc.created_at', 'desc')->get();
            
        } catch (Exception $e) {
            if (function_exists('logActivity')) {
                logActivity('ZeeWay Get Accounts by Product Group Failed: ' . $e->getMessage());
            }
            throw $e;
        }
    }

    /**
     * Get account connectivity statistics
     * 
     * @return array
     */
    public function getConnectivityStats()
    {
        try {
            $total = Capsule::table('mod_zw_lb_accounts')->count();
            $connected = Capsule::table('mod_zw_lb_accounts')
                ->where('connectivity_status', 'ok')
                ->count();
            $failed = Capsule::table('mod_zw_lb_accounts')
                ->where('connectivity_status', 'failed')
                ->count();
            $untested = $total - $connected - $failed;

            return [
                'total_accounts' => $total,
                'connected' => $connected,
                'failed' => $failed,
                'untested' => $untested,
                'success_rate' => $total > 0 ? round(($connected / $total) * 100, 1) : 0
            ];
            
        } catch (Exception $e) {
            if (function_exists('logActivity')) {
                logActivity('ZeeWay Connectivity Stats Failed: ' . $e->getMessage());
            }
            throw $e;
        }
    }
}
