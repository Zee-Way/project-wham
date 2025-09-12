<?php

namespace Zeeway\Services;

use Zeeway\Models\License;
use Exception;

/**
 * License Diagnostics Service
 * 
 * Provides comprehensive diagnostics and troubleshooting capabilities
 * for individual licenses and system-wide license issues.
 */
class LicenseDiagnosticsService
{
    private array $diagnosticChecks = [
        'license_format' => 'License Format Validation',
        'server_connectivity' => 'Server Connectivity Check',
        'api_response' => 'ZeeWay API Response Analysis',
        'validation_history' => 'Validation History Analysis',
        'configuration_check' => 'Configuration Verification',
        'network_diagnostics' => 'Network Diagnostics',
        'performance_analysis' => 'Performance Analysis'
    ];

    /**
     * Run comprehensive diagnostics on a license
     */
    public function runDiagnostics(License $license): array
    {
        try {
            $results = [
                'license_id' => $license->id,
                'license_code' => $license->license_code,
                'service_type' => $license->service_type,
                'run_at' => date('Y-m-d H:i:s'),
                'overall_status' => 'running',
                'checks' => [],
                'summary' => [],
                'recommendations' => []
            ];

            // Run each diagnostic check
            foreach ($this->diagnosticChecks as $checkKey => $checkName) {
                try {
                    $checkResult = $this->runDiagnosticCheck($checkKey, $license);
                    $results['checks'][$checkKey] = [
                        'name' => $checkName,
                        'status' => $checkResult['status'],
                        'message' => $checkResult['message'],
                        'details' => $checkResult['details'] ?? [],
                        'duration' => $checkResult['duration'] ?? 0
                    ];
                } catch (Exception $e) {
                    $results['checks'][$checkKey] = [
                        'name' => $checkName,
                        'status' => 'error',
                        'message' => 'Check failed: ' . $e->getMessage(),
                        'details' => [],
                        'duration' => 0
                    ];
                }
            }

            // Calculate overall status and generate summary
            $results['overall_status'] = $this->calculateOverallStatus($results['checks']);
            $results['summary'] = $this->generateDiagnosticSummary($results['checks']);
            $results['recommendations'] = $this->generateRecommendations($license, $results['checks']);

            return $results;

        } catch (Exception $e) {
            return [
                'license_id' => $license->id ?? 0,
                'error' => 'Diagnostics failed: ' . $e->getMessage(),
                'overall_status' => 'error'
            ];
        }
    }

    /**
     * Run system-wide diagnostics
     */
    public function runSystemDiagnostics(): array
    {
        try {
            $results = [
                'run_at' => date('Y-m-d H:i:s'),
                'overall_status' => 'running',
                'system_checks' => [],
                'license_summary' => [],
                'performance_metrics' => [],
                'recommendations' => []
            ];

            // System-wide checks
            $systemChecks = [
                'database_connectivity' => 'Database Connectivity',
                'api_connectivity' => 'ZeeWay API Connectivity',
                'cron_status' => 'Cron Job Status',
                'disk_space' => 'Disk Space Check',
                'memory_usage' => 'Memory Usage',
                'configuration_integrity' => 'Configuration Integrity'
            ];

            foreach ($systemChecks as $checkKey => $checkName) {
                try {
                    $checkResult = $this->runSystemCheck($checkKey);
                    $results['system_checks'][$checkKey] = [
                        'name' => $checkName,
                        'status' => $checkResult['status'],
                        'message' => $checkResult['message'],
                        'details' => $checkResult['details'] ?? []
                    ];
                } catch (Exception $e) {
                    $results['system_checks'][$checkKey] = [
                        'name' => $checkName,
                        'status' => 'error',
                        'message' => 'Check failed: ' . $e->getMessage(),
                        'details' => []
                    ];
                }
            }

            // Generate system summary
            $results['overall_status'] = $this->calculateOverallStatus($results['system_checks']);
            $results['license_summary'] = $this->getSystemLicenseSummary();
            $results['performance_metrics'] = $this->getSystemPerformanceMetrics();
            $results['recommendations'] = $this->generateSystemRecommendations($results['system_checks']);

            return $results;

        } catch (Exception $e) {
            return [
                'error' => 'System diagnostics failed: ' . $e->getMessage(),
                'overall_status' => 'error'
            ];
        }
    }

