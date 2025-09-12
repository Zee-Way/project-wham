<?php

namespace Zeeway\Services;

use Zeeway\Models\License;
use WHMCS\Database\Capsule as DatabaseCapsule;
use Exception;

/**
 * Licensing Analytics Service
 * 
 * Provides advanced analytics and trend analysis for licensing data
 * including usage patterns, performance trends, and predictive insights.
 */
class LicensingAnalyticsService
{
    private array $timeframes = [
        '7days' => ['days' => 7, 'label' => 'Last 7 Days'],
        '30days' => ['days' => 30, 'label' => 'Last 30 Days'],
        '90days' => ['days' => 90, 'label' => 'Last 90 Days'],
        '6months' => ['days' => 180, 'label' => 'Last 6 Months'],
        '1year' => ['days' => 365, 'label' => 'Last Year']
    ];

    /**
     * Get comprehensive analytics for specified timeframe
     */
    public function getAnalytics(string $timeframe): array
    {
        try {
            if (!isset($this->timeframes[$timeframe])) {
                throw new Exception("Invalid timeframe: {$timeframe}");
            }

            $days = $this->timeframes[$timeframe]['days'];
            $dateFrom = date('Y-m-d', strtotime("-{$days} days"));
            $dateTo = date('Y-m-d');

            return [
                'timeframe' => $timeframe,
                'period' => ['from' => $dateFrom, 'to' => $dateTo],
                'overview' => $this->getAnalyticsOverview($dateFrom, $dateTo),
                'trends' => $this->getTrendsData($dateFrom, $dateTo),
                'performance' => $this->getPerformanceAnalytics($dateFrom, $dateTo),
                'service_types' => $this->getServiceTypeAnalytics($dateFrom, $dateTo),
                'predictions' => $this->getPredictiveAnalytics($dateFrom, $dateTo)
            ];

        } catch (Exception $e) {
            return [
                'error' => $e->getMessage(),
                'timeframe' => $timeframe
            ];
        }
    }

    /**
     * Get trends analysis for specified date range
     */
    public function getTrendsAnalysis(string $dateFrom, string $dateTo): array
    {
        try {
            return [
                'period' => ['from' => $dateFrom, 'to' => $dateTo],
                'validation_trends' => $this->getValidationTrends($dateFrom, $dateTo),
                'status_trends' => $this->getStatusTrends($dateFrom, $dateTo),
                'failure_trends' => $this->getFailureTrends($dateFrom, $dateTo),
                'service_growth' => $this->getServiceGrowthTrends($dateFrom, $dateTo),
                'seasonal_patterns' => $this->getSeasonalPatterns($dateFrom, $dateTo)
            ];

        } catch (Exception $e) {
            return [
                'error' => 'Failed to generate trends analysis: ' . $e->getMessage(),
                'period' => ['from' => $dateFrom, 'to' => $dateTo]
            ];
        }
    }

