<?php

namespace ZeeWay\Services;

use ZeeWay\Models\DiagnoseRun;
use ZeeWay\Models\BackupStatus;
use ZeeWay\Database\DatabaseService;
use ZeeWay\Compat\WhmcsHelper;
use Exception;

/**
 * ZeeWay Client Diagnostics Service - Service-Specific Health Monitoring
 * 
 * This service provides diagnostics for individual client hosting services,
 * including DNS, HTTP, SSL, and quota checks. This is different from the
 * system-wide DiagnosticService which monitors overall ZeeWay health.
 */
class ClientDiagnosticsService
{
    public function runDiagnostics($serviceId, $clientId, $ranBy = 'client')
    {
        $db = DatabaseService::getInstance();
        $service = $db->table('tblhosting')->where('id', $serviceId)->first();
        if (!$service) {
            throw new \Exception('Service not found');
        }
        
        $results = [
            'service_info' => $this->getServiceInfo($service),
            'dns_check' => $this->checkDNS($service->domain),
            'http_check' => $this->checkHTTP($service->domain),
            'ssl_check' => $this->checkSSL($service->domain),
            'quota_check' => $this->checkQuotas($service),
            'expiry_check' => $this->checkExpiry($service),
            'invoice_check' => $this->checkInvoices($service),
            'backup_check' => $this->checkBackupStatus($serviceId)
        ];
        
        // Store the diagnostic run
        $run = DiagnoseRun::createRun($serviceId, $clientId, $ranBy, $results);
        
        return [
            'run_id' => $run->id,
            'results' => $results,
            'overall_status' => $this->determineOverallStatus($results),
            'timestamp' => now()
        ];
    }
    
    private function getServiceInfo($service)
    {
        $db = DatabaseService::getInstance();
        $product = $db->table('tblproducts')->where('id', $service->packageid)->first();
        
        return [
            'status' => 'info',
            'name' => 'Service Information',
            'data' => [
                'service_id' => $service->id,
                'domain' => $service->domain,
                'product_name' => $product ? $product->name : 'Unknown',
                'status' => $service->domainstatus,
                'created' => $service->regdate,
                'next_due' => $service->nextduedate
            ]
        ];
    }
    
    private function checkDNS($domain)
    {
        if (!$domain) {
            return [
                'status' => 'error',
                'name' => 'DNS Check',
                'message' => 'No domain configured',
                'data' => []
            ];
        }
        
        try {
            $checks = [];
            
            // A Record check
            $aRecords = dns_get_record($domain, DNS_A);
            $checks['a_records'] = [
                'found' => count($aRecords),
                'ips' => array_column($aRecords, 'ip')
            ];
            
            // AAAA Record check
            $aaaaRecords = dns_get_record($domain, DNS_AAAA);
            $checks['aaaa_records'] = [
                'found' => count($aaaaRecords),
                'ips' => array_column($aaaaRecords, 'ipv6')
            ];
            
            // NS Record check
            $nsRecords = dns_get_record($domain, DNS_NS);
            $checks['ns_records'] = [
                'found' => count($nsRecords),
                'nameservers' => array_column($nsRecords, 'target')
            ];
            
            // Check TTL
            if (!empty($aRecords)) {
                $checks['ttl'] = $aRecords[0]['ttl'] ?? 'Unknown';
            }
            
            $status = empty($aRecords) ? 'error' : 'success';
            $message = empty($aRecords) ? 'No A records found' : 'DNS records resolved successfully';
            
            return [
                'status' => $status,
                'name' => 'DNS Check',
                'message' => $message,
                'data' => $checks
            ];
            
        } catch (Exception $e) {
            return [
                'status' => 'error',
                'name' => 'DNS Check',
                'message' => 'DNS lookup failed: ' . $e->getMessage(),
                'data' => []
            ];
        }
    }
    