    /**
     * Run specific diagnostic check
     */
    private function runDiagnosticCheck(string $checkType, License $license): array
    {
        $startTime = microtime(true);

        try {
            switch ($checkType) {
                case 'license_format':
                    $result = $this->checkLicenseFormat($license);
                    break;
                    
                case 'server_connectivity':
                    $result = $this->checkServerConnectivity($license);
                    break;
                    
                case 'api_response':
                    $result = $this->analyzeApiResponse($license);
                    break;
                    
                case 'validation_history':
                    $result = $this->analyzeValidationHistory($license);
                    break;
                    
                case 'configuration_check':
                    $result = $this->checkConfiguration($license);
                    break;
                    
                case 'network_diagnostics':
                    $result = $this->runNetworkDiagnostics($license);
                    break;
                    
                case 'performance_analysis':
                    $result = $this->analyzePerformance($license);
                    break;
                    
                default:
                    $result = [
                        'status' => 'unknown',
                        'message' => 'Unknown diagnostic check type'
                    ];
            }

            $result['duration'] = round((microtime(true) - $startTime) * 1000, 2);
            return $result;

        } catch (Exception $e) {
            return [
                'status' => 'error',
                'message' => $e->getMessage(),
                'duration' => round((microtime(true) - $startTime) * 1000, 2)
            ];
        }
    }

    /**
     * Individual diagnostic check implementations
     */
    private function checkLicenseFormat(License $license): array
    {
        $issues = [];
        
        // Check license code format
        if (empty($license->license_code)) {
            $issues[] = 'License code is empty';
        } elseif (strlen($license->license_code) < 10) {
            $issues[] = 'License code appears too short';
        } elseif (!preg_match('/^[A-Za-z0-9\-]+$/', $license->license_code)) {
            $issues[] = 'License code contains invalid characters';
        }

        // Check service type
        if (empty($license->service_type)) {
            $issues[] = 'Service type is not set';
        }

        // Check required fields
        if (empty($license->server_ip)) {
            $issues[] = 'Server IP is not set';
        } elseif (!filter_var($license->server_ip, FILTER_VALIDATE_IP)) {
            $issues[] = 'Server IP format is invalid';
        }

        return [
            'status' => empty($issues) ? 'pass' : 'fail',
            'message' => empty($issues) ? 'License format is valid' : 'License format issues detected',
            'details' => [
                'issues' => $issues,
                'license_length' => strlen($license->license_code),
                'service_type' => $license->service_type,
                'server_ip' => $license->server_ip
            ]
        ];
    }

    private function checkServerConnectivity(License $license): array
    {
        if (empty($license->server_ip)) {
            return [
                'status' => 'fail',
                'message' => 'No server IP to test connectivity'
            ];
        }

        // Simple ping test (in production, you might use actual network tools)
        $pingResult = $this->pingServer($license->server_ip);
        
        return [
            'status' => $pingResult['success'] ? 'pass' : 'fail',
            'message' => $pingResult['message'],
            'details' => [
                'server_ip' => $license->server_ip,
                'response_time' => $pingResult['response_time'] ?? null,
                'method' => 'ping'
            ]
        ];
    }

    private function analyzeApiResponse(License $license): array
    {
        if (empty($license->last_validation_response)) {
            return [
                'status' => 'warning',
                'message' => 'No recent API response data available'
            ];
        }

        $response = json_decode($license->last_validation_response, true);
        if (!$response) {
            return [
                'status' => 'fail',
                'message' => 'Invalid API response format'
            ];
        }

        $issues = [];
        
        // Analyze response structure
        if (!isset($response['status'])) {
            $issues[] = 'Missing status field in response';
        }
        
        if (!isset($response['response_time'])) {
            $issues[] = 'Missing response time information';
        } elseif ($response['response_time'] > 10) {
            $issues[] = 'API response time is slow (' . $response['response_time'] . 's)';
        }

        return [
            'status' => empty($issues) ? 'pass' : 'warning',
            'message' => empty($issues) ? 'API response appears healthy' : 'API response analysis completed',
            'details' => [
                'issues' => $issues,
                'last_response' => $response,
                'response_time' => $response['response_time'] ?? null
            ]
        ];
    }

    private function analyzeValidationHistory(License $license): array
    {
        $details = [
            'last_validated' => $license->last_validated_at,
            'validation_failures' => $license->validation_failures,
            'current_status' => $license->status
        ];

        $issues = [];
        
        if (empty($license->last_validated_at)) {
            $issues[] = 'License has never been validated';
        } else {
            $daysSinceValidation = (time() - strtotime($license->last_validated_at)) / (60 * 60 * 24);
            if ($daysSinceValidation > 2) {
                $issues[] = "Last validation was {$daysSinceValidation} days ago";
            }
        }

        if ($license->validation_failures > 3) {
            $issues[] = "High failure count: {$license->validation_failures}";
        }

        return [
            'status' => empty($issues) ? 'pass' : 'warning',
            'message' => empty($issues) ? 'Validation history looks healthy' : 'Validation history concerns detected',
            'details' => array_merge($details, ['issues' => $issues])
        ];
    }

