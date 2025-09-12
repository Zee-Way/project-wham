<?php
/**
 * Test script for server IP detection
 */

// Test the IP detection logic
function testServerIp() {
    // Try multiple services to get the server's public IP
    $services = [
        'https://api.ipify.org',
        'https://checkip.amazonaws.com',
        'https://ipinfo.io/ip',
        'https://icanhazip.com'
    ];
    
    echo "Testing server IP detection...\n\n";
    
    foreach ($services as $service) {
        echo "Trying service: $service\n";
        
        $context = stream_context_create([
            'http' => [
                'timeout' => 10,
                'user_agent' => 'Zee-Way WHMCS Addon/1.0',
                'method' => 'GET',
                'ignore_errors' => true
            ]
        ]);
        
        $ip = @file_get_contents($service, false, $context);
        if ($ip !== false) {
            $ip = trim($ip);
            echo "  Response: '$ip' (length: " . strlen($ip) . ")\n";
            
            // Validate IP format
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                echo "  ✓ Valid IP format\n";
                
                // Check if it's a public IP
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE)) {
                    echo "  ✓ Valid public IP: $ip\n";
                    echo "\nServer IP detection successful: $ip\n";
                    return $ip;
                } else {
                    echo "  ✗ Private/local IP detected\n";
                }
            } else {
                echo "  ✗ Invalid IP format\n";
            }
        } else {
            echo "  ✗ Failed to get response\n";
            $error = error_get_last();
            if ($error) {
                echo "    PHP Error: " . $error['message'] . "\n";
            }
        }
        echo "\n";
    }
    
    echo "❌ Could not determine server IP from any service\n";
    return null;
}

// Run the test
$serverIp = testServerIp();

if ($serverIp) {
    echo "\n🎉 SUCCESS: Server IP detected as $serverIp\n";
    echo "This is the IP that LogicBoxes would see when your server makes API calls.\n";
} else {
    echo "\n💥 FAILED: Could not detect server IP\n";
    echo "You may need to check firewall settings or network connectivity.\n";
}
