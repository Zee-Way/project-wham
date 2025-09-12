<?php
/**
 * Test Account model fetchAll() method
 */

// Include necessary WHMCS files
if (file_exists(__DIR__ . '/../../vendor/autoload.php')) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

// Include our autoloader
require_once __DIR__ . '/zeeway_functions.php';

try {
    echo "Testing Account::fetchAll()...\n";
    
    $accounts = \ZeeWay\Models\Account::fetchAll();
    echo "Found " . count($accounts) . " accounts\n";
    
    if (!empty($accounts)) {
        echo "First account data:\n";
        print_r($accounts[0]);
    } else {
        echo "No accounts returned by fetchAll()\n";
        
        // Let's check if there are records in the database directly
        echo "\nChecking database directly...\n";
        $db = \WHMCS\Database\Capsule::connection();
        $count = $db->table('mod_zw_lb_accounts')->count();
        echo "Database shows {$count} total records in mod_zw_lb_accounts\n";
        
        if ($count > 0) {
            $records = $db->table('mod_zw_lb_accounts')->get();
            echo "Sample record:\n";
            print_r($records[0]);
        }
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}