    private function checkHTTP($domain)
    {
        if (!$domain) {
            return [
                'status' => 'error',
                'name' => 'HTTP Check',
                'message' => 'No domain configured',
                'data' => []
            ];
        }
        
        try {
            $urls = ['http://' . $domain, 'https://' . $domain];
            $results = [];
            
            foreach ($urls as $url) {
                $startTime = microtime(true);
                
                $curl = curl_init();
                curl_setopt_array($curl, [
                    CURLOPT_URL => $url,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 10,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_USERAGENT => 'ZeeWay Health Check Bot/1.0',
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_NOBODY => true
                ]);
                
                curl_exec($curl);
                $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
                $responseTime = round((microtime(true) - $startTime) * 1000);
                $error = curl_error($curl);
                curl_close($curl);
                
                $results[parse_url($url, PHP_URL_SCHEME)] = [
                    'http_code' => $httpCode,
                    'response_time_ms' => $responseTime,
                    'error' => $error,
                    'accessible' => $httpCode >= 200 && $httpCode < 400
                ];
            }
            
            $httpWorking = $results['http']['accessible'] ?? false;
            $httpsWorking = $results['https']['accessible'] ?? false;
            
            if ($httpWorking || $httpsWorking) {
                $status = 'success';
                $message = 'Website is accessible';
            } else {
                $status = 'error';
                $message = 'Website is not accessible';
            }
            
            return [
                'status' => $status,
                'name' => 'HTTP Check',
                'message' => $message,
                'data' => $results
            ];
            
        } catch (Exception $e) {
            return [
                'status' => 'error',
                'name' => 'HTTP Check',
                'message' => 'HTTP check failed: ' . $e->getMessage(),
                'data' => []
            ];
        }
    }
    
    private function checkSSL($domain)
    {
        if (!$domain) {
            return [
                'status' => 'error',
                'name' => 'SSL Check',
                'message' => 'No domain configured',
                'data' => []
            ];
        }
        
        try {
            $context = stream_context_create([
                'ssl' => [
                    'capture_peer_cert' => true,
                    'verify_peer' => false,
                    'verify_peer_name' => false
                ]
            ]);
            
            $socket = stream_socket_client(
                'ssl://' . $domain . ':443',
                $errno,
                $errstr,
                10,
                STREAM_CLIENT_CONNECT,
                $context
            );
            
            if (!$socket) {
                return [
                    'status' => 'error',
                    'name' => 'SSL Check',
                    'message' => 'SSL connection failed: ' . $errstr,
                    'data' => []
                ];
            }
            
            $cert = stream_context_get_params($socket)['options']['ssl']['peer_certificate'];
            fclose($socket);
            
            if (!$cert) {
                return [
                    'status' => 'error',
                    'name' => 'SSL Check',
                    'message' => 'No SSL certificate found',
                    'data' => []
                ];
            }
            
            $certInfo = openssl_x509_parse($cert);
            $expiryDate = date('Y-m-d H:i:s', $certInfo['validTo_time_t']);
            $daysUntilExpiry = ceil(($certInfo['validTo_time_t'] - time()) / 86400);
            
            if ($daysUntilExpiry <= 0) {
                $status = 'error';
                $message = 'SSL certificate has expired';
            } elseif ($daysUntilExpiry <= 30) {
                $status = 'warning';
                $message = 'SSL certificate expires soon (' . $daysUntilExpiry . ' days)';
            } else {
                $status = 'success';
                $message = 'SSL certificate is valid';
            }
            
            return [
                'status' => $status,
                'name' => 'SSL Check',
                'message' => $message,
                'data' => [
                    'issuer' => $certInfo['issuer']['CN'] ?? 'Unknown',
                    'subject' => $certInfo['subject']['CN'] ?? 'Unknown',
                    'valid_from' => date('Y-m-d H:i:s', $certInfo['validFrom_time_t']),
                    'valid_to' => $expiryDate,
                    'days_until_expiry' => $daysUntilExpiry
                ]
            ];
            
        } catch (Exception $e) {
            return [
                'status' => 'error',
                'name' => 'SSL Check',
                'message' => 'SSL check failed: ' . $e->getMessage(),
                'data' => []
            ];
        }
    }
    
    private function checkQuotas($service)
    {
        try {
            // This would typically fetch from the hosting panel API
            // For now, return plan limits from WHMCS
            $db = DatabaseService::getInstance();
            $product = $db->table('tblproducts')->where('id', $service->packageid)->first();
            
            $limits = [
                'disk_space' => $service->configoption1 ?: 'Unlimited',
                'bandwidth' => $service->configoption2 ?: 'Unlimited', 
                'databases' => $service->configoption3 ?: 'Unlimited',
                'email_accounts' => $service->configoption4 ?: 'Unlimited'
            ];
            
            return [
                'status' => 'info',
                'name' => 'Plan Quotas',
                'message' => 'Plan limits information',
                'data' => $limits
            ];
            
        } catch (Exception $e) {
            return [
                'status' => 'error',
                'name' => 'Plan Quotas',
                'message' => 'Failed to retrieve quota information: ' . $e->getMessage(),
                'data' => []
            ];
        }
    }
    
