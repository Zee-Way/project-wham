<?php

namespace ZeeWay\Database\Migrations;

use WHMCS\Database\Capsule;
use WHMCS\Security\Encryption;
use ZeeWay\Models\Secret;

class ReencryptSecrets
{
    public function run()
    {
        $secrets = Capsule::table('mod_zw_secrets')->get();
        
        foreach ($secrets as $secret) {
            try {
                // Try to decrypt using old method first
                if (strpos($secret->value_encrypted, '|zeeway_salt') !== false) {
                    $decoded = base64_decode($secret->value_encrypted);
                    $plaintext = str_replace('|zeeway_salt', '', $decoded);
                    
                    // Re-encrypt using WHMCS SafeStorage
                    $encrypted = Encryption::encrypt($plaintext);
                    
                    // Update the record
                    Capsule::table('mod_zw_secrets')
                        ->where('id', $secret->id)
                        ->update([
                            'value_encrypted' => $encrypted,
                            'updated_at' => date('Y-m-d H:i:s')
                        ]);
                        
                    if (function_exists('logActivity')) {
                        logActivity('ZeeWay Secret Re-encrypted: ' . $secret->name);
                    }
                }
            } catch (\Exception $e) {
                if (function_exists('logActivity')) {
                    logActivity('ZeeWay Secret Re-encryption Failed: ' . $secret->name . ' - ' . $e->getMessage());
                }
            }
        }
        
        return [
            'success' => true,
            'message' => 'Secret re-encryption completed'
        ];
    }
}
