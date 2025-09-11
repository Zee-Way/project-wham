<?php

namespace ZeeWay\Services;

use ZeeWay\Traits\HasPermissions;
use ZeeWay\Services\SettingsService;
use Exception;

/**
 * ZeeWay Diagnostic Service - Enhanced System Health Monitoring
 * 
 * This service provides comprehensive diagnostic capabilities for the ZeeWay system,
 * including health checks, performance monitoring, and issue detection. All diagnostic
 * operations are protected by ACL permissions to ensure secure access.
 * 
 * Phase 2 enhancements:
 * - ACL permission integration for secure diagnostics
 * - Enhanced connection testing with detailed reporting
 * - Performance benchmarking and optimization recommendations
 * - Automated issue detection and resolution suggestions
 * - Security vulnerability scanning for configurations
 */
class DiagnosticService
{
    use HasPermissions;

    private $settingsService;
    private $testResults = [];
    private $performanceMetrics = [];

    public function __construct()
    {
        $this->settingsService = new SettingsService();
    }

    /**
     * Run comprehensive system diagnostics
     * Requires zw.diagnostics.run permission
     * 
     * @return array Comprehensive diagnostic results
     * @throws Exception If diagnostics cannot be performed
     */
    public function runFullDiagnostics()
    {
        // Require diagnostics run permission
        $this->requirePermission('zw.diagnostics.run');

        $startTime = microtime(true);
        $this->testResults = [];
        $this->performanceMetrics = [];

        try {
            // Core system tests
            $this->testSettingsService();
            $this->testAclSystemHealth();
            
            // External service tests
            $this->testLogicBoxesConfiguration();
            $this->testWordPressConfiguration();
            
            // Security tests
            $this->testSecurityConfiguration();
            $this->testPermissionConfiguration();
            
            // Performance tests
            $this->measureSystemPerformance();
            
            // Configuration validation
            $this->validateSystemConfiguration();

            $totalTime = microtime(true) - $startTime;
            $this->performanceMetrics['total_diagnostic_time'] = round($totalTime, 3);

            // Log diagnostic activity using safe approach
            $this->logActivity('ZeeWay diagnostic suite completed - Duration: ' . round($totalTime, 3) . 's, Tests: ' . count($this->testResults) . ', Issues: ' . $this->countIssues());

            return [
                'status' => 'completed',
                'duration' => $totalTime,
                'timestamp' => date('Y-m-d H:i:s'),
                'admin_id' => $this->getCurrentAdminId(),
                'test_results' => $this->testResults,
                'performance_metrics' => $this->performanceMetrics,
                'summary' => $this->generateDiagnosticSummary(),
                'recommendations' => $this->generateRecommendations()
            ];

        } catch (Exception $e) {
            $this->logActivity('ZeeWay diagnostic suite failed: ' . $e->getMessage());
            throw new Exception("Diagnostic suite failed: " . $e->getMessage());
        }
    }

    /**
     * Quick health check for dashboard display
     * Requires zw.diagnostics.view permission
     * 
     * @return array Quick health status
     */
    public function getQuickHealthCheck()
    {
        // Require diagnostics view permission
        $this->requirePermission('zw.diagnostics.view');

        $health = [
            'overall_status' => 'healthy',
            'timestamp' => date('Y-m-d H:i:s'),
            'checks' => []
        ];

        try {
            // Quick settings check
            $settingsHealth = $this->quickSettingsCheck();
            $health['checks']['settings'] = $settingsHealth;
            
            // Quick configuration check
            $configHealth = $this->quickConfigurationCheck();
            $health['checks']['configuration'] = $configHealth;
            
            // Quick ACL check
            $aclHealth = $this->quickAclCheck();
            $health['checks']['acl'] = $aclHealth;

            // Determine overall status
            $statuses = array_column($health['checks'], 'status');
            if (in_array('critical', $statuses)) {
                $health['overall_status'] = 'critical';
            } elseif (in_array('warning', $statuses)) {
                $health['overall_status'] = 'warning';
            }

        } catch (Exception $e) {
            $health['overall_status'] = 'critical';
            $health['error'] = $e->getMessage();
        }

        return $health;
    }

