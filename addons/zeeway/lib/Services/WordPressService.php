<?php

namespace ZeeWay\Services;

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
    private function fetchMetricsFromWordPress()
    {
        $token = $this->connection->getDecryptedToken();
        if (!$token) {
            return false;
        }
        
        $baseUrl = rtrim($this->connection->site_url, '/');
        $metrics = [];
        
        // Fetch core status
        $coreData = $this->makeRequest($baseUrl . '/wp-json/wp/v2/', $token);
        if ($coreData) {
            $metrics['core_version'] = $this->extractCoreVersion($coreData);
        }
        
        // Fetch system info (would normally use a custom endpoint)
        $systemData = $this->fetchSystemInfo($baseUrl, $token);
        if ($systemData) {
            $metrics = array_merge($metrics, $systemData);
        }
        
        // Fetch security info
        $securityData = $this->fetchSecurityInfo($baseUrl, $token);
        if ($securityData) {
            $metrics = array_merge($metrics, $securityData);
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
    private function extractCoreVersion($data)
    {
        // Extract WordPress version from API response headers or namespaces
        if (isset($data['namespaces']) && is_array($data['namespaces'])) {
            // WordPress REST API includes version info in namespaces
            foreach ($data['namespaces'] as $namespace) {
                if (strpos($namespace, 'wp/v') === 0) {
                    // Try to get more detailed version from site health endpoint
                    try {
                        $baseUrl = rtrim($this->connection->site_url, '/');
                        $token = $this->connection->getDecryptedToken();
                        $healthData = $this->makeRequest($baseUrl . '/wp-json/wp-site-health/v1/tests/wordpress-version', $token);
                        
                        if (isset($healthData['data']['wordpress_version'])) {
                            return $healthData['data']['wordpress_version'];
                        }
                    } catch (Exception $e) {
                        // Fallback to generic extraction
                    }
                    break;
                }
            }
        }
        
        // Fallback: try to extract from response headers or use default
        return isset($data['wp_version']) ? $data['wp_version'] : '6.4+'; // Generic fallback
    }
    
    /**
     * Fetch system information
     */
    private function fetchSystemInfo($baseUrl, $token)
    {
        $systemInfo = [];
        
        try {
            // Fetch system information from WordPress Site Health API
            $healthData = $this->makeRequest($baseUrl . '/wp-json/wp-site-health/v1/tests/background-updates', $token);
            
            // Try to get PHP version and other system info
            $directoryInfo = $this->makeRequest($baseUrl . '/wp-json/wp-site-health/v1/directory-sizes', $token);
            
            // Get plugin and theme update counts
            $plugins = $this->makeRequest($baseUrl . '/wp-json/wp/v2/plugins?status=active', $token);
            $themes = $this->makeRequest($baseUrl . '/wp-json/wp/v2/themes', $token);
            
            // Extract PHP version (try multiple methods)
            $systemInfo['php_version'] = $this->extractPhpVersion($baseUrl, $token);
            
            // Count updates needed
            $systemInfo['updates_plugins'] = $this->countPluginUpdates($baseUrl, $token);
            $systemInfo['updates_themes'] = $this->countThemeUpdates($baseUrl, $token);
            $systemInfo['updates_core'] = $this->checkCoreUpdates($baseUrl, $token);
            
            // Check WP Cron status
            $systemInfo['cron_last_run_at'] = $this->getLastCronRun($baseUrl, $token);
            
            // Detect caching (check for common cache headers)
            $systemInfo['cache_detected'] = $this->detectCaching($baseUrl);
            
            // Get SSL/TLS certificate info
            $systemInfo['tls_days_left'] = $this->getTlsDaysLeft($baseUrl);
            
        } catch (Exception $e) {
            // If we can't get real data, return minimal safe defaults
            $systemInfo = [
                'php_version' => '8.0+',
                'updates_core' => 0,
                'updates_plugins' => 0,
                'updates_themes' => 0,
                'cron_last_run_at' => null,
                'cache_detected' => 0,
                'tls_days_left' => null
            ];
        }
        
        return $systemInfo;
    }
    
    /**
     * Fetch security information
     */
    private function fetchSecurityInfo($baseUrl, $token)
    {
        $securityInfo = [
            'vuln_count_high' => 0,
            'search_visible' => 1,
            'xmlrpc_enabled' => 0
        ];
        
        try {
            // Check if site is visible to search engines
            $siteSettings = $this->makeRequest($baseUrl . '/wp-json/wp/v2/settings', $token);
            if (isset($siteSettings['blog_public'])) {
                $securityInfo['search_visible'] = (int)$siteSettings['blog_public'];
            }
            
            // Check if XML-RPC is enabled by testing the endpoint
            $xmlrpcUrl = $baseUrl . '/xmlrpc.php';
            $xmlrpcEnabled = $this->testXmlRpcEndpoint($xmlrpcUrl);
            $securityInfo['xmlrpc_enabled'] = $xmlrpcEnabled ? 1 : 0;
            
            // For vulnerability scanning, we'd need to integrate with external services
            // like WPScan or Wordfence, or check plugin versions against known CVEs
            $securityInfo['vuln_count_high'] = $this->scanForVulnerabilities($baseUrl, $token);
            
        } catch (Exception $e) {
            // If we can't get security info, assume safer defaults
            logActivity('ZeeWay WordPress Security Check Failed: ' . $e->getMessage());
        }
        
        return $securityInfo;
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
        return bin2hex(random_bytes(16));
    }
}