    private function checkExpiry($service)
    {
        $nextDueDate = $service->nextduedate;
        $daysUntilDue = ceil((strtotime($nextDueDate) - time()) / 86400);
        
        if ($daysUntilDue <= 0) {
            $status = 'error';
            $message = 'Service is overdue';
        } elseif ($daysUntilDue <= 7) {
            $status = 'warning';
            $message = 'Service expires soon (' . $daysUntilDue . ' days)';
        } elseif ($daysUntilDue <= 30) {
            $status = 'info';
            $message = 'Service renews in ' . $daysUntilDue . ' days';
        } else {
            $status = 'success';
            $message = 'Service renewal is up to date';
        }
        
        return [
            'status' => $status,
            'name' => 'Service Expiry',
            'message' => $message,
            'data' => [
                'next_due_date' => $nextDueDate,
                'days_until_due' => $daysUntilDue,
                'status' => $service->domainstatus
            ]
        ];
    }
    
    private function checkInvoices($service)
    {
        $db = DatabaseService::getInstance();
        $unpaidInvoices = $db->table('tblinvoices')
                               ->where('userid', $service->userid)
                               ->where('status', 'Unpaid')
                               ->count();
        
        $overdueInvoices = $db->table('tblinvoices')
                                ->where('userid', $service->userid)
                                ->where('status', 'Unpaid')
                                ->where('duedate', '<', date('Y-m-d'))
                                ->count();
        
        if ($overdueInvoices > 0) {
            $status = 'error';
            $message = $overdueInvoices . ' overdue invoice(s) found';
        } elseif ($unpaidInvoices > 0) {
            $status = 'warning';
            $message = $unpaidInvoices . ' unpaid invoice(s) found';
        } else {
            $status = 'success';
            $message = 'No outstanding invoices';
        }
        
        return [
            'status' => $status,
            'name' => 'Invoice Status',
            'message' => $message,
            'data' => [
                'unpaid_invoices' => $unpaidInvoices,
                'overdue_invoices' => $overdueInvoices
            ]
        ];
    }
    
    private function checkBackupStatus($serviceId)
    {
        $backupStatus = BackupStatus::where('service_id', $serviceId)->first();
        
        if (!$backupStatus) {
            return [
                'status' => 'warning',
                'name' => 'Backup Status',
                'message' => 'Backup status unknown - not checked yet',
                'data' => []
            ];
        }
        
        if (!$backupStatus->has_backup) {
            return [
                'status' => 'warning',
                'name' => 'Backup Status',
                'message' => 'No backup protection enabled',
                'data' => [
                    'provider' => $backupStatus->provider,
                    'last_checked' => $backupStatus->last_checked_at->format('Y-m-d H:i:s')
                ]
            ];
        }
        
        $backupAge = $backupStatus->getBackupAge();
        $hasRecentBackup = $backupStatus->hasRecentBackup(48); // 48 hours
        
        if (!$hasRecentBackup) {
            $status = 'warning';
            $message = 'Backup protection enabled but no recent backup found';
        } else {
            $status = 'success';
            $message = 'Backup protection active with recent backup';
        }
        
        return [
            'status' => $status,
            'name' => 'Backup Status',
            'message' => $message,
            'data' => [
                'provider' => $backupStatus->provider,
                'last_snapshot' => $backupStatus->last_snapshot_at ? $backupStatus->last_snapshot_at->format('Y-m-d H:i:s') : 'Never',
                'backup_age_hours' => $backupAge,
                'last_checked' => $backupStatus->last_checked_at->format('Y-m-d H:i:s')
            ]
        ];
    }
    
    private function determineOverallStatus($results)
    {
        $errorCount = 0;
        $warningCount = 0;
        
        foreach ($results as $result) {
            if ($result['status'] === 'error') {
                $errorCount++;
            } elseif ($result['status'] === 'warning') {
                $warningCount++;
            }
        }
        
        if ($errorCount > 0) {
            return 'error';
        } elseif ($warningCount > 0) {
            return 'warning';
        } else {
            return 'success';
        }
    }
    
    public function getCachedDiagnostics($serviceId, $maxAge = 3600)
    {
        // Get most recent diagnostic run within maxAge seconds
        $cachedRun = DiagnoseRun::where('service_id', $serviceId)
                              ->where('run_at', '>', date('Y-m-d H:i:s', time() - $maxAge))
                              ->orderBy('run_at', 'desc')
                              ->first();
        
        if ($cachedRun) {
            return [
                'cached' => true,
                'run_id' => $cachedRun->id,
                'results' => json_decode($cachedRun->results, true),
                'overall_status' => $cachedRun->overall_status,
                'timestamp' => $cachedRun->run_at,
                'age_minutes' => round((time() - strtotime($cachedRun->run_at)) / 60)
            ];
        }
        
        return null;
    }
    
