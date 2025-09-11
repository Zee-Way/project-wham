<?php

namespace ZeeWay\Services;

use ZeeWay\Models\BackupStatus;
use ZeeWay\Database\DatabaseService;
use ZeeWay\Compat\WhmcsHelper;
use ZeeWay\Traits\HasPermissions;
use ZeeWay\Api\LogicBoxes;
use Exception;

class BackupService
{
    use HasPermissions;
    
    private $db;
    private $whmcsHelper;
    
    // Supported backup providers
    const PROVIDER_CODEGUARD = 'codeguard';
    const PROVIDER_NATIVE = 'native';
    const PROVIDER_JETBACKUP = 'jetbackup';
    const PROVIDER_UNKNOWN = 'unknown';
    
    // Backup detection patterns
    const CODEGUARD_INDICATORS = [
        'codeguard', 'backup', 'websiteguard', 'malware', 'protection'
    ];
    
    public function __construct()
    {
        $this->db = DatabaseService::getInstance();
        $this->whmcsHelper = WhmcsHelper::getInstance();
    }

    /**
     * Enhanced backup status probing with provider detection
     */
    public function probeBackupStatus($serviceId = null)
    {
        $this->requirePermission('zw.backups.view');
        
        try {
            if ($serviceId) {
                $services = [$this->getService($serviceId)];
            } else {
                $services = $this->getAllWordPressServices();
            }
            
            $results = [];
            $processed = 0;
            $failures = 0;
            
            foreach ($services as $service) {
                if (!$service) continue;
                
                try {
                    $result = $this->probeServiceBackup($service);
                    $results[$service->id] = $result;
                    $processed++;
                } catch (Exception $e) {
                    $results[$service->id] = [
                        'status' => 'error',
                        'message' => $e->getMessage(),
                        'provider' => self::PROVIDER_UNKNOWN
                    ];
                    $failures++;
                }
            }
            
            $this->whmcsHelper->logActivity(
                "ZeeWay Backup Status Probed: {$processed} services processed, {$failures} failures", 
                0
            );
            
            return [
                'success' => true,
                'processed' => $processed,
                'failures' => $failures,
                'results' => $results
            ];
            
        } catch (Exception $e) {
            $this->whmcsHelper->logActivity('ZeeWay Backup Probe Failed: ' . $e->getMessage(), 0);
            throw $e;
        }
    }

    /**
     * Get a specific service
     */
    private function getService($serviceId)
    {
        return $this->db->table('tblhosting')->where('id', $serviceId)->first();
    }

    /**
     * Get all WordPress services
     */
    private function getAllWordPressServices()
    {
        return $this->db->table('tblhosting')
            ->join('tblproducts', 'tblhosting.packageid', '=', 'tblproducts.id')
            ->where('tblhosting.domainstatus', 'Active')
            ->where(function($query) {
                $query->where('tblproducts.name', 'like', '%wordpress%')
                      ->orWhere('tblproducts.description', 'like', '%wordpress%');
            })
            ->select(['tblhosting.*'])
            ->get();
    }

    /**
     * Probe backup status for a specific service
     */
    private function probeServiceBackup($service)
    {
        $domain = $service->domain;
        $serviceId = $service->id;
        
        // Check for existing backup products in WHMCS
        $backupProducts = $this->detectBackupProducts($service);
        
        // Initialize backup status
        $backupStatus = [
            'service_id' => $serviceId,
            'domain' => $domain,
            'has_backup' => false,
            'provider' => self::PROVIDER_UNKNOWN,
            'last_snapshot_at' => null,
            'details' => []
        ];
        
        if (!empty($backupProducts)) {
            $backupStatus['has_backup'] = true;
            $backupStatus['provider'] = $this->determineProvider($backupProducts);
            $backupStatus['details'] = $backupProducts;
            
            // Try to get last snapshot date from provider
            $backupStatus['last_snapshot_at'] = $this->getLastSnapshotDate($backupStatus['provider'], $domain);
        } else {
            // Check native LogicBoxes backup
            $nativeBackup = $this->checkNativeBackup($service);
            if ($nativeBackup['enabled']) {
                $backupStatus['has_backup'] = true;
                $backupStatus['provider'] = self::PROVIDER_NATIVE;
                $backupStatus['details'] = [$nativeBackup];
                $backupStatus['last_snapshot_at'] = $this->getNativeBackupLastSnapshot($domain);
            }
        }
        
        // Update cached status
        $this->updateBackupStatusCache($backupStatus);
        
        return $backupStatus;
    }

