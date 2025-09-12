<?php
/**
 * Simple IP detection test
 */

echo "Testing basic connectivity and IP detection...\n\n";

// Test 1: Check if we can make any HTTP requests
echo "Test 1: Basic HTTP connectivity test\n";
$testUrl = 'http://httpbin.org/ip';
echo "Trying: $testUrl\n";

$context = stream_context_create([
    'http' => [
        'timeout' => 10,
        'user_agent' => 'Test/1.0'
    ]
]);

$result = @file_get_contents($testUrl, false, $context);
if ($result !== false) {
    echo "✓ HTTP request successful\n";
    echo "Response: " . trim($result) . "\n\n";
} else {
    echo "✗ HTTP request failed\n";
    $error = error_get_last();
    if ($error) {
        echo "Error: " . $error['message'] . "\n";
    }
    echo "\n";
}

// Test 2: Try simple HTTP IP services
echo "Test 2: Simple HTTP IP services\n";
$httpServices = [
    'http://checkip.dyndns.org',
    'http://ipecho.net/plain',
    'http://myexternalip.com/raw'
];

foreach ($httpServices as $service) {
    echo "Trying: $service\n";
    $result = @file_get_contents($service, false, $context);
    if ($result !== false) {
        $result = trim($result);
        echo "✓ Response: '$result'\n";
        
        // Extract IP from response (some services return HTML)
        if (preg_match('/(\d+\.\d+\.\d+\.\d+)/', $result, $matches)) {
            $ip = $matches[1];
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE)) {
                echo "✓ Valid public IP found: $ip\n";
                break;
            }
        }
    } else {
        echo "✗ Failed\n";
    }
}

echo "\nTest 3: Check PHP configuration\n";
echo "allow_url_fopen: " . (ini_get('allow_url_fopen') ? 'enabled' : 'DISABLED') . "\n";
echo "user_agent: " . ini_get('user_agent') . "\n";
echo "default_socket_timeout: " . ini_get('default_socket_timeout') . "s\n";

echo "\nTest 4: Try cURL if available\n";
if (function_exists('curl_init')) {
    echo "cURL is available, testing...\n";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://api.ipify.org');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Test/1.0');
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // For testing
    
    $result = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($result !== false && $httpCode == 200) {
        echo "✓ cURL HTTPS request successful: " . trim($result) . "\n";
    } else {
        echo "✗ cURL failed - HTTP Code: $httpCode, Error: $error\n";
    }
} else {
    echo "cURL not available\n";
}