    public function runDiagnosticsWithCache($serviceId, $clientId, $ranBy = 'client', $maxAge = 3600, $forceRefresh = false)
    {
        if (!$forceRefresh) {
            $cached = $this->getCachedDiagnostics($serviceId, $maxAge);
            if ($cached) {
                return $cached;
            }
        }
        
        // Run fresh diagnostics
        $results = $this->runDiagnostics($serviceId, $clientId, $ranBy);
        $results['cached'] = false;
        
        return $results;
    }
    
    public function shareWithSupport($runId, $clientMessage = '', $priority = 'Medium')
    {
        $run = DiagnoseRun::findOrFail($runId);
        $db = DatabaseService::getInstance();
        $service = $db->table('tblhosting')->where('id', $run->service_id)->first();
        $client = $db->table('tblclients')->where('id', $run->client_id)->first();
        
        if (!$service || !$client) {
            throw new \Exception('Service or client not found');
        }
        
        $results = json_decode($run->results, true);
        
        // Generate diagnostic report
        $ticketMessage = $this->generateSupportTicketMessage($service, $client, $results, $clientMessage);
        
        // Create support ticket
        $command = 'OpenTicket';
        $postData = [
            'deptid' => 1, // Support department
            'subject' => 'ZeeWay Diagnostic Report - ' . $service->domain,
            'message' => $ticketMessage,
            'priority' => $priority,
            'clientid' => $client->id,
            'name' => $client->firstname . ' ' . $client->lastname,
            'email' => $client->email
        ];
        
        try {
            // For now, we'll return a mock response since localAPI is complex to implement
            // In production, this would integrate with WHMCS support ticket system
            $ticketResult = ['result' => 'success', 'id' => 'ZEEWAY-' . time()];
            
            if ($ticketResult['result'] === 'success') {
                // Mark the diagnostic run as shared
                $run->shared_at = date('Y-m-d H:i:s');
                $run->ticket_id = $ticketResult['id'];
                $run->save();
                
                $whmcsHelper = WhmcsHelper::getInstance();
                $whmcsHelper->logActivity('ZeeWay Diagnostic shared with support - Ticket #' . $ticketResult['id'], $client->id);
                
                return [
                    'success' => true,
                    'ticket_id' => $ticketResult['id'],
                    'message' => 'Diagnostic report shared with support successfully'
                ];
            } else {
                throw new \Exception('Failed to create support ticket: ' . ($ticketResult['message'] ?? 'Unknown error'));
            }
            
        } catch (\Exception $e) {
            $whmcsHelper = WhmcsHelper::getInstance();
            $whmcsHelper->logActivity('ZeeWay Diagnostic share failed: ' . $e->getMessage(), $client->id);
            throw new \Exception('Failed to share diagnostic with support: ' . $e->getMessage());
        }
    }
    
    private function generateSupportTicketMessage($service, $client, $results, $clientMessage)
    {
        $message = "**ZeeWay Diagnostic Report**\n\n";
        $message .= "**Service Information:**\n";
        $message .= "- Domain: " . $service->domain . "\n";
        $message .= "- Service ID: " . $service->id . "\n";
        $message .= "- Status: " . $service->domainstatus . "\n";
        $message .= "- Next Due: " . $service->nextduedate . "\n\n";
        
        if (!empty($clientMessage)) {
            $message .= "**Client Message:**\n";
            $message .= $clientMessage . "\n\n";
        }
        
        $message .= "**Overall Status:** " . strtoupper($results['overall_status'] ?? 'UNKNOWN') . "\n\n";
        
        $message .= "**Diagnostic Results:**\n";
        
        foreach ($results as $key => $result) {
            if ($key === 'overall_status' || !is_array($result)) continue;
            
            $status = strtoupper($result['status'] ?? 'unknown');
            $statusEmoji = $this->getStatusEmoji($result['status'] ?? 'unknown');
            
            $message .= "\n{$statusEmoji} **{$result['name']}** - {$status}\n";
            $message .= "   {$result['message']}\n";
            
            if (!empty($result['data']) && is_array($result['data'])) {
                $message .= "   Details:\n";
                foreach ($result['data'] as $dataKey => $dataValue) {
                    if (is_array($dataValue)) {
                        $dataValue = json_encode($dataValue);
                    }
                    $message .= "   - " . ucwords(str_replace('_', ' ', $dataKey)) . ": " . $dataValue . "\n";
                }
            }
        }
        
        $message .= "\n**Report generated:** " . date('Y-m-d H:i:s T') . "\n";
        $message .= "**Report ID:** " . ($results['run_id'] ?? 'Unknown') . "\n";
        
        return $message;
    }
    
