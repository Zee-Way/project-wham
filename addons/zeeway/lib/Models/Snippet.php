<?php

namespace ZeeWay\Models;

use ZeeWay\Models\AbstractModel;
use WHMCS\Database\Capsule;
use Exception;

class Snippet extends AbstractModel
{
    protected static $table = 'mod_zw_snippets';
    
    protected $fillable = [
        'slug',
        'label',
        'template_markdown',
        'enabled'
    ];
    
    public static function getEnabled()
    {
        return static::where('enabled', 1)->orderBy('label')->get();
    }
    
    public function render($tokens = [])
    {
        $content = $this->template_markdown;
        
        foreach ($tokens as $key => $value) {
            $content = str_replace('{' . $key . '}', $value, $content);
        }
        
        return $content;
    }
    
    public static function getAvailableTokens()
    {
        return [
            'client_name' => 'Client Name',
            'service_id' => 'Service ID',
            'plan_name' => 'Plan Name',
            'plan_limits' => 'Plan Limits',
            'renewal_date' => 'Renewal Date',
            'domain' => 'Domain Name',
            'nameservers' => 'Name Servers',
            'panel_login_link' => 'Panel Login Link',
            'backup_status' => 'Backup Status'
        ];
    }
    
    public function resolveTokensForService($serviceId)
    {
        try {
            $service = Capsule::table('tblhosting')->where('id', $serviceId)->first();
            if (!$service) {
                return [];
            }
            
            $client = Capsule::table('tblclients')->where('id', $service->userid)->first();
            $product = Capsule::table('tblproducts')->where('id', $service->packageid)->first();
            
            $tokens = [
                'client_name' => $client ? $client->firstname . ' ' . $client->lastname : 'N/A',
                'service_id' => $serviceId,
                'plan_name' => $product ? $product->name : 'N/A',
                'plan_limits' => $this->getPlanLimits($service),
                'renewal_date' => $service->nextduedate,
                'domain' => $service->domain,
                'nameservers' => $this->getNameservers($service),
                'panel_login_link' => $this->getPanelLoginLink($service),
                'backup_status' => $this->getBackupStatus($serviceId)
            ];
            
            return $tokens;
        } catch (Exception $e) {
            logActivity('ZeeWay Snippet Token Resolution Failed: ' . $e->getMessage());
            return [];
        }
    }
    
    private function getPlanLimits($service)
    {
        // Get plan limits from service configuration
        $limits = [];
        if ($service->configoption1) $limits[] = 'Storage: ' . $service->configoption1;
        if ($service->configoption2) $limits[] = 'Bandwidth: ' . $service->configoption2;
        if ($service->configoption3) $limits[] = 'Databases: ' . $service->configoption3;
        
        return implode(', ', $limits) ?: 'Standard limits apply';
    }
    
    private function getNameservers($service)
    {
        // Get nameservers from service or hosting account's product server
        $ns1 = $service->ns1;
        $ns2 = $service->ns2;
        
        // If no nameservers set, try to get from product server
        if (!$ns1 || !$ns2) {
            $server = Capsule::table('tblservers')
                            ->join('tblproducts', 'tblservers.id', '=', 'tblproducts.servertype')
                            ->where('tblproducts.id', $service->packageid)
                            ->select('tblservers.nameserver1', 'tblservers.nameserver2')
                            ->first();
            
            if ($server) {
                $ns1 = $ns1 ?: $server->nameserver1;
                $ns2 = $ns2 ?: $server->nameserver2;
            }
        }
        
        // Fallback to LogicBoxes default nameservers
        $ns1 = $ns1 ?: 'ns1.logicboxesdomains.com';
        $ns2 = $ns2 ?: 'ns2.logicboxesdomains.com';
        
        return $ns1 . ', ' . $ns2;
    }
    
    private function getPanelLoginLink($service)
    {
        try {
            // Get the LogicBoxes order ID for this service
            $orderData = Capsule::table('tblcustomfields')
                              ->join('tblcustomfieldsvalues', 'tblcustomfields.id', '=', 'tblcustomfieldsvalues.fieldid')
                              ->where('tblcustomfields.fieldname', 'LogicBoxes Order ID')
                              ->where('tblcustomfieldsvalues.relid', $service->id)
                              ->select('tblcustomfieldsvalues.value')
                              ->first();
            
            if (!$orderData || !$orderData->value) {
                return 'Panel login not available (Order ID missing)';
            }
            
            // Generate real SSO token
            $ssoService = new \ZeeWay\Services\SSOService();
            $ssoResult = $ssoService->generatePanelSSO($service->id, $orderData->value);
            
            if ($ssoResult['success']) {
                return $ssoResult['sso_url'];
            } else {
                return 'Panel login temporarily unavailable (' . ($ssoResult['error'] ?? 'SSO error') . ')';
            }
            
        } catch (Exception $e) {
            logActivity('ZeeWay Snippet SSO Generation Failed: ' . $e->getMessage());
            return 'Panel login temporarily unavailable';
        }
    }
    
    private function getBackupStatus($serviceId)
    {
        $backup = BackupStatus::where('service_id', $serviceId)->first();
        if (!$backup) {
            return 'Unknown';
        }
        
        if ($backup->has_backup) {
            $age = $backup->getBackupAge();
            return 'Enabled (Last backup: ' . ($age ? $age . ' hours ago' : 'recently') . ')';
        } else {
            return 'Not enabled';
        }
    }
}
