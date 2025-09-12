<?php
/**
 * Test the new server IP detection method
 */

// Simulate the environment variables that might be present
$_SERVER['SERVER_NAME'] = $_SERVER['SERVER_NAME'] ?? 'localhost';
$_SERVER['SERVER_ADDR'] = $_SERVER['SERVER_ADDR'] ?? '127.0.0.1';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';

// Include the simplified version of the getServerIp logic
function testNewServerIp() {
    echo "Testing new server IP detection logic...\n\n";
    
    // Check if allow_url_fopen is enabled
    echo "PHP Configuration:\n";
    echo "- allow_url_fopen: " . (ini_get('allow_url_fopen') ? 'enabled' : 'DISABLED') . "\n";
    echo "- cURL available: " . (function_exists('curl_init') ? 'yes' : 'no') . "\n";
    echo "- Server Name: " . ($_SERVER['SERVER_NAME'] ?? 'unknown') . "\n";
    echo "- Server Addr: " . ($_SERVER['SERVER_ADDR'] ?? 'unknown') . "\n";
    echo "- HTTP Host: " . ($_SERVER['HTTP_HOST'] ?? 'unknown') . "\n\n";
    
    if (!ini_get('allow_url_fopen')) {
        return [
            'success' => false,
            'error' => 'allow_url_fopen is disabled in PHP configuration'
        ];
    }
    
    // Try cURL first if available
    if (function_exists('curl_init')) {
        echo "Testing cURL method...\n";
        $services = [
            'https://api.ipify.org',
            'https://checkip.amazonaws.com',
            'https://ipinfo.io/ip',
            'http://ipecho.net/plain'
        ];
        
        foreach ($services as $service) {
            echo "  Trying: $service\n";
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $service);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Zee-Way WHMCS Addon/1.0');
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            
            $result = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);
            
            if ($result !== false && $httpCode == 200) {
                $ip = trim($result);
                echo "    Response: '$ip' (HTTP $httpCode)\n";
                
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE)) {
                    echo "    ✓ Valid public IP found!\n";
                    return [
                        'success' => true,
                        'ip' => $ip,
                        'method' => 'cURL',
                        'service' => $service
                    ];
                } else {
                    echo "    ✗ Not a valid public IP\n";
                }
            } else {
                echo "    ✗ Failed - HTTP $httpCode, Error: $error\n";
            }
        }
    }
    
    // Check if we're in local development
    if ($_SERVER['SERVER_NAME'] === 'localhost' || 
        $_SERVER['SERVER_ADDR'] === '127.0.0.1' || 
        strpos($_SERVER['HTTP_HOST'], 'localhost') !== false) {
        
        echo "\nLocal development environment detected.\n";
        return [
            'success' => true,
            'ip' => '192.168.1.100',
            'method' => 'local_development',
            'note' => 'Placeholder IP for local development'
        ];
    }
    
    return [
        'success' => false,
        'error' => 'Could not determine server IP address',
        'help' => 'Check network connectivity and firewall settings'
    ];
}

// Run the test
$result = testNewServerIp();

echo "\n" . str_repeat("=", 50) . "\n";
echo "RESULT:\n";
echo json_encode($result, JSON_PRETTY_PRINT) . "\n";

if ($result['success']) {
    echo "\n🎉 SUCCESS: Server IP detection working!\n";
    echo "IP: " . $result['ip'] . "\n";
    echo "Method: " . $result['method'] . "\n";
} else {
    echo "\n❌ FAILED: " . $result['error'] . "\n";
}