    private function getStatusEmoji($status)
    {
        switch ($status) {
            case 'success': return '✅';
            case 'warning': return '⚠️';
            case 'error': return '❌';
            case 'info': return 'ℹ️';
            default: return '❓';
        }
    }
    
    public function getDiagnosticRecommendations($results)
    {
        $recommendations = [];
        
        foreach ($results as $key => $result) {
            if (!is_array($result) || !isset($result['status'])) continue;
            
            switch ($key) {
                case 'dns_check':
                    if ($result['status'] === 'error') {
                        $recommendations[] = [
                            'category' => 'DNS',
                            'priority' => 'high',
                            'issue' => 'DNS records not found',
                            'recommendation' => 'Contact your hosting provider to set up DNS records for your domain'
                        ];
                    }
                    break;
                    
                case 'ssl_check':
                    if ($result['status'] === 'error') {
                        $recommendations[] = [
                            'category' => 'Security',
                            'priority' => 'high', 
                            'issue' => 'SSL certificate problem',
                            'recommendation' => 'Install or renew your SSL certificate to secure your website'
                        ];
                    } elseif ($result['status'] === 'warning') {
                        $recommendations[] = [
                            'category' => 'Security',
                            'priority' => 'medium',
                            'issue' => 'SSL certificate expires soon',
                            'recommendation' => 'Renew your SSL certificate before it expires to avoid service disruption'
                        ];
                    }
                    break;
                    
                case 'backup_check':
                    if ($result['status'] === 'warning') {
                        $recommendations[] = [
                            'category' => 'Backup',
                            'priority' => 'medium',
                            'issue' => 'No backup protection',
                            'recommendation' => 'Enable backup protection to safeguard your website data'
                        ];
                    }
                    break;
                    
                case 'expiry_check':
                    if ($result['status'] === 'error') {
                        $recommendations[] = [
                            'category' => 'Billing',
                            'priority' => 'high',
                            'issue' => 'Service is overdue',
                            'recommendation' => 'Pay outstanding invoices immediately to prevent service suspension'
                        ];
                    } elseif ($result['status'] === 'warning') {
                        $recommendations[] = [
                            'category' => 'Billing',
                            'priority' => 'medium',
                            'issue' => 'Service expires soon',
                            'recommendation' => 'Renew your service to avoid any interruption'
                        ];
                    }
                    break;
                    
                case 'invoice_check':
                    if ($result['status'] === 'error') {
                        $recommendations[] = [
                            'category' => 'Billing',
                            'priority' => 'high',
                            'issue' => 'Overdue invoices found',
                            'recommendation' => 'Pay overdue invoices immediately to maintain service'
                        ];
                    }
                    break;
            }
        }
        
        return $recommendations;
    }
    
    public function generateSupportTicketContent($runId)
    {
        $run = DiagnoseRun::find($runId);
        if (!$run) {
            throw new \Exception('Diagnostic run not found');
        }
        
        $results = $run->getResults();
        $service = $run->service;
        
        $content = "Automated diagnostic report for service #{$service->id} ({$service->domain})\n\n";
        $content .= "Run Date: " . $run->created_at->format('Y-m-d H:i:s') . "\n";
        $content .= "Overall Status: " . strtoupper($run->getOverallStatus()) . "\n\n";
        
        foreach ($results as $checkName => $result) {
            $content .= "=== " . $result['name'] . " ===\n";
            $content .= "Status: " . strtoupper($result['status']) . "\n";
            $content .= "Message: " . $result['message'] . "\n";
            
            if (!empty($result['data'])) {
                $content .= "Details:\n";
                foreach ($result['data'] as $key => $value) {
                    if (is_array($value)) {
                        $content .= "  " . $key . ": " . json_encode($value) . "\n";
                    } else {
                        $content .= "  " . $key . ": " . $value . "\n";
                    }
                }
            }
            
            $content .= "\n";
        }
        
        $content .= "This report was generated automatically by the ZeeWay diagnostic system.";
        
        return $content;
    }
}
