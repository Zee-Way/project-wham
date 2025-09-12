<?php

namespace ZeeWay\Services;

use Exception;
use ZeeWay\Models\WpConnection;
use ZeeWay\Models\WpMetrics;
use ZeeWay\Models\WpEvents;

class WordPressService
{
    private $connection;
    
    public function __construct(WpConnection $connection = null)
    {
        $this->connection = $connection;
    }
    
    /**
     * Create a new WordPress connection using app password
     */
    public static function connectWithAppPassword($serviceId, $siteUrl, $username, $appPassword)
    {
        // Clean up the site URL
        $siteUrl = rtrim($siteUrl, '/');
        if (!preg_match('~^https?://~i', $siteUrl)) {
            $siteUrl = 'https://' . $siteUrl;
        }
        
        // Create the auth token for app password
        $token = base64_encode($username . ':' . $appPassword);
        
        // Create connection
        $connection = WpConnection::createConnection(
            $serviceId,
            $siteUrl,
            WpConnection::AUTH_APP_PASS,
            $token
        );
        
        if ($connection->isConnected()) {
            WpEvents::logConnectionEstablished($connection->id, $siteUrl);
            
            // Immediately fetch initial metrics
            $service = new static($connection);
            $service->fetchAndUpdateMetrics();
        }
        
        return $connection;
    }
    
    /**
     * Create a new WordPress connection using connector plugin
     */
    public static function connectWithConnector($serviceId, $siteUrl, $oneTimeKey)
    {
        // Clean up the site URL
        $siteUrl = rtrim($siteUrl, '/');
        if (!preg_match('~^https?://~i', $siteUrl)) {
            $siteUrl = 'https://' . $siteUrl;
        }
        
        // Exchange one-time key for permanent token
        $token = static::exchangeOneTimeKey($siteUrl, $oneTimeKey);
        
        if (!$token) {
            throw new \Exception('Failed to exchange one-time key for permanent token');
        }
        
        // Create connection
        $connection = WpConnection::createConnection(
            $serviceId,
            $siteUrl,
            WpConnection::AUTH_CONNECTOR,
            $token
        );
        
        if ($connection->isConnected()) {
            WpEvents::logConnectionEstablished($connection->id, $siteUrl);
            
            // Immediately fetch initial metrics
            $service = new static($connection);
            $service->fetchAndUpdateMetrics();
        }
        
        return $connection;
    }
    
