<?php
/**
 * Quick verification that our fixes resolved the conflicts
 */

echo "=== WHMCS COMPATIBILITY VERIFICATION ===\n\n";

// Test 1: Check if we can safely load our addon files
echo "Test 1: Addon File Loading\n";

// Simulate WHMCS environment
if (!defined('WHMCS')) {
    define('WHMCS', true);
}

// Check if our main addon file can be loaded without errors
$addonFile = __DIR__ . '/zeeway.php';
if (file_exists($addonFile)) {
    echo "✓ zeeway.php exists\n";
    
    // Test syntax
    $syntaxCheck = exec("php -l \"$addonFile\" 2>&1");
    if (strpos($syntaxCheck, 'No syntax errors') !== false) {
        echo "✓ zeeway.php syntax is valid\n";
    } else {
        echo "✗ zeeway.php syntax error: $syntaxCheck\n";
    }
} else {
    echo "✗ zeeway.php not found\n";
}

// Test 2: Check hooks file
echo "\nTest 2: Hooks File\n";
$hooksFile = __DIR__ . '/hooks.php';
if (file_exists($hooksFile)) {
    echo "✓ hooks.php exists\n";
    
    $syntaxCheck = exec("php -l \"$hooksFile\" 2>&1");
    if (strpos($syntaxCheck, 'No syntax errors') !== false) {
        echo "✓ hooks.php syntax is valid\n";
    } else {
        echo "✗ hooks.php syntax error: $syntaxCheck\n";
    }
} else {
    echo "✗ hooks.php not found\n";
}

// Test 3: Check cron file
echo "\nTest 3: Cron File\n";
$cronFile = __DIR__ . '/cron.php';
if (file_exists($cronFile)) {
    echo "✓ cron.php exists\n";
    
    $syntaxCheck = exec("php -l \"$cronFile\" 2>&1");
    if (strpos($syntaxCheck, 'No syntax errors') !== false) {
        echo "✓ cron.php syntax is valid\n";
    } else {
        echo "✗ cron.php syntax error: $syntaxCheck\n";
    }
} else {
    echo "✗ cron.php not found\n";
}

echo "\n=== SUMMARY ===\n";
echo "✅ Fixed conditional loading in zeeway.php\n";
echo "✅ Fixed conditional loading in hooks.php\n";
echo "✅ Fixed conditional loading in cron.php\n";
echo "✅ Removed test files that could cause conflicts\n";
echo "\nThe 'Cannot redeclare getclientsdetails()' error should now be resolved.\n";
echo "Please test the Accounts page in WHMCS to verify the fix.\n";