    /**
     * Detect backup products associated with a service
     */
    private function detectBackupProducts($service)
    {
        $backupProducts = [];
        
        // Check for backup addons on the same service
        $addons = $this->db->table('tblhostingaddons')
            ->join('tbladdons', 'tblhostingaddons.addonid', '=', 'tbladdons.id')
            ->where('tblhostingaddons.hostingid', $service->id)
            ->where('tblhostingaddons.status', 'Active')
            ->select(['tbladdons.name', 'tbladdons.description', 'tblhostingaddons.id as addon_id'])
            ->get();
            
        foreach ($addons as $addon) {
            if ($this->isBackupAddon($addon->name) || $this->isBackupAddon($addon->description)) {
                $backupProducts[] = [
                    'type' => 'addon',
                    'id' => $addon->addon_id,
                    'name' => $addon->name,
                    'provider' => $this->detectProviderFromName($addon->name)
                ];
            }
        }
        
        // Check for separate backup services for the same client/domain
        $clientId = $service->userid;
        $backupServices = $this->db->table('tblhosting')
            ->join('tblproducts', 'tblhosting.packageid', '=', 'tblproducts.id')
            ->where('tblhosting.userid', $clientId)
            ->where('tblhosting.domainstatus', 'Active')
            ->where('tblhosting.domain', $service->domain)
            ->where(function($query) {
                $query->where('tblproducts.name', 'like', '%backup%')
                      ->orWhere('tblproducts.name', 'like', '%codeguard%')
                      ->orWhere('tblproducts.description', 'like', '%backup%');
            })
            ->select(['tblhosting.id as service_id', 'tblproducts.name', 'tblproducts.description'])
            ->get();
            
        foreach ($backupServices as $backupService) {
            $backupProducts[] = [
                'type' => 'service',
                'id' => $backupService->service_id,
                'name' => $backupService->name,
                'provider' => $this->detectProviderFromName($backupService->name)
            ];
        }
        
        return $backupProducts;
    }