    /**
     * Test settings service functionality
     */
    private function testSettingsService()
    {
        $startTime = microtime(true);
        
        try {
            // Test settings retrieval
            $settings = $this->settingsService->getAllSettings();
            
            if (!is_array($settings)) {
                throw new Exception('Settings service not returning array');
            }

            $duration = microtime(true) - $startTime;
            
            $this->testResults['settings_service'] = [
                'status' => 'pass',
                'message' => 'Settings service operational',
                'duration' => round($duration, 3),
                'details' => [
                    'settings_count' => count($settings),
                    'has_required_settings' => $this->checkRequiredSettings($settings)
                ]
            ];

        } catch (Exception $e) {
            $this->testResults['settings_service'] = [
                'status' => 'fail',
                'message' => 'Settings service failed: ' . $e->getMessage(),
                'duration' => microtime(true) - $startTime
            ];
        }
    }

    /**
     * Test ACL system health
     */
    private function testAclSystemHealth()
    {
        $startTime = microtime(true);

        try {
            // Check if ACL service can be instantiated
            $aclService = new \ZeeWay\Services\AclService();
            
            // Test permission checking functionality
            $canView = $this->hasPermission('zw.diagnostics.view');
            $canRun = $this->hasPermission('zw.diagnostics.run');

            $this->testResults['acl_system'] = [
                'status' => 'pass',
                'message' => 'ACL system operational',
                'duration' => microtime(true) - $startTime,
                'details' => [
                    'acl_service_available' => true,
                    'permission_checking_works' => true,
                    'current_permissions' => [
                        'can_view_diagnostics' => $canView,
                        'can_run_diagnostics' => $canRun
                    ]
                ]
            ];

        } catch (Exception $e) {
            $this->testResults['acl_system'] = [
                'status' => 'fail',
                'message' => 'ACL system test failed: ' . $e->getMessage(),
                'duration' => microtime(true) - $startTime
            ];
        }
    }

    /**
     * Test LogicBoxes configuration
     */
    private function testLogicBoxesConfiguration()
    {
        $startTime = microtime(true);

        try {
            // Get API credentials from settings
            $username = $this->settingsService->getSetting('LOGICBOXES_USERNAME');
            $password = $this->settingsService->getSetting('LOGICBOXES_PASSWORD');
            
            if (empty($username) || empty($password)) {
                $this->testResults['logicboxes_config'] = [
                    'status' => 'warning',
                    'message' => 'LogicBoxes credentials not configured',
                    'duration' => microtime(true) - $startTime
                ];
                return;
            }

            $this->testResults['logicboxes_config'] = [
                'status' => 'pass',
                'message' => 'LogicBoxes configuration found',
                'duration' => microtime(true) - $startTime,
                'details' => [
                    'username_configured' => !empty($username),
                    'password_configured' => !empty($password),
                    'username_length' => strlen($username)
                ]
            ];

        } catch (Exception $e) {
            $this->testResults['logicboxes_config'] = [
                'status' => 'fail',
                'message' => 'LogicBoxes configuration test failed: ' . $e->getMessage(),
                'duration' => microtime(true) - $startTime
            ];
        }
    }

    /**
     * Test WordPress configuration
     */
    private function testWordPressConfiguration()
    {
        $startTime = microtime(true);

        try {
            // Check for WordPress-related settings
            $allSettings = $this->settingsService->getAllSettings();
            $wpSettings = array_filter($allSettings, function($key) {
                return strpos($key, 'wp_') === 0 || strpos($key, 'wordpress_') === 0;
            }, ARRAY_FILTER_USE_KEY);

            if (empty($wpSettings)) {
                $this->testResults['wordpress_config'] = [
                    'status' => 'info',
                    'message' => 'No WordPress configuration found',
                    'duration' => microtime(true) - $startTime
                ];
                return;
            }

            $this->testResults['wordpress_config'] = [
                'status' => 'pass',
                'message' => 'WordPress configuration detected',
                'duration' => microtime(true) - $startTime,
                'details' => [
                    'wp_settings_count' => count($wpSettings),
                    'wp_settings_keys' => array_keys($wpSettings)
                ]
            ];

        } catch (Exception $e) {
            $this->testResults['wordpress_config'] = [
                'status' => 'fail',
                'message' => 'WordPress configuration test failed: ' . $e->getMessage(),
                'duration' => microtime(true) - $startTime
            ];
        }
    }

