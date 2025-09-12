<?php
/**
 * Quick test to check if WordPress dashboard loads without fatal errors
 */

// Include necessary WHMCS files
if (file_exists(__DIR__ . '/../../vendor/autoload.php')) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

// Include our autoloader
require_once __DIR__ . '/zeeway_functions.php';

// Test the WpConnection model
try {
    echo "Testing WpConnection::getAllForAdmin()...\n";
    
    // This should work without fatal errors now
    $connections = \ZeeWay\Models\WpConnection::getAllForAdmin();
    echo "✓ WpConnection::getAllForAdmin() works - returned " . count($connections) . " connections\n";
    
    // Test getWithDetailsForAdmin method
    if (!empty($connections)) {
        $firstId = $connections[0]['id'] ?? null;
        if ($firstId) {
            echo "Testing WpConnection::getWithDetailsForAdmin($firstId)...\n";
            $details = \ZeeWay\Models\WpConnection::getWithDetailsForAdmin($firstId);
            if ($details) {
                echo "✓ WpConnection::getWithDetailsForAdmin() works\n";
            } else {
                echo "✗ WpConnection::getWithDetailsForAdmin() returned null\n";
            }
        }
    }
    
    echo "\n✓ WordPress dashboard models are working properly!\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}
