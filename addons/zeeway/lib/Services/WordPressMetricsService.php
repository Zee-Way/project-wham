<?php

namespace ZeeWay\Services;

use WHMCS\Database\Capsule;
use ZeeWay\Models\WpMetrics;

/**
 * WordPress metrics collection service (Phase 3 skeleton)
 *
 * Responsibilities:
 * - Collect/normalize metrics from connected WordPress sites
 * - Persist metrics to `mod_zw_wp_metrics` (via WpMetrics model)
 * - Produce aggregated reports for admin dashboards
 */
class WordPressMetricsService
{
    public function __construct()
    {
        // Constructor left intentionally minimal for skeleton
    }

    /**
     * Collect metrics for a connection and persist them.
     * @param int $connectionId
     * @return array Collected metrics normalized
     */
    public function collectMetrics(int $connectionId): array
    {
        // TODO: implement actual probe to the WP site (http / wp-json)
        // Return a normalized metrics array for now as a placeholder.
        $metrics = [
            'connection_id' => $connectionId,
            'timestamp' => time(),
            'php_version' => phpversion(),
            'wp_version' => null,
            'plugins_count' => null,
            'active_theme' => null,
            'cron_last_run' => null,
            'disk_usage_mb' => null,
        ];

        // Store via model if available
        try {
            if (class_exists(WpMetrics::class)) {
                // WpMetrics::createFromProbe is a convenience method to be implemented in the model.
                if (method_exists(WpMetrics::class, 'createFromProbe')) {
                    WpMetrics::createFromProbe($metrics);
                }
            }
        } catch (\Exception $e) {
            error_log('WordPressMetricsService::collectMetrics store failed: ' . $e->getMessage());
        }

        return $metrics;
    }

    /**
     * Produce an aggregated metrics report for a connection over a given timeframe.
     * @param int $connectionId
     * @param string $timeframe e.g. '24h', '7d'
     * @return array
     */
    public function getMetricsReport(int $connectionId, string $timeframe = '24h'): array
    {
        // Placeholder aggregation logic. Real impl should query WpMetrics model.
        return [
            'connection_id' => $connectionId,
            'timeframe' => $timeframe,
            'samples' => [],
            'summary' => []
        ];
    }
}