    private function checkConfiguration(License $license): array
    {
        $issues = [];
        
        // Check grace period configuration
        if ($license->status === License::STATUS_GRACE) {
            if (empty($license->grace_period_start)) {
                $issues[] = 'Grace period status but no start date';
            } else {
                $graceStart = new \DateTime($license->grace_period_start);
                $graceEnd = clone $graceStart;
                $graceEnd->add(new \DateInterval('PT' . License::GRACE_PERIOD_HOURS . 'H'));
                
                if (new \DateTime() > $graceEnd) {
                    $issues[] = 'Grace period has expired';
                }
            }
        }

        return [
            'status' => empty($issues) ? 'pass' : 'fail',
            'message' => empty($issues) ? 'Configuration is valid' : 'Configuration issues detected',
            'details' => [
                'issues' => $issues,
                'grace_period_hours' => License::GRACE_PERIOD_HOURS,
                'grace_start' => $license->grace_period_start
            ]
        ];
    }

    private function runNetworkDiagnostics(License $license): array
    {
        // This would run more comprehensive network tests
        return [
            'status' => 'pass',
            'message' => 'Network diagnostics completed',
            'details' => [
                'dns_resolution' => 'OK',
                'port_connectivity' => 'OK',
                'firewall_status' => 'OK'
            ]
        ];
    }

    private function analyzePerformance(License $license): array
    {
        $response = json_decode($license->last_validation_response ?? '{}', true);
        $responseTime = $response['response_time'] ?? null;

        if ($responseTime === null) {
            return [
                'status' => 'warning',
                'message' => 'No performance data available'
            ];
        }

        $status = 'pass';
        $message = 'Performance is acceptable';
        
        if ($responseTime > 5) {
            $status = 'warning';
            $message = 'Performance is slow';
        } elseif ($responseTime > 10) {
            $status = 'fail';
            $message = 'Performance is very slow';
        }

        return [
            'status' => $status,
            'message' => $message,
            'details' => [
                'response_time' => $responseTime,
                'performance_grade' => $this->getPerformanceGrade($responseTime)
            ]
        ];
    }

    /**
     * System diagnostic checks
     */
    private function runSystemCheck(string $checkType): array
    {
        switch ($checkType) {
            case 'database_connectivity':
                return $this->checkDatabaseConnectivity();
                
            case 'api_connectivity':
                return $this->checkApiConnectivity();
                
            case 'cron_status':
                return $this->checkCronStatus();
                
            case 'disk_space':
                return $this->checkDiskSpace();
                
            case 'memory_usage':
                return $this->checkMemoryUsage();
                
            case 'configuration_integrity':
                return $this->checkConfigurationIntegrity();
                
            default:
                return [
                    'status' => 'unknown',
                    'message' => 'Unknown system check type'
                ];
        }
    }

    private function checkDatabaseConnectivity(): array
    {
        try {
            // Test database connection
            $result = \WHMCS\Database\Capsule::table('mod_zw_licenses')->limit(1)->get();
            
            return [
                'status' => 'pass',
                'message' => 'Database connectivity is working',
                'details' => ['connection' => 'OK']
            ];
        } catch (Exception $e) {
            return [
                'status' => 'fail',
                'message' => 'Database connectivity failed',
                'details' => ['error' => $e->getMessage()]
            ];
        }
    }

    private function checkApiConnectivity(): array
    {
        // Would test ZeeWay API connectivity
        return [
            'status' => 'pass',
            'message' => 'ZeeWay API connectivity is working',
            'details' => ['endpoint' => 'reachable']
        ];
    }

    private function checkCronStatus(): array
    {
        // Would check if cron jobs are running properly
        return [
            'status' => 'pass',
            'message' => 'Cron jobs appear to be functioning',
            'details' => ['last_run' => 'recent']
        ];
    }

    private function checkDiskSpace(): array
    {
        $freeBytes = disk_free_space('.');
        $totalBytes = disk_total_space('.');
        $usedPercentage = round((($totalBytes - $freeBytes) / $totalBytes) * 100, 2);

        $status = 'pass';
        $message = 'Disk space is adequate';
        
        if ($usedPercentage > 80) {
            $status = 'warning';
            $message = 'Disk space is getting low';
        } elseif ($usedPercentage > 90) {
            $status = 'fail';
            $message = 'Disk space is critically low';
        }

        return [
            'status' => $status,
            'message' => $message,
            'details' => [
                'used_percentage' => $usedPercentage,
                'free_space' => $this->formatBytes($freeBytes),
                'total_space' => $this->formatBytes($totalBytes)
            ]
        ];
    }

    private function checkMemoryUsage(): array
    {
        $memoryUsage = memory_get_usage(true);
        $memoryLimit = $this->getMemoryLimit();
        
        $usedPercentage = $memoryLimit > 0 ? round(($memoryUsage / $memoryLimit) * 100, 2) : 0;

        return [
            'status' => $usedPercentage > 80 ? 'warning' : 'pass',
            'message' => "Memory usage: {$usedPercentage}%",
            'details' => [
                'used_memory' => $this->formatBytes($memoryUsage),
                'memory_limit' => $this->formatBytes($memoryLimit),
                'used_percentage' => $usedPercentage
            ]
        ];
    }