    /**
     * Exchange one-time key for permanent token with connector plugin
     */
    private static function exchangeOneTimeKey($siteUrl, $oneTimeKey)
    {
        $url = rtrim($siteUrl, '/') . '/wp-json/zeeway-connector/v1/exchange';
        
        $postData = json_encode(['one_time_key' => $oneTimeKey]);
        
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => [
                    'Content-Type: application/json',
                    'User-Agent: ZeeWay-WHMCS/1.0'
                ],
                'content' => $postData,
                'timeout' => 10
            ]
        ]);
        
        $response = @file_get_contents($url, false, $context);
        
        if ($response === false) {
            return false;
        }
        
        $data = json_decode($response, true);
        return isset($data['token']) ? $data['token'] : false;
    }
    
    /**
     * Fetch and update WordPress metrics for this connection
     */
    public function fetchAndUpdateMetrics()
    {
        if (!$this->connection || !$this->connection->isConnected()) {
            return false;
        }
        
        try {
            $metrics = $this->fetchMetricsFromWordPress();
            
            if ($metrics) {
                // Update metrics in database
                $wpMetrics = WpMetrics::updateMetrics($this->connection->id, $metrics);
                
                // Log events for significant changes
                $this->logMetricEvents($metrics);
                
                // Update connection last seen
                $this->connection->markAsConnected();
                
                return $wpMetrics;
            }
        } catch (\Exception $e) {
            // Connection failed - mark as needs auth
            $this->connection->markAsNeedsAuth();
            WpEvents::logConnectionLost($this->connection->id, $e->getMessage());
            return false;
        }
        
        return false;
    }
    
    /**
     * Fetch metrics from WordPress REST API
     */
    public function fetchMetricsFromWordPress()
    {
        $token = $this->connection->getDecryptedToken();
        if (!$token) {
            return false;
        }
        
        $baseUrl = rtrim($this->connection->site_url, '/');
        $metrics = [];
        
        try {
            // Core version and basic info
            $coreData = $this->makeRequest($baseUrl . '/wp-json/wp/v2', $token);
            if ($coreData) {
                $metrics['core_version'] = $this->extractCoreVersion($coreData);
            }

            // System health status
            $healthData = $this->makeRequest($baseUrl . '/wp-json/wp-site-health/v1/tests', $token);
            if ($healthData) {
                $metrics = array_merge($metrics, $this->parseHealthData($healthData));
            }

            // Updates available
            $updateData = $this->makeRequest($baseUrl . '/wp-json/wp/v2/updates', $token);
            if ($updateData) {
                $metrics['updates_core'] = count(array_filter($updateData, function($u) { return $u['type'] === 'core'; }));
                $metrics['updates_plugins'] = count(array_filter($updateData, function($u) { return $u['type'] === 'plugin'; }));
                $metrics['updates_themes'] = count(array_filter($updateData, function($u) { return $u['type'] === 'theme'; }));
            }

            // System info and configuration
            $systemData = $this->fetchSystemInfo($baseUrl, $token);
            if ($systemData) {
                $metrics = array_merge($metrics, $systemData);
            }
        
            // Security info and vulnerabilities
            $securityData = $this->fetchSecurityInfo($baseUrl, $token);
            if ($securityData) {
                $metrics = array_merge($metrics, $securityData);
            }
        
            // SSL/TLS Certificate info
            $tlsData = $this->checkTlsCertificate($baseUrl);
            if ($tlsData) {
                $metrics['tls_days_left'] = $tlsData['days_left'];
                $metrics['tls_valid'] = $tlsData['valid'];
            }
        
            // Check for XML-RPC and other security concerns
            $securityConfig = $this->fetchSecurityConfig($baseUrl, $token);
            if ($securityConfig) {
                $metrics = array_merge($metrics, $securityConfig);
            }
        } catch (Exception $e) {
            // Log the error but return partial metrics if any were collected
            error_log('WordPressService: Error fetching metrics: ' . $e->getMessage());
        }
        
        return $metrics;
    }
    
    /**
     * Make authenticated request to WordPress
     */
    private function makeRequest($url, $token)
    {
        $context = stream_context_create([
            'http' => [
                'header' => [
                    'Authorization: Basic ' . $token,
                    'User-Agent: ZeeWay-WHMCS/1.0'
                ],
                'timeout' => 10
            ]
        ]);
        
        $response = @file_get_contents($url, false, $context);
        
        if ($response === false) {
            throw new \Exception('Failed to connect to WordPress site');
        }
        
        return json_decode($response, true);
    }
    
    /**
     * Extract WordPress core version from API response
     */
    private function parseHealthData($healthData)
    {
        $metrics = [];
        
        if (empty($healthData['tests'])) {
            return $metrics;
        }

        $tests = $healthData['tests'];
        
        // PHP Version
        if (isset($tests['php_version'])) {
            $metrics['php_version'] = $tests['php_version']['php_version'] ?? null;
        }
        
        // WordPress Cron
        if (isset($tests['scheduled_events'])) {
            $metrics['cron_last_run_at'] = $tests['scheduled_events']['last_wp_cron'] ?? null;
        }
        
        // Cache detection
        $metrics['cache_detected'] = isset($tests['persistent_object_cache']) && 
                                   $tests['persistent_object_cache']['status'] === 'good' ? 1 : 0;
        
        return $metrics;
    }
    
    private function extractCoreVersion($data)
    {
        // First try site health endpoint
        try {
            $baseUrl = rtrim($this->connection->site_url, '/');
            $token = $this->connection->getDecryptedToken();
            $healthData = $this->makeRequest($baseUrl . '/wp-json/wp-site-health/v1/tests/wordpress-version', $token);
            
            if (isset($healthData['data']['wordpress_version'])) {
                return $healthData['data']['wordpress_version'];
            }
        } catch (Exception $e) {
            // Fallback to other methods
        }
        
        // Try namespaces
        if (isset($data['namespaces']) && is_array($data['namespaces'])) {
            foreach ($data['namespaces'] as $namespace) {
                if (strpos($namespace, 'wp/v') === 0) {
                    return substr($namespace, 5) . '.0'; // Approximate version
                }
            }
        }
        
        // Last resort fallback
        return isset($data['wp_version']) ? $data['wp_version'] : '6.4+'; // Generic fallback
    }
    
    /**
     * Fetch system information
     */
    private function checkTlsCertificate($url)
    {
        $tlsData = ['valid' => false, 'days_left' => 0];
        
        try {
            $context = stream_context_create(['ssl' => ['capture_peer_cert' => true]]);
            $resource = @stream_socket_client('ssl://' . parse_url($url, PHP_URL_HOST) . ':443', 
                                            $errno, $errstr, 30, STREAM_CLIENT_CONNECT, $context);
            
            if ($resource) {
                $context = stream_context_get_params($resource);
                $cert = openssl_x509_parse($context['options']['ssl']['peer_certificate']);
                
                if ($cert) {
                    $expiry = $cert['validTo_time_t'];
                    $daysLeft = floor(($expiry - time()) / (60 * 60 * 24));
                    
                    $tlsData = [
                        'valid' => $daysLeft > 0,
                        'days_left' => $daysLeft
                    ];
                }
            }
        } catch (Exception $e) {
            // Certificate check failed, return default values
        }
        
        return $tlsData;
    }
    
    private function fetchSecurityConfig($baseUrl, $token)
    {
        $config = [
            'search_visible' => 1,
            'xmlrpc_enabled' => 0
        ];
        
        try {
            // Check reading settings
            $settings = $this->makeRequest($baseUrl . '/wp-json/wp/v2/settings', $token);
            if (isset($settings['blog_public'])) {
                $config['search_visible'] = (int)$settings['blog_public'];
            }
            
            // Test XML-RPC availability
            $response = $this->makeRequest($baseUrl . '/xmlrpc.php', $token);
            $config['xmlrpc_enabled'] = $response !== false;
            
            // Get security plugin info if available
            $plugins = $this->makeRequest($baseUrl . '/wp-json/wp/v2/plugins', $token);
            $config['security_plugin'] = $this->detectSecurityPlugin($plugins);
            
        } catch (Exception $e) {
            // Failed to get security config
        }
        
        return $config;
    }
    
    private function fetchSystemInfo($baseUrl, $token)
    {
        $systemInfo = [];
        
        try {
            // Core updates check
            $coreUpdates = $this->makeRequest($baseUrl . '/wp-json/wp/v2/updates/core', $token);
            $systemInfo['updates_core'] = !empty($coreUpdates) ? 1 : 0;
            
            // Plugin and theme update checks
            $pluginUpdates = $this->makeRequest($baseUrl . '/wp-json/wp/v2/plugins/updates', $token);
            $themeUpdates = $this->makeRequest($baseUrl . '/wp-json/wp/v2/themes/updates', $token);
            
            $systemInfo['updates_plugins'] = is_array($pluginUpdates) ? count($pluginUpdates) : 0;
            $systemInfo['updates_themes'] = is_array($themeUpdates) ? count($themeUpdates) : 0;
            // System health info
            $healthData = $this->makeRequest($baseUrl . '/wp-json/wp-site-health/v1/tests', $token);
            if ($healthData) {
                $healthInfo = $this->parseHealthData($healthData);
                $systemInfo = array_merge($systemInfo, $healthInfo);
            }
            
            // PHP Info (if available through REST API)
            $phpInfo = $this->makeRequest($baseUrl . '/wp-json/wp-site-health/v1/debug/php', $token);
            if (isset($phpInfo['phpversion'])) {
                $systemInfo['php_version'] = $phpInfo['phpversion'];
            }
            
            // Check for caching plugins and configuration
            $cache = $this->detectCaching($baseUrl, $token);
            $systemInfo['cache_detected'] = $cache ? 1 : 0;
            
            // Scan for security vulnerabilities (using WPScan API if available)
            $vulnCount = $this->scanForVulnerabilities($baseUrl, $token);
            $systemInfo['vuln_count_high'] = $vulnCount;
            
        } catch (Exception $e) {
            // Return safe defaults if API calls fail
            $systemInfo = [
                'php_version' => phpversion(),
                'updates_core' => 0,
                'updates_plugins' => 0,
                'updates_themes' => 0,
                'cron_last_run_at' => null,
                'cache_detected' => 0,
                'vuln_count_high' => 0
            ];
        }
        
        return $systemInfo;
    }
    
    /**
     * Fetch security information
     */
    private function detectSecurityPlugin($plugins)
    {
        $securityPlugins = [
            'wordfence/wordfence.php',
            'sucuri-scanner/sucuri.php',
            'better-wp-security/better-wp-security.php',
            'all-in-one-wp-security-and-firewall/wp-security.php'
        ];
        
        foreach ($plugins as $plugin) {
            if (in_array($plugin['plugin'], $securityPlugins) && $plugin['status'] === 'active') {
                return $plugin['plugin'];
            }
        }
        
        return null;
    }
    
    private function detectCaching($baseUrl, $token)
    {
        // Common caching plugins
        $cachePlugins = [
            'wp-super-cache/wp-cache.php',
            'w3-total-cache/w3-total-cache.php',
            'wp-fastest-cache/wpFastestCache.php',
            'litespeed-cache/litespeed-cache.php'
        ];
        
        try {
            // Check for active caching plugins
            $plugins = $this->makeRequest($baseUrl . '/wp-json/wp/v2/plugins', $token);
            foreach ($plugins as $plugin) {
                if (in_array($plugin['plugin'], $cachePlugins) && $plugin['status'] === 'active') {
                    return true;
                }
            }
            
            // Check for cache headers
            $headers = get_headers($baseUrl, 1);
            $cacheHeaders = ['x-cache', 'cf-cache-status', 'x-litespeed-cache'];
            
            foreach ($cacheHeaders as $header) {
                if (isset($headers[$header])) {
                    return true;
                }
            }
        } catch (Exception $e) {
            // Cache detection failed
        }
        
        return false;
    }
    
    private function scanForVulnerabilities($baseUrl, $token)
    {
        $vulnCount = 0;
        
        try {
            // Get all active plugins
            $plugins = $this->makeRequest($baseUrl . '/wp-json/wp/v2/plugins', $token);
            
            // Check core version against known vulnerabilities
            $coreVuln = $this->checkCoreVulnerabilities($baseUrl, $token);
            $vulnCount += $coreVuln;
            
            // Check plugins against WPScan API if available
            foreach ($plugins as $plugin) {
                if ($plugin['status'] === 'active') {
                    $pluginVuln = $this->checkPluginVulnerabilities($plugin['plugin'], $plugin['version']);
                    $vulnCount += $pluginVuln;
                }
            }
        } catch (Exception $e) {
            // Vulnerability scan failed
        }
        
        return $vulnCount;
    }
    
    private function fetchSecurityInfo($baseUrl, $token)
    {
        $securityInfo = [
            'vuln_count_high' => 0,
            'search_visible' => 1,
            'xmlrpc_enabled' => 0
        ];
        
        try {
            // Core security checks
            $securityChecks = $this->makeRequest($baseUrl . '/wp-json/wp-site-health/v1/tests/security', $token);
            if ($securityChecks) {
                $securityInfo = array_merge($securityInfo, $this->parseSecurityChecks($securityChecks));
            }
            
            // Check specific security settings
            $settings = $this->makeRequest($baseUrl . '/wp-json/wp/v2/settings', $token);
            if (isset($settings['blog_public'])) {
                $securityInfo['search_visible'] = (int)$settings['blog_public'];
            }
            
            // Check XML-RPC status
            $response = @file_get_contents($baseUrl . '/xmlrpc.php');
            $securityInfo['xmlrpc_enabled'] = $response !== false ? 1 : 0;
            
            // Get security scan results
            $vulnCount = $this->scanForVulnerabilities($baseUrl, $token);
            $securityInfo['vuln_count_high'] = $vulnCount;
            
        } catch (Exception $e) {
            logActivity('ZeeWay WordPress Security Check Failed: ' . $e->getMessage());
        }
        
        return $securityInfo;
    }
    
    private function checkCoreVulnerabilities($baseUrl, $token) 
    {
        try {
            // Get WordPress version
            $version = $this->fetchWordPressVersion($baseUrl, $token);
            if (!$version) {
                return 0;
            }
            
            // Check against WPScan API if credentials are configured
            $wpscanApiKey = \WHMCS\Config\Setting::getValue('zeeway_wpscan_api_key');
            if ($wpscanApiKey) {
                $api = "https://wpscan.com/api/v3/wordpresses/{$version}";
                $headers = ["Authorization: Token token={$wpscanApiKey}"];
                
                $ch = curl_init($api);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                $response = curl_exec($ch);
                curl_close($ch);
                
                if ($response) {
                    $data = json_decode($response, true);
                    return count(array_filter($data['vulnerabilities'] ?? [], 
                        fn($v) => ($v['cvss_v3'] ?? 0) >= 7.0)
                    );
                }
            }
        } catch (Exception $e) {
            // Vulnerability check failed
        }
        
        return 0;
    }
    
    private function checkPluginVulnerabilities($pluginSlug, $version)
    {
        try {
            $wpscanApiKey = \WHMCS\Config\Setting::getValue('zeeway_wpscan_api_key');
            if (!$wpscanApiKey) {
                return 0;
            }
            
            $api = "https://wpscan.com/api/v3/plugins/{$pluginSlug}";
            $headers = ["Authorization: Token token={$wpscanApiKey}"];
            
            $ch = curl_init($api);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            $response = curl_exec($ch);
            curl_close($ch);
            
            if ($response) {
                $data = json_decode($response, true);
                return count(array_filter($data['vulnerabilities'] ?? [], 
                    function($v) use ($version) {
                        return ($v['cvss_v3'] ?? 0) >= 7.0 && 
                               version_compare($version, $v['fixed_in'] ?? '999.999.999', '<');
                    }
                ));
            }
        } catch (Exception $e) {
            // Vulnerability check failed
        }
        
        return 0;
    }
    
    private function parseSecurityChecks($checks)
    {
        $securityInfo = [];
        
        foreach ($checks as $check) {
            switch ($check['test']) {
                case 'file_permissions':
                    $securityInfo['file_perms_secure'] = $check['status'] === 'good' ? 1 : 0;
                    break;
                case 'debug_enabled':
                    $securityInfo['debug_mode'] = $check['status'] === 'good' ? 0 : 1;
                    break;
                case 'ssl_support':
                    $securityInfo['ssl_enabled'] = $check['status'] === 'good' ? 1 : 0;
                    break;
            }
        }
        
        return $securityInfo;
    }
    
    private function fetchWordPressVersion($baseUrl, $token)
    {
        try {
            $healthData = $this->makeRequest($baseUrl . '/wp-json/wp-site-health/v1/tests/wordpress-version', $token);
            return $healthData['wp_version'] ?? null;
        } catch (Exception $e) {
            return null;
        }
    }
    
    /**
     * Log events based on metric changes
     */
    private function logMetricEvents($metrics)
    {
        $connectionId = $this->connection->id;
        
        // Log security alerts
        if (isset($metrics['vuln_count_high']) && $metrics['vuln_count_high'] > 0) {
            WpEvents::logVulnerabilityDetected($connectionId, [
                'count' => $metrics['vuln_count_high']
            ]);
        }
        
        // Log update notifications
        if (isset($metrics['updates_core']) && $metrics['updates_core'] > 0) {
            WpEvents::logUpdateAvailable($connectionId, 'core', $metrics['updates_core']);
        }
        
        if (isset($metrics['updates_plugins']) && $metrics['updates_plugins'] > 0) {
            WpEvents::logUpdateAvailable($connectionId, 'plugins', $metrics['updates_plugins']);
        }
        
        // Log TLS expiration warnings
        if (isset($metrics['tls_days_left']) && $metrics['tls_days_left'] < 30) {
            WpEvents::logTlsExpiring($connectionId, $metrics['tls_days_left']);
        }
        
        // Log cron issues
        if (isset($metrics['cron_last_run_at'])) {
            $lastRun = new \DateTime($metrics['cron_last_run_at']);
            $now = new \DateTime();
            $hoursSince = $now->diff($lastRun)->h + ($now->diff($lastRun)->days * 24);
            
            if ($hoursSince > 24) {
                WpEvents::logCronFailure($connectionId, $metrics['cron_last_run_at']);
            }
        }
    }
    
    /**
     * Test connection and return status
     */
    public function testConnection()
    {
        if (!$this->connection) {
            return ['success' => false, 'message' => 'No connection configured'];
        }
        
        try {
            $result = $this->connection->testConnection();
            
            if ($result) {
                return [
                    'success' => true,
                    'message' => 'Connection successful',
                    'status' => $this->connection->status
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Connection failed - please check credentials',
                    'status' => $this->connection->status
                ];
            }
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Connection error: ' . $e->getMessage(),
                'status' => 'error'
            ];
        }
    }
    
    /**
     * Disconnect and cleanup
     */
    public function disconnect()
    {
        if (!$this->connection) {
            return false;
        }
        
        WpEvents::logEvent(
            $this->connection->id,
            WpEvents::EVENT_CONNECTION_LOST,
            WpEvents::SEVERITY_INFO,
            ['message' => 'Connection manually disconnected']
        );
        
        return $this->connection->disconnect();
    }
    
    /**
     * Get health summary for dashboard
     */
    public function getHealthSummary()
    {
        if (!$this->connection) {
            return null;
        }
        
        $metrics = $this->connection->latestMetrics();
        if (!$metrics) {
            return [
                'status' => 'no_data',
                'message' => 'No metrics available'
            ];
        }
        
        return [
            'status' => $metrics->getHealthStatus(),
            'security_score' => $metrics->getSecurityScore(),
            'core_version' => $metrics->core_version,
            'total_updates' => $metrics->getTotalUpdates(),
            'vulnerabilities' => $metrics->vuln_count_high,
            'tls_status' => $metrics->getTlsStatus(),
            'last_check' => $metrics->last_check_at,
            'recommendations' => $metrics->getRecommendations()
        ];
    }
    
    /**
     * Get connection by service ID
     */
    public static function getConnectionByService($serviceId)
    {
        return WpConnection::findByService($serviceId);
    }
    
    /**
     * Generate one-time key for connector plugin
     */
    public static function generateOneTimeKey()
    {
        return \bin2hex(\random_bytes(16));
    }
}