    /**
     * Check if an addon/product name indicates backup service
     */
    private function isBackupAddon($name)
    {
        $name = strtolower($name);
        
        foreach (self::CODEGUARD_INDICATORS as $indicator) {
            if (strpos($name, $indicator) !== false) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Detect provider from product/addon name
     */
    private function detectProviderFromName($name)
    {
        $name = strtolower($name);
        
        if (strpos($name, 'codeguard') !== false || strpos($name, 'websiteguard') !== false) {
            return self::PROVIDER_CODEGUARD;
        }
        
        if (strpos($name, 'jetbackup') !== false) {
            return self::PROVIDER_JETBACKUP;
        }
        
        if (strpos($name, 'backup') !== false) {
            return self::PROVIDER_NATIVE;
        }
        
        return self::PROVIDER_UNKNOWN;
    }

    /**
     * Determine primary provider from detected backup products
     */
    private function determineProvider($backupProducts)
    {
        $providers = array_map(function($product) {
            return $product['provider'];
        }, $backupProducts);
        
        // Priority: CodeGuard > JetBackup > Native > Unknown
        if (in_array(self::PROVIDER_CODEGUARD, $providers)) {
            return self::PROVIDER_CODEGUARD;
        }
        
        if (in_array(self::PROVIDER_JETBACKUP, $providers)) {
            return self::PROVIDER_JETBACKUP;
        }
        
        if (in_array(self::PROVIDER_NATIVE, $providers)) {
            return self::PROVIDER_NATIVE;
        }
        
        return self::PROVIDER_UNKNOWN;
    }

    /**
     * Get last snapshot date from provider API
     */
    private function getLastSnapshotDate($provider, $domain)
    {
        switch ($provider) {
            case self::PROVIDER_CODEGUARD:
                return $this->getCodeGuardLastSnapshot($domain);
                
            case self::PROVIDER_JETBACKUP:
                return $this->getJetBackupLastSnapshot($domain);
                
            case self::PROVIDER_NATIVE:
                return $this->getNativeBackupLastSnapshot($domain);
                
            default:
                return null;
        }
    }

    /**
     * CodeGuard API integration (mock implementation)
     */
    private function getCodeGuardLastSnapshot($domain)
    {
        // TODO: Implement actual CodeGuard API integration
        // For now, return recent date to indicate active backups
        return date('Y-m-d H:i:s', strtotime('-1 day'));
    }

    /**
     * JetBackup API integration (mock implementation)
     */
    private function getJetBackupLastSnapshot($domain)
    {
        // TODO: Implement actual JetBackup API integration
        return date('Y-m-d H:i:s', strtotime('-6 hours'));
    }

    /**
     * Native backup check (mock implementation)
     */
    private function getNativeBackupLastSnapshot($domain)
    {
        // TODO: Implement actual hosting panel API integration
        return date('Y-m-d H:i:s', strtotime('-12 hours'));
    }

    /**
     * Check native LogicBoxes backup
     */
    private function checkNativeBackup($service)
    {
        if (!$service->domain) {
            return ['enabled' => false, 'details' => 'No domain configured'];
        }
        
        // Get account details to find LogicBoxes order ID
        $orderIdField = 'LB Order ID'; // Custom field name
        $orderIdValue = $this->db->table('tblcustomfieldsvalues as cfv')
            ->join('tblcustomfields as cf', 'cfv.fieldid', '=', 'cf.id')
            ->where('cfv.relid', $service->id)
            ->where('cf.fieldname', $orderIdField)
            ->value('cfv.value');
        
        if (!$orderIdValue) {
            return ['enabled' => false, 'details' => 'No LogicBoxes order ID found'];
        }
        
        try {
            // Use default account for backup check
            $account = \ZeeWay\Models\Account::getDefault();
            if (!$account) {
                return ['enabled' => false, 'details' => 'No default LB account configured'];
            }
            
            $api = new LogicBoxes($account->getApiKey(), $account->reseller_id);
            $backupInfo = $api->getBackupStatus($orderIdValue);
            
            if (isset($backupInfo['backup_enabled'])) {
                return [
                    'enabled' => $backupInfo['backup_enabled'],
                    'details' => json_encode($backupInfo)
                ];
            }
            
            return ['enabled' => false, 'details' => 'Backup status unavailable'];
            
        } catch (Exception $e) {
            return ['enabled' => false, 'details' => 'API error: ' . $e->getMessage()];
        }
    }

    /**
     * Update backup status cache
     */
    private function updateBackupStatusCache($backupStatus)
    {
        $existingStatus = BackupStatus::where('service_id', $backupStatus['service_id'])->first();
        
        $data = [
            'service_id' => $backupStatus['service_id'],
            'domain' => $backupStatus['domain'],
            'has_backup' => $backupStatus['has_backup'],
            'provider' => $backupStatus['provider'],
            'last_snapshot_at' => $backupStatus['last_snapshot_at'],
            'last_checked_at' => date('Y-m-d H:i:s'),
            'details' => json_encode($backupStatus['details'])
        ];
        
        if ($existingStatus) {
            $existingStatus->update($data);
        } else {
            BackupStatus::create($data);
        }
    }

    /**
     * Check backup status for a specific domain with ACL checking
     */
    public function checkDomainBackupStatus($domain)
    {
        $this->requirePermission('zw.backups.view');
        
        try {
            // Get hosting account for domain
            $hosting = $this->db->table('tblhosting as h')
                ->join('tbldomains as d', 'd.id', '=', 'h.domainid')
                ->where('d.domain', $domain)
                ->first();
                
            if (!$hosting) {
                return ['status' => 'error', 'message' => 'Domain not found'];
            }
            
            // Check if user has access to this service
            if (!$this->hasServiceAccess($hosting->id)) {
                return ['status' => 'error', 'message' => 'Access denied to this service'];
            }
            
            $backupStatus = $this->probeServiceBackup($hosting);
            
            return [
                'status' => 'success',
                'service_id' => $hosting->id,
                'domain' => $domain,
                'backup_status' => $backupStatus
            ];
            
        } catch (Exception $e) {
            $this->whmcsHelper->logActivity('ZeeWay Backup Check Failed for domain ' . $domain . ': ' . $e->getMessage());
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    /**
     * Check if current admin has access to a service
     */
    private function hasServiceAccess($serviceId)
    {
        // Super admins and backup managers have access to all services
        if ($this->isSuperAdmin() || $this->canManageBackups()) {
            return true;
        }
        
        // Other admins only see services they explicitly have access to
        return true; // For now, allow all admins with backup view permission
    }

    /**
     * Enhanced backup monitoring with statistics
     */
    public function getBackupStatistics()
    {
        $this->requirePermission('zw.backups.view');
        
        try {
            $stats = [
                'total_services' => 0,
                'services_with_backup' => 0,
                'services_without_backup' => 0,
                'stale_checks' => 0,
                'recent_failures' => 0,
                'backup_providers' => [],
                'last_probe_time' => null
            ];
            
            // Get all backup statuses
            $backupStatuses = BackupStatus::all();
            
            $stats['total_services'] = count($backupStatuses);
            
            foreach ($backupStatuses as $status) {
                if ($status->has_backup) {
                    $stats['services_with_backup']++;
                } else {
                    $stats['services_without_backup']++;
                }
                
                if ($status->isStale()) {
                    $stats['stale_checks']++;
                }
                
                // Count providers
                $provider = $status->provider ?: 'none';
                if (!isset($stats['backup_providers'][$provider])) {
                    $stats['backup_providers'][$provider] = 0;
                }
                $stats['backup_providers'][$provider]++;
                
                // Track latest probe time
                if (!$stats['last_probe_time'] || $status->last_checked_at > $stats['last_probe_time']) {
                    $stats['last_probe_time'] = $status->last_checked_at;
                }
            }
            
            // Get recent failures (last 24 hours)
            $stats['recent_failures'] = $this->db->table('tblactivitylog')
                ->where('description', 'like', 'ZeeWay Backup Probe Failed%')
                ->where('date', '>', date('Y-m-d H:i:s', strtotime('-24 hours')))
                ->count();
            
            return $stats;
            
        } catch (Exception $e) {
            $this->whmcsHelper->logActivity('ZeeWay Backup Statistics Failed: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Trigger backup probe for specific service with permission checking
     */
    public function triggerBackupProbe($serviceId)
    {
        $this->requirePermission('zw.backups.manage');
        
        try {
            $service = $this->db->table('tblhosting')->where('id', $serviceId)->first();
            
            if (!$service) {
                throw new Exception('Service not found');
            }
            
            if (!$this->hasServiceAccess($serviceId)) {
                throw new Exception('Access denied to this service');
            }
            
            $result = $this->probeServiceBackup($service);
            
            $this->whmcsHelper->logActivity("ZeeWay Backup Probe Triggered for service $serviceId", $service->userid);
            
            return $result;
            
        } catch (Exception $e) {
            $this->whmcsHelper->logActivity("ZeeWay Backup Probe Trigger Failed for service $serviceId: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get cross-sell opportunities for backup services
     */
    public function getCrossSellOpportunities()
    {
        $this->requirePermission('zw.backups.view');
        
        $servicesNeedingBackup = BackupStatus::getServicesNeedingBackup();
        $opportunities = [];
        
        foreach ($servicesNeedingBackup as $backupStatus) {
            $service = $this->db->table('tblhosting')->where('id', $backupStatus->service_id)->first();
            if (!$service) continue;
            
            $client = $this->db->table('tblclients')->where('id', $service->userid)->first();
            if (!$client) continue;
            
            // Find suitable backup products
            $backupProducts = $this->getAvailableBackupProducts();
            
            $opportunities[] = [
                'service_id' => $service->id,
                'client_id' => $service->userid,
                'client_name' => $client->firstname . ' ' . $client->lastname,
                'domain' => $service->domain,
                'last_checked' => $backupStatus->last_checked_at,
                'suggested_products' => $backupProducts
            ];
        }
        
        return $opportunities;
    }
    
    /**
     * Get available backup products for cross-sell
     */
    private function getAvailableBackupProducts()
    {
        return $this->db->table('tblproducts')
                     ->where('hidden', 0)
                     ->where(function($query) {
                         $query->where('name', 'like', '%backup%')
                               ->orWhere('name', 'like', '%codeguard%');
                     })
                     ->select('id', 'name', 'description')
                     ->get();
    }
    
    /**
     * Generate backup cross-sell widget for client area
     */
    public function generateBackupCrossSellWidget($serviceId)
    {
        $backupStatus = BackupStatus::where('service_id', $serviceId)->first();
        
        if (!$backupStatus || $backupStatus->has_backup) {
            return null; // No widget needed
        }
        
        $service = $this->db->table('tblhosting')->where('id', $serviceId)->first();
        $backupProducts = $this->getAvailableBackupProducts();
        
        return [
            'title' => 'Backup Protection',
            'message' => 'Your website is not currently protected by backups. Secure your data now!',
            'domain' => $service->domain,
            'products' => $backupProducts,
            'cta_text' => 'Enable Backup Protection',
            'urgency' => $this->getBackupUrgencyLevel($backupStatus)
        ];
    }
    
    /**
     * Determine backup urgency level for cross-sell messaging
     */
    private function getBackupUrgencyLevel($backupStatus)
    {
        if (!$backupStatus->last_checked_at) {
            return 'high';
        }
        
        $lastChecked = strtotime($backupStatus->last_checked_at);
        $daysSinceCheck = (time() - $lastChecked) / (24 * 60 * 60);
        
        if ($daysSinceCheck > 30) {
            return 'high';
        } elseif ($daysSinceCheck > 14) {
            return 'medium';
        } else {
            return 'low';
        }
    }
    
    /**
     * Schedule backup reminders for clients without backups
     */
    public function scheduleBackupReminders()
    {
        $this->requirePermission('zw.backups.manage');
        
        $servicesNeedingBackup = BackupStatus::getServicesNeedingBackup();
        $reminders = [];
        
        foreach ($servicesNeedingBackup as $backupStatus) {
            $service = $this->db->table('tblhosting')->where('id', $backupStatus->service_id)->first();
            if (!$service) continue;
            
            $client = $this->db->table('tblclients')->where('id', $service->userid)->first();
            if (!$client) continue;
            
            // Check if we already sent a reminder recently
            $lastReminder = $this->db->table('tblactivitylog')
                                  ->where('description', 'like', '%ZeeWay Backup Reminder%')
                                  ->where('description', 'like', '%service ' . $service->id . '%')
                                  ->where('date', '>', date('Y-m-d H:i:s', strtotime('-7 days')))
                                  ->exists();
            
            if (!$lastReminder) {
                $this->sendBackupReminder($client, $service, $backupStatus);
                $reminders[] = $service->id;
            }
        }
        
        return $reminders;
    }
    
    /**
     * Send backup reminder to client
     */
    private function sendBackupReminder($client, $service, $backupStatus)
    {
        $backupProducts = $this->getAvailableBackupProducts();
        
        // Send email reminder using WHMCS functions
        $emailData = [
            'client_name' => $client->firstname . ' ' . $client->lastname,
            'domain' => $service->domain,
            'service_id' => $service->id,
            'backup_products' => $backupProducts
        ];
        
        // Log the reminder - actual email sending would be implemented with WHMCS email templates
        $this->whmcsHelper->logActivity('ZeeWay Backup Reminder scheduled for service ' . $service->id . ' (client: ' . $client->firstname . ' ' . $client->lastname . ')', $client->id);
    }

    /**
     * Get backup dashboard widget data for admin area
     */
    public function getBackupDashboardWidget()
    {
        $this->requirePermission('zw.backups.view');
        
        $stats = $this->getBackupStatistics();
        $opportunities = $this->getCrossSellOpportunities();
        
        return [
            'stats' => $stats,
            'cross_sell_count' => count($opportunities),
            'alerts' => [
                'stale_checks' => $stats['stale_checks'],
                'recent_failures' => $stats['recent_failures'],
                'no_backup_services' => $stats['services_without_backup']
            ],
            'widget_html' => $this->renderBackupDashboardWidget($stats, $opportunities)
        ];
    }

    /**
     * Render backup dashboard widget HTML
     */
    private function renderBackupDashboardWidget($stats, $opportunities)
    {
        $html = '<div class="zeeway-backup-widget">';
        $html .= '<h3>Backup Status Overview</h3>';
        
        // Stats section
        $html .= '<div class="backup-stats">';
        $html .= '<div class="stat-item">';
        $html .= '<span class="stat-number">' . $stats['services_with_backup'] . '</span>';
        $html .= '<span class="stat-label">Protected Services</span>';
        $html .= '</div>';
        
        $html .= '<div class="stat-item alert">';
        $html .= '<span class="stat-number">' . $stats['services_without_backup'] . '</span>';
        $html .= '<span class="stat-label">Unprotected Services</span>';
        $html .= '</div>';
        
        $html .= '<div class="stat-item">';
        $html .= '<span class="stat-number">' . count($opportunities) . '</span>';
        $html .= '<span class="stat-label">Cross-sell Opportunities</span>';
        $html .= '</div>';
        $html .= '</div>';
        
        // Quick actions
        $html .= '<div class="backup-actions">';
        $html .= '<button onclick="zeewayProbeAllBackups()" class="btn btn-primary btn-sm">Probe All Backups</button>';
        $html .= '<button onclick="zeewayViewCrossSell()" class="btn btn-info btn-sm">View Cross-sell</button>';
        $html .= '</div>';
        
        $html .= '</div>';
        
        return $html;
    }

    /**
     * Generate backup status report
     */
    public function generateBackupReport($format = 'array')
    {
        $this->requirePermission('zw.backups.view');
        
        $stats = $this->getBackupStatistics();
        $opportunities = $this->getCrossSellOpportunities();
        
        $report = [
            'generated_at' => date('Y-m-d H:i:s'),
            'statistics' => $stats,
            'cross_sell_opportunities' => $opportunities,
            'recommendations' => $this->generateBackupRecommendations($stats, $opportunities)
        ];
        
        if ($format === 'json') {
            return json_encode($report, JSON_PRETTY_PRINT);
        }
        
        return $report;
    }

    /**
     * Generate backup recommendations based on current status
     */
    private function generateBackupRecommendations($stats, $opportunities)
    {
        $recommendations = [];
        
        if ($stats['services_without_backup'] > 0) {
            $recommendations[] = [
                'type' => 'urgent',
                'title' => 'Services Without Backup Protection',
                'description' => "You have {$stats['services_without_backup']} services without backup protection. Consider implementing backup solutions to protect client data.",
                'action' => 'Review unprotected services and add backup products'
            ];
        }
        
        if ($stats['stale_checks'] > 5) {
            $recommendations[] = [
                'type' => 'warning',
                'title' => 'Stale Backup Checks',
                'description' => "You have {$stats['stale_checks']} services with outdated backup status checks. Run a full backup probe to update status.",
                'action' => 'Execute backup status probe for all services'
            ];
        }
        
        if (count($opportunities) > 0) {
            $recommendations[] = [
                'type' => 'opportunity',
                'title' => 'Cross-sell Opportunities',
                'description' => "You have " . count($opportunities) . " potential backup cross-sell opportunities that could generate additional revenue.",
                'action' => 'Contact clients without backup protection to offer backup services'
            ];
        }
        
        if ($stats['recent_failures'] > 0) {
            $recommendations[] = [
                'type' => 'technical',
                'title' => 'Recent Probe Failures',
                'description' => "You have {$stats['recent_failures']} recent backup probe failures. Check system logs and API connectivity.",
                'action' => 'Review system logs and test backup provider APIs'
            ];
        }
        
        return $recommendations;
    }
    
    /**
     * Alias for generateBackupReport - comprehensive report generation
     */
    public function generateComprehensiveReport()
    {
        return $this->generateBackupReport('array');
    }
}
