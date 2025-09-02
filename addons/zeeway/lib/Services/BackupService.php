<?php

namespace ZeeWay\Services;

use ZeeWay\Models\BackupStatus;
use ZeeWay\Api\LogicBoxes;
use WHMCS\Database\Capsule;

class BackupService
{
    public function probeBackupStatus($serviceId = null)
    {
        $services = $serviceId ? 
            [Capsule::table('tblhosting')->where('id', $serviceId)->first()] :
            Capsule::table('tblhosting')->where('producttype', 'hostingaccount')->get();
        
        $results = [];
        
        foreach ($services as $service) {
            $results[$service->id] = $this->probeServiceBackup($service);
        }
        
        return $results;
    }
    
    private function probeServiceBackup($service)
    {
        try {
            // Check for CodeGuard products first
            $hasCodeGuard = $this->checkCodeGuardBackup($service->userid);
            
            if ($hasCodeGuard) {
                BackupStatus::updateStatus(
                    $service->id,
                    $service->domain,
                    true,
                    'codeguard',
                    'CodeGuard backup detected'
                );
                
                return ['status' => 'success', 'provider' => 'codeguard'];
            }
            
            // Check native LB backup
            $nativeBackup = $this->checkNativeBackup($service);
            
            BackupStatus::updateStatus(
                $service->id,
                $service->domain,
                $nativeBackup['enabled'],
                $nativeBackup['enabled'] ? 'native' : 'none',
                $nativeBackup['details']
            );
            
            return [
                'status' => 'success', 
                'provider' => $nativeBackup['enabled'] ? 'native' : 'none',
                'details' => $nativeBackup['details']
            ];
            
        } catch (Exception $e) {
            logActivity('ZeeWay Backup Probe Failed for service ' . $service->id . ': ' . $e->getMessage());
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }
    
    private function checkCodeGuardBackup($clientId)
    {
        $codeGuardProducts = Capsule::table('tblhosting as h')
            ->join('tblproducts as p', 'h.packageid', '=', 'p.id')
            ->where('h.userid', $clientId)
            ->where('h.domainstatus', 'Active')
            ->where(function($query) {
                $query->where('p.name', 'like', '%codeguard%')
                      ->orWhere('p.name', 'like', '%backup%');
            })
            ->exists();
        
        return $codeGuardProducts;
    }
    
    private function checkNativeBackup($service)
    {
        if (!$service->domain) {
            return ['enabled' => false, 'details' => 'No domain configured'];
        }
        
        // Get account details to find LogicBoxes order ID
        $orderIdField = 'LB Order ID'; // Custom field name
        $orderIdValue = Capsule::table('tblcustomfieldsvalues as cfv')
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
    
    public function getCrossSellOpportunities()
    {
        $servicesNeedingBackup = BackupStatus::getServicesNeedingBackup();
        $opportunities = [];
        
        foreach ($servicesNeedingBackup as $backupStatus) {
            $service = Capsule::table('tblhosting')->where('id', $backupStatus->service_id)->first();
            if (!$service) continue;
            
            $client = Capsule::table('tblclients')->where('id', $service->userid)->first();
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
    
    private function getAvailableBackupProducts()
    {
        return Capsule::table('tblproducts')
                     ->where('hidden', 0)
                     ->where(function($query) {
                         $query->where('name', 'like', '%backup%')
                               ->orWhere('name', 'like', '%codeguard%');
                     })
                     ->select('id', 'name', 'description')
                     ->get();
    }
    
    public function generateBackupCrossSellWidget($serviceId)
    {
        $backupStatus = BackupStatus::where('service_id', $serviceId)->first();
        
        if (!$backupStatus || $backupStatus->has_backup) {
            return null; // No widget needed
        }
        
        $service = Capsule::table('tblhosting')->where('id', $serviceId)->first();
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
    
    private function getBackupUrgencyLevel($backupStatus)
    {
        if (!$backupStatus->last_checked_at) {
            return 'high';
        }
        
        $daysSinceCheck = $backupStatus->last_checked_at->diffInDays(now());
        
        if ($daysSinceCheck > 30) {
            return 'high';
        } elseif ($daysSinceCheck > 14) {
            return 'medium';
        } else {
            return 'low';
        }
    }
    
    public function scheduleBackupReminders()
    {
        $servicesNeedingBackup = BackupStatus::getServicesNeedingBackup();
        $reminders = [];
        
        foreach ($servicesNeedingBackup as $backupStatus) {
            $service = Capsule::table('tblhosting')->where('id', $backupStatus->service_id)->first();
            if (!$service) continue;
            
            $client = Capsule::table('tblclients')->where('id', $service->userid)->first();
            if (!$client) continue;
            
            // Check if we already sent a reminder recently
            $lastReminder = Capsule::table('tblactivitylog')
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
    
    private function sendBackupReminder($client, $service, $backupStatus)
    {
        $backupProducts = $this->getAvailableBackupProducts();
        
        // Send email reminder
        $emailData = [
            'client_name' => $client->firstname . ' ' . $client->lastname,
            'domain' => $service->domain,
            'service_id' => $service->id,
            'backup_products' => $backupProducts,
            'login_url' => 'https://' . $_SERVER['HTTP_HOST'] . '/clientarea.php'
        ];
        
        // Use WHMCS email system
        sendMessage('ZeeWay Backup Reminder', $client->id, $emailData);
        
        // Log activity
        logActivity('ZeeWay Backup Reminder sent for service ' . $service->id, $client->id);
    }
}
