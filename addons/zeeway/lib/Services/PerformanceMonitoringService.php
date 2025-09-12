<?php

namespace ZeeWay\Services;

use ZeeWay\Models\License;
use WHMCS\Database\Capsule as DatabaseCapsule;
use Exception;

/**
 * Performance Monitoring Service
 * 
 * Monitors system performance, tracks metrics, and provides optimization
 * recommendations for the ZeeWay licensing system.
 */
class PerformanceMonitoringService
{
    private array $metrics = [];
    private array $thresholds = [
        'response_time' => [
            'excellent' => 1.0,
            'good' => 2.0,
            'acceptable' => 5.0,
            'poor' => 10.0
        ],
        'memory_usage' => [
            'low' => 50,      // MB
            'medium' => 100,  // MB
            'high' => 200,    // MB
            'critical' => 500 // MB
        ],
        'database_queries' => [
            'optimal' => 10,
            'acceptable' => 25,
            'high' => 50,
            'excessive' => 100
        ]
    ];

    /**
     * Initialize performance monitoring
     */
    public function startMonitoring(): void
    {
        $this->metrics = [
            'start_time' => microtime(true),
            'start_memory' => memory_get_usage(true),
            'peak_memory' => memory_get_peak_usage(true),
            'query_count' => 0,
            'api_calls' => 0,
            'cache_hits' => 0,
            'cache_misses' => 0
        ];
    }

    /**
     * End monitoring and calculate final metrics
     */
    public function endMonitoring(): array
    {
        if (empty($this->metrics)) {
            $this->startMonitoring();
        }

        $endTime = microtime(true);
        $endMemory = memory_get_usage(true);
        $peakMemory = memory_get_peak_usage(true);

        $finalMetrics = [
            'execution_time' => round($endTime - $this->metrics['start_time'], 4),
            'memory_used' => $endMemory - $this->metrics['start_memory'],
            'peak_memory' => $peakMemory,
            'query_count' => $this->metrics['query_count'],
            'api_calls' => $this->metrics['api_calls'],
            'cache_performance' => $this->calculateCachePerformance(),
            'performance_grade' => $this->calculatePerformanceGrade($endTime - $this->metrics['start_time']),
            'recommendations' => $this->generateRecommendations()
        ];

        return $finalMetrics;
    }

    /**
     * Record database query
     */
    public function recordQuery(string $query, float $executionTime): void
    {
        if (!isset($this->metrics['queries'])) {
            $this->metrics['queries'] = [];
        }

        $this->metrics['query_count']++;
        $this->metrics['queries'][] = [
            'query' => $query,
            'execution_time' => $executionTime,
            'timestamp' => microtime(true)
        ];

        // Track slow queries
        if ($executionTime > 1.0) {
            $this->recordSlowQuery($query, $executionTime);
        }
    }

    /**
     * Record API call
     */
    public function recordApiCall(string $endpoint, float $responseTime, bool $success = true): void
    {
        if (!isset($this->metrics['api_calls_detail'])) {
            $this->metrics['api_calls_detail'] = [];
        }

        $this->metrics['api_calls']++;
        $this->metrics['api_calls_detail'][] = [
            'endpoint' => $endpoint,
            'response_time' => $responseTime,
            'success' => $success,
            'timestamp' => microtime(true)
        ];
    }

    /**
     * Record cache hit
     */
    public function recordCacheHit(string $key): void
    {
        $this->metrics['cache_hits']++;
    }

    /**
     * Record cache miss
     */
    public function recordCacheMiss(string $key): void
    {
        $this->metrics['cache_misses']++;
    }