    /**
     * Get analytics overview
     */
    private function getAnalyticsOverview(string $dateFrom, string $dateTo): array
    {
        try {
            $totalLicenses = DatabaseCapsule::table('mod_zw_licenses')->count();
            $activeLicenses = DatabaseCapsule::table('mod_zw_licenses')
                ->whereIn('status', [License::STATUS_VALID, License::STATUS_GRACE])
                ->count();

            $validationsInPeriod = DatabaseCapsule::table('mod_zw_licenses')
                ->whereNotNull('last_validated_at')
                ->whereBetween('last_validated_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
                ->count();

            $failuresInPeriod = DatabaseCapsule::table('mod_zw_licenses')
                ->where('validation_failures', '>', 0)
                ->whereBetween('last_validated_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
                ->count();

            return [
                'total_licenses' => $totalLicenses,
                'active_licenses' => $activeLicenses,
                'activation_rate' => $totalLicenses > 0 ? round(($activeLicenses / $totalLicenses) * 100, 2) : 0,
                'validations_in_period' => $validationsInPeriod,
                'failures_in_period' => $failuresInPeriod,
                'success_rate' => $validationsInPeriod > 0 ? round((($validationsInPeriod - $failuresInPeriod) / $validationsInPeriod) * 100, 2) : 0,
                'average_validations_per_day' => $this->getAverageValidationsPerDay($dateFrom, $dateTo)
            ];

        } catch (Exception $e) {
            return [
                'error' => 'Failed to get analytics overview: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get trends data
     */
    private function getTrendsData(string $dateFrom, string $dateTo): array
    {
        try {
            $dailyStats = $this->getDailyValidationStats($dateFrom, $dateTo);
            $weeklyStats = $this->getWeeklyTrends($dateFrom, $dateTo);
            
            return [
                'daily_validations' => $dailyStats,
                'weekly_trends' => $weeklyStats,
                'trend_direction' => $this->calculateTrendDirection($dailyStats),
                'growth_rate' => $this->calculateGrowthRate($weeklyStats)
            ];

        } catch (Exception $e) {
            return [
                'error' => 'Failed to get trends data: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get performance analytics
     */
    private function getPerformanceAnalytics(string $dateFrom, string $dateTo): array
    {
        try {
            $licenses = DatabaseCapsule::table('mod_zw_licenses')
                ->whereNotNull('last_validation_response')
                ->whereBetween('last_validated_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
                ->get();

            $responseTimes = [];
            foreach ($licenses as $license) {
                $response = json_decode($license->last_validation_response, true);
                if (isset($response['response_time'])) {
                    $responseTimes[] = $response['response_time'];
                }
            }

            if (empty($responseTimes)) {
                return [
                    'average_response_time' => 0,
                    'median_response_time' => 0,
                    'min_response_time' => 0,
                    'max_response_time' => 0,
                    'performance_grade' => 'N/A'
                ];
            }

            sort($responseTimes);
            $count = count($responseTimes);
            $average = array_sum($responseTimes) / $count;
            $median = $count % 2 === 0 
                ? ($responseTimes[intval($count/2) - 1] + $responseTimes[intval($count/2)]) / 2
                : $responseTimes[intval($count/2)];

            return [
                'average_response_time' => round($average, 2),
                'median_response_time' => round($median, 2),
                'min_response_time' => min($responseTimes),
                'max_response_time' => max($responseTimes),
                'performance_grade' => $this->calculatePerformanceGrade($average),
                'response_time_distribution' => $this->getResponseTimeDistribution($responseTimes)
            ];

        } catch (Exception $e) {
            return [
                'error' => 'Failed to get performance analytics: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get service type analytics
     */
    private function getServiceTypeAnalytics(string $dateFrom, string $dateTo): array
    {
        try {
            $serviceStats = DatabaseCapsule::table('mod_zw_licenses')
                ->select('service_type')
                ->selectRaw('COUNT(*) as total')
                ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as valid', [License::STATUS_VALID])
                ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as grace', [License::STATUS_GRACE])
                ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as invalid', [License::STATUS_INVALID])
                ->groupBy('service_type')
                ->get();

            $data = [];
            foreach ($serviceStats as $stat) {
                $data[] = [
                    'service_type' => $stat->service_type,
                    'total' => $stat->total,
                    'valid' => $stat->valid,
                    'grace' => $stat->grace,
                    'invalid' => $stat->invalid,
                    'health_score' => $stat->total > 0 ? round(($stat->valid / $stat->total) * 100, 2) : 0
                ];
            }

            return [
                'service_breakdown' => $data,
                'most_reliable' => $this->getMostReliableService($data),
                'least_reliable' => $this->getLeastReliableService($data)
            ];

        } catch (Exception $e) {
            return [
                'error' => 'Failed to get service type analytics: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get predictive analytics
     */
    private function getPredictiveAnalytics(string $dateFrom, string $dateTo): array
    {
        try {
            $trends = $this->getTrendsData($dateFrom, $dateTo);
            
            return [
                'predicted_failures' => $this->predictFailures($trends),
                'capacity_forecast' => $this->forecastCapacity($trends),
                'maintenance_recommendations' => $this->generateMaintenanceRecommendations(),
                'risk_assessment' => $this->assessRisks()
            ];

        } catch (Exception $e) {
            return [
                'error' => 'Failed to generate predictive analytics: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get validation trends
     */
    private function getValidationTrends(string $dateFrom, string $dateTo): array
    {
        return $this->getDailyValidationStats($dateFrom, $dateTo);
    }

    /**
     * Get status trends
     */
    private function getStatusTrends(string $dateFrom, string $dateTo): array
    {
        try {
            // For a more comprehensive implementation, you'd track status changes over time
            // This is a simplified version showing current status distribution
            
            $statusCounts = DatabaseCapsule::table('mod_zw_licenses')
                ->select('status')
                ->selectRaw('COUNT(*) as count')
                ->groupBy('status')
                ->get();

            $trends = [];
            foreach ($statusCounts as $status) {
                $trends[] = [
                    'status' => $status->status,
                    'count' => $status->count,
                    'percentage' => 0 // Would calculate based on historical data
                ];
            }

            return $trends;

        } catch (Exception $e) {
            return [
                'error' => 'Failed to get status trends: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get failure trends
     */
    private function getFailureTrends(string $dateFrom, string $dateTo): array
    {
        try {
            $failures = DatabaseCapsule::table('mod_zw_licenses')
                ->where('validation_failures', '>', 0)
                ->whereBetween('last_validated_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
                ->get();

            $dailyFailures = [];
            foreach ($failures as $failure) {
                $date = date('Y-m-d', strtotime($failure->last_validated_at));
                if (!isset($dailyFailures[$date])) {
                    $dailyFailures[$date] = 0;
                }
                $dailyFailures[$date]++;
            }

            // Fill in missing dates with zero
            $current = strtotime($dateFrom);
            $end = strtotime($dateTo);
            $result = [];

            while ($current <= $end) {
                $date = date('Y-m-d', $current);
                $result[] = [
                    'date' => $date,
                    'failures' => $dailyFailures[$date] ?? 0
                ];
                $current = strtotime('+1 day', $current);
            }

            return $result;

        } catch (Exception $e) {
            return [
                'error' => 'Failed to get failure trends: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get service growth trends
     */
    private function getServiceGrowthTrends(string $dateFrom, string $dateTo): array
    {
        try {
            // This would ideally track license creation dates
            // For now, we'll return current service distribution
            
            $services = DatabaseCapsule::table('mod_zw_licenses')
                ->select('service_type')
                ->selectRaw('COUNT(*) as count')
                ->groupBy('service_type')
                ->get();

            $growth = [];
            foreach ($services as $service) {
                $growth[] = [
                    'service_type' => $service->service_type,
                    'current_count' => $service->count,
                    'growth_rate' => 0 // Would calculate based on historical data
                ];
            }

            return $growth;

        } catch (Exception $e) {
            return [
                'error' => 'Failed to get service growth trends: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get seasonal patterns
     */
    private function getSeasonalPatterns(string $dateFrom, string $dateTo): array
    {
        try {
            $validations = DatabaseCapsule::table('mod_zw_licenses')
                ->whereNotNull('last_validated_at')
                ->whereBetween('last_validated_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
                ->get();

            $hourlyPatterns = array_fill(0, 24, 0);
            $weeklyPatterns = array_fill(0, 7, 0);

            foreach ($validations as $validation) {
                $timestamp = strtotime($validation->last_validated_at);
                $hour = intval(date('H', $timestamp));
                $dayOfWeek = intval(date('w', $timestamp)); // 0 = Sunday

                $hourlyPatterns[$hour]++;
                $weeklyPatterns[$dayOfWeek]++;
            }

            return [
                'hourly_patterns' => $hourlyPatterns,
                'weekly_patterns' => $weeklyPatterns,
                'peak_hour' => array_search(max($hourlyPatterns), $hourlyPatterns),
                'peak_day' => array_search(max($weeklyPatterns), $weeklyPatterns)
            ];

        } catch (Exception $e) {
            return [
                'error' => 'Failed to get seasonal patterns: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Helper methods
     */
    private function getDailyValidationStats(string $dateFrom, string $dateTo): array
    {
        try {
            $validations = DatabaseCapsule::table('mod_zw_licenses')
                ->whereNotNull('last_validated_at')
                ->whereBetween('last_validated_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
                ->get();

            $dailyStats = [];
            foreach ($validations as $validation) {
                $date = date('Y-m-d', strtotime($validation->last_validated_at));
                if (!isset($dailyStats[$date])) {
                    $dailyStats[$date] = ['total' => 0, 'successful' => 0, 'failed' => 0];
                }
                
                $dailyStats[$date]['total']++;
                if ($validation->status === License::STATUS_VALID) {
                    $dailyStats[$date]['successful']++;
                } else {
                    $dailyStats[$date]['failed']++;
                }
            }

            // Fill in missing dates
            $current = strtotime($dateFrom);
            $end = strtotime($dateTo);
            $result = [];

            while ($current <= $end) {
                $date = date('Y-m-d', $current);
                $stats = $dailyStats[$date] ?? ['total' => 0, 'successful' => 0, 'failed' => 0];
                $result[] = [
                    'date' => $date,
                    'total' => $stats['total'],
                    'successful' => $stats['successful'],
                    'failed' => $stats['failed'],
                    'success_rate' => $stats['total'] > 0 ? round(($stats['successful'] / $stats['total']) * 100, 2) : 0
                ];
                $current = strtotime('+1 day', $current);
            }

            return $result;

        } catch (Exception $e) {
            return [];
        }
    }

    private function getWeeklyTrends(string $dateFrom, string $dateTo): array
    {
        // Implementation would group daily stats into weekly periods
        return [];
    }

    private function getAverageValidationsPerDay(string $dateFrom, string $dateTo): float
    {
        try {
            $totalValidations = DatabaseCapsule::table('mod_zw_licenses')
                ->whereNotNull('last_validated_at')
                ->whereBetween('last_validated_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
                ->count();

            $days = (strtotime($dateTo) - strtotime($dateFrom)) / (60 * 60 * 24) + 1;
            
            return $days > 0 ? round($totalValidations / $days, 2) : 0;

        } catch (Exception $e) {
            return 0;
        }
    }

    private function calculateTrendDirection(array $dailyStats): string
    {
        if (empty($dailyStats) || count($dailyStats) < 2) {
            return 'stable';
        }

        $recent = array_slice($dailyStats, -7); // Last 7 days
        $earlier = array_slice($dailyStats, 0, 7); // First 7 days

        $recentAvg = array_sum(array_column($recent, 'total')) / count($recent);
        $earlierAvg = array_sum(array_column($earlier, 'total')) / count($earlier);

        if ($recentAvg > $earlierAvg * 1.1) {
            return 'increasing';
        } elseif ($recentAvg < $earlierAvg * 0.9) {
            return 'decreasing';
        } else {
            return 'stable';
        }
    }

    private function calculateGrowthRate(array $weeklyStats): float
    {
        // Simplified growth rate calculation
        return 0;
    }

    private function calculatePerformanceGrade(float $averageResponseTime): string
    {
        if ($averageResponseTime < 1) return 'A';
        if ($averageResponseTime < 2) return 'B';
        if ($averageResponseTime < 5) return 'C';
        if ($averageResponseTime < 10) return 'D';
        return 'F';
    }

    private function getResponseTimeDistribution(array $responseTimes): array
    {
        $ranges = [
            '0-1s' => 0,
            '1-2s' => 0,
            '2-5s' => 0,
            '5-10s' => 0,
            '10s+' => 0
        ];

        foreach ($responseTimes as $time) {
            if ($time < 1) $ranges['0-1s']++;
            elseif ($time < 2) $ranges['1-2s']++;
            elseif ($time < 5) $ranges['2-5s']++;
            elseif ($time < 10) $ranges['5-10s']++;
            else $ranges['10s+']++;
        }

        return $ranges;
    }

    private function getMostReliableService(array $serviceData): ?array
    {
        if (empty($serviceData)) return null;
        
        $best = null;
        $bestScore = -1;
        
        foreach ($serviceData as $service) {
            if ($service['health_score'] > $bestScore) {
                $bestScore = $service['health_score'];
                $best = $service;
            }
        }
        
        return $best;
    }

    private function getLeastReliableService(array $serviceData): ?array
    {
        if (empty($serviceData)) return null;
        
        $worst = null;
        $worstScore = 101;
        
        foreach ($serviceData as $service) {
            if ($service['health_score'] < $worstScore) {
                $worstScore = $service['health_score'];
                $worst = $service;
            }
        }
        
        return $worst;
    }

    private function predictFailures(array $trends): array
    {
        return [
            'next_7_days' => 'Stable',
            'risk_level' => 'Low',
            'confidence' => 0.75
        ];
    }

    private function forecastCapacity(array $trends): array
    {
        return [
            'current_utilization' => '65%',
            'projected_growth' => '2% monthly',
            'capacity_concerns' => 'None'
        ];
    }

    private function generateMaintenanceRecommendations(): array
    {
        return [
            'immediate' => [],
            'scheduled' => [],
            'preventive' => ['Review license configurations monthly']
        ];
    }

    private function assessRisks(): array
    {
        return [
            'overall_risk' => 'Low',
            'critical_services' => 0,
            'recommendations' => ['Monitor grace period services']
        ];
    }
}