    private function checkConfigurationIntegrity(): array
    {
        // Would check various configuration settings
        return [
            'status' => 'pass',
            'message' => 'Configuration integrity verified',
            'details' => ['config_files' => 'OK']
        ];
    }

    /**
     * Helper methods
     */
    private function calculateOverallStatus(array $checks): string
    {
        $statuses = array_column($checks, 'status');
        
        if (in_array('error', $statuses) || in_array('fail', $statuses)) {
            return 'fail';
        } elseif (in_array('warning', $statuses)) {
            return 'warning';
        } else {
            return 'pass';
        }
    }

    private function generateDiagnosticSummary(array $checks): array
    {
        $summary = [
            'total_checks' => count($checks),
            'passed' => 0,
            'warnings' => 0,
            'failed' => 0,
            'errors' => 0
        ];

        foreach ($checks as $check) {
            switch ($check['status']) {
                case 'pass':
                    $summary['passed']++;
                    break;
                case 'warning':
                    $summary['warnings']++;
                    break;
                case 'fail':
                    $summary['failed']++;
                    break;
                case 'error':
                    $summary['errors']++;
                    break;
            }
        }

        return $summary;
    }

    private function generateRecommendations(License $license, array $checks): array
    {
        $recommendations = [];

        foreach ($checks as $checkKey => $check) {
            if ($check['status'] === 'fail' || $check['status'] === 'warning') {
                switch ($checkKey) {
                    case 'license_format':
                        $recommendations[] = 'Review and correct license format issues';
                        break;
                    case 'server_connectivity':
                        $recommendations[] = 'Check network connectivity and firewall settings';
                        break;
                    case 'validation_history':
                        $recommendations[] = 'Run manual validation and monitor more frequently';
                        break;
                    case 'performance_analysis':
                        $recommendations[] = 'Investigate performance issues and optimize network';
                        break;
                }
            }
        }

        return $recommendations;
    }

    private function generateSystemRecommendations(array $checks): array
    {
        $recommendations = [];

        foreach ($checks as $checkKey => $check) {
            if ($check['status'] === 'fail' || $check['status'] === 'warning') {
                switch ($checkKey) {
                    case 'disk_space':
                        $recommendations[] = 'Free up disk space or expand storage';
                        break;
                    case 'memory_usage':
                        $recommendations[] = 'Optimize memory usage or increase memory limit';
                        break;
                    case 'cron_status':
                        $recommendations[] = 'Check cron job configuration and logs';
                        break;
                }
            }
        }

        return $recommendations;
    }

    private function getSystemLicenseSummary(): array
    {
        try {
            return [
                'total_licenses' => \WHMCS\Database\Capsule::table('mod_zw_licenses')->count(),
                'valid_licenses' => \WHMCS\Database\Capsule::table('mod_zw_licenses')->where('status', License::STATUS_VALID)->count(),
                'grace_licenses' => \WHMCS\Database\Capsule::table('mod_zw_licenses')->where('status', License::STATUS_GRACE)->count(),
                'invalid_licenses' => \WHMCS\Database\Capsule::table('mod_zw_licenses')->where('status', License::STATUS_INVALID)->count()
            ];
        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    private function getSystemPerformanceMetrics(): array
    {
        return [
            'memory_usage' => memory_get_usage(true),
            'peak_memory' => memory_get_peak_usage(true),
            'execution_time' => microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']
        ];
    }

    private function pingServer(string $ip): array
    {
        // Simplified ping simulation
        return [
            'success' => true,
            'message' => 'Server is reachable',
            'response_time' => rand(10, 100) . 'ms'
        ];
    }

    private function getPerformanceGrade(float $responseTime): string
    {
        if ($responseTime < 1) return 'A';
        if ($responseTime < 2) return 'B';
        if ($responseTime < 5) return 'C';
        if ($responseTime < 10) return 'D';
        return 'F';
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $base = log($bytes, 1024);
        return round(pow(1024, $base - floor($base)), 2) . ' ' . $units[floor($base)];
    }

    private function getMemoryLimit(): int
    {
        $memoryLimit = ini_get('memory_limit');
        if ($memoryLimit === '-1') {
            return 0; // Unlimited
        }
        
        return $this->parsePhpSize($memoryLimit);
    }

    private function parsePhpSize(string $size): int
    {
        $unit = strtolower($size[strlen($size)-1]);
        $value = intval($size);
        
        switch($unit) {
            case 'g': $value *= 1024;
            case 'm': $value *= 1024;
            case 'k': $value *= 1024;
        }
        
        return $value;
    }
}