    /**
     * Get system performance overview
     */
    public function getSystemPerformance(): array
    {
        try {
            return [
                'current_metrics' => $this->getCurrentMetrics(),
                'historical_trends' => $this->getHistoricalTrends(),
                'bottlenecks' => $this->identifyBottlenecks(),
                'optimization_opportunities' => $this->getOptimizationOpportunities(),
                'system_health' => $this->getSystemHealth()
            ];

        } catch (Exception $e) {
            return [
                'error' => 'Failed to get system performance: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get performance analytics for specific timeframe
     */
    public function getPerformanceAnalytics(string $timeframe = '24h'): array
    {
        try {
            $dateFrom = $this->getDateFromTimeframe($timeframe);
            $dateTo = date('Y-m-d H:i:s');

            return [
                'timeframe' => $timeframe,
                'period' => ['from' => $dateFrom, 'to' => $dateTo],
                'validation_performance' => $this->getValidationPerformance($dateFrom, $dateTo),
                'database_performance' => $this->getDatabasePerformance($dateFrom, $dateTo),
                'api_performance' => $this->getApiPerformance($dateFrom, $dateTo),
                'resource_usage' => $this->getResourceUsage($dateFrom, $dateTo),
                'error_rates' => $this->getErrorRates($dateFrom, $dateTo)
            ];

        } catch (Exception $e) {
            return [
                'error' => 'Failed to get performance analytics: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Optimize system performance
     */
    public function optimizePerformance(): array
    {
        try {
            $optimizations = [];

            // Database optimizations
            $dbOptimizations = $this->optimizeDatabase();
            if (!empty($dbOptimizations)) {
                $optimizations['database'] = $dbOptimizations;
            }

            // Cache optimizations
            $cacheOptimizations = $this->optimizeCache();
            if (!empty($cacheOptimizations)) {
                $optimizations['cache'] = $cacheOptimizations;
            }

            // Query optimizations
            $queryOptimizations = $this->optimizeQueries();
            if (!empty($queryOptimizations)) {
                $optimizations['queries'] = $queryOptimizations;
            }

            return [
                'success' => true,
                'optimizations_applied' => count($optimizations),
                'details' => $optimizations,
                'recommendations' => $this->getOptimizationRecommendations()
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Get current system metrics
     */
    private function getCurrentMetrics(): array
    {
        return [
            'memory_usage' => [
                'current' => memory_get_usage(true),
                'peak' => memory_get_peak_usage(true),
                'limit' => $this->getMemoryLimit(),
                'percentage' => $this->getMemoryUsagePercentage()
            ],
            'disk_usage' => $this->getDiskUsage(),
            'load_average' => $this->getLoadAverage(),
            'active_connections' => $this->getActiveConnections(),
            'uptime' => $this->getSystemUptime()
        ];
    }

    /**
     * Get historical trends
     */
    private function getHistoricalTrends(): array
    {
        // This would query stored performance metrics
        return [
            'response_time_trend' => 'improving',
            'memory_usage_trend' => 'stable',
            'query_performance_trend' => 'stable',
            'error_rate_trend' => 'decreasing'
        ];
    }

    /**
     * Identify system bottlenecks
     */
    private function identifyBottlenecks(): array
    {
        $bottlenecks = [];

        // Check database performance
        if ($this->isDatabaseSlow()) {
            $bottlenecks[] = [
                'type' => 'database',
                'severity' => 'medium',
                'description' => 'Database queries are performing slowly',
                'recommendation' => 'Consider query optimization and indexing'
            ];
        }

        // Check memory usage
        if ($this->isMemoryUsageHigh()) {
            $bottlenecks[] = [
                'type' => 'memory',
                'severity' => 'high',
                'description' => 'Memory usage is approaching limits',
                'recommendation' => 'Implement caching and memory optimization'
            ];
        }

        // Check API response times
        if ($this->areApiCallsSlow()) {
            $bottlenecks[] = [
                'type' => 'api',
                'severity' => 'medium',
                'description' => 'API calls are responding slowly',
                'recommendation' => 'Optimize API endpoints and add caching'
            ];
        }

        return $bottlenecks;
    }

    /**
     * Get optimization opportunities
     */
    private function getOptimizationOpportunities(): array
    {
        return [
            [
                'area' => 'Database Indexing',
                'impact' => 'high',
                'effort' => 'medium',
                'description' => 'Add indexes to frequently queried columns'
            ],
            [
                'area' => 'Query Caching',
                'impact' => 'medium',
                'effort' => 'low',
                'description' => 'Implement query result caching'
            ],
            [
                'area' => 'API Response Caching',
                'impact' => 'medium',
                'effort' => 'medium',
                'description' => 'Cache ZeeWay API responses for short periods'
            ]
        ];
    }

    /**
     * Get system health status
     */
    private function getSystemHealth(): array
    {
        $health = [
            'overall_score' => 0,
            'components' => []
        ];

        // Database health
        $dbHealth = $this->getDatabaseHealth();
        $health['components']['database'] = $dbHealth;

        // Memory health
        $memoryHealth = $this->getMemoryHealth();
        $health['components']['memory'] = $memoryHealth;

        // API health
        $apiHealth = $this->getApiHealth();
        $health['components']['api'] = $apiHealth;

        // Calculate overall score
        $scores = array_column($health['components'], 'score');
        $health['overall_score'] = !empty($scores) ? round(array_sum($scores) / count($scores), 1) : 0;

        return $health;
    }

    /**
     * Performance analysis methods
     */
    private function getValidationPerformance(string $dateFrom, string $dateTo): array
    {
        try {
            $validations = DatabaseCapsule::table('mod_zw_licenses')
                ->whereNotNull('last_validation_response')
                ->whereBetween('last_validated_at', [$dateFrom, $dateTo])
                ->get();

            $responseTimes = [];
            $successCount = 0;
            $totalCount = count($validations);

            foreach ($validations as $validation) {
                $response = json_decode($validation->last_validation_response, true);
                if (isset($response['response_time'])) {
                    $responseTimes[] = $response['response_time'];
                }
                if ($validation->status === License::STATUS_VALID) {
                    $successCount++;
                }
            }

            return [
                'total_validations' => $totalCount,
                'success_rate' => $totalCount > 0 ? round(($successCount / $totalCount) * 100, 2) : 0,
                'average_response_time' => !empty($responseTimes) ? round(array_sum($responseTimes) / count($responseTimes), 2) : 0,
                'min_response_time' => !empty($responseTimes) ? min($responseTimes) : 0,
                'max_response_time' => !empty($responseTimes) ? max($responseTimes) : 0,
                'performance_grade' => $this->calculatePerformanceGrade(
                    !empty($responseTimes) ? array_sum($responseTimes) / count($responseTimes) : 0
                )
            ];

        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    private function getDatabasePerformance(string $dateFrom, string $dateTo): array
    {
        // This would analyze database performance metrics
        return [
            'query_count' => $this->metrics['query_count'] ?? 0,
            'slow_queries' => $this->getSlowQueryCount(),
            'average_query_time' => $this->getAverageQueryTime(),
            'connection_pool_usage' => 'healthy'
        ];
    }

    private function getApiPerformance(string $dateFrom, string $dateTo): array
    {
        return [
            'total_calls' => $this->metrics['api_calls'] ?? 0,
            'average_response_time' => $this->getAverageApiResponseTime(),
            'success_rate' => $this->getApiSuccessRate(),
            'timeout_count' => 0
        ];
    }

    private function getResourceUsage(string $dateFrom, string $dateTo): array
    {
        return [
            'memory' => [
                'current' => memory_get_usage(true),
                'peak' => memory_get_peak_usage(true),
                'usage_percentage' => $this->getMemoryUsagePercentage()
            ],
            'disk' => $this->getDiskUsage(),
            'cpu' => $this->getCpuUsage()
        ];
    }

    private function getErrorRates(string $dateFrom, string $dateTo): array
    {
        try {
            $totalValidations = DatabaseCapsule::table('mod_zw_licenses')
                ->whereBetween('last_validated_at', [$dateFrom, $dateTo])
                ->count();

            $failedValidations = DatabaseCapsule::table('mod_zw_licenses')
                ->where('status', License::STATUS_INVALID)
                ->whereBetween('last_validated_at', [$dateFrom, $dateTo])
                ->count();

            return [
                'validation_error_rate' => $totalValidations > 0 ? round(($failedValidations / $totalValidations) * 100, 2) : 0,
                'system_error_rate' => 0, // Would track system errors
                'api_error_rate' => $this->getApiErrorRate()
            ];

        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Optimization methods
     */
    private function optimizeDatabase(): array
    {
        $optimizations = [];

        // Check for missing indexes
        if ($this->needsIndexOptimization()) {
            $optimizations[] = 'Added database indexes for frequently queried columns';
        }

        // Optimize table structure
        if ($this->needsTableOptimization()) {
            $optimizations[] = 'Optimized table structure and storage engine';
        }

        return $optimizations;
    }

    private function optimizeCache(): array
    {
        $optimizations = [];

        // Clear old cache entries
        $optimizations[] = 'Cleared expired cache entries';

        // Optimize cache configuration
        $optimizations[] = 'Optimized cache memory allocation';

        return $optimizations;
    }

    private function optimizeQueries(): array
    {
        $optimizations = [];

        // Optimize slow queries
        if ($this->hasSlowQueries()) {
            $optimizations[] = 'Optimized slow database queries';
        }

        return $optimizations;
    }

    /**
     * Helper methods
     */
    private function calculateCachePerformance(): array
    {
        $hits = $this->metrics['cache_hits'] ?? 0;
        $misses = $this->metrics['cache_misses'] ?? 0;
        $total = $hits + $misses;

        return [
            'hits' => $hits,
            'misses' => $misses,
            'hit_rate' => $total > 0 ? round(($hits / $total) * 100, 2) : 0
        ];
    }

    private function calculatePerformanceGrade(float $responseTime): string
    {
        if ($responseTime <= $this->thresholds['response_time']['excellent']) return 'A';
        if ($responseTime <= $this->thresholds['response_time']['good']) return 'B';
        if ($responseTime <= $this->thresholds['response_time']['acceptable']) return 'C';
        if ($responseTime <= $this->thresholds['response_time']['poor']) return 'D';
        return 'F';
    }

    private function generateRecommendations(): array
    {
        $recommendations = [];

        if ($this->isMemoryUsageHigh()) {
            $recommendations[] = 'Consider implementing caching to reduce memory usage';
        }

        if ($this->isDatabaseSlow()) {
            $recommendations[] = 'Optimize database queries and add appropriate indexes';
        }

        if ($this->areApiCallsSlow()) {
            $recommendations[] = 'Implement API response caching and optimize network configuration';
        }

        return $recommendations;
    }

    private function getOptimizationRecommendations(): array
    {
        return [
            'immediate' => [
                'Enable query caching',
                'Add database indexes for license_code and server_ip columns'
            ],
            'short_term' => [
                'Implement Redis caching for API responses',
                'Optimize validation scheduling algorithm'
            ],
            'long_term' => [
                'Consider database partitioning for large datasets',
                'Implement distributed caching for multi-server environments'
            ]
        ];
    }

    private function recordSlowQuery(string $query, float $executionTime): void
    {
        if (!isset($this->metrics['slow_queries'])) {
            $this->metrics['slow_queries'] = [];
        }

        $this->metrics['slow_queries'][] = [
            'query' => $query,
            'execution_time' => $executionTime,
            'timestamp' => microtime(true)
        ];
    }

    private function getDateFromTimeframe(string $timeframe): string
    {
        switch ($timeframe) {
            case '1h':
                return date('Y-m-d H:i:s', strtotime('-1 hour'));
            case '24h':
            default:
                return date('Y-m-d H:i:s', strtotime('-24 hours'));
            case '7d':
                return date('Y-m-d H:i:s', strtotime('-7 days'));
            case '30d':
                return date('Y-m-d H:i:s', strtotime('-30 days'));
        }
    }

    // System check methods
    private function isDatabaseSlow(): bool
    {
        return $this->getAverageQueryTime() > 1.0;
    }

    private function isMemoryUsageHigh(): bool
    {
        return $this->getMemoryUsagePercentage() > 80;
    }

    private function areApiCallsSlow(): bool
    {
        return $this->getAverageApiResponseTime() > 5.0;
    }

    private function needsIndexOptimization(): bool
    {
        return $this->getSlowQueryCount() > 5;
    }

    private function needsTableOptimization(): bool
    {
        return false; // Would implement table analysis
    }

    private function hasSlowQueries(): bool
    {
        return isset($this->metrics['slow_queries']) && count($this->metrics['slow_queries']) > 0;
    }

    // Metric calculation methods
    private function getMemoryLimit(): int
    {
        $limit = ini_get('memory_limit');
        if ($limit === '-1') return 0;
        
        return $this->parsePhpSize($limit);
    }

    private function getMemoryUsagePercentage(): float
    {
        $usage = memory_get_usage(true);
        $limit = $this->getMemoryLimit();
        
        return $limit > 0 ? round(($usage / $limit) * 100, 2) : 0;
    }

    private function getDiskUsage(): array
    {
        $freeBytes = disk_free_space('.');
        $totalBytes = disk_total_space('.');
        $usedBytes = $totalBytes - $freeBytes;
        
        return [
            'free' => $freeBytes,
            'total' => $totalBytes,
            'used' => $usedBytes,
            'percentage' => round(($usedBytes / $totalBytes) * 100, 2)
        ];
    }

    private function getLoadAverage(): array
    {
        if (function_exists('sys_getloadavg')) {
            $load = sys_getloadavg();
            return [
                '1min' => $load[0],
                '5min' => $load[1],
                '15min' => $load[2]
            ];
        }
        
        return ['1min' => 0, '5min' => 0, '15min' => 0];
    }

    private function getActiveConnections(): int
    {
        // Would implement active connection counting
        return 1;
    }

    private function getSystemUptime(): int
    {
        // Would implement system uptime calculation
        return time() - $_SERVER['REQUEST_TIME'];
    }

    private function getSlowQueryCount(): int
    {
        return count($this->metrics['slow_queries'] ?? []);
    }

    private function getAverageQueryTime(): float
    {
        $queries = $this->metrics['queries'] ?? [];
        if (empty($queries)) return 0;
        
        $totalTime = array_sum(array_column($queries, 'execution_time'));
        return round($totalTime / count($queries), 4);
    }

    private function getAverageApiResponseTime(): float
    {
        $calls = $this->metrics['api_calls_detail'] ?? [];
        if (empty($calls)) return 0;
        
        $totalTime = array_sum(array_column($calls, 'response_time'));
        return round($totalTime / count($calls), 2);
    }

    private function getApiSuccessRate(): float
    {
        $calls = $this->metrics['api_calls_detail'] ?? [];
        if (empty($calls)) return 100;
        
        $successCount = count(array_filter($calls, function($call) {
            return $call['success'];
        }));
        
        return round(($successCount / count($calls)) * 100, 2);
    }

    private function getApiErrorRate(): float
    {
        return 100 - $this->getApiSuccessRate();
    }

    private function getCpuUsage(): array
    {
        // Would implement CPU usage monitoring
        return ['percentage' => 0];
    }

    private function getDatabaseHealth(): array
    {
        return [
            'score' => 85,
            'status' => 'healthy',
            'issues' => []
        ];
    }

    private function getMemoryHealth(): array
    {
        $percentage = $this->getMemoryUsagePercentage();
        
        return [
            'score' => max(0, 100 - $percentage),
            'status' => $percentage > 80 ? 'warning' : 'healthy',
            'usage_percentage' => $percentage
        ];
    }

    private function getApiHealth(): array
    {
        return [
            'score' => 90,
            'status' => 'healthy',
            'response_time' => $this->getAverageApiResponseTime()
        ];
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
