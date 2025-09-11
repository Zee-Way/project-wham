<?php

namespace ZeeWay\Database\Seeds;

use ZeeWay\Models\SlaThreshold;

class SlaThresholdSeeder
{
    /**
     * Seed default SLA thresholds for the system
     */
    public static function run()
    {
        // Default global SLA thresholds
        $defaultThresholds = [
            [
                'account_id' => null, // Global threshold
                'metric_type' => 'response_time',
                'warning_threshold' => 2000, // 2 seconds
                'critical_threshold' => 5000, // 5 seconds
                'enabled' => true,
                'description' => 'Global response time thresholds'
            ],
            [
                'account_id' => null,
                'metric_type' => 'uptime',
                'warning_threshold' => 95.0, // 95% uptime
                'critical_threshold' => 90.0, // 90% uptime
                'enabled' => true,
                'description' => 'Global uptime thresholds'
            ],
            [
                'account_id' => null,
                'metric_type' => 'error_rate',
                'warning_threshold' => 5.0, // 5% error rate
                'critical_threshold' => 10.0, // 10% error rate
                'enabled' => true,
                'description' => 'Global error rate thresholds'
            ],
            [
                'account_id' => null,
                'metric_type' => 'throughput',
                'warning_threshold' => 100, // 100 requests/minute
                'critical_threshold' => 50, // 50 requests/minute
                'enabled' => true,
                'description' => 'Global throughput thresholds (minimum)'
            ]
        ];

        foreach ($defaultThresholds as $threshold) {
            // Only create if it doesn't exist
            $existing = SlaThreshold::where('account_id', $threshold['account_id'])
                ->where('metric_type', $threshold['metric_type'])
                ->first();

            if (!$existing) {
                SlaThreshold::create($threshold);
            }
        }
    }

    /**
     * Create default thresholds for a specific account
     * 
     * @param int $accountId
     */
    public static function createForAccount($accountId)
    {
        $accountThresholds = [
            [
                'account_id' => $accountId,
                'metric_type' => 'response_time',
                'warning_threshold' => 1500, // 1.5 seconds
                'critical_threshold' => 3000, // 3 seconds
                'enabled' => true,
                'description' => 'Account-specific response time thresholds'
            ],
            [
                'account_id' => $accountId,
                'metric_type' => 'uptime',
                'warning_threshold' => 98.0, // 98% uptime
                'critical_threshold' => 95.0, // 95% uptime
                'enabled' => true,
                'description' => 'Account-specific uptime thresholds'
            ],
            [
                'account_id' => $accountId,
                'metric_type' => 'error_rate',
                'warning_threshold' => 2.0, // 2% error rate
                'critical_threshold' => 5.0, // 5% error rate
                'enabled' => true,
                'description' => 'Account-specific error rate thresholds'
            ],
            [
                'account_id' => $accountId,
                'metric_type' => 'throughput',
                'warning_threshold' => 200, // 200 requests/minute
                'critical_threshold' => 100, // 100 requests/minute
                'enabled' => true,
                'description' => 'Account-specific throughput thresholds (minimum)'
            ]
        ];

        foreach ($accountThresholds as $threshold) {
            // Only create if it doesn't exist
            $existing = SlaThreshold::where('account_id', $threshold['account_id'])
                ->where('metric_type', $threshold['metric_type'])
                ->first();

            if (!$existing) {
                SlaThreshold::create($threshold);
            }
        }
    }
}
