<?php
/**
 * Test database connectivity and accounts data
 */

// Simulate basic WHMCS environment
define('WHMCS', true);

echo "=== ACCOUNTS DATABASE DEBUG TEST ===\n\n";

// Test 1: Check if we can connect to database
echo "Test 1: Database Connection\n";
try {
    // Try to load WHMCS database config
    $whmcsPath = dirname(__DIR__, 2); // Go up two levels from addons/zeeway
    $configPath = $whmcsPath . '/configuration.php';
    
    if (file_exists($configPath)) {
        echo "✓ Found WHMCS config at: $configPath\n";
        
        // Include WHMCS config to get database settings
        require_once($configPath);
        
        echo "Database configured:\n";
        echo "  Host: " . $db_host . "\n";
        echo "  Database: " . $db_name . "\n";
        echo "  Username: " . $db_username . "\n";
        
        // Test PDO connection
        $dsn = "mysql:host=$db_host;dbname=$db_name;charset=utf8";
        $pdo = new PDO($dsn, $db_username, $db_password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        echo "✓ Database connection successful\n\n";
        
        // Test 2: Check if table exists
        echo "Test 2: Table Structure\n";
        $stmt = $pdo->query("SHOW TABLES LIKE 'mod_zw_lb_accounts'");
        if ($stmt->rowCount() > 0) {
            echo "✓ Table 'mod_zw_lb_accounts' exists\n";
            
            // Check table structure
            $stmt = $pdo->query("DESCRIBE mod_zw_lb_accounts");
            $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo "Table columns:\n";
            foreach ($columns as $column) {
                echo "  - " . $column['Field'] . " (" . $column['Type'] . ")\n";
            }
        } else {
            echo "✗ Table 'mod_zw_lb_accounts' does not exist\n";
            return;
        }
        
        echo "\n";
        
        // Test 3: Check account data
        echo "Test 3: Account Data\n";
        $stmt = $pdo->query("SELECT * FROM mod_zw_lb_accounts ORDER BY id");
        $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "Found " . count($accounts) . " total accounts:\n";
        foreach ($accounts as $account) {
            echo "  Account ID: " . $account['id'] . "\n";
            echo "    Label: " . $account['label'] . "\n";
            echo "    Reseller ID: " . $account['reseller_id'] . "\n";
            echo "    Status: " . $account['status'] . "\n";
            echo "    Is Default: " . ($account['is_default'] ? 'Yes' : 'No') . "\n";
            echo "    Created: " . $account['created_at'] . "\n";
            echo "\n";
        }
        
        // Test 4: Check filtered data (what the application should see)
        echo "Test 4: Filtered Data (status != 'deleted')\n";
        $stmt = $pdo->prepare("SELECT * FROM mod_zw_lb_accounts WHERE status != 'deleted' ORDER BY id");
        $stmt->execute();
        $activeAccounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "Found " . count($activeAccounts) . " active accounts:\n";
        foreach ($activeAccounts as $account) {
            echo "  - " . $account['label'] . " (ID: " . $account['id'] . ", Status: " . $account['status'] . ")\n";
        }
        
        echo "\n";
        
        // Test 5: Test the exact query from our model
        echo "Test 5: Model Query Simulation\n";
        try {
            $stmt = $pdo->prepare("SELECT * FROM mod_zw_lb_accounts WHERE status != ? ORDER BY id");
            $stmt->execute(['deleted']);
            $modelResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "Model query returned " . count($modelResults) . " accounts:\n";
            foreach ($modelResults as $account) {
                echo "  - " . $account['label'] . " (mapped as 'name' for template)\n";
            }
        } catch (Exception $e) {
            echo "✗ Model query failed: " . $e->getMessage() . "\n";
        }
        
    } else {
        echo "✗ WHMCS configuration not found at: $configPath\n";
        echo "Please run this test from the WHMCS addons/zeeway directory\n";
    }
    
} catch (Exception $e) {
    echo "✗ Database error: " . $e->getMessage() . "\n";
}

echo "\n=== RECOMMENDATIONS ===\n";
echo "1. Check WHMCS error logs for debug messages\n";
echo "2. Verify WHMCS database connection is working\n";
echo "3. Ensure mod_zw_lb_accounts table has correct data\n";
echo "4. Check if WHMCS Capsule ORM is initialized properly\n";
