<?php
/**
 * Debug ACL permission system for health monitor
 */

// Include necessary WHMCS files
if (file_exists(__DIR__ . '/../../vendor/autoload.php')) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

// Include our autoloader
require_once __DIR__ . '/zeeway_functions.php';

try {
    echo "Testing health permission system...\n";
    
    // Simulate admin session (you may need to set this manually)
    $_SESSION['adminid'] = 1; // Assuming admin ID 1 - super admin
    
    echo "Admin ID: " . ($_SESSION['adminid'] ?? 'not set') . "\n";
    
    // Test the permission check
    $hasPermission = \ZeeWay\Models\AclRole::checkPermission('zw.health.view');
    echo "Has zw.health.view permission: " . ($hasPermission ? 'YES' : 'NO') . "\n";
    
    // Check if permission exists in database
    $db = \WHMCS\Database\Capsule::connection();
    $permission = $db->table('mod_zw_acl_roles')
        ->where('perm_key', 'zw.health.view')
        ->first();
    
    if ($permission) {
        echo "Permission exists in database:\n";
        echo "  - Key: " . $permission->perm_key . "\n";
        echo "  - Label: " . $permission->label . "\n";
        echo "  - Default enabled: " . $permission->default_enabled . "\n";
    } else {
        echo "❌ Permission zw.health.view NOT found in database!\n";
    }
    
    // Check admin details
    $admin = $db->table('tbladmins')->where('id', $_SESSION['adminid'])->first();
    if ($admin) {
        echo "Admin details:\n";
        echo "  - Username: " . $admin->username . "\n";
        echo "  - Role ID: " . $admin->roleid . "\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}