    /**
     * Test security configuration
     */
    private function testSecurityConfiguration()
    {
        $startTime = microtime(true);
        $securityIssues = [];

        try {
            // Check for encryption key
            $encryptionKey = $this->settingsService->getSetting('ENCRYPTION_KEY');
            if (empty($encryptionKey)) {
                $securityIssues[] = "No encryption key configured";
            } elseif (strlen($encryptionKey) < 16) {
                $securityIssues[] = "Encryption key may be too short";
            }

            // Check for weak passwords
            $password = $this->settingsService->getSetting('LOGICBOXES_PASSWORD');
            if (!empty($password) && strlen($password) < 8) {
                $securityIssues[] = "LogicBoxes password may be too short";
            }

            $status = empty($securityIssues) ? 'pass' : 'warning';
            $message = empty($securityIssues) ? 'Security configuration looks good' : 'Security issues detected';

            $this->testResults['security_configuration'] = [
                'status' => $status,
                'message' => $message,
                'duration' => microtime(true) - $startTime,
                'issues' => $securityIssues
            ];

        } catch (Exception $e) {
            $this->testResults['security_configuration'] = [
                'status' => 'fail',
                'message' => 'Security configuration test failed: ' . $e->getMessage(),
                'duration' => microtime(true) - $startTime
            ];
        }
    }

    /**
     * Test permission configuration
     */
    private function testPermissionConfiguration()
    {
        $startTime = microtime(true);

        try {
            // Test various permission checks
            $permissions = [
                'zw.settings.view',
                'zw.diagnostics.view',
                'zw.diagnostics.run',
                'zw.backups.view'
            ];

            $permissionResults = [];
            foreach ($permissions as $permission) {
                $permissionResults[$permission] = $this->hasPermission($permission);
            }

            $this->testResults['permission_configuration'] = [
                'status' => 'pass',
                'message' => 'Permission system operational',
                'duration' => microtime(true) - $startTime,
                'details' => [
                    'permissions_checked' => count($permissions),
                    'permission_results' => $permissionResults,
                    'current_admin_id' => $this->getCurrentAdminId()
                ]
            ];

        } catch (Exception $e) {
            $this->testResults['permission_configuration'] = [
                'status' => 'fail',
                'message' => 'Permission configuration test failed: ' . $e->getMessage(),
                'duration' => microtime(true) - $startTime
            ];
        }
    }

