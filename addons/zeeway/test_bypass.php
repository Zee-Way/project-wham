<?php
/**
 * Test script for T2.2 Development License Bypass
 * 
 * This script tests the bypass functionality without requiring WHMCS environment
 */

// Simulate development environment
$_SERVER['HTTP_HOST'] = 'localhost';

// Mock logActivity function
if (!function_exists('logActivity')) {
    function logActivity($message) {
        echo "LOG: $message\n";
    }
}

// Include the bypass logic (simplified version for testing)
function isDevelopmentBypassActive() {
    $bypassFile = __DIR__ . '/.zeeway_license_bypass';
    
    if (!file_exists($bypassFile)) {
        echo "❌ Bypass file not found: $bypassFile\n";
        return false;
    }
    
    $content = trim(file_get_contents($bypassFile));
    $today = date('Y-m-d');
    
    echo "📄 Bypass file content: '$content'\n";
    echo "📅 Today's date: '$today'\n";
    
    // File must contain today's date for security
    if ($content !== $today) {
        echo "❌ Bypass file date mismatch\n";
        return false;
    }
    
    // Only allow in development environments
    $isDevelopment = (
        defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE ||
        strpos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false ||
        strpos($_SERVER['HTTP_HOST'] ?? '', '127.0.0.1') !== false ||
        strpos($_SERVER['HTTP_HOST'] ?? '', '.local') !== false ||
        strpos($_SERVER['HTTP_HOST'] ?? '', '.dev') !== false ||
        strpos($_SERVER['HTTP_HOST'] ?? '', '.test') !== false
    );
    
    echo "🌐 Host: " . ($_SERVER['HTTP_HOST'] ?? 'CLI') . "\n";
    echo "🔧 Is Development: " . ($isDevelopment ? 'YES' : 'NO') . "\n";
    
    if ($isDevelopment) {
        logActivity("ZeeWay License Bypass: Development bypass active for " . ($_SERVER['HTTP_HOST'] ?? 'CLI'));
        return true;
    }
    
    return false;
}

echo "🧪 Testing T2.2 Development License Bypass\n";
echo "==========================================\n\n";

echo "Test 1: Bypass with correct date and localhost\n";
echo "-----------------------------------------------\n";
$bypassActive = isDevelopmentBypassActive();
echo "✅ Bypass Active: " . ($bypassActive ? 'YES' : 'NO') . "\n\n";

echo "Test 2: Simulating production environment\n";
echo "------------------------------------------\n";
$_SERVER['HTTP_HOST'] = 'production.example.com';
$bypassActive = isDevelopmentBypassActive();
echo "✅ Bypass Active: " . ($bypassActive ? 'YES' : 'NO') . "\n\n";

echo "Test 3: Testing with invalid date\n";
echo "----------------------------------\n";
// Temporarily modify the bypass file
$bypassFile = __DIR__ . '/.zeeway_license_bypass';
$originalContent = file_get_contents($bypassFile);
file_put_contents($bypassFile, '2025-01-01');

$_SERVER['HTTP_HOST'] = 'localhost';
$bypassActive = isDevelopmentBypassActive();
echo "✅ Bypass Active: " . ($bypassActive ? 'YES' : 'NO') . "\n\n";

// Restore original content
file_put_contents($bypassFile, $originalContent);

echo "🎉 T2.2 Bypass Testing Complete!\n";