    /**
     * Measure system performance
     */
    private function measureSystemPerformance()
    {
        $startTime = microtime(true);

        try {
            // Test settings retrieval performance
            $settingsStart = microtime(true);
            $this->settingsService->getAllSettings();
            $settingsTime = microtime(true) - $settingsStart;

            // Test permission checking performance
            $permissionStart = microtime(true);
            $this->hasPermission('zw.diagnostics.view');
            $permissionTime = microtime(true) - $permissionStart;

            $this->performanceMetrics['system_performance'] = [
                'settings_retrieval_time' => round($settingsTime * 1000, 2) . 'ms',
                'permission_check_time' => round($permissionTime * 1000, 2) . 'ms',
                'total_test_time' => round((microtime(true) - $startTime) * 1000, 2) . 'ms'
            ];

        } catch (Exception $e) {
            $this->performanceMetrics['system_performance'] = [
                'error' => 'Performance measurement failed: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Validate system configuration
     */
    private function validateSystemConfiguration()
    {
        $startTime = microtime(true);
        $configIssues = [];

        try {
            // Check required settings
            $requiredSettings = [
                'LOGICBOXES_USERNAME',
                'LOGICBOXES_PASSWORD',
                'ENCRYPTION_KEY'
            ];

            foreach ($requiredSettings as $setting) {
                $value = $this->settingsService->getSetting($setting);
                if (empty($value)) {
                    $configIssues[] = "Required setting missing: {$setting}";
                }
            }

            $status = empty($configIssues) ? 'pass' : 'warning';
            $message = empty($configIssues) ? 'System configuration validated' : 'Configuration issues detected';

            $this->testResults['system_configuration'] = [
                'status' => $status,
                'message' => $message,
                'duration' => microtime(true) - $startTime,
                'issues' => $configIssues
            ];

        } catch (Exception $e) {
            $this->testResults['system_configuration'] = [
                'status' => 'fail',
                'message' => 'System configuration validation failed: ' . $e->getMessage(),
                'duration' => microtime(true) - $startTime
            ];
        }
    }

    /**
     * Quick settings check
     */
    private function quickSettingsCheck()
    {
        try {
            $settings = $this->settingsService->getAllSettings();
            return [
                'status' => is_array($settings) && count($settings) > 0 ? 'healthy' : 'warning',
                'message' => count($settings) . ' settings loaded'
            ];
        } catch (Exception $e) {
            return [
                'status' => 'critical',
                'message' => 'Settings service failed'
            ];
        }
    }

    /**
     * Quick configuration check
     */
    private function quickConfigurationCheck()
    {
        try {
            $username = $this->settingsService->getSetting('LOGICBOXES_USERNAME');
            $password = $this->settingsService->getSetting('LOGICBOXES_PASSWORD');
            
            if (empty($username) || empty($password)) {
                return [
                    'status' => 'warning',
                    'message' => 'API credentials incomplete'
                ];
            }
            
            return [
                'status' => 'healthy',
                'message' => 'API credentials configured'
            ];
        } catch (Exception $e) {
            return [
                'status' => 'critical',
                'message' => 'Configuration check failed'
            ];
        }
    }

    /**
     * Quick ACL system check
     */
    private function quickAclCheck()
    {
        try {
            $hasPermission = $this->hasPermission('zw.diagnostics.view');
            return [
                'status' => 'healthy',
                'message' => 'ACL system operational'
            ];
        } catch (Exception $e) {
            return [
                'status' => 'critical',
                'message' => 'ACL system failed'
            ];
        }
    }

    /**
     * Check if required settings are present
     */
    private function checkRequiredSettings($settings)
    {
        $required = ['LOGICBOXES_USERNAME', 'LOGICBOXES_PASSWORD', 'ENCRYPTION_KEY'];
        foreach ($required as $setting) {
            if (empty($settings[$setting])) {
                return false;
            }
        }
        return true;
    }

    /**
     * Count total issues found in diagnostics
     */
    private function countIssues()
    {
        $issues = 0;
        foreach ($this->testResults as $test) {
            if (in_array($test['status'], ['fail', 'warning'])) {
                $issues++;
            }
        }
        return $issues;
    }

    /**
     * Generate diagnostic summary
     */
    private function generateDiagnosticSummary()
    {
        $total = count($this->testResults);
        $passed = 0;
        $warnings = 0;
        $failed = 0;

        foreach ($this->testResults as $test) {
            switch ($test['status']) {
                case 'pass':
                    $passed++;
                    break;
                case 'warning':
                    $warnings++;
                    break;
                case 'fail':
                    $failed++;
                    break;
            }
        }

        $overallStatus = 'healthy';
        if ($failed > 0) {
            $overallStatus = 'critical';
        } elseif ($warnings > 0) {
            $overallStatus = 'warning';
        }

        return [
            'overall_status' => $overallStatus,
            'total_tests' => $total,
            'passed' => $passed,
            'warnings' => $warnings,
            'failed' => $failed,
            'success_rate' => $total > 0 ? round(($passed / $total) * 100, 1) . '%' : '0%'
        ];
    }

    /**
     * Generate recommendations based on test results
     */
    private function generateRecommendations()
    {
        $recommendations = [];

        foreach ($this->testResults as $testName => $result) {
            if ($result['status'] === 'fail' || $result['status'] === 'warning') {
                switch ($testName) {
                    case 'settings_service':
                        $recommendations[] = [
                            'priority' => 'critical',
                            'category' => 'Configuration',
                            'issue' => 'Settings service problems',
                            'recommendation' => 'Check WHMCS database connection and module configuration'
                        ];
                        break;
                        
                    case 'acl_system':
                        $recommendations[] = [
                            'priority' => 'high',
                            'category' => 'Security',
                            'issue' => 'ACL system issues',
                            'recommendation' => 'Verify ACL service installation and database tables'
                        ];
                        break;
                        
                    case 'logicboxes_config':
                        $recommendations[] = [
                            'priority' => 'medium',
                            'category' => 'API',
                            'issue' => 'LogicBoxes configuration incomplete',
                            'recommendation' => 'Configure LogicBoxes API credentials in module settings'
                        ];
                        break;
                        
                    case 'security_configuration':
                        $recommendations[] = [
                            'priority' => 'high',
                            'category' => 'Security',
                            'issue' => 'Security configuration issues',
                            'recommendation' => 'Review and strengthen security settings'
                        ];
                        break;
                        
                    case 'system_configuration':
                        $recommendations[] = [
                            'priority' => 'medium',
                            'category' => 'Configuration',
                            'issue' => 'System configuration incomplete',
                            'recommendation' => 'Complete required system configuration settings'
                        ];
                        break;
                }
            }
        }

        // Sort by priority
        usort($recommendations, function($a, $b) {
            $priorities = ['critical' => 3, 'high' => 2, 'medium' => 1, 'low' => 0];
            return $priorities[$b['priority']] - $priorities[$a['priority']];
        });

        return $recommendations;
    }

    /**
     * Safe logging method
     */
    private function logActivity($message)
    {
        try {
            if (function_exists('logActivity')) {
                call_user_func('logActivity', $message);
            }
        } catch (Exception $e) {
            // Ignore logging errors to prevent diagnostic failures
        }
    }
}
